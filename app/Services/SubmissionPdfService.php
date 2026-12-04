<?php
namespace App\Services;

use App\Models\{FormCuti, Kasbon, Keterlambatan, Lembur, MealClaim, NotaPenggantianBiaya, PerjalananDinas, PermohonanStempel, SuratPerintahBayar};
use Illuminate\Database\Eloquent\Model;

class SubmissionPdfService
{
    public function url(Model $record): ?string
    {
        $route = match ($record::class) {
            FormCuti::class => 'cuti.print',
            Kasbon::class => 'kasbon.pdf',
            Keterlambatan::class => 'late-permit.pdf',
            Lembur::class => 'overtime-request.pdf',
            MealClaim::class => 'meal-claim.pdf',
            NotaPenggantianBiaya::class => 'nota-penggantian-biaya.pdf',
            PerjalananDinas::class => 'perjalanan-dinas.pdf',
            PermohonanStempel::class => 'permohonan-stempel.print',
            SuratPerintahBayar::class => 'spb.pdf',
            default => null,
        };
        return $route ? route($route, $record->getKey()) : null;
    }
}
