<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Expense extends Model
{
    use SoftDeletes;

    public const METHODS = ['cash' => 'ক্যাশ', 'mobile' => 'মোবাইল ব্যাংকিং'];

    protected $guarded = [];

    protected $casts = ['expense_date' => 'date', 'amount' => 'decimal:2'];

    public function category()
    {
        return $this->belongsTo(ExpenseCategory::class, 'category_id');
    }

    public function creator()
    {
        return $this->belongsTo(BankEmployee::class, 'created_by');
    }
}
