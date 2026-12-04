<?php
namespace App\Http\Controllers;

use App\Models\EmailApprovalLink;
use App\Services\EmailApprovalService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class EmailApprovalController extends Controller
{
    public function __invoke(Request $request, string $token, EmailApprovalService $service)
    {
        // Email approval pages are always English, without changing the user's saved portal preference.
        app()->setLocale('en');
        if (! $request->user()) {
            if ($request->isMethod('POST')) abort(401, 'Please sign in again using the link in your email.');
            return redirect()->guest(route('portal.login'));
        }
        $action = $request->query('action');
        abort_unless(in_array($action, ['approve', 'reject', 'view'], true), 404);
        $link = EmailApprovalLink::where('token_hash', hash('sha256', $token))->firstOrFail();
        // Check identity before loading any request details.
        abort_unless((int) $link->user_id === (int) $request->user()->id, 403);
        if ($request->isMethod('POST')) {
            abort_unless(in_array($action, ['approve', 'reject'], true), 405);
            $request->validate(['confirmed' => 'accepted', 'note' => [$action === 'reject' ? 'required' : 'nullable', 'string', 'max:500']]);
            DB::transaction(function () use ($request, $link, $service, $action) {
                // Always lock the document first, so competing approvers serialize safely.
                $record = $service->record($link, true);
                $link->refresh();
                $service->validate($link, $record, $request->user());
                $before = $record->status;
                $historyCount = $record->approvalHistories()->count();
                abort_unless($service->decide($record, $request->user(), $action, $request->input('note')), 409);
                // Some leave-specific methods do not create history themselves.
                if ($record->approvalHistories()->count() === $historyCount) {
                    $record->approvalHistories()->create(['user_id' => $request->user()->id, 'action' => $action === 'reject' ? 'Rejected' : 'Approved', 'status_before' => $before, 'status_after' => $record->status, 'approval_level' => $record->approval_level, 'note' => $request->input('note')]);
                }
            });
            return redirect()->route('portal.dashboard')->with('approval_success', 'Your decision has been saved successfully.');
        }
        $record = $service->record($link);
        $service->validate($link, $record, $request->user());
        // Re-sign both actions for this same recipient/token without extending expiry.
        $decisionUrls = collect(['approve', 'reject'])->mapWithKeys(fn ($decision) => [
            $decision => \Illuminate\Support\Facades\URL::signedRoute('portal.email-approval', ['token' => $token, 'action' => $decision], $link->expires_at),
        ])->all();
        $pdfUrl = app(\App\Services\SubmissionPdfService::class)->url($record);
        $history = $record->approvalHistories()->with('user')->latest()->get();
        return response()->view('portal.email-approval', compact('record', 'action', 'link', 'decisionUrls', 'history', 'pdfUrl'))->header('Cache-Control', 'no-store, private')->header('Referrer-Policy', 'no-referrer');
    }
}
