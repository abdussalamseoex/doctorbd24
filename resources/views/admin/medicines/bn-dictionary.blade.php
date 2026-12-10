@extends('admin.layouts.app')

@section('title', 'Bengali Name Master Dictionary')

@section('content')
<style>
    .bn-dict-page select { background-image: none !important; padding-right: 0.75rem !important; }
</style>
<div class="bn-dict-page space-y-6 pb-24 max-w-6xl mx-auto">
    {{-- Header --}}
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div>
            <h2 class="text-xl font-bold text-gray-900 dark:text-white">Bengali Name Master Dictionary</h2>
            <p class="text-xs text-gray-500 mt-0.5">
                Central Bengali dictionary for Brands, Generics, Companies &amp; Dosage Forms. Auto-populates Bangla pages &amp; syncs edits everywhere.
            </p>
        </div>
        <div class="flex flex-wrap items-center gap-2">
            <a href="{{ route('admin.medicines.import-export.export', array_merge(['module' => 'bn-dictionary'], request()->only(['type', 'q']))) }}" class="px-3.5 py-2 rounded-xl bg-slate-800 hover:bg-slate-900 text-white text-xs font-bold shadow-sm transition">
                ⬇ Export XLSX
            </a>
            <a href="{{ route('admin.medicines.import-export.index', ['tab' => 'bn-dictionary']) }}" class="px-3.5 py-2 rounded-xl bg-sky-600 hover:bg-sky-700 text-white text-xs font-bold shadow-sm transition">
                ⬆ Import XLSX
            </a>
            <form method="POST" action="{{ route('admin.medicines.bn-dictionary.autofill') }}" onsubmit="return confirm('Auto-fill missing Bengali names across all companies, generics, dosage forms, and curated brands? Verified manual edits will NOT be overwritten.')">
                @csrf
                <button type="submit" class="px-4 py-2 rounded-xl bg-[#0a2a44] hover:bg-slate-800 text-white text-xs font-bold shadow-sm transition">
                    ⚡ Auto-Fill Missing Bengali Names
                </button>
            </form>
            <a href="{{ route('admin.medicines.index') }}" class="px-3.5 py-2 rounded-xl border border-gray-300 dark:border-gray-700 text-xs font-semibold">
                ← All Medicines
            </a>
        </div>
    </div>

    {{-- Stats Strip --}}
    <div class="grid grid-cols-2 md:grid-cols-5 gap-3">
        <div class="bg-white dark:bg-gray-900 rounded-xl border border-gray-200 dark:border-gray-800 p-3.5">
            <div class="text-[11px] uppercase font-semibold text-gray-400">Total Terms</div>
            <div class="text-xl font-bold text-gray-900 dark:text-white mt-0.5">{{ number_format($counts['total']) }}</div>
        </div>
        <div class="bg-white dark:bg-gray-900 rounded-xl border border-gray-200 dark:border-gray-800 p-3.5">
            <div class="text-[11px] uppercase font-semibold text-gray-400">Brands</div>
            <div class="text-xl font-bold text-sky-600 mt-0.5">{{ number_format($counts['brand']) }}</div>
        </div>
        <div class="bg-white dark:bg-gray-900 rounded-xl border border-gray-200 dark:border-gray-800 p-3.5">
            <div class="text-[11px] uppercase font-semibold text-gray-400">Generics</div>
            <div class="text-xl font-bold text-emerald-600 mt-0.5">{{ number_format($counts['generic']) }}</div>
        </div>
        <div class="bg-white dark:bg-gray-900 rounded-xl border border-gray-200 dark:border-gray-800 p-3.5">
            <div class="text-[11px] uppercase font-semibold text-gray-400">Companies</div>
            <div class="text-xl font-bold text-indigo-600 mt-0.5">{{ number_format($counts['company']) }}</div>
        </div>
        <div class="bg-white dark:bg-gray-900 rounded-xl border border-gray-200 dark:border-gray-800 p-3.5">
            <div class="text-[11px] uppercase font-semibold text-gray-400">Dosage Forms</div>
            <div class="text-xl font-bold text-amber-600 mt-0.5">{{ number_format($counts['dosage_form']) }}</div>
        </div>
    </div>

    {{-- Add New Dictionary Entry --}}
    <form method="POST" action="{{ route('admin.medicines.bn-dictionary.store') }}" class="bg-white dark:bg-gray-900 rounded-2xl border border-gray-200 dark:border-gray-800 p-5 shadow-sm">
        @csrf
        <div class="text-xs font-bold uppercase tracking-wider text-gray-500 mb-3">Add or Update Bengali Mapping</div>
        <div class="grid grid-cols-1 md:grid-cols-12 gap-3 items-end">
            <div class="md:col-span-2">
                <label class="block text-xs font-semibold mb-1">Type *</label>
                <select name="type" required class="w-full rounded-xl border-gray-300 dark:border-gray-700 dark:bg-gray-800 text-xs">
                    @foreach(\App\Models\MedicineBnDictionary::TYPES as $tk => $tl)
                        <option value="{{ $tk }}" @selected(request('type') === $tk)>{{ $tl }}</option>
                    @endforeach
                </select>
            </div>
            <div class="md:col-span-4">
                <label class="block text-xs font-semibold mb-1">English Name *</label>
                <input type="text" name="en_name" required placeholder="e.g. Napa / Paracetamol / Tablet" class="w-full rounded-xl border-gray-300 dark:border-gray-700 dark:bg-gray-800 text-xs">
            </div>
            <div class="md:col-span-4">
                <label class="block text-xs font-semibold mb-1">Bengali Name *</label>
                <input type="text" name="bn_name" required placeholder="Enter Bengali name..." class="w-full rounded-xl border-emerald-300 dark:border-emerald-700 dark:bg-gray-800 text-xs">
            </div>
            <div class="md:col-span-2">
                <button type="submit" class="w-full px-4 py-2 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-bold shadow-sm">
                    + Save &amp; Sync
                </button>
            </div>
        </div>
    </form>

    {{-- Filter & Search --}}
    <div class="bg-white dark:bg-gray-900 rounded-2xl border border-gray-200 dark:border-gray-800 p-4 shadow-sm flex flex-wrap items-center justify-between gap-3">
        <div class="flex flex-wrap items-center gap-1.5">
            @php $curType = request('type', 'all'); @endphp
            @foreach(['all' => 'All', 'brand' => 'Brands', 'generic' => 'Generics', 'company' => 'Companies', 'dosage_form' => 'Dosage Forms'] as $k => $lbl)
                <a href="{{ route('admin.medicines.bn-dictionary.index', array_merge(request()->except('page'), ['type' => $k])) }}"
                   class="px-3 py-1.5 rounded-xl text-xs font-semibold transition {{ $curType === $k ? 'bg-[#0a2a44] text-white' : 'bg-gray-100 dark:bg-gray-800 text-gray-600 dark:text-gray-300 hover:bg-gray-200' }}">
                    {{ $lbl }}
                </a>
            @endforeach
        </div>

        <form method="GET" action="{{ route('admin.medicines.bn-dictionary.index') }}" class="flex items-center gap-2">
            <input type="hidden" name="type" value="{{ $curType }}">
            <select name="verified" class="rounded-xl border-gray-300 dark:border-gray-700 dark:bg-gray-800 text-xs">
                <option value="">All Status</option>
                <option value="1" @selected(request('verified') === '1')>Verified Only</option>
                <option value="0" @selected(request('verified') === '0')>Auto-Generated Only</option>
            </select>
            <input type="text" name="q" value="{{ request('q') }}" placeholder="Search English or Bengali..." class="rounded-xl border-gray-300 dark:border-gray-700 dark:bg-gray-800 text-xs w-56">
            <button type="submit" class="px-3.5 py-2 rounded-xl bg-gray-900 text-white text-xs font-semibold">Filter</button>
        </form>
    </div>

    {{-- Dictionary Table with Inline Edit --}}
    <div class="bg-white dark:bg-gray-900 rounded-2xl border border-gray-200 dark:border-gray-800 shadow-sm overflow-x-auto">
        <table class="min-w-full text-xs divide-y divide-gray-100 dark:divide-gray-800">
            <thead class="bg-gray-50 dark:bg-gray-800/60 text-gray-500 uppercase text-[11px]">
                <tr>
                    <th class="px-4 py-3 text-left">Type</th>
                    <th class="px-4 py-3 text-left">English Name</th>
                    <th class="px-4 py-3 text-left">Bengali Name (Editable)</th>
                    <th class="px-4 py-3 text-left">Status</th>
                    <th class="px-4 py-3 text-right">Actions</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-100 dark:divide-gray-800">
                @forelse($entries as $entry)
                    <tr class="hover:bg-gray-50/70 dark:hover:bg-gray-800/40">
                        <td class="px-4 py-2.5 whitespace-nowrap">
                            <span class="px-2 py-0.5 rounded-full text-[10px] font-bold uppercase
                                {{ $entry->type === 'brand' ? 'bg-sky-100 text-sky-700' : '' }}
                                {{ $entry->type === 'generic' ? 'bg-emerald-100 text-emerald-700' : '' }}
                                {{ $entry->type === 'company' ? 'bg-indigo-100 text-indigo-700' : '' }}
                                {{ $entry->type === 'dosage_form' ? 'bg-amber-100 text-amber-700' : '' }}">
                                {{ str_replace('_', ' ', $entry->type) }}
                            </span>
                        </td>
                        <td class="px-4 py-2.5 font-semibold text-gray-900 dark:text-white">{{ $entry->en_name }}</td>
                        <td class="px-4 py-2.5">
                            <form method="POST" action="{{ route('admin.medicines.bn-dictionary.update', $entry) }}" class="flex items-center gap-2">
                                @csrf
                                @method('PUT')
                                <input type="text" name="bn_name" value="{{ $entry->bn_name }}" required class="w-full min-w-[220px] rounded-lg border-gray-300 dark:border-gray-700 dark:bg-gray-800 text-xs py-1.5">
                                <button type="submit" class="px-2.5 py-1.5 rounded-lg bg-emerald-600 hover:bg-emerald-700 text-white font-semibold whitespace-nowrap">Save</button>
                            </form>
                        </td>
                        <td class="px-4 py-2.5 whitespace-nowrap">
                            @if($entry->is_verified)
                                <span class="px-2 py-0.5 rounded-full bg-emerald-100 text-emerald-700 text-[10px] font-bold">Verified</span>
                            @else
                                <span class="px-2 py-0.5 rounded-full bg-gray-100 text-gray-600 text-[10px] font-semibold">Auto</span>
                            @endif
                        </td>
                        <td class="px-4 py-2.5 text-right whitespace-nowrap">
                            <form method="POST" action="{{ route('admin.medicines.bn-dictionary.destroy', $entry) }}" onsubmit="return confirm('Delete this dictionary entry?')" class="inline">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="text-red-600 hover:underline font-semibold">Delete</button>
                            </form>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="5" class="px-4 py-8 text-center text-gray-400">No dictionary entries found. Click "Auto-Fill Missing Bengali Names" above to populate.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div>{{ $entries->links() }}</div>
</div>
@endsection
