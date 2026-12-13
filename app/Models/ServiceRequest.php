<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ServiceRequest extends Model
{
    /** কী => [বাংলা নাম, আইকন] — "টিপি" অফিসিয়াল শব্দ, যেমন আছে তেমন */
    public const SERVICES = [
        'finger' => ['আঙুলের ছাপ পরিবর্তন', 'fa-fingerprint'],
        'transaction' => ['লেনদেনজনিত সমস্যা', 'fa-triangle-exclamation'],
        'tp' => ['টিপি পরিবর্তন/সংযোজন', 'fa-sliders'],
        'dps_close' => ['ডি.পি.এস/এফ.ডি.আর ভাঙানো', 'fa-piggy-bank'],
    ];

    public const ATTACHMENTS = ['photo' => 'ছবি', 'gd' => 'জি.ডি কপি', 'customer_copy' => 'গ্রাহক কপি'];

    public const STATUSES = ['printed' => 'প্রিন্ট হয়েছে', 'sent' => 'ব্যাংকে পাঠানো', 'done' => 'সম্পন্ন', 'cancelled' => 'বাতিল'];

    protected $casts = [
        'form_date' => 'date',
        'services' => 'array',
        'attachments' => 'array',
        'sent_at' => 'datetime',
        'done_at' => 'datetime',
        'cancelled_at' => 'datetime',
    ];

    public function account()
    {
        return $this->belongsTo(AccountList::class, 'account_list_id');
    }

    public function dps()
    {
        return $this->belongsTo(DpsAccount::class, 'dps_account_id');
    }

    public function isOpen(): bool
    {
        return in_array($this->status, ['printed', 'sent'], true);
    }

    public function nextStatus(): ?string
    {
        return ['printed' => 'sent', 'sent' => 'done'][$this->status] ?? null;
    }

    public function statusLabel(): string
    {
        return self::STATUSES[$this->status] ?? $this->status;
    }

    public function serviceLabels(): array
    {
        return collect($this->services ?? [])->map(fn ($k) => self::SERVICES[$k][0] ?? $k)->all();
    }
}
