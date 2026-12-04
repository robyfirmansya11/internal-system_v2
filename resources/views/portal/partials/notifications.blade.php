@php
    $inbox = $user->notifications()->where('type', \App\Notifications\SubmissionInboxNotification::class)->latest()->limit(8)->get();
    $unread = $user->unreadNotifications()->where('type', \App\Notifications\SubmissionInboxNotification::class)->count();
@endphp
<link rel="stylesheet" href="{{ asset('css/portal-notifications.css') }}">
<details class="ta-profile-menu ta-notifications" data-profile-menu>
    <summary class="ta-icon" aria-label="{{ __('Notifications') }}">@svg('heroicon-o-bell', 'ta-profile-icon') @if($unread)<span class="ta-notification-count">{{ $unread > 99 ? '99+' : $unread }}</span>@endif</summary>
    <div class="ta-profile-dropdown ta-notification-panel">
        <div class="ta-profile-heading"><strong>{{ __('Notifications') }}</strong><button type="button" class="ta-notification-action" aria-label="{{ __('Close') }}" onclick="this.closest('details').open=false">✕</button><form method="POST" action="{{ route('portal.notifications.read-all') }}">@csrf<button class="ta-notification-action">{{ __('Mark all as read') }}</button></form></div>
        <div class="ta-notification-list">
            @forelse($inbox as $notice)
                @include('portal.partials.notification-item')
            @empty
                <p class="ta-notification-empty">{{ __('No notifications yet') }}</p>
            @endforelse
        </div>
        <a class="ta-profile-link" href="{{ route('portal.notifications.index') }}">{{ __('View all notifications') }}</a>
    </div>
</details>
