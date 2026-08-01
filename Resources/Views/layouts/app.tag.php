<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>@yield('title')</title>
    <link rel="stylesheet" href="/css/nanocore.css">
</head>
<body>
    <header>
        <h1>Mi Aplicación NanoCore</h1>
        <nav>
            <a href="/">Inicio</a>
            <a href="/dashboard">Dashboard</a>
        </nav>
    </header>

    <main>
        @yield('content')
    </main>

    <footer>
        <p>&copy; 2026 NanoCore Framework</p>
    </footer>
</body>
</html>
