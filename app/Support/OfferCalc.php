<?php

namespace App\Support;

/**
 * অফার লেটারের হিসাব।
 *
 * ডিপিএস: প্রতি মাসের শেষে কিস্তি, বার্ষিক রেট মাসিক চক্রবৃদ্ধিতে — মেয়াদপূর্তিতে প্রাপ্য
 *   = কিস্তি × Σ (1 + r/12)^k, k = 1..মাস। (অফিসের বোর্ডের সব অঙ্ক ৮.৫% রেটে হুবহু মেলে।)
 * এফডিআর: ১ লাখ (নমুনা) টাকায় মাসিক মুনাফা = আসল × রেট ÷ ১২।
 */
class OfferCalc
{
    public static function dpsMaturity(float $installment, int $months, float $ratePct): int
    {
        $i = $ratePct / 100 / 12;
        if ($i <= 0) {
            return (int) round($installment * $months);
        }
        // জ্যামিতিক ধারার যোগফল: (1+i) × ((1+i)^n − 1) / i
        return (int) round($installment * (1 + $i) * (pow(1 + $i, $months) - 1) / $i);
    }

    /** এফডিআর: নমুনা জমার মাসিক মুনাফা = আসল × বার্ষিক রেট ÷ ১২ (অফিসের বোর্ডের মতো) */
    public static function fdrMonthly(float $base, float $ratePct): int
    {
        return (int) round($base * $ratePct / 100 / 12);
    }
}
