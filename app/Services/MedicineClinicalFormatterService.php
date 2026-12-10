<?php

namespace App\Services;

use App\Models\Medicine;

/**
 * Adapts Generic-level Dosage Guide and Quick Tips to the exact Medicine variant
 * (strength, dosage form, XR/ER/SR/CR vs immediate-release, liquid vs solid)
 * so e.g. a 250 mg regular tablet NEVER displays 500 mg-only dosage or XR/ER swallow tips.
 */
class MedicineClinicalFormatterService
{
    public function isExtendedRelease(Medicine $medicine): bool
    {
        $hay = trim(($medicine->brand_name ?? '') . ' ' . ($medicine->dosage_form ?? '') . ' ' . ($medicine->strength ?? ''));
        return (bool) preg_match('/\b(XR|ER|SR|CR|MR|DR|Extend|Extended[\s-]?Release|Sustained[\s-]?Release|Controlled[\s-]?Release|Modified[\s-]?Release)\b/i', $hay);
    }

    public function isLiquidOrSuspension(Medicine $medicine): bool
    {
        return (bool) preg_match('/\b(syrup|suspension|drop|drops|solution|elixir|liquid|emulsion)\b/i', (string) $medicine->dosage_form);
    }

    public function isInjectable(Medicine $medicine): bool
    {
        return (bool) preg_match('/\b(injection|infusion|iv\b|im\b|vial|ampoule)\b/i', (string) $medicine->dosage_form);
    }

    public function isTopicalOrDrop(Medicine $medicine): bool
    {
        return (bool) preg_match('/\b(cream|ointment|gel|lotion|shampoo|spray|balm|paste|eye\s*drop|ear\s*drop|nasal\s*drop|mouthwash|inhaler)\b/i', (string) $medicine->dosage_form);
    }

    /**
     * Format Dosage Guide tailored to THIS exact medicine's strength & dosage form.
     */
    public function formatDosage(Medicine $medicine, ?string $rawDosage, bool $isBn): ?string
    {
        $raw = trim((string) $rawDosage);
        if ($raw === '') {
            return null;
        }

        $isXr = $this->isExtendedRelease($medicine);
        $isLiquid = $this->isLiquidOrSuspension($medicine);
        $isInj = $this->isInjectable($medicine);
        $isTopical = $this->isTopicalOrDrop($medicine);

        $lines = preg_split('/\r\n|\r|\n/', $raw);
        $kept = [];

        foreach ($lines as $line) {
            $trim = trim($line);
            if ($trim === '') {
                continue;
            }

            // Rule 1: XR / ER / SR tips ONLY on XR/ER/SR medicines
            if (!$isXr && preg_match('/(XR\/ER|XR|ER\b|Extended[\s-]?release|Sustained[\s-]?release|এক্সটেন্ডেড রিলিজ|সাসটেইনড রিলিজ)/iu', $trim)) {
                continue;
            }

            // Rule 2: Oral suspension / syrup dropper lines ONLY on liquid/suspension/drops
            if (!$isLiquid && preg_match('/(oral suspension|measuring dropper|suspension doses|সাসপেনশনের মাত্রা|মাপার চামচ|ড্রপার)/iu', $trim)) {
                continue;
            }

            // Rule 3: Swallow tablet/capsule lines NOT shown on injectables, creams, or eye/ear drops
            if (($isInj || $isTopical) && preg_match('/(swallow the (tablet|capsule)|do not crush|আস্ত গিলে|ক্যাপসুলটি|ট্যাবলেটটি)/iu', $trim)) {
                continue;
            }

            // Rule 4: Filter lines that prescribe a conflicting single adult strength when current medicine has a smaller specific strength (e.g. 250 mg page showing "500 mg once daily")
            if ($this->hasConflictingFixedStrength($medicine, $trim)) {
                continue;
            }

            $kept[] = $trim;
        }

        // Build clean variant-specific opening context line
        $dict = app(MedicineBanglaDictionaryService::class);
        $brandDisp = $isBn ? $dict->brand($medicine) : $medicine->brand_name;
        $formDisp = $isBn ? $dict->dosageForm($medicine) : ($medicine->dosage_form ?: 'Medicine');
        $strDisp = $isBn ? $dict->formatStrengthBangla($medicine->strength) : trim((string) $medicine->strength);
        $variantLabel = trim($brandDisp . ($strDisp !== '' ? ' ' . $strDisp : '') . ($formDisp !== '' ? ' ' . $formDisp : ''));

        if ($isBn) {
            $header = "বর্তমান ওষুধ ({$variantLabel}): সাধারণত রোগের ধরন, বয়স ও মাত্রা (" . ($strDisp ?: $formDisp) . ") অনুযায়ী চিকিৎসক সঠিক ডোজ নির্ধারণ করেন।";
            if ($isXr) {
                $header .= "\nএটি একটি এক্সটেন্ডেড/সাসটেইনড রিলিজ (XR/ER/SR) ফর্ম — আস্ত গিলে খেতে হয়, ভাঙা বা চিবানো যাবে না।";
            } elseif ($isInj) {
                $header .= "\nএটি ইনজেকশন ফর্ম — কেবল প্রশিক্ষিত চিকিৎসক বা নার্সের মাধ্যমে প্রয়োগ করতে হয়।";
            } elseif ($isTopical) {
                $header .= "\nএটি বাহ্যিক/নির্দিষ্ট স্থানে ব্যবহারের ফর্ম — মুখে খাওয়ার জন্য নয়।";
            }
            $footer = 'নিজের মতো করে মাত্রা পরিবর্তন করবেন না — সবসময় ডাক্তারের পরামর্শ অনুযায়ী সেবন করুন।';
        } else {
            $header = "Current preparation ({$variantLabel}): Usually, the exact dose depends on your condition, age, and this specific strength (" . ($strDisp ?: $formDisp) . ').';
            if ($isXr) {
                $header .= "\nThis is an extended/sustained-release (XR/ER/SR) preparation — swallow whole without crushing, splitting, or chewing.";
            } elseif ($isInj) {
                $header .= "\nThis is an injectable preparation — it must only be administered by a qualified healthcare professional.";
            } elseif ($isTopical) {
                $header .= "\nThis preparation is for external/local use only — do not swallow.";
            }
            $footer = 'Always take strictly as directed by a registered doctor.';
        }

        // Avoid duplicate footer if already present
        $body = implode("\n", $kept);
        $hasDoctorLine = $isBn
            ? str_contains($body, 'ডাক্তারের পরামর্শ অনুযায়ী সেবন করুন')
            : (stripos($body, 'registered doctor') !== false || stripos($body, 'directed by a doctor') !== false);

        $parts = array_filter([$header, $body, $hasDoctorLine ? null : $footer]);
        return implode("\n\n", $parts);
    }

    /**
     * Format Quick Tips tailored to THIS exact medicine's strength & dosage form.
     */
    public function formatQuickTips(Medicine $medicine, ?string $rawTips, bool $isBn): ?string
    {
        $raw = trim((string) $rawTips);
        if ($raw === '') {
            return null;
        }

        $isXr = $this->isExtendedRelease($medicine);
        $isLiquid = $this->isLiquidOrSuspension($medicine);
        $isInj = $this->isInjectable($medicine);
        $isTopical = $this->isTopicalOrDrop($medicine);

        $lines = preg_split('/\r\n|\r|\n/', $raw);
        $kept = [];

        foreach ($lines as $line) {
            $trim = trim($line);
            if ($trim === '') {
                continue;
            }

            // XR/ER tips ONLY on XR/ER/SR/CR medicines
            if (!$isXr && preg_match('/(XR\/ER|XR|ER\b|SR\b|Extended[\s-]?release|এক্সটেন্ডেড রিলিজ)/iu', $trim)) {
                continue;
            }

            // Liquid/Syrup/Dropper tips ONLY on liquid forms
            if (!$isLiquid && preg_match('/(shake oral suspension|measuring dropper|household spoon|শিশুদের সিরাপ|মাপার চামচ|ড্রপার|ভালোভাবে ঝাঁকিয়ে)/iu', $trim)) {
                continue;
            }

            // Swallow whole / capsule / tablet tips NOT on injectables, drops, creams, syrups
            if (($isInj || $isTopical || $isLiquid) && preg_match('/(swallow whole|do not chew|ক্যাপসুল আস্ত গিলে|ট্যাবলেট.*গিলে)/iu', $trim)) {
                continue;
            }

            $kept[] = $trim;
        }

        // Append form-specific helpful tip if relevant
        if ($isXr) {
            $xrTip = $isBn
                ? '• এটি XR/ER ফর্ম — ট্যাবলেট ভাঙবেন না বা চিবাবেন না, পানি দিয়ে আস্ত গিলে খান।'
                : '• This is an XR/ER tablet — swallow whole with water; do not crush or chew.';
            if (!str_contains(implode("\n", $kept), 'XR/ER')) {
                array_unshift($kept, $xrTip);
            }
        } elseif ($isLiquid) {
            $liqTip = $isBn
                ? '• প্রতিবার ব্যবহারের আগে বোতল ভালোভাবে ঝাঁকিয়ে নিন এবং নির্দিষ্ট মাপার চামচ/ড্রপার ব্যবহার করুন।'
                : '• Shake the bottle well before each dose and use the provided measuring cup or dropper.';
            if (!preg_match('/(shake|ঝাঁকিয়ে)/iu', implode("\n", $kept))) {
                $kept[] = $liqTip;
            }
        }

        return !empty($kept) ? implode("\n", $kept) : null;
    }

    /**
     * Check if a dosage line hardcodes a conflicting specific mg strength that doesn't match this medicine's strength.
     * Example: Medicine is "250 mg", line says "500 mg once daily" (without mentioning 250 mg or a range containing 250).
     */
    protected function hasConflictingFixedStrength(Medicine $medicine, string $line): bool
    {
        $medStr = trim((string) $medicine->strength);
        if (!preg_match('/^(\d+(?:\.\d+)?)\s*(mg|mcg|gm|g)\b/i', $medStr, $mm)) {
            return false;
        }
        $medNum = (float) $mm[1];
        $medUnit = strtolower($mm[2]);

        // Extract all numeric strengths mentioned in the line (convert Bangla digits first)
        $latinLine = strtr($line, ['০'=>'0','১'=>'1','২'=>'2','৩'=>'3','৪'=>'4','৫'=>'5','৬'=>'6','৭'=>'7','৮'=>'8','৯'=>'9']);
        if (!preg_match_all('/(\d+(?:,\d{3})*(?:\.\d+)?)\s*(mg|mcg|gm|g|মি\.গ্রা\.|মাইক্রোগ্রাম|গ্রাম)/iu', $latinLine, $matches, PREG_SET_ORDER)) {
            return false;
        }

        $unitMap = ['মি.গ্রা.' => 'mg', 'মাইক্রোগ্রাম' => 'mcg', 'গ্রাম' => 'gm'];
        $sameUnitNums = [];
        foreach ($matches as $m) {
            $num = (float) str_replace(',', '', $m[1]);
            $u = strtolower($unitMap[$m[2]] ?? $m[2]);
            if ($u === $medUnit) {
                $sameUnitNums[] = $num;
            }
        }

        if (empty($sameUnitNums)) {
            return false;
        }

        // Strict strength match (Fix #8): if this line mentions ANY different fixed strength (e.g. 500 mg on a 250 mg page),
        // exclude it so a 250 mg page NEVER displays 500 mg dosing instructions.
        foreach ($sameUnitNums as $num) {
            if (abs($num - $medNum) > 0.001) {
                return true;
            }
        }

        return false;
    }
}
