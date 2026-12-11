<?php

namespace App\Support;

use App\Models\ServerConfig;
use Carbon\Carbon;

/**
 * সেটিংসের অফিস সময়: শুরু, দেরির সীমা, শেষ আর সাপ্তাহিক ছুটি।
 */
class OfficeHours
{
    public const DAYS = ['sat' => 'শনি', 'sun' => 'রবি', 'mon' => 'সোম', 'tue' => 'মঙ্গল', 'wed' => 'বুধ', 'thu' => 'বৃহ', 'fri' => 'শুক্র'];

    private const CARBON_DOW = [0 => 'sun', 1 => 'mon', 2 => 'tue', 3 => 'wed', 4 => 'thu', 5 => 'fri', 6 => 'sat'];

    public static function get(): array
    {
        $c = ServerConfig::first();
        $v = fn ($key, $fallback) => $c && filled($c->{$key} ?? null) ? $c->{$key} : $fallback;

        $off = $c && filled($c->weekly_off ?? null)
            ? array_values(array_filter(array_map('trim', explode(',', (string) $c->weekly_off)), fn ($d) => isset(self::DAYS[$d])))
            : ['fri'];

        return [
            'start' => substr((string) $v('office_start', '09:30'), 0, 5),
            'lateAfter' => (int) $v('late_after_minutes', 15),
            'end' => substr((string) $v('office_end', '17:30'), 0, 5),
            'weeklyOff' => $off,
        ];
    }

    public static function isOffDay($date, ?array $hours = null): bool
    {
        $hours ??= self::get();

        return in_array(self::CARBON_DOW[Carbon::parse($date)->dayOfWeek], $hours['weeklyOff'], true);
    }

    /** এই সময়ে (H:i[:s]) এলে দেরি ধরা হবে কি না। */
    public static function isLate(string $time, ?array $hours = null): bool
    {
        $hours ??= self::get();
        $limit = Carbon::createFromFormat('H:i', $hours['start'])->addMinutes($hours['lateAfter']);
        $at = Carbon::createFromFormat('H:i', substr($time, 0, 5));

        return $at->gt($limit);
    }

    /** ০৯:৫৮ সকাল */
    public static function bnTime(Carbon $t): string
    {
        return BnFormat::digits($t->format('h:i')) . ' ' . ($t->format('A') === 'AM' ? 'সকাল' : 'বিকাল');
    }
}
