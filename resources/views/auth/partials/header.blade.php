<header class="hera-auth-header">
    <span class="hera-auth-wordmark" dir="ltr">HERA <span aria-hidden="true">·</span> <span lang="fa">کمالی</span></span>
    <form method="POST" action="{{ route('locale') }}" class="hera-auth-language">
        @csrf
        <label for="auth-locale" class="sr-only">{{ __('Language') }}</label>
        <select id="auth-locale" name="locale" onchange="this.form.submit()" aria-label="{{ __('Language') }}">
            <option lang="fa" value="fa" @selected(app()->isLocale('fa'))>فارسی</option>
            <option lang="en" value="en" @selected(app()->isLocale('en'))>English</option>
        </select>
    </form>
</header>
