@extends('layouts.app')

@section('content')
@php
    $isBn = app()->getLocale() === 'bn';
    $p = $isBn ? 'bn.' : '';
    $bnDigits = fn ($v) => $isBn ? strtr((string) $v, ['0'=>'০','1'=>'১','2'=>'২','3'=>'৩','4'=>'৪','5'=>'৫','6'=>'৬','7'=>'৭','8'=>'৮','9'=>'৯']) : (string) $v;
    $dict = $isBn ? app(\App\Services\MedicineBanglaDictionaryService::class) : null;
    $baseQuery = request()->except('page');
    $buildUrl = fn (array $override) => route($p . 'medicines.all', array_filter(array_merge($baseQuery, $override), fn ($v) => $v !== null && $v !== ''));
    $hasActiveFilters = $q !== '' || $letter !== '' || $form !== '' || $companySlug !== '' || $categorySlug !== '' || $rx !== '' || ($audience ?? 'human') === 'vet';
@endphp
@include('medicines.partials.styles')

<div class="med-app">
    <div class="page-head">
        <div class="wrap">
            <div class="crumbs">
                <a href="{{ route($p . 'medicines.index') }}">{{ $isBn ? 'ওষুধ' : 'Medicines' }}</a>
                <span>›</span>
                <span>{{ $isBn ? 'সব ওষুধ' : 'All Medicines' }}</span>
            </div>
            <h1>{{ $isBn ? 'সব ওষুধের তালিকা' : 'All Medicines' }}</h1>
            <p class="lead">
                {{ $isBn
                    ? 'ব্র্যান্ড, জেনেরিক বা কোম্পানি দিয়ে খুঁজুন এবং ধরন, ক্যাটাগরি ও কোম্পানি অনুযায়ী ফিল্টার করুন।'
                    : 'Search by brand, generic or company. Use filters to narrow by dosage form, category and manufacturer.' }}
            </p>
        </div>
    </div>

    <div class="wrap page-body">
        {{-- A-Z Bar --}}
        <div class="az" aria-label="{{ $isBn ? 'অক্ষর অনুযায়ী খুঁজুন' : 'Browse by letter' }}">
            <a href="{{ $buildUrl(['letter' => '']) }}" class="{{ $letter === '' ? 'active' : '' }}">{{ $isBn ? 'সব' : 'All' }}</a>
            @foreach(range('A', 'Z') as $l)
                <a href="{{ $buildUrl(['letter' => $l]) }}" class="{{ $letter === $l ? 'active' : '' }}">{{ $l }}</a>
            @endforeach
        </div>

        <div class="list-layout">
            {{-- Filter Sidebar --}}
            <aside class="panel filters">
                <h3 style="margin-bottom:14px">{{ $isBn ? 'ফিল্টার' : 'Filters' }}</h3>

                <div class="group">
                    <span>{{ $isBn ? 'ওষুধের বিভাগ' : 'Medicine Type' }}</span>
                    <div class="chips">
                        <a class="chip {{ ($audience ?? 'human') !== 'vet' ? 'active' : '' }}"
                           href="{{ $buildUrl(['audience' => '']) }}">
                            {{ $isBn ? 'মানুষের ওষুধ' : 'Human Medicines' }}
                        </a>
                        <a class="chip {{ ($audience ?? 'human') === 'vet' ? 'active' : '' }}"
                           href="{{ $buildUrl(['audience' => 'vet']) }}">
                            {{ $isBn ? 'পশুচিকিৎসা (Vet)' : 'Veterinary (Vet)' }} ({{ $bnDigits(number_format($vetCount ?? 0)) }})
                        </a>
                    </div>
                </div>

                <div class="group">
                    <span>{{ $isBn ? 'ক্যাটাগরি' : 'Category' }}</span>
                    <div class="chips">
                        @foreach($filterCategories as $fc)
                            <a class="chip {{ $categorySlug === $fc->slug ? 'active' : '' }}"
                               href="{{ $buildUrl(['category' => $categorySlug === $fc->slug ? '' : $fc->slug]) }}">
                                {{ $isBn && $fc->name_bn ? $fc->name_bn : $fc->name }}
                            </a>
                        @endforeach
                    </div>
                </div>

                <div class="group">
                    <span>{{ $isBn ? 'ওষুধের ধরন' : 'Dosage Form' }}</span>
                    <div class="chips">
                        @foreach($filterForms as $ff)
                            <a class="chip {{ strcasecmp($form, $ff) === 0 ? 'active' : '' }}"
                               href="{{ $buildUrl(['form' => strcasecmp($form, $ff) === 0 ? '' : $ff]) }}">
                                {{ $isBn ? $dict->resolve('dosage_form', $ff) : $ff }}
                            </a>
                        @endforeach
                    </div>
                </div>

                <div class="group">
                    <span>{{ $isBn ? 'কোম্পানি' : 'Company' }}</span>
                    <div class="chips">
                        @foreach($filterCompanies as $fco)
                            <a class="chip {{ $companySlug === $fco->slug ? 'active' : '' }}"
                               href="{{ $buildUrl(['company' => $companySlug === $fco->slug ? '' : $fco->slug]) }}">
                                {{ $isBn ? $dict->company($fco) : $fco->name }}
                            </a>
                        @endforeach
                    </div>
                </div>

                <div class="group">
                    <span>{{ $isBn ? 'প্রেসক্রিপশন' : 'Prescription' }}</span>
                    <div class="chips">
                        <a class="chip {{ $rx === 'OTC' ? 'active' : '' }}" href="{{ $buildUrl(['rx' => $rx === 'OTC' ? '' : 'OTC']) }}">{{ $isBn ? 'ওটিসি (OTC)' : 'OTC' }}</a>
                        <a class="chip {{ $rx === 'Rx' ? 'active' : '' }}" href="{{ $buildUrl(['rx' => $rx === 'Rx' ? '' : 'Rx']) }}">{{ $isBn ? 'শুধু প্রেসক্রিপশন (Rx)' : 'Rx only' }}</a>
                    </div>
                </div>

                <a href="{{ route($p . 'medicines.all') }}" class="btn outline small" style="width:100%">
                    {{ $isBn ? 'সব ফিল্টার মুছুন' : 'Clear all filters' }}
                </a>
            </aside>

            {{-- Results Column --}}
            <section>
                <form method="GET" action="{{ route($p . 'medicines.all') }}" class="toolbar">
                    @if($letter)<input type="hidden" name="letter" value="{{ $letter }}">@endif
                    @if($form)<input type="hidden" name="form" value="{{ $form }}">@endif
                    @if($companySlug)<input type="hidden" name="company" value="{{ $companySlug }}">@endif
                    @if($categorySlug)<input type="hidden" name="category" value="{{ $categorySlug }}">@endif
                    @if($rx)<input type="hidden" name="rx" value="{{ $rx }}">@endif
                    @if(($audience ?? 'human') === 'vet')<input type="hidden" name="audience" value="vet">@endif
                    <input type="hidden" name="view" value="{{ $viewMode }}">

                    <div class="field">
                        <input name="q" type="search" value="{{ $q }}"
                               placeholder="{{ $isBn ? 'খুঁজুন — ব্র্যান্ড, জেনেরিক, কোম্পানি বা ডিএআর নম্বর…' : 'Search — Acical, Paracetamol, ACI, DAR…' }}"
                               aria-label="{{ $isBn ? 'তালিকায় খুঁজুন' : 'Search in list' }}">
                    </div>

                    <select name="sort" onchange="this.form.submit()" aria-label="{{ $isBn ? 'সাজানোর ক্রম' : 'Sort results' }}">
                        <option value="name" @selected($sort === 'name')>{{ $isBn ? 'সাজান: নাম (A–Z)' : 'Sort: Name (A–Z)' }}</option>
                        <option value="priceAsc" @selected($sort === 'priceAsc')>{{ $isBn ? 'দাম: কম থেকে বেশি' : 'Price: Low to High' }}</option>
                        <option value="priceDesc" @selected($sort === 'priceDesc')>{{ $isBn ? 'দাম: বেশি থেকে কম' : 'Price: High to Low' }}</option>
                    </select>

                    <button type="submit" class="btn small" style="min-height:50px">{{ $isBn ? 'খুঁজুন' : 'Search' }}</button>

                    <div class="view-toggle" role="group" aria-label="{{ $isBn ? 'দেখার ধরন' : 'Result view' }}">
                        <a href="{{ $buildUrl(['view' => 'table']) }}" class="{{ $viewMode !== 'cards' ? 'active' : '' }}">{{ $isBn ? 'টেবিল' : 'Table' }}</a>
                        <a href="{{ $buildUrl(['view' => 'cards']) }}" class="{{ $viewMode === 'cards' ? 'active' : '' }}">{{ $isBn ? 'কার্ড' : 'Cards' }}</a>
                    </div>
                </form>

                {{-- Active Filter Chips --}}
                @if($hasActiveFilters)
                <div class="active-filters">
                    <span style="font-size:13px;color:var(--muted)">{{ $isBn ? 'সক্রিয় ফিল্টার:' : 'Active:' }}</span>
                    @if($q !== '')
                        <a class="active-chip" href="{{ $buildUrl(['q' => '']) }}">“{{ $q }}” ✕</a>
                    @endif
                    @if($letter !== '')
                        <a class="active-chip" href="{{ $buildUrl(['letter' => '']) }}">{{ $isBn ? 'অক্ষর' : 'Letter' }}: {{ $letter }} ✕</a>
                    @endif
                    @if($categorySlug !== '')
                        <a class="active-chip" href="{{ $buildUrl(['category' => '']) }}">{{ $categorySlug }} ✕</a>
                    @endif
                    @if($form !== '')
                        <a class="active-chip" href="{{ $buildUrl(['form' => '']) }}">{{ $form }} ✕</a>
                    @endif
                    @if($companySlug !== '')
                        <a class="active-chip" href="{{ $buildUrl(['company' => '']) }}">{{ $companySlug }} ✕</a>
                    @endif
                    @if($rx !== '')
                        <a class="active-chip" href="{{ $buildUrl(['rx' => '']) }}">{{ $rx }} ✕</a>
                    @endif
                </div>
                @endif

                <div class="result-meta">
                    <b>{{ $bnDigits(number_format($medicines->total())) }}</b> {{ $isBn ? 'টি ওষুধ পাওয়া গেছে' : 'medicines found' }}
                </div>

                @if($viewMode === 'cards')
                    @if($medicines->isEmpty())
                        @include('medicines.partials.table', ['medicines' => $medicines])
                    @else
                        <div class="med-grid" style="grid-template-columns:repeat(auto-fill,minmax(260px,1fr))">
                            @foreach($medicines as $med)
                                @include('medicines.partials.card', ['medicine' => $med])
                            @endforeach
                        </div>
                    @endif
                @else
                    @include('medicines.partials.table', ['medicines' => $medicines])
                @endif

                @if($medicines->hasPages())
                    <div style="margin-top:20px">
                        {{ $medicines->links() }}
                    </div>
                @endif
            </section>
        </div>
    </div>
</div>
@endsection
