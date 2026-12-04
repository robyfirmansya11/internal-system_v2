# Petty Cash

Open `/workspace/petty-cash`. Users record their own expenses and see their own ledger. Admin, Superadmin, Finance Manager and Finance Accounting/Tax members may select another user, review reports and add funds (including opening balances).

Amounts use whole IDR. Receipts accept JPEG, PNG or PDF up to 10 MB, stored on the private disk behind ownership/finance authorization. An explanation is mandatory when a receipt is unavailable. CSV reports support an optional date range; displayed balances follow posting order even when a transaction is backdated.

Transactions are append-only in the application. There is no edit/delete UI. User/account row locks serialize balance mutations, negative balances are rejected, and unique request keys prevent duplicate posting on retries. This ledger does not transfer money or trigger bank payments. Existing accounts start at zero; authorized staff must record actual opening balances.
