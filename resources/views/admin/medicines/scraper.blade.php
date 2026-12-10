@extends('admin.layouts.app')

@section('title', 'DGDA Medicine Auto-Scrape & Price Engine')

@section('content')
<div class="space-y-6 pb-24">
    {{-- Header Banner --}}
    <div class="bg-[#0a2a44] text-white rounded-2xl p-6 shadow-md flex flex-col md:flex-row md:items-center justify-between gap-4">
        <div>
            <div class="inline-flex items-center gap-2 text-xs font-semibold px-3 py-1 rounded-full bg-white/10 text-emerald-300 mb-2">
                <span class="w-2 h-2 rounded-full bg-emerald-400"></span>
                DGDA Direct Only · No Third-Party Source
            </div>
            <h2 class="text-xl md:text-2xl font-bold">Medicine Auto-Scrape &amp; MRP Price Engine</h2>
            <p class="text-sm text-sky-200 mt-1">Paste any DGDA main list link or single Price Detail link — rows, auto-assigned DGDA links, and MRP prices sync automatically.</p>
        </div>
        <div class="flex flex-wrap gap-2">
            <a href="{{ route('admin.medicines.index') }}" class="px-4 py-2 rounded-xl bg-white/10 hover:bg-white/20 text-sm font-semibold transition">
                All Medicines ({{ number_format($stats['total_medicines']) }})
            </a>
            <a href="{{ route('admin.medicines.verification') }}" class="px-4 py-2 rounded-xl bg-amber-500 hover:bg-amber-600 text-white text-sm font-semibold transition flex items-center gap-2">
                Verification Queue
                <span class="px-2 py-0.5 text-xs rounded-full bg-black/20">{{ $stats['pending_verification'] }}</span>
            </a>
        </div>
    </div>

    {{-- KPI Cards --}}
    <div class="grid grid-cols-2 md:grid-cols-3 lg:grid-cols-6 gap-4">
        <div class="bg-white dark:bg-gray-900 rounded-xl p-4 border border-gray-200 dark:border-gray-800 shadow-sm">
            <div class="text-xs text-gray-500 font-medium">Total Medicines</div>
            <div class="text-2xl font-bold text-gray-900 dark:text-white mt-1">{{ number_format($stats['total_medicines']) }}</div>
        </div>
        <div class="bg-white dark:bg-gray-900 rounded-xl p-4 border border-gray-200 dark:border-gray-800 shadow-sm">
            <div class="text-xs text-gray-500 font-medium">MRP Priced (OK)</div>
            <div class="text-2xl font-bold text-emerald-600 mt-1">{{ number_format($stats['priced_ok']) }}</div>
        </div>
        <div class="bg-white dark:bg-gray-900 rounded-xl p-4 border border-gray-200 dark:border-gray-800 shadow-sm">
            <div class="text-xs text-gray-500 font-medium">Auto DGDA Links</div>
            <div class="text-2xl font-bold text-sky-600 mt-1">{{ number_format($stats['with_dgda_link']) }}</div>
        </div>
        <div class="bg-white dark:bg-gray-900 rounded-xl p-4 border border-gray-200 dark:border-gray-800 shadow-sm">
            <div class="text-xs text-gray-500 font-medium">No Price</div>
            <div class="text-2xl font-bold text-gray-600 dark:text-gray-300 mt-1">{{ number_format($stats['no_price']) }}</div>
        </div>
        <div class="bg-white dark:bg-gray-900 rounded-xl p-4 border border-gray-200 dark:border-gray-800 shadow-sm">
            <div class="text-xs text-gray-500 font-medium">Companies / Generics</div>
            <div class="text-lg font-bold text-gray-900 dark:text-white mt-1">{{ number_format($stats['companies']) }} / {{ number_format($stats['generics']) }}</div>
        </div>
        <div class="bg-white dark:bg-gray-900 rounded-xl p-4 border border-gray-200 dark:border-gray-800 shadow-sm">
            <div class="text-xs text-gray-500 font-medium">Pending Review</div>
            <div class="text-2xl font-bold text-amber-600 mt-1">{{ number_format($stats['pending_verification']) }}</div>
        </div>
    </div>

    {{-- Paste Link Auto-Scrape Tool --}}
    <div class="bg-white dark:bg-gray-900 rounded-2xl border border-gray-200 dark:border-gray-800 shadow-sm p-6" id="dgdaPasteTool">
        <div class="flex flex-col md:flex-row md:items-center justify-between gap-2 mb-4">
            <div>
                <h3 class="text-lg font-bold text-gray-900 dark:text-white">Paste DGDA Link — Fetch Preview &amp; Auto-Scrape</h3>
                <p class="text-xs text-gray-500 mt-0.5">Supports single <code class="px-1.5 py-0.5 rounded bg-gray-100 dark:bg-gray-800">Medicine_Price_Detail</code> links or category <code class="px-1.5 py-0.5 rounded bg-gray-100 dark:bg-gray-800">Medicine_Information</code> list links.</p>
            </div>
            <div class="flex flex-wrap gap-1.5 text-xs">
                <button type="button" data-sample-url="http://180.211.137.202:9310/Allopathic/?Medicine_Price_Detail/Advanced+Chemical+Industries+PLC./Acical/Calcium+Carbonate/0000100001"
                        class="dgda-sample-btn px-2.5 py-1 rounded-lg bg-emerald-50 dark:bg-emerald-900/30 text-emerald-700 dark:text-emerald-300 hover:bg-emerald-100 font-medium">
                    Sample: Acical Price Link
                </button>
                <button type="button" data-sample-url="http://180.211.137.202:9310/Allopathic/?Medicine_Information"
                        class="dgda-sample-btn px-2.5 py-1 rounded-lg bg-sky-50 dark:bg-sky-900/30 text-sky-700 dark:text-sky-300 hover:bg-sky-100 font-medium">
                    Sample: Allopathic Main Link
                </button>
                <button type="button" data-sample-url="http://180.211.137.202:9310/OtherTMS/?Medicine_Information/Herbal%20Medicine/H"
                        class="dgda-sample-btn px-2.5 py-1 rounded-lg bg-amber-50 dark:bg-amber-900/30 text-amber-700 dark:text-amber-300 hover:bg-amber-100 font-medium">
                    Sample: Herbal Main Link
                </button>
            </div>
        </div>

        <div class="flex flex-col md:flex-row gap-3">
            <input type="url" id="dgdaUrlInput"
                   placeholder="http://180.211.137.202:9310/Allopathic/?Medicine_Information or ?Medicine_Price_Detail/..."
                   class="flex-1 rounded-xl border-gray-300 dark:border-gray-700 dark:bg-gray-800 text-sm focus:ring-emerald-500 focus:border-emerald-500">
            <button type="button" id="dgdaFetchBtn"
                    class="px-6 py-2.5 rounded-xl bg-emerald-600 hover:bg-emerald-700 disabled:opacity-50 text-white font-semibold text-sm transition flex items-center justify-center gap-2 whitespace-nowrap">
                <svg id="dgdaFetchSpinner" class="hidden w-4 h-4 animate-spin" fill="none" viewBox="0 0 24 24"><circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle><path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v8H4z"></path></svg>
                <span id="dgdaFetchLabel">Fetch Price / Preview</span>
            </button>
        </div>

        <div id="dgdaErrorBox" class="hidden mt-4 p-3 rounded-xl bg-red-50 dark:bg-red-900/20 border border-red-200 dark:border-red-800 text-red-700 dark:text-red-300 text-sm"></div>
        <div id="dgdaSuccessBox" class="hidden mt-4 p-3 rounded-xl bg-emerald-50 dark:bg-emerald-900/20 border border-emerald-200 dark:border-emerald-800 text-emerald-700 dark:text-emerald-300 text-sm font-medium"></div>
        <div id="dgdaPreviewBox" class="hidden mt-5"></div>
    </div>

    {{-- 5 Categories Control Table --}}
    <div class="bg-white dark:bg-gray-900 rounded-2xl border border-gray-200 dark:border-gray-800 shadow-sm overflow-hidden">
        <div class="p-5 border-b border-gray-200 dark:border-gray-800">
            <h3 class="text-base font-bold text-gray-900 dark:text-white">5 DGDA Categories — Auto-Scrape &amp; Rerun</h3>
            <p class="text-xs text-gray-500">Weekly auto-rerun cron is scheduled (<code class="px-1 bg-gray-100 dark:bg-gray-800 rounded">medicines:dgda-rerun</code>). Trigger manual Quick Sample, Full Bulk, or Rerun anytime below.</p>
        </div>
        <div class="overflow-x-auto">
            <table class="min-w-full text-sm">
                <thead class="bg-gray-50 dark:bg-gray-800 text-xs uppercase text-gray-500">
                    <tr>
                        <th class="px-4 py-3 text-left">Category</th>
                        <th class="px-4 py-3 text-left">DGDA Main Link</th>
                        <th class="px-4 py-3 text-right">In Database</th>
                        <th class="px-4 py-3 text-right">Priced (OK)</th>
                        <th class="px-4 py-3 text-left">Last Sync</th>
                        <th class="px-4 py-3 text-right">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100 dark:divide-gray-800">
                    @foreach($categories as $cat)
                    <tr class="hover:bg-gray-50 dark:hover:bg-gray-800/40">
                        <td class="px-4 py-3.5">
                            <div class="font-bold text-gray-900 dark:text-white">{{ $cat->name }}</div>
                            <div class="text-xs text-gray-500 mt-0.5">
                                @if($cat->has_price)
                                    <span class="px-1.5 py-0.5 rounded bg-emerald-100 dark:bg-emerald-900/40 text-emerald-700 dark:text-emerald-300 font-semibold">With MRP Price</span>
                                @else
                                    <span class="px-1.5 py-0.5 rounded bg-gray-100 dark:bg-gray-800 text-gray-600 dark:text-gray-400">List Only (No Price)</span>
                                @endif
                            </div>
                        </td>
                        <td class="px-4 py-3.5 max-w-xs">
                            <a href="{{ $cat->dgda_main_url }}" target="_blank" class="text-xs font-mono text-sky-600 hover:underline break-all">{{ $cat->dgda_main_url }}</a>
                            @if($cat->expected_total)
                                <div class="text-[11px] text-gray-400 mt-0.5">DGDA Total: {{ number_format($cat->expected_total) }}</div>
                            @endif
                        </td>
                        <td class="px-4 py-3.5 text-right font-bold">{{ number_format($cat->medicines_count) }}</td>
                        <td class="px-4 py-3.5 text-right font-semibold text-emerald-600">
                            {{ $cat->has_price ? number_format($cat->priced_count) : '—' }}
                        </td>
                        <td class="px-4 py-3.5 text-xs text-gray-500">
                            <div>Scrape: {{ $cat->last_scraped_at?->diffForHumans() ?? 'Never' }}</div>
                            @if($cat->has_price)
                                <div>Rerun: {{ $cat->last_rerun_at?->diffForHumans() ?? 'Never' }}</div>
                            @endif
                        </td>
                        <td class="px-4 py-3.5 text-right">
                            <div class="flex flex-wrap justify-end gap-1.5">
                                <form method="POST" action="{{ route('admin.medicines.scraper.start-bulk') }}">
                                    @csrf
                                    <input type="hidden" name="category_id" value="{{ $cat->id }}">
                                    <input type="hidden" name="mode" value="bulk">
                                    <input type="hidden" name="limit_rows" value="25">
                                    <input type="hidden" name="with_prices" value="{{ $cat->has_price ? 1 : 0 }}">
                                    <input type="hidden" name="execution" value="sync">
                                    <button class="px-2.5 py-1.5 rounded-lg bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-semibold">Quick 25</button>
                                </form>
                                <form method="POST" action="{{ route('admin.medicines.scraper.start-bulk') }}">
                                    @csrf
                                    <input type="hidden" name="category_id" value="{{ $cat->id }}">
                                    <input type="hidden" name="mode" value="bulk">
                                    <input type="hidden" name="with_prices" value="{{ $cat->has_price ? 1 : 0 }}">
                                    <input type="hidden" name="execution" value="queue">
                                    <button class="px-2.5 py-1.5 rounded-lg bg-[#0a2a44] hover:bg-[#123f63] text-white text-xs font-semibold"
                                            onclick="return confirm('Queue full bulk scrape for {{ $cat->name }}?')">Full Bulk</button>
                                </form>
                                <form method="POST" action="{{ route('admin.medicines.scraper.start-bulk') }}">
                                    @csrf
                                    <input type="hidden" name="category_id" value="{{ $cat->id }}">
                                    <input type="hidden" name="mode" value="rerun">
                                    <input type="hidden" name="limit_rows" value="{{ $cat->has_price ? 25 : '' }}">
                                    <input type="hidden" name="execution" value="sync">
                                    <button class="px-2.5 py-1.5 rounded-lg bg-amber-500 hover:bg-amber-600 text-white text-xs font-semibold">↻ Rerun</button>
                                </form>
                            </div>
                        </td>
                    </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>

    {{-- Recent Audit Runs --}}
    <div class="bg-white dark:bg-gray-900 rounded-2xl border border-gray-200 dark:border-gray-800 shadow-sm overflow-hidden">
        <div class="p-5 border-b border-gray-200 dark:border-gray-800">
            <h3 class="text-base font-bold text-gray-900 dark:text-white">Recent Audit Reports (Scrape &amp; Rerun History)</h3>
        </div>
        <div class="overflow-x-auto">
            <table class="min-w-full text-xs">
                <thead class="bg-gray-50 dark:bg-gray-800 text-gray-500 uppercase">
                    <tr>
                        <th class="px-4 py-3 text-left">Run</th>
                        <th class="px-4 py-3 text-left">Category / Mode</th>
                        <th class="px-4 py-3 text-left">Status</th>
                        <th class="px-4 py-3 text-right">Checked</th>
                        <th class="px-4 py-3 text-right">Saved</th>
                        <th class="px-4 py-3 text-right">Changed</th>
                        <th class="px-4 py-3 text-right">No Price</th>
                        <th class="px-4 py-3 text-right">Failed</th>
                        <th class="px-4 py-3 text-left">Time</th>
                        <th class="px-4 py-3 text-right">Report</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100 dark:divide-gray-800">
                    @forelse($recentRuns as $run)
                    <tr>
                        <td class="px-4 py-3 font-mono font-bold">#{{ $run->id }}</td>
                        <td class="px-4 py-3">
                            <span class="font-semibold">{{ $run->category?->name ?? '—' }}</span>
                            <span class="ml-1 px-1.5 py-0.5 rounded bg-gray-100 dark:bg-gray-800 uppercase text-[10px]">{{ $run->mode }}</span>
                        </td>
                        <td class="px-4 py-3">
                            @php
                                $badge = match($run->status) {
                                    'completed' => 'bg-emerald-100 text-emerald-700',
                                    'running' => 'bg-sky-100 text-sky-700',
                                    'queued' => 'bg-amber-100 text-amber-700',
                                    default => 'bg-red-100 text-red-700',
                                };
                            @endphp
                            <span class="px-2 py-0.5 rounded-full font-semibold {{ $badge }}">{{ $run->status }}</span>
                        </td>
                        <td class="px-4 py-3 text-right">{{ number_format($run->total_checked) }}</td>
                        <td class="px-4 py-3 text-right font-semibold text-emerald-600">{{ number_format($run->saved_count) }}</td>
                        <td class="px-4 py-3 text-right font-semibold text-sky-600">{{ number_format($run->price_changed_count) }}</td>
                        <td class="px-4 py-3 text-right text-gray-500">{{ number_format($run->no_price_count) }}</td>
                        <td class="px-4 py-3 text-right {{ $run->failed_count > 0 ? 'text-red-600 font-bold' : 'text-gray-400' }}">{{ number_format($run->failed_count) }}</td>
                        <td class="px-4 py-3 text-gray-500">{{ $run->created_at->format('d M Y, h:i A') }}</td>
                        <td class="px-4 py-3 text-right space-x-2 whitespace-nowrap">
                            <a href="{{ route('admin.medicines.scraper.run', $run) }}" class="text-sky-600 hover:underline font-semibold">View Report</a>
                            <a href="{{ route('admin.medicines.scraper.run-csv', $run) }}" class="text-emerald-600 hover:underline font-semibold">CSV</a>
                        </td>
                    </tr>
                    @empty
                    <tr><td colspan="10" class="px-4 py-8 text-center text-gray-400">No scrape runs recorded yet.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>

<script>
(function () {
    const urlInput = document.getElementById('dgdaUrlInput');
    const fetchBtn = document.getElementById('dgdaFetchBtn');
    const spinner = document.getElementById('dgdaFetchSpinner');
    const fetchLabel = document.getElementById('dgdaFetchLabel');
    const errorBox = document.getElementById('dgdaErrorBox');
    const successBox = document.getElementById('dgdaSuccessBox');
    const previewBox = document.getElementById('dgdaPreviewBox');
    const csrf = document.querySelector('meta[name="csrf-token"]')?.content || '';
    const inspectEndpoint = @json(route('admin.medicines.scraper.inspect'));
    const saveEndpoint = @json(route('admin.medicines.scraper.save-single'));
    const bulkEndpoint = @json(route('admin.medicines.scraper.start-bulk'));

    function esc(s) {
        return String(s ?? '').replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;').replace(/"/g, '&quot;');
    }
    function showError(msg) { errorBox.textContent = msg; errorBox.classList.remove('hidden'); successBox.classList.add('hidden'); }
    function showSuccess(msg) { successBox.textContent = msg; successBox.classList.remove('hidden'); errorBox.classList.add('hidden'); }
    function clearAlerts() { errorBox.classList.add('hidden'); successBox.classList.add('hidden'); }

    document.querySelectorAll('.dgda-sample-btn').forEach(btn => {
        btn.addEventListener('click', () => { urlInput.value = btn.getAttribute('data-sample-url') || ''; clearAlerts(); urlInput.focus(); });
    });

    function renderSinglePreview(p) {
        const priceText = p.unit_price !== null ? ('৳' + Number(p.unit_price).toFixed(2)) : 'No Price';
        const oldText = p.old_price !== null ? `<div class="text-xs text-gray-400">Previous: ৳${Number(p.old_price).toFixed(2)}</div>` : '';
        previewBox.innerHTML = `<div class="rounded-xl border border-emerald-200 dark:border-emerald-800 bg-emerald-50/40 dark:bg-emerald-900/10 p-5">
            <div class="flex flex-wrap items-center justify-between gap-3 mb-4">
                <div>
                    <span class="text-xs font-bold uppercase tracking-wider text-emerald-700 dark:text-emerald-400">Single Medicine Price Preview (DGDA Live)</span>
                    <h4 class="text-lg font-bold text-gray-900 dark:text-white mt-0.5">${esc(p.brand_name || 'Unknown Brand')}</h4>
                </div>
                <button type="button" id="dgdaSaveSingleBtn" class="px-5 py-2 rounded-xl bg-[#0a2a44] hover:bg-[#123f63] text-white text-sm font-bold transition">Save to Database</button>
            </div>
            <div class="grid grid-cols-2 md:grid-cols-4 gap-3 text-sm">
                <div class="bg-white dark:bg-gray-900 rounded-lg p-3 border border-gray-200 dark:border-gray-800"><div class="text-xs text-gray-500">Company</div><div class="font-semibold">${esc(p.company || '—')}</div></div>
                <div class="bg-white dark:bg-gray-900 rounded-lg p-3 border border-gray-200 dark:border-gray-800"><div class="text-xs text-gray-500">Generic</div><div class="font-semibold">${esc(p.generic_name || '—')}</div></div>
                <div class="bg-white dark:bg-gray-900 rounded-lg p-3 border border-gray-200 dark:border-gray-800"><div class="text-xs text-gray-500">Pack Size</div><div class="font-semibold">${esc(p.pack_size || '—')}</div></div>
                <div class="bg-white dark:bg-gray-900 rounded-lg p-3 border border-gray-200 dark:border-gray-800"><div class="text-xs text-gray-500">Unit Price (MRP)</div><div class="font-bold text-lg text-emerald-600">${priceText}</div>${oldText}</div>
            </div></div>`;
        previewBox.classList.remove('hidden');

        document.getElementById('dgdaSaveSingleBtn').addEventListener('click', async function () {
            const btn = this; btn.disabled = true; btn.textContent = 'Saving...'; clearAlerts();
            try {
                const res = await fetch(saveEndpoint, { method: 'POST', headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': csrf, 'Accept': 'application/json' }, body: JSON.stringify({ dgda_url: p.dgda_url }) });
                const data = await res.json();
                if (!res.ok || !data.ok) showError(data.message || 'Save failed.');
                else showSuccess(data.message);
            } catch (err) { showError('Network error: ' + err.message); }
            finally { btn.disabled = false; btn.textContent = 'Save to Database'; }
        });
    }

    function renderListPreview(p) {
        const rowsHtml = (p.sample_rows || []).map(r => `<tr>
            <td class="px-3 py-2">${esc(r.sl)}</td><td class="px-3 py-2 font-semibold">${esc(r.brand_name)}</td>
            <td class="px-3 py-2">${esc(r.generic_name_raw)}</td><td class="px-3 py-2">${esc(r.dosage_form)}</td>
            <td class="px-3 py-2">${esc(r.company)}</td><td class="px-3 py-2 font-mono">${esc(r.dar_no || '—')}</td>
            <td class="px-3 py-2">${r.dgda_url ? `<a href="${esc(r.dgda_url)}" target="_blank" class="text-emerald-600 hover:underline font-medium">DGDA Link ↗</a>` : '—'}</td></tr>`).join('');
        const priceToggle = p.has_price ? `<label class="inline-flex items-center gap-1.5 text-xs font-medium text-gray-700 dark:text-gray-300 bg-white dark:bg-gray-800 px-2.5 py-2 rounded-lg border border-gray-200 dark:border-gray-700"><input type="checkbox" name="with_prices" value="1" checked class="rounded text-emerald-600"> Fetch Prices</label>` : '';
        previewBox.innerHTML = `<div class="rounded-xl border border-sky-200 dark:border-sky-800 bg-sky-50/40 dark:bg-sky-900/10 p-5">
            <div class="flex flex-col md:flex-row md:items-center justify-between gap-4 mb-4">
                <div><span class="text-xs font-bold uppercase tracking-wider text-sky-700 dark:text-sky-400">Main List Detected · ${esc(p.category_slug)}</span>
                <h4 class="text-lg font-bold text-gray-900 dark:text-white mt-0.5">DGDA Total Entries: <span class="text-emerald-600">${Number(p.records_total).toLocaleString()}</span></h4></div>
                <form method="POST" action="${esc(bulkEndpoint)}" class="flex flex-wrap items-center gap-2">
                    <input type="hidden" name="_token" value="${esc(csrf)}"><input type="hidden" name="dgda_url" value="${esc(p.dgda_url)}"><input type="hidden" name="mode" value="bulk">
                    <select name="limit_rows" class="rounded-lg border-gray-300 dark:border-gray-700 dark:bg-gray-800 text-xs">
                        <option value="25">Sample: 25 (Instant)</option><option value="50">Sample: 50 (Instant)</option><option value="200">Sample: 200 (Queue)</option><option value="500">Sample: 500 (Queue)</option><option value="">Full Category (Queue)</option>
                    </select>${priceToggle}
                    <button type="submit" class="px-4 py-2 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-bold">Start Auto-Scrape</button>
                </form>
            </div>
            <div class="overflow-x-auto bg-white dark:bg-gray-900 rounded-xl border border-gray-200 dark:border-gray-800">
                <table class="min-w-full text-xs"><thead class="bg-gray-50 dark:bg-gray-800 text-gray-500"><tr>
                    <th class="px-3 py-2 text-left">SL</th><th class="px-3 py-2 text-left">Brand</th><th class="px-3 py-2 text-left">Generic &amp; Strength</th><th class="px-3 py-2 text-left">Form</th><th class="px-3 py-2 text-left">Company</th><th class="px-3 py-2 text-left">DAR No</th><th class="px-3 py-2 text-left">Auto DGDA Link</th>
                </tr></thead><tbody class="divide-y divide-gray-100 dark:divide-gray-800">${rowsHtml}</tbody></table>
            </div></div>`;
        previewBox.classList.remove('hidden');
    }

    fetchBtn.addEventListener('click', async function () {
        const val = (urlInput.value || '').trim();
        if (!val) { showError('Please enter a valid DGDA URL.'); return; }
        clearAlerts(); previewBox.classList.add('hidden'); fetchBtn.disabled = true; spinner.classList.remove('hidden'); fetchLabel.textContent = 'Fetching from DGDA...';
        try {
            const res = await fetch(inspectEndpoint, { method: 'POST', headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': csrf, 'Accept': 'application/json' }, body: JSON.stringify({ dgda_url: val }) });
            const data = await res.json();
            if (!res.ok || !data.ok) showError(data.message || 'Failed to fetch from DGDA.');
            else if (data.preview.type === 'price_detail') renderSinglePreview(data.preview);
            else renderListPreview(data.preview);
        } catch (err) { showError('Network error: ' + err.message); }
        finally { fetchBtn.disabled = false; spinner.classList.add('hidden'); fetchLabel.textContent = 'Fetch Price / Preview'; }
    });
})();
</script>
@endsection
