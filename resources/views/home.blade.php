@extends('layouts.app')

@section('title', 'DoctorBD24 — বাংলাদেশের স্বাস্থ্যসেবা ডিরেক্টরি')
@section('meta_description', 'বাংলাদেশের ডাক্তার, হাসপাতাল, অ্যাম্বুল্যান্স সার্চ করুন। সেরা স্বাস্থ্যসেবা ডিরেক্টরি।')

@section('content')

@php
    $homeTopAd = \App\Models\Advertisement::where('is_active', true)->where('position', 'homepage_top')->inRandomOrder()->first();
    $homeMidAd = \App\Models\Advertisement::where('is_active', true)->where('position', 'homepage_mid')->inRandomOrder()->first();
    $isBn = request()->routeIs('bn.*') || app()->getLocale() === 'bn';
    $lroute = function (string $name, $params = []) use ($isBn) {
        if ($isBn && \Illuminate\Support\Facades\Route::has('bn.' . $name)) {
            return route('bn.' . $name, $params);
        }
        return route($name, $params);
    };
    $extractPhone = function (?string $raw): ?string {
        if (!$raw) return null;
        $parts = preg_split('/[,\/;|\n]+/', $raw);
        foreach ($parts as $part) {
            $clean = preg_replace('/[^0-9+]/', '', trim($part));
            if (strlen(preg_replace('/[^0-9]/', '', $clean)) >= 5) {
                return $clean;
            }
        }
        return null;
    };
@endphp

{{-- ═══════════════════════════════════════
     TOP BANNER AD
═══════════════════════════════════════ --}}
@if($homeTopAd)
<div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-4">
    <div class="w-full h-[120px] md:h-[150px] bg-gray-100 dark:bg-gray-800 rounded-2xl overflow-hidden shadow-sm hover:shadow-md transition-shadow relative group flex justify-center border border-gray-200 dark:border-gray-700">
        <span class="absolute top-2 right-2 text-[10px] font-bold uppercase text-gray-400 bg-white/90 backdrop-blur px-2 py-0.5 rounded shadow-sm z-10">Advertisement</span>
        @if($homeTopAd->target_url)
            <a href="{{ $homeTopAd->target_url }}" target="_blank" class="block w-full h-full flex items-center justify-center">
                <img src="{{ asset('storage/' . $homeTopAd->image_path) }}" alt="{{ $homeTopAd->title ?? 'Advertisement' }}" fetchpriority="high" decoding="async" class="w-full h-full object-contain">
            </a>
        @else
            <img src="{{ asset('storage/' . $homeTopAd->image_path) }}" alt="{{ $homeTopAd->title ?? 'Advertisement' }}" fetchpriority="high" decoding="async" class="w-full h-full object-contain">
        @endif
    </div>
</div>
@endif

{{-- ═══════════════════════════════════════
     HERO SECTION
═══════════════════════════════════════ --}}
<section class="relative overflow-hidden bg-[#0A2540]">
    {{-- Background pattern --}}
    <div class="absolute inset-0 opacity-10">
        <svg width="100%" height="100%" xmlns="http://www.w3.org/2000/svg">
            <defs>
                <pattern id="grid" width="40" height="40" patternUnits="userSpaceOnUse">
                    <path d="M 40 0 L 0 0 0 40" fill="none" stroke="white" stroke-width="1"/>
                </pattern>
            </defs>
            <rect width="100%" height="100%" fill="url(#grid)"/>
        </svg>
    </div>

    <div class="relative max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-20 text-center">
        <div class="inline-flex items-center gap-2 px-4 py-2 rounded-full bg-white/20 backdrop-blur-sm text-white text-sm font-medium mb-6">
            <span class="w-2 h-2 rounded-full bg-green-400 animate-pulse"></span>
            {{ __("Bangladesh's #1 Healthcare Directory") }}
        </div>

        <h1 class="text-4xl md:text-6xl font-extrabold text-white mb-4 leading-tight">
            @php
                $titleParts = explode('<br>', $heroTitle);
            @endphp
            {!! $heroTitle !!}
        </h1>
        <p class="text-sky-100 text-lg md:text-xl max-w-2xl mx-auto mb-10">
            {{ __($heroSubtitle, ['doctors' => $stats['doctors'], 'hospitals' => $stats['hospitals']]) }}
        </p>

        {{-- Search box --}}
        <form action="{{ route('doctors.index') }}" method="GET"
              class="max-w-4xl mx-auto bg-white dark:bg-gray-800 rounded-2xl shadow-2xl p-3 flex flex-col gap-3"
              x-data="{
                division: '',
                district: '',
                districts: [],
                areas: [],
                async fetchDistricts() {
                    this.districts = []; this.areas = []; this.district = '';
                    if (!this.division) return;
                    let res = await fetch('/api/districts?division_slug=' + this.division);
                    this.districts = await res.json();
                },
                async fetchAreas() {
                    this.areas = []; 
                    if (!this.district) return;
                    let res = await fetch('/api/areas?district_slug=' + this.district);
                    this.areas = await res.json();
                }
              }">
            {{-- Row 1: Specialty + Search --}}
            <div class="flex flex-col md:flex-row gap-2">
                <select name="specialty"
                        class="flex-1 px-4 py-3 rounded-xl bg-gray-50 dark:bg-gray-700 border border-gray-200 dark:border-gray-600 text-gray-700 dark:text-gray-200 text-sm focus:outline-none focus:ring-2 focus:ring-sky-300">
                    <option value="">🩺 {{ __("Select Specialty") }}</option>
                    @foreach($specialties as $sp)
                        <option value="{{ $sp->slug }}">{{ $sp->icon }} {{ $sp->getTranslation('name', app()->getLocale()) }}</option>
                    @endforeach
                </select>
                <input type="text" name="search" placeholder="{{ __('Search doctor name...') }}"
                       class="flex-1 px-4 py-3 rounded-xl bg-gray-50 dark:bg-gray-700 border border-gray-200 dark:border-gray-600 text-gray-700 dark:text-gray-200 text-sm focus:outline-none focus:ring-2 focus:ring-sky-300">
            </div>
            {{-- Row 2: Cascading Location --}}
            <div class="flex flex-col md:flex-row gap-2">
                <select name="division" x-model="division" @change="fetchDistricts()"
                        class="flex-1 px-4 py-3 rounded-xl bg-gray-50 dark:bg-gray-700 border border-gray-200 dark:border-gray-600 text-gray-700 dark:text-gray-200 text-sm focus:outline-none focus:ring-2 focus:ring-sky-300">
                    <option value="">📍 {{ __("All Divisions") }}</option>
                    @foreach($divisions as $div)
                        <option value="{{ $div->slug }}">{{ $div->getTranslation('name', app()->getLocale()) }}</option>
                    @endforeach
                </select>
                <select name="district" x-model="district" @change="fetchAreas()" :disabled="!division"
                        class="flex-1 px-4 py-3 rounded-xl bg-gray-50 dark:bg-gray-700 border border-gray-200 dark:border-gray-600 text-gray-700 dark:text-gray-200 text-sm focus:outline-none focus:ring-2 focus:ring-sky-300 disabled:opacity-50">
                    <option value="">🏙️ {{ __("All Districts") }}</option>
                    <template x-for="d in districts" :key="d.slug">
                        <option :value="d.slug" x-text="d.name"></option>
                    </template>
                </select>
                <select name="area" :disabled="!district"
                        class="flex-1 px-4 py-3 rounded-xl bg-gray-50 dark:bg-gray-700 border border-gray-200 dark:border-gray-600 text-gray-700 dark:text-gray-200 text-sm focus:outline-none focus:ring-2 focus:ring-sky-300 disabled:opacity-50">
                    <option value="">📌 {{ __("All Areas") }}</option>
                    <template x-for="a in areas" :key="a.slug">
                        <option :value="a.slug" x-text="a.name"></option>
                    </template>
                </select>
                <button type="submit"
                        class="px-8 py-3 rounded-xl bg-[#2ECC71] hover:bg-[#27AE60] text-white font-semibold shadow-lg transition-all flex items-center gap-2 whitespace-nowrap">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/></svg>
                    {{ __("Search") }}
                </button>
            </div>
        </form>

    </div>

    {{-- Wave --}}
    <div class="absolute bottom-0 left-0 right-0">
        <svg viewBox="0 0 1440 60" xmlns="http://www.w3.org/2000/svg" class="fill-gray-50 dark:fill-gray-950 w-full">
            <path d="M0,30 C360,60 1080,0 1440,30 L1440,60 L0,60 Z"/>
        </svg>
    </div>
</section>

{{-- ═══════════════════════════════════════
     QUICK LINK CARDS
═══════════════════════════════════════ --}}
<section class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 -mt-6 relative z-10">
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        
        {{-- ════ QUICK LINKS (2 Columns) ════ --}}
        <div class="lg:col-span-2 grid grid-cols-2 gap-4">
            @php
            $quickLinks = [
                ['href' => route('doctors.index'),   'icon' => '👨‍⚕️', 'label' => __('Doctors'),    'color' => 'from-sky-500 to-blue-600',    'count' => $stats['doctors'] . (app()->getLocale() === 'bn' ? ' জন' : '')],
                ['href' => route('hospitals.index'),  'icon' => '🏥', 'label' => __('Hospitals'),   'color' => 'from-emerald-500 to-teal-600','count' => $stats['hospitals'] . (app()->getLocale() === 'bn' ? ' টি' : '')],
                ['href' => route('ambulances.index'), 'icon' => '🚑', 'label' => __('Ambulance'), 'color' => 'from-red-500 to-rose-600',    'count' => __('Services')],
                ['href' => route('blog.index'),       'icon' => '📰', 'label' => __('Blog'), 'color' => 'from-violet-500 to-purple-600','count' => __('Articles')],
            ];
            @endphp
            @foreach($quickLinks as $link)
            <a href="{{ $link['href'] }}"
               class="group bg-white dark:bg-gray-800 rounded-2xl p-5 lg:p-6 shadow-md hover:shadow-xl transition-all duration-300 border border-gray-100 dark:border-gray-700 hover:-translate-y-1 flex flex-col justify-center items-center text-center h-full">
                <div class="w-12 h-12 lg:w-14 lg:h-14 rounded-xl bg-gradient-to-br {{ $link['color'] }} flex items-center justify-center text-2xl lg:text-3xl mb-3 lg:mb-4 group-hover:scale-110 transition-transform shadow-lg">
                    {{ $link['icon'] }}
                </div>
                <div class="font-bold text-gray-800 dark:text-gray-100 text-sm lg:text-base">
                    {{ $link['label'] }}
                </div>
                <div class="text-xs lg:text-sm font-medium text-gray-500 mt-1">{{ $link['count'] }}</div>
            </a>
            @endforeach
        </div>

        {{-- ════ EMERGENCY HOTLINE SIDEBAR (1 Column) ════ --}}
        <div class="lg:col-span-1">
            <div class="bg-[#0A2540] rounded-2xl p-5 lg:p-6 shadow-xl border border-sky-900/50 flex flex-col items-stretch h-full relative overflow-hidden">
                {{-- Background decorative stroke --}}
                <div class="absolute top-0 right-0 p-4 opacity-10 transform translate-x-4 -translate-y-4 pointer-events-none">
                    <svg class="w-32 h-32 text-sky-300" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 5a2 2 0 012-2h3.28a1 1 0 01.948.684l1.498 4.493a1 1 0 01-.502 1.21l-2.257 1.13a11.042 11.042 0 005.516 5.516l1.13-2.257a1 1 0 011.21-.502l4.493 1.498a1 1 0 01.684.949V19a2 2 0 01-2 2h-1C9.716 21 3 14.284 3 6V5z" />
                    </svg>
                </div>
                
                <h3 class="text-white text-lg lg:text-xl font-bold text-center mb-5 relative z-10 tracking-wide">{{ __('জরুরি হটলাইন') }}</h3>
                
                <div class="flex flex-col gap-2.5 relative z-10 flex-1 justify-center">
                    @php
                        $hotlines = [
                            ['name' => 'জাতীয় জরুরি সেবা', 'number' => '৯৯৯'],
                            ['name' => 'অ্যাম্বুলেন্স', 'number' => '১৬২৬৩'],
                            ['name' => 'নারী ও শিশু সুরক্ষা', 'number' => '১০৯'],
                            ['name' => 'মহিলা সংস্থা তথ্য', 'number' => '১০৯২২'],
                            ['name' => 'সুখী পরিবার সেবা', 'number' => '১৬৭৬৭'],
                        ];
                    @endphp
                    @foreach($hotlines as $hl)
                    @php
                        // Convert Bengali numbers to English for the tel: href
                        $telNumber = str_replace(['০','১','২','৩','৪','৫','৬','৭','৮','৯'], ['0','1','2','3','4','5','6','7','8','9'], $hl['number']);
                    @endphp
                    <a href="tel:{{ $telNumber }}" 
                       class="flex items-center justify-between bg-white/10 hover:bg-[#2ECC71] transition-all rounded-xl px-4 py-3 text-white group shadow-sm border border-white/10 hover:border-transparent">
                        <span class="font-bold text-[13px] lg:text-sm">{{ $hl['name'] }}</span>
                        <div class="flex items-center gap-1.5 lg:gap-2">
                            <span class="font-bold text-sm lg:text-base text-sky-300 group-hover:text-white transition-colors">{{ $hl['number'] }}</span>
                        </div>
                    </a>
                    @endforeach
                </div>
            </div>
        </div>

    </div>
</section>

{{-- ═══════════════════════════════════════
     SPECIALTIES GRID
═══════════════════════════════════════ --}}
<section class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 mt-14">
    <div class="flex items-center justify-between mb-6">
        <h2 class="text-2xl font-bold text-gray-800 dark:text-gray-100">{{ __("Find by Specialty") }}</h2>
        <a href="{{ route('specialties.index') }}" class="text-sm text-sky-600 dark:text-sky-400 hover:underline font-medium">{{ __("All Specialties") }} &rarr;</a>
    </div>
    <div class="grid grid-cols-2 sm:grid-cols-3 md:grid-cols-4 lg:grid-cols-8 gap-3">
        @foreach($specialties->take(16) as $sp)
        <a href="{{ $lroute('doctors.index', ['specialty' => $sp->slug]) }}"
           class="group bg-white dark:bg-gray-800 rounded-xl p-3 text-center shadow-sm hover:shadow-md border border-gray-100 dark:border-gray-700 hover:border-sky-300 dark:hover:border-sky-600 transition-all hover:-translate-y-0.5">
            <div class="text-2xl mb-1.5 group-hover:scale-110 transition-transform inline-block">{{ $sp->icon ?: '🩺' }}</div>
            <div class="text-xs font-medium text-gray-700 dark:text-gray-300 leading-snug">
                {{ $sp->getTranslation('name', app()->getLocale()) }}
            </div>
        </a>
        @endforeach
    </div>
</section>

{{-- ═══════════════════════════════════════
     MID BANNER AD
═══════════════════════════════════════ --}}
@if($homeMidAd)
<div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 mt-14">
    <div class="w-full bg-gray-100 dark:bg-gray-800 rounded-2xl overflow-hidden shadow-sm hover:shadow-md transition-shadow relative group flex justify-center">
        <span class="absolute top-2 right-2 text-[10px] font-bold uppercase text-gray-400 bg-white/90 backdrop-blur px-2 py-0.5 rounded shadow-sm z-10">Advertisement</span>
        @if($homeMidAd->target_url)
            <a href="{{ $homeMidAd->target_url }}" target="_blank" class="block w-full h-full flex items-center justify-center">
                <img src="{{ asset('storage/' . $homeMidAd->image_path) }}" alt="{{ $homeMidAd->title ?? 'Advertisement' }}" loading="lazy" decoding="async" class="w-full h-full max-h-[120px] md:max-h-[180px] object-contain">
            </a>
        @else
            <img src="{{ asset('storage/' . $homeMidAd->image_path) }}" alt="{{ $homeMidAd->title ?? 'Advertisement' }}" loading="lazy" decoding="async" class="w-full h-full max-h-[120px] md:max-h-[180px] object-contain">
        @endif
    </div>
</div>
@endif

{{-- ═══════════════════════════════════════
     1. FEATURED DOCTORS (WITH SPECIALTY FILTER CHIPS)
═══════════════════════════════════════ --}}
@if($featuredDoctors->count())
<section class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 mt-14" x-data="{ activeSpecialty: 'all' }">
    <div class="flex flex-col sm:flex-row sm:items-end justify-between gap-3 mb-5">
        <div>
            <h2 class="text-2xl font-bold text-gray-800 dark:text-gray-100">⭐ {{ __("Featured Doctors") }}</h2>
            <p class="text-sm text-gray-500 dark:text-gray-400 mt-1">{{ __("Browse verified & experienced specialists across Bangladesh") }}</p>
        </div>
        <a href="{{ $lroute('doctors.index') }}" class="text-sm text-sky-600 dark:text-sky-400 hover:underline font-semibold whitespace-nowrap">{{ __("All Doctors") }} &rarr;</a>
    </div>

    {{-- Specialty Filter Chips --}}
    @if(count($doctorFilterTabs) > 1)
    <div class="flex items-center gap-2 overflow-x-auto pb-2 mb-6 -mx-1 px-1">
        @foreach($doctorFilterTabs as $tab)
        <button type="button"
                @click="activeSpecialty = @js($tab['slug'])"
                :class="activeSpecialty === @js($tab['slug'])
                    ? 'bg-[#0A2540] text-white border-[#0A2540] shadow-sm'
                    : 'bg-white dark:bg-gray-800 text-gray-700 dark:text-gray-300 border-gray-200 dark:border-gray-700 hover:border-sky-400'"
                class="inline-flex items-center gap-1.5 px-4 py-2 rounded-full border text-xs sm:text-sm font-semibold whitespace-nowrap transition-all flex-shrink-0 cursor-pointer">
            <span>{{ $tab['icon'] }}</span>
            <span>{{ $isBn ? $tab['name_bn'] : $tab['name_en'] }}</span>
        </button>
        @endforeach
    </div>
    @endif

    {{-- Doctors Grid per Specialty Tab --}}
    @foreach($doctorFilterTabs as $tab)
    <div x-show="activeSpecialty === @js($tab['slug'])"
         @if($tab['slug'] !== 'all') style="display: none;" @endif
         class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-5">
        @foreach($tab['doctors'] as $doctor)
        @php
            $primaryChamber = $doctor->chambers->first();
            $chamberTitle = $primaryChamber?->name
                ?: ($primaryChamber?->hospital?->getTranslation('name', app()->getLocale()) ?: $primaryChamber?->hospital?->name);
            $chamberTitle = $chamberTitle ? html_entity_decode($chamberTitle, ENT_QUOTES, 'UTF-8') : null;
            $chamberDistrict = $primaryChamber?->area?->district?->getTranslation('name', app()->getLocale())
                ?: $primaryChamber?->area?->getTranslation('name', app()->getLocale());
            $dialPhone = $extractPhone($primaryChamber?->phone ?: $doctor->phone);
            $qualification = $doctor->getTranslation('qualifications', app()->getLocale())
                ?: $doctor->getTranslation('designation', app()->getLocale());
            $profileUrl = $lroute('doctors.show', $doctor->slug);
        @endphp
        <article class="relative group bg-white dark:bg-gray-800 rounded-2xl shadow-md hover:shadow-xl border border-gray-100 dark:border-gray-700 transition-all duration-300 overflow-hidden hover:-translate-y-1 flex flex-col justify-between">
            <div class="p-5 flex gap-4">
                {{-- Photo (fixed dimensions to prevent CLS) --}}
                <div class="w-20 h-20 rounded-2xl bg-gradient-to-br from-sky-100 to-indigo-100 dark:from-sky-900 dark:to-indigo-900 flex-shrink-0 overflow-hidden flex items-center justify-center text-3xl font-bold text-sky-600 border border-gray-100 dark:border-gray-700">
                    @if($doctor->photo)
                        <img src="{{ asset('storage/' . $doctor->photo) }}"
                             alt="{{ $doctor->name }}"
                             width="80" height="80"
                             loading="lazy" decoding="async"
                             class="w-20 h-20 object-cover">
                    @else
                        <span>{{ mb_substr($doctor->name, 0, 1) }}</span>
                    @endif
                </div>

                {{-- Info --}}
                <div class="flex-1 min-w-0">
                    <div class="flex items-start gap-1.5">
                        <h3 class="font-bold text-gray-800 dark:text-gray-100 group-hover:text-sky-600 dark:group-hover:text-sky-400 transition-colors line-clamp-1 text-sm">
                            <a href="{{ $profileUrl }}" class="after:absolute after:inset-0 focus:outline-none">
                                {{ $doctor->name }}
                            </a>
                        </h3>
                        @if($doctor->verified)
                            <span title="{{ __('Verified') }}" class="flex-shrink-0 w-4 h-4 rounded-full bg-[#2ECC71] flex items-center justify-center mt-0.5">
                                <svg class="w-2.5 h-2.5 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="3" d="M5 13l4 4L19 7"/></svg>
                            </span>
                        @endif
                    </div>

                    @if($qualification)
                    <p class="text-xs text-gray-500 dark:text-gray-400 mt-0.5 line-clamp-1">{{ html_entity_decode($qualification, ENT_QUOTES, 'UTF-8') }}</p>
                    @endif

                    <div class="flex flex-wrap gap-1 mt-2">
                        @foreach($doctor->specialties->take(2) as $sp)
                            <span class="px-2 py-0.5 rounded-full bg-sky-50 dark:bg-sky-900/30 text-sky-700 dark:text-sky-300 text-[11px] font-medium">
                                {{ $sp->icon ?: '🩺' }} {{ $sp->getTranslation('name', app()->getLocale()) }}
                            </span>
                        @endforeach
                    </div>

                    @if($chamberTitle || $chamberDistrict)
                    <div class="flex items-start gap-1.5 mt-2.5 text-xs text-gray-500 dark:text-gray-400">
                        <svg class="w-3.5 h-3.5 text-sky-500 flex-shrink-0 mt-0.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 11a3 3 0 11-6 0 3 3 0 016 0z"/></svg>
                        <span class="line-clamp-1">{{ $chamberTitle }}{{ $chamberTitle && $chamberDistrict ? ', ' : '' }}{{ $chamberDistrict }}</span>
                    </div>
                    @endif

                    @if((float) $doctor->rating_avg > 0)
                    <div class="inline-flex items-center gap-1 mt-2 text-xs font-semibold text-amber-600 dark:text-amber-400">
                        <span>★</span>
                        <span>{{ number_format((float) $doctor->rating_avg, 1) }}</span>
                        @if($doctor->rating_count > 0)
                            <span class="text-gray-400 font-normal">({{ $doctor->rating_count }})</span>
                        @endif
                    </div>
                    @endif
                </div>
            </div>

            {{-- Card Footer CTA --}}
            <div class="px-5 py-3 bg-gray-50/80 dark:bg-gray-900/40 border-t border-gray-100 dark:border-gray-700 flex items-center gap-2 relative z-10">
                <a href="{{ $profileUrl }}"
                   class="flex-1 text-center px-3 py-2 rounded-xl border border-gray-200 dark:border-gray-600 bg-white dark:bg-gray-800 text-gray-700 dark:text-gray-200 hover:border-sky-500 hover:text-sky-600 dark:hover:text-sky-400 text-xs font-semibold transition-colors">
                    {{ __("View Profile") }}
                </a>
                @if($dialPhone)
                <a href="tel:{{ $dialPhone }}"
                   class="flex-1 text-center px-3 py-2 rounded-xl bg-[#2ECC71] hover:bg-[#27AE60] text-white text-xs font-semibold shadow-sm transition-colors inline-flex items-center justify-center gap-1.5">
                    <svg class="w-3.5 h-3.5 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 5a2 2 0 012-2h3.28a1 1 0 01.948.684l1.498 4.493a1 1 0 01-.502 1.21l-2.257 1.13a11.042 11.042 0 005.516 5.516l1.13-2.257a1 1 0 011.21-.502l4.493 1.498a1 1 0 01.684.949V19a2 2 0 01-2 2h-1C9.716 21 3 14.284 3 6V5z"/></svg>
                    <span>{{ __("Call / Serial") }}</span>
                </a>
                @else
                <a href="{{ $profileUrl }}"
                   class="flex-1 text-center px-3 py-2 rounded-xl bg-[#2ECC71] hover:bg-[#27AE60] text-white text-xs font-semibold shadow-sm transition-colors">
                    {{ __("Appointment") }}
                </a>
                @endif
            </div>
        </article>
        @endforeach
    </div>
    @endforeach
</section>
@endif

{{-- ═══════════════════════════════════════
     2. বিভাগ অনুযায়ী খোঁজা (BROWSE BY DIVISION / DISTRICT / AREA)
═══════════════════════════════════════ --}}
@if($divisions->count())
<section class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 mt-16"
         x-data="{
            service: 'doctors',
            divSlug: '',
            distSlug: '',
            areaSlug: '',
            districts: [],
            areas: [],
            baseUrls: {
                doctors: @js($lroute('doctors.index')),
                hospitals: @js($lroute('hospitals.index')),
                ambulances: @js($lroute('ambulances.index'))
            },
            buildUrl(div, dist = '', area = '') {
                const params = new URLSearchParams();
                if (div) params.set('division', div);
                if (dist) params.set('district', dist);
                if (area) params.set('area', area);
                const qs = params.toString();
                return this.baseUrls[this.service] + (qs ? '?' + qs : '');
            },
            async loadDistricts() {
                this.districts = []; this.areas = []; this.distSlug = ''; this.areaSlug = '';
                if (!this.divSlug) return;
                const res = await fetch('/api/districts?division_slug=' + encodeURIComponent(this.divSlug));
                this.districts = await res.json();
            },
            async loadAreas() {
                this.areas = []; this.areaSlug = '';
                if (!this.distSlug) return;
                const res = await fetch('/api/areas?district_slug=' + encodeURIComponent(this.distSlug));
                this.areas = await res.json();
            },
            goLocation() {
                window.location.href = this.buildUrl(this.divSlug, this.distSlug, this.areaSlug);
            }
         }">
    <div class="flex flex-col md:flex-row md:items-end justify-between gap-4 mb-6">
        <div>
            <h2 class="text-2xl font-bold text-gray-800 dark:text-gray-100">📍 বিভাগ অনুযায়ী খোঁজা</h2>
            <p class="text-sm text-gray-500 dark:text-gray-400 mt-1">{{ __("Find doctors, hospitals & ambulances by division, district, or area") }}</p>
        </div>
        {{-- Service Switcher Tabs --}}
        <div class="inline-flex bg-white dark:bg-gray-800 p-1 rounded-xl border border-gray-200 dark:border-gray-700 shadow-sm self-start md:self-auto">
            <button type="button" @click="service = 'doctors'"
                    :class="service === 'doctors' ? 'bg-[#0A2540] text-white shadow-sm' : 'text-gray-600 dark:text-gray-300 hover:text-gray-900 dark:hover:text-white'"
                    class="px-3.5 py-2 rounded-lg text-xs sm:text-sm font-semibold transition-all cursor-pointer">
                👨‍⚕️ {{ __("Doctors") }}
            </button>
            <button type="button" @click="service = 'hospitals'"
                    :class="service === 'hospitals' ? 'bg-[#0A2540] text-white shadow-sm' : 'text-gray-600 dark:text-gray-300 hover:text-gray-900 dark:hover:text-white'"
                    class="px-3.5 py-2 rounded-lg text-xs sm:text-sm font-semibold transition-all cursor-pointer">
                🏥 {{ __("Hospitals") }}
            </button>
            <button type="button" @click="service = 'ambulances'"
                    :class="service === 'ambulances' ? 'bg-[#0A2540] text-white shadow-sm' : 'text-gray-600 dark:text-gray-300 hover:text-gray-900 dark:hover:text-white'"
                    class="px-3.5 py-2 rounded-lg text-xs sm:text-sm font-semibold transition-all cursor-pointer">
                🚑 {{ __("Ambulance") }}
            </button>
        </div>
    </div>

    {{-- 8 Divisions Grid with Key Districts --}}
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
        @foreach($divisions as $div)
        @php
            $divNameEn = $div->getTranslation('name', 'en') ?: $div->name;
            $divNameBn = $div->getTranslation('name', 'bn') ?: $divNameEn;
            $displayDivName = $isBn ? $divNameBn : ($divNameEn === 'Chittagong' ? 'Chattogram' : $divNameEn);
            $subDivName = $isBn ? ($divNameEn === 'Chittagong' ? 'Chattogram' : $divNameEn) : $divNameBn;
        @endphp
        <div class="bg-white dark:bg-gray-800 rounded-2xl p-4 shadow-sm hover:shadow-md border border-gray-100 dark:border-gray-700 hover:border-sky-300 dark:hover:border-sky-600 transition-all flex flex-col justify-between">
            <div>
                <div class="flex items-start justify-between gap-2 mb-3">
                    <a :href="buildUrl(@js($div->slug))"
                       href="{{ $lroute('doctors.index', ['division' => $div->slug]) }}"
                       class="group">
                        <h3 class="font-bold text-gray-800 dark:text-gray-100 group-hover:text-sky-600 dark:group-hover:text-sky-400 transition-colors text-base leading-tight">
                            {{ $displayDivName }}
                        </h3>
                        <span class="text-xs text-gray-400">{{ $subDivName }}</span>
                    </a>
                    <span class="text-[11px] font-semibold px-2 py-0.5 rounded-full bg-sky-50 dark:bg-sky-900/30 text-sky-700 dark:text-sky-300 whitespace-nowrap">
                        {{ $div->districts->count() }} {{ __("Districts") }}
                    </span>
                </div>

                @if($div->districts->count())
                <div class="flex flex-wrap gap-1.5 mb-3">
                    @foreach($div->districts->take(4) as $dist)
                    <a :href="buildUrl(@js($div->slug), @js($dist->slug))"
                       href="{{ $lroute('doctors.index', ['division' => $div->slug, 'district' => $dist->slug]) }}"
                       class="text-[11px] px-2.5 py-1 rounded-lg bg-gray-50 dark:bg-gray-700/70 text-gray-600 dark:text-gray-300 hover:bg-sky-50 dark:hover:bg-sky-900/40 hover:text-sky-700 dark:hover:text-sky-300 border border-gray-200/70 dark:border-gray-600 transition-colors">
                        {{ $dist->getTranslation('name', app()->getLocale()) ?: $dist->name }}
                    </a>
                    @endforeach
                </div>
                @endif
            </div>

            <div class="pt-2.5 border-t border-gray-100 dark:border-gray-700 flex items-center justify-between text-xs">
                <a :href="buildUrl(@js($div->slug))"
                   href="{{ $lroute('doctors.index', ['division' => $div->slug]) }}"
                   class="font-semibold text-sky-600 dark:text-sky-400 hover:underline inline-flex items-center gap-1">
                    <span x-text="service === 'doctors' ? @js(__('View Doctors')) : (service === 'hospitals' ? @js(__('View Hospitals')) : @js(__('View Ambulances')))">{{ __("View Doctors") }}</span>
                    <span>&rarr;</span>
                </a>
                <div class="flex items-center gap-2 text-[11px] text-gray-400">
                    <a href="{{ $lroute('hospitals.index', ['division' => $div->slug]) }}" class="hover:text-sky-600 dark:hover:text-sky-400" title="{{ __('Hospitals') }}">🏥</a>
                    <a href="{{ $lroute('ambulances.index', ['division' => $div->slug]) }}" class="hover:text-sky-600 dark:hover:text-sky-400" title="{{ __('Ambulance') }}">🚑</a>
                </div>
            </div>
        </div>
        @endforeach
    </div>

    {{-- Direct Division / District / Area Quick Finder --}}
    <form @submit.prevent="goLocation()" class="mt-4 bg-[#0A2540] rounded-2xl p-4 sm:p-5 shadow-md flex flex-col md:flex-row items-stretch md:items-center gap-3">
        <div class="text-white text-xs sm:text-sm font-semibold whitespace-nowrap flex items-center gap-2">
            <span class="w-2 h-2 rounded-full bg-[#2ECC71]"></span>
            <span>{{ __("Quick Area Finder:") }}</span>
        </div>
        <div class="flex-1 grid grid-cols-1 sm:grid-cols-3 gap-2.5">
            <select x-model="divSlug" @change="loadDistricts()" aria-label="{{ __('Division') }}"
                    class="w-full px-3 py-2.5 rounded-xl bg-white/95 dark:bg-gray-800 border-0 text-gray-700 dark:text-gray-200 text-xs sm:text-sm focus:ring-2 focus:ring-[#2ECC71]">
                <option value="">📍 {{ __("All Divisions") }}</option>
                @foreach($divisions as $div)
                    <option value="{{ $div->slug }}">{{ $div->getTranslation('name', app()->getLocale()) }}</option>
                @endforeach
            </select>
            <select x-model="distSlug" @change="loadAreas()" :disabled="!divSlug" aria-label="{{ __('District') }}"
                    class="w-full px-3 py-2.5 rounded-xl bg-white/95 dark:bg-gray-800 border-0 text-gray-700 dark:text-gray-200 text-xs sm:text-sm focus:ring-2 focus:ring-[#2ECC71] disabled:opacity-60">
                <option value="">🏙️ {{ __("All Districts") }}</option>
                <template x-for="d in districts" :key="d.slug">
                    <option :value="d.slug" x-text="d.name"></option>
                </template>
            </select>
            <select x-model="areaSlug" :disabled="!distSlug" aria-label="{{ __('Area') }}"
                    class="w-full px-3 py-2.5 rounded-xl bg-white/95 dark:bg-gray-800 border-0 text-gray-700 dark:text-gray-200 text-xs sm:text-sm focus:ring-2 focus:ring-[#2ECC71] disabled:opacity-60">
                <option value="">📌 {{ __("All Areas") }}</option>
                <template x-for="a in areas" :key="a.slug">
                    <option :value="a.slug" x-text="a.name"></option>
                </template>
            </select>
        </div>
        <button type="submit"
                class="px-5 py-2.5 rounded-xl bg-[#2ECC71] hover:bg-[#27AE60] text-white text-xs sm:text-sm font-semibold shadow transition-colors whitespace-nowrap cursor-pointer">
            {{ __("Find Now") }} &rarr;
        </button>
    </form>
</section>
@endif

{{-- ═══════════════════════════════════════
     3. POPULAR HOSPITALS
═══════════════════════════════════════ --}}
@if($featuredHospitals->count())
<section class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 mt-16">
    <div class="flex flex-col sm:flex-row sm:items-end justify-between gap-3 mb-6">
        <div>
            <h2 class="text-2xl font-bold text-gray-800 dark:text-gray-100">🏥 {{ __("Popular Hospitals") }}</h2>
            <p class="text-sm text-gray-500 dark:text-gray-400 mt-1">{{ __("Trusted hospitals & diagnostic centers with specialist doctors") }}</p>
        </div>
        <a href="{{ $lroute('hospitals.index') }}" class="text-sm text-sky-600 dark:text-sky-400 hover:underline font-semibold whitespace-nowrap">{{ __("All Hospitals") }} &rarr;</a>
    </div>
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-5">
        @foreach($featuredHospitals as $hospital)
        @php
            $hospitalUrl = $lroute('hospitals.show', $hospital->slug);
            $hospitalPhone = $extractPhone($hospital->phone);
            $locationParts = array_filter([
                $hospital->area?->getTranslation('name', app()->getLocale()),
                $hospital->area?->district?->getTranslation('name', app()->getLocale()),
            ]);
            $locationText = !empty($locationParts)
                ? implode(', ', $locationParts)
                : ($hospital->getTranslation('address', app()->getLocale()) ?: $hospital->address);
            $servicesList = is_array($hospital->services) ? array_slice(array_filter($hospital->services), 0, 3) : [];
        @endphp
        <article class="relative group bg-white dark:bg-gray-800 rounded-2xl shadow-md hover:shadow-xl border border-gray-100 dark:border-gray-700 transition-all duration-300 overflow-hidden hover:-translate-y-1 flex flex-col justify-between">
            <div class="p-5">
                <div class="flex gap-3.5 items-start">
                    <div class="w-14 h-14 rounded-xl bg-gradient-to-br from-emerald-50 to-teal-100 dark:from-emerald-900/50 dark:to-teal-900/50 flex-shrink-0 flex items-center justify-center overflow-hidden border border-gray-100 dark:border-gray-700">
                        @if($hospital->logo)
                            <img src="{{ asset('storage/' . $hospital->logo) }}"
                                 alt="{{ $hospital->name }}"
                                 width="56" height="56"
                                 loading="lazy" decoding="async"
                                 class="w-14 h-14 object-contain p-1 bg-white">
                        @else
                            <span class="text-2xl">🏥</span>
                        @endif
                    </div>
                    <div class="flex-1 min-w-0">
                        <div class="flex items-start gap-1.5">
                            <h3 class="font-bold text-gray-800 dark:text-gray-100 group-hover:text-emerald-600 dark:group-hover:text-emerald-400 transition-colors text-sm line-clamp-2 leading-snug">
                                <a href="{{ $hospitalUrl }}" class="after:absolute after:inset-0 focus:outline-none">
                                    {{ html_entity_decode($hospital->name, ENT_QUOTES, 'UTF-8') }}
                                </a>
                            </h3>
                            @if($hospital->verified)
                                <span title="{{ __('Verified') }}" class="flex-shrink-0 w-4 h-4 rounded-full bg-[#2ECC71] flex items-center justify-center mt-0.5">
                                    <svg class="w-2.5 h-2.5 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="3" d="M5 13l4 4L19 7"/></svg>
                                </span>
                            @endif
                        </div>

                        <div class="flex flex-wrap items-center gap-1.5 mt-1.5">
                            @if($hospital->type)
                            <span class="inline-block px-2 py-0.5 text-[11px] rounded-full bg-emerald-50 dark:bg-emerald-900/30 text-emerald-700 dark:text-emerald-300 font-medium capitalize">{{ $hospital->type }}</span>
                            @endif
                            @if(($hospital->doctors_count ?? 0) > 0)
                            <span class="inline-block px-2 py-0.5 text-[11px] rounded-full bg-[#0A2540]/10 dark:bg-white/10 text-[#0A2540] dark:text-gray-200 font-semibold">
                                👨‍⚕️ {{ number_format($hospital->doctors_count) }} {{ __("Doctors") }}
                            </span>
                            @endif
                        </div>
                    </div>
                </div>

                @if($locationText)
                <p class="text-xs text-gray-500 dark:text-gray-400 mt-3 flex items-start gap-1.5 line-clamp-2">
                    <svg class="w-3.5 h-3.5 text-emerald-500 flex-shrink-0 mt-0.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 11a3 3 0 11-6 0 3 3 0 016 0z"/></svg>
                    <span>{{ html_entity_decode($locationText, ENT_QUOTES, 'UTF-8') }}</span>
                </p>
                @endif

                @if(!empty($servicesList))
                <div class="flex flex-wrap gap-1 mt-3">
                    @foreach($servicesList as $svc)
                        <span class="text-[11px] px-2 py-0.5 rounded-md bg-gray-100 dark:bg-gray-700/70 text-gray-600 dark:text-gray-300 line-clamp-1 max-w-[160px] truncate">{{ is_string($svc) ? $svc : '' }}</span>
                    @endforeach
                </div>
                @endif
            </div>

            <div class="px-5 py-3 bg-gray-50/80 dark:bg-gray-900/40 border-t border-gray-100 dark:border-gray-700 flex items-center gap-2 relative z-10">
                <a href="{{ $hospitalUrl }}"
                   class="flex-1 text-center px-3 py-2 rounded-xl border border-gray-200 dark:border-gray-600 bg-white dark:bg-gray-800 text-gray-700 dark:text-gray-200 hover:border-emerald-500 hover:text-emerald-600 dark:hover:text-emerald-400 text-xs font-semibold transition-colors">
                    {{ __("View Profile") }}
                </a>
                @if($hospitalPhone)
                <a href="tel:{{ $hospitalPhone }}"
                   class="flex-1 text-center px-3 py-2 rounded-xl bg-[#2ECC71] hover:bg-[#27AE60] text-white text-xs font-semibold shadow-sm transition-colors inline-flex items-center justify-center gap-1.5">
                    <svg class="w-3.5 h-3.5 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 5a2 2 0 012-2h3.28a1 1 0 01.948.684l1.498 4.493a1 1 0 01-.502 1.21l-2.257 1.13a11.042 11.042 0 005.516 5.516l1.13-2.257a1 1 0 011.21-.502l4.493 1.498a1 1 0 01.684.949V19a2 2 0 01-2 2h-1C9.716 21 3 14.284 3 6V5z"/></svg>
                    <span>{{ __("Call Now") }}</span>
                </a>
                @endif
            </div>
        </article>
        @endforeach
    </div>
</section>
@endif

{{-- ═══════════════════════════════════════
     4. রোগ অনুযায়ী কোন ডাক্তার (SYMPTOM TO DOCTOR GUIDES)
═══════════════════════════════════════ --}}
@if(!empty($symptomGuides))
<section class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 mt-16">
    <div class="flex flex-col sm:flex-row sm:items-end justify-between gap-3 mb-6">
        <div>
            <h2 class="text-2xl font-bold text-gray-800 dark:text-gray-100">🩺 রোগ অনুযায়ী কোন ডাক্তার</h2>
            <p class="text-sm text-gray-500 dark:text-gray-400 mt-1">{{ __("Match common health symptoms to the right specialist and medical guide") }}</p>
        </div>
        <a href="{{ $lroute('symptom-checker.index') }}" class="text-sm text-sky-600 dark:text-sky-400 hover:underline font-semibold whitespace-nowrap">
            {{ __("Symptom Checker") }} &rarr;
        </a>
    </div>

    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-5">
        @foreach($symptomGuides as $guide)
        @php
            $doctorListUrl = $guide['specialty_slug']
                ? $lroute('doctors.index', ['specialty' => $guide['specialty_slug']])
                : $lroute('doctors.index');
            $blogGuideUrl = $guide['blog_slug']
                ? $lroute('blog.show', $guide['blog_slug'])
                : $lroute('blog.index', ['search' => $guide['blog_search']]);
        @endphp
        <div class="bg-white dark:bg-gray-800 rounded-2xl p-5 shadow-sm hover:shadow-lg border border-gray-100 dark:border-gray-700 hover:border-sky-300 dark:hover:border-sky-600 transition-all flex flex-col justify-between">
            <div>
                <div class="flex items-start gap-3.5 mb-3">
                    <div class="w-12 h-12 rounded-xl bg-sky-50 dark:bg-sky-900/30 border border-sky-100 dark:border-sky-800 flex items-center justify-center text-2xl flex-shrink-0">
                        {{ $guide['icon'] }}
                    </div>
                    <div class="min-w-0">
                        <h3 class="font-bold text-gray-800 dark:text-gray-100 text-base leading-snug">
                            {{ $guide['title_bn'] }}
                            @if(!$isBn)
                                <span class="text-xs font-medium text-gray-400 block">{{ $guide['title_en'] }}</span>
                            @endif
                        </h3>
                        <span class="inline-block mt-1 text-[11px] font-semibold text-sky-700 dark:text-sky-300 bg-sky-50 dark:bg-sky-900/30 px-2 py-0.5 rounded-full">
                            {{ $isBn ? $guide['specialty_bn'] : $guide['specialty_en'] }}
                        </span>
                    </div>
                </div>
                <p class="text-xs text-gray-500 dark:text-gray-400 leading-relaxed mb-4">
                    {{ $isBn ? $guide['summary_bn'] : $guide['summary_en'] }}
                </p>
            </div>

            <div class="pt-3 border-t border-gray-100 dark:border-gray-700 flex items-center gap-2">
                <a href="{{ $doctorListUrl }}"
                   class="flex-1 text-center px-3 py-2 rounded-xl bg-[#0A2540] hover:bg-[#0A2540]/90 text-white text-xs font-semibold transition-colors">
                    {{ __("Find Doctors") }}
                </a>
                <a href="{{ $blogGuideUrl }}"
                   class="flex-1 text-center px-3 py-2 rounded-xl border border-sky-500/40 bg-sky-50/70 dark:bg-sky-900/20 text-sky-700 dark:text-sky-300 hover:bg-sky-100 dark:hover:bg-sky-900/40 text-xs font-semibold transition-colors">
                    {{ __("Read Guide") }}
                </a>
            </div>
        </div>
        @endforeach
    </div>
</section>
@endif

{{-- ═══════════════════════════════════════
     5. HOW IT WORKS
═══════════════════════════════════════ --}}
<section class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 mt-16">
    <div class="bg-white dark:bg-gray-800 rounded-3xl p-6 sm:p-8 lg:p-10 shadow-sm border border-gray-100 dark:border-gray-700">
        <div class="text-center max-w-2xl mx-auto mb-8">
            <span class="inline-block px-3 py-1 rounded-full bg-sky-50 dark:bg-sky-900/30 text-sky-700 dark:text-sky-300 text-xs font-bold uppercase tracking-wider mb-2">
                {{ __("Simple 4-Step Process") }}
            </span>
            <h2 class="text-2xl sm:text-3xl font-bold text-gray-800 dark:text-gray-100">{{ __("How It Works") }}</h2>
            <p class="text-sm text-gray-500 dark:text-gray-400 mt-1.5">{{ __("Find the right doctor and confirm your chamber serial in minutes") }}</p>
        </div>

        @php
            $howItWorksSteps = [
                [
                    'num' => '01',
                    'icon' => '🔍',
                    'title' => __('Search Doctor'),
                    'desc' => __('Search by specialty, doctor name, division, district, or area across Bangladesh.'),
                ],
                [
                    'num' => '02',
                    'icon' => '👨‍⚕️',
                    'title' => __('View Profile'),
                    'desc' => __('Check degrees, specialty, designation, experience, and verified credentials.'),
                ],
                [
                    'num' => '03',
                    'icon' => '🕒',
                    'title' => __('Check Chamber & Time'),
                    'desc' => __('Review hospital/chamber address, visiting hours, and closed days at a glance.'),
                ],
                [
                    'num' => '04',
                    'icon' => '📞',
                    'title' => __('Call for Appointment'),
                    'desc' => __('Call the chamber or hospital hotline directly to book your serial with ease.'),
                ],
            ];
        @endphp

        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-5">
            @foreach($howItWorksSteps as $step)
            <div class="relative bg-gray-50 dark:bg-gray-900/50 rounded-2xl p-5 border border-gray-100 dark:border-gray-700 flex flex-col">
                <div class="flex items-center justify-between mb-4">
                    <span class="w-11 h-11 rounded-xl bg-[#0A2540] text-white flex items-center justify-center text-xl shadow-sm">
                        {{ $step['icon'] }}
                    </span>
                    <span class="text-2xl font-extrabold text-[#2ECC71]/40 dark:text-[#2ECC71]/30">{{ $step['num'] }}</span>
                </div>
                <h3 class="font-bold text-gray-800 dark:text-gray-100 text-base mb-1.5">{{ $step['title'] }}</h3>
                <p class="text-xs text-gray-500 dark:text-gray-400 leading-relaxed">{{ $step['desc'] }}</p>
            </div>
            @endforeach
        </div>
    </div>
</section>

{{-- ═══════════════════════════════════════
     RECENT BLOG
═══════════════════════════════════════ --}}
@if($recentPosts->count())
<section class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 mt-14">
    <div class="flex items-center justify-between mb-6">
        <h2 class="text-2xl font-bold text-gray-800 dark:text-gray-100">📰 {{ __("Recent Articles") }}</h2>
        <a href="{{ route('blog.index') }}" class="text-sm text-sky-600 dark:text-sky-400 hover:underline font-medium">{{ __("All Articles") }} &rarr;</a>
    </div>
    <div class="grid grid-cols-1 md:grid-cols-3 gap-5">
        @foreach($recentPosts as $post)
        <a href="{{ route('blog.show', $post->slug) }}"
           class="group bg-white dark:bg-gray-800 rounded-2xl shadow-md hover:shadow-xl border border-gray-100 dark:border-gray-700 overflow-hidden transition-all duration-300 hover:-translate-y-1">
            @if($post->image)
                <div class="aspect-[16/9] w-full overflow-hidden bg-gray-100 dark:bg-gray-700">
                    <img src="{{ asset('storage/' . $post->image) }}" alt="{{ $post->title }}" width="400" height="225" loading="lazy" decoding="async" class="w-full h-full object-cover group-hover:scale-105 transition-transform duration-500">
                </div>
            @else
                <div class="aspect-[16/9] bg-gradient-to-br from-violet-100 to-purple-100 dark:from-violet-900/40 dark:to-purple-900/40 flex items-center justify-center text-5xl">📰</div>
            @endif
            <div class="p-5">
                @if($post->category)
                    <span class="text-xs font-medium text-violet-600 dark:text-violet-400">{{ $post->category->name }}</span>
                @endif
                <h3 class="font-bold text-gray-800 dark:text-gray-100 group-hover:text-violet-600 dark:group-hover:text-violet-400 transition-colors mt-1 line-clamp-2 text-sm">{{ $post->title }}</h3>
                @if($post->excerpt)
                    <p class="text-xs text-gray-500 dark:text-gray-400 mt-2 line-clamp-2">{{ $post->excerpt }}</p>
                @endif
                <div class="flex items-center justify-between mt-4 text-xs text-gray-400">
                    <span>{{ $post->published_at->diffForHumans() }}</span>
                    <span class="text-sky-500 font-medium group-hover:underline">{{ __("Read More") }} &rarr;</span>
                </div>
            </div>
        </a>
        @endforeach
    </div>
</section>
@endif

{{-- ═══════════════════════════════════════
     6. রোগীর মতামত (REAL APPROVED PATIENT REVIEWS ONLY)
═══════════════════════════════════════ --}}
@if($patientReviews->isNotEmpty())
<section class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 mt-16">
    <div class="mb-6">
        <h2 class="text-2xl font-bold text-gray-800 dark:text-gray-100">💬 রোগীর মতামত</h2>
        <p class="text-sm text-gray-500 dark:text-gray-400 mt-1">{{ __("Verified reviews shared by real patients") }}</p>
    </div>

    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-5">
        @foreach($patientReviews as $review)
        @php
            $target = $review->reviewable;
            $targetUrl = null;
            $targetLabel = '';
            if ($target instanceof \App\Models\Doctor && $target->slug) {
                $targetUrl = $lroute('doctors.show', $target->slug);
                $targetLabel = $target->name;
            } elseif ($target instanceof \App\Models\Hospital && $target->slug) {
                $targetUrl = $lroute('hospitals.show', $target->slug);
                $targetLabel = $target->name;
            }
            $reviewerName = $review->user?->name ?: __('Verified Patient');
        @endphp
        <div class="bg-white dark:bg-gray-800 rounded-2xl p-5 shadow-sm border border-gray-100 dark:border-gray-700 flex flex-col justify-between">
            <div>
                <div class="flex items-center justify-between gap-2 mb-3">
                    <div class="flex items-center gap-0.5 text-amber-400 text-sm" aria-label="{{ $review->rating }} out of 5 stars">
                        @for($i = 1; $i <= 5; $i++)
                            <span class="{{ $i <= $review->rating ? 'text-amber-400' : 'text-gray-300 dark:text-gray-600' }}">★</span>
                        @endfor
                    </div>
                    <span class="text-[11px] text-gray-400">{{ $review->created_at?->diffForHumans() }}</span>
                </div>
                <p class="text-sm text-gray-600 dark:text-gray-300 leading-relaxed line-clamp-4">
                    “{{ trim($review->comment) }}”
                </p>
            </div>

            <div class="mt-4 pt-3 border-t border-gray-100 dark:border-gray-700 flex items-center justify-between gap-2">
                <div class="flex items-center gap-2.5 min-w-0">
                    <div class="w-8 h-8 rounded-full bg-[#0A2540] text-white text-xs font-bold flex items-center justify-center flex-shrink-0">
                        {{ mb_substr($reviewerName, 0, 1) }}
                    </div>
                    <div class="min-w-0">
                        <div class="text-xs font-bold text-gray-800 dark:text-gray-100 truncate">{{ $reviewerName }}</div>
                        @if($targetUrl && $targetLabel)
                            <a href="{{ $targetUrl }}" class="text-[11px] text-sky-600 dark:text-sky-400 hover:underline block truncate">
                                {{ html_entity_decode($targetLabel, ENT_QUOTES, 'UTF-8') }}
                            </a>
                        @endif
                    </div>
                </div>
            </div>
        </div>
        @endforeach
    </div>
</section>
@endif

{{-- ═══════════════════════════════════════
     7. FAQ SECTION
═══════════════════════════════════════ --}}
@php
    $homeFaqs = $isBn ? [
        [
            'q' => 'DoctorBD24-এ কীভাবে সঠিক বিশেষজ্ঞ ডাক্তার খুঁজব?',
            'a' => 'হোমপেজের সার্চ বক্সে স্পেশালিটি, ডাক্তারের নাম অথবা বিভাগ, জেলা ও এলাকা নির্বাচন করে সার্চ করুন। এছাড়া "স্পেশালিটি অনুযায়ী খুঁজুন" ও "রোগ অনুযায়ী কোন ডাক্তার" সেকশন থেকেও সরাসরি সংশ্লিষ্ট বিশেষজ্ঞ ডাক্তারদের তালিকা দেখতে পারবেন।',
        ],
        [
            'q' => 'ডাক্তারের অ্যাপয়েন্টমেন্ট বা সিরিয়াল কীভাবে নেব?',
            'a' => 'পছন্দের ডাক্তারের প্রোফাইলে প্রবেশ করলে তাঁর চেম্বারের ঠিকানা, দেখার সময়সূচি এবং সিরিয়াল নেওয়ার ফোন নম্বর দেখতে পাবেন। প্রদত্ত নম্বরে সরাসরি কল করে সহজেই অ্যাপয়েন্টমেন্ট নিশ্চিত করতে পারবেন।',
        ],
        [
            'q' => 'হাসপাতাল ও জরুরি অ্যাম্বুল্যান্সের তথ্য কীভাবে পাব?',
            'a' => 'উপরের মেনু অথবা "বিভাগ অনুযায়ী খোঁজা" সেকশন থেকে বিভাগ ও জেলা অনুযায়ী হাসপাতাল, ডায়াগনস্টিক সেন্টার এবং ২৪ ঘণ্টার অ্যাম্বুল্যান্স সার্ভিসের নম্বর ও লোকেশন খুঁজে পেতে পারেন। জরুরি প্রয়োজনে হোমপেজের হটলাইন (৯৯৯ / ১৬২৬৩) ব্যবহার করতে পারবেন।',
        ],
        [
            'q' => 'ডাক্তার বা হাসপাতাল কর্তৃপক্ষ কীভাবে প্রোফাইল ক্লেইম বা নতুন প্রোফাইল যুক্ত করবেন?',
            'a' => 'কোনো ডাক্তার বা হাসপাতাল আগে থেকে তালিকায় থাকলে অ্যাকাউন্টে লগইন করে সংশ্লিষ্ট প্রোফাইল পেজ থেকে Profile Claim রিকোয়েস্ট পাঠাতে পারবেন। আর নতুনভাবে যুক্ত হতে চাইলে "Join as Doctor" বা "List your Hospital" পেজে তথ্য জমা দিলেই যাচাই শেষে প্রোফাইল প্রকাশ করা হবে।',
        ],
        [
            'q' => 'DoctorBD24 থেকে ডাক্তার বা হাসপাতালের তথ্য জানতে কি কোনো চার্জ লাগে?',
            'a' => 'না, DoctorBD24-এ ডাক্তার, হাসপাতাল, ডায়াগনস্টিক ও অ্যাম্বুল্যান্সের তথ্য খোঁজা সম্পূর্ণ বিনামূল্যে। ভিজিট ফি বা সেবার চার্জ সরাসরি সংশ্লিষ্ট চেম্বার বা হাসপাতালে পরিশোধ করতে হয়।',
        ],
    ] : [
        [
            'q' => 'How do I find the right specialist doctor on DoctorBD24?',
            'a' => 'Use the homepage search box to filter by specialty, doctor name, division, district, or area. You can also browse via "Find by Specialty" or "রোগ অনুযায়ী কোন ডাক্তার" to jump straight to relevant specialists.',
        ],
        [
            'q' => 'How do I book an appointment or get a chamber serial?',
            'a' => 'Open any doctor profile to view chamber locations, visiting hours, closed days, and serial phone numbers. Tap the Call button to contact the chamber or hospital reception directly and confirm your appointment.',
        ],
        [
            'q' => 'Where can I find verified hospital and emergency ambulance details?',
            'a' => 'Switch to Hospitals or Ambulance in the navigation bar or the "বিভাগ অনুযায়ী খোঁজা" section to browse by division, district, and area. For urgent emergencies, tap any number in the Emergency Hotline panel on the homepage.',
        ],
        [
            'q' => 'How can a doctor or hospital claim or list their profile?',
            'a' => 'If your profile is already listed, sign in and submit a Profile Claim request directly from the profile page. To add a new listing, use the "Join as Doctor" or "List your Hospital" form below for verification and publishing.',
        ],
        [
            'q' => 'Is DoctorBD24 free for patients?',
            'a' => 'Yes, searching doctors, chamber timings, hospitals, and ambulance numbers on DoctorBD24 is 100% free. Consultation fees are paid directly at the doctor\'s chamber or hospital.',
        ],
    ];
@endphp
<section class="max-w-4xl mx-auto px-4 sm:px-6 lg:px-8 mt-16" x-data="{ openFaq: 0 }">
    <div class="text-center mb-8">
        <h2 class="text-2xl sm:text-3xl font-bold text-gray-800 dark:text-gray-100">❓ {{ __("Frequently Asked Questions (FAQ)") }}</h2>
        <p class="text-sm text-gray-500 dark:text-gray-400 mt-1.5">{{ __("Answers about finding doctors, appointments, hospitals, ambulances & profile claims") }}</p>
    </div>

    <div class="space-y-3">
        @foreach($homeFaqs as $index => $faq)
        <div class="bg-white dark:bg-gray-800 rounded-2xl border border-gray-100 dark:border-gray-700 shadow-sm overflow-hidden">
            <button type="button"
                    @click="openFaq = openFaq === {{ $index }} ? null : {{ $index }}"
                    :aria-expanded="openFaq === {{ $index }}"
                    class="w-full px-5 py-4 text-left flex items-center justify-between gap-4 hover:bg-gray-50 dark:hover:bg-gray-700/40 transition-colors cursor-pointer">
                <span class="font-bold text-gray-800 dark:text-gray-100 text-sm sm:text-base">{{ $faq['q'] }}</span>
                <svg class="w-5 h-5 text-sky-600 dark:text-sky-400 flex-shrink-0 transition-transform duration-200"
                     :class="openFaq === {{ $index }} ? 'rotate-180' : ''"
                     fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/>
                </svg>
            </button>
            <div x-show="openFaq === {{ $index }}"
                 @if($index !== 0) style="display: none;" @endif
                 x-transition
                 class="px-5 pb-4 text-xs sm:text-sm text-gray-600 dark:text-gray-300 leading-relaxed border-t border-gray-100 dark:border-gray-700 pt-3">
                {{ $faq['a'] }}
            </div>
        </div>
        @endforeach
    </div>

    <div class="mt-6 text-center text-xs sm:text-sm text-gray-500 dark:text-gray-400">
        {{ __("Need more help?") }}
        <a href="{{ $lroute('contact') }}" class="text-sky-600 dark:text-sky-400 font-semibold hover:underline">{{ __("Contact Us") }}</a>
        ·
        <a href="{{ $lroute('join.doctor') }}" class="text-sky-600 dark:text-sky-400 font-semibold hover:underline">{{ __("Join as Doctor") }}</a>
        ·
        <a href="{{ $lroute('join.hospital') }}" class="text-sky-600 dark:text-sky-400 font-semibold hover:underline">{{ __("List your Hospital") }}</a>
    </div>
</section>

{{-- ═══════════════════════════════════════
     STATS BAR
═══════════════════════════════════════ --}}
<section class="bg-[#0A2540] mt-16 py-12">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <div class="grid grid-cols-2 md:grid-cols-4 gap-8 text-center text-white">
            <div>
                <div class="text-4xl font-extrabold">{{ number_format($stats['doctors']) }}+</div>
                <div class="text-sky-200 text-sm mt-1">{{ __("Registered Doctors") }}</div>
            </div>
            <div>
                <div class="text-4xl font-extrabold">{{ number_format($stats['hospitals']) }}+</div>
                <div class="text-sky-200 text-sm mt-1">{{ __("Hospitals & Clinics") }}</div>
            </div>
            <div>
                <div class="text-4xl font-extrabold">{{ number_format($stats['specialties']) }}+</div>
                <div class="text-sky-200 text-sm mt-1">{{ __("Medical Specialties") }}</div>
            </div>
            <div>
                <div class="text-4xl font-extrabold">{{ number_format($stats['areas']) }}+</div>
                <div class="text-sky-200 text-sm mt-1">{{ __("Area Coverage") }}</div>
            </div>
        </div>
    </div>
</section>

{{-- Join CTA --}}
<section class="max-w-3xl mx-auto px-4 sm:px-6 lg:px-8 my-16 text-center">
    <div class="bg-white dark:bg-gray-800 rounded-3xl shadow-xl p-10 border border-gray-100 dark:border-gray-700">
        <div class="text-4xl mb-4">🩺</div>
        <h2 class="text-2xl font-bold text-gray-800 dark:text-gray-100 mb-3">{{ __("Are you a Doctor or Hospital Authority?") }}</h2>
        <p class="text-gray-500 dark:text-gray-400 mb-6 text-sm">{{ __("List your profile or hospital today and reach thousands of patients.") }}</p>
        <div class="flex flex-col sm:flex-row gap-3 justify-center">
            <a href="{{ route('join.doctor') }}" class="px-6 py-3 rounded-xl bg-[#2ECC71] hover:bg-[#27AE60] text-white font-semibold shadow-lg transition-all">
                👨‍⚕️ {{ __("Join as Doctor") }}
            </a>
            <a href="{{ route('join.hospital') }}" class="px-6 py-3 rounded-xl border-2 border-sky-500 text-sky-600 dark:text-sky-400 font-semibold hover:bg-sky-50 dark:hover:bg-sky-900/20 transition-all">
                🏥 {{ __("List your Hospital") }}
            </a>
        </div>
    </div>
</section>

@endsection
