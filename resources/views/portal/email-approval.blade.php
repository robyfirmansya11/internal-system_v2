<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><meta name="referrer" content="no-referrer">
    <title>Request details · Internal System</title>
    <link rel="stylesheet" href="{{ asset('css/portal.css') }}">
    <link rel="stylesheet" href="{{ asset('css/portal-approval.css') }}?v={{ filemtime(public_path('css/portal-approval.css')) }}">
    <script src="{{ asset('js/portal-theme.js') }}?v={{ filemtime(public_path('js/portal-theme.js')) }}"></script>
</head>
<body class="approval-page">
@php
    $documentName = match(class_basename($record)) {
        'Keterlambatan' => 'Late Working Permit', 'FormCuti' => 'Leave Request', 'Lembur' => 'Overtime Request',
        'Kasbon' => 'Loan Note', 'PerjalananDinas' => 'Travel Reimbursement', 'PermohonanStempel' => 'Stamp Application',
        'SuratPerintahBayar' => 'Payment Application', 'NotaPenggantianBiaya' => 'Expense Reimbursement', 'MealClaim' => 'Meal Claim',
        default => class_basename($record),
    };
    $formatValue = function ($field, $value) {
        if (in_array($field, ['jumlah_dana', 'jumlah_total', 'total_amount'])) return 'Rp '.number_format((float) $value, 0, ',', '.');
        if ($value instanceof \Carbon\CarbonInterface) return $value->translatedFormat($field === 'jam_masuk' ? 'H:i' : 'd F Y');
        return $value;
    };
@endphp
<header class="approval-topbar"><a href="{{ route('portal.dashboard') }}"><img src="{{ asset('Logo_InSys.png') }}" alt="Internal System"></a><span>Workspace <span aria-hidden="true">/</span> Approval</span><button type="button" class="approval-theme" data-theme-toggle aria-label="Toggle theme" aria-pressed="false">◐</button></header>
<main class="approval-main">
    <a class="approval-back" href="{{ route('portal.dashboard') }}">← Back to dashboard</a>
    <div class="approval-heading"><div><p class="eyebrow">REVIEW &amp; CONFIRM</p><h1>{{ $documentName }}</h1><p>Review the request details before making your decision.</p></div><span class="approval-status">{{ __($record->status) }}</span></div>
    @if($errors->any())<div class="approval-errors" role="alert"><strong>Your decision has not been saved</strong><ul>@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>@endif
    <div class="approval-layout">
        <div class="approval-content">
            <section class="card approval-card">
                <div class="approval-person"><span class="approval-avatar">{{ mb_substr($record->user->name, 0, 1) }}</span><div><small>REQUESTED BY</small><h2>{{ $record->user->name }}</h2><p>{{ $record->user->jabatan ?: 'Employee' }}</p></div><span class="approval-reference">#{{ $record->id }}</span></div>
                <div class="approval-meta"><div><span>Submitted on</span><strong>{{ $record->created_at?->translatedFormat('d F Y, H:i') ?? '—' }}</strong></div><div><span>Approval stage</span><strong>Stage {{ $record->approval_level }}</strong></div></div>
            </section>
            <section class="card approval-card"><h2>Request details</h2><p class="approval-caption">The latest request information saved in the system.</p><dl class="approval-fields">
                @foreach(['tanggal'=>'Date','tanggal_mulai'=>'Start date','tanggal_selesai'=>'End date','claim_date'=>'Claim date','jam_masuk'=>'Clock-in time','jenis_cuti'=>'Leave type','jumlah_hari'=>'Number of days','jumlah_jam_lembur'=>'Overtime hours','jumlah_dana'=>'Amount','jumlah_total'=>'Total','total_amount'=>'Claim total','no_invoice'=>'Invoice number','tujuan'=>'Purpose','keterangan'=>'Description','alasan'=>'Reason','employee_note'=>'Requester notes'] as $field => $label)
                    @if(filled($record->getAttribute($field)))<div @class(['approval-field-wide' => in_array($field, ['keterangan','alasan','employee_note'])])><dt>{{ $label }}</dt><dd>{{ $formatValue($field, $record->getAttribute($field)) }}</dd></div>@endif
                @endforeach
            </dl></section>
            @if($pdfUrl)
            <section class="card approval-card approval-document">
                <div class="approval-document-heading"><div><h2>Request document</h2><p class="approval-caption">Review the complete request and approval details in the printable PDF.</p></div><a class="button" href="{{ $pdfUrl }}" target="_blank" rel="noopener noreferrer">@svg('heroicon-o-printer', 'icon') View / Print PDF</a></div>
                <details class="approval-pdf-preview"><summary>Preview PDF</summary><iframe src="{{ $pdfUrl }}" title="{{ $documentName }} PDF preview" loading="lazy"></iframe><p>If the preview is unavailable, select View / Print PDF to open it in a new tab.</p></details>
            </section>
            @endif
            <section class="card approval-card"><h2>Workflow history</h2><ol class="approval-timeline"><li><span class="approval-dot"></span><div><strong>Request submitted</strong><p>{{ $record->user->name }} · {{ $record->created_at?->format('d M Y, H:i') }}</p></div></li>
                @foreach($history->reverse() as $entry)<li><span class="approval-dot"></span><div><strong>{{ __($entry->action) }}</strong><p>{{ $entry->user?->name ?? 'System' }} · {{ $entry->created_at?->format('d M Y, H:i') }}</p>@if($entry->note)<p>{{ $entry->note }}</p>@endif</div></li>@endforeach
            </ol></section>
        </div>
        <aside class="card approval-card approval-decision"><span class="approval-decision-icon">@svg('heroicon-o-shield-check', 'icon')</span><h2>Your decision</h2><p>Signed in as <strong>{{ auth()->user()->name }}</strong>. Choose an action for this request.</p>
            <details class="approval-choice" @if($action === 'approve') open @endif><summary class="approval-approve">@svg('heroicon-o-check', 'icon') Approve request <span>⌄</span></summary>
                <form method="POST" action="{{ $decisionUrls['approve'] }}">@csrf<p>Approval will proceed according to the request workflow.</p><label class="approval-confirm"><input type="checkbox" name="confirmed" value="1" required> <span>I have reviewed and approve this request.</span></label><button class="button" type="submit">Confirm approval</button></form>
            </details>
            <details class="approval-choice" @if($action === 'reject') open @endif><summary class="approval-reject">@svg('heroicon-o-x-mark', 'icon') Reject request <span>⌄</span></summary>
                <form method="POST" action="{{ $decisionUrls['reject'] }}">@csrf<label class="approval-note">Reason for rejection <span>(required)</span><textarea name="note" required maxlength="500" rows="4" placeholder="Explain the reason so the requester can take appropriate action…">{{ old('note') }}</textarea></label><small>Maximum 500 characters.</small><label class="approval-confirm"><input type="checkbox" name="confirmed" value="1" required> <span>I confirm that I want to reject this request.</span></label><button class="button approval-danger" type="submit">Confirm rejection</button></form>
            </details>
            <div class="approval-security">@svg('heroicon-o-lock-closed', 'icon')<span>Your decision will be recorded in the workflow history. @if($record instanceof \App\Models\FormCuti) Leave requests must be approved within 24 hours of submission. Approval deadline: {{ $record->created_at->copy()->addHours(24)->format('d M Y, H:i') }}. @endif</span></div>
        </aside>
    </div><footer>Internal System <span>Request approval</span></footer>
</main></body></html>
