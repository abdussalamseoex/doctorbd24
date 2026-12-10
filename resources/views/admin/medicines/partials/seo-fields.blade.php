{{-- Reusable Bilingual SEO & URL Settings Card for Medicine, Generic, and Company Edit Forms --}}
<section class="bg-white dark:bg-gray-900 rounded-2xl border border-gray-200 dark:border-gray-800 p-6 shadow-sm space-y-5">
    <div class="flex items-center justify-between border-b border-gray-100 dark:border-gray-800 pb-3">
        <div>
            <h3 class="text-base font-bold text-gray-900 dark:text-white">{{ $sectionTitle ?? 'SEO & URL Settings' }}</h3>
            <p class="text-xs text-gray-500">Custom URL slug, meta title, meta description, keywords, Open Graph image, and canonical URL.</p>
        </div>
        <span class="lang-pane-en text-xs font-bold px-2.5 py-1 rounded-full bg-sky-100 text-sky-700">EN</span>
        <span class="lang-pane-bn text-xs font-bold px-2.5 py-1 rounded-full bg-emerald-100 text-emerald-700" style="display:none">BN</span>
    </div>

    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
        <div>
            <label class="block text-xs font-semibold text-gray-700 dark:text-gray-300 mb-1">URL Slug</label>
            <div class="flex items-center">
                @if(!empty($slugPrefix))
                    <span class="px-3 py-2 rounded-l-xl bg-gray-100 dark:bg-gray-800 border border-r-0 border-gray-300 dark:border-gray-700 text-xs text-gray-500 font-mono whitespace-nowrap">{{ $slugPrefix }}</span>
                @endif
                <input type="text"
                       name="slug"
                       value="{{ old('slug', $model->slug) }}"
                       placeholder="auto-generated-from-name"
                       class="w-full {{ !empty($slugPrefix) ? 'rounded-r-xl' : 'rounded-xl' }} border-gray-300 dark:border-gray-700 dark:bg-gray-800 text-xs font-mono">
            </div>
            <p class="text-[11px] text-gray-400 mt-1">Leave blank to auto-generate. Must be unique.</p>
        </div>

        <div>
            <label class="block text-xs font-semibold text-gray-700 dark:text-gray-300 mb-1">Canonical URL (Optional)</label>
            <input type="url"
                   name="canonical_url"
                   value="{{ old('canonical_url', $model->canonical_url) }}"
                   placeholder="https://doctorbd24.com/..."
                   class="w-full rounded-xl border-gray-300 dark:border-gray-700 dark:bg-gray-800 text-xs font-mono">
            <p class="text-[11px] text-gray-400 mt-1">Leave blank to use the default page URL automatically.</p>
        </div>
    </div>

    {{-- English SEO Fields --}}
    <div class="lang-pane-en space-y-4">
        <div>
            <label class="block text-xs font-semibold text-sky-600 mb-1">SEO Title (English)</label>
            <input type="text"
                   name="seo_title"
                   value="{{ old('seo_title', $model->seo_title) }}"
                   maxlength="255"
                   placeholder="Leave blank for automatic English SEO title..."
                   class="w-full rounded-xl border-sky-300 dark:border-sky-700 dark:bg-gray-800 text-sm">
        </div>
        <div>
            <label class="block text-xs font-semibold text-sky-600 mb-1">SEO Meta Description (English)</label>
            <textarea name="seo_description"
                      rows="2"
                      placeholder="Concise 140-160 character English meta description..."
                      class="w-full rounded-xl border-sky-300 dark:border-sky-700 dark:bg-gray-800 text-sm">{{ old('seo_description', $model->seo_description) }}</textarea>
        </div>
        <div>
            <label class="block text-xs font-semibold text-sky-600 mb-1">SEO Keywords (English — comma separated)</label>
            <input type="text"
                   name="seo_keywords"
                   value="{{ old('seo_keywords', $model->seo_keywords) }}"
                   placeholder="e.g. medicine price in bangladesh, uses, side effects"
                   class="w-full rounded-xl border-sky-300 dark:border-sky-700 dark:bg-gray-800 text-sm">
        </div>
    </div>

    {{-- Bengali SEO Fields --}}
    <div class="lang-pane-bn space-y-4" style="display:none">
        <div>
            <label class="block text-xs font-semibold text-emerald-600 mb-1">SEO Title (Bengali)</label>
            <input type="text"
                   name="seo_title_bn"
                   value="{{ old('seo_title_bn', $model->seo_title_bn) }}"
                   maxlength="255"
                   placeholder="Leave blank for automatic Bengali SEO title..."
                   class="w-full rounded-xl border-emerald-300 dark:border-emerald-700 dark:bg-gray-800 text-sm">
        </div>
        <div>
            <label class="block text-xs font-semibold text-emerald-600 mb-1">SEO Meta Description (Bengali)</label>
            <textarea name="seo_description_bn"
                      rows="2"
                      placeholder="Concise Bengali meta description..."
                      class="w-full rounded-xl border-emerald-300 dark:border-emerald-700 dark:bg-gray-800 text-sm">{{ old('seo_description_bn', $model->seo_description_bn) }}</textarea>
        </div>
        <div>
            <label class="block text-xs font-semibold text-emerald-600 mb-1">SEO Keywords (Bengali — comma separated)</label>
            <input type="text"
                   name="seo_keywords_bn"
                   value="{{ old('seo_keywords_bn', $model->seo_keywords_bn) }}"
                   placeholder="Enter Bengali SEO keywords separated by commas..."
                   class="w-full rounded-xl border-emerald-300 dark:border-emerald-700 dark:bg-gray-800 text-sm">
        </div>
    </div>

    {{-- OG Image (Upload OR URL) --}}
    <div class="grid grid-cols-1 md:grid-cols-2 gap-4 pt-3 border-t border-gray-100 dark:border-gray-800">
        <div>
            <label class="block text-xs font-semibold text-gray-700 dark:text-gray-300 mb-1">OG Image URL (Social Share)</label>
            <input type="text"
                   name="og_image"
                   value="{{ old('og_image', $model->og_image) }}"
                   placeholder="https://... or upload an image on the right"
                   class="w-full rounded-xl border-gray-300 dark:border-gray-700 dark:bg-gray-800 text-xs font-mono">
            @if(!empty($model->og_image))
                <div class="mt-2 flex items-center gap-3">
                    <img src="{{ str_starts_with($model->og_image, 'http') || str_starts_with($model->og_image, '/') ? $model->og_image : asset('storage/' . $model->og_image) }}"
                         alt="OG Image"
                         class="h-14 w-24 object-cover rounded-lg border bg-white">
                    <label class="inline-flex items-center gap-1.5 text-xs text-red-600 font-medium">
                        <input type="checkbox" name="remove_og_image" value="1"> Remove OG image
                    </label>
                </div>
            @endif
        </div>
        <div>
            <label class="block text-xs font-semibold text-gray-700 dark:text-gray-300 mb-1">Upload OG Image (1200×630 recommended)</label>
            <input type="file" name="og_image_file" accept="image/*" class="w-full text-xs">
            <p class="text-[11px] text-gray-400 mt-1">Uploaded file automatically fills the OG Image field.</p>
        </div>
    </div>
</section>
