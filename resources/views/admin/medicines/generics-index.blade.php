@extends('admin.layouts.app')

@section('title', 'Generics CMS (15 Clinical Sections)')

@section('content')
<div class="space-y-5 pb-24">
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div>
            <h2 class="text-xl font-bold text-gray-900 dark:text-white">Generics CMS (15 Clinical Sections)</h2>
            <p class="text-xs text-gray-500">Write clinical monograph content once per generic (English &amp; Bengali) — automatically shared across all brand pages.</p>
        </div>
        <div class="flex flex-wrap items-center gap-2">
            <a href="{{ route('admin.medicines.import-export.export', array_merge(['module' => 'generics'], request()->only(['q', 'content']))) }}" class="px-3.5 py-2 rounded-xl bg-[#0a2a44] hover:bg-slate-800 text-white text-xs font-bold">
                ⬇ Export XLSX
            </a>
            <a href="{{ route('admin.medicines.import-export.index', ['tab' => 'generics']) }}" class="px-3.5 py-2 rounded-xl bg-sky-600 hover:bg-sky-700 text-white text-xs font-bold">
                ⬆ Import XLSX
            </a>
            <a href="{{ route('admin.medicines.import-export.index', ['tab' => 'images']) }}" class="px-3.5 py-2 rounded-xl bg-indigo-600 hover:bg-indigo-700 text-white text-xs font-bold">
                🖼 Images ZIP
            </a>
            <a href="{{ route('admin.medicines.generics.create') }}" class="px-4 py-2 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-bold">
                + Add Generic
            </a>
        </div>
    </div>

    <form method="GET" class="bg-white dark:bg-gray-900 rounded-2xl p-4 border border-gray-200 dark:border-gray-800 flex flex-wrap gap-3">
        <input type="search" name="q" value="{{ request('q') }}" placeholder="Search generic name or medicine class..." class="flex-1 min-w-[220px] rounded-xl border-gray-300 dark:border-gray-700 dark:bg-gray-800 text-sm">
        <select name="content" class="rounded-xl border-gray-300 dark:border-gray-700 dark:bg-gray-800 text-sm">
            <option value="">All Generics</option>
            <option value="filled" @selected(request('content') === 'filled')>Has Clinical Content</option>
        </select>
        <button class="px-5 py-2 rounded-xl bg-[#0a2a44] text-white text-sm font-semibold">Search</button>
    </form>

    <div class="bg-white dark:bg-gray-900 rounded-2xl border border-gray-200 dark:border-gray-800 shadow-sm overflow-hidden">
        <div class="overflow-x-auto">
            <table class="min-w-full text-xs">
                <thead class="bg-gray-50 dark:bg-gray-800 text-gray-500 uppercase">
                    <tr>
                        <th class="px-4 py-3 text-left">Generic Name</th>
                        <th class="px-4 py-3 text-left">Medicine Class</th>
                        <th class="px-4 py-3 text-right">Brands</th>
                        <th class="px-4 py-3 text-left">Content Status</th>
                        <th class="px-4 py-3 text-right">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100 dark:divide-gray-800">
                    @forelse($generics as $g)
                    @php
                        $filled = collect([$g->indication, $g->uses_bn, $g->pharmacology, $g->how_it_works_bn, $g->dosage_adult, $g->dosage_guide_bn, $g->storage, $g->storage_bn])->filter()->count();
                    @endphp
                    <tr class="hover:bg-gray-50 dark:hover:bg-gray-800/40">
                        <td class="px-4 py-3 font-bold text-sm text-gray-900 dark:text-white">{{ $g->name }}</td>
                        <td class="px-4 py-3 text-gray-500">{{ $g->therapeutic_class ?: '—' }}</td>
                        <td class="px-4 py-3 text-right font-semibold">{{ number_format($g->medicines_count) }}</td>
                        <td class="px-4 py-3">
                            @if($filled > 0)
                                <span class="px-2 py-0.5 rounded-full bg-emerald-100 text-emerald-700 font-semibold">Content Added</span>
                            @else
                                <span class="px-2 py-0.5 rounded-full bg-gray-100 text-gray-500">Empty</span>
                            @endif
                        </td>
                        <td class="px-4 py-3 text-right space-x-2 whitespace-nowrap">
                            <a href="{{ route('admin.medicines.generics.edit', $g) }}" class="px-3 py-1.5 rounded-lg bg-emerald-600 hover:bg-emerald-700 text-white font-semibold">Edit Sections</a>
                            <a href="{{ route('medicines.generics.show', $g->slug) }}" target="_blank" class="text-sky-600 hover:underline">View ↗</a>
                        </td>
                    </tr>
                    @empty
                    <tr><td colspan="5" class="px-4 py-8 text-center text-gray-400">No generics found.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="p-4 border-t border-gray-200 dark:border-gray-800">{{ $generics->links() }}</div>
    </div>
</div>
@endsection
