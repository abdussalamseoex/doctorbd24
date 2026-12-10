@extends('layouts.app')

@php
    $isBn = app()->getLocale() === 'bn';
    $p = $isBn ? 'bn.' : '';
    $bnDigits = fn ($v) => $isBn ? strtr((string) $v, ['0'=>'০','1'=>'১','2'=>'২','3'=>'৩','4'=>'৪','5'=>'৫','6'=>'৬','7'=>'৭','8'=>'৮','9'=>'৯']) : (string) $v;
    $dict = $isBn ? app(\App\Services\MedicineBanglaDictionaryService::class) : null;
    $genericDisplay = $isBn ? $dict->generic($generic) : $generic->name;

    $itemListSchema = [
        '@context' => 'https://schema.org',
        '@type' => 'ItemList',
        'name' => $generic->name . ($isBn ? ' — বাংলাদেশের সব ব্র্যান্ড' : ' Brands in Bangladesh'),
        'numberOfItems' => $brands->total(),
        'itemListElement' => $brands->getCollection()->values()->map(fn ($m, $idx) => [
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
                <a href="{{ route($p . 'medicines.generics.index') }}">{{ $isBn ? 'জেনেরিক' : 'Generics' }}</a>
                <span>›</span>
                <span>{{ $genericDisplay }}</span>
            </div>
            <span class="tag">{{ $isBn ? 'জেনেরিক' : 'Generic' }}</span>
            <h1 style="margin-top:12px">{{ $genericDisplay }}</h1>
            <p class="lead">
                @if($isBn)
                    {{ $generic->bn_summary ?: "বাংলাদেশে ডিজিডিএ নিবন্ধিত {$genericDisplay} জেনেরিকের সব ব্র্যান্ড ও সর্বোচ্চ খুচরা মূল্য (MRP) তুলনা।" }}
                @else
                    {{ $generic->overview ?: "All DGDA-registered brands of {$generic->name} in Bangladesh, sorted by official MRP price." }}
                @endif
            </p>
        </div>
    </div>

    <div class="wrap page-body">
        <div class="mini-stats">
            <div>
                <b>{{ $bnDigits(number_format($brands->total())) }}</b>
                <span>{{ $isBn ? 'বাংলাদেশে ব্র্যান্ড' : 'Brands in Bangladesh' }}</span>
            </div>
            <div>
                <b>{{ $bnDigits(number_format($totalCompanies)) }}</b>
                <span>{{ $isBn ? 'প্রস্তুতকারক কোম্পানি' : 'Manufacturers' }}</span>
            </div>
            <div>
                <b>
                    @if($allBrandPrices && $allBrandPrices->min_price !== null)
                        ৳{{ number_format((float)$allBrandPrices->min_price, 2) }}–{{ number_format((float)$allBrandPrices->max_price, 2) }}
                    @else
                        —
                    @endif
                </b>
                <span>{{ $isBn ? 'ইউনিট দামের সীমা (MRP)' : 'Price range / unit (MRP)' }}</span>
            </div>
            <div>
                <b style="font-size:18px;padding-top:4px">{{ $generic->therapeutic_class ?: ($isBn ? 'ডিজিডিএ জেনেরিক' : 'DGDA Generic') }}</b>
                <span>{{ $isBn ? 'থেরাপিউটিক শ্রেণি' : 'Therapeutic class' }}</span>
            </div>
        </div>

        <section class="section">
            <div class="section-head">
                <div>
                    <h2>{{ $isBn ? 'সব ব্র্যান্ড — দাম অনুযায়ী সাজানো' : 'All Brands — Sorted by Price' }}</h2>
                    <p>{{ $isBn ? "{$genericDisplay} — ডিজিডিএ নিবন্ধিত ব্র্যান্ড ও MRP দাম তুলনা" : "{$generic->name} — DGDA register brands with MRP price comparison" }}</p>
                </div>
                <a class="all-link" href="{{ route($p . 'medicines.all', ['q' => $generic->name, 'type' => 'generic']) }}">
                    {{ $isBn ? 'তালিকায় খুঁজুন →' : 'Search in List →' }}
                </a>
            </div>
            @include('medicines.partials.table', ['medicines' => $brands->getCollection(), 'showCheapest' => true])
            @if($brands->hasPages())
                <div style="margin-top:18px">{{ $brands->links() }}</div>
            @endif
        </section>

        @if($generic->indication || $generic->dosage_adult)
        <div class="two-col" style="margin-top:26px">
            @if($generic->indication)
            <section class="card info-card" style="margin-top:0">
                <h2 style="font-size:21px">{{ $isBn ? 'ব্যবহার' : 'Uses' }}</h2>
                <p>{{ $generic->indication }}</p>
            </section>
            @endif
            @if($generic->dosage_adult)
            <section class="card info-card" style="margin-top:0">
                <h2 style="font-size:21px">{{ $isBn ? 'সাধারণ মাত্রা' : 'Common Dosage' }}</h2>
                <div class="dose-box"><p>{{ $generic->dosage_adult }}</p></div>
            </section>
            @endif
        </div>
        @endif

        @if($otherGenerics->isNotEmpty())
        <section class="section">
            <div class="section-head">
                <div><h2>{{ $isBn ? 'অন্যান্য জনপ্রিয় জেনেরিক' : 'Other Popular Generics' }}</h2></div>
                <a class="all-link" href="{{ route($p . 'medicines.generics.index') }}">{{ $isBn ? 'সব জেনেরিক →' : 'All Generics →' }}</a>
            </div>
            <div class="company-row">
                @foreach($otherGenerics as $og)
                    <a class="company-pill" href="{{ route($p . 'medicines.generics.show', $og->slug) }}">
                        {{ $og->name }}<span>{{ $bnDigits($og->medicines_count) }} {{ $isBn ? 'ব্র্যান্ড' : 'brands' }}</span>
                    </a>
                @endforeach
            </div>
        </section>
        @endif

        <div class="disclaimer" style="margin-top:34px">
            @if($isBn)
                <b>সতর্কীকরণ:</b> এই তথ্য শুধু সাধারণ ধারণার জন্য, কোনো চিকিৎসা পরামর্শ নয়। ওষুধের মাত্রা অবশ্যই ডাক্তার বা ফার্মাসিস্টের পরামর্শে ঠিক করুন।
            @else
                <b>Disclaimer:</b> General information only — not medical advice. Proper dosage must always be decided by a registered doctor or pharmacist.
            @endif
        </div>
    </div>
</div>
@endsection
