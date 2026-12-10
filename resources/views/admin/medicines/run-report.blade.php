@extends('admin.layouts.app')

@section('title', 'DGDA Audit Report #' . $run->id)

@section('content')
<div class="space-y-6 pb-24" id="runMonitorBox">
    <div class="flex flex-col md:flex-row md:items-center justify-between gap-3">
        <div>
            <div class="flex items-center gap-2">
                <h2 class="text-xl font-bold text-gray-900 dark:text-white">DGDA Audit Report #{{ $run->id }}</h2>
                <span class="px-2.5 py-0.5 rounded-full text-xs font-bold uppercase {{ $run->status === 'completed' ? 'bg-emerald-100 text-emerald-700' : (($run->status === 'running' || $run->status === 'queued') ? 'bg-amber-100 text-amber-700' : 'bg-red-100 text-red-700') }}">
                    {{ $run->status }}
                </span>
            </div>
            <p class="text-xs text-gray-500 mt-1">
                Category: <b>{{ $run->category?->name ?? '—' }}</b> · Mode: <b class="uppercase">{{ $run->mode }}</b> ·
                Source: <a href="{{ $run->source_url }}" target="_blank" class="text-sky-600 hover:underline">{{ $run->source_url }}</a>
            </p>
        </div>
        <div class="flex gap-2">
            <a href="{{ route('admin.medicines.scraper.run-csv', $run) }}" class="px-4 py-2 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-sm font-semibold">
                ↓ Download CSV Report
            </a>
            <a href="{{ route('admin.medicines.scraper') }}" class="px-4 py-2 rounded-xl border border-gray-300 dark:border-gray-700 text-sm font-semibold">
                ← Scraper Hub
            </a>
        </div>
    </div>

    @if($run->last_error)
        <div class="p-4 rounded-xl bg-red-50 dark:bg-red-900/20 border border-red-200 dark:border-red-800 text-red-700 dark:text-red-300 text-sm">
            <b>Last Error:</b> {{ $run->last_error }}
        </div>
    @endif

    @if($run->status === 'queued')
        <div class="p-4 rounded-xl bg-amber-50 dark:bg-amber-900/20 border border-amber-200 dark:border-amber-800 text-amber-800 dark:text-amber-300 text-sm">
            This job is waiting in the background queue. Run <code class="px-1.5 py-0.5 rounded bg-black/10">php artisan queue:work --timeout=0</code> to process queued jobs.
        </div>
    @endif

    <div class="grid grid-cols-2 md:grid-cols-4 lg:grid-cols-7 gap-3">
        <div class="bg-white dark:bg-gray-900 p-4 rounded-xl border border-gray-200 dark:border-gray-800"><div class="text-xs text-gray-500">Found</div><div class="text-xl font-bold mt-1">{{ number_format($run->total_found) }}</div></div>
        <div class="bg-white dark:bg-gray-900 p-4 rounded-xl border border-gray-200 dark:border-gray-800"><div class="text-xs text-gray-500">Checked</div><div class="text-xl font-bold mt-1">{{ number_format($run->total_checked) }}</div></div>
        <div class="bg-white dark:bg-gray-900 p-4 rounded-xl border border-gray-200 dark:border-gray-800"><div class="text-xs text-gray-500">Saved</div><div class="text-xl font-bold text-emerald-600 mt-1">{{ number_format($run->saved_count) }}</div></div>
        <div class="bg-white dark:bg-gray-900 p-4 rounded-xl border border-gray-200 dark:border-gray-800"><div class="text-xs text-gray-500">Price Changed</div><div class="text-xl font-bold text-sky-600 mt-1">{{ number_format($run->price_changed_count) }}</div></div>
        <div class="bg-white dark:bg-gray-900 p-4 rounded-xl border border-gray-200 dark:border-gray-800"><div class="text-xs text-gray-500">Unchanged</div><div class="text-xl font-bold text-gray-600 mt-1">{{ number_format($run->unchanged_count) }}</div></div>
        <div class="bg-white dark:bg-gray-900 p-4 rounded-xl border border-gray-200 dark:border-gray-800"><div class="text-xs text-gray-500">No Price</div><div class="text-xl font-bold text-amber-600 mt-1">{{ number_format($run->no_price_count) }}</div></div>
        <div class="bg-white dark:bg-gray-900 p-4 rounded-xl border border-gray-200 dark:border-gray-800"><div class="text-xs text-gray-500">Failed</div><div class="text-xl font-bold text-red-600 mt-1">{{ number_format($run->failed_count) }}</div></div>
    </div>

    <div class="bg-white dark:bg-gray-900 rounded-2xl border border-gray-200 dark:border-gray-800 shadow-sm overflow-hidden">
        <div class="p-4 border-b border-gray-200 dark:border-gray-800 font-bold text-sm">Sample Saved / Price Changed Rows (Old Price → New Price)</div>
        <div class="overflow-x-auto">
            <table class="min-w-full text-xs">
                <thead class="bg-gray-50 dark:bg-gray-800 text-gray-500 uppercase">
                    <tr>
                        <th class="px-4 py-2.5 text-left">Action</th>
                        <th class="px-4 py-2.5 text-left">Brand</th>
                        <th class="px-4 py-2.5 text-left">Company</th>
                        <th class="px-4 py-2.5 text-left">DAR No</th>
                        <th class="px-4 py-2.5 text-left">Pack Size</th>
                        <th class="px-4 py-2.5 text-right">Old → New Price</th>
                        <th class="px-4 py-2.5 text-left">DGDA URL</th>
                        <th class="px-4 py-2.5 text-left">Note</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100 dark:divide-gray-800">
                    @forelse($sampleLogs as $log)
                    <tr>
                        <td class="px-4 py-2.5"><span class="px-2 py-0.5 rounded font-semibold {{ $log->action === 'failed' ? 'bg-red-100 text-red-700' : ($log->action === 'price_changed' ? 'bg-sky-100 text-sky-700' : 'bg-emerald-100 text-emerald-700') }}">{{ $log->action }}</span></td>
                        <td class="px-4 py-2.5 font-semibold">{{ $log->brand_name ?: '—' }}</td>
                        <td class="px-4 py-2.5">{{ $log->company_name ?: '—' }}</td>
                        <td class="px-4 py-2.5 font-mono">{{ $log->dar_no ?: '—' }}</td>
                        <td class="px-4 py-2.5">{{ $log->pack_size ?: '—' }}</td>
                        <td class="px-4 py-2.5 text-right font-semibold whitespace-nowrap">
                            {{ $log->old_price !== null ? '৳' . number_format((float)$log->old_price, 2) : '—' }} →
                            <span class="text-emerald-600">{{ $log->new_price !== null ? '৳' . number_format((float)$log->new_price, 2) : 'No Price' }}</span>
                        </td>
                        <td class="px-4 py-2.5">@if($log->dgda_url)<a href="{{ $log->dgda_url }}" target="_blank" class="text-sky-600 hover:underline">DGDA ↗</a>@endif</td>
                        <td class="px-4 py-2.5 text-gray-500">{{ $log->message }}</td>
                    </tr>
                    @empty
                    <tr><td colspan="8" class="px-4 py-8 text-center text-gray-400">No log entries recorded for this run.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>

<script>
(function () {
    const initialStatus = @json($run->status);
    if (initialStatus !== 'queued' && initialStatus !== 'running') return;
    const statusUrl = @json(route('admin.medicines.scraper.run-status', $run));
    const timer = setInterval(async function () {
        try {
            const res = await fetch(statusUrl, { headers: { 'Accept': 'application/json' } });
            if (!res.ok) return;
            const data = await res.json();
            if (data.status !== 'queued' && data.status !== 'running') { clearInterval(timer); window.location.reload(); }
        } catch (e) {}
    }, 3000);
})();
</script>
@endsection
