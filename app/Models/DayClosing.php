<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DayClosing extends Model
{
    protected $guarded = [];

    protected $casts = [
        'close_date' => 'date',
    ];

    public function cashier(): BelongsTo
    {
        return $this->belongsTo(BankEmployee::class, 'employee_id');
    }

    public function closer(): BelongsTo
    {
        return $this->belongsTo(BankEmployee::class, 'closed_by');
    }
}
