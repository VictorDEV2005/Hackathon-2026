<!doctype html>
<html lang="es-MX">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#123b59">
    <title>HidroMap · Gestiona el agua, protege el futuro</title>
    @vite(['resources/css/app.css', 'resources/css/landing.css'])
</head>
<body>
    @include('landing.hero')
    @include('landing.modules')
    @include('landing.membership')
    @include('landing.contact')
</body>
</html>
