<?php

namespace Tests\Feature;

use App\Models\Medicine;
use App\Models\MedicineCompany;
use App\Models\MedicineGeneric;
use Tests\TestCase;

class MedicineFrontendTest extends TestCase
{
    public function test_english_medicine_pages_have_clean_ui_no_public_dgda_links_and_prominent_disclaimers(): void
    {
        $medicine = Medicine::where('is_published', true)->orderBy('brand_name')->firstOrFail();
        $generic = MedicineGeneric::orderBy('name')->firstOrFail();
        $company = MedicineCompany::withCount('medicines')->orderByDesc('medicines_count')->orderBy('name')->firstOrFail();

        foreach (['/medicines', '/medicines/all', '/generics', '/generic/' . $generic->slug, '/companies', '/company/' . $company->slug] as $route) {
            $res = $this->get($route)->assertOk();
            $html = $res->getContent();
            $pos = strpos($html, '<div class="med-app">');
            $this->assertNotFalse($pos, "Missing .med-app container on {$route}");
            $medContent = substr($html, $pos);
            $footerPos = strpos($medContent, '</main>');
            if ($footerPos !== false) {
                $medContent = substr($medContent, 0, $footerPos);
            }
            $this->assertDoesNotMatchRegularExpression('/(?!\x{09F3})[\x{0980}-\x{09FF}]/u', $medContent, "Unexpected Bengali text in English route {$route}");
        }

        // Details page: NO public DGDA URL link, strict English-only cautions & disclaimers (Fix #2), Medicine Class always shown (Fix #1)
        $this->get('/medicine/' . $medicine->slug)
            ->assertOk()
            ->assertDontSee('180.211.137.202')
            ->assertDontSee('Verify on DGDA')
            ->assertDontSee('রেজিস্টার্ড চিকিৎসকের পরামর্শ')
            ->assertSee('* Take medicine only as advised by a registered doctor.')
            ->assertSee('This page is for general information only and is not medical advice. Always consult a registered doctor or pharmacist before taking any medicine.')
            ->assertSee('Medicine Class');
    }

    public function test_bangla_medicine_pages_use_bangla_ui_without_english_ui_leaks(): void
    {
        $medicine = Medicine::where('is_published', true)->orderBy('brand_name')->firstOrFail();
        $generic = MedicineGeneric::orderBy('name')->firstOrFail();
        $company = MedicineCompany::withCount('medicines')->orderByDesc('medicines_count')->orderBy('name')->firstOrFail();

        $this->get('/bn/medicines')
            ->assertOk()
            ->assertSee('সঠিক ওষুধ খুঁজুন')
            ->assertSee('ধরন অনুযায়ী ওষুধ খুঁজুন')
            ->assertDontSee('Find the Right Medicine')
            ->assertDontSee('Browse by Dosage Form');

        $this->get('/bn/medicines/all')
            ->assertOk()
            ->assertSee('সব ওষুধের তালিকা')
            ->assertDontSee('Clear all filters');

        $this->get('/bn/medicine/' . $medicine->slug)
            ->assertOk()
            ->assertSee('এই পেজে যা আছে')
            ->assertSee('ওষুধের শ্রেণি')
            ->assertSee('* রেজিস্টার্ড চিকিৎসকের পরামর্শ মোতাবেক ঔষধ সেবন করুন')
            ->assertDontSee('This page is for general information only')
            ->assertDontSee('180.211.137.202')
            ->assertDontSee('On This Page');

        $this->get('/bn/generic/' . $generic->slug)
            ->assertOk()
            ->assertSee('সব ব্র্যান্ড — দাম অনুযায়ী সাজানো')
            ->assertDontSee('All Brands — Sorted by Price');

        $this->get('/bn/company/' . $company->slug)
            ->assertOk()
            ->assertSee('কোম্পানির তথ্য')
            ->assertDontSee('Company Profile');
    }

    public function test_medicine_autocomplete_and_v1_api_work(): void
    {
        $this->getJson('/api/medicines/autocomplete?q=Acic')
            ->assertOk()
            ->assertJsonStructure(['items' => [['brand_name', 'generic', 'company', 'unit_price', 'url']]]);

        $this->getJson('/api/v1/medicines?search=Acical')
            ->assertOk()
            ->assertJsonStructure(['source', 'total', 'page', 'per_page', 'data']);
    }

    public function test_all_8_system_level_rules_enforced(): void
    {
        // Fix #3: Rx/OTC — Antibiotics & Metformin NEVER OTC; oral Paracetamol is OTC
        $cipro = Medicine::where('slug', 'ciprocin-250-mg')->firstOrFail();
        $azith = Medicine::where('slug', 'zimax-250-mg')->firstOrFail();
        $metf = Medicine::where('slug', 'comet-850-mg')->firstOrFail();
        $napa = Medicine::where('slug', 'napa-500-mg')->firstOrFail();

        $this->assertTrue($cipro->rx_required);
        $this->assertTrue($azith->rx_required);
        $this->assertTrue($metf->rx_required);
        $this->assertFalse($napa->rx_required);

        // Fix #4: Vet separation
        $vetMed = Medicine::where('is_veterinary', true)->where('is_published', true)->firstOrFail();
        $this->get('/medicines/all?q=' . urlencode($vetMed->brand_name))
            ->assertOk()
            ->assertDontSee($vetMed->slug);
        $this->get('/medicines/all?audience=vet&q=' . urlencode($vetMed->brand_name))
            ->assertOk()
            ->assertSee($vetMed->brand_name);

        // Fix #5: Clean Bangla dictionary transliteration (no "২৫০ মগ", no "ড ফলোক্সিন")
        $dict = app(\App\Services\MedicineBanglaDictionaryService::class);
        $this->assertSame('ডি ফ্লক্সিন', $dict->transliterateToBangla('D Floxin'));
        $this->assertSame('২৫০ মি.গ্রা.', $dict->formatStrengthBangla('250 mg'));
        $this->assertSame('সিপ্রোসিন', $dict->transliterateToBangla('Ciprocin'));

        // Fix #7: Pack total price calculation
        $pack100 = \App\Services\MedicinePackPriceHelper::calculate('10 x 10 in Blister Pack', 1.28, 'Tablet');
        $this->assertSame(100, $pack100['units']);
        $this->assertSame(128.0, $pack100['pack_total']);

        $syrup1 = \App\Services\MedicinePackPriceHelper::calculate('100 ml in Bottle', 82.00, 'Syrup');
        $this->assertSame(1, $syrup1['units']);
        $this->assertSame(82.0, $syrup1['pack_total']);

        // Fix #7 + #1 on Napa detail page (total pack price ৳128.00 + Medicine Class)
        $this->get('/bn/medicine/napa-500-mg')
            ->assertOk()
            ->assertSee('৳128.00')
            ->assertSee('ব্যথানাশক ও জ্বর কমানোর ওষুধ');

        // Fix #8: Strength & XR/ER aware dosage/tips (regular Comet 850mg must NOT show XR/ER swallow tip; Zimax 250mg must NOT show 500mg-only line)
        $this->get('/bn/medicine/comet-850-mg')
            ->assertOk()
            ->assertDontSee('XR/ER ট্যাবলেট ভাঙবেন না');

        $this->get('/medicine/zimax-250-mg')
            ->assertOk()
            ->assertSee('Current preparation')
            ->assertDontSee('500 mg once daily for 3 days');

        // Fix #6: Same-strength & same-form Price Compare on 20 mg Omeprazole page
        $omRes = $this->get('/medicine/seclotil-20-20-mg')->assertOk();
        $omHtml = $omRes->getContent();
        if (preg_match('/id="alternatives".*?<\/section>/is', $omHtml, $altMatch)) {
            $this->assertStringNotContainsString('40 mg', $altMatch[0]);
            $this->assertStringNotContainsString('10 mg', $altMatch[0]);
        }
    }
}
