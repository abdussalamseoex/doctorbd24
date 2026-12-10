@extends('admin.layouts.app')

@section('title', 'Companies CMS')

@section('content')
<div class="space-y-5 pb-24">
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div>
            <h2 class="text-xl font-bold text-gray-900 dark:text-white">Pharmaceutical Companies CMS</h2>
            <p class="text-xs text-gray-500">Manage full company names, logos, addresses, websites, and DGDA license status.</p>
        </div>
        <div class="flex flex-wrap items-center gap-2">
            <a href="{{ route('admin.medicines.import-export.export', array_merge(['module' => 'companies'], request()->only(['q']))) }}" class="px-3.5 py-2 rounded-xl bg-[#0a2a44] hover:bg-slate-800 text-white text-xs font-bold">
                ⬇ Export XLSX
            </a>
            <a href="{{ route('admin.medicines.import-export.index', ['tab' => 'companies']) }}" class="px-3.5 py-2 rounded-xl bg-sky-600 hover:bg-sky-700 text-white text-xs font-bold">
                ⬆ Import XLSX
            </a>
            <a href="{{ route('admin.medicines.companies.create') }}" class="px-4 py-2 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-bold">
                + Add Company
            </a>
        </div>
    </div>

    <form method="GET" class="bg-white dark:bg-gray-900 rounded-2xl p-4 border border-gray-200 dark:border-gray-800 flex gap-3">
        <input type="search" name="q" value="{{ request('q') }}" placeholder="Search company name..." class="flex-1 rounded-xl border-gray-300 dark:border-gray-700 dark:bg-gray-800 text-sm">
        <button class="px-5 py-2 rounded-xl bg-[#0a2a44] text-white text-sm font-semibold">Search</button>
    </form>

    <div class="bg-white dark:bg-gray-900 rounded-2xl border border-gray-200 dark:border-gray-800 shadow-sm overflow-hidden">
        <div class="overflow-x-auto">
            <table class="min-w-full text-xs">
                <thead class="bg-gray-50 dark:bg-gray-800 text-gray-500 uppercase">
                    <tr>
                        <th class="px-4 py-3 text-left">Company Full Name</th>
                        <th class="px-4 py-3 text-left">DGDA License &amp; Validity</th>
                        <th class="px-4 py-3 text-right">Medicines</th>
                        <th class="px-4 py-3 text-left">Status</th>
                        <th class="px-4 py-3 text-right">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100 dark:divide-gray-800">
                    @forelse($companies as $c)
                    <tr class="hover:bg-gray-50 dark:hover:bg-gray-800/40">
                        <td class="px-4 py-3">
                            <div class="font-bold text-sm text-gray-900 dark:text-white">{{ $c->name }}</div>
                            @if($c->address)
                                <div class="text-[11px] text-gray-400 truncate max-w-md">{{ $c->address }}</div>
                            @endif
                        </td>
                        <td class="px-4 py-3 whitespace-nowrap">
                            <div class="font-mono text-xs text-gray-700 dark:text-gray-200">{{ $c->dgda_license_no ?: '—' }}</div>
                            @if($c->license_expiry_date)
                                <div class="text-[10px] text-gray-400">Valid till {{ $c->license_expiry_date->format('d M Y') }}</div>
                            @endif
                        </td>
                        <td class="px-4 py-3 text-right font-semibold">{{ number_format($c->medicines_count) }}</td>
                        <td class="px-4 py-3">
                            <span class="px-2 py-0.5 rounded-full {{ $c->company_status === 'active' ? 'bg-emerald-100 text-emerald-700' : 'bg-amber-100 text-amber-800' }} font-semibold">
                                {{ $c->company_status }}
                            </span>
                        </td>
                        <td class="px-4 py-3 text-right space-x-2 whitespace-nowrap">
                            <a href="{{ route('admin.medicines.companies.edit', $c) }}" class="px-3 py-1.5 rounded-lg bg-emerald-600 text-white font-semibold">Edit</a>
                            <a href="{{ route('medicines.companies.show', $c->slug) }}" target="_blank" class="text-sky-600 hover:underline">View ↗</a>
                        </td>
                    </tr>
                    @empty
                    <tr><td colspan="5" class="px-4 py-8 text-center text-gray-400">No companies found.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="p-4 border-t border-gray-200 dark:border-gray-800">{{ $companies->links() }}</div>
    </div>
</div>
@endsection
