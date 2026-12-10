<?php

namespace Tests\Feature;

use App\Models\Medicine;
use App\Models\MedicineCategory;
use App\Models\MedicineCompany;
use App\Models\MedicineGeneric;
use App\Models\User;
use App\Services\DgdaScraperService;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class DgdaMedicineScraperTest extends TestCase
{
    use DatabaseTransactions;

    public function test_url_validation_allows_only_official_dgda_links(): void
    {
        $scraper = app(DgdaScraperService::class);

        $allo = $scraper->validateAndClassifyUrl('http://180.211.137.202:9310/Allopathic/?Medicine_Information');
        $this->assertSame('allopathic_list', $allo['type']);

        $price = $scraper->validateAndClassifyUrl('http://180.211.137.202:9310/Allopathic/?Medicine_Price_Detail/ACI/Acical/Calcium/00001');
        $this->assertSame('price_detail', $price['type']);

        $herbal = $scraper->validateAndClassifyUrl('http://180.211.137.202:9310/OtherTMS/?CommonPage/Herbal Medicine/H');
        $this->assertSame('traditional_list', $herbal['type']);
        $this->assertSame('herbal', $herbal['category_slug']);

        $this->expectException(\RuntimeException::class);
        $scraper->validateAndClassifyUrl('https://medex.com.bd/brands/1/napa-500-mg-tablet');
    }

    public function test_clean_generic_strength_and_company_division_normalization(): void
    {
        $scraper = app(DgdaScraperService::class);

        [$gen, $str] = $scraper->splitGenericAndStrength('Calcium Carbonate ? 1250 mg /');
        $this->assertSame('Calcium Carbonate', $gen);
        $this->assertSame('1250 mg', $str);

        [$gen2, $str2] = $scraper->splitGenericAndStrength('Paracetamol 500 mg + Caffeine 65 mg');
        $this->assertSame('Paracetamol + Caffeine', $gen2);
        $this->assertSame('500 mg + 65 mg', $str2);

        $this->assertSame('Square Pharmaceuticals PLC, (Chemical Division)', $scraper->normalizeCompanyName('Square Pharmaceuticals PLC, (Chemical Division) ?'));
        $this->assertSame('Incepta Pharmaceuticals Ltd.', $scraper->normalizeCompanyName('Incepta Pharmaceuticals Ld.'));

        $this->assertSame(4.01, $scraper->parsePriceNumber('4.01 TK'));
        $this->assertNull($scraper->parsePriceNumber('N/A'));
    }

    public function test_removed_medicine_requires_admin_confirmation_before_public_badge(): void
    {
        MedicineCategory::ensureDefaultCategories();
        $category = MedicineCategory::where('slug', 'allopathic')->firstOrFail();

        $role = Role::firstOrCreate(['name' => 'admin']);
        $admin = User::factory()->create();
        $admin->assignRole($role);

        $company = MedicineCompany::create([
            'name' => 'Test Pharma Ltd.',
            'slug' => 'test-pharma-' . uniqid(),
            'company_status' => 'suspended_or_expired_candidate',
        ]);

        $medicine = Medicine::create([
            'category_id' => $category->id,
            'company_id' => $company->id,
            'dar_no' => 'TEST-DAR-' . uniqid(),
            'slug' => 'test-med-' . uniqid(),
            'brand_name' => 'TestMed',
            'dgda_status' => 'removed_from_dgda',
        ]);

        $this->assertFalse($medicine->showsPublicRemovedBadge());
        $this->assertFalse($company->showsPublicWarningBadge());

        $this->actingAs($admin)
            ->post(route('admin.medicines.verification.medicine', $medicine), ['action' => 'confirm_removed'])
            ->assertRedirect();

        $medicine->refresh();
        $this->assertTrue($medicine->showsPublicRemovedBadge());
    }

    public function test_all_admin_medicine_pages_are_english_only_and_render_cleanly(): void
    {
        MedicineCategory::ensureDefaultCategories();
        $role = Role::firstOrCreate(['name' => 'admin']);
        $admin = User::factory()->create();
        $admin->assignRole($role);

        $med = Medicine::first();
        $gen = MedicineGeneric::first();
        $comp = MedicineCompany::first();

        $routes = array_filter([
            route('admin.medicines.scraper'),
            route('admin.medicines.index'),
            route('admin.medicines.create'),
            $med ? route('admin.medicines.edit', $med) : null,
            route('admin.medicines.generics.index'),
            route('admin.medicines.generics.create'),
            $gen ? route('admin.medicines.generics.edit', $gen) : null,
            route('admin.medicines.companies.index'),
            route('admin.medicines.companies.create'),
            $comp ? route('admin.medicines.companies.edit', $comp) : null,
            route('admin.medicines.bn-dictionary.index'),
            route('admin.medicines.verification'),
        ]);

        foreach ($routes as $url) {
            $res = $this->actingAs($admin)->get($url);
            $res->assertOk();
            $html = $res->getContent();
            if (!str_contains($url, 'bn-dictionary') && preg_match('/<main[^>]*>(.*?)<\/main>/is', $html, $m)) {
                // Strip input/textarea user-content values; Admin UI chrome/labels must stay 100% English
                $chromeOnly = preg_replace('/<textarea[^>]*>.*?<\/textarea>/is', '', $m[1]);
                $chromeOnly = preg_replace('/<input[^>]*>/is', '', $chromeOnly);
                $this->assertDoesNotMatchRegularExpression('/(?!\x{09F3})[\x{0980}-\x{09FF}]/u', $chromeOnly, "Found unexpected Bengali UI chrome on Admin page {$url}");
            }
        }
    }

    public function test_company_license_fields_seo_fields_and_bengali_dictionary_work_end_to_end(): void
    {
        MedicineCategory::ensureDefaultCategories();
        $category = MedicineCategory::where('slug', 'allopathic')->firstOrFail();
        $role = Role::firstOrCreate(['name' => 'admin']);
        $admin = User::factory()->create();
        $admin->assignRole($role);

        // 1. Company License + SEO
        $company = MedicineCompany::create([
            'name' => 'Demo Site Pharma Ltd.',
            'slug' => 'demo-site-pharma-' . uniqid(),
            'country' => 'Bangladesh',
            'company_status' => 'active',
        ]);

        $customCompSlug = 'demo-site-seo-' . uniqid();
        $this->actingAs($admin)->put(route('admin.medicines.companies.update', $company), [
            'name' => 'Demo Site Pharma Ltd.',
            'name_bn' => 'ডেমো সাইট ফার্মা লিমিটেড',
            'slug' => $customCompSlug,
            'dgda_license_no' => 'Bio: 360 / Non-Bio: 577',
            'dgda_license_bio' => '360',
            'dgda_license_non_bio' => '577',
            'license_expiry_date' => '2028-10-18',
            'address' => 'Patikabari, Hemayetpur, Pabna',
            'company_status' => 'active',
            'seo_title' => 'Demo Site Custom SEO Title',
            'seo_description' => 'Demo Site Custom SEO Description',
            'seo_keywords' => 'demo pharma, dgda bangladesh',
            'og_image' => 'https://doctorbd24.com/og-demo.jpg',
            'canonical_url' => 'https://doctorbd24.com/company/' . $customCompSlug,
        ])->assertRedirect();

        $company->refresh();
        $this->assertSame($customCompSlug, $company->slug);
        $this->assertSame('Bio: 360 / Non-Bio: 577', $company->dgda_license_no);
        $this->assertSame('2028-10-18', $company->license_expiry_date->format('Y-m-d'));

        $this->get(route('medicines.companies.show', $company->slug))
            ->assertOk()
            ->assertSee('Demo Site Custom SEO Title')
            ->assertSee('Bio: 360 / Non-Bio: 577')
            ->assertSee('Patikabari, Hemayetpur, Pabna')
            ->assertSee('https://doctorbd24.com/og-demo.jpg');

        // 2. Generic SEO + Bengali name
        $generic = MedicineGeneric::create([
            'name' => 'DemoGenericX',
            'slug' => 'demogenericx-' . uniqid(),
        ]);

        $customGenSlug = 'demogenericx-seo-' . uniqid();
        $this->actingAs($admin)->put(route('admin.medicines.generics.update', $generic), [
            'name' => 'DemoGenericX',
            'name_bn' => 'ডেমোজেনেরিকএক্স',
            'slug' => $customGenSlug,
            'seo_title' => 'DemoGenericX Custom SEO Title',
            'seo_description' => 'DemoGenericX Meta Desc',
            'seo_keywords' => 'demogenericx, bangladesh',
            'canonical_url' => 'https://doctorbd24.com/generic/' . $customGenSlug,
        ])->assertRedirect();

        $generic->refresh();
        $this->assertSame($customGenSlug, $generic->slug);
        $this->get(route('bn.medicines.generics.show', $generic->slug))
            ->assertOk()
            ->assertSee('ডেমোজেনেরিকএক্স');

        // 3. Medicine SEO + Bengali Brand/Dosage + Master Dictionary propagation
        $medicine = Medicine::create([
            'category_id' => $category->id,
            'company_id' => $company->id,
            'generic_id' => $generic->id,
            'slug' => 'demobrand-' . uniqid(),
            'brand_name' => 'DemoBrandX',
            'dosage_form' => 'Tablet',
            'unit_price' => 12.50,
            'price_status' => 'ok',
            'is_published' => true,
        ]);

        $customMedSlug = 'demobrand-seo-' . uniqid();
        $this->actingAs($admin)->put(route('admin.medicines.update', $medicine), [
            'category_id' => $category->id,
            'company_id' => $company->id,
            'generic_id' => $generic->id,
            'brand_name' => 'DemoBrandX',
            'brand_name_bn' => 'ডেমোব্র্যান্ডএক্স',
            'dosage_form' => 'Tablet',
            'dosage_form_bn' => 'ট্যাবলেট',
            'slug' => $customMedSlug,
            'price_status' => 'ok',
            'unit_price' => 12.50,
            'is_published' => 1,
            'seo_title' => 'DemoBrandX Custom SEO Title',
            'seo_description' => 'DemoBrandX Custom Meta Description',
            'seo_keywords' => 'demobrandx, mrp',
            'og_image' => 'https://doctorbd24.com/og-med.jpg',
            'canonical_url' => 'https://doctorbd24.com/medicine/' . $customMedSlug,
        ])->assertRedirect();

        $medicine->refresh();
        $this->assertSame($customMedSlug, $medicine->slug);

        $this->get(route('medicines.show', $medicine->slug))
            ->assertOk()
            ->assertSee('DemoBrandX Custom SEO Title')
            ->assertSee('https://doctorbd24.com/og-med.jpg');

        $this->get(route('bn.medicines.show', $medicine->slug))
            ->assertOk()
            ->assertSee('ডেমোব্র্যান্ডএক্স')
            ->assertSee('ডেমোজেনেরিকএক্স')
            ->assertSee('ডেমো সাইট ফার্মা লিমিটেড')
            ->assertSee('ট্যাবলেট');
    }
}
