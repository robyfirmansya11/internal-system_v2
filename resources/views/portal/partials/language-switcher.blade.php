@once
<link rel="stylesheet" href="{{ asset('css/portal-language.css') }}?v={{ filemtime(public_path('css/portal-language.css')) }}">
@endonce
<form method="POST" action="{{ route('locale.update') }}" class="language-switcher">
    @csrf
    <input type="hidden" name="return_to" value="{{ request()->getRequestUri() }}">
    <label><span class="ta-sr-only">{{ __('Bahasa') }}</span>
        <select name="locale" aria-label="{{ __('Bahasa') }}" onchange="this.form.requestSubmit()">
            @foreach(['en' => 'English', 'id' => 'Indonesia', 'zh_CN' => '中文（简体）'] as $code => $name)
                <option value="{{ $code }}" @selected(app()->getLocale() === $code)>{{ $name }}</option>
            @endforeach
        </select>
    </label>
    <noscript>
        <button type="submit">{{ __('Terapkan') }}</button>
    </noscript>
</form>
