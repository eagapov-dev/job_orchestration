<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">

    <title>{{ config('app.name', 'Workflow Orchestrator') }}</title>

    <!-- Fonts -->
    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=inter:400,500,600,700&display=swap" rel="stylesheet" />

    @viteReactRefresh
    @vite(['resources/css/app.css', 'resources/js/dashboard/main.tsx'])
</head>
<body class="antialiased bg-gray-50">
    <div id="app"></div>

    <noscript>
        <div class="flex items-center justify-center min-h-screen">
            <p class="text-gray-500">Please enable JavaScript to use the Workflow Orchestrator dashboard.</p>
        </div>
    </noscript>
</body>
</html>
