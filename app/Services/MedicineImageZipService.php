<?php

namespace App\Services;

use App\Models\Medicine;
use App\Models\MedicineGeneric;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use ZipArchive;

class MedicineImageZipService
{
    private const ALLOWED_EXT = ['jpg', 'jpeg', 'png', 'webp'];

    public function __construct(private readonly MedicineExcelService $excelService)
    {
    }

    /**
     * Extract local image files from a ZIP archive and auto-match them by filename
     * to medicine_generics (by slug) and/or medicines (by slug or DAR no).
     * Never downloads external URLs; unmatched items stay untouched.
     */
    public function importZip(string $zipPath, string $target = 'auto', ?int $userId = null): array
    {
        if (!in_array($target, ['auto', 'generics', 'medicines'], true)) {
            $target = 'auto';
        }

        $zip = new ZipArchive();
        if ($zip->open($zipPath) !== true) {
            throw new \RuntimeException('Unable to open the uploaded ZIP archive.');
        }

        $entries = [];
        $skippedJunk = 0;

        for ($i = 0; $i < $zip->numFiles; $i++) {
            $name = $zip->getNameIndex($i);
            if ($name === false || str_ends_with($name, '/')) {
                continue;
            }
            if (str_contains($name, '__MACOSX/') || str_contains($name, '..')) {
                $skippedJunk++;
                continue;
            }
            $base = basename($name);
            if ($base === '' || str_starts_with($base, '.')) {
                $skippedJunk++;
                continue;
            }

            $ext = strtolower(pathinfo($base, PATHINFO_EXTENSION));
            if (!in_array($ext, self::ALLOWED_EXT, true)) {
                $skippedJunk++;
                continue;
            }

            $stem = pathinfo($base, PATHINFO_FILENAME);
            $normSlug = Str::slug($stem);
            $baseStemNoIndex = preg_replace('/[-_]\d+$/', '', $normSlug);

            $entries[] = [
                'index' => $i,
                'original' => $base,
                'ext' => $ext,
                'stem' => strtolower($stem),
                'slug' => $normSlug,
                'slug_no_idx' => (string) $baseStemNoIndex,
            ];
        }

        if (empty($entries)) {
            $zip->close();
            throw new \RuntimeException('No valid image files (.jpg, .jpeg, .png, .webp) found inside the ZIP archive.');
        }

        // Candidate slugs to query in bulk
        $candidateSlugs = [];
        foreach ($entries as $e) {
            if ($e['slug'] !== '') {
                $candidateSlugs[] = $e['slug'];
            }
            if ($e['slug_no_idx'] !== '') {
                $candidateSlugs[] = $e['slug_no_idx'];
            }
            if ($e['stem'] !== '') {
                $candidateSlugs[] = $e['stem'];
            }
        }
        $candidateSlugs = array_values(array_unique($candidateSlugs));

        $genericsBySlug = ($target === 'generics' || $target === 'auto')
            ? MedicineGeneric::whereIn('slug', $candidateSlugs)->get()->keyBy('slug')
            : collect();

        $medicinesBySlug = ($target === 'medicines' || $target === 'auto')
            ? Medicine::whereIn('slug', $candidateSlugs)->get()->keyBy('slug')
            : collect();

        $matchedGenericIds = [];
        $matchedMedicineIds = [];
        $matchedPlan = [];
        $unmatched = [];

        foreach ($entries as $e) {
            $gMatch = null;
            $mMatch = null;

            if ($target === 'generics' || $target === 'auto') {
                $gMatch = $genericsBySlug[$e['slug']] ?? $genericsBySlug[$e['slug_no_idx']] ?? $genericsBySlug[$e['stem']] ?? null;
            }
            if (!$gMatch && ($target === 'medicines' || $target === 'auto')) {
                $mMatch = $medicinesBySlug[$e['slug']] ?? $medicinesBySlug[$e['slug_no_idx']] ?? $medicinesBySlug[$e['stem']] ?? null;
            }

            if ($gMatch) {
                $matchedGenericIds[] = $gMatch->id;
                $matchedPlan[] = ['type' => 'generic', 'model' => $gMatch, 'entry' => $e];
            } elseif ($mMatch) {
                $matchedMedicineIds[] = $mMatch->id;
                $matchedPlan[] = ['type' => 'medicine', 'model' => $mMatch, 'entry' => $e];
            } else {
                $unmatched[] = $e['original'];
            }
        }

        // Auto-backup affected rows BEFORE updating
        $backupIds = [];
        if (!empty($matchedGenericIds)) {
            $backupIds[] = $this->excelService->createBackup('generics', array_values(array_unique($matchedGenericIds)), 'image-zip-import', $userId);
        }
        if (!empty($matchedMedicineIds)) {
            $backupIds[] = $this->excelService->createBackup('medicines', array_values(array_unique($matchedMedicineIds)), 'image-zip-import', $userId);
        }

        $matchedGenericsCount = 0;
        $matchedMedicinesCount = 0;
        $disk = Storage::disk('public');

        DB::transaction(function () use ($zip, $matchedPlan, $disk, &$matchedGenericsCount, &$matchedMedicinesCount) {
            foreach ($matchedPlan as $item) {
                $entry = $item['entry'];
                $binary = $zip->getFromIndex($entry['index']);
                if ($binary === false || $binary === '') {
                    continue;
                }

                $safeName = Str::slug(pathinfo($entry['original'], PATHINFO_FILENAME)) . '.' . $entry['ext'];

                if ($item['type'] === 'generic') {
                    /** @var MedicineGeneric $generic */
                    $generic = $item['model'];
                    $relPath = 'medicines/generics/' . $safeName;
                    $disk->put($relPath, $binary);
                    $generic->image = $relPath;
                    $generic->save();
                    $matchedGenericsCount++;
                } else {
                    /** @var Medicine $medicine */
                    $medicine = $item['model'];
                    $relPath = 'medicines/brands/' . $safeName;
                    $disk->put($relPath, $binary);
                    $existing = is_array($medicine->images) ? $medicine->images : [];
                    if (!in_array($relPath, $existing, true)) {
                        array_unshift($existing, $relPath);
                    }
                    $medicine->images = $existing;
                    $medicine->save();
                    $matchedMedicinesCount++;
                }
            }
        });

        $zip->close();
        $this->excelService->flushMedicineCaches();

        return [
            'total_images' => count($entries),
            'matched_generics' => $matchedGenericsCount,
            'matched_medicines' => $matchedMedicinesCount,
            'matched_total' => $matchedGenericsCount + $matchedMedicinesCount,
            'unmatched_count' => count($unmatched),
            'unmatched_files' => array_slice($unmatched, 0, 50),
            'skipped_junk' => $skippedJunk,
            'backup_ids' => $backupIds,
        ];
    }
}
