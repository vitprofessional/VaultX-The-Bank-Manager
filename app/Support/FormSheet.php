<?php

namespace App\Support;

use Illuminate\Support\HtmlString;

/**
 * ব্যাংকের ফর্মের ছোট ছোট অংশ: ঘরে ঘরে অক্ষর আর টিকবক্স।
 * data-* দিয়ে চিহ্ন রাখা হয়, যাতে পূরণের পেজে লিখলেই প্রিভিউ বদলায়।
 */
class FormSheet
{
    public static function boxes(?string $text, int $count, int $w = 21, int $h = 22, int $fs = 13, ?string $bind = null): HtmlString
    {
        $chars = preg_split('//u', mb_strtoupper((string) $text), -1, PREG_SPLIT_NO_EMPTY);
        $html = '<span class="fs-boxes"' . ($bind ? ' data-boxes="' . e($bind) . '"' : '') . ' style="display:inline-flex">';
        for ($i = 0; $i < $count; $i++) {
            $ch = $chars[$i] ?? '';
            $ch = $ch === ' ' ? '' : $ch;
            $html .= '<span style="display:inline-flex;align-items:center;justify-content:center;width:' . $w . 'px;height:' . $h . 'px;border:1px solid #555;border-left-width:' . ($i === 0 ? 1 : 0) . 'px;font-family:Arial,Helvetica,sans-serif;font-weight:700;font-size:' . $fs . 'px;color:#111;background:#fff">' . e($ch) . '</span>';
        }

        return new HtmlString($html . '</span>');
    }

    public static function check(bool $on, ?string $bind = null): HtmlString
    {
        return new HtmlString('<span class="fs-check"' . ($bind ? ' data-check="' . e($bind) . '"' : '') . ' style="font-size:14px;font-family:\'Segoe UI Symbol\',\'DejaVu Sans\',Arial,sans-serif">' . ($on ? '☑' : '☐') . '</span>');
    }
}
