<?php

namespace App\Models;

use App\Traits\HasApprovalWorkflow;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class SuratPerintahBayar extends Model
{
    use HasApprovalWorkflow, SoftDeletes;

    /**
     * Approval: Atasan (level 1) â†’ Finance Manager (level 2).
     */
    const APPROVAL_LEVELS = 2;

    const LEVEL2_JABATAN = 'Finance Manager';

    protected $fillable = [
        'company_id',
        'user_id',
        'department_id',
        'tanggal_penagihan',
        'tanggal_jatuhtempo',
        'no_invoice',
        'jumlah',
        'ppn',
        'pph',
        'admin',
        'jumlah_total',
        'terbilang',
        'pembayaran_tahap',
        'jumlah_lampiran',
        'keterangan',
        'informasi_transfer',
        'lampiran',
        'status',
        'approval_level',
        'approved_by',
        'approved_at',
        'approved_by_manager',
        'approved_manager_at',
        'rejected_by',
        'rejected_at',
        'rejected_note',
        'cancelled_by',
        'cancelled_at',
        'payment_receipt',
        'paid_by',
        'paid_at',
        'customer',
    ];

    protected $casts = [
        'tanggal_penagihan' => 'date',
        'tanggal_jatuhtempo' => 'date',
        'jumlah' => 'float',
        'ppn' => 'float',
        'pph' => 'float',
        'admin' => 'float',
        'jumlah_total' => 'float',
        'approved_at' => 'datetime',
        'approved_manager_at' => 'datetime',
        'rejected_at' => 'datetime',
        'cancelled_at' => 'datetime',
        'paid_at' => 'datetime',

    ];

    /*
    |--------------------------------------------------------------------------
    | RELATIONS
    |--------------------------------------------------------------------------
    */

    /** Perusahaan terkait SPB */
    public function company(): BelongsTo
    {
        return $this->belongsTo(Company::class);
    }

    /** Karyawan yang mengajukan */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /** Department karyawan */
    public function department(): BelongsTo
    {
        return $this->belongsTo(Department::class);
    }

    /** User yang approve final (level 2) */
    public function approver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approved_by');
    }

    /** User yang approve sebagai atasan (level 1) */
    public function approverManager(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approved_by_manager');
    }

    /** User yang menolak */
    public function rejector(): BelongsTo
    {
        return $this->belongsTo(User::class, 'rejected_by');
    }

    /*
    |--------------------------------------------------------------------------
    | HELPERS
    |--------------------------------------------------------------------------
    */

    /**
     * Form di-lock kalau sudah tidak Submitted.
     * Menggunakan isSubmitted() dari trait.
     */
    public function isLocked(): bool
    {
        // Form di-lock hanya kalau sudah Approved, Rejected, atau Cancelled
        return $this->isApproved()
            || $this->isRejected()
            || $this->isCancelled();
    }

    /** Hanya bisa diedit kalau masih Submitted & milik sendiri */
    public function canBeEditedBy(User $user): bool
    {
        return $this->user_id === $user->id
            && ($this->isSubmitted() || $this->isPending());
    }

    /** Hanya bisa dihapus kalau belum Approved dan belum Rejected, & milik sendiri */
    public function canBeDeletedBy(User $user): bool
    {
        return $this->user_id === $user->id
            && ! $this->isApproved()
            && ! $this->isRejected();
    }

    /**
     * Pengajuan hanya dapat dibatalkan oleh pemilik sebelum disetujui
     * maupun ditolak.
     */
    public function canBeCancelledBy(User $user): bool
    {
        return $this->user_id === $user->id
            && ! $this->isApproved()
            && ! $this->isRejected()
            && ! $this->isPaid()
            && ! $this->isCancelled();
    }

    /**
     * Validasi pembatalan juga diterapkan di model, bukan hanya pada tombol.
     */
    public function cancel(User $user): bool
    {
        if (! $this->canBeCancelledBy($user)) {
            return false;
        }

        $this->update([
            'status' => 'Cancelled',
            'cancelled_by' => $user->id,
            'cancelled_at' => now(),
        ]);

        return true;
    }

    /** User yang membatalkan pengajuan */
    public function cancelledBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'cancelled_by');
    }

    /*
    |--------------------------------------------------------------------------
    | OVERRIDE TRAIT â€” Approval khusus SPB
    | Kolom spesifik:
    | - approved_by_manager / approved_manager_at â†’ Atasan (level 1)
    | - approved_by / approved_at               â†’ Finance Manager (level 2)
    |--------------------------------------------------------------------------
    */

    /**
     * Override approveByAtasan dari trait.
     * Simpan ke approved_by_manager (bukan approved_by) agar kolom signature
     * PDF bisa membedakan atasan vs Finance Manager.
     */
    public function approveByAtasan(User $approver): bool
    {
        if ($this->approval_level !== 1) {
            return false;
        }

        if (! $this->isValidAtasan($approver)) {
            return false;
        }

        // Cek apakah atasan sekaligus Finance Manager
        if ($this->isLevel2Approver($approver)) {
            $this->update([
                'approved_by_manager' => $approver->id,
                'approved_manager_at' => now(),
                'approved_by' => $approver->id,
                'approved_at' => now(),
                'approval_level' => 3,
                'status' => 'Approved',
            ]);

            return true;
        }

        // Normal: lanjut ke Finance Manager
        $this->update([
            'approved_by_manager' => $approver->id,
            'approved_manager_at' => now(),
            'approval_level' => 2,
            'status' => 'Pending Approval',
        ]);

        return true;
    }

    /**
     * Override approveByAdmin dari trait.
     * Finance Manager approve â†’ simpan ke approved_by / approved_at.
     */
    public function approveByAdmin(User $approver): bool
    {
        if ($this->approval_level !== 2) {
            return false;
        }

        if (! $this->isLevel2Approver($approver)) {
            return false;
        }

        $this->update([
            'approved_by' => $approver->id,
            'approved_at' => now(),
            'approval_level' => 3,
            'status' => 'Approved',
        ]);

        return true;
    }

    public function getManagerDepartmentNameAttribute(): ?string
    {
        return $this->department?->nama_department;
    }

    /*
|--------------------------------------------------------------------------
| PAID STATUS
|--------------------------------------------------------------------------
*/

    public function isPaid(): bool
    {
        return $this->status === 'Paid';
    }

    public function paidBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'paid_by');
    }

    public function isFatDepartment(): bool
    {
        $fatNames = [
            'FAT',
            'Finance, Accounting dan Tax',
            'Finance, Accounting & Tax',
            'Finance Accounting Tax',
            'FAT Department',
        ];

        return in_array(
            $this->department?->nama_department,
            $fatNames,
            true
        );
    }

    public function markAsPaid(\Illuminate\Http\UploadedFile $receipt): void
    {
        $actor=auth()->user();
        abort_unless($actor && $actor->isFinanceAccountingTaxMember(),403);
        \Illuminate\Support\Facades\Validator::make(['receipt'=>$receipt],['receipt'=>'required|file|mimes:pdf,jpg,jpeg,png|max:10240'])->validate();
        $path=null;
        try {
            \Illuminate\Support\Facades\DB::transaction(function() use($actor,$receipt,&$path){
                $record=static::whereKey($this->id)->lockForUpdate()->firstOrFail();
                abort_unless($record->status==='Approved',409,'Only approved requests can be marked as paid.');
                $path=$receipt->store('payment-receipts','private');
                $record->update(['status'=>'Paid','paid_at'=>now(),'paid_by'=>$actor->id,'payment_receipt'=>$path]);
                $record->recordApprovalHistory($actor,'Paid','Approved');
            });
        } catch (\Throwable $e) {
            if($path) \Illuminate\Support\Facades\Storage::disk('private')->delete($path);
            throw $e;
        }
        $this->refresh();
    }

    public function canBeMarkedAsPaid(): bool
    {
        return $this->status==='Approved' && (auth()->user()?->isFinanceAccountingTaxMember() ?? false);
    }
}
