<?php

namespace App\Services;

use App\Models\TransporterRate;
use App\Models\VendorRate;
use Carbon\Carbon;

class RateCalculationService
{
    public const QUANTITY_RATE_TYPES = [
        'per_piece',
        'per_kg',
        'per_ton',
        'per_bag',
        'per_box',
    ];

    public const FIXED_RATE_TYPES = [
        'per_trip',
        'fixed',
    ];

    /**
     * Resolve best matching VendorRate and TransporterRate for a route + product + date
     * and compute accurate decimal monetary totals.
     */
    public function calculateLine(
        int $originCityId,
        int $destinationCityId,
        int $productId,
        int $unitId,
        string|float $quantity,
        ?int $vendorId = null,
        ?int $transporterId = null,
        ?string $effectiveDate = null
    ): array {
        $date = $effectiveDate ? Carbon::parse($effectiveDate)->toDateString() : now()->toDateString();
        $qtyStr = $this->normalizeDecimal((string) $quantity, 3);

        $vendorRate = $this->findBestVendorRate($originCityId, $destinationCityId, $productId, $unitId, $vendorId, $date);
        $transporterRate = $this->findBestTransporterRate($originCityId, $destinationCityId, $productId, $unitId, $transporterId, $date);

        $vendorCalc = $vendorRate
            ? $this->computeCharge($qtyStr, $vendorRate->rate_type, (string) $vendorRate->rate_amount, (string) $vendorRate->minimum_charge)
            : null;

        $transporterCalc = $transporterRate
            ? $this->computeCharge($qtyStr, $transporterRate->rate_type, (string) $transporterRate->rate_amount, (string) $transporterRate->minimum_charge)
            : null;

        return [
            'quantity' => $qtyStr,
            'vendor_rate_found' => (bool) $vendorRate,
            'vendor_rate' => $vendorRate ? [
                'id' => $vendorRate->id,
                'rate_type' => $vendorRate->rate_type,
                'rate_amount' => $this->normalizeDecimal((string) $vendorRate->rate_amount, 2),
                'minimum_charge' => $this->normalizeDecimal((string) $vendorRate->minimum_charge, 2),
                'calculated_charge' => $vendorCalc,
                'is_vendor_specific' => $vendorRate->vendor_id !== null,
            ] : null,
            'transporter_rate_found' => (bool) $transporterRate,
            'transporter_rate' => $transporterRate ? [
                'id' => $transporterRate->id,
                'rate_type' => $transporterRate->rate_type,
                'rate_amount' => $this->normalizeDecimal((string) $transporterRate->rate_amount, 2),
                'minimum_charge' => $this->normalizeDecimal((string) $transporterRate->minimum_charge, 2),
                'calculated_cost' => $transporterCalc,
                'is_transporter_specific' => $transporterRate->transporter_id !== null,
            ] : null,
            'warnings' => $this->buildWarnings($vendorRate, $transporterRate),
        ];
    }

    /**
     * Pure monetary calculation using bcmath (never float arithmetic).
     */
    public function computeCharge(string $quantity, string $rateType, string $rateAmount, string $minimumCharge = '0.00'): string
    {
        $qty = $this->normalizeDecimal($quantity, 3);
        $rate = $this->normalizeDecimal($rateAmount, 2);
        $min = $this->normalizeDecimal($minimumCharge, 2);

        if (in_array($rateType, self::FIXED_RATE_TYPES, true)) {
            $raw = $rate;
        } else {
            // bcmul with scale 4 then round half up to 2 decimals
            $raw = $this->roundDecimal(bcmul($qty, $rate, 4), 2);
        }

        if (bccomp($min, '0.00', 2) > 0 && bccomp($raw, $min, 2) < 0) {
            return $min;
        }

        return $raw;
    }

    public function findBestVendorRate(
        int $originCityId,
        int $destinationCityId,
        int $productId,
        int $unitId,
        ?int $vendorId,
        string $date
    ): ?VendorRate {
        $candidates = VendorRate::query()
            ->where('origin_city_id', $originCityId)
            ->where('destination_city_id', $destinationCityId)
            ->activeOn($date)
            ->where(function ($q) use ($vendorId) {
                $q->whereNull('vendor_id');
                if ($vendorId) {
                    $q->orWhere('vendor_id', $vendorId);
                }
            })
            ->where(function ($q) use ($productId) {
                $q->whereNull('product_id')->orWhere('product_id', $productId);
            })
            ->where(function ($q) use ($unitId) {
                $q->whereNull('unit_id')->orWhere('unit_id', $unitId);
            })
            ->get();

        if ($candidates->isEmpty()) {
            return null;
        }

        // Score specificity: vendor match (+8), product match (+4), unit match (+2)
        return $candidates->sortByDesc(function (VendorRate $r) use ($vendorId, $productId, $unitId) {
            $score = 0;
            if ($vendorId && $r->vendor_id === $vendorId) {
                $score += 8;
            }
            if ($r->product_id === $productId) {
                $score += 4;
            }
            if ($r->unit_id === $unitId) {
                $score += 2;
            }

            return ($score * 1000000) + $r->id;
        })->first();
    }

    public function findBestTransporterRate(
        int $originCityId,
        int $destinationCityId,
        int $productId,
        int $unitId,
        ?int $transporterId,
        string $date
    ): ?TransporterRate {
        $candidates = TransporterRate::query()
            ->where('origin_city_id', $originCityId)
            ->where('destination_city_id', $destinationCityId)
            ->activeOn($date)
            ->where(function ($q) use ($transporterId) {
                $q->whereNull('transporter_id');
                if ($transporterId) {
                    $q->orWhere('transporter_id', $transporterId);
                }
            })
            ->where(function ($q) use ($productId) {
                $q->whereNull('product_id')->orWhere('product_id', $productId);
            })
            ->where(function ($q) use ($unitId) {
                $q->whereNull('unit_id')->orWhere('unit_id', $unitId);
            })
            ->get();

        if ($candidates->isEmpty()) {
            return null;
        }

        return $candidates->sortByDesc(function (TransporterRate $r) use ($transporterId, $productId, $unitId) {
            $score = 0;
            if ($transporterId && $r->transporter_id === $transporterId) {
                $score += 8;
            }
            if ($r->product_id === $productId) {
                $score += 4;
            }
            if ($r->unit_id === $unitId) {
                $score += 2;
            }

            return ($score * 1000000) + $r->id;
        })->first();
    }

    private function buildWarnings(?VendorRate $vendorRate, ?TransporterRate $transporterRate): array
    {
        $warnings = [];
        if (! $vendorRate) {
            $warnings[] = 'No active Vendor Rate configured for this route/product. Authorized manual rate override with reason is required.';
        }
        if (! $transporterRate) {
            $warnings[] = 'No active Transporter Rate configured for this route/product. Authorized manual cost override with reason is required.';
        }

        return $warnings;
    }

    public function normalizeDecimal(string $value, int $scale = 2): string
    {
        $clean = trim($value);
        if ($clean === '' || ! is_numeric($clean)) {
            return bcadd('0', '0', $scale);
        }

        return bcadd($clean, '0', $scale);
    }

    private function roundDecimal(string $number, int $precision = 2): string
    {
        $negative = str_starts_with($number, '-');
        $abs = ltrim($number, '-');
        $increment = '0.'.str_repeat('0', $precision).'5';
        $rounded = bcadd($abs, $increment, $precision);

        return ($negative && bccomp($rounded, '0', $precision) > 0) ? '-'.$rounded : $rounded;
    }
}
