<?php

namespace App\Http\Controllers;

use App\Models\OfferLetterSetting;
use App\Models\ServerConfig;
use App\Support\AuditLogger;
use App\Support\BnFormat;
use App\Support\CurrentEmployee;
use App\Support\OfferCalc;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Schema;

/**
 * ডিপিএস/এফডিআর অফার লেটার: রেট সেটিংসে বদলালে লেটারের সব অঙ্ক নিজে থেকে হিসাব হয়ে বসে।
 */
class OfferLetterController extends Controller
{
    private const BN = ['০', '১', '২', '৩', '৪', '৫', '৬', '৭', '৮', '৯'];

    private function ready(): bool
    {
        return Schema::hasTable('offer_letter_settings');
    }

    /** লেটারের জন্য তৈরি সব হিসাব: কলাম (মেয়াদ), সারি (কিস্তি → অঙ্ক), এফডিআর সারি */
    public static function build(array $s): array
    {
        $cols = [];
        foreach ($s['dps_rates'] as $t) {
            $cols[] = ['years' => (int) $t['years'], 'months' => (int) $t['years'] * 12, 'rate' => (float) $t['rate']];
        }
        usort($cols, fn ($a, $b) => $a['years'] <=> $b['years']);

        $installments = array_map('intval', $s['dps_installments']);
        sort($installments);
        $rows = [];
        foreach ($installments as $amt) {
            $rows[] = [
                'amount' => $amt,
                'bold' => in_array($amt, array_map('intval', (array) $s['dps_highlight']), true),
                'values' => array_map(fn ($c) => OfferCalc::dpsMaturity($amt, $c['months'], $c['rate']), $cols),
            ];
        }

        $base = (int) $s['fdr_base'];
        $fdr = [];
        foreach ($s['fdr_rates'] as $f) {
            $fdr[] = [
                'label' => (string) $f['label'],
                'rate' => (float) $f['rate'],
                'profit' => OfferCalc::fdrMonthly($base, (float) $f['rate']),
            ];
        }

        return ['cols' => $cols, 'rows' => $rows, 'fdr' => $fdr, 'base' => $base];
    }

    public function show(Request $request)
    {
        $s = OfferLetterSetting::current();
        $c = ServerConfig::first();
        $contact = $s['texts']['contact'];
        $mobile = trim($s['texts']['helpline']) !== '' ? trim($s['texts']['helpline']) : (string) (filled($c->contact_number ?? null) ? $c->contact_number : '01678909091');
        $email = filled($c->email ?? null) ? $c->email : 'virtualitprofessional@gmail.com';
        if (trim($contact) === '') {
            $contact = 'হেল্প লাইন: ' . $mobile . ', ই-মেইল: ' . $email;
        }
        $excise = [];
        foreach (preg_split('/\R/u', (string) $s['texts']['excise']) as $line) {
            $parts = array_map('trim', explode('|', $line, 2));
            if ($parts[0] !== '' && isset($parts[1]) && $parts[1] !== '') {
                $excise[] = $parts;
            }
        }

        $calc = self::build($s);
        $rates = array_unique(array_map(fn ($c) => number_format($c['rate'], 2), $calc['cols']));
        sort($rates);
        $dpsRate = BnFormat::digits(count($rates) > 1 ? $rates[0] . '% – ' . end($rates) . '%' : ($rates[0] ?? '') . '%');

        return view('adminPanel.offer.letter', [
            'calc' => $calc,
            'dpsRate' => $dpsRate,
            'texts' => $s['texts'],
            'contact' => $contact,
            'mobile' => $mobile,
            'excise' => $excise,
            'email' => $email,
            'auto' => $request->boolean('auto'),
            'canEdit' => !CurrentEmployee::isCashier(),
            'ready' => $this->ready(),
        ]);
    }

    public function edit()
    {
        if (!$this->ready()) {
            return redirect()->route('home')->with('error', 'অফার লেটারের টেবিল নেই। আগে php artisan migrate চালান।');
        }

        $s = OfferLetterSetting::current();
        $tenures = array_pad(array_values($s['dps_rates']), OfferLetterSetting::MAX_TENURES, ['years' => '', 'rate' => '']);
        $fdr = array_pad(array_values($s['fdr_rates']), OfferLetterSetting::MAX_FDR, ['label' => '', 'rate' => '']);

        return view('adminPanel.offer.rates', [
            's' => $s,
            'tenures' => $tenures,
            'fdr' => $fdr,
            'calc' => self::build($s),
            'defaults' => OfferLetterSetting::TEXT_DEFAULTS,
        ]);
    }

    public function update(Request $request)
    {
        if (!$this->ready()) {
            return redirect()->route('home')->with('error', 'অফার লেটারের টেবিল নেই। আগে php artisan migrate চালান।');
        }

        $installments = $this->numbers((string) $request->input('installments'));
        $highlight = $this->numbers((string) $request->input('highlight'));

        $request->merge([
            'tenure_years' => array_map(fn ($v) => $this->digits($v), (array) $request->input('tenure_years')),
            'tenure_rate' => array_map(fn ($v) => $this->digits($v), (array) $request->input('tenure_rate')),
            'fdr_rate' => array_map(fn ($v) => $this->digits($v), (array) $request->input('fdr_rate')),
            'fdr_base' => $this->digits((string) $request->input('fdr_base')),
        ]);

        $request->validate([
            'tenure_years.*' => ['nullable', 'integer', 'between:1,30'],
            'tenure_rate.*' => ['nullable', 'numeric', 'between:0.01,40'],
            'fdr_label.*' => ['nullable', 'string', 'max:60'],
            'fdr_rate.*' => ['nullable', 'numeric', 'between:0.01,40'],
            'fdr_base' => ['required', 'integer', 'between:1000,100000000'],
            'text.*' => ['nullable', 'string', 'max:3000'],
        ], [], ['fdr_base' => 'এফডিআরের নমুনা টাকা']);

        if (count($installments) < 1 || count($installments) > 16) {
            return back()->withInput()->withErrors(['installments' => 'কিস্তির অঙ্ক ১ থেকে ১৬টি দিন (কমা দিয়ে আলাদা করে, যেমন 500, 1000, 2000)।']);
        }
        foreach ($installments as $n) {
            if ($n < 100 || $n > 10000000) {
                return back()->withInput()->withErrors(['installments' => 'প্রতিটি কিস্তি ১০০ থেকে ১,০০,০০,০০০ টাকার মধ্যে হতে হবে।']);
            }
        }

        $tenures = [];
        foreach ((array) $request->input('tenure_years') as $i => $y) {
            $rate = $request->input("tenure_rate.$i");
            if ($y === '' || $y === null) {
                continue;
            }
            if ($rate === '' || $rate === null) {
                return back()->withInput()->withErrors(['tenure_rate' => "{$y} বছরের রেট লিখুন।"]);
            }
            $tenures[(int) $y] = ['years' => (int) $y, 'rate' => round((float) $rate, 4)];
        }
        if (!$tenures) {
            return back()->withInput()->withErrors(['tenure_years' => 'কমপক্ষে একটি মেয়াদ ও তার রেট দিন।']);
        }
        ksort($tenures);

        $fdr = [];
        foreach ((array) $request->input('fdr_label') as $i => $label) {
            $label = trim((string) $label);
            $rate = $request->input("fdr_rate.$i");
            if ($label === '' && ($rate === '' || $rate === null)) {
                continue;
            }
            if ($label === '' || $rate === '' || $rate === null) {
                return back()->withInput()->withErrors(['fdr_label' => 'এফডিআরের প্রতিটি সারিতে মেয়াদের নাম ও রেট — দুটোই দিন।']);
            }
            $fdr[] = ['label' => $label, 'rate' => round((float) $rate, 4)];
        }
        if (!$fdr) {
            return back()->withInput()->withErrors(['fdr_label' => 'কমপক্ষে একটি এফডিআর সারি দিন।']);
        }

        $texts = [];
        foreach (OfferLetterSetting::TEXT_DEFAULTS as $key => $default) {
            $v = trim(str_replace("\r\n", "\n", (string) $request->input("text.$key", '')));
            if ($v !== '' && $v !== trim($default)) {
                $texts[$key] = $v;
            }
        }

        $row = OfferLetterSetting::first() ?: new OfferLetterSetting();
        $old = $row->exists ? $row->only(['dps_installments', 'dps_highlight', 'dps_rates', 'fdr_rates', 'fdr_base', 'texts']) : null;

        $row->fill([
            'dps_installments' => $installments,
            'dps_highlight' => array_values(array_intersect($highlight, $installments)),
            'dps_rates' => array_values($tenures),
            'fdr_rates' => $fdr,
            'fdr_base' => (int) $request->input('fdr_base'),
            'texts' => $texts ?: null,
            'updated_by' => CurrentEmployee::id(),
        ])->save();

        AuditLogger::log('offer_letter.update', $row, $old, $row->only(['dps_installments', 'dps_rates', 'fdr_rates', 'fdr_base']));

        return redirect()->route('offerLetterRates')->with('success', 'রেট সংরক্ষণ হয়েছে — অফার লেটারে নতুন অঙ্ক বসে গেছে।');
    }

    private function digits(?string $v): string
    {
        $v = strtr(trim((string) $v), array_combine(self::BN, range(0, 9)));

        return str_replace([',', ' '], '', $v);
    }

    /** "500, ১০০০  2000" → [500, 1000, 2000] (অনন্য, ছোট থেকে বড়) */
    private function numbers(string $raw): array
    {
        $raw = strtr($raw, array_combine(self::BN, range(0, 9)));
        preg_match_all('/\d[\d,]*/', $raw, $m);
        $out = array_values(array_unique(array_map(fn ($x) => (int) str_replace(',', '', $x), $m[0])));
        sort($out);

        return $out;
    }
}
