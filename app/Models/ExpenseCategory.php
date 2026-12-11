<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ExpenseCategory extends Model
{
    protected $guarded = [];

    protected $casts = ['is_system' => 'boolean', 'is_active' => 'boolean'];

    private const PALETTE = ['বিদ্যুৎ বিল' => 'warn', 'চা-নাস্তা' => 'result', 'স্টেশনারি' => 'student', 'ইন্টারনেট ও ফোন' => 'website', 'দোকান ভাড়া' => 'teacher', 'যাতায়াত' => 'finance', 'মেরামত' => 'danger', 'বেতন' => 'staff', 'অন্যান্য' => 'system'];

    /** খাতের রঙ (bm-c-<name>)। নিজের যোগ করা খাত একই রঙে। */
    public static function palette(?string $name): string
    {
        return self::PALETTE[$name ?? ''] ?? 'academic';
    }

    public function expenses()
    {
        return $this->hasMany(Expense::class, 'category_id');
    }
}
