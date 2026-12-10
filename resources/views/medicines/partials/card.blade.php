@php
    $isBn = app()->getLocale() === 'bn';
    $p = $isBn ? 'bn.' : '';
    $bnDigits = fn ($v) => $isBn ? strtr((string) $v, ['0'=>'০','1'=>'১','2'=>'২','3'=>'৩','4'=>'৪','5'=>'৫','6'=>'৬','7'=>'৭','8'=>'৮','9'=>'৯']) : (string) $v;
    $dict = $isBn ? app(\App\Services\MedicineBanglaDictionaryService::class) : null;
    $dispBrand = $isBn ? $dict->brand($medicine) : $medicine->brand_name;
    $dispGeneric = $isBn ? $dict->generic($medicine->generic, $medicine->generic_base_name ?: $medicine->generic_name_raw) : ($medicine->generic_base_name ?: $medicine->generic_name_raw);
    $dispCompany = $isBn ? $dict->company($medicine->company, $medicine->company_name_raw) : ($medicine->company?->name ?: ($medicine->company_name_raw ?: '—'));
    $dispDosage = $isBn ? $dict->dosageForm($medicine) : $medicine->dosage_form;
    $dispStrength = $isBn ? $dict->formatStrengthBangla($medicine->strength) : ($medicine->strength ?: '');
    $detailUrl = route($p . 'medicines.show', $medicine->slug);
    $pricedCounts = $pricedCountsByGeneric ?? [];
    $canComparePrice = $medicine->generic_id && (($pricedCounts[$medicine->id] ?? $pricedCounts[$medicine->generic_id] ?? 0) > 2);
    $packCalc = \App\Services\MedicinePackPriceHelper::calculate($medicine->pack_size, $medicine->unit_price !== null ? (float)$medicine->unit_price : null, $medicine->dosage_form);
    $catLabel = $medicine->category
        ? ($isBn && $medicine->category->name_bn ? $medicine->category->name_bn : $medicine->category->name)
        : null;
@endphp
<article class="med-card">
    <div class="med-top">
        <span class="med-thumb" aria-hidden="true">
            <svg width="28" height="28" viewBox="0 0 24 24" fill="none" stroke="#16a34a" stroke-width="1.9" stroke-linecap="round">
                <rect x="3" y="8.5" width="18" height="7" rx="3.5" transform="rotate(-35 12 12)"/>
                <path d="M9.5 6.5l5 11" transform="rotate(-35 12 12)"/>
            </svg>
        </span>
        <div style="min-width:0;flex:1">
            <div class="brand">
                <a href="{{ $detailUrl }}" style="color:inherit;text-decoration:none">{{ $dispBrand }}</a>
                <svg class="verified" viewBox="0 0 24 24" fill="#22c55e" aria-label="{{ $isBn ? 'ডিজিডিএ নিবন্ধিত' : 'DGDA Registered' }}">
                    <path d="M12 1.8l2.5 2 3.2-.3 1 3 3 1.2-1.2 3 1.2 3-3 1.2-1 3-3.2-.3-2.5 2-2.5-2-3.2.3-1-3-3-1.2L3.5 10 2.3 7l3-1.2 1-3 3.2.3z"/>
                    <path d="M8.8 12.4l2.2 2.2 4.2-4.4" stroke="#fff" stroke-width="2" fill="none" stroke-linecap="round" stroke-linejoin="round"/>
                </svg>
            </div>
            <div class="generic">
                {{ $dispGeneric }}
                @if($dispStrength) · {{ $dispStrength }} @endif
            </div>
        </div>
    </div>

    <div class="med-tags">
        @if($dispDosage)
            <span class="tag">{{ $dispDosage }}</span>
        @endif
        @if($medicine->rx_required)
            <span class="tag red">{{ $isBn ? 'প্রেসক্রিপশন (Rx)' : 'Rx only' }}</span>
        @else
            <span class="tag amber">{{ $isBn ? 'ওটিসি (OTC)' : 'OTC' }}</span>
        @endif
        @if($catLabel)
            <span class="tag gray">{{ $catLabel }}</span>
        @endif
        @if($medicine->showsPublicRemovedBadge())
            <span class="tag red">{{ $isBn ? 'ডিজিডিএ তালিকায় নেই' : 'Not in DGDA Register' }}</span>
        @endif
    </div>

    <div class="med-meta">
        <span>🏭</span>
        @if($medicine->company)
            <a href="{{ route($p . 'medicines.companies.show', $medicine->company->slug) }}" style="color:inherit;font-weight:500">
                {{ $dispCompany }}
            </a>
        @else
            <span>{{ $dispCompany ?: '—' }}</span>
        @endif
    </div>

    <div class="med-price">
        @if($medicine->unit_price !== null)
            <b>৳{{ number_format((float)$medicine->unit_price, 2) }}</b>
            <span>
                {{ $isBn ? 'প্রতি ইউনিট (MRP)' : 'MRP / unit' }}
                @if($packCalc['is_multi_unit'] && $packCalc['pack_total'] !== null)
                    · {{ $isBn ? 'প্যাক:' : 'Pack:' }} ৳{{ number_format($packCalc['pack_total'], 2) }}
                @elseif($medicine->pack_size)
                    · {{ $medicine->pack_size }}
                @endif
            </span>
        @else
            <b style="font-size:14.5px;color:var(--muted)">
                {{ $isBn ? 'ডিজিডিএ-তে দাম তালিকাভুক্ত নয়' : 'Price not listed in DGDA' }}
            </b>
        @endif
    </div>

    <div class="med-actions" style="{{ $canComparePrice ? '' : 'grid-template-columns:1fr' }}">
        <a href="{{ $detailUrl }}" class="btn {{ $canComparePrice ? 'outline' : '' }} small">{{ $isBn ? 'বিস্তারিত দেখুন' : 'View Details' }}</a>
        @if($canComparePrice)
            <a href="{{ route($p . 'medicines.generics.show', $medicine->generic->slug) }}" class="btn small">{{ $isBn ? 'দাম তুলনা' : 'Compare Price' }}</a>
        @endif
    </div>
</article>
