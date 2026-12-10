@extends('layouts.app')

@php
    $isBn = app()->getLocale() === 'bn';
    $p = $isBn ? 'bn.' : '';
    $bnDigits = fn ($v) => $isBn ? strtr((string) $v, ['0'=>'০','1'=>'১','2'=>'২','3'=>'৩','4'=>'৪','5'=>'৫','6'=>'৬','7'=>'৭','8'=>'৮','9'=>'৯']) : (string) $v;
    $dict = $isBn ? app(\App\Services\MedicineBanglaDictionaryService::class) : null;
    $companyDisplay = $isBn ? $dict->company($company) : $company->name;
    $shortName = $isBn ? $companyDisplay : ($company->short_name ?: $company->name);

    $itemListSchema = [
        '@context' => 'https://schema.org',
        '@type' => 'ItemList',
        'name' => $company->name . ' Medicines',
        'numberOfItems' => $company->medicines_count,
        'itemListElement' => $allProducts->getCollection()->values()->map(fn ($m, $idx) => [
            '@type' => 'ListItem',
            'position' => $idx + 1,
            'name' => $m->brand_name,
            'url' => route($p . 'medicines.show', $m->slug),
        ])->all(),
    ];
@endphp

@section('schema')
<script type="application/ld+json">{!! json_encode($itemListSchema, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) !!}</script>
@endsection

@section('content')
@include('medicines.partials.styles')

<div class="med-app">
    <div class="page-head">
        <div class="wrap">
            <div class="crumbs">
                <a href="{{ route($p . 'medicines.index') }}">{{ $isBn ? 'ওষুধ' : 'Medicines' }}</a>
                <span>›</span>
                <a href="{{ route($p . 'medicines.companies.index') }}">{{ $isBn ? 'কোম্পানি' : 'Companies' }}</a>
                <span>›</span>
                <span>{{ $shortName }}</span>
            </div>

            <div class="company-hero">
                <div class="company-logo" aria-hidden="true">
                    @if($company->logo)
                        <img src="{{ asset('storage/' . $company->logo) }}" alt="{{ $companyDisplay }}" style="width:100%;height:100%;object-fit:contain;padding:8px">
                    @else
                        {{ strtoupper(substr(preg_replace('/[^A-Za-z0-9]/', '', $company->name) ?: 'M', 0, 1)) }}
                    @endif
                </div>
                <div class="company-hero-main">
                    <h1 style="margin-bottom:4px">{{ $companyDisplay }}</h1>
                    <p class="lead">
                        {{ $isBn
                            ? "{$companyDisplay} — বাংলাদেশের ডিজিডিএ নিবন্ধিত ওষুধ প্রস্তুতকারক কোম্পানি। সব নিবন্ধিত ওষুধ, জেনেরিক ও সর্বোচ্চ খুচরা মূল্য এক পেজে।"
                            : "{$company->name} — DGDA-licensed pharmaceutical manufacturer in Bangladesh. Browse all registered medicines, generics and MRP prices in one place." }}
                    </p>
                    <div class="company-tags">
                        @if($company->showsPublicWarningBadge())
                            <span class="tag red" style="background:var(--red);color:#fff">
                                ⚠ {{ $isBn ? 'ডিজিডিএ স্ট্যাটাস যাচাই প্রয়োজন' : 'DGDA Status Verification Required' }}
                            </span>
                        @else
                            <span class="tag">✓ {{ $isBn ? 'ডিজিডিএ নিবন্ধিত' : 'DGDA Licensed' }}</span>
                        @endif
                        @if($company->dgda_license_no)
                            <span class="tag">{{ $isBn ? 'লাইসেন্স: ' : 'License: ' }}{{ $company->dgda_license_no }}</span>
                        @endif
                        @if($company->license_expiry_date)
                            <span class="tag">{{ $isBn ? 'মেয়াদ: ' : 'Valid till: ' }}{{ $bnDigits($company->license_expiry_date->format('d M Y')) }}</span>
                        @endif
                        <span class="tag">🇧🇩 {{ $isBn ? 'বাংলাদেশ' : ($company->country ?: 'Bangladesh') }}</span>
                        <span class="tag">{{ $bnDigits(number_format($company->medicines_count)) }} {{ $isBn ? 'টি ওষুধ' : 'products' }}</span>
                        <span class="tag">{{ $bnDigits($dosageFormCounts->count()) }} {{ $isBn ? 'ধরনের ওষুধ' : 'dosage forms' }}</span>
                    </div>
                    @if($company->address)
                        <p style="margin:8px 0 0;font-size:13.5px;color:rgba(255,255,255,.82)">
                            📍 {{ $isBn ? 'কারখানার ঠিকানা: ' : 'Site Address: ' }}{{ $company->address }}
                        </p>
                    @endif
                    <div class="company-actions">
                        <a class="btn" href="{{ route($p . 'medicines.all', ['company' => $company->slug]) }}">
                            {{ $isBn ? 'সব ওষুধ দেখুন →' : 'Browse All Products →' }}
                        </a>
                        <a class="btn ghost-light" href="#companyAll">
                            {{ $isBn ? 'মূল্য তালিকা' : 'Price List' }}
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="wrap page-body">
        <div class="mini-stats">
            <div>
                <b>{{ $bnDigits(number_format($company->medicines_count)) }}</b>
                <span>{{ $isBn ? 'তালিকাভুক্ত ওষুধ' : 'Listed products' }}</span>
            </div>
            <div>
                <b>{{ $bnDigits(number_format($genericCount)) }}</b>
                <span>{{ $isBn ? 'জেনেরিক' : 'Generics' }}</span>
            </div>
            <div>
                <b>
                    @if($priceStats && $priceStats->min_price !== null)
                        ৳{{ number_format((float)$priceStats->min_price, 2) }}–{{ number_format((float)$priceStats->max_price, 2) }}
                    @else
                        —
                    @endif
                </b>
                <span>{{ $isBn ? 'ইউনিট দামের সীমা (MRP)' : 'Price range / unit (MRP)' }}</span>
            </div>
            <div>
                <b>{{ $isBn ? 'ডিজিডিএ' : 'DGDA' }}</b>
                <span>{{ $isBn ? 'অনুমোদিত প্রস্তুতকারক' : 'Licensed manufacturer' }}</span>
            </div>
        </div>

        @if($popularMeds->isNotEmpty())
        <section class="section">
            <div class="section-head">
                <div>
                    <h2>{{ $isBn ? 'জনপ্রিয় ওষুধ' : 'Popular Medicines' }}</h2>
                    <p>{{ $isBn ? "{$shortName}-এর নিবন্ধিত ওষুধসমূহ" : "Registered medicines manufactured by {$shortName}" }}</p>
                </div>
                <a class="all-link" href="{{ route($p . 'medicines.all', ['company' => $company->slug]) }}">
                    {{ $isBn ? 'সব ওষুধ →' : 'All Products →' }}
                </a>
            </div>
            <div class="med-grid">
                @foreach($popularMeds as $pm)
                    @include('medicines.partials.card', ['medicine' => $pm])
                @endforeach
            </div>
        </section>
        @endif

        <div class="company-layout">
            <div>
                <section class="card info-card" style="margin-top:0" id="companyAll">
                    <h2>{{ $isBn ? 'সব ওষুধ ও দাম (MRP)' : 'All Products & Price (MRP)' }}</h2>
                    <p style="margin-bottom:14px">
                        {{ $isBn
                            ? "{$company->name} — মোট " . $bnDigits(number_format($allProducts->total())) . "টি ওষুধ"
                            : "{$company->name} — " . number_format($allProducts->total()) . " registered products" }}
                    </p>
                    @include('medicines.partials.table', ['medicines' => $allProducts->getCollection()])
                    @if($allProducts->hasPages())
                        <div style="margin-top:16px">{{ $allProducts->links() }}</div>
                    @endif
                </section>

                @if($dosageFormCounts->isNotEmpty())
                <section class="card info-card">
                    <h2>{{ $isBn ? 'ধরন অনুযায়ী দেখুন' : 'Browse by Dosage Form' }}</h2>
                    <p>{{ $isBn ? 'যেকোনো ধরন বেছে নিলে এই কোম্পানির সেই ধরনের সব ওষুধের তালিকা খুলবে।' : 'Select a dosage form to filter products from this company.' }}</p>
                    <div class="form-count-row">
                        @foreach($dosageFormCounts as $dfc)
                            <a class="chip" href="{{ route($p . 'medicines.all', ['company' => $company->slug, 'form' => $dfc->dosage_form]) }}">
                                {{ $dfc->dosage_form }} · {{ $bnDigits(number_format($dfc->total)) }}
                            </a>
                        @endforeach
                    </div>
                </section>
                @endif

                @if($topGenerics->isNotEmpty())
                <section class="card info-card">
                    <h2>{{ $isBn ? 'এই কোম্পানির প্রধান জেনেরিক' : 'Top Generics by This Company' }}</h2>
                    <div>
                        @foreach($topGenerics as $tg)
                            <a class="list-row" href="{{ route($p . 'medicines.generics.show', $tg->slug) }}">
                                <span>
                                    <b>{{ $tg->name }}</b>
                                    <small>{{ $tg->therapeutic_class ?: ($isBn ? 'জেনেরিক' : 'Generic') }}</small>
                                </span>
                                <span class="count">{{ $bnDigits($tg->medicines_count) }} {{ $isBn ? 'ব্র্যান্ড →' : 'brands →' }}</span>
                            </a>
                        @endforeach
                    </div>
                </section>
                @endif
            </div>

            <aside class="company-side">
                <section class="card info-card" style="margin-top:0">
                    <h2 style="font-size:21px">{{ $isBn ? 'কোম্পানির তথ্য' : 'Company Profile' }}</h2>
                    <table class="kv-table">
                        <tr><td>{{ $isBn ? 'কোম্পানির নাম' : 'Company name' }}</td><td>{{ $company->name }}</td></tr>
                        @if($company->short_name)<tr><td>{{ $isBn ? 'সংক্ষিপ্ত নাম' : 'Short name' }}</td><td>{{ $company->short_name }}</td></tr>@endif
                        <tr><td>{{ $isBn ? 'দেশ' : 'Country' }}</td><td>{{ $isBn ? 'বাংলাদেশ' : ($company->country ?: 'Bangladesh') }}</td></tr>
                        @if($company->established_year)<tr><td>{{ $isBn ? 'প্রতিষ্ঠিত' : 'Established' }}</td><td>{{ $company->established_year }}</td></tr>@endif
                        @if($company->address)<tr><td>{{ $isBn ? 'ঠিকানা' : 'Address' }}</td><td>{{ $company->address }}</td></tr>@endif
                        @if($company->website)<tr><td>{{ $isBn ? 'ওয়েবসাইট' : 'Website' }}</td><td><a href="{{ $company->website }}" target="_blank" rel="noopener">{{ $company->website }}</a></td></tr>@endif
                        <tr><td>{{ $isBn ? 'তালিকাভুক্ত ওষুধ' : 'Listed products' }}</td><td>{{ $bnDigits(number_format($company->medicines_count)) }}</td></tr>
                        <tr><td>{{ $isBn ? 'তথ্যসূত্র' : 'Data source' }}</td><td>{{ $isBn ? 'ডিজিডিএ রেজিস্টার' : 'DGDA Register' }}</td></tr>
                    </table>
                </section>

                <div class="safety" style="margin-top:18px">
                    @if($isBn)
                        <h3>ওষুধ কেনার আগে</h3>
                        <p>প্যাকের গায়ে সর্বোচ্চ খুচরা মূল্য (MRP), মেয়াদ ও ডিএআর নম্বর দেখে নিন। প্রেসক্রিপশনের ওষুধ ডাক্তারের পরামর্শ ছাড়া খাবেন না।</p>
                        <div class="row"><span>জাতীয় জরুরি সেবা</span><b>৯৯৯</b></div>
                        <a href="{{ route($p . 'doctors.index') }}" class="btn" style="width:100%">ডাক্তার খুঁজুন</a>
                    @else
                        <h3>Before Buying Medicine</h3>
                        <p>Always check the printed MRP, expiry date and DAR number on the pack. Never take prescription medicines without a doctor’s advice.</p>
                        <div class="row"><span>National Emergency</span><b>999</b></div>
                        <a href="{{ route($p . 'doctors.index') }}" class="btn" style="width:100%">Find a Doctor</a>
                    @endif
                </div>
            </aside>
        </div>

        @if($otherCompanies->isNotEmpty())
        <section class="section">
            <div class="section-head">
                <div>
                    <h2>{{ $isBn ? 'অন্যান্য ওষুধ কোম্পানি' : 'Other Companies' }}</h2>
                    <p>{{ $isBn ? 'ডিজিডিএ নিবন্ধিত অন্যান্য প্রস্তুতকারক' : 'Other DGDA-licensed manufacturers in Bangladesh' }}</p>
                </div>
                <a class="all-link" href="{{ route($p . 'medicines.companies.index') }}">{{ $isBn ? 'সব কোম্পানি →' : 'All Companies →' }}</a>
            </div>
            <div class="other-company-grid">
                @foreach($otherCompanies as $oc)
                    <a class="company-tile" href="{{ route($p . 'medicines.companies.show', $oc->slug) }}">
                        <span class="company-mono" aria-hidden="true">{{ strtoupper(mb_substr($oc->name, 0, 1)) }}</span>
                        <div style="min-width:0">
                            <b>{{ $oc->name }}</b>
                            <span>{{ $bnDigits(number_format($oc->medicines_count)) }} {{ $isBn ? 'টি ওষুধ' : 'products' }}</span>
                        </div>
                    </a>
                @endforeach
            </div>
        </section>
        @endif

        <div class="disclaimer" style="margin-top:34px">
            @if($isBn)
                <b>সতর্কীকরণ:</b> এই পেজের তথ্য শুধু সাধারণ ধারণার জন্য, কোনো চিকিৎসা পরামর্শ নয়। যেকোনো ওষুধ সেবনের আগে ডাক্তার বা ফার্মাসিস্টের পরামর্শ নিন।
            @else
                <b>Disclaimer:</b> General information only — not medical advice. Prices shown are official MRP; consult a doctor or pharmacist before taking any medicine.
            @endif
        </div>
    </div>
</div>
@endsection
