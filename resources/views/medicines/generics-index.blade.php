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
                <span>{{ $isBn ? 'সব জেনেরিক' : 'All Generics' }}</span>
            </div>
            <h1>{{ $isBn ? 'সব জেনেরিক তালিকা (A–Z)' : 'All Generics (A–Z)' }}</h1>
            <p class="lead">{{ $isBn ? 'যেকোনো জেনেরিক বেছে নিয়ে তার সব ব্র্যান্ড ও সর্বোচ্চ খুচরা মূল্য (MRP) তুলনা করুন।' : 'Choose a generic to compare all registered brands and official MRP prices in Bangladesh.' }}</p>
        </div>
    </div>

    <div class="wrap page-body">
        <div class="az">
            <a href="{{ route($p . 'medicines.generics.index', ['q' => $q]) }}" class="{{ $letter === '' ? 'active' : '' }}">{{ $isBn ? 'সব' : 'All' }}</a>
            @foreach(range('A', 'Z') as $l)
                <a href="{{ route($p . 'medicines.generics.index', ['letter' => $l, 'q' => $q]) }}" class="{{ $letter === $l ? 'active' : '' }}">{{ $l }}</a>
            @endforeach
        </div>

        <form method="GET" action="{{ route($p . 'medicines.generics.index') }}" class="toolbar" style="max-width:540px;margin-bottom:20px">
            @if($letter)<input type="hidden" name="letter" value="{{ $letter }}">@endif
            <div class="field"><input type="search" name="q" value="{{ $q }}" placeholder="{{ $isBn ? 'জেনেরিক নাম খুঁজুন…' : 'Search generic name…' }}"></div>
            <button type="submit" class="btn small" style="min-height:50px">{{ $isBn ? 'খুঁজুন' : 'Search' }}</button>
        </form>

        @php $dict = $isBn ? app(\App\Services\MedicineBanglaDictionaryService::class) : null; @endphp
        <div class="panel">
            @forelse($generics as $gen)
                <a class="list-row" href="{{ route($p . 'medicines.generics.show', $gen->slug) }}">
                    <span>
                        <b>{{ $isBn ? $dict->generic($gen) : $gen->name }}</b>
                        <small>{{ ($isBn && $gen->medicine_class_bn) ? $gen->medicine_class_bn : ($gen->therapeutic_class ?: ($isBn ? 'ডিজিডিএ জেনেরিক' : 'DGDA Generic')) }}</small>
                    </span>
                    <span class="count">{{ $bnDigits(number_format($gen->medicines_count)) }} {{ $isBn ? 'টি ব্র্যান্ড' : 'brands' }}</span>
                </a>
            @empty
                <div class="empty">{{ $isBn ? 'কোনো জেনেরিক পাওয়া যায়নি।' : 'No generics found.' }}</div>
            @endforelse
        </div>

        @if($generics->hasPages())
            <div style="margin-top:18px">{{ $generics->links() }}</div>
        @endif
    </div>
</div>
@endsection
