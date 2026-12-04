<x-filament-panels::page>
    @push('styles')
        <link rel="stylesheet" href="{{ asset('css/my-profile.css') }}">
    @endpush
    @php
        $profile = $this->user->profile;
        $photo = $profile?->foto ?? $this->user->foto;
        $initials = collect(preg_split('/\s+/u', trim($this->user->name)))->take(2)->map(fn ($part) => mb_substr($part, 0, 1))->implode('');
    @endphp
    <div class="profile-workspace">
        <section class="profile-identity" aria-label="{{ __('Profile overview') }}">
            <div class="profile-cover" aria-hidden="true"><span></span><span></span></div>
            <div class="profile-identity-content">
                <div class="profile-avatar">
                    @if($photo)
                        <img src="{{ \Illuminate\Support\Facades\Storage::disk('public')->url($photo) }}" alt="{{ __('Profile Photo') }}">
                    @else
                        <span>{{ mb_strtoupper($initials) }}</span>
                    @endif
                </div>
                <div class="profile-name">
                    <p class="profile-eyebrow">{{ __('YOUR ACCOUNT') }}</p>
                    <h2>{{ $this->user->name }}</h2>
                    <p>{{ $this->user->jabatan ? __($this->user->jabatan) : __('Position not assigned') }}<span aria-hidden="true"> · </span>{{ $this->user->email }}</p>
                </div>
                <span class="profile-role">@svg('heroicon-o-shield-check', 'profile-icon') {{ __($this->user->level?->label() ?? 'Employee') }}</span>
            </div>
        </section>
        <div class="profile-columns">
            <aside class="profile-summary">
                <section class="profile-card">
                    <div class="profile-card-heading"><span class="profile-icon-tile">@svg('heroicon-o-briefcase', 'profile-icon')</span><h3>{{ __('Employment overview') }}</h3></div>
                    <dl class="profile-facts">
                        <div><dt>{{ __('Employee ID') }}</dt><dd>{{ $profile?->employee_id ?: __('Not provided') }}</dd></div>
                        <div><dt>{{ __('Department') }}</dt><dd>{{ $this->user->department ?: __('Not assigned') }}</dd></div>
                        <div><dt>{{ __('Work Location') }}</dt><dd>{{ $profile?->lokasi_kerja ? __($profile->lokasi_kerja) : __('Not assigned') }}</dd></div>
                        <div><dt>{{ __('Employee Status') }}</dt><dd>{{ $profile?->status_karyawan ? __($profile->status_karyawan) : __('Not provided') }}</dd></div>
                        <div><dt>{{ __('Hire Date') }}</dt><dd>{{ $profile?->tanggal_masuk ? \Carbon\Carbon::parse($profile->tanggal_masuk)->translatedFormat('d M Y') : __('Not provided') }}</dd></div>
                    </dl>
                </section>
                <section class="profile-help">
                    @svg('heroicon-o-lock-closed', 'profile-icon')
                    <h3>{{ __('Keep your details up to date') }}</h3>
                    <p>{{ __('Update your contact details and supporting documents here. Contact HR to correct locked employment or finance fields.') }}</p>
                </section>
            </aside>
            <form wire:submit="save" class="profile-editor">
                <div class="profile-editor-heading"><h3>{{ __('Manage your profile') }}</h3><p>{{ __('Review your account, personal details, documents, and finance information.') }}</p></div>
                {{ $this->form }}
                <div class="profile-savebar">
                    <div>@svg('heroicon-o-pencil-square', 'profile-icon')<p>{{ __('Changes are saved when you select Save Profile.') }}</p></div>
                    <x-filament::button type="submit" icon="heroicon-o-check" wire:loading.attr="disabled" wire:target="save">
                        <span wire:loading.remove wire:target="save">{{ __('Save Profile') }}</span>
                        <span wire:loading wire:target="save">{{ __('Saving profile…') }}</span>
                    </x-filament::button>
                </div>
            </form>
        </div>
    </div>
</x-filament-panels::page>
