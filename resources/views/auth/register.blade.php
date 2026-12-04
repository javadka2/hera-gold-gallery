<x-login-layout>
    @include('auth.partials.header')

    <div class="login-bg">
        <div class="hera-auth-stage">
            <div class="card hera-auth-card">
                @include('auth.partials.brand')
                <form method="POST" action="{{ route('register.email') }}">
                    @csrf
                    <h1 class="font-bold text-center">{{ __('Register') }}</h1>
                    <x-show-message-bags />
                    
                    <x-text-input class="mt-1 w-full max-w-xs" input_name="name" id_input="name" title="{{ __('Name') }}" placeholder="{{ __('Enter your name') }}" :input_value="old('name')" />
                    <x-text-input class="mt-1 w-full max-w-xs" input_name="email" id_input="email" title="{{ __('Email') }}" placeholder="{{ __('Enter your email') }}" :type="'email'" :input_value="old('email')" />
                    <x-text-input class="mt-1 w-full max-w-xs" input_name="password" id_input="password" title="{{ __('Password') }}" placeholder="{{ __('Enter your password') }}" :type="'password'" />
                    <x-text-input class="mt-1 w-full max-w-xs" input_name="password_confirmation" id_input="password_confirmation" title="{{ __('Confirm Password') }}" placeholder="{{ __('Confirm your password') }}" :type="'password'" />
                    <button type="submit" class="btn bg-blue-500 hover:bg-blue-600 text-white w-full mt-4 max-w-xs">{{ __('Register') }}</button>
                </form>

                <div class="mt-3">
                    <p class="text-center">{{ __('Already have an account?') }} <a class="text-info" href="{{ route('login') }}">{{ __('Login') }}</a></p>
                </div>
            </div>
        </div>

        @include('auth.partials.footer')
    </div>
</x-login-layout>
