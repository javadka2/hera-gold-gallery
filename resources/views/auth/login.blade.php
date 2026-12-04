<x-login-layout>
    @include('auth.partials.header')
    <div class="login-bg">
        <div class="hera-auth-stage">
            <section class="card hera-auth-card" aria-labelledby="hera-login-title">
                @include('auth.partials.brand')
                <h1 id="hera-login-title">{{ app()->isLocale('fa') ? 'ورود به فضای کاری' : 'Welcome back' }}</h1>
                <p class="hera-auth-intro">{{ app()->isLocale('fa') ? 'برای ورود به پنل مدیریت، اطلاعات حساب خود را وارد کنید.' : 'Sign in to your gallery workspace.' }}</p>
                <form method="POST" action="{{ route('login') }}" autocomplete="on">
                    @csrf
                    <x-show-message-bags />
                    <div class="hera-auth-field">
                        <label for="email">{{ __('Email') }}</label>
                        <input id="email" name="email" type="email" dir="ltr" value="{{ old('email') }}" placeholder="name@example.com" autocomplete="username" required autofocus>
                    </div>
                    <div class="hera-auth-field" x-data="{ show: false }">
                        <label for="password">{{ __('Password') }}</label>
                        <div class="hera-auth-password">
                            <input id="password" name="password" type="password" x-bind:type="show ? 'text' : 'password'" dir="ltr" autocomplete="current-password" required placeholder="••••••••">
                            <button type="button" class="hera-auth-reveal" x-on:click="show = !show" x-bind:aria-pressed="show.toString()" aria-label="{{ app()->isLocale('fa') ? 'نمایش یا پنهان کردن رمز عبور' : 'Show or hide password' }}">
                                <svg viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="1.6" aria-hidden="true"><path d="M2 12s3.5-6 10-6 10 6 10 6-3.5 6-10 6S2 12 2 12Z"/><circle cx="12" cy="12" r="3"/><path x-show="show" x-cloak d="m4 4 16 16"/></svg>
                            </button>
                        </div>
                    </div>
                    <div class="hera-auth-options">
                        <label class="hera-auth-remember" for="remember"><input type="hidden" name="remember" value="0"><input type="checkbox" id="remember" name="remember" value="1" @checked(old('remember', '0'))>{{ __('Remember Me') }}</label>
                        <a href="{{ route('password.request') }}">{{ __('Forgot Password') }}</a>
                    </div>
                    <button class="hera-auth-primary" type="submit">{{ __('Login') }} <span aria-hidden="true">{{ app()->isLocale('fa') ? '←' : '→' }}</span></button>
                </form>
                <p class="hera-auth-private">{{ app()->isLocale('fa') ? 'دسترسی ویژه کاربران مجاز گالری' : 'For authorized gallery users' }}</p>
            </section>
        </div>
        @include('auth.partials.footer')
    </div>
</x-login-layout>
