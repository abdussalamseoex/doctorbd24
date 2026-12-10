<?php

namespace App\Services;

use App\Models\Medicine;
use App\Models\MedicineCategory;

/**
 * System-level classifier for:
 * 1. Veterinary vs Human medicine separation (is_veterinary)
 * 2. DGDA Bangladesh OTC vs Prescription Required (rx_required)
 * 3. Fallback Medicine Class (EN + BN) so Medicine Class is never blank
 */
class DgdaMedicineClassifierService
{
    /**
     * Detect whether a medicine is a Veterinary (animal/poultry/livestock/aqua) product.
     */
    public function isVeterinary(
        ?string $brandName,
        ?string $dosageForm,
        ?string $genericName,
        ?string $companyName,
        ?string $packSize = null
    ): bool {
        $brand = mb_strtolower(trim((string) $brandName));
        $form = mb_strtolower(trim((string) $dosageForm));
        $generic = mb_strtolower(trim((string) $genericName));
        $company = mb_strtolower(trim((string) $companyName));
        $pack = mb_strtolower(trim((string) $packSize));

        // 1. Definitive Veterinary Dosage Forms
        if (preg_match('/\b(bolus|premix|vet|veterinary|pour[\s-]?on|drench|intramammary|poultry|cattle|aqua|feed\s+additive|water\s+soluble\s+powder)\b/i', $form)) {
            return true;
        }

        // 2. Veterinary-only Companies / Divisions
        if (preg_match('/\b(veterinary|agrovet|animal\s+health|animal\s+vaccine|livestock|poultry|vet\s+care|vet\s+pharma)\b/i', $company)) {
            return true;
        }

        // 3. Brand names clearly tagged as Vet (e.g., "E-Vet", "Oxyvet", "Enrovet", "Renamycin Vet", "Vet-...")
        if (preg_match('/(\bvet\b|\(vet\)|[\s\-]vet\b|^vet[\s\-]|veterinary|agrovet|poultry|cattle|livestock|aqua\s*care|bolus)/i', $brand)) {
            return true;
        }
        if (preg_match('/[a-z]{3,}vet\b/i', $brand) && !preg_match('/\b(velvet|rivet|covet|duvet|civet|privet|olivet)\b/i', $brand)) {
            return true;
        }

        // 4. Veterinary-exclusive active ingredients / molecules
        $vetGenerics = [
            'enrofloxacin', 'tylosin', 'flumequine', 'oxyclozanide', 'triclabendazole',
            'nitroxynil', 'diminazene', 'closantel', 'rafoxanide', 'amprolium',
            'florfenicol', 'tiamulin', 'tilmicosin', 'apramycin', 'buparvaquone',
            'tetramisole', 'fenbendazole', 'oxfendazole', 'febantel', 'cypermethrin',
            'deltamethrin', 'amitraz', 'monensin', 'salinomycin', 'maduramicin',
            'robenidine', 'toltrazuril', 'diclazuril', 'sulphaquinoxaline', 'sulfadimidine',
            'sulphadimidine', 'sulphadiazine', 'sulphamethazine', 'colistin sulphate',
            'colistin sulfate', 'doxycycline hyclate + tylosin', 'oxytetracycline hydrochloride',
            'chlortetracycline', 'neomycin + oxytetracycline', 'povidone iodine vet',
            'ciprofloxacin vet', 'ivermectin bolus', 'albendazole bolus', 'levamisole',
        ];
        foreach ($vetGenerics as $vg) {
            if (str_contains($generic, $vg)) {
                return true;
            }
        }

        // 5. Pack sizes clearly for livestock/poultry (e.g. "1 kg", "5 kg", "500 gm sachet" for oral powder/solution)
        if ($pack !== '' && preg_match('/\b(\d+\s*kg|500\s*gm|1000\s*gm|1\s*litre|5\s*litre|1000\s*ml)\b/i', $pack)
            && !preg_match('/(infusion|saline|dextrose|normal\s+saline|hartmann|ringer|dialysis|antiseptic|hand\s+rub)/i', $generic . ' ' . $form . ' ' . $brand)) {
            return true;
        }

        return false;
    }

    /**
     * Classify rx_required strictly according to Bangladesh DGDA OTC policy.
     * Safety-first: Prescription Required (true) by default for Allopathic unless explicitly on the DGDA OTC whitelist
     * and in a safe non-injectable dosage form.
     */
    public function classifyRxRequired(
        ?string $categorySlug,
        ?string $genericName,
        ?string $dosageForm,
        ?string $therapeuticClass = null
    ): bool {
        $cat = mb_strtolower(trim((string) $categorySlug));
        $gen = mb_strtolower(trim((string) $genericName));
        $form = mb_strtolower(trim((string) $dosageForm));
        $cls = mb_strtolower(trim((string) $therapeuticClass));

        // Traditional categories (Homoeopathic, Herbal, Ayurvedic, Unani) are non-Rx in DGDA register
        if (in_array($cat, ['homoeopathic-biochemic', 'herbal', 'ayurvedic', 'unani'], true)) {
            return false;
        }

        // 1. ALWAYS Rx (Prescription Required): Injectables, Infusions, Inhalers, Nebulizers, Ophthalmic steroids/antibiotics
        if (preg_match('/\b(injection|infusion|iv\b|im\b|sc\b|vial|ampoule|inhaler|nebulizer|dpi|rotacap|prefilled|syringe|implant|patch)\b/i', $form)) {
            return true;
        }

        // 2. ALWAYS Rx: Antibiotics, Antidiabetics, Antihypertensives, Statins, Cardiac, Psychotropics, Steroids, PPIs, Hormones, Rx Analgesics
        $strictRxPatterns = [
            // Antibiotics & antimicrobials
            'ciprofloxacin', 'levofloxacin', 'moxifloxacin', 'ofloxacin', 'sparfloxacin', 'gatifloxacin', 'gemifloxacin', 'norfloxacin', 'lomefloxacin',
            'azithromycin', 'clarithromycin', 'erythromycin', 'roxithromycin',
            'amoxicillin', 'ampicillin', 'flucloxacillin', 'cloxacillin', 'penicillin', 'clavulanic',
            'cefixime', 'cefuroxime', 'ceftriaxone', 'cephradine', 'cephalexin', 'cefpodoxime', 'cefaclor', 'cefepime', 'ceftazidime', 'cefotaxime', 'cefadroxil',
            'doxycycline', 'tetracycline', 'minocycline', 'linezolid', 'meropenem', 'imipenem', 'vancomycin', 'gentamicin', 'amikacin', 'clindamycin',
            'metronidazole', 'ornidazole', 'secnidazole', 'tinidazole', 'nitazoxanide', 'rifaximin', 'nitrofurantoin', 'co-trimoxazole', 'sulfamethoxazole', 'trimethoprim',
            'fluconazole', 'itraconazole', 'voriconazole', 'ketoconazole', 'terbinafine', 'acyclovir', 'valacyclovir', 'oseltamivir', 'remdesivir', 'rifampicin', 'isoniazid', 'ethambutol', 'pyrazinamide',
            // Antidiabetics (NEVER OTC!)
            'metformin', 'glimepiride', 'gliclazide', 'glibenclamide', 'glipizide', 'sitagliptin', 'vildagliptin', 'linagliptin', 'saxagliptin',
            'empagliflozin', 'dapagliflozin', 'canagliflozin', 'pioglitazone', 'rosiglitazone', 'repaglinide', 'acarbose', 'voglibose', 'insulin', 'semaglutide', 'liraglutide',
            // PPIs & Prescription GI
            'omeprazole', 'esomeprazole', 'pantoprazole', 'rabeprazole', 'lansoprazole', 'dexlansoprazole', 'vonoprazan', 'domperidone', 'ondansetron', 'palonosetron', 'tiemonium', 'drotaverine',
            // Cardiovascular & Antihypertensives & Statins
            'losartan', 'olmesartan', 'telmisartan', 'valsartan', 'irbesartan', 'candesartan', 'amlodipine', 'nifedipine', 'cilnidipine',
            'bisoprolol', 'atenolol', 'metoprolol', 'carvedilol', 'nebivolol', 'propranolol', 'ramipril', 'enalapril', 'lisinopril', 'perindopril',
            'atorvastatin', 'rosuvastatin', 'simvastatin', 'pitavastatin', 'fenofibrate', 'ezetimibe', 'clopidogrel', 'prasugrel', 'ticagrelor', 'warfarin', 'rivaroxaban', 'apixaban', 'digoxin', 'amiodarone', 'furosemide', 'spironolactone', 'hydrochlorothiazide', 'indapamide', 'nitroglycerin', 'isosorbide', 'trimetazidine',
            // CNS / Sedatives / Antidepressants / Anticonvulsants
            'clonazepam', 'alprazolam', 'bromazepam', 'diazepam', 'lorazepam', 'midazolam', 'zolpidem', 'eszopiclone', 'zopiclone',
            'sertraline', 'escitalopram', 'fluoxetine', 'paroxetine', 'amitriptyline', 'flupentixol', 'melitracen', 'duloxetine', 'venlafaxine', 'mirtazapine',
            'pregabalin', 'gabapentin', 'carbamazepine', 'oxcarbazepine', 'valproate', 'valproic', 'phenytoin', 'levetiracetam', 'topiramate', 'lamotrigine',
            'risperidone', 'olanzapine', 'quetiapine', 'haloperidol', 'aripiprazole', 'donepezil', 'memantine', 'levodopa',
            // Steroids & Hormones
            'prednisolone', 'dexamethasone', 'betamethasone', 'hydrocortisone', 'methylprednisolone', 'deflazacort', 'fluticasone', 'budesonide', 'mometasone', 'clobetasol',
            'levothyroxine', 'carbimazole', 'methimazole', 'progesterone', 'estradiol', 'ethinylestradiol', 'testosterone', 'letrozole', 'clomiphene', 'misoprostol', 'mifepristone',
            // Prescription Painkillers / NSAIDs / Migraine / Muscle relaxants
            'tramadol', 'morphine', 'pethidine', 'fentanyl', 'tapentadol', 'ketorolac', 'etoricoxib', 'celecoxib', 'diclofenac', 'aceclofenac', 'naproxen', 'indomethacin', 'piroxicam', 'meloxicam', 'mefenamic', 'tolfenamic', 'dexibuprofen', 'sumatriptan', 'rizatriptan', 'zolmitriptan', 'baclofen', 'tizanidine', 'eperisone', 'tolperisone', 'thiocolchicoside', 'colchicine', 'allopurinol', 'febuxostat',
            // Respiratory / Urology / Oncology
            'montelukast', 'salbutamol', 'salmeterol', 'formoterol', 'tiotropium', 'doxofylline', 'theophylline', 'aminophylline',
            'tamsulosin', 'silodosin', 'finasteride', 'dutasteride', 'sildenafil', 'tadalafil', 'methotrexate', 'azathioprine', 'cyclosporine', 'mycophenolate', 'hydroxychloroquine', 'chloroquine',
        ];
        foreach ($strictRxPatterns as $rx) {
            if (str_contains($gen, $rx)) {
                return true;
            }
        }
        if (preg_match('/\b(antibiotic|antidiabetic|antihypertensive|statin|steroid|proton pump|benzodiazepine|antidepressant|anticonvulsant|antipsychotic|anticoagulant|chemotherapy|oncology)\b/i', $cls)) {
            return true;
        }

        // 3. Official Bangladesh DGDA OTC Whitelist (oral/topical/suppository only)
        $dgdaOtcWhitelist = [
            'paracetamol',
            'acetaminophen',
            'oral rehydration',
            'ors',
            'oral saline',
            'aluminium hydroxide',
            'aluminum hydroxide',
            'magnesium hydroxide',
            'magaldrate',
            'simethicone',
            'sodium alginate',
            'calcium carbonate',
            'cholecalciferol',
            'vitamin d',
            'vitamin c',
            'ascorbic acid',
            'vitamin b',
            'vitamin e',
            'vitamin a',
            'multivitamin',
            'zinc',
            'folic acid',
            'ferrous',
            'iron',
            'carbonyl iron',
            'cetirizine',
            'loratadine',
            'fexofenadine',
            'chlorpheniramine',
            'albendazole',
            'mebendazole',
            'pyrantel',
            'lactulose',
            'glycerin',
            'glycerol',
            'liquid paraffin',
            'ispaghula',
            'psyllium',
            'bisacodyl',
            'povidone iodine',
            'povidone-iodine',
            'chlorhexidine',
            'cetrimide',
            'benzyl benzoate',
            'permethrin',
            'calamine',
            'menthol',
            'camphor',
            'methyl salicylate',
            'clotrimazole',
            'miconazole',
            'nystatin',
            'sodium chloride',
            'carboxymethylcellulose',
            'hypromellose',
            'dextromethorphan',
            'guaifenesin',
            'ambroxol',
            'bromhexine',
            'aspirin',
            'ibuprofen',
        ];

        foreach ($dgdaOtcWhitelist as $otc) {
            if (str_contains($gen, $otc)) {
                // Topical clotrimazole/miconazole/salicylate/povidone only; oral paracetamol/vitamins/antihistamines/antacids
                if (in_array($otc, ['clotrimazole', 'miconazole', 'permethrin', 'calamine', 'povidone iodine', 'povidone-iodine', 'chlorhexidine'], true)) {
                    if (!preg_match('/(cream|ointment|gel|lotion|solution|powder|shampoo|mouthwash|soap|spray|drop)/i', $form)) {
                        return true;
                    }
                }
                return false;
            }
        }

        // Default safety rule for Allopathic: Prescription Required
        return true;
    }

    /**
     * Infer Medicine Class (EN + BN) automatically from generic name or category when therapeutic_class is blank.
     * Guarantees the Medicine Class section is NEVER empty on any medicine page.
     *
     * @return array{en: string, bn: string}
     */
    public function inferMedicineClass(Medicine $medicine): array
    {
        $g = $medicine->generic;
        $enExplicit = trim((string) ($medicine->therapeutic_class ?: $g?->therapeutic_class));
        $bnExplicit = trim((string) ($g?->medicine_class_bn));

        if ($enExplicit !== '' && $bnExplicit !== '') {
            return ['en' => $enExplicit, 'bn' => $bnExplicit];
        }

        $gen = mb_strtolower(trim((string) ($g?->name ?: $medicine->generic_base_name ?: $medicine->generic_name_raw)));
        $catSlug = mb_strtolower((string) ($medicine->category?->slug));

        $rules = [
            ['/(paracetamol|acetaminophen)/i', 'Analgesic & Antipyretic (Pain Reliever & Fever Reducer)', 'ব্যথানাশক ও জ্বর কমানোর ওষুধ (অ্যানালজেসিক ও অ্যান্টিপাইরেটিক)'],
            ['/(ciprofloxacin|levofloxacin|moxifloxacin|ofloxacin|sparfloxacin|gatifloxacin|norfloxacin)/i', 'Fluoroquinolone Antibiotic', 'ফ্লুরোকুইনোলোন গ্রুপের অ্যান্টিবায়োটিক'],
            ['/(azithromycin|clarithromycin|erythromycin|roxithromycin)/i', 'Macrolide Antibiotic', 'ম্যাক্রোলাইড গ্রুপের অ্যান্টিবায়োটিক'],
            ['/(cefixime|cefuroxime|ceftriaxone|cephradine|cephalexin|cefpodoxime|cefaclor|cefepime|ceftazidime|cefotaxime|cefadroxil)/i', 'Cephalosporin Antibiotic', 'সেফালোস্পোরিন গ্রুপের অ্যান্টিবায়োটিক'],
            ['/(amoxicillin|ampicillin|flucloxacillin|cloxacillin|penicillin)/i', 'Penicillin Antibiotic', 'পেনিসিলিন গ্রুপের অ্যান্টিবায়োটিক'],
            ['/(doxycycline|tetracycline|minocycline)/i', 'Tetracycline Antibiotic', 'টেট্রাসাইক্লিন গ্রুপের অ্যান্টিবায়োটিক'],
            ['/(metronidazole|ornidazole|secnidazole|tinidazole)/i', 'Nitroimidazole Antimicrobial (Antiprotozoal & Antibacterial)', 'নাইট্রোইমিডাজল অ্যান্টিমাইক্রোবিয়াল (অ্যান্টিপ্রোটোজোয়াল ও অ্যান্টিব্যাকটেরিয়াল)'],
            ['/(meropenem|imipenem|doripenem|ertapenem)/i', 'Carbapenem Antibiotic', 'কার্বাপেনেম গ্রুপের অ্যান্টিবায়োটিক'],
            ['/(omeprazole|esomeprazole|pantoprazole|rabeprazole|lansoprazole|dexlansoprazole)/i', 'Proton Pump Inhibitor (PPI — Stomach Acid Reducer)', 'প্রোটন পাম্প ইনহিবিটর (পাকস্থলীর অ্যাসিড কমানোর ওষুধ)'],
            ['/(famotidine|ranitidine|nizatidine)/i', 'H2 Receptor Blocker (Acid Reducer)', 'এইচ-২ রিসেপ্টর ব্লকার (অ্যাসিড কমানোর ওষুধ)'],
            ['/(aluminium hydroxide|magnesium hydroxide|magaldrate|simethicone|sodium alginate)/i', 'Antacid & Anti-Flatulent', 'অ্যান্টাসিড ও গ্যাস কমানোর ওষুধ'],
            ['/(metformin)/i', 'Biguanide Oral Antidiabetic (Blood Sugar Lowering Medicine)', 'বাইগুয়ানাইড গ্রুপের ডায়াবেটিসের ওষুধ (রক্তে শর্করা নিয়ন্ত্রক)'],
            ['/(glimepiride|gliclazide|glibenclamide|glipizide)/i', 'Sulfonylurea Oral Antidiabetic', 'সালফোনাইলইউরিয়া গ্রুপের ডায়াবেটিসের ওষুধ'],
            ['/(sitagliptin|vildagliptin|linagliptin|saxagliptin)/i', 'DPP-4 Inhibitor Oral Antidiabetic', 'ডিপিপি-৪ ইনহিবিটর ডায়াবেটিসের ওষুধ'],
            ['/(empagliflozin|dapagliflozin|canagliflozin)/i', 'SGLT2 Inhibitor Oral Antidiabetic', 'এসজিএলটি-২ ইনহিবিটর ডায়াবেটিসের ওষুধ'],
            ['/(insulin)/i', 'Insulin (Injectable Antidiabetic Hormone)', 'ইনসুলিন (ডায়াবেটিস নিয়ন্ত্রণের হরমোন)'],
            ['/(atorvastatin|rosuvastatin|simvastatin|pitavastatin)/i', 'Statin (Cholesterol & Lipid-Lowering Medicine)', 'স্ট্যাটিন (কোলেস্টেরল কমানোর ওষুধ)'],
            ['/(losartan|olmesartan|telmisartan|valsartan|irbesartan|candesartan)/i', 'Angiotensin Receptor Blocker (ARB — Blood Pressure Medicine)', 'অ্যানজিওটেনসিন রিসেপ্টর ব্লকার (উচ্চ রক্তচাপ নিয়ন্ত্রণের ওষুধ)'],
            ['/(amlodipine|nifedipine|cilnidipine)/i', 'Calcium Channel Blocker (Blood Pressure Medicine)', 'ক্যালসিয়াম চ্যানেল ব্লকার (উচ্চ রক্তচাপ নিয়ন্ত্রণের ওষুধ)'],
            ['/(bisoprolol|atenolol|metoprolol|carvedilol|nebivolol|propranolol)/i', 'Beta-Blocker (Heart & Blood Pressure Medicine)', 'বিটা-ব্লকার (হৃদরোগ ও উচ্চ রক্তচাপের ওষুধ)'],
            ['/(ramipril|enalapril|lisinopril|perindopril)/i', 'ACE Inhibitor (Blood Pressure & Heart Medicine)', 'এসিই ইনহিবিটর (রক্তচাপ ও হৃদরোগের ওষুধ)'],
            ['/(clopidogrel|aspirin|prasugrel|ticagrelor)/i', 'Antiplatelet (Blood Thinner)', 'অ্যান্টিপ্লেটলেট (রক্ত পাতলা করার ওষুধ)'],
            ['/(montelukast)/i', 'Leukotriene Receptor Antagonist (Asthma & Allergy Medicine)', 'লিউকোট্রিন রিসেপ্টর অ্যান্টাগনিস্ট (অ্যাজমা ও অ্যালার্জির ওষুধ)'],
            ['/(fexofenadine|cetirizine|levocetirizine|loratadine|desloratadine|rupatadine|bilastine|chlorpheniramine|ketotifen)/i', 'Antihistamine (Allergy Relief Medicine)', 'অ্যান্টিহিস্টামিন (অ্যালার্জি ও সর্দির ওষুধ)'],
            ['/(salbutamol|salmeterol|formoterol|doxofylline|theophylline|tiotropium)/i', 'Bronchodilator (Airway Opening Medicine)', 'ব্রঙ্কোডাইলেটর (শ্বাসকষ্ট ও অ্যাজমার ওষুধ)'],
            ['/(diclofenac|naproxen|aceclofenac|ketorolac|ibuprofen|dexibuprofen|etoricoxib|celecoxib|indomethacin|mefenamic|tolfenamic)/i', 'NSAID (Non-Steroidal Anti-Inflammatory Pain Reliever)', 'নন-স্টেরয়ডাল ব্যথানাশক ও প্রদাহনাশক ওষুধ (NSAID)'],
            ['/(calcium|cholecalciferol|vitamin|folic acid|iron|ferrous|zinc|multivitamin)/i', 'Vitamin & Mineral Supplement', 'ভিটামিন ও মিনারেল সাপ্লিমেন্ট'],
            ['/(fluconazole|itraconazole|voriconazole|ketoconazole|clotrimazole|miconazole|terbinafine|nystatin)/i', 'Antifungal Medicine', 'অ্যান্টিফাঙ্গাল (ছত্রাকনাশক ওষুধ)'],
            ['/(albendazole|mebendazole|pyrantel|ivermectin)/i', 'Anthelmintic (Anti-Worm Medicine)', 'কৃমিনাশক ওষুধ (অ্যান্থেলমিনটিক)'],
            ['/(domperidone|ondansetron|palonosetron|metoclopramide)/i', 'Antiemetic (Nausea & Vomiting Relief Medicine)', 'বমি ও বমিভাব কমানোর ওষুধ (অ্যান্টিইমেটিক)'],
            ['/(clonazepam|alprazolam|bromazepam|diazepam|lorazepam|midazolam)/i', 'Benzodiazepine (Sedative & Anti-Anxiety Medicine)', 'বেনজোডায়াজেপিন (উদ্বেগ ও ঘুমের প্রেসক্রিপশন ওষুধ)'],
            ['/(pregabalin|gabapentin|carbamazepine|valproate|phenytoin|levetiracetam)/i', 'Anticonvulsant / Neuropathic Pain Medicine', 'খিঁচুনি ও স্নায়ুজনিত ব্যথার ওষুধ'],
            ['/(prednisolone|dexamethasone|betamethasone|hydrocortisone|methylprednisolone|deflazacort|fluticasone|budesonide|mometasone|clobetasol)/i', 'Corticosteroid (Anti-Inflammatory Steroid)', 'কর্টিকোস্টেরয়েড (প্রদাহনাশক স্টেরয়েড ওষুধ)'],
            ['/(sertraline|escitalopram|fluoxetine|amitriptyline|duloxetine|venlafaxine)/i', 'Antidepressant', 'অ্যান্টিডিপ্রেসেন্ট (বিষণ্ণতা ও মানসিক স্বাস্থ্যের ওষুধ)'],
            ['/(tamsulosin|silodosin|finasteride|dutasteride)/i', 'Urological Medicine (Prostate & Urinary Support)', 'ইউরোলজিক্যাল ওষুধ (প্রোস্টেট ও প্রস্রাবের সমস্যার ওষুধ)'],
            ['/(lactulose|bisacodyl|ispaghula|psyllium|glycerin)/i', 'Laxative (Constipation Relief)', 'কোষ্ঠকাঠিন্য নিরাময়ের ওষুধ (ল্যাক্সেটিভ)'],
            ['/(tiemonium|drotaverine|hyoscine)/i', 'Antispasmodic (Abdominal Cramp Relief)', 'অ্যান্টিস্পাজমোডিক (পেটব্যথা ও খিঁচুনি কমানোর ওষুধ)'],
        ];

        $inferredEn = null;
        $inferredBn = null;
        foreach ($rules as [$pattern, $en, $bn]) {
            if (preg_match($pattern, $gen)) {
                $inferredEn = $en;
                $inferredBn = $bn;
                break;
            }
        }

        if (!$inferredEn) {
            if ($medicine->is_veterinary) {
                $inferredEn = 'Veterinary Medicine (DGDA Registered)';
                $inferredBn = 'পশুচিকিৎসা ওষুধ (ডিজিডিএ নিবন্ধিত ভেটেরিনারি প্রোডাক্ট)';
            } else {
                [$inferredEn, $inferredBn] = match ($catSlug) {
                    'homoeopathic-biochemic' => ['Homoeopathic & Biochemic Preparation', 'হোমিওপ্যাথিক ও বায়োকেমিক ওষুধ'],
                    'herbal' => ['Herbal Medicine (DGDA Registered)', 'হার্বাল ওষুধ (ডিজিডিএ নিবন্ধিত)'],
                    'ayurvedic' => ['Ayurvedic Medicine (DGDA Registered)', 'আয়ুর্বেদিক ওষুধ (ডিজিডিএ নিবন্ধিত)'],
                    'unani' => ['Unani Medicine (DGDA Registered)', 'ইউনানি ওষুধ (ডিজিডিএ নিবন্ধিত)'],
                    default => ['Allopathic Pharmaceutical Formulation (DGDA Registered)', 'অ্যালোপ্যাথিক ফার্মাসিউটিক্যাল ওষুধ (ডিজিডিএ নিবন্ধিত)'],
                };
            }
        }

        return [
            'en' => $enExplicit !== '' ? $enExplicit : $inferredEn,
            'bn' => $bnExplicit !== '' ? $bnExplicit : $inferredBn,
        ];
    }
}
