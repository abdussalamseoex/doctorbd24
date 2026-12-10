@extends('layouts.app')

@section('content')
@php
    $isBn = app()->getLocale() === 'bn';
    $p = $isBn ? 'bn.' : '';
    $bnDigits = fn ($v) => $isBn ? strtr((string) $v, ['0'=>'০','1'=>'১','2'=>'২','3'=>'৩','4'=>'৪','5'=>'৫','6'=>'৬','7'=>'৭','8'=>'৮','9'=>'৯']) : (string) $v;
@endphp
@include('medicines.partials.styles')

<div class="med-app">
    <div class="page-head">
        <div class="wrap">
            <div class="crumbs">
                <a href="{{ route($p . 'medicines.index') }}">{{ $isBn ? 'ওষুধ' : 'Medicines' }}</a>
                <span>›</span>
                <span>{{ $isBn ? 'সব কোম্পানি' : 'All Companies' }}</span>
            </div>
            <h1>{{ $isBn ? 'ওষুধ প্রস্তুতকারক কোম্পানি (A–Z)' : 'Pharmaceutical Companies (A–Z)' }}</h1>
            <p class="lead">{{ $isBn ? 'ডিজিডিএ নিবন্ধিত ওষুধ কোম্পানি ও প্রতিটি কোম্পানির ওষুধের তালিকা।' : 'Browse DGDA-licensed pharmaceutical manufacturers in Bangladesh.' }}</p>
        </div>
    </div>

    <div class="wrap page-body">
        <div class="az">
            <a href="{{ route($p . 'medicines.companies.index', ['q' => $q]) }}" class="{{ $letter === '' ? 'active' : '' }}">{{ $isBn ? 'সব' : 'All' }}</a>
            @foreach(range('A', 'Z') as $l)
                <a href="{{ route($p . 'medicines.companies.index', ['letter' => $l, 'q' => $q]) }}" class="{{ $letter === $l ? 'active' : '' }}">{{ $l }}</a>
            @endforeach
        </div>

        <form method="GET" action="{{ route($p . 'medicines.companies.index') }}" class="toolbar" style="max-width:540px;margin-bottom:20px">
            @if($letter)<input type="hidden" name="letter" value="{{ $letter }}">@endif
            <div class="field"><input type="search" name="q" value="{{ $q }}" placeholder="{{ $isBn ? 'কোম্পানির নাম খুঁজুন…' : 'Search company name…' }}"></div>
            <button type="submit" class="btn small" style="min-height:50px">{{ $isBn ? 'খুঁজুন' : 'Search' }}</button>
        </form>

        @php $dict = $isBn ? app(\App\Services\MedicineBanglaDictionaryService::class) : null; @endphp
        <div class="other-company-grid">
            @forelse($companies as $comp)
                @php
                    $cFull = $isBn ? $dict->company($comp) : $comp->name;
                    $cInitial = strtoupper(substr(preg_replace('/[^A-Za-z0-9]/', '', $comp->name) ?: 'M', 0, 1));
                @endphp
                <a class="company-tile" href="{{ route($p . 'medicines.companies.show', $comp->slug) }}" style="background:var(--card)">
                    <span class="company-mono" aria-hidden="true">{{ $cInitial }}</span>
                    <div style="min-width:0">
                        <b>{{ $cFull }}</b>
                        <span>{{ $bnDigits(number_format($comp->medicines_count)) }} {{ $isBn ? 'টি ওষুধ' : 'products' }}</span>
                    </div>
                </a>
            @empty
                <div class="empty" style="grid-column:1/-1">{{ $isBn ? 'কোনো কোম্পানি পাওয়া যায়নি।' : 'No companies found.' }}</div>
            @endforelse
        </div>

        @if($companies->hasPages())
            <div style="margin-top:18px">{{ $companies->links() }}</div>
        @endif
    </div>
</div>
@endsection
