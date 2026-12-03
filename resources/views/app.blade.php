{{--
    app.blade.php — the one and only HTML page of the lab.
    Flow: any URL → routes/web.php → this page → @vite loads resources/js/app.js → Vue mounts on <div id="app">.
--}}
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Laravel Vue Lab</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="bg-slate-50 text-slate-800 antialiased">
    <div id="app"></div>
</body>
</html>
