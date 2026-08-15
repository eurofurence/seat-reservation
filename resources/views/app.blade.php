<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">

        <title data-inertia>{{ config('app.name', 'Laravel') }}</title>
        <link rel="icon" type="image/svg" href="/favicon.svg">

        <script>
            (function () {
                try {
                    var stored = localStorage.getItem('theme');
                    var dark = stored === 'dark' || (stored === null && window.matchMedia('(prefers-color-scheme: dark)').matches);
                    var root = document.documentElement;
                    if (dark) root.classList.add('dark');
                    root.style.backgroundColor = dark ? 'oklch(0.205 0 0)' : 'oklch(0.985 0 0)';
                } catch (e) {}
            })();
        </script>
        <style>
            html { background-color: oklch(0.985 0 0); }
            html.dark { background-color: oklch(0.205 0 0); }
        </style>

        <!-- Scripts -->
        @routes
        @vite(['resources/js/app.js', "resources/js/Pages/{$page['component']}.vue"])
        @inertiaHead
    </head>
    <body class="font-sans antialiased bg-background text-foreground">
        @inertia
    </body>
</html>
