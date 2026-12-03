{{--
    app.blade.php — the one and only HTML page of the lab.
    Flow: any URL → routes/web.php → this page → @vite loads resources/js/app.js → Vue mounts on <div id="app">.
--}}
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="color-scheme" content="light dark">
    <title>Laravel Vue Lab</title>

    {{--
        No "flash" of the wrong theme (level 33): this tiny script runs BEFORE the page is drawn.
        It reads the saved choice (light / dark / system) and puts class="dark" on <html> right away.
        Vue's composables/useTheme.js keeps it in sync afterwards.
    --}}
    <script>
        (() => {
            const choice = localStorage.getItem('lab-theme') || 'system';
            const prefersDark = window.matchMedia('(prefers-color-scheme: dark)').matches;
            document.documentElement.classList.toggle('dark', choice === 'dark' || (choice === 'system' && prefersDark));
        })();
    </script>

    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-dvh bg-canvas font-sans text-ink antialiased">
    <div id="app"></div>
</body>
</html>
