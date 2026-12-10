@extends('admin.layouts.app')

@section('title', 'All Medicines (DGDA)')

@section('content')
<div class="space-y-5 pb-24">
    <div class="flex flex-col md:flex-row md:items-center justify-between gap-3">
        <div>
            <h2 class="text-xl font-bold text-gray-900 dark:text-white">All Medicines</h2>
            <p class="text-xs text-gray-500">Manage medicines, auto-assigned DGDA links, MRP prices, price history, and one-click Rerun.</p>
        </div>
        <div class="flex flex-wrap gap-2">
            <a href="{{ route('admin.medicines.import-export.export', array_merge(['module' => 'medicines'], request()->only(['q', 'category_id', 'price_status', 'dgda_status']))) }}" class="px-3.5 py-2 rounded-xl bg-slate-800 hover:bg-slate-900 text-white text-xs font-bold">
                ⬇ Export XLSX
            </a>
            <a href="{{ route('admin.medicines.import-export.index', ['tab' => 'medicines']) }}" class="px-3.5 py-2 rounded-xl bg-sky-600 hover:bg-sky-700 text-white text-xs font-bold">
                ⬆ Import XLSX
            </a>
            <a href="{{ route('admin.medicines.import-export.index', ['tab' => 'images']) }}" class="px-3.5 py-2 rounded-xl bg-violet-600 hover:bg-violet-700 text-white text-xs font-bold">
                🖼 Images ZIP
            </a>
            <a href="{{ route('admin.medicines.create') }}" class="px-4 py-2 rounded-xl bg-[#0a2a44] hover:bg-[#123f63] text-white text-xs font-bold">
                + Add Medicine
            </a>
            <a href="{{ route('admin.medicines.generics.index') }}" class="px-3.5 py-2 rounded-xl bg-indigo-600 hover:bg-indigo-700 text-white text-xs font-bold">
                Generics CMS
            </a>
            <a href="{{ route('admin.medicines.scraper') }}" class="px-3.5 py-2 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-bold">
                DGDA Auto-Scraper
            </a>
            <a href="{{ route('admin.medicines.verification') }}" class="px-3.5 py-2 rounded-xl bg-amber-500 hover:bg-amber-600 text-white text-xs font-bold">
                Verification Queue
            </a>
        </div>
    </div>

    {{-- Filters --}}
    <form method="GET" class="bg-white dark:bg-gray-900 rounded-2xl p-4 border border-gray-200 dark:border-gray-800 shadow-sm grid grid-cols-1 md:grid-cols-6 gap-3">
        <input type="search" name="q" value="{{ request('q') }}" placeholder="Search brand, generic, company or DAR..."
               class="md:col-span-2 rounded-xl border-gray-300 dark:border-gray-700 dark:bg-gray-800 text-sm">
        <select name="category_id" class="rounded-xl border-gray-300 dark:border-gray-700 dark:bg-gray-800 text-sm">
            <option value="">All Categories</option>
            @foreach($categories as $cat)
                <option value="{{ $cat->id }}" @selected(request('category_id') == $cat->id)>{{ $cat->name }}</option>
            @endforeach
        </select>
        <select name="price_status" class="rounded-xl border-gray-300 dark:border-gray-700 dark:bg-gray-800 text-sm">
            <option value="">All Price Status</option>
            <option value="ok" @selected(request('price_status') === 'ok')>OK (Priced)</option>
            <option value="no_price" @selected(request('price_status') === 'no_price')>No Price</option>
            <option value="pending" @selected(request('price_status') === 'pending')>Pending</option>
            <option value="failed" @selected(request('price_status') === 'failed')>Failed</option>
        </select>
        <select name="dgda_status" class="rounded-xl border-gray-300 dark:border-gray-700 dark:bg-gray-800 text-sm">
            <option value="">All DGDA Status</option>
            <option value="active" @selected(request('dgda_status') === 'active')>Active</option>
            <option value="removed_from_dgda" @selected(request('dgda_status') === 'removed_from_dgda')>Needs Verification</option>
            <option value="confirmed_removed" @selected(request('dgda_status') === 'confirmed_removed')>Confirmed Removed</option>
        </select>
        <div class="flex gap-2">
            <button class="flex-1 px-4 py-2 rounded-xl bg-[#0a2a44] text-white text-sm font-semibold">Filter</button>
            <a href="{{ route('admin.medicines.index') }}" class="px-3 py-2 rounded-xl border border-gray-300 dark:border-gray-700 text-sm">Reset</a>
        </div>
    </form>

    {{-- Table --}}
    <div class="bg-white dark:bg-gray-900 rounded-2xl border border-gray-200 dark:border-gray-800 shadow-sm overflow-hidden">
        <div class="px-4 py-3 border-b border-gray-200 dark:border-gray-800 text-xs text-gray-500">
            Total {{ number_format($medicines->total()) }} medicines found
        </div>
        <div class="overflow-x-auto">
            <table class="min-w-full text-xs">
                <thead class="bg-gray-50 dark:bg-gray-800 text-gray-500 uppercase">
                    <tr>
                        <th class="px-4 py-3 text-left">Brand / Strength</th>
                        <th class="px-4 py-3 text-left">Generic</th>
                        <th class="px-4 py-3 text-left">Company / Category</th>
                        <th class="px-4 py-3 text-left">DAR No</th>
                        <th class="px-4 py-3 text-left">Pack Size</th>
                        <th class="px-4 py-3 text-right">MRP (BDT)</th>
                        <th class="px-4 py-3 text-left">DGDA Link &amp; Status</th>
                        <th class="px-4 py-3 text-right">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100 dark:divide-gray-800">
                    @forelse($medicines as $med)
                    <tr class="hover:bg-gray-50 dark:hover:bg-gray-800/40">
                        <td class="px-4 py-3">
                            <div class="font-bold text-sm text-gray-900 dark:text-white">{{ $med->brand_name }}</div>
                            <div class="text-gray-500">{{ $med->dosage_form ?: '—' }} {{ $med->strength ? '· ' . $med->strength : '' }}</div>
                        </td>
                        <td class="px-4 py-3 max-w-[220px]">
                            <div class="font-medium text-gray-800 dark:text-gray-200">{{ $med->generic_base_name ?: $med->generic_name_raw }}</div>
                        </td>
                        <td class="px-4 py-3">
                            <div class="font-medium">{{ $med->company?->name ?: $med->company_name_raw }}</div>
                            <span class="inline-block mt-0.5 px-1.5 py-0.5 rounded bg-gray-100 dark:bg-gray-800 text-[10px]">{{ $med->category?->name }}</span>
                        </td>
                        <td class="px-4 py-3 font-mono">{{ $med->dar_no ?: '—' }}</td>
                        <td class="px-4 py-3">{{ $med->pack_size ?: '—' }}</td>
                        <td class="px-4 py-3 text-right whitespace-nowrap">
                            @if($med->unit_price !== null)
                                <div class="font-bold text-sm text-emerald-600">৳{{ number_format((float)$med->unit_price, 2) }}</div>
                                @if($med->priceHistories->isNotEmpty())
                                    <div class="text-[10px] text-sky-600" title="Previous price">Prev: ৳{{ number_format((float)$med->priceHistories->first()->old_price, 2) }}</div>
                                @endif
                            @else
                                <span class="text-gray-400">No Price</span>
                            @endif
                        </td>
                        <td class="px-4 py-3">
                            <div class="flex flex-wrap items-center gap-1.5">
                                @if($med->price_status === 'ok')
                                    <span class="px-1.5 py-0.5 rounded bg-emerald-100 text-emerald-700 font-semibold">OK</span>
                                @elseif($med->price_status === 'no_price')
                                    <span class="px-1.5 py-0.5 rounded bg-gray-100 text-gray-600">No Price</span>
                                @elseif($med->price_status === 'failed')
                                    <span class="px-1.5 py-0.5 rounded bg-red-100 text-red-700">Failed</span>
                                @else
                                    <span class="px-1.5 py-0.5 rounded bg-amber-100 text-amber-700">Pending</span>
                                @endif

                                @if($med->dgda_status === 'removed_from_dgda')
                                    <span class="px-1.5 py-0.5 rounded bg-amber-500 text-white font-semibold">Verify</span>
                                @elseif($med->dgda_status === 'confirmed_removed')
                                    <span class="px-1.5 py-0.5 rounded bg-red-600 text-white font-semibold">Removed</span>
                                @endif
                            </div>
                            @if($med->dgda_url)
                                <a href="{{ $med->dgda_url }}" target="_blank" class="inline-block mt-1 text-sky-600 hover:underline">DGDA Source ↗</a>
                            @endif
                            @if($med->dgda_last_checked_at)
                                <div class="text-[10px] text-gray-400">{{ $med->dgda_last_checked_at->diffForHumans() }}</div>
                            @endif
                        </td>
                        <td class="px-4 py-3 text-right whitespace-nowrap">
                            <div class="flex items-center justify-end gap-1.5">
                                <a href="{{ route('admin.medicines.edit', $med) }}" class="px-2.5 py-1.5 rounded-lg bg-sky-600 hover:bg-sky-700 text-white font-semibold">
                                    Edit
                                </a>
                                @if($med->dgda_url && str_contains($med->dgda_url, 'Medicine_Price_Detail'))
                                    <form method="POST" action="{{ route('admin.medicines.rerun-single', $med) }}">
                                        @csrf
                                        <button class="px-2.5 py-1.5 rounded-lg bg-amber-500 hover:bg-amber-600 text-white font-semibold">
                                            ↻ Rerun
                                        </button>
                                    </form>
                                @endif
                            </div>
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="8" class="px-4 py-10 text-center text-gray-400">No medicines found. Run the DGDA Auto-Scraper or add a medicine.</td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="p-4 border-t border-gray-200 dark:border-gray-800">
            {{ $medicines->links() }}
        </div>
    </div>
</div>
@endsection
