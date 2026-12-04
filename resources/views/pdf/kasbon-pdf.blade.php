<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Kasbon / Loan Note</title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        body {
            font-family: 'Times New Roman', 'Times', 'serif', 'Arial', 'sans-serif', 'DejaVu Sans', sans-serif;
            font-size: 10px;
            color: #000;
            padding: 20px;
            background: #fff;
        }
        .document {
            max-width: 900px;
            margin: auto;
            padding: 20px;
        }
        .header {
            text-align: center;
            margin-bottom: 16px;
        }
        .header h1 {
            font-size: 15px;
            font-weight: bold;
            letter-spacing: 4px;
            text-transform: uppercase;
        }
        .header h2 {
            font-size: 11px;
            font-weight: normal;
            letter-spacing: 3px;
            text-transform: uppercase;
        }

        /* Meta row: PT + tanggal kotak */
        .meta-table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 8px;
        }
        .meta-table td {
            border: none;
            padding: 2px 0;
            font-size: 10px;
        }
        .tanggal-box {
            display: inline-block;
            border: 1px solid #d0d5dd;
            padding: 1px 8px;
            min-width: 28px;
            text-align: center;
        }

        /* Main info table */
        table.main {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 8px;
        }
        table.main td {
            border: 1px solid #d0d5dd;
            padding: 6px 8px;
            vertical-align: top;
            font-size: 10px;
        }
        table.main td.label {
            background-color: #eff6ff;
            font-weight: bold;
            width: 28%;
        }
        td.keterangan-cell {
            height: 60px;
        }

        /* Signature section */
        .signature-section {
            margin-top: 16px;
        }
        .signature-table {
            width: 100%;
            border-collapse: collapse;
        }
        .signature-table td {
            border: 1px solid #d0d5dd;
            text-align: center;
            padding: 5px;
            width: 20%;
            vertical-align: top;
        }
        .signature-space {
            height: 50px;
            position: relative;
        }
        .approval-stamp {
            position: absolute;
            top: 50%;
            left: 50%;
            transform: translate(-50%, -50%) rotate(-15deg);
            border: 3px solid;
            border-radius: 6px;
            padding: 3px 10px;
            font-size: 12px;
            font-weight: bold;
            letter-spacing: 2px;
            opacity: 0.6;
            white-space: nowrap;
        }
        .signature-name {
            font-size: 10px;
            border-top: 1px solid #d0d5dd;
            padding-top: 3px;
            margin-top: 3px;
        }
        .signature-title {
            font-size: 8px;
            margin-top: 2px;
            font-style: italic;
        }
    </style>
@include('pdf.partials.corporate-style')
</head>
<body>
<div class="document">

    {{-- HEADER --}}
    <div class="header">
        <h1>K A S B O N</h1>
        <h2>L O A N &nbsp; N O T E</h2>
    </div>

    {{-- META: PT & TANGGAL --}}
    <table class="meta-table">
        <tr>
            <td style="width: 60%; text-align: left;">
                <strong>PT:</strong> {{ $record->company?->kode ?? '-' }}
            </td>
            <td style="text-align: right;">
                D <span class="tanggal-box">{{ $record->tanggal?->format('d') }}</span>
                &nbsp;M <span class="tanggal-box">{{ $record->tanggal?->format('m') }}</span>
                &nbsp;Y <span class="tanggal-box">{{ $record->tanggal?->format('Y') }}</span>
            </td>
        </tr>
    </table>

    {{-- INFO UTAMA --}}
    <table class="main">
        <tr>
            <td class="label">Nama / Name</td>
            <td colspan="3">{{ $record->user?->name ?? '-' }}</td>
            <td class="label" style="width: 18%;">Department</td>
            <td>{{ $record->department?->nama_department ?? '-' }}</td>
        </tr>
        <tr>
            <td class="label">Keterangan / Description</td>
            <td colspan="5" class="keterangan-cell">{{ $record->keterangan ?? '-' }}</td>
        </tr>
        <tr>
            <td class="label">Jumlah Dana / Amount</td>
            <td colspan="5">IDR {{ number_format($record->jumlah_dana ?? 0, 0, ',', '.') }}</td>
        </tr>
        <tr>
            <td class="label">Terbilang / In Words</td>
            <td colspan="5" style="font-style: italic;">{{ $record->terbilang ?? '-' }}</td>
        </tr>
        <tr>
            <td class="label">
                Informasi Transfer Dana<br>
                <span style="font-weight: normal; font-size: 8px;">Fund Transfer Information</span>
            </td>
            <td colspan="5">{{ $record->informasi_transfer ?? '-' }}</td>
        </tr>

        @if($record->isRejected() && $record->rejected_note)
        <tr>
            <td class="label" style="color:#dc2626;">Catatan Penolakan / Rejected Note</td>
            <td colspan="5" style="color:#dc2626;">{{ $record->rejected_note }}</td>
        </tr>
        @endif
    </table>

@php
    // Tentukan siapa yang menolak berdasarkan jabatan rejector,
    // karena approval_level sudah ditimpa jadi -1 saat reject
    // sehingga tidak bisa dipakai lagi untuk menentukan level penolakan.
    $isCancelled = $record->isCancelled();

    $rejectorIsLevel2 = $record->isRejected()
        && $record->rejector
        && $record->rejector->jabatan === \App\Models\Kasbon::LEVEL2_JABATAN;

    $rejectorIsAtasan = $record->isRejected() && ! $rejectorIsLevel2;

    // Atasan ditentukan dari profile pemohon, bukan dari kolom approverManager
    // (yang tidak ada di model dan tidak mencerminkan department pemohon
    // saat satu manager membawahi banyak department).
    $atasanPemohon = $record->user?->profile?->atasan;
    $jabatanPemohon = $record->user?->jabatan;
    // Kolom Checked by selalu menampilkan atasan pemohon. Untuk Manager yang
    // langsung ke Finance Manager, Finance Manager yang juga menjadi atasan
    // akan terlihat sebagai pemeriksa setelah persetujuan akhir selesai.
    $managerMengajukan = $jabatanPemohon === 'Manager';
    $pemeriksa = $atasanPemohon ?? $record->approverManager;
    $managerSudahDisetujuiFinance = $managerMengajukan
        && $record->isApproved()
        && (bool) $record->approved_by;
    $labelPemohon = in_array($jabatanPemohon, ['Manager', 'Finance Manager'], true)
        ? $jabatanPemohon
        : $record->department?->nama_department;
@endphp

{{-- TANDA TANGAN --}}
<div class="signature-section">
@include('pdf.partials.document-audit')
</div>

</div>
</body>
</html>
