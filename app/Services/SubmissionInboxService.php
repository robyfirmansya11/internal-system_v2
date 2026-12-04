<?php
namespace App\Services;
use App\Models\{User, MealClaim};
use App\Notifications\SubmissionInboxNotification;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;
class SubmissionInboxService
{
    public function send(Model $record, bool $created): void
    {
        if (!$record->user || $record->status === 'Draft') return;
        $module=collect(ApprovalDashboardService::modules())->firstWhere('model',$record::class);
        $payload=['title'=>($record instanceof MealClaim ? 'Meal Claim' : ($module['label'] ?? class_basename($record))).' #'.$record->id,
            'requester'=>$record->user->name,'status'=>$record->status,
            'message'=>$created ? 'Request submitted' : 'Request updated',
            'url'=>route('documents.verify',['type'=>Str::kebab(class_basename($record)),'id'=>$record->id])];
        $record->user->notify(new SubmissionInboxNotification($payload));
        User::where('id','!=',$record->user_id)->with('profile','departments')->chunkById(200,function($users) use($record,$payload){
            foreach($users as $user){
                $eligible=$record instanceof MealClaim ? match($record->status){
                    'Submitted','Receipt Received'=>$record->canBeManagedBy($user),
                    'Verified'=>$record->canBeApprovedBy($user),
                    'Approved'=>$record->canBePaidBy($user),default=>false,
                } : ($record->status==='Pending Approval' && $record->canBeApprovedBy($user));
                if($eligible) $user->notify(new SubmissionInboxNotification(array_merge($payload,['message'=>'Your action is required'])));
            }
        });
    }
}
