@props(['status' => 'draft', 'publishedAt' => null])

@php
    $parsedPublishedAt = $publishedAt ? \Carbon\Carbon::parse($publishedAt) : null;
    $resolvedStatus = old('status', $status ?: 'draft');

    if (!in_array($resolvedStatus, ['draft', 'scheduled', 'published'], true)) {
        $resolvedStatus = 'draft';
    } elseif (!old('status')) {
        if ($resolvedStatus === 'published' && $parsedPublishedAt && $parsedPublishedAt->isFuture()) {
            $resolvedStatus = 'scheduled';
        } elseif ($resolvedStatus === 'scheduled' && $parsedPublishedAt && $parsedPublishedAt->isPast()) {
            $resolvedStatus = 'published';
        }
    }

    $formattedPublishedAt = old('published_at', $parsedPublishedAt ? $parsedPublishedAt->format('Y-m-d\TH:i') : '');
@endphp

<div class="bg-white dark:bg-gray-800 rounded-2xl shadow-sm border border-gray-100 dark:border-gray-700 p-6 mb-6 component-publish-status"
     x-data="{ currentStatus: @js($resolvedStatus) }"
     x-init="$nextTick(() => { if ($refs.statusSelect) $refs.statusSelect.value = currentStatus; })">
    <h3 class="text-sm font-bold text-gray-800 dark:text-gray-200 mb-5 flex items-center gap-2">
        <svg class="w-5 h-5 text-indigo-500" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 19l9 2-9-18-9 18 9-2zm0 0v-8"/></svg>
        Publishing Status
    </h3>

    <div class="space-y-4">
        <div>
            <label class="text-xs font-semibold text-gray-500 dark:text-gray-400 uppercase tracking-wider block mb-2">Status</label>
            <select name="status"
                    x-ref="statusSelect"
                    x-model="currentStatus"
                    onchange="(function(sel){ var root = sel.closest('.component-publish-status'); if (!root || root._x_dataStack) return; var v = sel.value; root.querySelectorAll('[data-status-panel]').forEach(function(p){ p.style.display = (p.getAttribute('data-status-panel') === v) ? '' : 'none'; }); var dt = root.querySelector('input[name=published_at]'); if (dt) dt.disabled = (v !== 'scheduled'); })(this)"
                    class="w-full rounded-xl border-gray-200 dark:border-gray-600 bg-gray-50 dark:bg-gray-700 text-sm focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500 transition-all text-gray-800 dark:text-gray-200">
                <option value="draft" @selected($resolvedStatus === 'draft')>Draft (খসড়া - পাঠকদের কাছে অপ্রকাশিত)</option>
                <option value="scheduled" @selected($resolvedStatus === 'scheduled')>Scheduled (ভবিষ্যতের নির্দিষ্ট তারিখে পোস্ট হবে)</option>
                <option value="published" @selected($resolvedStatus === 'published')>Published (সরাসরি ওয়েবসাইটে লাইভ)</option>
            </select>
            @error('status')
                <p class="text-xs text-red-500 mt-1">{{ $message }}</p>
            @enderror
        </div>

        <div data-status-panel="scheduled"
             x-show="currentStatus === 'scheduled'"
             @if($resolvedStatus !== 'scheduled') style="display: none;" @endif
             class="p-4 bg-amber-50 dark:bg-amber-900/20 border border-amber-200 dark:border-amber-800/40 rounded-xl space-y-2">
            <label class="text-xs font-bold text-amber-900 dark:text-amber-300 uppercase tracking-wider flex items-center gap-1.5">
                <svg class="w-4 h-4 text-amber-600 dark:text-amber-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                Publish Date & Time (শিডিউল তারিখ ও সময়) *
            </label>
            <input type="datetime-local"
                   name="published_at"
                   :disabled="currentStatus !== 'scheduled'"
                   @if($resolvedStatus !== 'scheduled') disabled @endif
                   class="w-full rounded-xl border-amber-300 dark:border-amber-700 bg-white dark:bg-gray-800 text-sm focus:ring-2 focus:ring-amber-500 focus:border-amber-500 transition-all text-gray-800 dark:text-gray-200"
                   value="{{ $formattedPublishedAt }}">
            @error('published_at')
                <p class="text-xs text-red-600 dark:text-red-400 font-medium">{{ $message }}</p>
            @enderror
            <p class="text-xs text-amber-700 dark:text-amber-400">এই নির্ধারিত সময় পার হওয়ার সাথে সাথেই পোস্টটি সাধারণ পাঠকদের জন্য লাইভ হয়ে যাবে।</p>
        </div>

        <div data-status-panel="published"
             x-show="currentStatus === 'published'"
             @if($resolvedStatus !== 'published') style="display: none;" @endif
             class="p-3 bg-green-50 dark:bg-green-900/30 text-green-700 dark:text-green-400 text-sm rounded-xl space-y-1.5">
            <div class="flex items-center gap-2 font-medium">
                <svg class="w-4 h-4 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/></svg>
                <span>পোস্টটি বর্তমানে ওয়েবসাইটে লাইভ থাকবে।</span>
            </div>
            @if($parsedPublishedAt)
            <div class="text-xs text-green-700 dark:text-green-300">
                প্রকাশিত সময়: <b>{{ $parsedPublishedAt->format('d M, Y h:i A') }}</b>
            </div>
            @endif
        </div>

        <div data-status-panel="draft"
             x-show="currentStatus === 'draft'"
             @if($resolvedStatus !== 'draft') style="display: none;" @endif
             class="p-3 bg-gray-50 dark:bg-gray-700/50 text-gray-600 dark:text-gray-400 text-sm rounded-xl flex items-center gap-2">
            <svg class="w-4 h-4 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 8h14M5 8a2 2 0 110-4h14a2 2 0 110 4M5 8v10a2 2 0 002 2h10a2 2 0 002-2V8m-9 4h4"/></svg>
            <span>খসড়া হিসেবে সংরক্ষিত থাকবে (সাধারণ পাঠকদের কাছে দৃশ্যমান হবে না)।</span>
        </div>
    </div>
</div>
