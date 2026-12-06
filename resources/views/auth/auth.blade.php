<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ config('app.name', 'Amowave') }} | Focus Studio</title>

    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=plus-jakarta-sans:400,500,600,700&display=swap" rel="stylesheet" />
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen antialiased font-['Plus_Jakarta_Sans',sans-serif] text-slate-950 bg-[#FCFCFD] relative overflow-x-hidden flex flex-col justify-between selection:bg-sky-500/15 selection:text-sky-900">

    {{-- Ambient Radial Aura (Matches Main Focus Workspace) --}}
    <div aria-hidden="true" class="pointer-events-none fixed inset-0 overflow-hidden z-0">
        <div class="absolute -top-[28%] left-1/2 -translate-x-1/2 w-[900px] h-[560px] rounded-full bg-gradient-to-b from-sky-200/45 via-cyan-100/25 to-transparent blur-3xl opacity-75"></div>
    </div>

    {{-- Top Minimal Brand Header --}}
    <header class="relative z-10 w-full max-w-5xl mx-auto px-6 pt-7 flex items-center justify-between">
        <a href="{{ url('/') }}" class="group inline-flex items-center gap-3 focus:outline-none">
            <div class="w-11 h-11 rounded-full bg-white/80 backdrop-blur-md border border-slate-900/[0.08] flex items-center justify-center transition-transform duration-300 group-hover:scale-105">
                <x-amo-mascot mood="calm" size="sm" class="w-7 h-7" />
            </div>
            <div class="flex flex-col leading-tight">
                <span class="font-semibold text-base tracking-[-0.02em] text-slate-900">Amowave</span>
                <span class="text-[11px] tracking-[0.14em] text-slate-400">Focus Studio</span>
            </div>
        </a>

        <a href="{{ url('/') }}"
           class="inline-flex items-center gap-1.5 text-xs font-medium tracking-tight text-slate-600 hover:text-slate-950 px-4 py-2 rounded-full border border-slate-900/[0.08] bg-white/80 hover:bg-white backdrop-blur-md transition-colors duration-200">
            <x-lucide-arrow-left class="w-3.5 h-3.5 pointer-events-none" />
            <span>Back to Timer</span>
        </a>
    </header>

    {{-- Main Seamless Auth Card --}}
    @php
        $initialMode = $mode ?? match (true) {
            request()->routeIs('register') || $errors->has('name') || $errors->has('password_confirmation') => 'register',
            request()->routeIs('password.request') => 'forgot',
            default => 'login',
        };
    @endphp

    <main class="relative z-10 w-full max-w-[420px] mx-auto px-5 my-10"
          x-data="{
              mode: '{{ $initialMode }}',
              showPassword: false,
              switchMode(target, path) {
                  if (this.mode === target) return;
                  this.mode = target;
                  this.showPassword = false;
                  if (window.history && path) {
                      window.history.replaceState({}, '', path);
                  }
              }
          }">

        <div class="bg-white/95 backdrop-blur-2xl rounded-[28px] border border-slate-900/[0.07] shadow-[0_24px_60px_-15px_rgba(15,23,42,0.08)] p-7 sm:p-8">

            {{-- Persistent Animated Amo Mascot (Cross-fades expressions without resetting float/blink) --}}
            <div class="flex flex-col items-center text-center mb-6">
                <div class="w-20 h-20 rounded-full bg-sky-50/80 border border-sky-200/60 flex items-center justify-center mb-3.5 shadow-inner">
                    <x-amo-mascot
                        size="md"
                        class="w-14 h-14"
                        ::data-mood="mode === 'register' ? 'celebrate' : (mode === 'forgot' ? 'rest' : 'calm')" />
                </div>

                <h1 class="text-xl font-semibold tracking-tight text-slate-950"
                    x-text="mode === 'login' ? 'Welcome back~' : (mode === 'register' ? 'Join the focus wave' : 'Reset password')">
                </h1>
                <p class="text-xs text-slate-400 mt-1 max-w-[280px] leading-relaxed"
                   x-text="mode === 'login'
                       ? 'Sign in to sync your Pomodoro sessions, tasks & playlists.'
                       : (mode === 'register'
                           ? 'Create your calm workspace and focus alongside Amo.'
                           : 'Enter your email and we will send a password reset link.')">
                </p>
            </div>

            {{-- Tactile Segmented Switcher with Smooth Sliding Pill (Sign In / Sign Up) --}}
            <div x-show="mode !== 'forgot'"
                 role="tablist"
                 aria-label="Authentication Mode"
                 class="relative grid grid-cols-2 p-1 mb-6 rounded-full bg-slate-900/[0.04] border border-slate-900/[0.05] select-none">

                {{-- Sliding White Pill --}}
                <span aria-hidden="true"
                      :class="mode === 'register' ? 'translate-x-full' : 'translate-x-0'"
                      class="pointer-events-none absolute top-1 bottom-1 left-1 w-[calc((100%-0.5rem)/2)] rounded-full bg-white shadow-[0_1px_3px_rgba(15,23,42,0.08)] transition-transform duration-300 ease-in-out">
                </span>

                <button type="button"
                        role="tab"
                        :aria-selected="mode === 'login'"
                        @click="switchMode('login', '{{ route('login', [], false) }}')"
                        :class="mode === 'login' ? 'text-slate-950' : 'text-slate-500 hover:text-slate-900'"
                        class="relative z-10 py-2 text-xs font-semibold tracking-tight rounded-full transition-colors duration-300 ease-in-out cursor-pointer">
                    Sign In
                </button>

                <button type="button"
                        role="tab"
                        :aria-selected="mode === 'register'"
                        @click="switchMode('register', '{{ route('register', [], false) }}')"
                        :class="mode === 'register' ? 'text-slate-950' : 'text-slate-500 hover:text-slate-900'"
                        class="relative z-10 py-2 text-xs font-semibold tracking-tight rounded-full transition-colors duration-300 ease-in-out cursor-pointer">
                    Sign Up
                </button>
            </div>

            {{-- Session Status (e.g. Password Reset Link Sent) --}}
            @if (session('status'))
                <div class="mb-4 px-3.5 py-2.5 rounded-2xl bg-sky-50/90 border border-sky-200/70 text-xs text-sky-800 leading-relaxed">
                    {{ session('status') }}
                </div>
            @endif

            {{-- ================= SIGN IN FORM ================= --}}
            <form x-show="mode === 'login'"
                  x-transition:enter="transition ease-out duration-250"
                  x-transition:enter-start="opacity-0 translate-y-1.5"
                  x-transition:enter-end="opacity-100 translate-y-0"
                  method="POST"
                  action="{{ route('login') }}"
                  class="space-y-4">
                @csrf

                <div>
                    <label for="login_email" class="block text-xs font-medium text-slate-600 mb-1.5">Email</label>
                    <input id="login_email"
                           type="email"
                           name="email"
                           value="{{ old('email') }}"
                           required
                           autofocus
                           autocomplete="username"
                           placeholder="you@example.com"
                           class="w-full px-4 py-2.5 text-sm rounded-full bg-slate-900/[0.03] border border-slate-900/[0.08] text-slate-950 placeholder:text-slate-400 !outline-none focus:!outline-none focus:bg-white focus:!border-sky-400 focus:!ring-2 focus:!ring-sky-400/25 transition-colors duration-200">
                    <x-input-error :messages="$errors->get('email')" class="mt-1.5 text-xs" />
                </div>

                <div>
                    <div class="flex items-center justify-between mb-1.5">
                        <label for="login_password" class="block text-xs font-medium text-slate-600">Password</label>
                        @if (Route::has('password.request'))
                            <button type="button"
                                    @click="switchMode('forgot', '{{ route('password.request', [], false) }}')"
                                    class="text-[11px] font-medium text-slate-400 hover:text-sky-600 transition-colors cursor-pointer">
                                Forgot password?
                            </button>
                        @endif
                    </div>
                    <div class="relative">
                        <input id="login_password"
                               :type="showPassword ? 'text' : 'password'"
                               name="password"
                               required
                               autocomplete="current-password"
                               placeholder="••••••••"
                               class="w-full px-4 py-2.5 pr-10 text-sm rounded-full bg-slate-900/[0.03] border border-slate-900/[0.08] text-slate-950 placeholder:text-slate-400 !outline-none focus:!outline-none focus:bg-white focus:!border-sky-400 focus:!ring-2 focus:!ring-sky-400/25 transition-colors duration-200">
                        <button type="button"
                                @click="showPassword = !showPassword"
                                :title="showPassword ? 'Hide password' : 'Show password'"
                                class="absolute inset-y-0 right-3.5 flex items-center text-slate-400 hover:text-slate-700 transition-colors cursor-pointer">
                            <x-lucide-eye x-show="!showPassword" class="w-4 h-4 pointer-events-none" />
                            <x-lucide-eye-off x-show="showPassword" x-cloak class="w-4 h-4 pointer-events-none" />
                        </button>
                    </div>
                    <x-input-error :messages="$errors->get('password')" class="mt-1.5 text-xs" />
                </div>

                <div class="flex items-center justify-between pt-0.5 px-1">
                    <label for="remember_me" class="inline-flex items-center cursor-pointer select-none">
                        <input id="remember_me"
                               type="checkbox"
                               name="remember"
                               class="rounded border-slate-300 text-sky-600 !outline-none focus:!ring-sky-400/25">
                        <span class="ms-2 text-xs text-slate-500">Remember me</span>
                    </label>
                </div>

                <button type="submit"
                        class="w-full py-2.5 px-4 rounded-full bg-slate-950 hover:bg-sky-600 active:scale-[0.99] text-white text-xs font-semibold tracking-tight shadow-[0_8px_20px_-6px_rgba(15,23,42,0.25)] transition-all duration-200 cursor-pointer">
                    Sign In
                </button>
            </form>

            {{-- ================= SIGN UP FORM ================= --}}
            <form x-show="mode === 'register'"
                  x-cloak
                  x-transition:enter="transition ease-out duration-250"
                  x-transition:enter-start="opacity-0 translate-y-1.5"
                  x-transition:enter-end="opacity-100 translate-y-0"
                  method="POST"
                  action="{{ route('register') }}"
                  class="space-y-3.5">
                @csrf

                <div>
                    <label for="reg_name" class="block text-xs font-medium text-slate-600 mb-1.5">Name</label>
                    <input id="reg_name"
                           type="text"
                           name="name"
                           value="{{ old('name') }}"
                           required
                           autocomplete="name"
                           placeholder="Your name"
                           class="w-full px-4 py-2.5 text-sm rounded-full bg-slate-900/[0.03] border border-slate-900/[0.08] text-slate-950 placeholder:text-slate-400 !outline-none focus:!outline-none focus:bg-white focus:!border-sky-400 focus:!ring-2 focus:!ring-sky-400/25 transition-colors duration-200">
                    <x-input-error :messages="$errors->get('name')" class="mt-1.5 text-xs" />
                </div>

                <div>
                    <label for="reg_email" class="block text-xs font-medium text-slate-600 mb-1.5">Email</label>
                    <input id="reg_email"
                           type="email"
                           name="email"
                           value="{{ old('email') }}"
                           required
                           autocomplete="username"
                           placeholder="you@example.com"
                           class="w-full px-4 py-2.5 text-sm rounded-full bg-slate-900/[0.03] border border-slate-900/[0.08] text-slate-950 placeholder:text-slate-400 !outline-none focus:!outline-none focus:bg-white focus:!border-sky-400 focus:!ring-2 focus:!ring-sky-400/25 transition-colors duration-200">
                    <x-input-error :messages="$errors->get('email')" class="mt-1.5 text-xs" />
                </div>

                <div>
                    <label for="reg_password" class="block text-xs font-medium text-slate-600 mb-1.5">Password</label>
                    <div class="relative">
                        <input id="reg_password"
                               :type="showPassword ? 'text' : 'password'"
                               name="password"
                               required
                               autocomplete="new-password"
                               placeholder="At least 8 characters"
                               class="w-full px-4 py-2.5 pr-10 text-sm rounded-full bg-slate-900/[0.03] border border-slate-900/[0.08] text-slate-950 placeholder:text-slate-400 !outline-none focus:!outline-none focus:bg-white focus:!border-sky-400 focus:!ring-2 focus:!ring-sky-400/25 transition-colors duration-200">
                        <button type="button"
                                @click="showPassword = !showPassword"
                                :title="showPassword ? 'Hide password' : 'Show password'"
                                class="absolute inset-y-0 right-3.5 flex items-center text-slate-400 hover:text-slate-700 transition-colors cursor-pointer">
                            <x-lucide-eye x-show="!showPassword" class="w-4 h-4 pointer-events-none" />
                            <x-lucide-eye-off x-show="showPassword" x-cloak class="w-4 h-4 pointer-events-none" />
                        </button>
                    </div>
                    <x-input-error :messages="$errors->get('password')" class="mt-1.5 text-xs" />
                </div>

                <div>
                    <label for="reg_password_confirmation" class="block text-xs font-medium text-slate-600 mb-1.5">Confirm Password</label>
                    <input id="reg_password_confirmation"
                           :type="showPassword ? 'text' : 'password'"
                           name="password_confirmation"
                           required
                           autocomplete="new-password"
                           placeholder="Repeat password"
                           class="w-full px-4 py-2.5 text-sm rounded-full bg-slate-900/[0.03] border border-slate-900/[0.08] text-slate-950 placeholder:text-slate-400 !outline-none focus:!outline-none focus:bg-white focus:!border-sky-400 focus:!ring-2 focus:!ring-sky-400/25 transition-colors duration-200">
                    <x-input-error :messages="$errors->get('password_confirmation')" class="mt-1.5 text-xs" />
                </div>

                <button type="submit"
                        class="w-full py-2.5 px-4 mt-1 rounded-full bg-slate-950 hover:bg-sky-600 active:scale-[0.99] text-white text-xs font-semibold tracking-tight shadow-[0_8px_20px_-6px_rgba(15,23,42,0.25)] transition-all duration-200 cursor-pointer">
                    Create Account
                </button>
            </form>

            {{-- ================= FORGOT PASSWORD FORM ================= --}}
            <form x-show="mode === 'forgot'"
                  x-cloak
                  x-transition:enter="transition ease-out duration-250"
                  x-transition:enter-start="opacity-0 translate-y-1.5"
                  x-transition:enter-end="opacity-100 translate-y-0"
                  method="POST"
                  action="{{ route('password.email') }}"
                  class="space-y-4">
                @csrf

                <div>
                    <label for="forgot_email" class="block text-xs font-medium text-slate-600 mb-1.5">Email</label>
                    <input id="forgot_email"
                           type="email"
                           name="email"
                           value="{{ old('email') }}"
                           required
                           placeholder="you@example.com"
                           class="w-full px-4 py-2.5 text-sm rounded-full bg-slate-900/[0.03] border border-slate-900/[0.08] text-slate-950 placeholder:text-slate-400 !outline-none focus:!outline-none focus:bg-white focus:!border-sky-400 focus:!ring-2 focus:!ring-sky-400/25 transition-colors duration-200">
                    <x-input-error :messages="$errors->get('email')" class="mt-1.5 text-xs" />
                </div>

                <button type="submit"
                        class="w-full py-2.5 px-4 rounded-full bg-slate-950 hover:bg-sky-600 active:scale-[0.99] text-white text-xs font-semibold tracking-tight shadow-[0_8px_20px_-6px_rgba(15,23,42,0.25)] transition-all duration-200 cursor-pointer">
                    Send Reset Link
                </button>

                <div class="text-center pt-1">
                    <button type="button"
                            @click="switchMode('login', '{{ route('login', [], false) }}')"
                            class="inline-flex items-center gap-1.5 text-xs font-medium text-slate-500 hover:text-slate-950 transition-colors cursor-pointer">
                        <x-lucide-arrow-left class="w-3.5 h-3.5 pointer-events-none" />
                        <span>Back to Sign In</span>
                    </button>
                </div>
            </form>

            {{-- ================= GOOGLE OAUTH DIVIDER ================= --}}
            <div x-show="mode !== 'forgot'" class="mt-5">
                <div class="relative flex items-center justify-center mb-4">
                    <div class="border-t border-slate-900/[0.06] w-full"></div>
                    <span class="bg-white px-3 text-[10px] font-mono text-slate-400 uppercase tracking-[0.16em]">or</span>
                    <div class="border-t border-slate-900/[0.06] w-full"></div>
                </div>

                <a href="{{ route('auth.google') }}"
                   class="w-full inline-flex items-center justify-center gap-2.5 px-4 py-2.5 bg-white hover:bg-slate-50 border border-slate-900/[0.08] rounded-full text-xs font-semibold tracking-tight text-slate-700 hover:text-slate-950 shadow-2xs transition-colors duration-200">
                    <svg class="w-4 h-4 shrink-0" viewBox="0 0 24 24">
                        <path fill="#EA4335" d="M12 5c1.6 0 3 .6 4.1 1.7l3.1-3.1C17.3 1.7 14.8 1 12 1 7.4 1 3.5 3.6 1.6 7.4l3.7 2.8C6.2 7.2 8.9 5 12 5z"/>
                        <path fill="#4285F4" d="M23.5 12.3c0-.8-.1-1.6-.2-2.3H12v4.5h6.5c-.3 1.5-1.1 2.8-2.4 3.6l3.7 2.9c2.2-2 3.7-5 3.7-8.7z"/>
                        <path fill="#FBBC05" d="M5.3 14.8c-.2-.7-.4-1.5-.4-2.3s.2-1.6.4-2.3L1.6 7.4C.6 9.4 0 11.6 0 14s.6 4.6 1.6 6.6l3.7-2.8z"/>
                        <path fill="#34A853" d="M12 23c3.2 0 6-1.1 8-3l-3.7-2.9c-1.1.7-2.5 1.2-4.3 1.2-3.1 0-5.8-2.1-6.7-5l-3.7 2.8C3.5 20.4 7.4 23 12 23z"/>
                    </svg>
                    <span>Continue with Google</span>
                </a>
            </div>
        </div>
    </main>

    <footer class="relative z-10 pb-6 text-center text-[11px] text-slate-400">
        Crafted with calm waves by FHNworks
    </footer>
</body>
</html>