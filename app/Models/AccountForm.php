<?php

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Model;

class AccountForm extends Model
{
    /** ধরন => [বাংলা নাম, ইংরেজি উপনাম, আইকন, প্যালেট] */
    public const TYPES = [
        'atm_new' => ['এটিএম কার্ড — নতুন', 'ATM / Debit Card · New Apply', 'fa-credit-card', 'student'],
        'atm_replace' => ['এটিএম কার্ড — রিপ্লেস', 'ATM / Debit Card · Replace', 'fa-arrows-rotate', 'result'],
        'cheque' => ['চেক বই রিকুইজিশন', 'Cheque Book Requisition', 'fa-money-check', 'finance'],
        'dormant' => ['ডরমেন্ট চালুর আবেদন', 'Dormant Account Reactivation', 'fa-bell', 'teacher'],
    ];

    /** অবস্থার নাম (ধরন অনুযায়ী শেষ ধাপের নাম আলাদা) */
    public const STATUS_LABELS = [
        'printed' => 'প্রিন্ট হয়েছে',
        'sent' => 'ব্যাংকে পাঠানো',
        'arrived' => 'এসেছে',
        'done' => 'গ্রাহক নিয়েছেন',
        'cancelled' => 'বাতিল',
    ];

    /** চেক বই এসে পড়ে থাকলে কত মাস পর ব্যাংক নষ্ট করে */
    public const CHEQUE_HOLD_MONTHS = 3;

    protected $casts = [
        'data' => 'array',
        'form_date' => 'date',
        'sent_at' => 'datetime',
        'arrived_at' => 'datetime',
        'done_at' => 'datetime',
        'cancelled_at' => 'datetime',
    ];

    public function account()
    {
        return $this->belongsTo(AccountList::class, 'account_list_id');
    }

    public function steps(): array
    {
        return $this->form_type === 'dormant' ? ['printed', 'sent', 'done'] : ['printed', 'sent', 'arrived', 'done'];
    }

    public function stepLabel(string $status): string
    {
        if ($status === 'done' && $this->form_type === 'dormant') {
            return 'চালু হয়েছে';
        }

        return self::STATUS_LABELS[$status] ?? $status;
    }

    public function statusLabel(): string
    {
        return $this->stepLabel($this->status);
    }

    public function stepIndex(): int
    {
        $i = array_search($this->status, $this->steps(), true);

        return $i === false ? -1 : $i;
    }

    public function nextStatus(): ?string
    {
        if ($this->status === 'cancelled') {
            return null;
        }
        $steps = $this->steps();
        $i = $this->stepIndex();

        return $steps[$i + 1] ?? null;
    }

    /** পরের ধাপের বাটনের লেখা */
    public function nextActionLabel(): ?string
    {
        return match ($this->nextStatus()) {
            'sent' => 'ব্যাংকে পাঠালাম',
            'arrived' => $this->form_type === 'cheque' ? 'চেক বই এসেছে' : 'কার্ড এসেছে',
            'done' => $this->form_type === 'dormant' ? 'চালু হয়েছে' : 'গ্রাহককে দিলাম',
            default => null,
        };
    }

    public function isOpen(): bool
    {
        return !in_array($this->status, ['done', 'cancelled'], true);
    }

    public function typeLabel(): string
    {
        return self::TYPES[$this->form_type][0] ?? $this->form_type;
    }

    public function typePalette(): string
    {
        return self::TYPES[$this->form_type][3] ?? 'system';
    }

    /** চেক বই এসে থাকলে, নষ্ট হওয়ার আগে আর কত দিন */
    public function chequeDaysLeft(): ?int
    {
        if ($this->form_type !== 'cheque' || $this->status !== 'arrived' || !$this->arrived_at) {
            return null;
        }
        $deadline = $this->arrived_at->copy()->startOfDay()->addMonthsNoOverflow(self::CHEQUE_HOLD_MONTHS);

        return (int) now()->startOfDay()->diffInDays($deadline, false);
    }

    /** রেজিস্টারে এক লাইনের বিবরণ */
    public function summary(): string
    {
        $d = $this->data ?? [];

        return match ($this->form_type) {
            'atm_new' => 'রিসিভিং ' . ($d['branch'] ?? '—'),
            'atm_replace' => 'রিসিভিং ' . ($d['branch'] ?? '—') . (!empty($d['reason']) ? ' · ' . $d['reason'] : ''),
            'cheque' => \App\Support\BnFormat::digits((string) ($d['leaves'] ?? '')) . ' পাতা · ' . ($d['collection'] ?? '—'),
            default => '—',
        };
    }
}
