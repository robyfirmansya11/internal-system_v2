<?php
namespace App\Http\Controllers;
use App\Models\SuratPerintahBayar;
use Illuminate\Support\Facades\Storage;
class PaymentReceiptController extends Controller {
 use Concerns\AuthorizesDocumentAccess;
 public function __invoke(SuratPerintahBayar $record){
  if(!auth()->user()->isFinanceAccountingTaxMember())$this->authorizeDocumentAccess($record);
  abort_unless($record->payment_receipt && Storage::disk('private')->exists($record->payment_receipt),404);
  return Storage::disk('private')->response($record->payment_receipt,null,['Cache-Control'=>'private, no-store','X-Content-Type-Options'=>'nosniff']);
 }
}
