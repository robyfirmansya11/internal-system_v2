<?php

namespace App\Filament\Pages;

use App\Models\PettyCashAccount;
use App\Models\PettyCashEntry;
use App\Models\User;
use App\Services\PettyCashService;
use Filament\Pages\Page;

class PettyCash extends Page
{
    protected string $view = 'filament.pages.petty-cash';

    protected static ?string $title = 'Petty Cash';

    protected static string|\UnitEnum|null $navigationGroup = 'Finance';

    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-wallet';

    public function getViewData(): array
    {
        $manager = PettyCashService::manages(auth()->user());
        $selected = $manager ? (int) request('user_id', auth()->id()) : auth()->id();
        $owner = User::findOrFail($selected);
        $account = PettyCashAccount::where('user_id', $selected)->first();
        $query = PettyCashEntry::where('account_id', $account?->id ?? 0);
        $totals = (clone $query)->selectRaw("COALESCE(SUM(CASE WHEN type='funding' THEN amount ELSE 0 END),0) as funding, COALESCE(SUM(CASE WHEN type='expense' THEN amount ELSE 0 END),0) as expenses")->first();

        return compact('manager', 'owner', 'account', 'totals') + ['entries' => $query->with('actor')->latest('id')->paginate(20), 'users' => $manager ? User::orderBy('name')->get(['id', 'name']) : collect()];
    }
}
