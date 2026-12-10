<?php

namespace Tests\Feature;

use App\Models\Medicine;
use App\Models\MedicineBnDictionary;
use App\Models\MedicineCategory;
use App\Models\MedicineCompany;
use App\Models\MedicineGeneric;
use App\Models\User;
use App\Services\MedicineExcelService;
use App\Services\MedicineImageZipService;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Spatie\Permission\Models\Role;
use Tests\TestCase;
use ZipArchive;

class MedicineImportExportTest extends TestCase
{
    use DatabaseTransactions;

    private function adminUser(): User
    {
        Role::firstOrCreate(['name' => 'admin', 'guard_name' => 'web']);
        $user = User::factory()->create();
        $user->assignRole('admin');
        return $user;
    }

    private function createTempXlsx(array $headers, array $rows): string
    {
        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->fromArray($headers, null, 'A1');
        $sheet->fromArray($rows, null, 'A2');

        $path = storage_path('app/test_import_' . uniqid() . '.xlsx');
        (new Xlsx($spreadsheet))->save($path);
        $spreadsheet->disconnectWorksheets();

        return $path;
    }

    public function test_all_four_admin_pages_show_export_and_import_buttons(): void
    {
        $admin = $this->adminUser();

        foreach ([
            '/admin/medicines/generics',
            '/admin/medicines',
            '/admin/medicines/companies',
            '/admin/medicines/bn-dictionary',
            '/admin/medicines/import-export',
        ] as $url) {
            $res = $this->actingAs($admin)->get($url);
            $res->assertOk();
            if ($url !== '/admin/medicines/import-export') {
                $res->assertSee('Export XLSX');
                $res->assertSee('Import XLSX');
            }
        }
    }

    public function test_all_four_xlsx_exports_have_exact_required_headers(): void
    {
        $service = app(MedicineExcelService::class);

        $expected = [
            'generics' => ['SL', 'Generic Name EN', 'Generic Name BN', 'Slug', 'Category', 'Brands Count', 'EN Clinical Status', 'BN Clinical Status', 'Image Status', 'SEO Status'],
            'companies' => ['SL', 'Company Name EN', 'Company Name BN', 'Slug', 'Site/Licence No', 'Total Brands'],
            'bn-dictionary' => ['Term EN', 'Term BN', 'Type'],
        ];

        foreach ($expected as $module => $cols) {
            $file = match ($module) {
                'generics' => $service->exportGenerics(['q' => 'paracetamol']),
                'companies' => $service->exportCompanies(['q' => 'square']),
                'bn-dictionary' => $service->exportBnDictionary(['type' => 'dosage_form']),
            };

            $this->assertFileExists($file);
            $sheet = IOFactory::load($file)->getActiveSheet();
            $headerRow = $sheet->toArray(null, true, true, false)[0] ?? [];
            $this->assertSame($cols, $headerRow, "Header mismatch for {$module}");
            @unlink($file);
        }

        // Medicines filtered export check (fast & exact headers)
        $medFile = $service->exportMedicines(['q' => 'Napa']);
        $this->assertFileExists($medFile);
        $medHeader = IOFactory::load($medFile)->getActiveSheet()->toArray(null, true, true, false)[0] ?? [];
        $this->assertSame(
            ['SL', 'Brand Name', 'Generic', 'Strength', 'Dosage Form', 'Company', 'DAR No', 'MRP', 'Price Status', 'Slug', 'Generic Slug'],
            $medHeader
        );
        @unlink($medFile);
    }

    public function test_import_validation_blocks_wrong_slug_empty_name_duplicates_and_external_images(): void
    {
        $generic = MedicineGeneric::create([
            'name' => 'Test Generic Alpha',
            'slug' => 'test-generic-alpha-val',
        ]);

        $xlsx = $this->createTempXlsx(
            ['Slug', 'Generic Name EN', 'Uses EN', 'Image File Name', 'Status'],
            [
                ['non-existent-slug-xyz', 'Missing One', 'Test use', '', 'Done'],
                [$generic->slug, '', 'Empty name test', '', 'Done'],
                [$generic->slug, 'Test Generic Alpha', 'Duplicate row', 'https://other-site.com/pic.jpg', 'Done'],
            ]
        );

        $service = app(MedicineExcelService::class);
        $preview = $service->stageAndValidate('generics', $xlsx, 'bad.xlsx');
        @unlink($xlsx);

        $this->assertFalse($preview['can_import']);
        $this->assertSame(3, $preview['error_count']);
        $this->assertStringContainsString('not found', implode(' ', $preview['rows'][0]['errors']));
        $this->assertStringContainsString('Name cannot be empty', implode(' ', $preview['rows'][1]['errors']));
        $this->assertStringContainsString('Duplicate slug', implode(' ', $preview['rows'][2]['errors']));
        $this->assertStringContainsString('External image URLs', implode(' ', $preview['rows'][2]['errors']));

        $this->expectException(\RuntimeException::class);
        $service->commitStagedImport($preview['token']);
    }

    public function test_generics_import_updates_nondestructively_creates_backup_and_rolls_back_cleanly(): void
    {
        $g1 = MedicineGeneric::create([
            'name' => 'Test Generic Import One',
            'slug' => 'test-generic-import-one',
            'indication' => 'Original indication',
            'storage' => 'Original storage keep me',
        ]);
        $g2 = MedicineGeneric::create([
            'name' => 'Test Generic Untouched',
            'slug' => 'test-generic-untouched',
            'indication' => 'Must never change',
        ]);

        $xlsx = $this->createTempXlsx(
            [
                'Slug', 'Generic Name EN', 'Generic Name BN',
                'Uses EN', 'Uses BN', 'How It Works EN', 'How It Works BN',
                'Dosage Guide EN', 'Dosage Guide BN', 'Side Effects EN', 'Side Effects BN',
                'Storage EN', 'Image File Name', 'Image Alt EN', 'Image Alt BN',
                'SEO Title', 'SEO Description', 'SEO Keywords', 'Status',
            ],
            [
                [
                    $g1->slug, 'Test Generic Import One', 'টেস্ট জেনেরিক এক',
                    'Updated uses EN', 'আপডেট ব্যবহার', 'Updated MOA EN', 'কাজের ধরন',
                    'Usually once daily. Always take as directed by a registered doctor.',
                    'সাধারণত দিনে ১ বার। ডাক্তারের পরামর্শ অনুযায়ী সেবন করুন।',
                    "Mild nausea\nHeadache", 'হালকা বমিভাব',
                    '', // blank cell MUST NOT erase existing storage!
                    'test-generic-import-one.webp', 'Test Generic Tablet', 'টেস্ট জেনেরিক ট্যাবলেট',
                    'Test Generic SEO Title', 'Test Generic SEO Desc', 'test, generic', 'Done',
                ],
            ]
        );

        $service = app(MedicineExcelService::class);
        $preview = $service->stageAndValidate('generics', $xlsx, 'good.xlsx');
        @unlink($xlsx);

        $this->assertTrue($preview['can_import']);
        $this->assertSame(0, $preview['error_count']);
        $this->assertSame(1, $preview['update_count']);

        $report = $service->commitStagedImport($preview['token'], null);
        $this->assertSame(1, $report['updated']);
        $this->assertSame(0, $report['errors']);
        $this->assertNotEmpty($report['backup_id']);

        $g1->refresh();
        $g2->refresh();

        $this->assertSame('Updated uses EN', $g1->indication);
        $this->assertSame('আপডেট ব্যবহার', $g1->uses_bn);
        $this->assertSame('Original storage keep me', $g1->storage); // non-destructive!
        $this->assertSame(['Mild nausea', 'Headache'], $g1->side_effects);
        $this->assertSame('Test Generic Tablet', $g1->image_alt_en);
        $this->assertSame('Done', $g1->content_status);
        $this->assertSame('Must never change', $g2->indication); // untouched row!

        // Test one-click Rollback
        $restored = $service->restoreBackup($report['backup_id']);
        $this->assertSame(1, $restored['restored']);

        $g1->refresh();
        $this->assertSame('Original indication', $g1->indication);
        $this->assertNull($g1->uses_bn);
        $this->assertNull($g1->content_status);

        // Clean up test backup file
        @unlink(storage_path("app/medicine_backups/{$report['backup_id']}.json"));
    }

    public function test_image_zip_auto_matches_generic_and_medicine_and_ignores_unmatched(): void
    {
        Storage::fake('public');

        $cat = MedicineCategory::firstOrCreate(
            ['slug' => 'allopathic'],
            ['name' => 'Allopathic', 'dgda_main_url' => 'http://180.211.137.202:9310/Allopathic']
        );
        $gen = MedicineGeneric::create([
            'name' => 'Zip Test Generic',
            'slug' => 'zip-test-generic-slug',
        ]);
        $med = Medicine::create([
            'category_id' => $cat->id,
            'generic_id' => $gen->id,
            'slug' => 'zip-test-brand-500-mg',
            'brand_name' => 'ZipTestBrand',
            'strength' => '500 mg',
            'dosage_form' => 'Tablet',
            'is_published' => true,
        ]);

        $zipPath = storage_path('app/test_images_' . uniqid() . '.zip');
        $zip = new ZipArchive();
        $zip->open($zipPath, ZipArchive::CREATE | ZipArchive::OVERWRITE);
        $zip->addFromString('zip-test-generic-slug.webp', 'FAKE_WEBP_BYTES');
        $zip->addFromString('zip-test-brand-500-mg.jpg', 'FAKE_JPG_BYTES');
        $zip->addFromString('unknown-file-999.png', 'UNMATCHED_BYTES');
        $zip->close();

        $zipService = app(MedicineImageZipService::class);
        $report = $zipService->importZip($zipPath, 'auto', null);
        @unlink($zipPath);

        $this->assertSame(1, $report['matched_generics']);
        $this->assertSame(1, $report['matched_medicines']);
        $this->assertSame(1, $report['unmatched_count']);
        $this->assertSame(['unknown-file-999.png'], $report['unmatched_files']);

        $gen->refresh();
        $med->refresh();
        $this->assertSame('medicines/generics/zip-test-generic-slug.webp', $gen->image);
        $this->assertContains('medicines/brands/zip-test-brand-500-mg.jpg', $med->images ?? []);

        Storage::disk('public')->assertExists('medicines/generics/zip-test-generic-slug.webp');
        Storage::disk('public')->assertExists('medicines/brands/zip-test-brand-500-mg.jpg');

        foreach ($report['backup_ids'] as $bid) {
            @unlink(storage_path("app/medicine_backups/{$bid}.json"));
        }
    }
}
