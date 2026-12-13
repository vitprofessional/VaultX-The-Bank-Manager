<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Remittance extends Model
{
    public const ID_TYPES = ['nid' => 'NID', 'passport' => 'Passport', 'driving' => 'Driving Licence', 'other' => 'Other'];

    public const STATUSES = ['printed' => 'প্রিন্ট হয়েছে', 'paid' => 'পরিশোধিত', 'hold' => 'হোল্ড', 'cancelled' => 'বাতিল'];

    protected $casts = [
        'form_date' => 'date',
        'amount' => 'decimal:2',
        'paid_at' => 'datetime',
        'hold_at' => 'datetime',
        'cancelled_at' => 'datetime',
    ];

    public function isOpen(): bool
    {
        return in_array($this->status, ['printed', 'hold'], true);
    }

    public function statusLabel(): string
    {
        return self::STATUSES[$this->status] ?? $this->status;
    }

    public function idTypeLabel(): string
    {
        return self::ID_TYPES[$this->id_type] ?? $this->id_type;
    }
}
