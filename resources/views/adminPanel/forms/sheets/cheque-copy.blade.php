{{-- চেক বই রিকুইজিশনের একটি কপি (A4 আড়াআড়ি পাতার অর্ধেক) --}}
@php
    use App\Support\FormSheet as FS;
    $S = "font-family:Georgia,'Times New Roman',serif";
    $B = 'font-family:Calibri,Arial,sans-serif';
    $td = 'border:1px solid #9FB3CC;padding:4px 6px;vertical-align:top';
    $hl = 'background:#FFF3B0;-webkit-print-color-adjust:exact;print-color-adjust:exact';
    $val = "font-family:Arial,Helvetica,sans-serif;font-weight:800;color:#0B1220;padding:0 2px;border-bottom:1.5px solid #335C91;display:inline-block;-webkit-print-color-adjust:exact;print-color-adjust:exact";
    $bar = 'background:#335C91;color:#fff;font-family:Arial Black,Arial,sans-serif;font-weight:900;font-size:9.5px;letter-spacing:.3px;padding:5px 6px;-webkit-print-color-adjust:exact;print-color-adjust:exact';
    $leaves = (int) $f['leaves'];
    $std = in_array($leaves, [20, 50, 100], true);
@endphp
<div style="width:100%;height:100%;box-sizing:border-box;padding:4px 8px 0;{{ $S }};color:#1F3A5F;font-size:9.5px;position:relative">
    <div style="position:absolute;right:10px;top:-14px;{{ $B }};font-size:9px;font-weight:700;color:#64748B;letter-spacing:.3px">{{ $copyLabel }}</div>
    <div style="display:flex;align-items:center;gap:8px;border-top:2px solid #335C91;padding-top:5px">
        <img src="{{ asset('public/img/forms/dbbl_color.png') }}" alt="" style="height:30px">
        <div style="flex:1 1 auto;text-align:center">
            <div style="font-weight:700;font-size:19px;color:#2B4C7E;line-height:1">Dutch-Bangla Bank PLC</div>
            <div style="font-weight:700;font-size:11.5px;margin-top:2px">CHEQUE BOOK REQUISITION</div>
            <div style="font-size:8.5px;color:#475569">Customer Request Form Through Agent Outlet</div>
        </div>
        <img src="{{ asset('public/img/forms/agent_banking.jpg') }}" alt="" style="height:38px">
    </div>
    <table style="width:100%;border-collapse:collapse;margin-top:5px;background:#EEF3F9;-webkit-print-color-adjust:exact;print-color-adjust:exact"><tbody><tr>
        <td style="{{ $td }};width:38%"><div style="font-size:7px;color:#64748B;font-weight:700">OUTLET / SUB-AGENT</div><div style="font-weight:700;font-size:11px;color:#1D63B4">{{ $f['outlet'] }}</div></td>
        <td style="{{ $td }};width:34%"><div style="font-size:7px;color:#64748B;font-weight:700">LOCATION</div><div style="font-weight:700;font-size:10px;color:#1D63B4">{{ $f['location'] }}</div></td>
        <td style="{{ $td }}"><div style="font-size:7px;color:#64748B;font-weight:700">DATE</div><div style="font-weight:700;font-size:10.5px" data-bind="date">{{ $f['date'] }}</div></td>
    </tr></tbody></table>
    <div style="font-weight:700;font-size:8.5px;color:#475569;margin:4px 0">Please complete the required information clearly. Tick the required cheque book size and preferred collection branch.</div>
    <div style="{{ $bar }}">CUSTOMER &amp; ACCOUNT INFORMATION</div>
    <table style="width:100%;border-collapse:collapse"><tbody>
        <tr><td colspan="2" style="{{ $td }};font-weight:700">A/C Name: <span style="{{ $val }};font-size:12.5px;letter-spacing:.2px">{{ $f['name'] }}</span></td></tr>
        <tr>
            <td style="{{ $td }};font-weight:700;width:52%;height:24px">Agent Banking A/C Number:<div style="{{ $val }};font-size:12.5px;letter-spacing:1px;margin-top:2px">{{ $f['acno'] }}</div></td>
            <td style="{{ $td }};font-weight:700">Mobile Number:<div style="{{ $val }};font-size:12.5px;letter-spacing:.6px;margin-top:2px">{{ $f['mobile'] }}</div></td>
        </tr>
    </tbody></table>
    <div style="height:6px"></div>
    <div style="{{ $bar }}">CHEQUE BOOK REQUEST</div>
    <table style="width:100%;border-collapse:collapse"><tbody>
        <tr>
            <td style="{{ $td }};font-weight:700;width:52%">Processing / Base Branch:<div style="{{ $val }};font-size:12px;margin-top:2px" data-bind="base">{{ $f['base'] }}</div></td>
            <td style="{{ $td }};font-weight:700;border:1.5px solid #B45309;background:#FFF7ED;-webkit-print-color-adjust:exact;print-color-adjust:exact">Preferred Collection Branch (Receiving):<div style="font-family:Arial Black,Arial,sans-serif;font-weight:900;font-size:14.5px;color:#9A3412;padding:0 2px;border-bottom:2px solid #B45309;display:inline-block;margin-top:2px;letter-spacing:.3px;-webkit-print-color-adjust:exact;print-color-adjust:exact" data-bind="collection">{{ $f['collection'] }}</div></td>
        </tr>
        <tr>
            <td style="{{ $td }};font-weight:700">Required Cheque Book Size:
                <div style="margin-top:3px">
                    <span style="margin-right:10px">{{ FS::check($leaves === 20, 'l20') }}20 Leaves</span>
                    <span style="margin-right:10px">{{ FS::check($leaves === 50, 'l50') }}50 Leaves</span>
                    <span style="margin-right:10px">{{ FS::check($leaves === 100, 'l100') }}100 Leaves</span>
                    <span data-other-leaves @if($std) hidden @endif>{{ FS::check(true) }}<span data-bind="leaves">{{ $leaves }}</span> Leaves</span>
                </div>
            </td>
            <td style="{{ $td }};font-weight:700">Request / Reference No.<div style="font-weight:400;color:#64748B">For office use, if applicable</div></td>
        </tr>
    </tbody></table>
    <div style="height:6px"></div>
    <div style="{{ $bar }}">CUSTOMER DECLARATION</div>
    <div style="{{ $B }};font-size:8.5px;color:#1E293B;padding:4px 2px;line-height:1.45">I request Dutch-Bangla Bank PLC to issue the cheque book selected above against my account. I confirm that the information provided in this form is correct.
        <div style="color:#9A4A00;font-weight:700;margin-top:3px">Important Notice: If the cheque book is not collected within 03 (Three) months from the date of issue, it will be destroyed at the customer's risk and responsibility.</div>
    </div>
    <div style="{{ $bar }}">SIGNATURE &amp; AGENT OUTLET AUTHORIZATION</div>
    <table style="width:100%;border-collapse:collapse"><tbody>
        <tr>
            <td style="{{ $td }};width:52%;height:52px;vertical-align:bottom;text-align:center;font-weight:700;font-size:10px">Customer / A/C Holder Signature</td>
            <td rowspan="3" style="{{ $td }};text-align:center;vertical-align:middle">
                <div style="font-family:Arial,sans-serif;color:#1E3A8A;font-weight:900;font-size:12px;letter-spacing:.3px">{{ $f['seal'] }}</div>
                <div style="font-family:Arial,sans-serif;color:#1E3A8A;font-weight:900;font-size:10.5px;letter-spacing:.8px;margin:12px 0 8px">PROPRIETOR</div>
                <div style="font-weight:700;font-size:9.5px">Authorized Signature with Seal of Agent Outlet</div>
                <div style="font-family:Arial,Helvetica,sans-serif;font-weight:800;font-size:10px;color:#475569;margin-top:2px">Outlet A/C No:</div>
                <div style="font-family:'Courier New',Consolas,monospace;font-weight:900;font-size:14px;letter-spacing:2px;color:#1F3A5F;border:1.5px solid #335C91;padding:2px 8px;display:inline-block;margin-top:2px;-webkit-print-color-adjust:exact;print-color-adjust:exact">{{ $f['outletAc'] }}</div>
            </td>
        </tr>
        <tr><td style="{{ $td }};font-weight:700">Name: <span style="{{ $val }};font-size:11px">{{ $f['name'] }}</span></td></tr>
        <tr><td style="{{ $td }};font-weight:700">Mobile: <span style="{{ $val }};font-size:11px">{{ $f['mobile'] }}</span></td></tr>
    </tbody></table>
    <div style="height:6px"></div>
    <div style="{{ $bar }}">FOR BANK / PROCESSING USE ONLY</div>
    <table style="width:100%;border-collapse:collapse;background:#EEF3F9;text-align:center;-webkit-print-color-adjust:exact;print-color-adjust:exact"><tbody>
        <tr>
            <td style="{{ $td }};height:30px;vertical-align:bottom;font-weight:700;width:28%">Received By</td>
            <td style="{{ $td }};vertical-align:bottom;font-weight:700;width:32%">Checked / Verified By</td>
            <td style="{{ $td }};vertical-align:bottom;font-weight:700">Processing / Collection Branch</td>
        </tr>
        <tr>
            <td style="{{ $td }};color:#64748B">Date: __/__/____</td>
            <td style="{{ $td }};color:#64748B">Status: {{ FS::check(false) }} Received {{ FS::check(false) }} Processed</td>
            <td style="{{ $td }};color:#64748B">Delivery: {{ FS::check(false) }} Customer {{ FS::check(false) }} Outlet</td>
        </tr>
    </tbody></table>
    <div style="text-align:center;font-size:8px;color:#64748B;margin-top:4px">For official cheque book requisition processing through Agent Banking outlet.</div>
</div>
