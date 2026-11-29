<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta http-equiv="X-UA-Compatible" content="ie=edge">
    <title>@yield('title') - Admin Panel</title>

    <!-- Favicon -->
    <link rel="shortcut icon" href="{{ asset('favicon.ico') }}">

    <!-- Fonts -->
    <link href="https://fonts.googleapis.com/css2?family=Nunito:wght@400;600;700&display=swap" rel="stylesheet">

    <!-- Tailwind CSS -->
    <link href="https://cdn.jsdelivr.net/npm/tailwindcss@2.2.19/dist/tailwind.min.css" rel="stylesheet">

    <!-- Font Awesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">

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

    <div class="min-h-screen bg-gray-100" id="app-content" style="display: none;">
        @include('admin.layouts.sidebar')

        <!-- Page Content -->
        <main class="ml-0 lg:ml-64">
            @include('admin.layouts.header')

            <div class="p-4">
                @include('admin.partials.alerts')
                @yield('content')
            </div>
        </main>
    </div>

    <!-- jQuery -->
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>

    <!-- Alpine JS -->
    <script defer src="https://cdn.jsdelivr.net/npm/alpinejs@3.x.x/dist/cdn.min.js"></script>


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
    @include('admin.layouts.scripts')
</body>

</html>
