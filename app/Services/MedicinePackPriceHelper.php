<?php

namespace App\Services;

/**
 * Calculates total pack price from DGDA unit_price and pack_size string.
 * Example:
 *  - unit_price = 1.28, pack_size = "10 x 10 in Blister Pack" => units = 100, pack_total = 128.00
 *  - unit_price = 82.00, pack_size = "100 ml in Bottle" (Syrup) => units = 1, pack_total = 82.00
 */
class MedicinePackPriceHelper
{
    /**
     * Parse total countable units inside a pack from a DGDA pack_size string.
     * Returns ['units' => int, 'pack_total' => ?float, 'is_multi_unit' => bool].
     */
    public static function calculate(?string $packSize, ?float $unitPrice, ?string $dosageForm = null): array
    {
        $units = self::extractPackUnits($packSize, $dosageForm);
        $packTotal = ($unitPrice !== null && $unitPrice > 0)
            ? round($unitPrice * $units, 2)
            : null;

        return [
            'units' => $units,
            'pack_total' => $packTotal,
            'is_multi_unit' => $units > 1,
        ];
    }

    public static function extractPackUnits(?string $packSize, ?string $dosageForm = null): int
    {
        $ps = trim((string) $packSize);
        $form = mb_strtolower(trim((string) $dosageForm));

        if ($ps === '') {
            return 1;
        }

        // 1. Explicit multiplication format: "10 x 10", "3 x 10 in Blister Pack", "5 x 2", "1 x 10", "50 x 1 Vial"
        if (preg_match('/(\d+)\s*[xX×]\s*(\d+)/', $ps, $m)) {
            $a = (int) $m[1];
            $b = (int) $m[2];
            $product = $a * $b;
            if ($product >= 1 && $product <= 10000) {
                return $product;
            }
        }

        // 2. Liquid/semi-solid containers (ml, gm, g, mg, bottle, tube) => DGDA unit_price is per bottle/tube (1 unit)
        if (preg_match('/\b\d+(?:\.\d+)?\s*(ml|l|gm|g|mg|mcg)\b/i', $ps)
            && !preg_match('/\b(tablet|tab|capsule|cap|sachet|suppository|ampoule|vial|lozenge|bolus)\b/i', $ps)) {
            return 1;
        }

        $isSolidCountable = preg_match('/(tablet|capsule|caplet|suppository|sachet|lozenge|pill|bolus|pessary|rotacap|dpi)/i', $form);

        // 3. Explicit countable phrasing: "30 in Bottle", "20 in Blister Pack", "10's", "30 tablets", "5 ampoules"
        if (preg_match('/^(\d+)\s*(?:\'s|s\b|\s+in\b|\s+(?:tablets?|tabs?|capsules?|caps?|sachets?|suppositor(?:y|ies)|ampoules?|vials?|lozenges?|strips?|bolus))/i', $ps, $m)) {
            $n = (int) $m[1];
            if ($n >= 1 && $n <= 5000) {
                return $n;
            }
        }

        if ($isSolidCountable && preg_match('/\b(\d+)\s*(?:\'s|in\s+(?:blister|strip|alu|bottle|jar|container|box|pack))/i', $ps, $m)) {
            $n = (int) $m[1];
            if ($n >= 1 && $n <= 5000) {
                return $n;
            }
        }

        return 1;
    }
}
