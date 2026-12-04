<header class="ta-header">
    <button class="ta-icon ta-menu" @if($workspace ?? false) x-data="{}" x-on:click="$store.sidebar.isOpen ? $store.sidebar.close() : $store.sidebar.open($event.currentTarget)" x-bind:aria-expanded="$store.sidebar.isOpen" aria-controls="fi-main-sidebar" @else id="menu-toggle" aria-controls="sidebar" aria-expanded="false" @endif aria-label="{{ __('Buka navigasi') }}">☰</button>
    <a class="ta-breadcrumb" href="{{ route('portal.dashboard') }}">{{ __('Workspace') }} <span>/</span> <strong>{{ $pageTitle ?? __('Dashboard') }}</strong></a>
    <div class="ta-account">
        <button class="ta-icon" type="button" id="theme-toggle" data-theme-toggle aria-label="{{ __('Ganti tema') }}" aria-pressed="false"><span class="ta-theme-sun" aria-hidden="true">☀</span><span class="ta-theme-moon" aria-hidden="true">☾</span></button>
        @include('portal.partials.notifications')
        <details class="ta-profile-menu" data-profile-menu>
            <summary class="ta-identity" aria-label="{{ __('Menu akun') }}">
                @php($photo = $user->profile?->foto ?? $user->foto)
                <span class="ta-avatar">
                    @if($photo)
                        <img src="{{ \Illuminate\Support\Facades\Storage::disk('public')->url($photo) }}" alt="{{ __('Profile Photo') }}">
                    @else
                        {{ mb_substr($user->name, 0, 1) }}
                    @endif
                </span>
                <span class="ta-user"><strong>{{ $user->name }}</strong><small>{{ __($user->level?->label() ?? '') }}</small></span>
                @svg('heroicon-o-chevron-down', 'ta-profile-chevron')
            </summary>
            <div class="ta-profile-dropdown">
                <div class="ta-profile-heading"><strong>{{ $user->name }}</strong><span>{{ $user->email }}</span></div>
                <div class="ta-profile-links">
                    <a class="ta-profile-link" href="{{ route('filament.portal.pages.my-profile') }}">@svg('heroicon-o-user-circle', 'ta-profile-icon') <span>{{ __('Edit profil') }}</span></a>
                    <div class="ta-profile-language">@svg('heroicon-o-globe-alt', 'ta-profile-icon') <span>{{ __('Bahasa') }}</span>@include('portal.partials.language-switcher')</div>
                </div>
                <form class="ta-profile-logout" method="POST" action="{{ route('portal.logout') }}">
                    @csrf
                    <button type="submit">@svg('heroicon-o-arrow-right-on-rectangle', 'ta-profile-icon') <span>{{ __('Keluar') }}</span></button>
                </form>
            </div>
        </details>
    </div>
</header>
