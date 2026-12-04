@php
    $audit = app(\App\Services\DocumentAuditService::class)->data($record);
@endphp
<div style="margin-top:14px;font-family:DejaVu Sans,sans-serif;text-align:left;">
    @foreach(array_chunk($audit['rows'], 3) as $group)
        <table style="width:100%;border-collapse:collapse;table-layout:fixed;margin-bottom:8px;">
            <tr>
                @foreach($group as $row)
                    @php
                        [$ink, $tint] = match ($row['action']) {
                            'Submitted by' => ['#1d4ed8', '#eff6ff'],
                            'Reviewed by', 'Verified by' => ['#6d28d9', '#f5f3ff'],
                            'Approved by', 'Submitted and approved by', 'Paid by' => ['#166534', '#f0fdf4'],
                            'Rejected by' => ['#b42318', '#fef3f2'],
                            'Awaiting review', 'Awaiting approval', 'Returned for correction' => ['#92400e', '#fffbeb'],
                            default => ['#475467', '#f2f4f7'],
                        };
                    @endphp
                    <td style="width:33.33%;vertical-align:top;border:1px solid #d0d5dd;padding:12px;background:#ffffff;">
                        <div style="font-size:9px;font-weight:bold;color:{{ $ink }};background:{{ $tint }};border-left:3px solid {{ $ink }};padding:7px 8px;margin-bottom:12px;">{{ $row['action'] }}</div>
                        <div style="font-size:10px;font-weight:bold;color:#101828;">{{ $row['name'] }}</div>
                        @if($row['department'] ?? null)
                            <div style="font-size:8px;color:#667085;margin-top:3px;">{{ $row['department'] }}</div>
                        @endif
                        @if(!in_array($row['position'], ['Historical role not recorded', '—']))
                            <div style="font-size:8px;color:#667085;margin-top:3px;">{{ $row['position'] }}</div>
                        @endif
                        <div style="font-size:8px;color:#475467;margin-top:10px;padding-top:8px;border-top:1px solid #eaecf0;">
                            {{ $row['date'] ?? 'Date / time not recorded' }}
                            @if($row['date'])<br>{{ config('app.timezone') }}@endif
                        </div>
                        @if($row['note'])
                            <div style="font-size:8px;color:#475467;margin-top:8px;">{{ $row['note'] }}</div>
                        @endif
                    </td>
                @endforeach
                @for($i = count($group); $i < 3; $i++)
                    <td style="width:33.33%;border:0;"></td>
                @endfor
            </tr>
        </table>
    @endforeach
    <p style="font-size:7px;color:#667085;margin-top:8px;">Recorded electronically · <a href="{{ $audit['url'] }}" style="color:#475467;">Verify document</a> (sign-in required)</p>
</div>
