<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Amowave')</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <script defer src="https://cdn.jsdelivr.net/npm/alpinejs@3.x.x/dist/cdn.min.js"></script>
</head>
<body class="bg-[#F8FAFC] text-slate-800 antialiased selection:bg-sky-100 selection:text-sky-900">
    <div class="min-h-screen flex flex-col">
        @yield('topbar')

        @if (session('status'))
            <div class="max-w-[1440px] w-full mx-auto px-6 pt-4">
                <div class="bg-sky-50 border border-sky-200 text-[#0284C7] text-sm px-4 py-2.5 rounded-xl">
                    {{ session('status') }}
                </div>
            </div>
        @endif

        @if ($errors->any())
            <div class="max-w-[1440px] w-full mx-auto px-6 pt-4">
                <div class="bg-rose-50 border border-rose-200 text-rose-700 text-sm px-4 py-2.5 rounded-xl">
                    {{ $errors->first() }}
                </div>
            </div>
        @endif

        @yield('content')
    </div>

    @stack('scripts')
</body>
</html>