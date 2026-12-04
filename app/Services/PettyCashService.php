<?php

namespace App\Services;

use App\Models\PettyCashAccount;
use App\Models\PettyCashEntry;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class PettyCashService
{
    public static function manages(User $user): bool
    {
        return $user->isAdmin() || $user->isSuperadmin() || $user->isFinanceManager() || $user->isFinanceAccountingTaxMember();
    }

    public function post(User $actor, array $data, ?string $receipt = null): PettyCashEntry
    {
        abort_unless($data['type'] === 'expense' ? (int) $data['user_id'] === $actor->id : self::manages($actor), 403);

        return DB::transaction(function () use ($actor, $data, $receipt) {
            // Serialize account creation as well as balance updates for this owner.
            User::whereKey($data['user_id'])->lockForUpdate()->firstOrFail();
            $account = PettyCashAccount::firstOrCreate(['user_id' => $data['user_id']]);
            $account = PettyCashAccount::whereKey($account->id)->lockForUpdate()->firstOrFail();
            $existing = PettyCashEntry::where('request_key', $data['request_key'])->first();
            if ($existing) {
                abort_unless($existing->account_id === $account->id && $existing->actor_id === $actor->id && $existing->type === $data['type'] && (int) $existing->amount === (int) $data['amount'] && $existing->description === $data['description'] && $existing->category === $data['category'] && $existing->date->toDateString() === $data['date'], 409);

                return $existing;
            }
            $amount = (int) $data['amount'];
            if ($amount <= 0) {
                throw ValidationException::withMessages(['amount' => 'Amount must be greater than zero.']);
            }
            if ($data['type'] === 'expense' && $amount > $account->balance) {
                throw ValidationException::withMessages(['amount' => 'Insufficient petty cash balance.']);
            }
            $account->balance = $data['type'] === 'expense' ? $account->balance - $amount : $account->balance + $amount;
            $account->save();

            return PettyCashEntry::create(['account_id' => $account->id, 'actor_id' => $actor->id, 'request_key' => $data['request_key'], 'type' => $data['type'], 'date' => $data['date'], 'description' => $data['description'], 'category' => $data['category'], 'amount' => $amount, 'balance_after' => $account->balance, 'receipt' => $receipt, 'receipt_note' => $data['receipt_note'] ?? null]);
        });
    }
}
