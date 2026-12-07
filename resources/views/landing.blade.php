<!doctype html>
<html lang="es-MX">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#123b59">
    <title>HidroMap · Gestiona el agua, protege el futuro</title>
    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=inter:400,500,600,700&display=swap" rel="stylesheet">
    @vite(['resources/css/app.css', 'resources/css/landing.css', 'resources/js/app.js'])
</head>
<body>
    @include('landing.hero')
    @include('landing.modules')
    @include('landing.preview')
    <section id="hidromap-3d" class="section">
        @include('prototype.survey-viewer', [
            'modelTitle' => 'Explora la presa en HidroMap 3D',
            'modelUrl' => asset('models/presa-demo.glb'),
            'modelLoading' => 'lazy',
        ])
    </section>
    @include('landing.membresia')
    @include('landing.contact')
</body>
</html>
