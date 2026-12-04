<?php

namespace App\Http\Controllers;

use App\Services\DocumentAuditService;

class DocumentVerificationController extends Controller
{
    use Concerns\AuthorizesDocumentAccess;

    public function __invoke(string $type, int $id, DocumentAuditService $service)
    {
        $class = $service->models()[$type] ?? null;
        abort_unless($class, 404);
        $record = $class::findOrFail($id);
        if ($record instanceof \App\Models\MealClaim) {
            $viewer = auth()->user();
            abort_unless($viewer && ($viewer->id === $record->user_id || $viewer->isAdmin() || $viewer->isSuperadmin() || $viewer->isFinanceManager() || $viewer->isFinanceAccountingTaxMember() || $viewer->isAtasanOf($record->user)), 403);
        } else {
            $this->authorizeDocumentAccess($record);
        }
        $audit = $service->data($record);

        return response()->view('portal.document-verification', compact('record', 'audit'))->header('Cache-Control', 'private, no-store')->header('X-Robots-Tag', 'noindex, nofollow');
    }
}
