<?php

use App\Http\Controllers\AmbulanceController;
use App\Http\Controllers\BlogController;
use App\Http\Controllers\DoctorController;
use App\Http\Controllers\FavoriteController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\HospitalController;
use App\Http\Controllers\JoinController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\ReviewController;
use App\Http\Controllers\SpecialtyController;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\App;
use Illuminate\Support\Facades\Session;

// ── API Routes (Public) ────────────────────────────────────────
Route::name('api.')->prefix('api')->group(function () {
    Route::get('/districts', [\App\Http\Controllers\Api\LocationController::class, 'getDistricts'])->name('districts');
    Route::get('/areas', [\App\Http\Controllers\Api\LocationController::class, 'getAreas'])->name('areas');
    Route::get('/areas/{area}', [\App\Http\Controllers\Api\LocationController::class, 'show'])->name('areas.show');
    Route::get('/medicines/autocomplete', [\App\Http\Controllers\MedicineController::class, 'autocomplete'])->middleware('throttle:60,1')->name('medicines.autocomplete');
    Route::get('/v1/medicines', [\App\Http\Controllers\MedicineController::class, 'apiV1Index'])->middleware('throttle:60,1')->name('v1.medicines');
});

// ── Language Switcher ──────────────────────────────────────────
Route::get('/lang/{locale}', function ($locale) {
    if (in_array($locale, ['en', 'bn'])) {
        Session::put('locale', $locale);
        App::setLocale($locale);
    }
    return redirect()->back();
})->name('lang.switch');



// ── Public Routes ──────────────────────────────────────────────────
$publicRoutes = function () {

    Route::get('/', [HomeController::class, 'index'])->middleware('cache.response')->name('home');

    // PWA Manifest
    Route::get('/manifest.json', function () {
        $faviconUrl = setting('favicon') ? asset('storage/'.setting('favicon')) : asset('favicon.ico');
        $name = setting('site_name', 'DoctorBD24');
        
        return response()->json([
            'name' => $name,
            'short_name' => $name,
            'start_url' => '/',
            'display' => 'standalone',
            'background_color' => '#ffffff',
            'theme_color' => '#0A2540',
            'icons' => [
                [
                    'src' => $faviconUrl,
                    'sizes' => '192x192',
                    'type' => 'image/png',
                    'purpose' => 'any maskable'
                ],
                [
                    'src' => $faviconUrl,
                    'sizes' => '512x512',
                    'type' => 'image/png',
                    'purpose' => 'any maskable'
                ]
            ]
        ]);
    });

    // AI and LLM indexing files
    Route::get('/llms.txt', [\App\Http\Controllers\LlmsController::class, 'index'])->name('llms.txt');
    Route::get('/llms-full.txt', [\App\Http\Controllers\LlmsController::class, 'full'])->name('llms.full.txt');

    // Contact Page
    Route::get('/contact', [\App\Http\Controllers\PageController::class, 'contact'])->name('contact');
    Route::post('/contact', [\App\Http\Controllers\PageController::class, 'submitContact'])->name('contact.submit')->middleware('throttle:5,10');

    // ── Doctor Portal ──────────────────────
    Route::prefix('doctor')->middleware(['auth', 'role:doctor'])->name('doctor.')->group(function () {
        Route::get('/dashboard', [\App\Http\Controllers\Admin\AdminDashboardController::class, '__invoke'])->name('dashboard');
        Route::get('/profile', [\App\Http\Controllers\DoctorProfileController::class, 'edit'])->name('profile.edit');
        Route::put('/profile', [\App\Http\Controllers\DoctorProfileController::class, 'update'])->name('profile.update');
        Route::get('/reviews', [\App\Http\Controllers\ProviderReviewController::class, 'index'])->name('reviews.index');
    });

    // ── Hospital Portal ────────────────────
    Route::prefix('hospital')->middleware(['auth', 'role:hospital'])->name('hospital.')->group(function () {
        Route::get('/dashboard', [\App\Http\Controllers\Admin\AdminDashboardController::class, '__invoke'])->name('dashboard');
        Route::get('/profile', [\App\Http\Controllers\HospitalProfileController::class, 'edit'])->name('profile.edit');
        Route::put('/profile', [\App\Http\Controllers\HospitalProfileController::class, 'update'])->name('profile.update');
        Route::get('/reviews', [\App\Http\Controllers\ProviderReviewController::class, 'index'])->name('reviews.index');
    });

    Route::middleware(['cache.response'])->group(function () {
        Route::get('/doctors', [\App\Http\Controllers\DoctorController::class, 'index'])->name('doctors.index');
        Route::get('/doctor/{slug}/{tab?}', [\App\Http\Controllers\DoctorController::class, 'show'])->where('tab', 'overview|videos|blog')->name('doctors.show');
        Route::get('/hospitals', [\App\Http\Controllers\HospitalController::class, 'index'])->name('hospitals.index');
        Route::get('/hospital/{slug}/{tab?}', [\App\Http\Controllers\HospitalController::class, 'show'])->where('tab', 'overview|doctors|diagnostics|video|blog')->name('hospitals.show');
        Route::get('/hospital/{slug}/diagnostics/{service_slug}', [\App\Http\Controllers\HospitalController::class, 'showDiagnosticTest'])->name('hospitals.diagnostic.show');
        Route::get('/hospital/{hospital_slug}/video/{video_slug}', [\App\Http\Controllers\VideoController::class, 'show'])->name('video.show');
        Route::get('/doctor/{doctor_slug}/video/{video_slug}', [\App\Http\Controllers\VideoController::class, 'showDoctorVideo'])->name('doctor.video.show');
        Route::get('/specialties', [\App\Http\Controllers\SpecialtyController::class, 'index'])->name('specialties.index');
        Route::get('/ambulances', [\App\Http\Controllers\AmbulanceController::class, 'index'])->name('ambulances.index');
        Route::get('/ambulance/{slug}', [\App\Http\Controllers\AmbulanceController::class, 'resolve'])->name('ambulances.type');
        Route::get('/ambulance/{slug}', [\App\Http\Controllers\AmbulanceController::class, 'resolve'])->name('ambulances.show');
        Route::get('/blog', [\App\Http\Controllers\BlogController::class, 'index'])->name('blog.index');
        Route::get('/blog/{slug}', [\App\Http\Controllers\BlogController::class, 'show'])->name('blog.show');
        
        // Diseases & Conditions (Mayo Clinic Standard)
        Route::get('/diseases-conditions', [\App\Http\Controllers\DiseaseController::class, 'index'])->name('diseases.index');
        Route::get('/diseases-conditions/{slug}', [\App\Http\Controllers\DiseaseController::class, 'show'])->name('diseases.show');
        Route::get('/symptom-checker', [\App\Http\Controllers\SymptomCheckerController::class, 'index'])->name('symptom-checker.index');
        Route::post('/symptom-checker/check', [\App\Http\Controllers\SymptomCheckerController::class, 'check'])->name('symptom-checker.check');

        // Medicines Directory (DGDA Register Based)
        Route::get('/medicines', [\App\Http\Controllers\MedicineController::class, 'index'])->name('medicines.index');
        Route::get('/medicines/all', [\App\Http\Controllers\MedicineController::class, 'all'])->middleware('throttle:60,1')->name('medicines.all');
        Route::get('/medicine/{slug}', [\App\Http\Controllers\MedicineController::class, 'show'])->name('medicines.show');
        Route::get('/generics', [\App\Http\Controllers\MedicineController::class, 'genericsIndex'])->middleware('throttle:60,1')->name('medicines.generics.index');
        Route::get('/generic/{slug}', [\App\Http\Controllers\MedicineController::class, 'genericShow'])->name('medicines.generics.show');
        Route::get('/companies', [\App\Http\Controllers\MedicineController::class, 'companiesIndex'])->middleware('throttle:60,1')->name('medicines.companies.index');
        Route::get('/company/{slug}', [\App\Http\Controllers\MedicineController::class, 'companyShow'])->name('medicines.companies.show');
    });

    Route::post('/doctors/{doctor}/claim', [\App\Http\Controllers\ClaimRequestController::class, 'store'])->name('doctors.claim')->middleware('auth');
    Route::post('/hospitals/{hospital}/claim', [\App\Http\Controllers\ClaimRequestController::class, 'storeHospital'])->name('hospitals.claim')->middleware('auth');
    Route::post('/ambulances/{ambulance}/claim', [\App\Http\Controllers\ClaimRequestController::class, 'storeAmbulance'])->name('ambulances.claim')->middleware('auth');

    Route::get('/join/doctor', [\App\Http\Controllers\JoinController::class, 'doctorForm'])->name('join.doctor');
    Route::post('/join/doctor', [\App\Http\Controllers\JoinController::class, 'submitDoctor'])->name('join.doctor.submit')->middleware('throttle:5,10');
    Route::get('/join/hospital', [\App\Http\Controllers\JoinController::class, 'hospitalForm'])->name('join.hospital');
    Route::post('/join/hospital', [\App\Http\Controllers\JoinController::class, 'submitHospital'])->name('join.hospital.submit')->middleware('throttle:5,10');
};

// ── Sitemap & Robots ──────────────────────────────────────
Route::get('/sitemap.xml', [\App\Http\Controllers\SitemapController::class, 'index'])->name('sitemap');
Route::get('/sitemap/doctors.xml', [\App\Http\Controllers\SitemapController::class, 'doctors']);
Route::get('/sitemap/hospitals.xml', [\App\Http\Controllers\SitemapController::class, 'hospitals']);
Route::get('/sitemap/ambulances.xml', [\App\Http\Controllers\SitemapController::class, 'ambulances']);
Route::get('/sitemap/blog.xml', [\App\Http\Controllers\SitemapController::class, 'blog']);
Route::get('/sitemap/diseases.xml', [\App\Http\Controllers\SitemapController::class, 'diseases']);
Route::get('/sitemap/medicines.xml', [\App\Http\Controllers\SitemapController::class, 'medicines'])->middleware('throttle:20,1');
Route::get('/sitemap/medicines-{page}.xml', [\App\Http\Controllers\SitemapController::class, 'medicines'])->whereNumber('page')->middleware('throttle:20,1');
Route::get('/sitemap/pages-en.xml', [\App\Http\Controllers\SitemapController::class, 'pagesEn']);
Route::get('/sitemap/pages-bn.xml', [\App\Http\Controllers\SitemapController::class, 'pagesBn']);

Route::get('/robots.txt', function () {
    $default = "User-agent: *\nAllow: /\nDisallow: /admin\nDisallow: /login\nDisallow: /register\n\nSitemap: " . url('/sitemap.xml') . "\n";
    $content = \App\Models\Setting::get('robots_txt', $default);
    return response($content, 200)->header('Content-Type', 'text/plain');
});

// ── Authenticated User Routes ────────────────────────────────
require __DIR__.'/auth.php';
Route::prefix('bn')->name('bn.')->group(base_path('routes/auth.php'));

// ── Apply English Group ──────────────────────────────────────
Route::middleware([])->group($publicRoutes);

// ── Apply Bengali Group ──────────────────────────────────────
Route::prefix('bn')->name('bn.')->group($publicRoutes);

Route::middleware('auth')->group(function () {
    // User dashboard
    Route::get('/dashboard', [\App\Http\Controllers\UserDashboardController::class, 'index'])->name('user.dashboard');
    Route::patch('/dashboard/profile', [\App\Http\Controllers\UserDashboardController::class, 'updateProfile'])->name('user.profile.update');

    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');

    // Favorites
    Route::post('/favorites', [\App\Http\Controllers\FavoriteController::class, 'toggle'])->name('favorites.toggle');
    Route::get('/favorites/check', [\App\Http\Controllers\FavoriteController::class, 'check'])->name('favorites.check');
    Route::get('/favorites', [\App\Http\Controllers\FavoriteController::class, 'index'])->name('favorites.index');

    // Reviews
    Route::post('/reviews', [\App\Http\Controllers\ReviewController::class, 'store'])->name('reviews.store');
    Route::patch('/reviews/{review}', [\App\Http\Controllers\ReviewController::class, 'update'])->name('reviews.update');
    Route::delete('/reviews/{review}', [\App\Http\Controllers\ReviewController::class, 'destroy'])->name('reviews.destroy');
});

// Report Duplicate (Public or Auth)
Route::post('/report-duplicate', [\App\Http\Controllers\ReportDuplicateController::class, 'store'])->name('report-duplicate.store');




// (blog-posts moved into main admin group below)

// â”€â”€ Admin Routes â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€
Route::prefix('admin')
    ->name('admin.')
    ->middleware(['auth', 'role:admin|editor|moderator'])
    ->group(function () {
        Route::get('/', \App\Http\Controllers\Admin\AdminDashboardController::class)->name('dashboard');

        // System optimization route
        Route::get('/optimize-system', function () {
            \Illuminate\Support\Facades\Artisan::call('optimize:clear');
            if (class_exists(\Spatie\ResponseCache\Facades\ResponseCache::class)) {
                \Spatie\ResponseCache\Facades\ResponseCache::clear();
            }
            \Illuminate\Support\Facades\Artisan::call('optimize');
            \Illuminate\Support\Facades\Artisan::call('view:cache');
            return redirect()->back()->with('success', 'System optimized and Response Cache flushed successfully! All configuration and views have been cached for maximum performance.');
        })->name('optimize-system')->middleware('permission:manage settings');


        // Doctors
        Route::get('doctors/import-progress', [\App\Http\Controllers\Admin\AdminDoctorController::class, 'importProgress'])->name('doctors.import-progress')->middleware('permission:manage doctors');
        Route::post('doctors/import-popular', [\App\Http\Controllers\Admin\AdminDoctorController::class, 'importPopular'])->name('doctors.import-popular')->middleware('permission:manage doctors');
        Route::post('doctors/import', \App\Http\Controllers\Admin\DoctorImportController::class)->name('doctors.import')->middleware('permission:manage doctors');
        Route::post('doctors/bulk-action', [\App\Http\Controllers\Admin\AdminDoctorController::class, 'bulkAction'])->name('doctors.bulk-action')->middleware('permission:manage doctors');
        Route::resource('doctors', \App\Http\Controllers\Admin\AdminDoctorController::class)->middleware('permission:manage doctors');
        // Hospitals
        Route::post('hospitals/bulk-action', [\App\Http\Controllers\Admin\AdminHospitalController::class, 'bulkAction'])->name('hospitals.bulk-action')->middleware('permission:manage hospitals');
        Route::post('hospitals/fetch-video', [\App\Http\Controllers\Admin\AdminHospitalController::class, 'fetchVideoUrl'])->name('hospitals.fetch-video')->middleware('permission:manage hospitals');
        Route::post('hospitals/generate-video-description', [\App\Http\Controllers\Admin\AdminHospitalController::class, 'generateVideoDescription'])->name('hospitals.generate-video-description')->middleware('permission:manage hospitals');
        Route::post('hospitals/fetch-channel-videos', [\App\Http\Controllers\Admin\AdminHospitalController::class, 'fetchChannelVideos'])->name('hospitals.fetch-channel-videos')->middleware('permission:manage hospitals');
        Route::post('hospitals/fetch-blog', [\App\Http\Controllers\Admin\AdminHospitalController::class, 'fetchBlogUrl'])->name('hospitals.fetch-blog')->middleware('permission:manage hospitals');
        Route::post('hospitals/fetch-url-meta', [\App\Http\Controllers\Admin\AdminHospitalController::class, 'fetchUrlMeta'])->name('hospitals.fetch-url-meta')->middleware('permission:manage hospitals');
        Route::resource('hospitals', \App\Http\Controllers\Admin\AdminHospitalController::class)->middleware('permission:manage hospitals');
        // Hospital Services
        Route::get('hospitals/{hospital}/services', [\App\Http\Controllers\Admin\AdminHospitalServiceController::class, 'index'])->name('hospitals.services.index')->middleware('permission:manage hospitals');
        Route::post('hospitals/{hospital}/services/import', [\App\Http\Controllers\Admin\AdminHospitalServiceController::class, 'import'])->name('hospitals.services.import')->middleware('permission:manage hospitals');
        Route::post('hospitals/{hospital}/services/generate-ai', [\App\Http\Controllers\Admin\AdminHospitalServiceController::class, 'generateBiDescription'])->name('hospitals.services.generate-ai')->middleware('permission:manage hospitals');
        Route::post('hospitals/{hospital}/services', [\App\Http\Controllers\Admin\AdminHospitalServiceController::class, 'store'])->name('hospitals.services.store')->middleware('permission:manage hospitals');
        Route::put('hospitals/{hospital}/services/{service}', [\App\Http\Controllers\Admin\AdminHospitalServiceController::class, 'update'])->name('hospitals.services.update')->middleware('permission:manage hospitals');
        Route::delete('hospitals/{hospital}/services/clear', [\App\Http\Controllers\Admin\AdminHospitalServiceController::class, 'clearAll'])->name('hospitals.services.clear')->middleware('permission:manage hospitals');
        Route::delete('hospitals/{hospital}/services/{service}', [\App\Http\Controllers\Admin\AdminHospitalServiceController::class, 'destroy'])->name('hospitals.services.destroy')->middleware('permission:manage hospitals');
        // Ambulances
        Route::post('ambulances/bulk-action', [\App\Http\Controllers\Admin\AdminAmbulanceController::class, 'bulkAction'])->name('ambulances.bulk-action')->middleware('permission:manage ambulances');
        Route::resource('ambulances', \App\Http\Controllers\Admin\AdminAmbulanceController::class)->middleware('permission:manage ambulances');
        Route::resource('ambulance-types', \App\Http\Controllers\Admin\AmbulanceTypeController::class)->except('show')->middleware('permission:manage settings');
        Route::resource('ambulance-features', \App\Http\Controllers\Admin\AmbulanceFeatureController::class)->except('show')->middleware('permission:manage settings');
        // Diseases & Conditions
        Route::post('diseases/bulk-action', [\App\Http\Controllers\Admin\AdminDiseaseController::class, 'bulkAction'])->name('diseases.bulk-action')->middleware('permission:manage blog');
        Route::resource('diseases', \App\Http\Controllers\Admin\AdminDiseaseController::class)->middleware('permission:manage blog');

        // Symptoms & Checker Taxonomy
        Route::post('symptoms/bulk-action', [\App\Http\Controllers\Admin\AdminSymptomController::class, 'bulkAction'])->name('symptoms.bulk-action')->middleware('permission:manage blog');
        Route::resource('symptoms', \App\Http\Controllers\Admin\AdminSymptomController::class)->middleware('permission:manage blog');

        // Medicines & DGDA Auto-Scrape Backend + Full A-to-Z CMS
        Route::prefix('medicines')->name('medicines.')->middleware('role:admin|editor')->group(function () {
            Route::get('/', [\App\Http\Controllers\Admin\AdminMedicineScraperController::class, 'index'])->name('index');
            Route::get('/create', [\App\Http\Controllers\Admin\AdminMedicineCmsController::class, 'create'])->name('create');
            Route::post('/', [\App\Http\Controllers\Admin\AdminMedicineCmsController::class, 'store'])->name('store');

            // Generics 15-Section Bilingual CMS
            Route::get('/generics', [\App\Http\Controllers\Admin\AdminMedicineCmsController::class, 'genericsIndex'])->name('generics.index');
            Route::get('/generics/create', [\App\Http\Controllers\Admin\AdminMedicineCmsController::class, 'genericsCreate'])->name('generics.create');
            Route::post('/generics', [\App\Http\Controllers\Admin\AdminMedicineCmsController::class, 'genericsStore'])->name('generics.store');
            Route::get('/generics/{generic}/edit', [\App\Http\Controllers\Admin\AdminMedicineCmsController::class, 'genericsEdit'])->name('generics.edit');
            Route::put('/generics/{generic}', [\App\Http\Controllers\Admin\AdminMedicineCmsController::class, 'genericsUpdate'])->name('generics.update');
            Route::delete('/generics/{generic}', [\App\Http\Controllers\Admin\AdminMedicineCmsController::class, 'genericsDestroy'])->name('generics.destroy');

            // Companies CMS
            Route::get('/companies', [\App\Http\Controllers\Admin\AdminMedicineCmsController::class, 'companiesIndex'])->name('companies.index');
            Route::get('/companies/create', [\App\Http\Controllers\Admin\AdminMedicineCmsController::class, 'companiesCreate'])->name('companies.create');
            Route::post('/companies', [\App\Http\Controllers\Admin\AdminMedicineCmsController::class, 'companiesStore'])->name('companies.store');
            Route::get('/companies/{company}/edit', [\App\Http\Controllers\Admin\AdminMedicineCmsController::class, 'companiesEdit'])->name('companies.edit');
            Route::put('/companies/{company}', [\App\Http\Controllers\Admin\AdminMedicineCmsController::class, 'companiesUpdate'])->name('companies.update');
            Route::delete('/companies/{company}', [\App\Http\Controllers\Admin\AdminMedicineCmsController::class, 'companiesDestroy'])->name('companies.destroy');

            // Bengali Master Dictionary CMS
            Route::get('/bn-dictionary', [\App\Http\Controllers\Admin\AdminMedicineCmsController::class, 'bnDictionaryIndex'])->name('bn-dictionary.index');
            Route::post('/bn-dictionary', [\App\Http\Controllers\Admin\AdminMedicineCmsController::class, 'bnDictionaryStore'])->name('bn-dictionary.store');
            Route::put('/bn-dictionary/{entry}', [\App\Http\Controllers\Admin\AdminMedicineCmsController::class, 'bnDictionaryUpdate'])->name('bn-dictionary.update');
            Route::delete('/bn-dictionary/{entry}', [\App\Http\Controllers\Admin\AdminMedicineCmsController::class, 'bnDictionaryDestroy'])->name('bn-dictionary.destroy');
            Route::post('/bn-dictionary/autofill', [\App\Http\Controllers\Admin\AdminMedicineCmsController::class, 'bnDictionaryAutoFill'])->name('bn-dictionary.autofill');

            // Scraper & Verification
            Route::get('/scraper', [\App\Http\Controllers\Admin\AdminMedicineScraperController::class, 'scraper'])->name('scraper');
            Route::post('/scraper/inspect', [\App\Http\Controllers\Admin\AdminMedicineScraperController::class, 'inspectUrl'])->name('scraper.inspect');
            Route::post('/scraper/save-single', [\App\Http\Controllers\Admin\AdminMedicineScraperController::class, 'saveSinglePrice'])->name('scraper.save-single');
            Route::post('/scraper/start-bulk', [\App\Http\Controllers\Admin\AdminMedicineScraperController::class, 'startBulk'])->name('scraper.start-bulk');
            Route::get('/scraper/runs/{run}', [\App\Http\Controllers\Admin\AdminMedicineScraperController::class, 'showRun'])->name('scraper.run');
            Route::get('/scraper/runs/{run}/status', [\App\Http\Controllers\Admin\AdminMedicineScraperController::class, 'runStatus'])->name('scraper.run-status');
            Route::get('/scraper/runs/{run}/csv', [\App\Http\Controllers\Admin\AdminMedicineScraperController::class, 'downloadRunCsv'])->name('scraper.run-csv');
            Route::get('/verification', [\App\Http\Controllers\Admin\AdminMedicineScraperController::class, 'verification'])->name('verification');
            Route::post('/verification/medicine/{medicine}', [\App\Http\Controllers\Admin\AdminMedicineScraperController::class, 'confirmMedicineStatus'])->name('verification.medicine');
            Route::post('/verification/company/{company}', [\App\Http\Controllers\Admin\AdminMedicineScraperController::class, 'confirmCompanyStatus'])->name('verification.company');

            // Bulk Export / Import (XLSX) & Image ZIP Auto-Match
            Route::get('/import-export', [\App\Http\Controllers\Admin\AdminMedicineImportExportController::class, 'index'])->name('import-export.index');
            Route::get('/import-export/export/{module}', [\App\Http\Controllers\Admin\AdminMedicineImportExportController::class, 'export'])->name('import-export.export');
            Route::get('/import-export/template/{module}', [\App\Http\Controllers\Admin\AdminMedicineImportExportController::class, 'template'])->name('import-export.template');
            Route::post('/import-export/preview/{module}', [\App\Http\Controllers\Admin\AdminMedicineImportExportController::class, 'previewImport'])->name('import-export.preview');
            Route::post('/import-export/commit', [\App\Http\Controllers\Admin\AdminMedicineImportExportController::class, 'commitImport'])->name('import-export.commit');
            Route::post('/import-export/images-zip', [\App\Http\Controllers\Admin\AdminMedicineImportExportController::class, 'importImagesZip'])->name('import-export.images-zip');
            Route::post('/import-export/backups/{backupId}/restore', [\App\Http\Controllers\Admin\AdminMedicineImportExportController::class, 'restoreBackup'])->name('import-export.restore');

            // Individual Medicine Edit / Update / Delete / Rerun (placed after static prefixes)
            Route::get('/{medicine}/edit', [\App\Http\Controllers\Admin\AdminMedicineCmsController::class, 'edit'])->name('edit');
            Route::put('/{medicine}', [\App\Http\Controllers\Admin\AdminMedicineCmsController::class, 'update'])->name('update');
            Route::delete('/{medicine}', [\App\Http\Controllers\Admin\AdminMedicineCmsController::class, 'destroy'])->name('destroy');
            Route::post('/{medicine}/rerun', [\App\Http\Controllers\Admin\AdminMedicineScraperController::class, 'rerunSingle'])->name('rerun-single');
        });

        // Specialties
        Route::resource('specialties', \App\Http\Controllers\Admin\AdminSpecialtyController::class)->middleware('permission:manage settings');
        // Locations
        Route::get('locations', [\App\Http\Controllers\Admin\AdminLocationController::class, 'index'])->name('locations.index')->middleware('permission:manage settings');
        Route::post('locations/divisions', [\App\Http\Controllers\Admin\AdminLocationController::class, 'storeDivision'])->name('locations.divisions.store')->middleware('permission:manage settings');
        Route::put('locations/divisions/{division}', [\App\Http\Controllers\Admin\AdminLocationController::class, 'updateDivision'])->name('locations.divisions.update')->middleware('permission:manage settings');
        Route::delete('locations/divisions/{division}', [\App\Http\Controllers\Admin\AdminLocationController::class, 'destroyDivision'])->name('locations.divisions.destroy')->middleware('permission:manage settings');
        Route::post('locations/districts', [\App\Http\Controllers\Admin\AdminLocationController::class, 'storeDistrict'])->name('locations.districts.store')->middleware('permission:manage settings');
        Route::put('locations/districts/{district}', [\App\Http\Controllers\Admin\AdminLocationController::class, 'updateDistrict'])->name('locations.districts.update')->middleware('permission:manage settings');
        Route::delete('locations/districts/{district}', [\App\Http\Controllers\Admin\AdminLocationController::class, 'destroyDistrict'])->name('locations.districts.destroy')->middleware('permission:manage settings');
        Route::post('locations/areas', [\App\Http\Controllers\Admin\AdminLocationController::class, 'storeArea'])->name('locations.areas.store')->middleware('permission:manage settings');
        Route::put('locations/areas/{area}', [\App\Http\Controllers\Admin\AdminLocationController::class, 'updateArea'])->name('locations.areas.update')->middleware('permission:manage settings');
        Route::delete('locations/areas/{area}', [\App\Http\Controllers\Admin\AdminLocationController::class, 'destroyArea'])->name('locations.areas.destroy')->middleware('permission:manage settings');

        // Join Requests
        Route::get('join-requests', [\App\Http\Controllers\Admin\AdminJoinRequestController::class, 'index'])->name('join-requests.index')->middleware('permission:manage users');
        Route::get('join-requests/{id}', [\App\Http\Controllers\Admin\AdminJoinRequestController::class, 'show'])->whereNumber('id')->name('join-requests.show')->middleware('permission:manage users');
        Route::get('join-requests/{id}/document', [\App\Http\Controllers\Admin\AdminJoinRequestController::class, 'downloadDocument'])->whereNumber('id')->name('join-requests.document')->middleware('permission:manage users');
        Route::post('join-requests/{id}/onboard', [\App\Http\Controllers\Admin\AdminJoinRequestController::class, 'approveAndOnboard'])->whereNumber('id')->name('join-requests.onboard')->middleware('permission:manage users');
        Route::patch('join-requests/{id}/note', [\App\Http\Controllers\Admin\AdminJoinRequestController::class, 'updateNote'])->whereNumber('id')->name('join-requests.note')->middleware('permission:manage users');
        Route::patch('join-requests/{id}/{action}', [\App\Http\Controllers\Admin\AdminJoinRequestController::class, 'updateStatus'])->whereNumber('id')->whereIn('action', ['approve', 'reject', 'pending'])->name('join-requests.status')->middleware('permission:manage users');
        Route::delete('join-requests/{id}', [\App\Http\Controllers\Admin\AdminJoinRequestController::class, 'destroy'])->whereNumber('id')->name('join-requests.destroy')->middleware('permission:manage users');
        // Reviews
        Route::get('reviews', \App\Http\Controllers\Admin\AdminReviewController::class . '@index')->name('reviews.index')->middleware('permission:manage reviews');
        Route::patch('reviews/{review}/approve', \App\Http\Controllers\Admin\AdminReviewController::class . '@approve')->name('reviews.approve')->middleware('permission:manage reviews');
        Route::delete('reviews/{review}', \App\Http\Controllers\Admin\AdminReviewController::class . '@destroy')->name('reviews.destroy')->middleware('permission:manage reviews');

        // Settings
        Route::get('settings', [\App\Http\Controllers\Admin\AdminSettingsController::class, 'index'])->name('settings.index')->middleware('permission:manage settings');
        Route::put('settings', [\App\Http\Controllers\Admin\AdminSettingsController::class, 'update'])->name('settings.update')->middleware('permission:manage settings');

        // System Updater
        Route::get('updater', [\App\Http\Controllers\Admin\SystemUpdaterController::class, 'index'])->name('updater.index')->middleware('role:admin');
        Route::post('updater/run', [\App\Http\Controllers\Admin\SystemUpdaterController::class, 'run'])->name('updater.run')->middleware('role:admin');


        // AI Agent Settings & Generator Endpoint
        Route::get('ai-settings', [\App\Http\Controllers\Admin\AiSettingController::class, 'index'])->name('ai-settings.index')->middleware('permission:manage settings');
        Route::get('ai-prompts', [\App\Http\Controllers\Admin\AiSettingController::class, 'prompts'])->name('ai-prompts.index')->middleware('permission:manage settings');
        Route::put('ai-prompts', [\App\Http\Controllers\Admin\AiSettingController::class, 'promptsUpdate'])->name('ai-prompts.update')->middleware('permission:manage settings');
        Route::put('ai-settings', [\App\Http\Controllers\Admin\AiSettingController::class, 'update'])->name('ai-settings.update')->middleware('permission:manage settings');
        Route::post('ai/generate', [\App\Http\Controllers\Admin\AIGeneratorController::class, 'generate'])->name('ai.generate');
        Route::post('ai/translate', [\App\Http\Controllers\Admin\AIGeneratorController::class, 'translate'])->name('ai.translate');
        Route::post('ai/save-prompts', [\App\Http\Controllers\Admin\AIGeneratorController::class, 'savePrompts'])->name('ai.save-prompts');

        // Programmatic SEO
        Route::post('seo-landing-pages/sync-all', [\App\Http\Controllers\Admin\SeoLandingPageController::class, 'syncAll'])->name('seo-landing-pages.sync')->middleware('permission:manage settings');
        Route::resource('seo-landing-pages', \App\Http\Controllers\Admin\SeoLandingPageController::class)->middleware('permission:manage settings');

        // Activity Logs
        Route::get('activity-logs', [\App\Http\Controllers\Admin\AdminActivityLogController::class, 'index'])->name('activity-logs.index')->middleware('permission:manage settings');

        // Users
        Route::get('users', [\App\Http\Controllers\Admin\AdminUserController::class, 'index'])->name('users.index')->middleware('permission:manage users');
        Route::patch('users/{user}/role', [\App\Http\Controllers\Admin\AdminUserController::class, 'updateRole'])->name('users.role')->middleware('permission:manage users');
        Route::patch('users/{user}/toggle-ban', [\App\Http\Controllers\Admin\AdminUserController::class, 'toggleBan'])->name('users.toggle-ban')->middleware('permission:manage users');
        Route::delete('users/{user}', [\App\Http\Controllers\Admin\AdminUserController::class, 'destroy'])->name('users.destroy')->middleware('permission:manage users');

        // Roles & Permissions
        Route::resource('roles', \App\Http\Controllers\Admin\AdminRoleController::class)->except('show')->middleware('permission:manage roles');

        // Duplicates Manager
        Route::get('duplicates', [\App\Http\Controllers\Admin\DuplicateManagerController::class, 'index'])->name('duplicates.index')->middleware('role:admin');
        Route::get('duplicates/search', [\App\Http\Controllers\Admin\DuplicateManagerController::class, 'search'])->name('duplicates.search')->middleware('role:admin');
        Route::post('duplicates/merge', [\App\Http\Controllers\Admin\DuplicateManagerController::class, 'merge'])->name('duplicates.merge')->middleware('role:admin');
        Route::post('duplicates/ignore', [\App\Http\Controllers\Admin\DuplicateManagerController::class, 'ignore'])->name('duplicates.ignore')->middleware('role:admin');


        // Redirect Logs
        Route::resource('redirect-logs', \App\Http\Controllers\Admin\RedirectLogController::class)->only(['index', 'store', 'destroy'])->middleware('role:admin');

        // Claim Requests
        Route::get('claim-requests', [\App\Http\Controllers\Admin\AdminClaimRequestController::class, 'index'])->name('claim-requests.index')->middleware('permission:manage claims');
        Route::patch('claim-requests/{claimRequest}/status', [\App\Http\Controllers\Admin\AdminClaimRequestController::class, 'updateStatus'])->name('claim-requests.status')->middleware('permission:manage claims');

        // Advertisements
        Route::resource('advertisements', \App\Http\Controllers\Admin\AdminAdvertisementController::class)->middleware('permission:manage settings');
        
        // Media Library
        Route::get('media', [\App\Http\Controllers\Admin\AdminMediaController::class, 'index'])->name('media.index')->middleware('role:admin');
        Route::post('media/rename', [\App\Http\Controllers\Admin\AdminMediaController::class, 'rename'])->name('media.rename')->middleware('role:admin');
        Route::post('media/bulk-delete', [\App\Http\Controllers\Admin\AdminMediaController::class, 'bulkDelete'])->name('media.bulk-delete')->middleware('role:admin');
        Route::post('media/optimize-batch', [\App\Http\Controllers\Admin\AdminMediaController::class, 'optimizeBatch'])->name('media.optimize.batch')->middleware('role:admin');

        // Contact Messages
        Route::get('contact-messages', [\App\Http\Controllers\Admin\AdminContactMessageController::class, 'index'])->name('contact-messages.index')->middleware('permission:manage users');
        Route::get('contact-messages/{contact_message}', [\App\Http\Controllers\Admin\AdminContactMessageController::class, 'show'])->name('contact-messages.show')->middleware('permission:manage users');
        Route::patch('contact-messages/{contact_message}/status', [\App\Http\Controllers\Admin\AdminContactMessageController::class, 'updateStatus'])->name('contact-messages.status')->middleware('permission:manage users');
        Route::delete('contact-messages/{contact_message}', [\App\Http\Controllers\Admin\AdminContactMessageController::class, 'destroy'])->name('contact-messages.destroy')->middleware('permission:manage users');
        
        // Blog Posts
        Route::post('blog-posts/bulk-action', [\App\Http\Controllers\Admin\AdminBlogController::class, 'bulkAction'])->name('blog-posts.bulk-action')->middleware('permission:manage blog');
        Route::post('blog-posts/upload-image', [\App\Http\Controllers\Admin\AdminBlogController::class, 'uploadImage'])->name('blog-posts.upload-image')->middleware('permission:manage blog');
        Route::delete('blog-posts/empty-trash', [\App\Http\Controllers\Admin\AdminBlogController::class, 'emptyTrash'])->name('blog-posts.empty-trash')->middleware('permission:manage blog');
        Route::post('blog-posts/{id}/restore', [\App\Http\Controllers\Admin\AdminBlogController::class, 'restore'])->name('blog-posts.restore')->middleware('permission:manage blog');
        Route::delete('blog-posts/{id}/force-delete', [\App\Http\Controllers\Admin\AdminBlogController::class, 'forceDelete'])->name('blog-posts.force-delete')->middleware('permission:manage blog');
        Route::resource('blog-posts', \App\Http\Controllers\Admin\AdminBlogController::class)->middleware('permission:manage blog');

        // Blog Categories
        Route::resource('blog-categories', \App\Http\Controllers\Admin\AdminBlogCategoryController::class)->middleware('permission:manage settings');

        // Bulk Import & Templates
        Route::prefix('import')->name('import.')->group(function () {
            Route::post('hospitals', [\App\Http\Controllers\Admin\BulkImportController::class, 'hospital'])->name('hospitals');
            Route::post('ambulances', [\App\Http\Controllers\Admin\BulkImportController::class, 'ambulance'])->name('ambulances');
            Route::post('blog-posts', [\App\Http\Controllers\Admin\BulkImportController::class, 'blogPost'])->name('blog-posts');
            Route::post('locations', [\App\Http\Controllers\Admin\BulkImportController::class, 'location'])->name('locations');
            Route::post('doctors', [\App\Http\Controllers\Admin\BulkImportController::class, 'doctor'])->name('doctors');
        });

        Route::prefix('templates')->name('templates.')->group(function () {
            Route::get('hospital', [\App\Http\Controllers\Admin\TemplateController::class, 'hospital'])->name('hospital');
            Route::get('ambulance', [\App\Http\Controllers\Admin\TemplateController::class, 'ambulance'])->name('ambulance');
            Route::get('blog-post', [\App\Http\Controllers\Admin\TemplateController::class, 'blogPost'])->name('blog-post');
            Route::get('location', [\App\Http\Controllers\Admin\TemplateController::class, 'location'])->name('location');
            Route::get('doctor', [\App\Http\Controllers\Admin\TemplateController::class, 'doctor'])->name('doctor');
        });

        // Pages
        Route::resource('pages', \App\Http\Controllers\Admin\AdminPageController::class)->middleware('permission:manage settings');
    });



// ─── Legacy Image SEO Redirect Route ────────────────────
// Catch 404s for .jpg/.png in storage and 301 redirect to .webp version
Route::get('storage/{path}', function ($path) {
    if (preg_match('/\.(jpg|jpeg|png)$/i', $path)) {
        $webpPath = preg_replace('/\.(jpg|jpeg|png)$/i', '.webp', $path);
        
        if (\Illuminate\Support\Facades\Storage::disk('public')->exists($webpPath)) {
            return redirect(\Illuminate\Support\Facades\Storage::disk('public')->url($webpPath), 301);
        }
    }
    abort(404);
})->where('path', '.*');

// ─── Dynamic Pages (Catch-All) ────────────────────────
// Must be at the absolute bottom so it doesn't swallow other routes!
Route::get('/{slug}', [\App\Http\Controllers\PageController::class, 'show'])->name('page.show');
Route::prefix('bn')->name('bn.')->group(function () {
    Route::get('/{slug}', [\App\Http\Controllers\PageController::class, 'show'])->name('page.show');
});

// ─── System Fallback Redirects for Legacy URLs (SEO) ──
Route::fallback(function () {
    $path = request()->path();

    if (str_starts_with($path, 'doctor/')) return redirect('/doctors', 301);
    if (str_starts_with($path, 'doctors-list')) return redirect('/doctors', 301);
    if (str_starts_with($path, 'hospital_tag/') || str_starts_with($path, 'hospital-category/') || str_starts_with($path, 'hospital/')) return redirect('/hospitals', 301);
    if (str_starts_with($path, 'ambulance/')) return redirect('/ambulances', 301);
    if (str_starts_with($path, 'speciality/')) return redirect('/specialties', 301);
    if (str_starts_with($path, 'category/') || str_starts_with($path, 'tag/')) return redirect('/blog', 301);

    abort(404);
});
