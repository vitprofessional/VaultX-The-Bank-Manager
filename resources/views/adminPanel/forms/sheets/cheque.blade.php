{{-- চেক বই রিকুইজিশন — A4 আড়াআড়ি, দুই কপি, মাঝে কাটার দাগ --}}
<div class="fs-sheet fs-a4-land" style="width:1123px;height:794px;background:#fff;box-sizing:border-box;padding:28px 14px 14px;display:flex;position:relative">
    <div style="flex:1 1 0;min-width:0;padding-right:14px">@include('adminPanel.forms.sheets.cheque-copy', ['copyLabel' => 'কপি ১ · ব্যাংকে জমা'])</div>
    <div style="width:0;border-left:1.5px dashed #94A3B8;position:relative"><span style="position:absolute;left:50%;top:50%;transform:translate(-50%,-50%) rotate(90deg);background:#fff;padding:2px 0;color:#94A3B8;font-size:14px">✂</span></div>
    <div style="flex:1 1 0;min-width:0;padding-left:14px">@include('adminPanel.forms.sheets.cheque-copy', ['copyLabel' => 'কপি ২ · আউটলেটের রেকর্ড'])</div>
</div>
