<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class BankCapital extends Model
{
    use HasFactory;

    protected $fillable = ['ob', 'cb', 'lastBalance', 'employee_id'];
}
