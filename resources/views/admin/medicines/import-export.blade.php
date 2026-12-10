@extends('admin.layouts.app')

@section('title', 'Medicine Import / Export & Image ZIP')

@section('content')
<div class="space-y-6 pb-24 max-w-7xl mx-auto">
    {{-- Header --}}
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div>
            <h2 class="text-xl font-bold text-gray-900 dark:text-white">Medicine Bulk Export / Import &amp; Image ZIP</h2>
            <p class="text-xs text-gray-500 mt-0.5">
                Export XLSX sheets for agents, preview &amp; validate bulk updates before saving, auto-backup before every import, and auto-match local images from ZIP.
            </p>
        </div>
        <div class="flex flex-wrap gap-2">
            <a href="{{ route('admin.medicines.generics.index') }}" class="px-3 py-2 rounded-xl border border-gray-300 dark:border-gray-700 text-xs font-semibold hover:bg-gray-50">Generics</a>
            <a href="{{ route('admin.medicines.index') }}" class="px-3 py-2 rounded-xl border border-gray-300 dark:border-gray-700 text-xs font-semibold hover:bg-gray-50">Medicines</a>
            <a href="{{ route('admin.medicines.companies.index') }}" class="px-3 py-2 rounded-xl border border-gray-300 dark:border-gray-700 text-xs font-semibold hover:bg-gray-50">Companies</a>
            <a href="{{ route('admin.medicines.bn-dictionary.index') }}" class="px-3 py-2 rounded-xl border border-gray-300 dark:border-gray-700 text-xs font-semibold hover:bg-gray-50">Bangla Dictionary</a>
        </div>
    </div>

    {{-- Module Tabs --}}
    <div class="flex flex-wrap gap-2 border-b border-gray-200 dark:border-gray-800 pb-3">
        @foreach([
            'generics' => 'Generics (13 Clinical Sections)',
            'medicines' => 'Medicines (Brands)',
            'companies' => 'Companies',
            'bn-dictionary' => 'Bangla Dictionary',
            'images' => 'Image ZIP Import',
        ] as $k => $label)
            <a href="{{ route('admin.medicines.import-export.index', ['tab' => $k]) }}"
               class="px-4 py-2 rounded-xl text-xs font-bold transition {{ $tab === $k ? 'bg-[#0a2a44] text-white shadow-sm' : 'bg-white dark:bg-gray-900 border border-gray-200 dark:border-gray-800 text-gray-700 dark:text-gray-300 hover:bg-gray-50' }}">
                {{ $label }}
            </a>
        @endforeach
    </div>

    {{-- Post-Import Report Card --}}
    @if(session('import_report'))
        @php $rep = session('import_report'); @endphp
        <div class="bg-emerald-50 dark:bg-emerald-950/30 border border-emerald-200 dark:border-emerald-800 rounded-2xl p-5">
            <div class="flex flex-wrap items-center justify-between gap-3">
                <div>
                    <h3 class="text-sm font-bold text-emerald-900 dark:text-emerald-200">Import Completed Successfully</h3>
                    <p class="text-xs text-emerald-700 dark:text-emerald-300 mt-0.5">
                        Module: <strong>{{ ucfirst($rep['module']) }}</strong> · Auto-backup ID: <code class="px-1.5 py-0.5 rounded bg-emerald-100 dark:bg-emerald-900 font-mono">{{ $rep['backup_id'] }}</code>
                    </p>
                </div>
                <div class="flex gap-3 text-center">
                    <div class="px-3 py-1.5 rounded-xl bg-white dark:bg-gray-900 border border-emerald-200">
                        <div class="text-[10px] uppercase text-gray-400 font-semibold">Updated</div>
                        <div class="text-base font-bold text-emerald-600">{{ $rep['updated'] }}</div>
                    </div>
                    <div class="px-3 py-1.5 rounded-xl bg-white dark:bg-gray-900 border border-amber-200">
                        <div class="text-[10px] uppercase text-gray-400 font-semibold">Skipped</div>
                        <div class="text-base font-bold text-amber-600">{{ $rep['skipped'] }}</div>
                    </div>
                    <div class="px-3 py-1.5 rounded-xl bg-white dark:bg-gray-900 border border-rose-200">
                        <div class="text-[10px] uppercase text-gray-400 font-semibold">Errors</div>
                        <div class="text-base font-bold text-rose-600">{{ $rep['errors'] }}</div>
                    </div>
                </div>
            </div>
        </div>
    @endif

    {{-- Image ZIP Report Card --}}
    @if(session('zip_report'))
        @php $zrep = session('zip_report'); @endphp
        <div class="bg-sky-50 dark:bg-sky-950/30 border border-sky-200 dark:border-sky-800 rounded-2xl p-5 space-y-3">
            <div class="flex flex-wrap items-center justify-between gap-3">
                <div>
                    <h3 class="text-sm font-bold text-sky-900 dark:text-sky-200">Image ZIP Auto-Match Report</h3>
                    <p class="text-xs text-sky-700 dark:text-sky-300 mt-0.5">
                        Matched images were saved locally and linked automatically. Unmatched files were ignored.
                    </p>
                </div>
                <div class="flex gap-3 text-center">
                    <div class="px-3 py-1.5 rounded-xl bg-white dark:bg-gray-900 border border-sky-200">
                        <div class="text-[10px] uppercase text-gray-400 font-semibold">Generics Matched</div>
                        <div class="text-base font-bold text-emerald-600">{{ $zrep['matched_generics'] }}</div>
                    </div>
                    <div class="px-3 py-1.5 rounded-xl bg-white dark:bg-gray-900 border border-sky-200">
                        <div class="text-[10px] uppercase text-gray-400 font-semibold">Medicines Matched</div>
                        <div class="text-base font-bold text-sky-600">{{ $zrep['matched_medicines'] }}</div>
                    </div>
                    <div class="px-3 py-1.5 rounded-xl bg-white dark:bg-gray-900 border border-amber-200">
                        <div class="text-[10px] uppercase text-gray-400 font-semibold">Unmatched</div>
                        <div class="text-base font-bold text-amber-600">{{ $zrep['unmatched_count'] }}</div>
                    </div>
                </div>
            </div>
            @if(!empty($zrep['unmatched_files']))
                <div class="text-xs text-amber-800 dark:text-amber-200 bg-amber-50 dark:bg-amber-900/20 rounded-xl p-3">
                    <strong>Unmatched filenames (first {{ count($zrep['unmatched_files']) }}):</strong>
                    <span class="font-mono">{{ implode(', ', $zrep['unmatched_files']) }}</span>
                </div>
            @endif
        </div>
    @endif

    @if($tab === 'images')
        {{-- IMAGE ZIP UPLOAD PANEL --}}
        <div class="bg-white dark:bg-gray-900 rounded-2xl border border-gray-200 dark:border-gray-800 p-6 shadow-sm space-y-4">
            <div>
                <h3 class="text-base font-bold text-gray-900 dark:text-white">Upload Local Images ZIP (Auto-Match by Filename)</h3>
                <p class="text-xs text-gray-500 mt-1">
                    Name each image file after the Generic slug or Medicine slug (e.g. <code>paracetamol.webp</code>, <code>napa-500-mg.jpg</code>, <code>napa-500-mg-2.png</code>).
                    Allowed formats: JPG, JPEG, PNG, WEBP. Items without an image stay empty — external URLs are never copied.
                </p>
            </div>
            <form method="POST" action="{{ route('admin.medicines.import-export.images-zip') }}" enctype="multipart/form-data" class="grid grid-cols-1 md:grid-cols-12 gap-4 items-end">
                @csrf
                <div class="md:col-span-3">
                    <label class="block text-xs font-semibold mb-1.5">Match Target</label>
                    <select name="target" class="w-full rounded-xl border-gray-300 dark:border-gray-700 dark:bg-gray-800 text-xs">
                        <option value="auto">Auto-Match (Generics &amp; Medicines)</option>
                        <option value="generics">Generics Only (by Generic Slug)</option>
                        <option value="medicines">Medicines Only (by Medicine Slug)</option>
                    </select>
                </div>
                <div class="md:col-span-6">
                    <label class="block text-xs font-semibold mb-1.5">Image Archive (.zip, max 100 MB)</label>
                    <input type="file" name="zip_file" accept=".zip" required class="w-full rounded-xl border border-gray-300 dark:border-gray-700 dark:bg-gray-800 text-xs p-2">
                </div>
                <div class="md:col-span-3">
                    <button type="submit" class="w-full px-4 py-2.5 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-bold shadow-sm">
                        Upload &amp; Auto-Match ZIP
                    </button>
                </div>
            </form>
        </div>
    @else
        {{-- XLSX EXPORT & IMPORT PANELS FOR CURRENT MODULE --}}
        <div class="grid grid-cols-1 lg:grid-cols-12 gap-5">
            {{-- Export Card --}}
            <div class="lg:col-span-5 bg-white dark:bg-gray-900 rounded-2xl border border-gray-200 dark:border-gray-800 p-5 shadow-sm flex flex-col justify-between space-y-4">
                <div>
                    <div class="text-[11px] font-bold uppercase tracking-wider text-sky-600">Step 1 · Export XLSX</div>
                    <h3 class="text-base font-bold text-gray-900 dark:text-white mt-1">Export {{ \App\Services\MedicineExcelService::MODULES[$tab] }}</h3>
                    <p class="text-xs text-gray-500 mt-1">
                        @if($tab === 'generics')
                            Exports SL, Generic Name EN/BN, Slug, Category, Brands Count, EN/BN Clinical Status, Image Status &amp; SEO Status.
                        @elseif($tab === 'medicines')
                            Exports SL, Brand Name, Generic, Strength, Dosage Form, Company, DAR No, MRP, Price Status, Slug &amp; Generic Slug.
                        @elseif($tab === 'companies')
                            Exports SL, Company Name EN/BN, Slug, Site/Licence No &amp; Total Brands.
                        @else
                            Exports Term EN, Term BN &amp; Type (Brand / Generic / Company / Dosage Form).
                        @endif
                    </p>
                </div>
                <div class="flex flex-wrap gap-2 pt-2">
                    <a href="{{ route('admin.medicines.import-export.export', $tab) }}" class="px-4 py-2.5 rounded-xl bg-[#0a2a44] hover:bg-slate-800 text-white text-xs font-bold shadow-sm">
                        Download Full Export (.xlsx)
                    </a>
                    @if($tab === 'generics')
                        <a href="{{ route('admin.medicines.import-export.export', ['module' => 'generics', 'content' => 'remaining']) }}" class="px-4 py-2.5 rounded-xl bg-amber-500 hover:bg-amber-600 text-white text-xs font-bold shadow-sm">
                            Export Remaining Only (.xlsx)
                        </a>
                    @endif
                    <a href="{{ route('admin.medicines.import-export.template', $tab) }}" class="px-4 py-2.5 rounded-xl border border-gray-300 dark:border-gray-700 text-xs font-semibold hover:bg-gray-50">
                        Download Import Template (.xlsx)
                    </a>
                </div>
            </div>

            {{-- Import Upload Card --}}
            <div class="lg:col-span-7 bg-white dark:bg-gray-900 rounded-2xl border border-gray-200 dark:border-gray-800 p-5 shadow-sm space-y-4">
                <div>
                    <div class="text-[11px] font-bold uppercase tracking-wider text-emerald-600">Step 2 · Upload &amp; Preview Import</div>
                    <h3 class="text-base font-bold text-gray-900 dark:text-white mt-1">Import {{ \App\Services\MedicineExcelService::MODULES[$tab] }} XLSX</h3>
                    <p class="text-xs text-gray-500 mt-1">
                        Non-destructive update: only rows in your file are updated; blank cells never erase existing data. Auto-backup is created before every import.
                    </p>
                </div>
                <form method="POST" action="{{ route('admin.medicines.import-export.preview', $tab) }}" enctype="multipart/form-data" class="flex flex-wrap items-center gap-3">
                    @csrf
                    <input type="file" name="file" accept=".xlsx,.xls" required class="flex-1 min-w-[220px] rounded-xl border border-gray-300 dark:border-gray-700 dark:bg-gray-800 text-xs p-2">
                    <button type="submit" class="px-5 py-2.5 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-bold shadow-sm">
                        Upload &amp; Validate Preview
                    </button>
                </form>
            </div>
        </div>

        {{-- PREVIEW & VALIDATION TABLE --}}
        @if($preview && $preview['module'] === $tab)
            <div class="bg-white dark:bg-gray-900 rounded-2xl border {{ $preview['error_count'] > 0 ? 'border-rose-300 dark:border-rose-800' : 'border-emerald-300 dark:border-emerald-800' }} shadow-sm overflow-hidden">
                <div class="p-5 border-b border-gray-200 dark:border-gray-800 flex flex-wrap items-center justify-between gap-4 {{ $preview['error_count'] > 0 ? 'bg-rose-50/70 dark:bg-rose-950/30' : 'bg-emerald-50/70 dark:bg-emerald-950/30' }}">
                    <div>
                        <h3 class="text-sm font-bold text-gray-900 dark:text-white">
                            Validation Preview — {{ $preview['original_name'] }}
                        </h3>
                        <p class="text-xs mt-0.5 {{ $preview['error_count'] > 0 ? 'text-rose-700 dark:text-rose-300 font-semibold' : 'text-emerald-700 dark:text-emerald-300' }}">
                            @if($preview['error_count'] > 0)
                                Import is BLOCKED because {{ $preview['error_count'] }} row(s) have validation errors (highlighted in red below). Fix them in Excel and re-upload.
                            @elseif($preview['update_count'] === 0)
                                All rows are valid, but 0 rows have changes to import.
                            @else
                                All {{ $preview['total_rows'] }} rows passed validation. Click Confirm &amp; Run Import to create an automatic backup and apply updates.
                            @endif
                        </p>
                    </div>

                    <div class="flex flex-wrap items-center gap-3">
                        <div class="flex gap-2 text-xs font-bold">
                            <span class="px-2.5 py-1 rounded-lg bg-white dark:bg-gray-900 border border-gray-200">Total: {{ $preview['total_rows'] }}</span>
                            <span class="px-2.5 py-1 rounded-lg bg-emerald-100 text-emerald-800">Update: {{ $preview['update_count'] }}</span>
                            <span class="px-2.5 py-1 rounded-lg bg-amber-100 text-amber-800">Skip: {{ $preview['skip_count'] }}</span>
                            <span class="px-2.5 py-1 rounded-lg {{ $preview['error_count'] > 0 ? 'bg-rose-600 text-white' : 'bg-gray-100 text-gray-600' }}">Errors: {{ $preview['error_count'] }}</span>
                        </div>

                        <form method="POST" action="{{ route('admin.medicines.import-export.commit') }}">
                            @csrf
                            <input type="hidden" name="token" value="{{ $preview['token'] }}">
                            <button type="submit"
                                    @disabled(!$preview['can_import'])
                                    class="px-5 py-2.5 rounded-xl text-xs font-bold shadow-sm transition {{ $preview['can_import'] ? 'bg-emerald-600 hover:bg-emerald-700 text-white cursor-pointer' : 'bg-gray-300 dark:bg-gray-700 text-gray-500 cursor-not-allowed' }}">
                                Confirm &amp; Run Import (Auto-Backup First)
                            </button>
                        </form>
                    </div>
                </div>

                <div class="overflow-x-auto max-h-[480px] overflow-y-auto">
                    <table class="min-w-full text-xs">
                        <thead class="bg-gray-50 dark:bg-gray-800 text-gray-500 uppercase sticky top-0">
                            <tr>
                                <th class="px-4 py-2.5 text-left">Excel Row</th>
                                <th class="px-4 py-2.5 text-left">Status</th>
                                <th class="px-4 py-2.5 text-left">Slug / Key</th>
                                <th class="px-4 py-2.5 text-left">Name</th>
                                <th class="px-4 py-2.5 text-left">Fields to Update / Errors</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100 dark:divide-gray-800">
                            @foreach($preview['rows'] as $row)
                                <tr class="{{ $row['action'] === 'error' ? 'bg-rose-50 dark:bg-rose-950/40 text-rose-900 dark:text-rose-200' : ($row['action'] === 'skip' ? 'bg-amber-50/40 dark:bg-amber-950/10 text-gray-500' : 'hover:bg-gray-50 dark:hover:bg-gray-800/30') }}">
                                    <td class="px-4 py-2.5 font-mono font-semibold">#{{ $row['row_num'] }}</td>
                                    <td class="px-4 py-2.5 whitespace-nowrap">
                                        @if($row['action'] === 'error')
                                            <span class="px-2 py-0.5 rounded-full bg-rose-600 text-white font-bold text-[10px]">ERROR</span>
                                        @elseif($row['action'] === 'skip')
                                            <span class="px-2 py-0.5 rounded-full bg-amber-100 text-amber-800 font-bold text-[10px]">SKIP</span>
                                        @elseif($row['action'] === 'create')
                                            <span class="px-2 py-0.5 rounded-full bg-sky-100 text-sky-800 font-bold text-[10px]">NEW</span>
                                        @else
                                            <span class="px-2 py-0.5 rounded-full bg-emerald-100 text-emerald-800 font-bold text-[10px]">UPDATE</span>
                                        @endif
                                    </td>
                                    <td class="px-4 py-2.5 font-mono">{{ $row['key'] }}</td>
                                    <td class="px-4 py-2.5 font-semibold">{{ $row['name'] ?: '—' }}</td>
                                    <td class="px-4 py-2.5">
                                        @if(!empty($row['errors']))
                                            <ul class="list-disc list-inside space-y-0.5 font-semibold text-rose-700 dark:text-rose-300">
                                                @foreach($row['errors'] as $err)
                                                    <li>{{ $err }}</li>
                                                @endforeach
                                            </ul>
                                        @elseif($row['action'] === 'skip')
                                            <span class="text-gray-400">No non-empty changes — will be skipped</span>
                                        @else
                                            <span class="text-emerald-700 dark:text-emerald-300">
                                                {{ $row['fields_count'] }} field(s): {{ implode(', ', array_slice($row['fields_preview'], 0, 8)) }}{{ count($row['fields_preview']) > 8 ? ' ...' : '' }}
                                            </span>
                                        @endif
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
        @endif
    @endif

    {{-- AUTO-BACKUP & ROLLBACK HISTORY --}}
    <div class="bg-white dark:bg-gray-900 rounded-2xl border border-gray-200 dark:border-gray-800 shadow-sm overflow-hidden">
        <div class="px-5 py-4 border-b border-gray-200 dark:border-gray-800 flex items-center justify-between">
            <div>
                <h3 class="text-sm font-bold text-gray-900 dark:text-white">Automatic Pre-Import Backups &amp; One-Click Rollback</h3>
                <p class="text-xs text-gray-500">Every import automatically saves a snapshot of affected rows before modifying the database.</p>
            </div>
            <span class="text-xs text-gray-400">{{ count($backups) }} recent backup(s)</span>
        </div>
        <div class="overflow-x-auto">
            <table class="min-w-full text-xs">
                <thead class="bg-gray-50 dark:bg-gray-800 text-gray-500 uppercase">
                    <tr>
                        <th class="px-4 py-2.5 text-left">Backup ID</th>
                        <th class="px-4 py-2.5 text-left">Module</th>
                        <th class="px-4 py-2.5 text-left">Source File</th>
                        <th class="px-4 py-2.5 text-right">Rows Saved</th>
                        <th class="px-4 py-2.5 text-left">Created At</th>
                        <th class="px-4 py-2.5 text-right">Action</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100 dark:divide-gray-800">
                    @forelse($backups as $b)
                        <tr class="hover:bg-gray-50 dark:hover:bg-gray-800/30">
                            <td class="px-4 py-2.5 font-mono font-semibold text-gray-800 dark:text-gray-200">{{ $b['backup_id'] }}</td>
                            <td class="px-4 py-2.5 uppercase font-bold text-[10px]">{{ $b['module'] }}</td>
                            <td class="px-4 py-2.5 text-gray-600 dark:text-gray-400">{{ $b['source'] }}</td>
                            <td class="px-4 py-2.5 text-right font-semibold">{{ number_format($b['row_count']) }}</td>
                            <td class="px-4 py-2.5 text-gray-500">{{ $b['created_at'] }}</td>
                            <td class="px-4 py-2.5 text-right">
                                <form method="POST" action="{{ route('admin.medicines.import-export.restore', $b['backup_id']) }}" onsubmit="return confirm('Restore backup {{ $b['backup_id'] }}? This will revert all rows changed in that import to their previous state.')">
                                    @csrf
                                    <button type="submit" class="px-3 py-1 rounded-lg bg-amber-500 hover:bg-amber-600 text-white font-semibold">
                                        Rollback / Restore
                                    </button>
                                </form>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="px-4 py-6 text-center text-gray-400">No backups recorded yet. Backups are created automatically whenever you run an import.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection
