<?php

namespace App\Http\Controllers;

use App\Models\PettyCashAccount;
use App\Models\PettyCashEntry;
use App\Services\PettyCashService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class PettyCashController extends Controller
{
    public function store(Request $request, PettyCashService $service)
    {
        $data = $request->validate(['user_id' => 'required|integer|exists:users,id', 'type' => 'required|in:funding,expense', 'amount' => 'required|integer|min:1|max:1000000000000', 'date' => 'required|date_format:Y-m-d|before_or_equal:today', 'description' => 'required|string|max:500', 'category' => 'required|string|max:100', 'request_key' => 'required|uuid', 'receipt' => 'nullable|file|mimes:jpg,jpeg,png,pdf|max:10240', 'receipt_note' => 'nullable|required_without:receipt|string|max:500']);
        abort_unless($data['type'] === 'expense' ? (int) $data['user_id'] === $request->user()->id : PettyCashService::manages($request->user()), 403);
        $path = $request->file('receipt')?->store('petty-cash', 'private');
        try {
            $entry = $service->post($request->user(), $data, $path);
        } catch (\Throwable $e) {
            if ($path) {
                Storage::disk('private')->delete($path);
            }throw $e;
        }
        if ($path && $entry->receipt !== $path) {
            Storage::disk('private')->delete($path);
        }

        return redirect()->to(route('filament.portal.pages.petty-cash', ['user_id' => $data['user_id']]))->with('petty_success', 'Transaction recorded successfully.');
    }

    public function receipt(Request $request, PettyCashEntry $entry)
    {
        abort_unless($entry->account->user_id === $request->user()->id || PettyCashService::manages($request->user()), 403);
        abort_unless($entry->receipt && Storage::disk('private')->exists($entry->receipt), 404);

        return Storage::disk('private')->response($entry->receipt, null, ['Cache-Control' => 'private, no-store', 'X-Content-Type-Options' => 'nosniff']);
    }

    public function export(Request $request)
    {
        $data = $request->validate(['user_id' => 'required|integer|exists:users,id', 'from' => 'nullable|date_format:Y-m-d', 'until' => 'nullable|date_format:Y-m-d|after_or_equal:from']);
        abort_unless((int) $data['user_id'] === $request->user()->id || PettyCashService::manages($request->user()), 403);
        $id = PettyCashAccount::where('user_id', $data['user_id'])->value('id');
        $rows = PettyCashEntry::where('account_id', $id ?? 0)->when($data['from'] ?? null, fn ($q, $v) => $q->whereDate('date', '>=', $v))->when($data['until'] ?? null, fn ($q, $v) => $q->whereDate('date', '<=', $v))->orderBy('id');

        return response()->streamDownload(function () use ($rows) {
            $out = fopen('php://output', 'w');
            fputcsv($out, ['Reference', 'Date', 'Type', 'Category', 'Description', 'Amount IDR', 'Balance after posting IDR', 'Receipt']);
            foreach ($rows->cursor() as $r) {
                $safe = fn ($v) => preg_match('/^[=+@\-\t\r]/', (string) $v) ? "'".$v : $v;
                fputcsv($out, array_map($safe, [$r->id, $r->date->toDateString(), $r->type, $r->category, $r->description, $r->amount, $r->balance_after, $r->receipt ? 'Attached' : $r->receipt_note]));
            }fclose($out);
        }, 'petty-cash.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }
}
