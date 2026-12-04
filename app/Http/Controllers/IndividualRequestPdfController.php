<?php
namespace App\Http\Controllers;

use App\Models\{Keterlambatan, Lembur};
use Barryvdh\DomPDF\Facade\Pdf;

class IndividualRequestPdfController extends Controller
{
    use Concerns\AuthorizesDocumentAccess;

    public function late(Keterlambatan $record)
    {
        return $this->render($record, 'Late Working Permit', [
            'tanggal' => 'Date', 'jam_masuk' => 'Clock-in time', 'alasan' => 'Reason',
        ]);
    }

    public function overtime(Lembur $record)
    {
        return $this->render($record, 'Overtime Request', [
            'tanggal_lembur' => 'Overtime date', 'mulai_kerja' => 'Work start',
            'selesai_kerja' => 'Work end', 'mulai_lembur' => 'Overtime start',
            'selesai_lembur' => 'Overtime end', 'jumlah_jam_lembur' => 'Overtime hours',
            'uang_makan' => 'Meal allowance (IDR)', 'uraian_pekerjaan' => 'Work description',
        ]);
    }

    private function render($record, string $title, array $fields)
    {
        $this->authorizeDocumentAccess($record);
        $record->load(['user.profile.atasan', 'department', 'approvalHistories.user']);
        return Pdf::loadView('pdf.individual-request', compact('record', 'title', 'fields'))
            ->setPaper('a4', 'portrait')->stream(str_replace(' ', '-', $title).'-'.$record->id.'.pdf', ['Attachment' => false]);
    }
}
