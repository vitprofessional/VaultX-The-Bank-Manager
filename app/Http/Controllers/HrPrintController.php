<?php

namespace App\Http\Controllers;

use App\Models\Payroll;
use App\Models\ServerConfig;
use App\Models\StaffEmployee;
use App\Support\BnFormat;
use BaconQrCode\Renderer\Image\SvgImageBackEnd;
use BaconQrCode\Renderer\ImageRenderer;
use BaconQrCode\Renderer\RendererStyle\RendererStyle;
use BaconQrCode\Writer;
use Carbon\Carbon;
use Illuminate\Support\Facades\File;

/**
 * বেতন স্লিপ ও আইডি কার্ড — সরাসরি ব্রাউজার থেকে প্রিন্ট।
 */
class HrPrintController extends Controller
{
    public function slip($id)
    {
        $payroll = Payroll::with('employee')->findOrFail($id);
        $c = ServerConfig::first();

        $month = Carbon::createFromFormat('Y-m-d', $payroll->payroll_month . '-01');
        $income = (float) $payroll->basic_salary + (float) $payroll->allowance + (float) $payroll->bonus;
        $cut = (float) $payroll->attendance_deduction + (float) $payroll->loan + (float) $payroll->other_deduction;

        return view('adminPanel.hr.payslip', [
            'p' => $payroll,
            'e' => $payroll->employee,
            'monthLabel' => BnFormat::monthYear($month),
            'income' => $income,
            'cut' => $cut,
            'words' => BnFormat::words($payroll->net_salary),
            'outletLine' => 'এজেন্ট ব্যাংকিং · ' . ($c->business_name ?? '') . ($c && $c->location ? ', ' . $c->location : ''),
        ]);
    }

    public function idCard($id, \Illuminate\Http\Request $request)
    {
        $e = StaffEmployee::findOrFail($id);
        $c = ServerConfig::first();

        $photo = null;
        if (!empty($e->avatar_path) && File::exists(public_path($e->avatar_path))) {
            $photo = 'data:' . (File::mimeType(public_path($e->avatar_path)) ?: 'image/jpeg') . ';base64,' . base64_encode(File::get(public_path($e->avatar_path)));
        }

        $payload = implode("\n", array_filter([
            'EMP: ' . $e->employee_code,
            'Name: ' . $e->full_name,
            $e->designation ? 'Designation: ' . $e->designation : null,
            $e->mobile ? 'Mobile: ' . $e->mobile : null,
        ]));

        return view('adminPanel.hr.id-card', [
            'e' => $e,
            'variant' => in_array($request->query('v'), ['1', '2', '3'], true) ? (int) $request->query('v') : 1,
            'photo' => $photo,
            'initial' => mb_substr(trim((string) $e->full_name), 0, 1),
            'qr' => 'data:image/svg+xml;base64,' . base64_encode(
                (new Writer(new ImageRenderer(new RendererStyle(180, 1), new SvgImageBackEnd())))->writeString($payload, 'UTF-8')
            ),
            'joined' => $e->joined_at ? Carbon::parse($e->joined_at)->locale('en')->translatedFormat('d M Y') : '—',
            'validTill' => Carbon::now()->addYear()->endOfYear()->locale('en')->translatedFormat('d M Y'),
            'bank' => ($c->bank_name ?? '') ?: 'Dutch-Bangla Bank PLC',
            'tagline' => trim((string) ($c->card_tagline ?? '')),
            'signName' => trim((string) ($c->card_signatory_name ?? '')),
            'signTitle' => trim((string) ($c->card_signatory_title ?? '')) ?: 'Proprietor',
            'outlet' => $c?->business_name ?? 'Outlet',
            'location' => $c->location ?? '',
            'phone' => $c->contact_number ?? $c->helpline ?? '',
        ]);
    }
}
