@php
    $isBn = app()->getLocale() === 'bn';
    $p = $isBn ? 'bn.' : '';
    $dict = $isBn ? app(\App\Services\MedicineBanglaDictionaryService::class) : null;
    $showCheapest = $showCheapest ?? false;
    $pricedRows = $medicines->filter(fn ($m) => $m->unit_price !== null);
    $minPrice = ($showCheapest && $pricedRows->isNotEmpty()) ? (float) $pricedRows->min('unit_price') : null;
@endphp

@if($medicines->isEmpty())
    <div class="empty">
        <b style="font-size:18px;color:var(--ink)">{{ $isBn ? 'কোনো ওষুধ পাওয়া যায়নি' : 'No medicine found' }}</b><br>
        {{ $isBn ? 'বানান যাচাই করুন অথবা ফিল্টার মুছে আবার খুঁজুন।' : 'Check the spelling, or clear the filters and try again.' }}<br>
        <a href="{{ route($p . 'medicines.all') }}" class="btn small" style="margin-top:16px">
            {{ $isBn ? 'সব ফিল্টার মুছুন' : 'Clear Search & Filters' }}
        </a>
    </div>
@else
    <table class="med-table">
        <thead>
            <tr>
                <th>{{ $isBn ? 'ব্র্যান্ড' : 'Brand' }}</th>
                <th>{{ $isBn ? 'জেনেরিক' : 'Generic' }}</th>
                <th>{{ $isBn ? 'কোম্পানি' : 'Company' }}</th>
                <th>{{ $isBn ? 'প্যাক সাইজ' : 'Pack Size' }}</th>
                <th class="num">{{ $isBn ? 'ইউনিট দাম (MRP)' : 'Unit Price (MRP)' }}</th>
            </tr>
        </thead>
        <tbody>
            @foreach($medicines as $m)
                @php
                    $isCheapest = $minPrice !== null && $m->unit_price !== null && abs((float)$m->unit_price - $minPrice) < 0.001;
                    $rowBrand = $isBn ? $dict->brand($m) : $m->brand_name;
                    $rowDosage = $isBn ? $dict->dosageForm($m) : ($m->dosage_form ?: '—');
                    $rowStrength = $isBn ? $dict->formatStrengthBangla($m->strength) : ($m->strength ?: '');
                    $rowGeneric = $isBn ? $dict->generic($m->generic, $m->generic_base_name ?: $m->generic_name_raw) : ($m->generic?->name ?: $m->generic_base_name ?: $m->generic_name_raw ?: '—');
                    $rowCompany = $isBn ? $dict->company($m->company, $m->company_name_raw) : ($m->company?->name ?: $m->company_name_raw ?: '—');
                    $rowPackCalc = \App\Services\MedicinePackPriceHelper::calculate($m->pack_size, $m->unit_price !== null ? (float)$m->unit_price : null, $m->dosage_form);
                @endphp
                <tr onclick="window.location='{{ route($p . 'medicines.show', $m->slug) }}'" style="cursor:pointer">
                    <td>
                        <a href="{{ route($p . 'medicines.show', $m->slug) }}" class="brand" style="text-decoration:none">{{ $rowBrand }}</a>
                        @if($isCheapest)
                            <span class="tag" style="margin-left:4px">{{ $isBn ? 'সর্বনিম্ন দাম' : 'Lowest price' }}</span>
                        @endif
                        @if($m->showsPublicRemovedBadge())
                            <span class="tag red" style="margin-left:4px">{{ $isBn ? 'ডিজিডিএ তালিকায় নেই' : 'Not in DGDA' }}</span>
                        @endif
                        <div class="sub">
                            {{ $rowDosage ?: '—' }}
                            @if($rowStrength) · {{ $rowStrength }} @endif
                            · {{ $m->rx_required ? ($isBn ? 'প্রেসক্রিপশন (Rx)' : 'Rx') : ($isBn ? 'ওটিসি (OTC)' : 'OTC') }}
                        </div>
                    </td>
                    <td>
                        @if($m->generic)
                            <a href="{{ route($p . 'medicines.generics.show', $m->generic->slug) }}" onclick="event.stopPropagation()">
                                {{ $rowGeneric }}
                            </a>
                        @else
                            {{ $rowGeneric }}
                        @endif
                    </td>
                    <td>
                        @if($m->company)
                            <a href="{{ route($p . 'medicines.companies.show', $m->company->slug) }}" onclick="event.stopPropagation()" style="color:var(--ink);font-weight:500">
                                {{ $rowCompany }}
                            </a>
                        @else
                            {{ $rowCompany }}
                        @endif
                    </td>
                    <td style="font-size:13.5px;color:var(--muted)">{{ $m->pack_size ?: '—' }}</td>
                    <td class="num" data-label="{{ $isBn ? 'ইউনিট দাম' : 'Unit Price (MRP)' }}">
                        @if($m->unit_price !== null)
                            <b style="color:var(--green-ink);font-size:16px">৳{{ number_format((float)$m->unit_price, 2) }}</b>
                            @if($rowPackCalc['is_multi_unit'] && $rowPackCalc['pack_total'] !== null)
                                <div style="font-size:12px;color:var(--muted)">
                                    {{ $isBn ? 'প্যাক:' : 'Pack:' }} ৳{{ number_format($rowPackCalc['pack_total'], 2) }}
                                </div>
                            @endif
                        @else
                            <span style="color:var(--muted);font-size:13px">{{ $isBn ? 'দাম নেই' : 'No price' }}</span>
                        @endif
                    </td>
                </tr>
            @endforeach
        </tbody>
    </table>
@endif
