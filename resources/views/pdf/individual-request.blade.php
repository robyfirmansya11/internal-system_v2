<!DOCTYPE html><html lang="en"><head><meta charset="utf-8"><title>{{ $title }}</title>
<style>@page{margin:35px}body{font-family:DejaVu Sans,sans-serif;font-size:11px;color:#172b4d}h1{font-size:21px;margin:0 0 6px}h2{font-size:13px;margin:25px 0 10px}.header{width:100%;border-bottom:2px solid #465fff;padding-bottom:16px;margin-bottom:24px}.logo{width:70px;height:70px}.subtitle{color:#667085;font-size:10px}.fields{width:100%;border-collapse:collapse;table-layout:fixed}.fields th,.fields td{padding:11px;border:1px solid #d0d5dd;text-align:left;vertical-align:top;overflow-wrap:break-word;word-wrap:break-word}.fields th{width:30%;background:#f2f4f7;font-weight:normal;color:#475467}.notes{white-space:pre-wrap}.history{width:100%;border-collapse:collapse;font-size:10px}.history th,.history td{padding:9px;border:1px solid #d0d5dd;text-align:left}.history th{background:#f2f4f7}tr{page-break-inside:avoid}.footer{margin-top:25px;border-top:1px solid #d0d5dd;padding-top:10px;font-size:9px;color:#667085}</style>@include('pdf.partials.corporate-style')
</head><body>
<table class="header"><tr><td><h1>{{ $title }}</h1><span class="subtitle">Internal System · Request #{{ $record->id }}</span></td><td style="text-align:right"><img class="logo" src="{{ public_path('Logo_InSys.png') }}" alt="InSys"></td></tr></table>
<table class="fields"><tr><th>Requested by</th><td>{{ $record->user->name }}</td></tr><tr><th>Department</th><td>{{ $record->department?->nama_department ?? '—' }}</td></tr><tr><th>Submitted on</th><td>{{ $record->created_at?->format('d M Y, H:i') }}</td></tr><tr><th>Status / stage</th><td>{{ $record->status }} / {{ $record->approval_level }}</td></tr>
@foreach($fields as $field=>$label)
@php
$value=$record->getAttribute($field);
if ($value instanceof \Carbon\CarbonInterface) $value=$value->format(in_array($field,['tanggal','tanggal_lembur']) ? 'd M Y' : 'H:i');
if ($field==='uang_makan' && $value!==null) $value=number_format((float)$value,0,',','.');
@endphp
<tr><th>{{ $label }}</th><td class="notes">{{ $value ?? '—' }}</td></tr>
@endforeach</table>
@include('pdf.partials.document-audit')
<p class="footer">Generated {{ now()->format('d M Y, H:i') }} · Current status: {{ $record->status }}. This document reflects the request at the time of printing.</p></body></html>
