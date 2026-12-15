<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AccountList extends Model
{
    protected $casts = [
        'is_legacy' => 'boolean',
        'opened_on' => 'date',
    ];
}
