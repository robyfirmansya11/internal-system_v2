<form method="POST" action="{{ route('portal.notifications.read', $notice->id) }}">@csrf
<button class="ta-notification-item {{ $notice->read_at ? '' : 'is-unread' }}" type="submit">
<span class="ta-notification-avatar">{{ mb_substr($notice->data['requester'] ?? 'I',0,1) }}</span>
<span><strong>{{ $notice->data['requester'] ?? 'InSys' }}</strong><span class="ta-notification-text">{{ __($notice->data['message'] ?? '') }} · {{ __($notice->data['title'] ?? '') }}</span><small>{{ __($notice->data['status'] ?? '') }} · {{ $notice->created_at->diffForHumans() }}</small></span>
</button></form>
