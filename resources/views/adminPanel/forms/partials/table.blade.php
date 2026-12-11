{{-- ফর্মের তালিকা: হাব আর রেজিস্টার দুই জায়গায় --}}
@php use App\Support\BnFormat; $showCustomer = $showCustomer ?? true; @endphp
<div class="bm-table-wrap">
    <table class="bm-table bm-form-table">
        <thead>
            <tr>
                <th scope="col">তারিখ</th>
                @if($showCustomer)<th scope="col">গ্রাহক</th>@endif
                <th scope="col">ফর্ম</th>
                <th scope="col">বিস্তারিত</th>
                <th scope="col">অবস্থা</th>
                <th scope="col">খেয়াল রাখুন</th>
                <th scope="col" class="bm-actions"><span class="visually-hidden">কাজ</span></th>
            </tr>
        </thead>
        <tbody>
            @foreach($forms as $form)
                @php
                    $d = $form->data ?? [];
                    $days = $form->chequeDaysLeft();
                    $steps = $form->steps();
                    $idx = $form->stepIndex();
                @endphp
                <tr>
                    <td data-order="{{ $form->form_date?->timestamp }}" class="text-nowrap">{{ BnFormat::dayMonth($form->form_date) }}</td>
                    @if($showCustomer)
                        <td><strong class="d-block">{{ $d['name'] ?? '—' }}</strong><small class="bm-mono text-muted">{{ $d['acno'] ?? '' }}</small></td>
                    @endif
                    <td><span class="bm-tag bm-c-{{ $form->typePalette() }}">{{ $form->typeLabel() }}</span></td>
                    <td class="text-muted">{{ $form->summary() }}</td>
                    <td>
                        @if($form->status === 'cancelled')
                            <span class="bm-tag bm-c-system">বাতিল</span>
                        @else
                            <span class="bm-steps-dots" aria-hidden="true">
                                @foreach($steps as $i => $s)
                                    <i class="{{ $i <= $idx ? 'is-done' : '' }}"></i>@if(!$loop->last)<b class="{{ $i < $idx ? 'is-done' : '' }}"></b>@endif
                                @endforeach
                            </span>
                            <strong class="d-block small">{{ $form->statusLabel() }}</strong>
                        @endif
                    </td>
                    <td>
                        @if($days !== null)
                            <span class="{{ $days <= 15 ? 'bm-text-danger' : 'text-muted' }} small">{{ $days >= 0 ? 'নষ্টের আগে ' . BnFormat::digits($days) . ' দিন বাকি' : 'সময় পেরিয়ে গেছে' }}</span>
                        @elseif($form->status === 'arrived' && $form->arrived_at)
                            <span class="small text-muted">এসেছে {{ BnFormat::dayMonth($form->arrived_at) }}</span>
                        @elseif($form->status === 'done' && $form->done_at)
                            <span class="small text-muted">{{ $form->form_type === 'dormant' ? 'চালু' : 'নিয়েছেন' }} {{ BnFormat::dayMonth($form->done_at) }}</span>
                        @elseif($form->status === 'sent' && $form->sent_at)
                            <span class="small text-muted">পাঠানো {{ BnFormat::dayMonth($form->sent_at) }}</span>
                        @else
                            <span class="text-muted">—</span>
                        @endif
                    </td>
                    <td class="bm-actions">
                        @if($form->nextActionLabel())
                            <form method="POST" action="{{ route('accountFormStatus', ['form' => $form->id]) }}" class="d-inline">
                                @csrf
                                <input type="hidden" name="action" value="next">
                                <button type="submit" class="bm-btn bm-btn-ghost bm-btn-sm bm-next-step">{{ $form->nextActionLabel() }}</button>
                            </form>
                        @endif
                        <a href="{{ route('accountFormPrint', ['form' => $form->id]) }}" class="bm-icon-btn" aria-label="{{ $form->typeLabel() }} — আবার প্রিন্ট" title="আবার প্রিন্ট"><i class="fa-solid fa-print" aria-hidden="true"></i></a>
                        @if($form->isOpen())
                            <form method="POST" action="{{ route('accountFormStatus', ['form' => $form->id]) }}" class="d-inline" onsubmit="return confirm('এই ফর্মটি বাতিল করবেন?');">
                                @csrf
                                <input type="hidden" name="action" value="cancel">
                                <button type="submit" class="bm-icon-btn" aria-label="{{ $form->typeLabel() }} — বাতিল" title="বাতিল"><i class="fa-solid fa-ban" aria-hidden="true"></i></button>
                            </form>
                        @endif
                    </td>
                </tr>
            @endforeach
        </tbody>
    </table>
</div>
