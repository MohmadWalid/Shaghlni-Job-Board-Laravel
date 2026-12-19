{{-- resources/views/auth/login.blade.php --}}

<x-guest-layout width="xl">
    <!-- Session Status -->
    <x-auth-session-status class="mb-4" :status="session('status')" />

    <div class="glass-effect rounded-2xl p-6 sm:p-10 shadow-2xl border border-gray-800/50"
        x-data="{
            filledEmail: null,
            copied: null,

            useAccount(email, password) {
                $refs.email.value = email;
                $refs.password.value = password;
                this.filledEmail = email;
                $refs.submit.focus();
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

        <div class="text-center mb-8">
            <h2 class="text-3xl sm:text-4xl font-bold leading-tight">Welcome Back</h2>
            <p class="text-gray-400 mt-3 text-base sm:text-lg">Sign in to access your dashboard</p>
        </div>

        <form method="POST" action="{{ route('login') }}" class="space-y-6">
            @csrf

            <!-- Email Address -->
            <div>
                <x-input-label for="email" :value="__('Email')" class="text-gray-300 font-medium" />
                <x-text-input id="email" x-ref="email"
                    class="block mt-2 w-full px-5 py-4 glass-effect border border-gray-700/50 rounded-xl focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500/30 transition-all"
                    type="email" name="email" :value="old('email')" required autofocus autocomplete="username"
                    placeholder="you@example.com" />
                <x-input-error :messages="$errors->get('email')" class="mt-2" />
            </div>

            <!-- Password -->
            <div>
                <div class="flex items-center justify-between">
                    <x-input-label for="password" :value="__('Password')" class="text-gray-300 font-medium" />
                    @if (Route::has('password.request'))
                        <a href="{{ route('password.request') }}"
                            class="text-sm text-gray-400 hover:text-white transition-colors">
                            {{ __('Forgot password?') }}
                        </a>
                    @endif
                </div>
                <x-text-input id="password" x-ref="password"
                    class="block mt-2 w-full px-5 py-4 glass-effect border border-gray-700/50 rounded-xl focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500/30 transition-all"
                    type="password" name="password" required autocomplete="current-password" placeholder="••••••••" />
                <x-input-error :messages="$errors->get('password')" class="mt-2" />
            </div>

            <!-- Remember Me -->
            <label for="remember_me" class="inline-flex items-center cursor-pointer">
                <input id="remember_me" type="checkbox"
                    class="w-5 h-5 rounded border-gray-600 bg-gray-800 text-indigo-600 focus:ring-indigo-500 focus:ring-offset-gray-900"
                    name="remember">
                <span class="ml-3 text-gray-300">{{ __('Remember me') }}</span>
            </label>

            <button type="submit" x-ref="submit"
                class="w-full px-8 py-4 bg-gradient-to-r from-indigo-600 to-purple-600 hover:from-indigo-700 hover:to-purple-700 text-white font-semibold rounded-xl transition-all duration-300 hover:shadow-2xl hover:shadow-purple-500/20 focus:outline-none focus-visible:ring-2 focus-visible:ring-indigo-400 focus-visible:ring-offset-2 focus-visible:ring-offset-gray-900">
                {{ __('Log in') }}
            </button>

            @if (Route::has('register'))
                <p class="text-center text-gray-400">
                    {{ __("Don't have an account?") }}
                    <a href="{{ route('register') }}" class="font-medium text-white underline underline-offset-4 hover:text-indigo-300 transition-colors">
                        {{ __('Register') }}
                    </a>
                </p>
            @endif
        </form>

        @if (config('demo.enabled') && filled(config('demo.accounts')))
            <!-- Demo Credentials -->
            <section class="mt-10" aria-labelledby="demo-credentials-heading">
                <div class="relative flex items-center justify-center mb-6" aria-hidden="true">
                    <div class="absolute inset-x-0 h-px bg-gray-800"></div>
                    <span class="relative px-4 bg-gray-900/90 text-xs uppercase tracking-widest text-gray-500">or</span>
                </div>

                <div class="rounded-xl border border-indigo-500/25 bg-indigo-950/30 p-5 sm:p-6">
                    <div class="flex items-start gap-3 mb-5">
                        <div class="w-9 h-9 flex-shrink-0 rounded-lg bg-indigo-500/15 flex items-center justify-center">
                            <svg class="w-5 h-5 text-indigo-300" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                    d="M15 7a2 2 0 012 2m4 0a6 6 0 01-7.743 5.743L11 17H9v2H7v2H4a1 1 0 01-1-1v-2.586a1 1 0 01.293-.707l5.964-5.964A6 6 0 1121 9z" />
                            </svg>
                        </div>
                        <div>
                            <h3 id="demo-credentials-heading" class="text-base font-semibold text-gray-100">
                                Try the demo account
                            </h3>
                            <p class="text-sm text-gray-400 mt-0.5">
                                No sign-up needed: use this pre-seeded account to explore the platform.
                            </p>
                        </div>
                    </div>

                    <div class="space-y-4">
                        @foreach (config('demo.accounts') as $i => $account)
                            <div class="rounded-lg border border-gray-700/60 bg-gray-900/60 p-4">
                                <span class="inline-flex items-center px-2.5 py-1 rounded-full text-xs font-medium bg-emerald-500/10 text-emerald-300 border border-emerald-500/30">
                                    {{ $account['role'] }}
                                </span>

                                <dl class="mt-4 grid grid-cols-1 sm:grid-cols-2 gap-3">
                                    @foreach (['email' => 'Email', 'password' => 'Password'] as $field => $label)
                                        @php $copyKey = "{$i}-{$field}"; @endphp
                                        <div class="min-w-0">
                                            <dt class="text-xs font-medium text-gray-500 mb-1.5">{{ $label }}</dt>
                                            <dd class="flex items-center gap-2 rounded-lg border border-gray-700/60 bg-gray-950/60 pl-3 pr-1.5 py-1.5">
                                                <span class="flex-1 min-w-0 truncate font-mono text-sm text-gray-200 select-all"
                                                    title="{{ $account[$field] }}">{{ $account[$field] }}</span>
                                                <button type="button" @click="copy(@js($copyKey), @js($account[$field]))"
                                                    class="flex-shrink-0 rounded-md p-1.5 text-gray-400 hover:text-white hover:bg-gray-800 transition-colors focus:outline-none focus-visible:ring-2 focus-visible:ring-indigo-400"
                                                    :aria-label="copied === @js($copyKey) ? 'Copied' : @js("Copy {$label}")">
                                                    <svg x-show="copied !== @js($copyKey)" class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                                            d="M8 16H6a2 2 0 01-2-2V6a2 2 0 012-2h8a2 2 0 012 2v2m-6 12h8a2 2 0 002-2v-8a2 2 0 00-2-2h-8a2 2 0 00-2 2v8a2 2 0 002 2z" />
                                                    </svg>
                                                    <svg x-show="copied === @js($copyKey)" x-cloak class="w-4 h-4 text-emerald-400" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7" />
                                                    </svg>
                                                </button>
                                            </dd>
                                        </div>
                                    @endforeach
                                </dl>

                                <button type="button" @click="useAccount(@js($account['email']), @js($account['password']))"
                                    class="mt-4 w-full inline-flex items-center justify-center gap-2 px-4 py-2.5 rounded-lg border border-indigo-500/40 bg-indigo-500/10 text-sm font-medium text-indigo-200 hover:bg-indigo-500/20 hover:text-white transition-colors focus:outline-none focus-visible:ring-2 focus-visible:ring-indigo-400">
                                    <template x-if="filledEmail === @js($account['email'])">
                                        <span class="inline-flex items-center gap-2">
                                            <svg class="w-4 h-4 text-emerald-400" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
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
