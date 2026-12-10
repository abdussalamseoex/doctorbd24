@extends('layouts.app')

@section('content')
@php
    $isBn = app()->getLocale() === 'bn';
    $p = $isBn ? 'bn.' : '';
    $bnDigits = fn ($v) => $isBn ? strtr((string) $v, ['0'=>'০','1'=>'১','2'=>'২','3'=>'৩','4'=>'৪','5'=>'৫','6'=>'৬','7'=>'৭','8'=>'৮','9'=>'৯']) : (string) $v;

    $formIcons = [
        'Tablet' => '<rect x="3" y="8.5" width="18" height="7" rx="3.5" transform="rotate(-35 12 12)"/><path d="M9.5 6.5l5 11" transform="rotate(-35 12 12)"/>',
        'Capsule' => '<rect x="3" y="8.5" width="18" height="7" rx="3.5" transform="rotate(-35 12 12)"/><path d="M12 5v14" transform="rotate(-35 12 12)"/>',
        'Syrup' => '<path d="M10 3h4M10 3v4l-2 3v10a1 1 0 0 0 1 1h6a1 1 0 0 0 1-1V10l-2-3V3"/>',
        'Injection' => '<path d="M18 3l3 3M15 6l3 3M14 4l6 6-8 8H6v-6l8-8zM4 20l-1 1"/>',
        'Cream' => '<path d="M6 8h12v11a2 2 0 0 1-2 2H8a2 2 0 0 1-2-2V8zM9 8V5h6v3"/>',
        'Drop' => '<path d="M12 3c3 4.5 6 8.2 6 11.5A6 6 0 0 1 6 14.5C6 11.2 9 7.5 12 3z"/>',
    ];

    $heroPlaceholders = [
        'brand' => $isBn ? 'ওষুধের ব্র্যান্ড নাম লিখুন — যেমন Acical, Aciflox, Aciphin…' : 'Type medicine brand name — e.g. Acical, Aciflox, Aciphin…',
        'generic' => $isBn ? 'জেনেরিক নাম লিখুন — যেমন Calcium Carbonate, Ceftriaxone…' : 'Type generic name — e.g. Calcium Carbonate, Ceftriaxone…',
        'company' => $isBn ? 'কোম্পানির নাম লিখুন — যেমন ACI, Globe, Guardian…' : 'Type company name — e.g. ACI, Globe, Guardian…',
    ];

    $autocompleteUi = [
        'no_match_title' => $isBn ? 'সরাসরি মিল পাওয়া যায়নি' : 'No direct match',
        'no_match_sub' => $isBn ? 'সম্পূর্ণ তালিকায় খুঁজতে এন্টার চাপুন' : 'Press Enter to search full directory',
        'no_price' => $isBn ? 'দাম নেই' : 'No price',
    ];
@endphp
@include('medicines.partials.styles')

<div class="med-app">
    {{-- Hero --}}
    <section class="hero">
        <div class="wrap">
            <span class="pill">
                <i></i>
                {{ $isBn ? 'ওষুধের ডিরেক্টরি · ডিজিডিএ অফিসিয়াল রেজিস্টার ভিত্তিক' : 'Medicine Directory · DGDA Official Register Based' }}
            </span>

            <h1>
                @if($isBn)
                    সঠিক ওষুধ খুঁজুন<br>সঠিক দাম (MRP) জানুন
                @else
                    Find the Right Medicine<br>Know the Right Price
                @endif
            </h1>

            <p class="sub">
                {{ $isBn
                    ? 'ব্র্যান্ড, জেনেরিক বা কোম্পানি দিয়ে বাংলাদেশের যেকোনো ওষুধ খুঁজুন — মাত্রা, ধরন ও ডিজিডিএ-ভিত্তিক সর্বোচ্চ খুচরা মূল্য এক জায়গায়।'
                    : 'Search any medicine in Bangladesh by brand, generic or company — with strength, dosage form and official MRP price in one place.' }}
            </p>

            {{-- Advanced Multi-Tab Search Card --}}
            <form class="search-card" method="GET" action="{{ route($p . 'medicines.all') }}" autocomplete="off">
                <input type="hidden" name="type" id="medSearchTypeInput" value="brand">
                <div class="search-tabs" role="tablist" aria-label="{{ $isBn ? 'অনুসন্ধানের ধরন' : 'Search type' }}">
                    <button type="button" class="search-tab active" data-type="brand">
                        💊 {{ $isBn ? 'ব্র্যান্ড নাম' : 'By Brand' }}
                    </button>
                    <button type="button" class="search-tab" data-type="generic">
                        🧬 {{ $isBn ? 'জেনেরিক নাম' : 'By Generic' }}
                    </button>
                    <button type="button" class="search-tab" data-type="company">
                        🏭 {{ $isBn ? 'কোম্পানি' : 'By Company' }}
                    </button>
                </div>

                <div class="search-row-main">
                    <div class="field">
                        <input name="q" id="medHeroInput" type="search"
                               placeholder="{{ $heroPlaceholders['brand'] }}"
                               aria-label="{{ $isBn ? 'ওষুধ খুঁজুন' : 'Search medicine' }}">
                        <div class="suggest" id="medSuggestBox" role="listbox" aria-label="{{ $isBn ? 'অনুসন্ধান পরামর্শ' : 'Search suggestions' }}"></div>
                    </div>
                    <button class="btn" type="submit">
                        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="#fff" stroke-width="2.4" stroke-linecap="round"><circle cx="11" cy="11" r="7"/><path d="M20 20l-3.8-3.8"/></svg>
                        {{ $isBn ? 'খুঁজুন' : 'Search' }}
                    </button>
                </div>

                <div class="search-row-sub">
                    <div class="field">
                        <select name="category" aria-label="{{ $isBn ? 'ক্যাটাগরি' : 'Category' }}">
                            <option value="">{{ $isBn ? 'সব ক্যাটাগরি (৫টি)' : 'All Categories (5)' }}</option>
                            @foreach($categories as $hc)
                                <option value="{{ $hc->slug }}">{{ $isBn && $hc->name_bn ? $hc->name_bn : $hc->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="field">
                        <select name="form" aria-label="{{ $isBn ? 'ওষুধের ধরন' : 'Dosage form' }}">
                            <option value="">{{ $isBn ? 'সব ধরন (ট্যাবলেট, ক্যাপসুল…)' : 'All Forms (Tablet, Capsule…)' }}</option>
                            @foreach($heroForms as $hf)
                                <option value="{{ $hf }}">{{ $hf }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="field">
                        <select name="company" aria-label="{{ $isBn ? 'কোম্পানি' : 'Company' }}">
                            <option value="">{{ $isBn ? 'সব কোম্পানি' : 'All Companies' }}</option>
                            @foreach($heroCompanies as $hco)
                                <option value="{{ $hco->slug }}">{{ $hco->name }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>
            </form>

            @if($popularTags->isNotEmpty())
            <div class="popular">
                <span>{{ $isBn ? 'জনপ্রিয় অনুসন্ধান:' : 'Popular searches:' }}</span>
                @foreach($popularTags as $pt)
                    <a href="{{ route($p . 'medicines.all', ['q' => $pt]) }}">{{ $pt }}</a>
                @endforeach
            </div>
            @endif
        </div>
    </section>

    <div class="wrap">
        {{-- 4 Quick Action Cards overlapping hero --}}
        <div class="quick-row">
            <a class="quick-card" href="{{ route($p . 'medicines.all') }}">
                <span class="quick-ico"><svg width="26" height="26" viewBox="0 0 24 24" fill="none" stroke="#fff" stroke-width="2" stroke-linecap="round"><rect x="3" y="8.5" width="18" height="7" rx="3.5" transform="rotate(-35 12 12)"/><path d="M9.5 6.5l5 11" transform="rotate(-35 12 12)"/></svg></span>
                <b>{{ $isBn ? 'সব ওষুধ' : 'All Medicines' }}</b>
                <span>{{ $bnDigits(number_format($stats['total_medicines'])) }} {{ $isBn ? 'টি তালিকাভুক্ত' : 'listed' }}</span>
            </a>
            <a class="quick-card" href="{{ route($p . 'medicines.generics.index') }}">
                <span class="quick-ico navy"><svg width="26" height="26" viewBox="0 0 24 24" fill="none" stroke="#fff" stroke-width="2" stroke-linecap="round"><path d="M8 3c0 6 8 6 8 12M16 3c0 6-8 6-8 12M8.5 6h7M8.5 18h7M7 21h10M7 3h10"/></svg></span>
                <b>{{ $isBn ? 'জেনেরিক তালিকা' : 'Generics' }}</b>
                <span>{{ $bnDigits(number_format($stats['total_generics'])) }} {{ $isBn ? 'টি জেনেরিক' : 'generics' }}</span>
            </a>
            <a class="quick-card" href="{{ route($p . 'medicines.companies.index') }}">
                <span class="quick-ico amber"><svg width="26" height="26" viewBox="0 0 24 24" fill="none" stroke="#fff" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M4 21V9l6 4V9l6 4V5h4v16H4z"/></svg></span>
                <b>{{ $isBn ? 'ওষুধ কোম্পানি' : 'Companies' }}</b>
                <span>{{ $bnDigits(number_format($stats['total_companies'])) }} {{ $isBn ? 'টি প্রস্তুতকারক' : 'manufacturers' }}</span>
            </a>
            <a class="quick-card" href="{{ route($p . 'medicines.generics.index') }}">
                <span class="quick-ico red"><svg width="26" height="26" viewBox="0 0 24 24" fill="none" stroke="#fff" stroke-width="2" stroke-linecap="round"><path d="M12 3v18M5 7l7-4 7 4M3 13l2-6 2 6a3.5 3.5 0 0 1-4 0zM17 13l2-6 2 6a3.5 3.5 0 0 1-4 0z"/></svg></span>
                <b>{{ $isBn ? 'দাম তুলনা' : 'Price Compare' }}</b>
                <span>{{ $isBn ? 'একই জেনেরিক, সব ব্র্যান্ড' : 'Same generic, all brands' }}</span>
            </a>
        </div>

        {{-- 5 DGDA Categories --}}
        @if($categories->isNotEmpty())
        <section class="section" style="padding-top:38px">
            <div class="section-head">
                <div>
                    <h2>{{ $isBn ? 'ক্যাটাগরি অনুযায়ী ওষুধ' : 'Browse by Medicine Category' }}</h2>
                    <p>{{ $isBn ? 'ডিজিডিএ-র ৫টি নিবন্ধিত ক্যাটাগরি — অ্যালোপ্যাথিক, হোমিওপ্যাথিক, হারবাল, আয়ুর্বেদিক ও ইউনানি' : 'All 5 DGDA registered categories — Allopathic, Homoeopathic, Herbal, Ayurvedic & Unani' }}</p>
                </div>
                <a class="all-link" href="{{ route($p . 'medicines.all') }}">{{ $isBn ? 'সব দেখুন →' : 'Explore All →' }}</a>
            </div>
            <div class="cat-grid">
                @foreach($categories as $cat)
                    <a class="cat-card" href="{{ route($p . 'medicines.all', ['category' => $cat->slug]) }}">
                        <b>{{ $isBn && $cat->name_bn ? $cat->name_bn : $cat->name }}</b>
                        <span>
                            @if($cat->expected_total)
                                {{ $isBn ? 'ডিজিডিএ রেজিস্টার:' : 'DGDA register:' }} {{ $bnDigits(number_format($cat->expected_total)) }}
                            @else
                                {{ $isBn ? 'ডিজিডিএ নিবন্ধিত' : 'DGDA registered' }}
                            @endif
                        </span>
                        <span class="cat-badge">
                            {{ $bnDigits(number_format($cat->medicines_count)) }} {{ $isBn ? 'টি তালিকাভুক্ত' : 'listed' }}
                        </span>
                    </a>
                @endforeach
            </div>
        </section>
        @endif

        {{-- Browse by Dosage Form --}}
        <section class="section">
            <div class="section-head">
                <div>
                    <h2>{{ $isBn ? 'ধরন অনুযায়ী ওষুধ খুঁজুন' : 'Browse by Dosage Form' }}</h2>
                    <p>{{ $isBn ? 'ট্যাবলেট, ক্যাপসুল, সিরাপ, ইনজেকশন, ক্রিম ও ড্রপ অনুযায়ী সহজে খুঁজুন' : 'Filter registered medicines by tablet, capsule, syrup, injection, cream or drop' }}</p>
                </div>
                <a class="all-link" href="{{ route($p . 'medicines.all') }}">{{ $isBn ? 'সব ওষুধ →' : 'All Medicines →' }}</a>
            </div>
            <div class="form-grid">
                @foreach($dosageForms as $df)
                    <a class="form-tile" href="{{ route($p . 'medicines.all', ['form' => $df['match']]) }}">
                        <span class="f-ico">
                            <svg width="26" height="26" viewBox="0 0 24 24" fill="none" stroke="#16a34a" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round">{!! $formIcons[$df['name']] ?? '' !!}</svg>
                        </span>
                        <b>{{ $isBn ? $df['bn'] : $df['name'] }}</b>
                        <span>{{ $bnDigits(number_format($df['count'])) }} {{ $isBn ? 'টি ওষুধ' : 'items' }}</span>
                    </a>
                @endforeach
            </div>
        </section>

        {{-- Popular Medicines --}}
        <section class="section">
            <div class="section-head">
                <div>
                    <h2>⭐ {{ $isBn ? 'জনপ্রিয় ওষুধ' : 'Popular Medicines' }}</h2>
                    <p>{{ $isBn ? 'ডিজিডিএ নিবন্ধিত ও সর্বোচ্চ খুচরা মূল্যসহ (MRP) ওষুধের তালিকা' : 'DGDA registered brands with verified MRP prices in Bangladesh' }}</p>
                </div>
                <a class="all-link" href="{{ route($p . 'medicines.all') }}">{{ $isBn ? 'সব ওষুধ →' : 'All Medicines →' }}</a>
            </div>
            <div class="med-grid">
                @foreach($popularMedicines as $med)
                    @include('medicines.partials.card', ['medicine' => $med])
                @endforeach
            </div>
        </section>

        {{-- Popular Generics + Top Companies --}}
        @php $dict = $isBn ? app(\App\Services\MedicineBanglaDictionaryService::class) : null; @endphp
        <section class="section">
            <div class="browse-grid">
                <div class="panel browse-panel">
                    <div style="display:flex;justify-content:space-between;align-items:center;gap:12px">
                        <h2 style="font-size:22px">{{ $isBn ? 'জনপ্রিয় জেনেরিক' : 'Popular Generics' }}</h2>
                        <a href="{{ route($p . 'medicines.generics.index') }}" class="all-link" style="font-size:14px">{{ $isBn ? 'সব জেনেরিক →' : 'All Generics →' }}</a>
                    </div>
                    <p class="panel-sub">
                        {{ $isBn ? 'একই জেনেরিকের সব ব্র্যান্ড ও দাম একসাথে তুলনা করুন' : 'Compare all brands and MRP prices of the same generic side by side' }}
                    </p>
                    <div>
                        @foreach($popularGenerics as $gen)
                            <a class="list-row" href="{{ route($p . 'medicines.generics.show', $gen->slug) }}">
                                <span>
                                    <b>{{ $isBn ? $dict->generic($gen) : $gen->name }}</b>
                                    <small>{{ ($isBn && $gen->medicine_class_bn) ? $gen->medicine_class_bn : ($gen->therapeutic_class ?: ($isBn ? 'ডিজিডিএ নিবন্ধিত জেনেরিক' : 'DGDA Registered Generic')) }}</small>
                                </span>
                                <span class="count">{{ $bnDigits($gen->medicines_count) }} {{ $isBn ? 'টি ব্র্যান্ড' : 'brands' }}</span>
                            </a>
                        @endforeach
                    </div>
                </div>

                <div class="panel browse-panel">
                    <div style="display:flex;justify-content:space-between;align-items:center;gap:12px">
                        <h2 style="font-size:22px">{{ $isBn ? 'শীর্ষ কোম্পানি' : 'Top Companies' }}</h2>
                        <a href="{{ route($p . 'medicines.companies.index') }}" class="all-link" style="font-size:14px">{{ $isBn ? 'সব কোম্পানি →' : 'All Companies →' }}</a>
                    </div>
                    <p class="panel-sub">
                        {{ $isBn ? 'প্রস্তুতকারক কোম্পানি অনুযায়ী নিবন্ধিত ওষুধের তালিকা' : 'Browse registered medicines by pharmaceutical manufacturer' }}
                    </p>
                    <div class="company-grid">
                        @foreach($topCompanies as $comp)
                            @php
                                $cDisp = $isBn ? $dict->company($comp) : $comp->name;
                                $cInitial = strtoupper(substr(preg_replace('/[^A-Za-z0-9]/', '', $comp->name) ?: 'M', 0, 1));
                            @endphp
                            <a class="company-tile" href="{{ route($p . 'medicines.companies.show', $comp->slug) }}">
                                <span class="company-mono" aria-hidden="true">{{ $cInitial }}</span>
                                <div style="min-width:0">
                                    <b>{{ $cDisp }}</b>
                                    <span>{{ $bnDigits(number_format($comp->medicines_count)) }} {{ $isBn ? 'টি ওষুধ' : 'products' }}</span>
                                </div>
                            </a>
                        @endforeach
                    </div>
                </div>
            </div>

            {{-- Safety Banner (Pure BN in BN, Pure EN in EN) --}}
            <div class="safety safety-banner">
                <div>
                    <h3>⚠ {{ $isBn ? 'ওষুধ সেবনে সতর্কতা' : 'Medicine Safety Notice' }}</h3>
                    <p>
                        {{ $isBn
                            ? 'এই তথ্য শুধু সাধারণ ধারণার জন্য — কোনো চিকিৎসা পরামর্শ নয়। মাত্রা ও ব্যবহারের আগে অবশ্যই ডাক্তার বা ফার্মাসিস্টের পরামর্শ নিন।'
                            : 'This information is for general reference only and is not medical advice. Always consult a registered doctor or pharmacist before taking any medicine.' }}
                    </p>
                </div>
                <div class="safety-nums">
                    <div class="row">
                        <span>{{ $isBn ? 'জাতীয় জরুরি সেবা' : 'National Emergency' }}</span>
                        <b>{{ $isBn ? '৯৯৯' : '999' }}</b>
                    </div>
                    <div class="row">
                        <span>{{ $isBn ? 'স্বাস্থ্য বাতায়ন' : 'Health Hotline' }}</span>
                        <b>{{ $isBn ? '১৬২৬৩' : '16263' }}</b>
                    </div>
                </div>
            </div>
        </section>

        {{-- FAQ --}}
        <section class="section">
            <div class="section-head">
                <div>
                    <h2>{{ $isBn ? 'সাধারণ প্রশ্ন ও উত্তর' : 'Frequently Asked Questions' }}</h2>
                    <p>{{ $isBn ? 'ওষুধ, জেনেরিক ও সর্বোচ্চ খুচরা মূল্য (MRP) সংক্রান্ত সাধারণ প্রশ্ন' : 'Common questions about brands, generics, MRP prices and DGDA data' }}</p>
                </div>
            </div>
            @if($isBn)
                <details class="faq"><summary>ব্র্যান্ড ও জেনেরিকের মধ্যে পার্থক্য কী?</summary><p>জেনেরিক হলো ওষুধের মূল উপাদানের নাম (যেমন Paracetamol), আর ব্র্যান্ড হলো কোম্পানির দেওয়া বাণিজ্যিক নাম (যেমন Napa, Ace)। একই জেনেরিকের অনেক ব্র্যান্ড ও ভিন্ন দাম থাকতে পারে।</p></details>
                <details class="faq"><summary>সব ফার্মেসিতে কি ওষুধের দাম একই থাকে?</summary><p>আমরা ডিজিডিএ নিবন্ধন অনুযায়ী সর্বোচ্চ খুচরা মূল্য (MRP) দেখাই। ফার্মেসি চাইলে ডিসকাউন্ট দিতে পারে, তবে MRP-এর চেয়ে বেশি নিতে পারবে না।</p></details>
                <details class="faq"><summary>শুধু এই তথ্য দেখে কি ওষুধ খাওয়া যাবে?</summary><p>না। এই ডিরেক্টরি শুধুমাত্র সাধারণ তথ্যের জন্য। মাত্রা ও মেয়াদের জন্য অবশ্যই নিবন্ধিত ডাক্তার বা ফার্মাসিস্টের পরামর্শ নিন, বিশেষ করে প্রেসক্রিপশন (Rx) ওষুধের ক্ষেত্রে।</p></details>
                <details class="faq"><summary>এই তথ্যগুলো কোথা থেকে নেওয়া হয়েছে?</summary><p>ব্র্যান্ড, জেনেরিক, কোম্পানি, ডিএআর নম্বর ও সর্বোচ্চ খুচরা মূল্য সরাসরি বাংলাদেশের ওষুধ প্রশাসন অধিদপ্তরের (DGDA) অফিসিয়াল রেজিস্টার থেকে নেওয়া।</p></details>
            @else
                <details class="faq"><summary>What is the difference between brand and generic?</summary><p>Generic is the active ingredient name (e.g. Paracetamol), while brand is the manufacturer’s trade name (e.g. Napa, Ace). One generic can have many brands at different MRP prices.</p></details>
                <details class="faq"><summary>Is the price the same in every pharmacy?</summary><p>We show the official MRP (Maximum Retail Price) from the DGDA register. A pharmacy may offer a discount, but should not charge more than the MRP.</p></details>
                <details class="faq"><summary>Can I take medicine using only this information?</summary><p>No. This directory is for general information only. Always consult a registered doctor or pharmacist for proper dosage and duration, especially for prescription (Rx) medicines.</p></details>
                <details class="faq"><summary>Where does this medicine data come from?</summary><p>Brand, generic, manufacturer, DAR registration number and MRP price data are sourced directly from the Directorate General of Drug Administration (DGDA) register of Bangladesh.</p></details>
            @endif
        </section>
    </div>

    {{-- Stats Band --}}
    <div class="stats-band">
        <div class="wrap">
            <div>
                <b>{{ $bnDigits(number_format($stats['expected_allopathic'])) }}+</b>
                <span>{{ $isBn ? 'ডিজিডিএ নিবন্ধিত অ্যালোপ্যাথিক' : 'DGDA Registered Allopathic' }}</span>
            </div>
            <div>
                <b>{{ $bnDigits(number_format($stats['total_companies'])) }}</b>
                <span>{{ $isBn ? 'তালিকাভুক্ত কোম্পানি' : 'Manufacturers Listed' }}</span>
            </div>
            <div>
                <b>{{ $isBn ? 'ডিজিডিএ' : 'DGDA' }}</b>
                <span>{{ $isBn ? 'সরাসরি অফিসিয়াল রেজিস্টার' : 'Official Register Direct' }}</span>
            </div>
            <div>
                <b>{{ $isBn ? '৳ MRP' : 'MRP (৳)' }}</b>
                <span>{{ $isBn ? 'বাংলাদেশি টাকায় খুচরা মূল্য' : 'Maximum Retail Price in BDT' }}</span>
            </div>
        </div>
    </div>

    {{-- Find a Doctor CTA --}}
    <div class="wrap">
        <div class="cta-card">
            <svg width="46" height="46" viewBox="0 0 24 24" fill="none" stroke="#22c55e" stroke-width="1.8" stroke-linecap="round" style="margin:0 auto 10px"><path d="M5 3v5a4 4 0 0 0 8 0V3M5 3H4m1 0h1m6 0h1m-1 0h1M9 12v3a5 5 0 0 0 10 0v-1"/><circle cx="19" cy="11" r="2.4"/></svg>
            <h2>{{ $isBn ? 'লক্ষণ কমছে না?' : 'Symptoms not improving?' }}</h2>
            <p>{{ $isBn ? 'DoctorBD24-এ আপনার কাছের বিশেষজ্ঞ ডাক্তার খুঁজুন — চেম্বার, সময়সূচী ও সিরিয়ালের তথ্য এক জায়গায়।' : 'Find a specialist doctor near you on DoctorBD24 — chamber, schedule and serial information in one place.' }}</p>
            <div class="row">
                <a class="btn" href="{{ route($p . 'doctors.index') }}">{{ $isBn ? 'ডাক্তার খুঁজুন' : 'Find a Doctor' }}</a>
                <a class="btn outline" href="{{ route($p . 'hospitals.index') }}">{{ $isBn ? 'হাসপাতাল খুঁজুন' : 'Find a Hospital' }}</a>
            </div>
        </div>
    </div>
</div>

<script>
(function () {
    const input = document.getElementById('medHeroInput');
    const typeInput = document.getElementById('medSearchTypeInput');
    const tabs = document.querySelectorAll('.search-tab');
    const box = document.getElementById('medSuggestBox');
    const endpoint = @json(route('api.medicines.autocomplete'));
    const allRoute = @json(route($p . 'medicines.all'));
    const locale = @json(app()->getLocale());
    const placeholders = @json($heroPlaceholders);
    const ui = @json($autocompleteUi);
    if (!input || !box) return;

    tabs.forEach(function (tab) {
        tab.addEventListener('click', function () {
            tabs.forEach(t => t.classList.remove('active'));
            tab.classList.add('active');
            const val = tab.dataset.type || 'brand';
            typeInput.value = val;
            input.placeholder = placeholders[val] || placeholders.brand;
            input.focus();
        });
    });

    function esc(s) {
        return String(s ?? '').replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;');
    }

    let timer = null;
    input.addEventListener('input', function () {
        const q = input.value.trim();
        clearTimeout(timer);
        if (q.length < 2) {
            box.classList.remove('open');
            return;
        }
        timer = setTimeout(async function () {
            try {
                const url = `${endpoint}?q=${encodeURIComponent(q)}&type=${encodeURIComponent(typeInput.value || 'brand')}&locale=${encodeURIComponent(locale)}`;
                const res = await fetch(url, { headers: { 'Accept': 'application/json' } });
                if (!res.ok) return;
                const data = await res.json();
                const items = data.items || [];
                if (!items.length) {
                    box.innerHTML = `<a href="${allRoute}?q=${encodeURIComponent(q)}"><span><b>${esc(ui.no_match_title)}</b><span>${esc(ui.no_match_sub)}</span></span></a>`;
                } else {
                    box.innerHTML = items.map(function (m) {
                        const price = m.unit_price !== null ? ('৳' + Number(m.unit_price).toFixed(2)) : esc(ui.no_price);
                        return `<a href="${esc(m.url)}"><span><b>${esc(m.brand_name)}</b><span>${esc(m.generic || '')} ${m.dosage_form ? '· ' + esc(m.dosage_form) : ''} ${m.strength ? esc(m.strength) : ''} · ${esc(m.company || '')}</span></span><span class="sp">${price}</span></a>`;
                    }).join('');
                }
                box.classList.add('open');
            } catch (e) {}
        }, 180);
    });

    document.addEventListener('click', function (e) {
        if (!box.contains(e.target) && e.target !== input) {
            box.classList.remove('open');
        }
    });
})();
</script>
@endsection
