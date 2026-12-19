{{-- resources/views/auth/login.blade.php --}}

<x-guest-layout>
    <div x-data="{
            filledEmail: null,
            copied: null,

            {{-- The password field lives in its own Alpine component (show/hide toggle), so fields are found by id, not $refs. --}}
            useAccount(email, password) {
                document.getElementById('email').value = email;
                document.getElementById('password').value = password;
                this.filledEmail = email;
                document.getElementById('login-submit').focus();
            },

            async copy(key, text) {
                try {
                    await navigator.clipboard.writeText(text);
                    this.copied = key;
                    setTimeout(() => { if (this.copied === key) this.copied = null }, 1500);
                } catch (e) {
                    // Clipboard API needs HTTPS or localhost; the value stays visible to copy by hand.
                }
            },
        }">

        <!-- Session Status -->
        <x-auth-session-status class="mb-4" :status="session('status')" />

        <div class="text-center mb-6">
            <h2 class="text-2xl font-bold text-gray-900">Welcome Back</h2>
            <p class="text-sm text-gray-500 mt-1">Sign in to the admin dashboard</p>
        </div>

        <form method="POST" action="{{ route('login') }}">
            @csrf

            <!-- Email Address -->
            <div>
                <x-input-label for="email" :value="__('Email')" />
                <x-text-input id="email" class="block mt-1 w-full" type="email" name="email" :value="old('email')"
                    autofocus autocomplete="username" placeholder="you@example.com" />
                <x-input-error :messages="$errors->get('email')" class="mt-2" />
            </div>

            <!-- Password -->
            <x-password-input :required="false" />

            <!-- Remember Me -->
            <div class="block mt-4">
                <label for="remember_me" class="inline-flex items-center">
                    <input id="remember_me" type="checkbox"
                        class="rounded border-gray-300 text-indigo-600 shadow-sm focus:ring-indigo-500" name="remember">
                    <span class="ms-2 text-sm text-gray-600">{{ __('Remember me') }}</span>
                </label>
            </div>

            <div class="flex items-center justify-end mt-4">
                @if (Route::has('password.request'))
                    <a class="underline text-sm text-gray-600 hover:text-gray-900 rounded-md focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-indigo-500"
                        href="{{ route('password.request') }}">
                        {{ __('Forgot your password?') }}
                    </a>
                @endif

                <x-primary-button id="login-submit" class="ms-3">
                    {{ __('Log in') }}
                </x-primary-button>
            </div>
        </form>

        @if (config('demo.enabled') && filled(config('demo.accounts')))
            <!-- Demo Credentials -->
            <section class="mt-8" aria-labelledby="demo-credentials-heading">
                <div class="relative flex items-center justify-center mb-6" aria-hidden="true">
                    <div class="absolute inset-x-0 h-px bg-gray-200"></div>
                    <span class="relative px-4 bg-white text-xs uppercase tracking-widest text-gray-400">or</span>
                </div>

                <div class="rounded-xl border border-indigo-100 bg-indigo-50/60 p-5">
                    <div class="flex items-start gap-3 mb-5">
                        <div class="w-9 h-9 flex-shrink-0 rounded-lg bg-indigo-100 flex items-center justify-center">
                            <svg class="w-5 h-5 text-indigo-600" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                    d="M15 7a2 2 0 012 2m4 0a6 6 0 01-7.743 5.743L11 17H9v2H7v2H4a1 1 0 01-1-1v-2.586a1 1 0 01.293-.707l5.964-5.964A6 6 0 1121 9z" />
                            </svg>
                        </div>
                        <div>
                            <h3 id="demo-credentials-heading" class="text-base font-semibold text-gray-900">
                                Try a demo account
                            </h3>
                            <p class="text-sm text-gray-500 mt-0.5">
                                No sign-up needed: use one of these pre-seeded accounts to explore the back office.
                            </p>
                        </div>
                    </div>

                    <div class="space-y-4">
                        @foreach (config('demo.accounts') as $i => $account)
                            <div class="rounded-lg border border-gray-200 bg-white p-4 shadow-sm">
                                <span @class([
                                    'inline-flex items-center px-2.5 py-1 rounded-full text-xs font-medium border',
                                    'bg-purple-50 text-purple-700 border-purple-200' => $account['role'] === 'Admin',
                                    'bg-blue-50 text-blue-700 border-blue-200' => $account['role'] !== 'Admin',
                                ])>
                                    {{ $account['role'] }}
                                </span>

                                <dl class="mt-4 grid grid-cols-1 sm:grid-cols-2 gap-3">
                                    @foreach (['email' => 'Email', 'password' => 'Password'] as $field => $label)
                                        @php $copyKey = "{$i}-{$field}"; @endphp
                                        <div class="min-w-0">
                                            <dt class="text-xs font-medium text-gray-500 mb-1.5">{{ $label }}</dt>
                                            <dd class="flex items-center gap-2 rounded-lg border border-gray-200 bg-gray-50 pl-3 pr-1.5 py-1.5">
                                                <span class="flex-1 min-w-0 truncate font-mono text-sm text-gray-800 select-all"
                                                    title="{{ $account[$field] }}">{{ $account[$field] }}</span>
                                                <button type="button" @click="copy(@js($copyKey), @js($account[$field]))"
                                                    class="flex-shrink-0 rounded-md p-1.5 text-gray-400 hover:text-gray-700 hover:bg-gray-200 transition-colors focus:outline-none focus-visible:ring-2 focus-visible:ring-indigo-500"
                                                    :aria-label="copied === @js($copyKey) ? 'Copied' : @js("Copy {$label}")">
                                                    <svg x-show="copied !== @js($copyKey)" class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                                            d="M8 16H6a2 2 0 01-2-2V6a2 2 0 012-2h8a2 2 0 012 2v2m-6 12h8a2 2 0 002-2v-8a2 2 0 00-2-2h-8a2 2 0 00-2 2v8a2 2 0 002 2z" />
                                                    </svg>
                                                    <svg x-show="copied === @js($copyKey)" x-cloak class="w-4 h-4 text-emerald-600" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7" />
                                                    </svg>
                                                </button>
                                            </dd>
                                        </div>
                                    @endforeach
                                </dl>

                                <button type="button" @click="useAccount(@js($account['email']), @js($account['password']))"
                                    class="mt-4 w-full inline-flex items-center justify-center gap-2 px-4 py-2.5 rounded-lg border border-indigo-200 bg-indigo-50 text-sm font-medium text-indigo-700 hover:bg-indigo-100 transition-colors focus:outline-none focus-visible:ring-2 focus-visible:ring-indigo-500">
                                    <template x-if="filledEmail === @js($account['email'])">
                                        <span class="inline-flex items-center gap-2">
                                            <svg class="w-4 h-4 text-emerald-600" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7" />
                                            </svg>
                                            Filled in: press “Log in” to continue
                                        </span>
                                    </template>
                                    <template x-if="filledEmail !== @js($account['email'])">
                                        <span>Use this account</span>
                                    </template>
                                </button>
                            </div>
                        @endforeach
                    </div>
                </div>
            </section>
        @endif
    </div>
</x-guest-layout>
