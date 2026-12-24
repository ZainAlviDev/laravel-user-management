<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <title>User management</title>
    <link rel="stylesheet" href="/css/roster.css?v=4">
</head>
<body>
<main class="{{ auth()->check() ? '' : 'login' }}">
    @yield('content')
</main>
</body>
</html>
