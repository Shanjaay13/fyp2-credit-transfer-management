<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">

    <title>{{ config('app.name', 'Lecturer Portal') }}</title>

    <!-- Fonts -->
    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=figtree:400,500,600&display=swap" rel="stylesheet" />
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">

    <style>
		
        /* Spinner */
        .spinner {
            width: 64px;
            height: 64px;
            border: 6px solid #f3f3f3;
            border-top: 6px solid #3498db;
            border-radius: 50%;
            animation: spin 1s linear infinite;
            margin-bottom: 1rem;
            /* space between spinner and text */
        }

        @keyframes spin {
            0% {
                transform: rotate(0deg);
            }

            100% {
                transform: rotate(360deg);
            }
        }

        /* Center everything in a column */
        #loading-screen {
            position: fixed;
            inset: 0;
            background: rgba(17, 24, 39, 0.9);
            /* dark overlay */
            display: flex;
            align-items: center;
            justify-content: center;
            flex-direction: column;
            /* stack vertically */
            z-index: 9999;
            text-align: center;
        }

        /* Text styles */
        .loading-text p {
            color: #fff;
            font-size: 1.2rem;
            font-weight: bold;
            margin: 0;
        }

        .loading-text small {
            color: #bbb;
            font-size: 0.9rem;
        }
    </style>

    <!-- Scripts -->
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @stack('styles')
</head>

<body class="font-sans antialiased bg-gray-100">
    <!-- Loading Screen -->
    <div id="loading-screen">
        <div class="spinner"></div>
        <div class="loading-text">
            <p>Loading...</p>
            <small>Please wait while we prepare your content</small>
        </div>
    </div>


    <div class="min-h-screen">
        <!-- Page Content - FIXED: Changed from class="hidden" to style="display: none;" -->
        <div id="app-content" style="display: none;">
            @auth('admin')
                @include('admin.layouts.navigation')
            @elseauth('lecturer')
                @include('lecturer.layouts.navigation')
            @endauth

            <main class="ml-64 min-h-screen">
                @if (isset($header))
                    <header class="bg-white shadow">
                        <div class="max-w-7xl mx-auto py-6 px-4 sm:px-6 lg:px-8">
                            {{ $header }}
                        </div>
                    </header>
                @endif

                <div class="container mx-auto px-4 py-6">
                    @yield('content')
                </div>
            </main>
        </div>
    </div>

    <script>
        // Wait until page fully loads
        window.addEventListener('load', function() {
            setTimeout(function() {
                const loadingScreen = document.getElementById('loading-screen');
                loadingScreen.style.opacity = '0';
                loadingScreen.style.transition = 'opacity 0.5s ease';

                document.getElementById('app-content').style.display = 'block';

                setTimeout(function() {
                    loadingScreen.remove();
                }, 500);
            }, 500);
        });
    </script>

    @stack('scripts')
</body>

</html>
