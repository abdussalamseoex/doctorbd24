<?php

namespace App\Http\Controllers;

use App\Models\Doctor;
use App\Models\Hospital;
use App\Models\BlogPost;
use App\Models\Specialty;
use App\Models\Division;
use App\Models\Review;
use App\Models\Setting;
use Illuminate\Support\Facades\DB;
use Artesaos\SEOTools\Facades\SEOTools;
use Artesaos\SEOTools\Facades\OpenGraph;
use Artesaos\SEOTools\Facades\JsonLdMulti;

class HomeController extends Controller
{
    public function index()
    {
        // ── SEO ──────────────────────────────────────
        $seoTitle = Setting::get('homepage_seo_title', 'DoctorBD24 — বাংলাদেশের সেরা স্বাস্থ্যসেবা ডিরেক্টরি');
        $seoDesc  = Setting::get('homepage_seo_description', 'বাংলাদেশের সেরা ডাক্তার, হাসপাতাল, অ্যাম্বুল্যান্স এবং স্বাস্থ্যসেবার সম্পূর্ণ ডিরেক্টরি। সঠিক ডাক্তার খুঁজুন, সহজেই যোগাযোগ করুন।');
        $seoKey   = Setting::get('homepage_seo_keywords', 'doctor, hospital, ambulance, bangladesh');

        SEOTools::setTitle($seoTitle);
        SEOTools::setDescription($seoDesc);
        SEOTools::metatags()->addMeta('keywords', $seoKey);
        SEOTools::setCanonical(url()->current());

        OpenGraph::setUrl(url('/'));
        OpenGraph::setType('website');
        OpenGraph::addProperty('locale', 'bn_BD');

        JsonLdMulti::setType('WebSite');
        JsonLdMulti::setTitle('DoctorBD24');
        JsonLdMulti::setDescription('বাংলাদেশের স্বাস্থ্যসেবা ডিরেক্টরি');
        JsonLdMulti::addValue('url', url('/'));
        JsonLdMulti::addValue('potentialAction', [
            '@type'       => 'SearchAction',
            'target'      => url('/doctors') . '?search={search_term_string}',
            'query-input' => 'required name=search_term_string',
        ]);
        // ─────────────────────────────────────────────

        $featuredDoctors = $this->baseDoctorQuery()->take(6)->get();

        // Build real specialty filter chips with real DB doctors for each tab
        $preferredChipSlugs = ['cardiology', 'medicine', 'gynecology', 'pediatrics', 'dermatology', 'orthopedics'];
        $candidateSpecialties = Specialty::withCount(['doctors' => fn($q) => $q->published()])
            ->whereHas('doctors', fn($q) => $q->published())
            ->orderByDesc('doctors_count')
            ->get();

        $chipSpecialties = collect();
        foreach ($preferredChipSlugs as $prefSlug) {
            $match = $candidateSpecialties->firstWhere('slug', $prefSlug);
            if ($match) {
                $chipSpecialties->push($match);
            }
        }
        $duplicateIgnore = ['gynaecology', 'paediatrics', 'orthopaedic-surgery'];
        foreach ($candidateSpecialties as $sp) {
            if ($chipSpecialties->count() >= 6) {
                break;
            }
            if (!$chipSpecialties->contains('id', $sp->id) && !in_array($sp->slug, $duplicateIgnore, true)) {
                $chipSpecialties->push($sp);
            }
        }

        $doctorFilterTabs = [
            [
                'slug'    => 'all',
                'name_en' => 'All Doctors',
                'name_bn' => 'সব ডাক্তার',
                'icon'    => '⭐',
                'doctors' => $featuredDoctors,
            ],
        ];

        foreach ($chipSpecialties as $sp) {
            $spDoctors = $this->baseDoctorQuery()
                ->whereHas('specialties', fn($q) => $q->where('specialties.id', $sp->id))
                ->take(6)
                ->get();

            if ($spDoctors->isNotEmpty()) {
                $doctorFilterTabs[] = [
                    'slug'    => $sp->slug,
                    'name_en' => $sp->getTranslation('name', 'en') ?: $sp->name,
                    'name_bn' => $sp->getTranslation('name', 'bn') ?: $sp->name,
                    'icon'    => $sp->icon ?: '🩺',
                    'doctors' => $spDoctors,
                ];
            }
        }

        $featuredHospitals = Hospital::published()
            ->with(['area.district.division'])
            ->withCount([
                'chambers as doctors_count' => fn($q) => $q->select(DB::raw('count(distinct doctor_id)')),
            ])
            ->orderByDesc('featured')
            ->orderByDesc('verified')
            ->orderByRaw("CASE WHEN phone IS NOT NULL AND phone != '' THEN 1 ELSE 0 END DESC")
            ->orderByDesc('doctors_count')
            ->orderByDesc('view_count')
            ->take(6)
            ->get();

        $recentPosts = BlogPost::published()
            ->with('category')
            ->orderByDesc('published_at')
            ->take(3)
            ->get();

        $specialties = Specialty::orderBy('name->en')->get();
        $divisions   = Division::with(['districts' => fn($q) => $q->orderBy('id')])
            ->orderBy('id')
            ->get();

        // Dynamically resolve symptom guides to real published blog posts & specialties (zero dead links)
        $symptomGuides = $this->buildSymptomGuides($specialties);

        // Real approved patient reviews only — section auto-hides when empty
        $patientReviews = Review::approved()
            ->whereNotNull('comment')
            ->with(['user', 'reviewable'])
            ->latest('approved_at')
            ->take(20)
            ->get()
            ->filter(fn($review) => $review->reviewable !== null && mb_strlen(trim((string) $review->comment)) >= 10)
            ->take(6)
            ->values();

        $heroTitle    = Setting::get('homepage_hero_title', 'Find the Right Doctor');
        $heroSubtitle = Setting::get('homepage_hero_subtitle', 'Over :doctors+ doctors, :hospitals+ hospitals and complete healthcare information in one place in Bangladesh.');

        $stats = [
            'doctors'     => Doctor::published()->count(),
            'hospitals'   => Hospital::published()->count(),
            'areas'       => \App\Models\Area::count(),
            'specialties' => Specialty::count(),
        ];

        return view('home', compact(
            'featuredDoctors', 'doctorFilterTabs', 'featuredHospitals', 'recentPosts',
            'specialties', 'divisions', 'symptomGuides', 'patientReviews', 'stats',
            'heroTitle', 'heroSubtitle'
        ));
    }

    protected function baseDoctorQuery()
    {
        return Doctor::published()
            ->with(['specialties', 'chambers.hospital', 'chambers.area.district'])
            ->orderByDesc('featured')
            ->orderByDesc('verified')
            ->orderByRaw("CASE WHEN photo IS NOT NULL AND photo != '' THEN 1 ELSE 0 END DESC")
            ->orderByDesc('rating_avg')
            ->orderByDesc('view_count');
    }

    protected function buildSymptomGuides($specialties): array
    {
        $specBySlug = $specialties->keyBy('slug');

        $definitions = [
            [
                'title_bn'        => 'বুকে ব্যথা',
                'title_en'        => 'Chest Pain',
                'summary_bn'      => 'বুক ধড়ফড়, শ্বাসকষ্ট বা বুক চেপে ধরার ব্যথায় কোন বিশেষজ্ঞ দেখাবেন',
                'summary_en'      => 'Know when to consult a heart or chest specialist for chest pain',
                'fallback_icon'   => '❤️',
                'specialty_slugs' => ['cardiology', 'chest-medicine', 'medicine'],
                'blog_slug'       => 'বুকে-পিঠে-ব্যথা-কোন-ডাক্ত',
                'blog_keywords'   => ['বুকে ব্যথা', 'বুকে পিঠে', 'বুক', 'chest'],
            ],
            [
                'title_bn'        => 'ডায়াবেটিস',
                'title_en'        => 'Diabetes',
                'summary_bn'      => 'রক্তে শর্করা নিয়ন্ত্রণ, ডায়েট ও হরমোন বিশেষজ্ঞের পরামর্শ',
                'summary_en'      => 'Blood sugar management, diet plan & endocrinologist consultation',
                'fallback_icon'   => '🩸',
                'specialty_slugs' => ['endocrinology', 'medicine'],
                'blog_slug'       => 'diabetes-rogeder-khabar-talika-o-koroniya',
                'blog_keywords'   => ['ডায়াবেটিস', 'ডায়াবেটিস', 'diabetes'],
            ],
            [
                'title_bn'        => 'গর্ভাবস্থা',
                'title_en'        => 'Pregnancy Care',
                'summary_bn'      => 'গর্ভকালীন লক্ষণ, নিয়মিত চেকআপ ও স্ত্রীরোগ বিশেষজ্ঞ নির্বাচন',
                'summary_en'      => 'Prenatal checkups, symptoms & gynecologist guidance',
                'fallback_icon'   => '🤰',
                'specialty_slugs' => ['gynecology', 'gynaecology'],
                'blog_slug'       => 'periods-vs-pregnancy-symptoms',
                'blog_keywords'   => ['গর্ভাবস্থা', 'গর্ভ', 'pregnancy'],
            ],
            [
                'title_bn'        => 'শিশুর জন্ডিস',
                'title_en'        => 'Child Jaundice',
                'summary_bn'      => 'নবজাতক ও শিশুর জন্ডিসের লক্ষণ, যত্ন এবং শিশুরোগ বিশেষজ্ঞ',
                'summary_en'      => 'Newborn & child jaundice symptoms, care & pediatrician finder',
                'fallback_icon'   => '👶',
                'specialty_slugs' => ['pediatrics', 'paediatrics', 'child'],
                'blog_slug'       => 'jaundice-hole-kon-daktar-dekhabo',
                'blog_keywords'   => ['জন্ডিস', 'শিশুর জন্ডিস', 'jaundice'],
            ],
            [
                'title_bn'        => 'সাদা স্রাব',
                'title_en'        => 'White Discharge',
                'summary_bn'      => 'অতিরিক্ত সাদা স্রাব বা সংক্রমণের কারণ ও গাইনী বিশেষজ্ঞের পরামর্শ',
                'summary_en'      => 'Causes, warning signs & gynecology specialist consultation',
                'fallback_icon'   => '🌸',
                'specialty_slugs' => ['gynecology', 'gynaecology'],
                'blog_slug'       => 'sada-srab-hole-kon-daktar-dekhabo',
                'blog_keywords'   => ['সাদা স্রাব', 'স্রাব', 'leucorrhoea'],
            ],
            [
                'title_bn'        => 'চর্ম ও যৌন রোগ',
                'title_en'        => 'Skin & Sexual Health',
                'summary_bn'      => 'ত্বকের অ্যালার্জি, চুলকানি ও যৌন স্বাস্থ্য সমস্যায় সঠিক বিশেষজ্ঞ',
                'summary_en'      => 'Expert dermatology & sexual health care and medical guidance',
                'fallback_icon'   => '🧴',
                'specialty_slugs' => ['dermatology', 'skin-vd'],
                'blog_slug'       => 'jouno-somossar-sthayi-somadhan',
                'blog_keywords'   => ['চর্ম', 'যৌন', 'skin'],
            ],
        ];

        $preferredBlogSlugs = array_column($definitions, 'blog_slug');
        $matchedBlogsBySlug = BlogPost::published()
            ->whereIn('slug', $preferredBlogSlugs)
            ->get(['id', 'slug', 'title'])
            ->keyBy('slug');

        $guides = [];
        foreach ($definitions as $def) {
            $specialty = null;
            foreach ($def['specialty_slugs'] as $sSlug) {
                if ($specBySlug->has($sSlug)) {
                    $specialty = $specBySlug->get($sSlug);
                    break;
                }
            }

            $blogPost = $matchedBlogsBySlug->get($def['blog_slug']);
            if (!$blogPost) {
                $blogPost = BlogPost::published()
                    ->where(function ($q) use ($def) {
                        foreach ($def['blog_keywords'] as $kw) {
                            $q->orWhere('title', 'like', "%{$kw}%");
                        }
                    })
                    ->latest('published_at')
                    ->first(['id', 'slug', 'title']);
            }

            $guides[] = [
                'title_bn'        => $def['title_bn'],
                'title_en'        => $def['title_en'],
                'summary_bn'      => $def['summary_bn'],
                'summary_en'      => $def['summary_en'],
                'icon'            => ($specialty && !empty($specialty->icon)) ? $specialty->icon : $def['fallback_icon'],
                'specialty_slug'  => $specialty?->slug,
                'specialty_bn'    => $specialty ? ($specialty->getTranslation('name', 'bn') ?: $specialty->name) : 'বিশেষজ্ঞ ডাক্তার',
                'specialty_en'    => $specialty ? ($specialty->getTranslation('name', 'en') ?: $specialty->name) : 'Specialist Doctors',
                'blog_slug'       => $blogPost?->slug,
                'blog_search'     => $def['title_bn'],
            ];
        }

        return $guides;
    }
}
