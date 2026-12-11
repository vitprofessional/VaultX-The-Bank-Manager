<?php

namespace App\Support;

use App\Models\DayClosing;
use Carbon\Carbon;
use Illuminate\Support\Facades\Schema;

/**
 * দিন ক্লোজ হলে সেই দিনের হিসাব লক রাখা।
 */
class DayCloseGuard
{
    public static function isClosed($cashierId, $date): bool
    {
        if (empty($cashierId) || !Schema::hasTable('day_closings')) {
            return false;
        }

        return DayClosing::where('employee_id', (int) $cashierId)
            ->whereDate('close_date', Carbon::parse($date)->toDateString())
            ->exists();
    }

    /**
     * রেকর্ড বদলানো যাবে কি না যাচাই করে; না গেলে কারণ (বার্তা) রিটার্ন করে, গেলে null।
     */
    public static function denyReason($cashierId, $date): ?string
    {
        $date = Carbon::parse($date)->toDateString();

        if (self::isClosed($cashierId, $date)) {
            return 'এই দিনের (' . $date . ') হিসাব ক্লোজ করা হয়েছে। পরিবর্তন করতে সুপার অ্যাডমিনকে দিনটি রিওপেন করতে হবে।';
        }

        if (!CurrentEmployee::isSuperAdmin() && $date !== now()->toDateString()) {
            return 'শুধু আজকের হিসাব পরিবর্তন করা যায়। পুরনো তারিখের হিসাব বদলাতে সুপার অ্যাডমিনের সাহায্য নিন।';
        }

        return null;
    }
}
