<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\MedicineExcelService;
use App\Services\MedicineImageZipService;
use Illuminate\Http\Request;

class AdminMedicineImportExportController extends Controller
{
    public function __construct(
        private readonly MedicineExcelService $excelService,
        private readonly MedicineImageZipService $zipService,
    ) {
    }

    /**
     * Unified Import / Export / Image ZIP / Auto-Backup Hub
     */
    public function index(Request $request)
    {
        $tab = $request->query('tab', 'generics');
        if (!in_array($tab, ['generics', 'medicines', 'companies', 'bn-dictionary', 'images'], true)) {
            $tab = 'generics';
        }

        $preview = null;
        if ($token = $request->query('preview')) {
            $preview = $this->excelService->loadStagedPreview((string) $token);
            if ($preview) {
                $tab = $preview['module'];
            }
        }

        $backups = $this->excelService->listBackups(15);

        return view('admin.medicines.import-export', compact('tab', 'preview', 'backups'));
    }

    /**
     * Download XLSX Export for Generics, Medicines, Companies, or Bangla Dictionary
     */
    public function export(Request $request, string $module)
    {
        $filters = $request->only(['q', 'content', 'category_id', 'price_status', 'dgda_status', 'type']);

        $filePath = match ($module) {
            'generics' => $this->excelService->exportGenerics($filters),
            'medicines' => $this->excelService->exportMedicines($filters),
            'companies' => $this->excelService->exportCompanies($filters),
            'bn-dictionary' => $this->excelService->exportBnDictionary($filters),
            default => abort(404),
        };

        $downloadName = "doctorbd24-{$module}-" . now()->format('Y-m-d') . '.xlsx';

        return response()->download($filePath, $downloadName)->deleteFileAfterSend(true);
    }

    /**
     * Download Import Template XLSX for external agents
     */
    public function template(string $module)
    {
        if (!isset(MedicineExcelService::MODULES[$module])) {
            abort(404);
        }

        $filePath = $this->excelService->exportImportTemplate($module);
        $downloadName = "doctorbd24-{$module}-import-template.xlsx";

        return response()->download($filePath, $downloadName)->deleteFileAfterSend(true);
    }

    /**
     * Step 1: Upload XLSX & Run Preview + Validation (no DB writes yet)
     */
    public function previewImport(Request $request, string $module)
    {
        if (!isset(MedicineExcelService::MODULES[$module])) {
            abort(404);
        }

        $request->validate([
            'file' => ['required', 'file', 'mimes:xlsx,xls', 'max:25600'],
        ]);

        try {
            $file = $request->file('file');
            $summary = $this->excelService->stageAndValidate(
                $module,
                $file->getRealPath(),
                $file->getClientOriginalName()
            );

            return redirect()
                ->route('admin.medicines.import-export.index', ['tab' => $module, 'preview' => $summary['token']])
                ->with($summary['error_count'] > 0 ? 'error' : 'success', $summary['error_count'] > 0
                    ? "Validation found {$summary['error_count']} error row(s). Fix them and re-upload — import is blocked until all errors are resolved."
                    : "Validation passed! {$summary['update_count']} row(s) ready to update, {$summary['skip_count']} row(s) will be skipped. Review below and click Confirm Import.");
        } catch (\Throwable $e) {
            return redirect()
                ->route('admin.medicines.import-export.index', ['tab' => $module])
                ->with('error', 'Failed to parse XLSX file: ' . $e->getMessage());
        }
    }

    /**
     * Step 2: Confirm & Commit Validated Import (with automatic pre-import backup)
     */
    public function commitImport(Request $request)
    {
        $request->validate([
            'token' => ['required', 'string'],
        ]);

        $token = (string) $request->input('token');
        $staged = $this->excelService->loadStagedPreview($token);
        $tab = $staged['module'] ?? 'generics';

        try {
            $report = $this->excelService->commitStagedImport($token, auth()->id());

            return redirect()
                ->route('admin.medicines.import-export.index', ['tab' => $report['module']])
                ->with('import_report', $report)
                ->with('success', "Import completed! Updated: {$report['updated']}, Skipped: {$report['skipped']}, Errors: {$report['errors']}. Auto-backup saved: {$report['backup_id']}");
        } catch (\Throwable $e) {
            return redirect()
                ->route('admin.medicines.import-export.index', ['tab' => $tab, 'preview' => $token])
                ->with('error', $e->getMessage());
        }
    }

    /**
     * Upload Image ZIP & Auto-Match by Filename to Generics / Medicines
     */
    public function importImagesZip(Request $request)
    {
        $request->validate([
            'zip_file' => ['required', 'file', 'mimes:zip', 'max:102400'],
            'target' => ['nullable', 'in:auto,generics,medicines'],
        ]);

        try {
            $file = $request->file('zip_file');
            $target = (string) $request->input('target', 'auto');
            $report = $this->zipService->importZip($file->getRealPath(), $target, auth()->id());

            return redirect()
                ->route('admin.medicines.import-export.index', ['tab' => 'images'])
                ->with('zip_report', $report)
                ->with('success', "Image ZIP processed! Matched: {$report['matched_total']} (Generics: {$report['matched_generics']}, Medicines: {$report['matched_medicines']}), Unmatched: {$report['unmatched_count']}.");
        } catch (\Throwable $e) {
            return redirect()
                ->route('admin.medicines.import-export.index', ['tab' => 'images'])
                ->with('error', 'Image ZIP import failed: ' . $e->getMessage());
        }
    }

    /**
     * One-Click Rollback / Restore an Auto-Backup
     */
    public function restoreBackup(string $backupId)
    {
        try {
            $res = $this->excelService->restoreBackup($backupId);

            return redirect()
                ->route('admin.medicines.import-export.index', ['tab' => $res['module'] ?: 'generics'])
                ->with('success', "Backup '{$res['backup_id']}' restored! Restored rows: {$res['restored']}" . ($res['removed'] > 0 ? ", Removed newly created rows: {$res['removed']}" : '') . '.');
        } catch (\Throwable $e) {
            return redirect()
                ->route('admin.medicines.import-export.index')
                ->with('error', 'Rollback failed: ' . $e->getMessage());
        }
    }
}
