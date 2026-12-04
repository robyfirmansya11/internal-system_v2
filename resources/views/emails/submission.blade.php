<x-mail::layout>
<x-slot:header>
<x-mail::header :url="config('app.url')">
<img src="cid:insys-logo@internal-system" alt="InSys — Internal System" width="96" height="96" style="width:96px;height:96px;object-fit:contain;">
</x-mail::header>
</x-slot:header>
# {{ $greeting }}
@foreach($introLines as $line)
{{ $line }}

@endforeach
@if(!empty($approvalLinks))
<x-mail::button :url="$approvalLinks['approve']" color="success">Approve</x-mail::button>
<x-mail::button :url="$approvalLinks['reject']" color="error">Reject</x-mail::button>
<x-mail::button :url="$approvalLinks['view']">View request details</x-mail::button>
These actions are available only to the intended recipient. Opening a link does not change the request status; sign-in and confirmation are required.
@else
<x-mail::button :url="$actionUrl">{{ $actionText }}</x-mail::button>
@endif
@if($leaveDeadline)
Leave requests must be approved within 24 hours of submission. Approval deadline: {{ $leaveDeadline }}.
@endif
@foreach($outroLines as $line)
{{ $line }}

@endforeach
{{ $salutation }}
<x-slot:footer><x-mail::footer>© {{ date('Y') }} Internal System. All rights reserved.</x-mail::footer></x-slot:footer>
</x-mail::layout>
