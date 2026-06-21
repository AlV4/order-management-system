<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ config('app.name', 'Merchanto') }} — Shop</title>
    {{-- Minimal Tailwind CDN for the storefront. Production would use Vite + compiled assets. --}}
    <script src="https://cdn.tailwindcss.com"></script>
    @livewireStyles
</head>
<body class="bg-gray-50 text-gray-900 font-sans">
    <header class="bg-white shadow-sm">
        <div class="max-w-7xl mx-auto px-4 py-4 flex items-center justify-between">
            <a href="{{ route('catalog.index') }}" class="text-xl font-bold text-indigo-600">
                Merchanto
            </a>
            <nav class="text-sm text-gray-500">
                <a href="/admin" class="hover:text-indigo-600">Admin</a>
            </nav>
        </div>
    </header>

    <main class="max-w-7xl mx-auto px-4 py-8">
        {{ $slot }}
    </main>

    <footer class="mt-16 border-t py-6 text-center text-sm text-gray-400">
        &copy; {{ date('Y') }} Merchanto. All rights reserved.
    </footer>

    @livewireScripts
</body>
</html>
