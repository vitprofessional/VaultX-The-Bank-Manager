<?php

namespace App\Support;

use App\Models\ServerConfig;

/**
 * সেটিংস থেকে ফর্ম আর কার্ডের ডিফল্ট তথ্য। সেটিংসে না থাকলে আউটলেটের আগের মান।
 */
class FormDefaults
{
    public static function get(): array
    {
        $c = ServerConfig::first();
        $v = fn ($key, $fallback) => (string) ($c && filled($c->{$key} ?? null) ? $c->{$key} : $fallback);

        $outlet = $v('business_name', 'Virtual IT Professional');
        $linked = $v('linked_branch', 'Jhawtala SME');
        $district = $v('branch_district', 'Cumilla');

        return [
            'outlet' => $outlet,
            'location' => $v('location', 'Burichong Bazar, Cumilla'),
            'outletAc' => $v('outlet_account_no', '7017740059930'),
            'seal' => mb_strtoupper($v('seal_text', $outlet)),
            'managerBranch' => trim($linked . ($district !== '' ? ', ' . $district : '')),
            'branch' => $v('atm_receiving_branch', 'I94'),
            'base' => $v('cheque_base_branch', 'Burichong Sub'),
            'collection' => $v('cheque_collection_branch', 'Burichong Sub (I94)'),
            'leaves' => (int) $v('cheque_default_leaves', '20') ?: 20,
            'contactHours' => $v('contact_hours', '9.30AM–5.30PM'),
        ];
    }
}
