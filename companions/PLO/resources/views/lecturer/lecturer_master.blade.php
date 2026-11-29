<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">

        <title>{{ config('app.name', 'GlobAssignment') }}</title>

        <!-- Fonts -->
        <link rel="preconnect" href="https://fonts.bunny.net">
        <link href="https://fonts.bunny.net/css?family=figtree:400,500,600&display=swap" rel="stylesheet" />

        <!-- Scripts -->
        @vite(['resources/css/app.css', 'resources/js/app.js'])
        @yield('scripts')
    </head>
    <body class="font-sans antialiased">
<nav aria-label="Academic Hub" style="display:flex;align-items:center;justify-content:space-between;gap:20px;padding:18px 28px;background:#fff;border-bottom:1px solid #e2e8f0;font:14px system-ui;color:#25364b"><strong>PLO Assessment System</strong><a href="{{ config('services.academic_hub.url') }}" style="color:#9a522b;text-decoration:none;font-weight:650">← Academic Hub</a></nav>
        <div class="min-h-screen bg-gray-100 dark:bg-gray-900">
        
            <!-- Page Content -->
            <main>
                @yield('indexLecturer')
                @yield('lecturerLogin')
                @yield('lecturerRegister')
            </main>
        </div>
    </body>
</html>
