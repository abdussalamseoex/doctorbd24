@extends('admin.layouts.app')

@section('title', 'Verification Queue — Removed / Suspended Candidates')

@section('content')
<div class="space-y-6 pb-24">
    <div class="bg-amber-50 dark:bg-amber-950/30 border border-amber-300 dark:border-amber-800 rounded-2xl p-5 flex flex-col md:flex-row md:items-center justify-between gap-4">
        <div>
            <h2 class="text-lg font-bold text-amber-900 dark:text-amber-300">Verification Queue — Missing / Suspended DGDA Candidates</h2>
            <p class="text-xs text-amber-800 dark:text-amber-400 mt-1">
                Medicines or companies missing from a full DGDA rerun are never auto-deleted. They appear here as candidates — a public warning badge is shown only after manual Admin confirmation.
            </p>
        </div>
        <a href="{{ route('admin.medicines.scraper') }}" class="px-4 py-2 rounded-xl bg-[#0a2a44] text-white text-sm font-semibold whitespace-nowrap">
            ← DGDA Scraper
        </a>
    </div>

    <div class="bg-white dark:bg-gray-900 rounded-2xl border border-gray-200 dark:border-gray-800 shadow-sm overflow-hidden">
        <div class="p-4 border-b border-gray-200 dark:border-gray-800 font-bold text-sm">
            Medicine Verification Queue ({{ $medicineCandidates->total() }})
        </div>
        <div class="overflow-x-auto">
            <table class="min-w-full text-xs">
                <thead class="bg-gray-50 dark:bg-gray-800 text-gray-500 uppercase">
                    <tr>
                        <th class="px-4 py-3 text-left">Brand / Generic</th>
                        <th class="px-4 py-3 text-left">Company</th>
                        <th class="px-4 py-3 text-left">DAR No</th>
                        <th class="px-4 py-3 text-left">Last Seen in DGDA</th>
                        <th class="px-4 py-3 text-left">Status</th>
                        <th class="px-4 py-3 text-right">Admin Action</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100 dark:divide-gray-800">
                    @forelse($medicineCandidates as $med)
                    <tr>
                        <td class="px-4 py-3"><div class="font-bold text-sm">{{ $med->brand_name }}</div><div class="text-gray-500">{{ $med->generic_name_raw }}</div></td>
                        <td class="px-4 py-3">{{ $med->company_name_raw }}</td>
                        <td class="px-4 py-3 font-mono">{{ $med->dar_no ?: '—' }}</td>
                        <td class="px-4 py-3 text-gray-500">{{ $med->last_seen_in_dgda_at?->format('d M Y H:i') ?? '—' }}</td>
                        <td class="px-4 py-3">
                            @if($med->dgda_status === 'removed_from_dgda')
                                <span class="px-2 py-0.5 rounded-full bg-amber-100 text-amber-800 font-semibold">Pending Review (Badge Hidden)</span>
                            @else
                                <span class="px-2 py-0.5 rounded-full bg-red-100 text-red-700 font-semibold">Confirmed (Public Badge Active)</span>
                            @endif
                        </td>
                        <td class="px-4 py-3 text-right">
                            <div class="flex justify-end gap-2">
                                @if($med->dgda_status !== 'confirmed_removed')
                                <form method="POST" action="{{ route('admin.medicines.verification.medicine', $med) }}">
                                    @csrf<input type="hidden" name="action" value="confirm_removed">
                                    <button class="px-3 py-1.5 rounded-lg bg-red-600 hover:bg-red-700 text-white font-semibold">Confirm &amp; Show Badge</button>
                                </form>
                                @endif
                                <form method="POST" action="{{ route('admin.medicines.verification.medicine', $med) }}">
                                    @csrf<input type="hidden" name="action" value="restore_active">
                                    <button class="px-3 py-1.5 rounded-lg bg-emerald-600 hover:bg-emerald-700 text-white font-semibold">Restore Active</button>
                                </form>
                            </div>
                        </td>
                    </tr>
                    @empty
                    <tr><td colspan="6" class="px-4 py-8 text-center text-gray-400">No medicine candidates waiting for review.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="p-4">{{ $medicineCandidates->links() }}</div>
    </div>

    <div class="bg-white dark:bg-gray-900 rounded-2xl border border-gray-200 dark:border-gray-800 shadow-sm overflow-hidden">
        <div class="p-4 border-b border-gray-200 dark:border-gray-800 font-bold text-sm">
            Company Verification Queue ({{ $companyCandidates->total() }})
        </div>
        <div class="overflow-x-auto">
            <table class="min-w-full text-xs">
                <thead class="bg-gray-50 dark:bg-gray-800 text-gray-500 uppercase">
                    <tr>
                        <th class="px-4 py-3 text-left">Company</th>
                        <th class="px-4 py-3 text-right">Medicines</th>
                        <th class="px-4 py-3 text-left">Last Seen</th>
                        <th class="px-4 py-3 text-left">Status</th>
                        <th class="px-4 py-3 text-right">Admin Action</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100 dark:divide-gray-800">
                    @forelse($companyCandidates as $comp)
                    <tr>
                        <td class="px-4 py-3 font-bold text-sm">{{ $comp->name }}</td>
                        <td class="px-4 py-3 text-right">{{ number_format($comp->medicines_count) }}</td>
                        <td class="px-4 py-3 text-gray-500">{{ $comp->last_seen_in_dgda_at?->format('d M Y H:i') ?? '—' }}</td>
                        <td class="px-4 py-3">
                            @if($comp->company_status === 'suspended_or_expired_candidate')
                                <span class="px-2 py-0.5 rounded-full bg-amber-100 text-amber-800 font-semibold">Pending Review</span>
                            @else
                                <span class="px-2 py-0.5 rounded-full bg-red-100 text-red-700 font-semibold">Confirmed Suspended</span>
                            @endif
                        </td>
                        <td class="px-4 py-3 text-right">
                            <div class="flex justify-end gap-2">
                                @if($comp->company_status !== 'confirmed_suspended')
                                <form method="POST" action="{{ route('admin.medicines.verification.company', $comp) }}">
                                    @csrf<input type="hidden" name="action" value="confirm_suspended">
                                    <button class="px-3 py-1.5 rounded-lg bg-red-600 hover:bg-red-700 text-white font-semibold">Confirm Suspended</button>
                                </form>
                                @endif
                                <form method="POST" action="{{ route('admin.medicines.verification.company', $comp) }}">
                                    @csrf<input type="hidden" name="action" value="restore_active">
                                    <button class="px-3 py-1.5 rounded-lg bg-emerald-600 hover:bg-emerald-700 text-white font-semibold">Restore Active</button>
                                </form>
                            </div>
                        </td>
                    </tr>
                    @empty
                    <tr><td colspan="5" class="px-4 py-8 text-center text-gray-400">No company candidates waiting for review.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="p-4">{{ $companyCandidates->links() }}</div>
    </div>
</div>
@endsection
