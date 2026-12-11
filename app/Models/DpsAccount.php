<?php

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Model;

class DpsAccount extends Model
{
    public const STATUSES = [
        'running' => ['চলমান', 'finance', 'fa-circle-play'],
        'matured' => ['মেয়াদপূর্ণ', 'teacher', 'fa-flag-checkered'],
        'encashed' => ['মেয়াদের আগে ভাঙানো', 'result', 'fa-scissors'],
        'closed' => ['অন্য কারণে বন্ধ', 'system', 'fa-circle-xmark'],
    ];

    protected $casts = [
        'open_date' => 'date',
        'first_installment_month' => 'date',
        'maturity_date' => 'date',
        'closed_on' => 'date',
        'monthly_amount' => 'decimal:2',
        'maturity_amount' => 'decimal:2',
        'payout_amount' => 'decimal:2',
        'term_months' => 'integer',
        'installment_day' => 'integer',
    ];

    /**
     * মেয়াদপূর্তি = প্রথম কিস্তির মাস + মেয়াদ (মাস); দিন = কিস্তির তারিখ (মাসের শেষ দিন পেরোলে শেষ দিন)।
     */
    public static function computeMaturity(Carbon $firstMonth, int $termMonths, ?int $day): Carbon
    {
        $date = $firstMonth->copy()->startOfMonth()->addMonthsNoOverflow($termMonths);
        $day = $day ?: 1;

        return $date->day(min($day, $date->daysInMonth));
    }

    public function isRunning(): bool
    {
        return $this->status === 'running';
    }

    public function statusLabel(): string
    {
        return self::STATUSES[$this->status][0] ?? $this->status;
    }

    public function statusPalette(): string
    {
        return self::STATUSES[$this->status][1] ?? 'system';
    }

    public function totalDeposit(): float
    {
        return (float) $this->monthly_amount * (int) $this->term_months;
    }

    public function termLabel(): string
    {
        $m = (int) $this->term_months;
        $text = $m % 12 === 0 ? ($m / 12) . ' বছর' : $m . ' মাস';

        return \App\Support\BnFormat::digits($text);
    }
}
