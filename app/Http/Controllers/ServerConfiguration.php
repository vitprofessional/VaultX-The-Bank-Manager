<?php

namespace App\Http\Controllers;

use App\Models\ServerConfig;
use App\Support\AuditLogger;
use App\Support\CurrentEmployee;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;

class ServerConfiguration extends Controller
{
    /** ফর্মের ফিল্ড => টেবিলের কলাম */
    private const LOGO_FIELDS = [
        'bankLogo' => 'bank_logo',
        'secondLogo' => 'logo_2',
        'thirdLogo' => 'logo_3',
    ];

    public function serverConfig()
    {
        $config = ServerConfig::first();

        return view('adminPanel.configuration', ['config' => $config]);
    }

    /**
     * বিদ্যমান কনফিগারেশন খোঁজা অথবা নতুন বানানো (প্রতি আউটলেটে একটি)।
     */
    private function resolveConfig($businessId): ServerConfig
    {
        $server = !empty($businessId) ? ServerConfig::find($businessId) : null;
        $server ??= ServerConfig::first();

        if (!$server) {
            $server = new ServerConfig();
        }

        if (empty($server->employee_id)) {
            $server->employee_id = CurrentEmployee::id();
        }

        return $server;
    }

    public function saveServerConfig(Request $requ)
    {
        $requ->validate([
            'businessName' => ['nullable', 'string', 'max:255'],
            'businessLocation' => ['nullable', 'string', 'max:255'],
            'licenseNo' => ['nullable', 'string', 'max:255'],
            'contactNumber' => ['nullable', 'string', 'max:50'],
            'emailAddress' => ['nullable', 'email', 'max:255'],
            'bankName' => ['nullable', 'string', 'max:255'],
            'linkedBranch' => ['nullable', 'string', 'max:255'],
            'businessThana' => ['nullable', 'string', 'max:255'],
            'businessDistrict' => ['nullable', 'string', 'max:255'],
            'branchDistrict' => ['nullable', 'string', 'max:255'],
            'routingNumber' => ['nullable', 'string', 'max:255'],
            'bankSwift' => ['nullable', 'string', 'max:255'],
            'bankHelpline' => ['nullable', 'string', 'max:255'],
            'outletAccountNo' => ['nullable', 'string', 'max:30', 'regex:/^[0-9 ]*$/'],
            'sealText' => ['nullable', 'string', 'max:60'],
            'contactHours' => ['nullable', 'string', 'max:40'],
            'cardTagline' => ['nullable', 'string', 'max:40'],
            'cardSignName' => ['nullable', 'string', 'max:60'],
            'cardSignTitle' => ['nullable', 'string', 'max:40'],
            'atmReceivingBranch' => ['nullable', 'string', 'max:30'],
            'chequeBaseBranch' => ['nullable', 'string', 'max:60'],
            'chequeCollectionBranch' => ['nullable', 'string', 'max:60'],
            'chequeDefaultLeaves' => ['nullable', 'integer', 'min:1', 'max:500'],
            'officeStart' => ['nullable', 'date_format:H:i'],
            'lateAfterMinutes' => ['nullable', 'integer', 'min:0', 'max:240'],
            'officeEnd' => ['nullable', 'date_format:H:i', 'after:officeStart'],
            'weeklyOff' => ['nullable', 'array'],
            'weeklyOff.*' => ['in:sat,sun,mon,tue,wed,thu,fri'],
        ], [
            'outletAccountNo.regex' => 'আউটলেটের অ্যাকাউন্ট নম্বরে শুধু সংখ্যা দিন।',
            'officeEnd.after' => 'অফিস শেষের সময় শুরুর পরে হতে হবে।',
            'officeStart.date_format' => 'অফিস শুরুর সময় ঠিকভাবে দিন।',
            'officeEnd.date_format' => 'অফিস শেষের সময় ঠিকভাবে দিন।',
        ]);

        $server = $this->resolveConfig($requ->businessId);
        $old = $server->exists ? $server->toArray() : null;

        $server->business_name = $requ->businessName;
        $server->location = $requ->businessLocation;
        $server->license_no = $requ->licenseNo;
        $server->contact_number = $requ->contactNumber;
        $server->email = $requ->emailAddress;
        $server->bank_name = $requ->bankName;
        $server->linked_branch = $requ->linkedBranch;
        $server->thana = $requ->businessThana;
        $server->district = $requ->businessDistrict;
        $server->branch_district = $requ->branchDistrict;
        $server->routing_number = $requ->routingNumber;
        $server->swift_code = $requ->bankSwift;
        $server->helpline = $requ->bankHelpline;
        $server->outlet_account_no = $requ->filled('outletAccountNo') ? preg_replace('/\s+/', '', $requ->outletAccountNo) : null;
        $server->seal_text = $requ->sealText;
        $server->contact_hours = $requ->contactHours;
        $server->card_tagline = $requ->cardTagline;
        $server->card_signatory_name = $requ->cardSignName;
        $server->card_signatory_title = $requ->cardSignTitle;
        $server->atm_receiving_branch = $requ->atmReceivingBranch;
        $server->cheque_base_branch = $requ->chequeBaseBranch;
        $server->cheque_collection_branch = $requ->chequeCollectionBranch;
        $server->cheque_default_leaves = $requ->filled('chequeDefaultLeaves') ? (int) $requ->chequeDefaultLeaves : null;
        $server->office_start = $requ->officeStart;
        $server->late_after_minutes = $requ->filled('lateAfterMinutes') ? (int) $requ->lateAfterMinutes : null;
        $server->office_end = $requ->officeEnd;
        $server->weekly_off = implode(',', array_values(array_intersect(['sat', 'sun', 'mon', 'tue', 'wed', 'thu', 'fri'], (array) $requ->input('weeklyOff', []))));

        if ($server->save()) {
            AuditLogger::log('config.update', $server, $old, $server->toArray());
            return back()->with('success', 'সেটিংস সংরক্ষণ করা হয়েছে।');
        }

        return back()->with('error', 'সেটিংস সংরক্ষণ করা যায়নি, আবার চেষ্টা করুন।');
    }

    private function saveLogo(Request $requ, string $field)
    {
        $requ->validate([
            $field => ['required', 'file', 'mimes:jpeg,png,jpg,gif', 'max:300'],
        ]);

        $server = $this->resolveConfig($requ->businessId);
        $column = self::LOGO_FIELDS[$field];

        $file = $requ->file($field);
        $fileName = time() . '_' . Str::random(6) . '.' . strtolower($file->getClientOriginalExtension());
        $file->move(public_path('upload/logos'), $fileName);

        $this->deleteLogoFile($server->{$column});
        $server->{$column} = $fileName;

        if ($server->save()) {
            AuditLogger::log('config.logo_update', $server, null, [$column => $fileName]);
            return back()->with('success', 'লোগো আপলোড হয়েছে।');
        }

        return back()->with('error', 'লোগো আপলোড করা যায়নি।');
    }

    private function deleteLogo($id, string $field)
    {
        $chk = ServerConfig::find($id);
        if (!$chk) {
            return back()->with('error', 'লোগোটি পাওয়া যায়নি।');
        }

        $column = self::LOGO_FIELDS[$field];
        $this->deleteLogoFile($chk->{$column});
        $chk->{$column} = '';
        $chk->save();
        AuditLogger::log('config.logo_delete', $chk, null, [$column => '']);

        return back()->with('success', 'লোগো মুছে ফেলা হয়েছে।');
    }

    private function deleteLogoFile(?string $fileName): void
    {
        // basename দিয়ে ফোল্ডারের বাইরে যাওয়া আটকানো
        $fileName = basename((string) $fileName);
        if ($fileName === '' || $fileName === '.' || $fileName === '..') {
            return;
        }

        $path = public_path('upload/logos/' . $fileName);
        if (File::exists($path)) {
            File::delete($path);
        }
    }

    public function saveBankLogo(Request $requ)
    {
        return $this->saveLogo($requ, 'bankLogo');
    }

    public function saveSecondLogo(Request $requ)
    {
        return $this->saveLogo($requ, 'secondLogo');
    }

    public function saveThirdLogo(Request $requ)
    {
        return $this->saveLogo($requ, 'thirdLogo');
    }

    public function delBankLogo($id)
    {
        return $this->deleteLogo($id, 'bankLogo');
    }

    public function delSecondLogo($id)
    {
        return $this->deleteLogo($id, 'secondLogo');
    }

    public function delThirdLogo($id)
    {
        return $this->deleteLogo($id, 'thirdLogo');
    }
}
