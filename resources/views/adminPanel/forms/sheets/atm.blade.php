{{-- এটিএম / ডেবিট কার্ড রিকুইজিশন — A4 খাড়া, এক পাতা --}}
@php
    use App\Support\FormSheet as FS;
    $new = ($f['kind'] ?? 'new') === 'new';
    $rep = !$new;
    $cell = 'border:1px solid #333;padding:8px 8px;vertical-align:top';
    $bk = 'border:1px solid #333;padding:7px 6px;';
@endphp
<div class="fs-sheet fs-a4" style="width:794px;height:1123px;background:#fff;box-sizing:border-box;padding:22px;font-family:Arial,Helvetica,sans-serif;color:#111;position:relative">
<div style="border:1.5px solid #222;height:100%;box-sizing:border-box;padding:16px 22px 12px;position:relative;display:flex;flex-direction:column">
    <div style="position:absolute;right:20px;top:12px;transform:rotate(-8deg);border:3px solid #B91C1C;border-radius:10px;padding:3px 12px 5px;text-align:center;color:#B91C1C;background:#FFFBEB;box-shadow:0 0 0 2px #fff,0 0 0 3.5px #B91C1C">
        <div style="font-size:9px;font-weight:700;letter-spacing:1.2px">RECEIVING BRANCH</div>
        <div style="font-size:34px;font-weight:900;line-height:1;letter-spacing:2px" data-bind="branch">{{ $f['branch'] }}</div>
    </div>
    <div style="display:flex;align-items:center;justify-content:center;gap:10px">
        <img src="{{ asset('public/img/forms/dbbl_gray.png') }}" alt="" style="height:46px">
        <div>
            <div style="font-weight:700;font-size:29px;letter-spacing:-.2px">Dutch-Bangla Bank PLC</div>
            <div style="background:#111;color:#fff;font-weight:700;font-size:12.5px;text-align:center;padding:2px 0;letter-spacing:.3px;-webkit-print-color-adjust:exact;print-color-adjust:exact">ATM/Debit Card Requisition Form</div>
        </div>
    </div>
    <div style="display:flex;gap:12px;margin-top:20px;align-items:flex-start">
        <div style="width:178px;font-size:11px;font-weight:700;line-height:1.5">
            <div style="margin-top:8px">Date: <span data-bind="date">{{ $f['date'] }}</span></div>
            <div style="margin-top:14px">Manager Branch:</div>
            <div style="font-weight:400;text-decoration:underline;margin-top:4px">{{ $f['managerBranch'] }}</div>
        </div>
        <table style="flex:1 1 auto;border-collapse:collapse;font-size:13.5px"><tbody>
            <tr><th scope="row" style="border:1px solid #333;background:#F2F2F2;text-align:left;padding:6px 8px;width:36%">Account Number</th><td style="border:1px solid #333;padding:6px 10px;font-weight:700;font-size:15px;letter-spacing:.6px">{{ $f['acno'] }}</td></tr>
            <tr><th scope="row" style="border:1px solid #333;background:#F2F2F2;text-align:left;padding:6px 8px">Account Name</th><td style="border:1px solid #333;padding:6px 10px;font-weight:700;font-size:15px">{{ $f['name'] }}</td></tr>
            <tr><th scope="row" style="border:1px solid #333;background:#F2F2F2;text-align:left;padding:6px 8px">Cell No</th><td style="border:1px solid #333;padding:6px 10px;font-weight:700;font-size:15px">{{ $f['mobile'] }}</td></tr>
        </tbody></table>
    </div>
    <div style="font-size:11px;margin:18px 0 6px"><b>A.&nbsp; Debit Card &amp;PIN Related Service Request(s):</b> Kindly execute the following service request(s) as indicated with (√) below:</div>
    <div style="position:relative">
        <img src="{{ asset('public/img/forms/dbbl_gray.png') }}" alt="" style="position:absolute;left:50%;top:50%;width:420px;transform:translate(-45%,-50%);opacity:.13;pointer-events:none">
        <table style="width:100%;border-collapse:collapse;font-size:11px;position:relative"><tbody>
            <tr>
                <td rowspan="6" style="{{ $cell }};width:118px;vertical-align:middle">
                    <div style="font-weight:700;margin-bottom:34px">Nexus Multi Currency Visa Debit Card</div>
                    <div style="margin:3px 0">{{ FS::check($new, 'new') }} New Apply</div>
                    <div style="margin:3px 0">{{ FS::check(false) }} Cancel</div>
                    <div style="margin:3px 0">{{ FS::check($rep, 'replace') }} Replace</div>
                    <div style="margin:3px 0">{{ FS::check(false) }} Reactivate</div>
                    <div style="margin:3px 0">{{ FS::check(false) }} Link Existing Debit Card</div>
                    <div style="margin:3px 0">{{ FS::check(false) }} PIN Reissue</div>
                </td>
                <td style="{{ $cell }};font-weight:700;font-size:13px;width:42%">{{ FS::check($new, 'new') }} Apply for New Card</td>
                <td style="{{ $cell }};font-weight:700;font-size:13px">Receiving Branch: <span data-bind="branch" style="display:inline-block;margin-left:6px;padding:1px 10px;border:2px solid #B91C1C;border-radius:6px;background:#FEF3C7;color:#B91C1C;font-weight:900;font-size:16px;letter-spacing:1px">{{ $f['branch'] }}</span></td>
            </tr>
            <tr><td colspan="2" style="{{ $cell }}"><div style="font-weight:700;margin-bottom:5px">Name to be printed on the NEW card:</div>{{ FS::boxes($f['cardName'], 22, 21, 22, 13, 'cardName') }}</td></tr>
            <tr>
                <td style="{{ $cell }}"><div style="font-weight:700">{{ FS::check($rep, 'replace') }} Cancel/Replace the following card</div><div style="text-decoration:underline;margin:3px 0 5px">Replace Debit Card No:</div>{{ FS::boxes($rep ? $f['oldCard'] : '', 16, 19, 21, 12, 'oldCard') }}</td>
                <td style="{{ $cell }}"><div style="font-weight:700">○&nbsp; Reason for Cancellation/Replacement:</div><div style="margin-top:8px;font-weight:700;color:#0B3B8C" data-bind="reason">{{ $rep ? $f['reason'] : '' }}</div></td>
            </tr>
            <tr>
                <td style="{{ $cell }}"><div style="font-weight:700">{{ FS::check(false) }} Reactivate Blocked Card</div><div style="text-decoration:underline;margin:3px 0 5px">Reactivated Debit Card No:</div>{{ FS::boxes('', 16, 19, 21, 12) }}</td>
                <td style="{{ $cell }}"><div style="font-weight:700">○&nbsp; Reason for Reactivation:</div></td>
            </tr>
            <tr><td colspan="2" style="{{ $cell }}">
                <div style="font-weight:700;font-size:12.5px">{{ FS::check(false) }} Link Account to Existing Debit Card</div>
                <div style="display:flex;justify-content:space-between;gap:8px;margin-top:5px">
                    <div><div style="text-decoration:underline;margin-bottom:4px">Account number to be linked:</div>{{ FS::boxes('', 13, 18, 20, 12) }}</div>
                    <div><div style="text-decoration:underline;margin-bottom:4px">Link to Debit Card No:</div>{{ FS::boxes('', 16, 15, 20, 11) }}</div>
                </div>
            </td></tr>
            <tr><td colspan="2" style="{{ $cell }}"><div style="display:flex;align-items:center;gap:10px"><div style="font-weight:700;width:150px">{{ FS::check(false) }} Reissue PIN of the following Debit Card:</div>{{ FS::boxes('', 16, 19, 21, 12) }}</div></td></tr>
        </tbody></table>
    </div>
    <div style="font-size:11px;margin:16px 0 14px;line-height:1.45">I/We hereby authorize the bank to carry out the service request by deducting necessary fees and charges from my/our above mentioned account as per the Bank's prevailing policies and relevant government regulations:</div>
    <table style="width:100%;border-collapse:collapse;font-size:12px"><tbody><tr>
        <td style="border:1px solid #333;height:80px;vertical-align:top;padding:5px 7px;width:50%;font-weight:700">1<sup>st</sup> Account Holder (Signature)</td>
        <td style="border:1px solid #333;vertical-align:top;padding:5px 7px;font-weight:700">2<sup>nd</sup> Account Holder (Signature)</td>
    </tr></tbody></table>
    <table style="width:100%;border-collapse:collapse;font-size:11px;margin-top:14px"><tbody>
        <tr><th colspan="4" scope="col" style="border:1px solid #333;padding:3px;font-weight:700">For Bank Use Only</th></tr>
        <tr>
            <td style="{{ $bk }}font-weight:700;width:18%">{{ FS::check(false) }} Physical Presence</td>
            <td style="{{ $bk }}font-weight:700;width:16%">Yes {{ FS::check(false) }} &nbsp;&nbsp; No {{ FS::check(false) }}</td>
            <td rowspan="3" style="{{ $bk }}text-align:center;vertical-align:bottom;font-weight:700;width:33%">Action Taken By<br>(Seal &amp; Signature with Date)</td>
            <td rowspan="3" style="{{ $bk }}text-align:center;vertical-align:bottom;font-weight:700">Authorized Officer<br>(Seal &amp; Signature with Date)</td>
        </tr>
        <tr><td style="{{ $bk }}font-weight:700">{{ FS::check(false) }} Charge Realized</td><td style="{{ $bk }}font-weight:700">BDT</td></tr>
        <tr><td style="{{ $bk }}font-weight:700">{{ FS::check(false) }} Waived</td><td style="{{ $bk }}font-weight:700">BDT</td></tr>
    </tbody></table>
    <div style="margin-top:auto;align-self:flex-end;text-align:center;color:#1E3A8A;font-weight:900;line-height:1.25;padding-right:4px">
        <div style="font-size:15px;letter-spacing:.4px">{{ $f['seal'] }}</div>
        <div style="height:20px"></div>
        <div style="font-size:13px;letter-spacing:1px">PROPRIETOR</div>
    </div>
</div>
</div>
