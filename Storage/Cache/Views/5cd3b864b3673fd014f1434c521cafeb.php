<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>NEO·BASE | Dashboard</title>

    <!-- Google Fonts -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&family=JetBrains+Mono:wght@400;500;700&display=swap" rel="stylesheet">

    <!-- Font Awesome 6 -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">

    <!-- Chart.js -->
    <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.7/dist/chart.umd.min.js"></script>

    <link rel="stylesheet" href="Public/css/DashboardStyles.css">

    <!-- Prevent flash of wrong theme -->
    <script>
        (function() {
            const s = document.createElement('style');
            s.textContent = '*,*::before,*::after{transition:none!important;animation:none!important;}';
            document.head.appendChild(s);
            const theme = localStorage.getItem('neoTheme') || 'dark';
            document.documentElement.setAttribute('data-theme', theme);
            const anim = localStorage.getItem('neoAnimations');
            if (anim === 'off') document.documentElement.setAttribute('data-animations', 'off');
            requestAnimationFrame(() => setTimeout(() => s.remove(), 30));
        })();
    </script>
</head>

<body>

    <!-- Background layers -->
    <div class="bg-grid" aria-hidden="true"></div>
    <div class="glow-sphere" id="glowSphere" aria-hidden="true"></div>
    <div class="glow-sphere-2" aria-hidden="true"></div>
    <canvas id="particleCanvas" aria-hidden="true"></canvas>
    <div class="noise-overlay" aria-hidden="true"></div>

    <!-- Scroll Progress -->
    <div class="scroll-progress" id="scrollProgress"></div>

    <div class="dashboard">

        <!-- ══════════ SIDEBAR ══════════ -->
        <aside class="sidebar" id="sidebar" aria-label="Menú principal">
            <div class="sidebar-header">
                <div class="logo-sidebar">NEO//BASE</div>
                <button class="collapse-btn" id="collapseSidebar" aria-label="Contraer sidebar">
                    <i class="fas fa-chevron-left"></i>
                </button>
            </div>

            <nav class="sidebar-nav" aria-label="Navegación">
                <div class="nav-section-label"><span>Principal</span></div>
                <a href="#" class="nav-item active" aria-current="page">
                    <i class="fas fa-chart-pie"></i>
                    <span>Dashboard</span>
                </a>
                <a href="#" class="nav-item">
                    <i class="fas fa-database"></i>
                    <span>Data Hub</span>
                    <span class="nav-badge">new</span>
                </a>
                <a href="#" class="nav-item">
                    <i class="fas fa-cube"></i>
                    <span>Módulos</span>
                </a>

                <div class="nav-section-label"><span>Análisis</span></div>
                <a href="#" class="nav-item">
                    <i class="fas fa-chart-line"></i>
                    <span>Analítica</span>
                </a>
                <a href="#" class="nav-item">
                    <i class="fas fa-users"></i>
                    <span>Usuarios</span>
                    <span class="nav-badge">48</span>
                </a>

                <div class="nav-section-label"><span>Sistema</span></div>
                <a href="#" class="nav-item">
                    <i class="fas fa-sliders"></i>
                    <span>Ajustes</span>
                </a>
                <a href="#" class="nav-item">
                    <i class="fas fa-shield-halved"></i>
                    <span>Seguridad</span>
                </a>
            </nav>

            <!-- Sidebar Profile Card -->
            <div class="sidebar-profile-card">
                <div class="sidebar-profile-avatar">
                    <i class="fas fa-user"></i>
                </div>
                <div class="sidebar-profile-info">
                    <span class="sidebar-profile-name">Carlos M.</span>
                    <span class="sidebar-profile-role">Super Admin</span>
                </div>
                <div class="sidebar-version-chip">
                    <i class="fas fa-circle-nodes"></i>
                    <span>v2.1</span>
                </div>
            </div>
        </aside>

        <!-- ══════════ MAIN CONTENT ══════════ -->
        <main class="main-content" id="main">

            <!-- Header -->
            <header class="top-header">
                <div class="header-left">
                    <div class="mobile-brand">NEO<span class="mobile-brand-dot">·</span>BASE</div>
                    <button class="mobile-menu-btn" id="mobileMenuToggle" aria-label="Abrir menú" aria-expanded="false">
                        <i class="fas fa-bars"></i>
                    </button>
                    <nav class="breadcrumb" aria-label="Ruta de navegación">
                        <span class="breadcrumb-item">NEO·BASE</span>
                        <i class="fas fa-chevron-right breadcrumb-sep"></i>
                        <span class="breadcrumb-item active">Dashboard</span>
                    </nav>
                    <div class="header-clock" id="headerClock">
                        <i class="fas fa-clock"></i>
                        <span>--:--:--</span>
                    </div>
                </div>

                <div class="header-actions" id="headerActions">
                    <!-- Search -->
                    <div class="search-wrapper">
                        <div class="search-box">
                            <i class="fas fa-search search-icon"></i>
                            <input type="text" id="globalSearch" placeholder="Buscar... (Ctrl+K)" aria-label="Buscar">
                            <kbd class="search-kbd">Ctrl+K</kbd>
                        </div>
                        <div class="search-results" id="searchResults" role="listbox" aria-label="Resultados de búsqueda"></div>
                    </div>

                    <!-- Notifications -->
                    <div class="notifications-dropdown">
                        <button class="notifications-btn" id="notificationBtn" aria-label="Notificaciones" aria-haspopup="true">
                            <i class="fas fa-bell"></i>
                            <span class="notification-badge">3</span>
                        </button>
                        <div class="notifications-panel" id="notificationsPanel" role="menu">
                            <div class="notifications-panel-header">
                                <span>Notificaciones</span>
                                <button class="notif-mark-read">Marcar leídas</button>
                            </div>
                            <div class="notification-item" role="menuitem">
                                <div class="notif-icon" style="background:rgba(0,255,136,0.1);color:var(--success);"><i class="fas fa-user-plus"></i></div>
                                <div class="notif-content">
                                    <span class="notif-text">Nuevo usuario registrado</span>
                                    <span class="notif-sub">carlos.dev@mail.com</span>
                                </div>
                                <span class="notif-time">2m</span>
                            </div>
                            <div class="notification-item" role="menuitem">
                                <div class="notif-icon" style="background:rgba(255,170,0,0.1);color:var(--warning);"><i class="fas fa-rotate"></i></div>
                                <div class="notif-content">
                                    <span class="notif-text">Actualización disponible</span>
                                    <span class="notif-sub">v2.2.0 listo para instalar</span>
                                </div>
                                <span class="notif-time">1h</span>
                            </div>
                            <div class="notification-item" role="menuitem">
                                <div class="notif-icon" style="background:rgba(255,77,77,0.1);color:var(--danger);"><i class="fas fa-triangle-exclamation"></i></div>
                                <div class="notif-content">
                                    <span class="notif-text">Error en producción</span>
                                    <span class="notif-sub">Server API 503 — 3 intentos</span>
                                </div>
                                <span class="notif-time">3h</span>
                            </div>
                        </div>
                    </div>

                    <!-- Animation Toggle -->
                    <button class="anim-toggle-btn" id="animToggle" aria-label="Toggle animaciones" title="Animaciones" data-tooltip="Animaciones (Ctrl+Shift+A)">
                        <i class="fas fa-wand-magic-sparkles"></i>
                        <span class="anim-status"></span>
                    </button>

                    <!-- Settings Button -->
                    <button class="settings-btn theme-btn" id="settingsOpen" aria-label="Abrir ajustes" title="Ajustes" data-tooltip="Ajustes (Ctrl+,)">
                        <i class="fas fa-gear"></i>
                    </button>

                    <!-- Theme Toggle -->
                    <button class="theme-btn" id="themeToggle" aria-label="Cambiar tema" aria-pressed="false" data-tooltip="Cambiar tema (Ctrl+D)">
                        <i class="fas fa-moon" id="themeIcon"></i>
                    </button>

                    <!-- Profile -->
                    <div class="user-profile-wrapper">
                        <button class="user-profile" id="profileMenuToggle" type="button" aria-haspopup="menu" aria-expanded="false" aria-controls="profileMenu">
                            <span class="user-name">Carlos M.</span>
                            <div class="avatar"><i class="fas fa-user"></i></div>
                            <i class="fas fa-chevron-down user-profile-caret"></i>
                        </button>
                        <div class="profile-menu" id="profileMenu" role="menu" aria-label="Opciones de perfil">
                            <div class="profile-menu-header">
                                <div class="avatar avatar-lg"><i class="fas fa-user"></i></div>
                                <div>
                                    <strong>Carlos M.</strong>
                                    <span>Super Admin</span>
                                </div>
                            </div>
                            <a href="#" class="profile-menu-item" role="menuitem">
                                <i class="fas fa-user"></i>
                                <span>Mi perfil</span>
                            </a>
                            <a href="#" class="profile-menu-item" role="menuitem">
                                <i class="fas fa-shield-halved"></i>
                                <span>Seguridad</span>
                            </a>
                            <a href="#" class="profile-menu-item" role="menuitem">
                                <i class="fas fa-sliders"></i>
                                <span>Ajustes</span>
                            </a>
                            <div class="profile-menu-divider"></div>
                            <a href="#" class="profile-menu-item danger" role="menuitem">
                                <i class="fas fa-right-from-bracket"></i>
                                <span>Cerrar sesión</span>
                            </a>
                        </div>
                    </div>
                </div>
            </header>

            <!-- Mobile overlay -->
            <div class="mobile-overlay" id="mobileOverlay" aria-hidden="true"></div>

            <!-- Mobile Search Overlay -->
            <div class="mobile-search-overlay" id="mobileSearchOverlay">
                <div class="mobile-search-bar">
                    <i class="fas fa-magnifying-glass mobile-search-icon"></i>
                    <input type="text" id="mobileSearchInput" placeholder="Buscar..." aria-label="Buscar">
                    <button class="mobile-search-cancel" id="mobileSearchCancel">Cancelar</button>
                </div>
                <div class="mobile-search-results" id="mobileSearchResults"></div>
            </div>

            <!-- Mobile Bottom Bar (Header Actions) -->
            <nav class="mobile-bottom-nav" id="mobileBottomNav" aria-label="Acciones móviles">
                <a href="#" class="mobile-nav-item active" data-nav="dashboard" aria-label="Dashboard">
                    <div class="mobile-nav-icon-wrap">
                        <i class="fas fa-chart-pie"></i>
                    </div>
                    <span>Dashboard</span>
                </a>
                <a href="#" class="mobile-nav-item" data-nav="datahub" aria-label="Data Hub">
                    <div class="mobile-nav-icon-wrap">
                        <i class="fas fa-database"></i>
                    </div>
                    <span>Data Hub</span>
                </a>
                <a href="#" class="mobile-nav-item" data-nav="modules" aria-label="Módulos">
                    <div class="mobile-nav-icon-wrap">
                        <i class="fas fa-cube"></i>
                    </div>
                    <span>Módulos</span>
                </a>
                <a href="#" class="mobile-nav-item" data-nav="analytics" aria-label="Analítica">
                    <div class="mobile-nav-icon-wrap">
                        <i class="fas fa-chart-line"></i>
                    </div>
                    <span>Analítica</span>
                </a>
                <a href="#" class="mobile-nav-item" data-nav="users" aria-label="Usuarios">
                    <div class="mobile-nav-icon-wrap">
                        <i class="fas fa-users"></i>
                    </div>
                    <span>Usuarios</span>
                </a>
            </nav>

            <!-- ══════════ DASHBOARD CONTENT ══════════ -->
            <div class="content-area">

                <!-- Welcome Banner -->
                <section class="welcome-banner reveal" aria-label="Bienvenida">
                    <div class="welcome-content">
                        <div class="welcome-text">
                            <h1 class="welcome-heading">
                                Buenas noches, <span class="gradient-text" id="typingTarget" data-text="Carlos">Carlos</span><span class="typing-cursor" id="typingCursor"></span>
                            </h1>
                            <p class="welcome-sub">Aquí tienes un resumen de la actividad de hoy. Todo funciona con normalidad.</p>
                        </div>
                        <div class="welcome-actions">
                            <button class="action-btn primary"><i class="fas fa-plus"></i> Nuevo reporte</button>
                            <button class="action-btn secondary"><i class="fas fa-download"></i> Exportar</button>
                        </div>
                    </div>
                    <div class="welcome-deco welcome-deco-1" aria-hidden="true"></div>
                    <div class="welcome-deco welcome-deco-2" aria-hidden="true"></div>
                    <div class="welcome-date">
                        <i class="fas fa-calendar-day"></i>
                        <span id="currentDate"></span>
                    </div>
                </section>

                <!-- System Status Bar -->
                <section class="system-status reveal" aria-label="Estado del sistema">
                    <div class="status-item">
                        <span class="status-label"><i class="fas fa-server"></i> API</span>
                        <div class="status-bar-track">
                            <div class="status-bar-fill" style="width: 98%; background: var(--nc-cyan);"></div>
                        </div>
                        <span class="status-val">98%</span>
                    </div>
                    <div class="status-item">
                        <span class="status-label"><i class="fas fa-microchip"></i> CPU</span>
                        <div class="status-bar-track">
                            <div class="status-bar-fill" style="width: 42%; background: var(--nc-blue);"></div>
                        </div>
                        <span class="status-val">42%</span>
                    </div>
                    <div class="status-item">
                        <span class="status-label"><i class="fas fa-memory"></i> RAM</span>
                        <div class="status-bar-track">
                            <div class="status-bar-fill" style="width: 67%; background: var(--nc-purple);"></div>
                        </div>
                        <span class="status-val">67%</span>
                    </div>
                    <div class="status-item">
                        <span class="status-label"><i class="fas fa-hard-drive"></i> Disk</span>
                        <div class="status-bar-track">
                            <div class="status-bar-fill" style="width: 54%; background: var(--nc-violet);"></div>
                        </div>
                        <span class="status-val">54%</span>
                    </div>
                    <div class="status-item uptime">
                        <span class="status-label"><i class="fas fa-clock"></i> Uptime</span>
                        <span class="status-val uptime-val"><span class="pulse-dot" style="width:6px;height:6px;"></span> 99.9%</span>
                    </div>
                </section>

                <!-- Stats Section -->
                <section aria-labelledby="stats-heading" class="reveal">
                    <div class="section-header">
                        <h2 id="stats-heading">Estadísticas clave</h2>
                        <span class="section-period">Junio 2026</span>
                    </div>
                    <div class="stats-grid reveal-stagger">
                        <article class="stat-card">
                            <div class="stat-top">
                                <div class="stat-icon cyan"><i class="fas fa-eye"></i></div>
                                <span class="stat-trend up"><i class="fas fa-arrow-trend-up"></i> 12.5%</span>
                            </div>
                            <div class="stat-value" data-counter="284000" data-prefix="" data-suffix="" data-format="short">0</div>
                            <div class="stat-title">Visitas totales</div>
                            <div class="stat-sparkline">
                                <svg viewBox="0 0 100 30" preserveAspectRatio="none">
                                    <polyline points="0,25 15,20 30,22 45,15 60,18 75,8 90,12 100,5" fill="none" stroke="var(--nc-cyan)" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"/>
                                    <linearGradient id="sparkCyan" x1="0" y1="0" x2="0" y2="1"><stop offset="0%" stop-color="var(--nc-cyan)" stop-opacity="0.3"/><stop offset="100%" stop-color="var(--nc-cyan)" stop-opacity="0"/></linearGradient>
                                    <polygon points="0,25 15,20 30,22 45,15 60,18 75,8 90,12 100,5 100,30 0,30" fill="url(#sparkCyan)"/>
                                </svg>
                            </div>
                        </article>
                        <article class="stat-card">
                            <div class="stat-top">
                                <div class="stat-icon blue"><i class="fas fa-dollar-sign"></i></div>
                                <span class="stat-trend up"><i class="fas fa-arrow-trend-up"></i> 8.2%</span>
                            </div>
                            <div class="stat-value" data-counter="47200" data-prefix="$" data-suffix="" data-format="currency">0</div>
                            <div class="stat-title">Ingresos</div>
                            <div class="stat-sparkline">
                                <svg viewBox="0 0 100 30" preserveAspectRatio="none">
                                    <polyline points="0,28 15,22 30,25 45,18 60,14 75,16 90,10 100,4" fill="none" stroke="var(--nc-blue)" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"/>
                                    <linearGradient id="sparkBlue" x1="0" y1="0" x2="0" y2="1"><stop offset="0%" stop-color="var(--nc-blue)" stop-opacity="0.3"/><stop offset="100%" stop-color="var(--nc-blue)" stop-opacity="0"/></linearGradient>
                                    <polygon points="0,28 15,22 30,25 45,18 60,14 75,16 90,10 100,4 100,30 0,30" fill="url(#sparkBlue)"/>
                                </svg>
                            </div>
                        </article>
                        <article class="stat-card">
                            <div class="stat-top">
                                <div class="stat-icon purple"><i class="fas fa-users"></i></div>
                                <span class="stat-trend down"><i class="fas fa-arrow-trend-down"></i> 3.1%</span>
                            </div>
                            <div class="stat-value" data-counter="1482" data-prefix="" data-suffix="" data-format="number">0</div>
                            <div class="stat-title">Usuarios activos</div>
                            <div class="stat-sparkline">
                                <svg viewBox="0 0 100 30" preserveAspectRatio="none">
                                    <polyline points="0,10 15,12 30,8 45,15 60,18 75,20 90,16 100,22" fill="none" stroke="var(--nc-purple)" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"/>
                                    <linearGradient id="sparkPurple" x1="0" y1="0" x2="0" y2="1"><stop offset="0%" stop-color="var(--nc-purple)" stop-opacity="0.3"/><stop offset="100%" stop-color="var(--nc-purple)" stop-opacity="0"/></linearGradient>
                                    <polygon points="0,10 15,12 30,8 45,15 60,18 75,20 90,16 100,22 100,30 0,30" fill="url(#sparkPurple)"/>
                                </svg>
                            </div>
                        </article>
                        <article class="stat-card">
                            <div class="stat-top">
                                <div class="stat-icon violet"><i class="fas fa-bullseye"></i></div>
                                <span class="stat-trend up"><i class="fas fa-arrow-trend-up"></i> 0.7pp</span>
                            </div>
                            <div class="stat-value" data-counter="3.6" data-prefix="" data-suffix="%" data-format="decimal">0</div>
                            <div class="stat-title">Tasa conversión</div>
                            <div class="stat-sparkline">
                                <svg viewBox="0 0 100 30" preserveAspectRatio="none">
                                    <polyline points="0,22 15,20 30,18 45,22 60,15 75,12 90,14 100,8" fill="none" stroke="var(--nc-violet)" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"/>
                                    <linearGradient id="sparkViolet" x1="0" y1="0" x2="0" y2="1"><stop offset="0%" stop-color="var(--nc-violet)" stop-opacity="0.3"/><stop offset="100%" stop-color="var(--nc-violet)" stop-opacity="0"/></linearGradient>
                                    <polygon points="0,22 15,20 30,18 45,22 60,15 75,12 90,14 100,8 100,30 0,30" fill="url(#sparkViolet)"/>
                                </svg>
                            </div>
                        </article>
                    </div>
                </section>

                <!-- Charts Section -->
                <section aria-labelledby="chart-heading" class="reveal">
                    <div class="section-header">
                        <h2 id="chart-heading">Analítica</h2>
                        <div class="time-range" data-chart-group="main">
                            <button class="time-pill" data-range="7d">7D</button>
                            <button class="time-pill active" data-range="30d">30D</button>
                            <button class="time-pill" data-range="90d">90D</button>
                            <button class="time-pill" data-range="1y">1A</button>
                        </div>
                    </div>

                    <div class="charts-grid reveal-stagger">
                        <div class="chart-card">
                            <div class="chart-header">
                                <h3><i class="fas fa-chart-line"></i> Evolución mensual</h3>
                                <span class="chart-subtitle">Visitas y conversiones</span>
                            </div>
                            <div class="chart-body"><canvas id="lineChart"></canvas></div>
                            <div class="chart-footer">
                                <div class="chart-legend">
                                    <span class="legend-item"><span class="legend-color" style="background:var(--nc-cyan);"></span> Visitas</span>
                                    <span class="legend-item"><span class="legend-color" style="background:var(--nc-violet);"></span> Conversiones</span>
                                </div>
                                <span class="chart-note">Datos simulados</span>
                            </div>
                        </div>
                        <div class="chart-card">
                            <div class="chart-header">
                                <h3><i class="fas fa-chart-bar"></i> Ventas por categoría</h3>
                                <span class="chart-subtitle">último trimestre</span>
                            </div>
                            <div class="chart-body"><canvas id="barChart"></canvas></div>
                            <div class="chart-footer">
                                <div class="chart-legend">
                                    <span class="legend-item"><span class="legend-color" style="background:var(--nc-cyan);"></span> Electrónica</span>
                                    <span class="legend-item"><span class="legend-color" style="background:var(--nc-purple);"></span> Ropa</span>
                                    <span class="legend-item"><span class="legend-color" style="background:var(--nc-blue);"></span> Hogar</span>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="charts-grid-3 reveal-stagger">
                        <div class="chart-card">
                            <div class="chart-header">
                                <h3><i class="fas fa-chart-pie"></i> Tráfico</h3>
                                <span class="chart-subtitle">por fuente</span>
                            </div>
                            <div class="chart-body"><canvas id="doughnutChart"></canvas></div>
                            <div class="chart-footer">
                                <div class="chart-legend">
                                    <span class="legend-item"><span class="legend-color" style="background:var(--nc-cyan);"></span> Búsqueda</span>
                                    <span class="legend-item"><span class="legend-color" style="background:var(--nc-purple);"></span> Directo</span>
                                    <span class="legend-item"><span class="legend-color" style="background:var(--nc-blue);"></span> Redes</span>
                                    <span class="legend-item"><span class="legend-color" style="background:var(--nc-violet);"></span> Email</span>
                                </div>
                            </div>
                        </div>
                        <div class="chart-card">
                            <div class="chart-header">
                                <h3><i class="fas fa-diagram-project"></i> Productos</h3>
                                <span class="chart-subtitle">comparativa</span>
                            </div>
                            <div class="chart-body"><canvas id="radarChart"></canvas></div>
                        </div>
                        <div class="chart-card">
                            <div class="chart-header">
                                <h3><i class="fas fa-bullseye"></i> Fuentes</h3>
                                <span class="chart-subtitle">distribución</span>
                            </div>
                            <div class="chart-body"><canvas id="polarChart"></canvas></div>
                        </div>
                    </div>
                </section>

                <!-- Data Table + Timeline -->
                <section aria-labelledby="data-heading" class="reveal">
                    <div class="section-header">
                        <h2 id="data-heading">Datos recientes</h2>
                        <button class="action-btn secondary sm"><i class="fas fa-filter"></i> Filtrar</button>
                    </div>

                    <div class="bottom-grid">
                        <!-- Table -->
                        <article class="table-card reveal-stagger">
                            <div class="table-header-row">
                                <h3><i class="fas fa-receipt"></i> Últimas transacciones</h3>
                                <span class="chip">Hoy</span>
                            </div>
                            <div class="table-scroll">
                                <table class="data-table">
                                    <thead>
                                        <tr>
                                            <th>Transacción</th>
                                            <th>Cliente</th>
                                            <th>Monto</th>
                                            <th>Estado</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <tr>
                                            <td><span class="tx-id">#TXN-4821</span></td>
                                            <td>
                                                <div class="table-user">
                                                    <div class="table-avatar" style="background:linear-gradient(135deg,var(--nc-cyan),var(--nc-blue));">MR</div>
                                                    <span>María Rodríguez</span>
                                                </div>
                                            </td>
                                            <td class="amount">$1,240.00</td>
                                            <td><span class="status-tag success"><i class="fas fa-check-circle"></i> Completado</span></td>
                                        </tr>
                                        <tr>
                                            <td><span class="tx-id">#TXN-4820</span></td>
                                            <td>
                                                <div class="table-user">
                                                    <div class="table-avatar" style="background:linear-gradient(135deg,var(--nc-purple),var(--nc-violet));">JL</div>
                                                    <span>Juan López</span>
                                                </div>
                                            </td>
                                            <td class="amount">$890.50</td>
                                            <td><span class="status-tag success"><i class="fas fa-check-circle"></i> Completado</span></td>
                                        </tr>
                                        <tr>
                                            <td><span class="tx-id">#TXN-4819</span></td>
                                            <td>
                                                <div class="table-user">
                                                    <div class="table-avatar" style="background:linear-gradient(135deg,var(--nc-blue),var(--nc-purple));">AG</div>
                                                    <span>Ana García</span>
                                                </div>
                                            </td>
                                            <td class="amount">$2,100.00</td>
                                            <td><span class="status-tag warning"><i class="fas fa-clock"></i> Pendiente</span></td>
                                        </tr>
                                        <tr>
                                            <td><span class="tx-id">#TXN-4818</span></td>
                                            <td>
                                                <div class="table-user">
                                                    <div class="table-avatar" style="background:linear-gradient(135deg,var(--nc-cyan),var(--nc-violet));">PM</div>
                                                    <span>Pedro Martín</span>
                                                </div>
                                            </td>
                                            <td class="amount">$560.00</td>
                                            <td><span class="status-tag danger"><i class="fas fa-times-circle"></i> Rechazado</span></td>
                                        </tr>
                                        <tr>
                                            <td><span class="tx-id">#TXN-4817</span></td>
                                            <td>
                                                <div class="table-user">
                                                    <div class="table-avatar" style="background:linear-gradient(135deg,var(--nc-violet),var(--nc-cyan));">LS</div>
                                                    <span>Laura Sánchez</span>
                                                </div>
                                            </td>
                                            <td class="amount">$3,420.00</td>
                                            <td><span class="status-tag success"><i class="fas fa-check-circle"></i> Completado</span></td>
                                        </tr>
                                    </tbody>
                                </table>
                            </div>
                        </article>

                        <!-- Right Column: Timeline + Tasks + Region -->
                        <div class="right-column">
                            <!-- Activity Timeline -->
                            <article class="data-card reveal-stagger">
                                <div class="card-header-row">
                                    <h3><i class="fas fa-timeline"></i> Actividad reciente</h3>
                                    <span class="chip">5 eventos</span>
                                </div>
                                <div class="timeline">
                                    <div class="timeline-item">
                                        <div class="timeline-dot success"></div>
                                        <div class="timeline-content">
                                            <span class="timeline-text">Nuevo usuario registrado</span>
                                            <span class="timeline-time">hace 2 min</span>
                                        </div>
                                    </div>
                                    <div class="timeline-item">
                                        <div class="timeline-dot cyan"></div>
                                        <div class="timeline-content">
                                            <span class="timeline-text">Pago procesado — $1,240</span>
                                            <span class="timeline-time">hace 15 min</span>
                                        </div>
                                    </div>
                                    <div class="timeline-item">
                                        <div class="timeline-dot warning"></div>
                                        <div class="timeline-content">
                                            <span class="timeline-text">Módulo de pagos actualizado</span>
                                            <span class="timeline-time">hace 1 hora</span>
                                        </div>
                                    </div>
                                    <div class="timeline-item">
                                        <div class="timeline-dot blue"></div>
                                        <div class="timeline-content">
                                            <span class="timeline-text">Backup completado</span>
                                            <span class="timeline-time">hace 3 horas</span>
                                        </div>
                                    </div>
                                    <div class="timeline-item">
                                        <div class="timeline-dot danger"></div>
                                        <div class="timeline-content">
                                            <span class="timeline-text">Alerta de seguridad — IP bloqueada</span>
                                            <span class="timeline-time">hace 5 horas</span>
                                        </div>
                                    </div>
                                </div>
                            </article>

                            <!-- Tasks with Progress -->
                            <article class="data-card reveal-stagger">
                                <div class="card-header-row">
                                    <h3><i class="fas fa-list-check"></i> Tareas del sprint</h3>
                                    <span class="chip">3/5</span>
                                </div>
                                <div class="task-list">
                                    <div class="task-item">
                                        <div class="task-info">
                                            <span class="task-name">Revisar reporte Q2</span>
                                            <span class="task-meta">Prioridad: Alta</span>
                                        </div>
                                        <div class="progress-ring small" data-progress="80" data-color="var(--nc-cyan)"></div>
                                    </div>
                                    <div class="task-item">
                                        <div class="task-info">
                                            <span class="task-name">Optimizar consultas SQL</span>
                                            <span class="task-meta">Prioridad: Media</span>
                                        </div>
                                        <div class="progress-ring small" data-progress="45" data-color="var(--nc-purple)"></div>
                                    </div>
                                    <div class="task-item">
                                        <div class="task-info">
                                            <span class="task-name">Actualizar servidores</span>
                                            <span class="task-meta">Prioridad: Baja</span>
                                        </div>
                                        <div class="progress-ring small" data-progress="100" data-color="var(--success)"></div>
                                    </div>
                                    <div class="task-item">
                                        <div class="task-info">
                                            <span class="task-name">Reunión equipo diseño</span>
                                            <span class="task-meta">Prioridad: Alta</span>
                                        </div>
                                        <div class="progress-ring small" data-progress="20" data-color="var(--danger)"></div>
                                    </div>
                                    <div class="task-item">
                                        <div class="task-info">
                                            <span class="task-name">Deploy a producción</span>
                                            <span class="task-meta">Prioridad: Crítica</span>
                                        </div>
                                        <div class="progress-ring small" data-progress="60" data-color="var(--nc-violet)"></div>
                                    </div>
                                </div>
                            </article>

                            <!-- Region Traffic -->
                            <article class="data-card reveal-stagger">
                                <div class="card-header-row">
                                    <h3><i class="fas fa-globe"></i> Tráfico por región</h3>
                                </div>
                                <div class="region-list">
                                    <div class="region-item">
                                        <span class="region-name">Norteamérica</span>
                                        <div class="region-bar-track"><div class="region-bar-fill" data-width="42" style="background:var(--nc-cyan);"></div></div>
                                        <span class="region-pct">42%</span>
                                    </div>
                                    <div class="region-item">
                                        <span class="region-name">Europa</span>
                                        <div class="region-bar-track"><div class="region-bar-fill" data-width="31" style="background:var(--nc-blue);"></div></div>
                                        <span class="region-pct">31%</span>
                                    </div>
                                    <div class="region-item">
                                        <span class="region-name">Asia-Pacífico</span>
                                        <div class="region-bar-track"><div class="region-bar-fill" data-width="18" style="background:var(--nc-purple);"></div></div>
                                        <span class="region-pct">18%</span>
                                    </div>
                                    <div class="region-item">
                                        <span class="region-name">Latinoamérica</span>
                                        <div class="region-bar-track"><div class="region-bar-fill" data-width="9" style="background:var(--nc-violet);"></div></div>
                                        <span class="region-pct">9%</span>
                                    </div>
                                </div>
                            </article>
                        </div>
                    </div>
                </section>
            </div>

            <!-- Footer -->
            <footer class="dashboard-footer">
                <div class="footer-content">
                    <div class="footer-brand">
                        <div class="footer-logo">NEO//BASE</div>
                        <p class="footer-tagline">Arquitectura digital · minimalismo futurista</p>
                    </div>
                    <div class="footer-col">
                        <h4 class="footer-col-title">Producto</h4>
                        <div class="footer-links">
                            <a href="#">Documentación</a>
                            <a href="#">Changelog</a>
                            <a href="#">Roadmap</a>
                        </div>
                    </div>
                    <div class="footer-col">
                        <h4 class="footer-col-title">Soporte</h4>
                        <div class="footer-links">
                            <a href="#">Centro de ayuda</a>
                            <a href="#">Contacto</a>
                            <a href="#">Status</a>
                        </div>
                    </div>
                    <div class="footer-col">
                        <h4 class="footer-col-title">Legal</h4>
                        <div class="footer-links">
                            <a href="#">Privacidad</a>
                            <a href="#">Términos</a>
                            <a href="#">Cookies</a>
                        </div>
                    </div>
                    <div class="footer-social">
                        <a href="#" aria-label="GitHub"><i class="fab fa-github"></i></a>
                        <a href="#" aria-label="X (Twitter)"><i class="fab fa-x-twitter"></i></a>
                        <a href="#" aria-label="Discord"><i class="fab fa-discord"></i></a>
                    </div>
                </div>
                <div class="footer-bottom">
                    <span>&copy; 2026 NeoBase Technologies</span>
                    <span class="footer-chip"><i class="fas fa-circle-nodes"></i> sistema dual · v2.1</span>
                </div>
            </footer>
            <!-- Settings Panel -->
            <div class="settings-overlay" id="settingsOverlay"></div>
            <aside class="settings-panel" id="settingsPanel" aria-label="Panel de ajustes">
                <div class="settings-header">
                    <h2><i class="fas fa-sliders"></i> Ajustes</h2>
                    <button class="settings-close" id="settingsClose" aria-label="Cerrar ajustes">
                        <i class="fas fa-times"></i>
                    </button>
                </div>

                <div class="settings-tabs">
                    <button class="settings-tab active" data-tab="appearance">
                        <i class="fas fa-palette"></i>
                        <span>Apariencia</span>
                    </button>
                    <button class="settings-tab" data-tab="background">
                        <i class="fas fa-image"></i>
                        <span>Fondo</span>
                    </button>
                    <button class="settings-tab" data-tab="animations">
                        <i class="fas fa-wand-magic-sparkles"></i>
                        <span>Animaciones</span>
                    </button>
                    <button class="settings-tab" data-tab="layout">
                        <i class="fas fa-table-columns"></i>
                        <span>Diseño</span>
                    </button>
                    <button class="settings-tab" data-tab="clock">
                        <i class="fas fa-clock"></i>
                        <span>Reloj</span>
                    </button>
                    <button class="settings-tab" data-tab="info">
                        <i class="fas fa-circle-info"></i>
                        <span>Info</span>
                    </button>
                </div>

                <div class="settings-body">
                    <!-- Appearance Tab -->
                    <div class="settings-tab-content active" data-content="appearance">
                        <div class="settings-section">
                            <h3 class="settings-section-title">Color de acento</h3>
                            <div class="settings-color-swatches" id="accentColorPicker">
                                <button class="settings-swatch active" data-color="cyan" style="background:linear-gradient(135deg,#0FCEED,#5BA7F2);" title="Cyan"></button>
                                <button class="settings-swatch" data-color="blue" style="background:linear-gradient(135deg,#5BA7F2,#8B5CF6);" title="Azul"></button>
                                <button class="settings-swatch" data-color="purple" style="background:linear-gradient(135deg,#8F84EC,#BB6CE9);" title="Púrpura"></button>
                                <button class="settings-swatch" data-color="violet" style="background:linear-gradient(135deg,#BB6CE9,#F472B6);" title="Violeta"></button>
                                <button class="settings-swatch" data-color="green" style="background:linear-gradient(135deg,#00FF88,#10B981);" title="Verde"></button>
                                <button class="settings-swatch" data-color="orange" style="background:linear-gradient(135deg,#FFAA00,#F59E0B);" title="Naranja"></button>
                                <button class="settings-swatch" data-color="rose" style="background:linear-gradient(135deg,#F472B6,#EC4899);" title="Rosa"></button>
                                <button class="settings-swatch" data-color="emerald" style="background:linear-gradient(135deg,#34D399,#059669);" title="Esmeralda"></button>
                            </div>
                        </div>
                        <div class="settings-section">
                            <h3 class="settings-section-title">Estilo de tarjetas</h3>
                            <div class="settings-option-group" id="cardStylePicker">
                                <button class="settings-option active" data-value="glass"><i class="fas fa-droplet"></i> Cristal</button>
                                <button class="settings-option" data-value="flat"><i class="fas fa-square"></i> Plano</button>
                                <button class="settings-option" data-value="gradient"><i class="fas fa-border-top-left"></i> Borde gradiente</button>
                            </div>
                        </div>
                        <div class="settings-section">
                            <h3 class="settings-section-title">Radio de bordes</h3>
                            <div class="settings-option-group" id="borderRadiusPicker">
                                <button class="settings-option" data-value="none">Ninguno</button>
                                <button class="settings-option" data-value="small">Pequeño</button>
                                <button class="settings-option active" data-value="medium">Medio</button>
                                <button class="settings-option" data-value="large">Grande</button>
                                <button class="settings-option" data-value="xl">XL</button>
                            </div>
                        </div>
                        <div class="settings-section">
                            <h3 class="settings-section-title">Tamaño de fuente</h3>
                            <div class="settings-option-group" id="fontSizePicker">
                                <button class="settings-option" data-value="small">Pequeño</button>
                                <button class="settings-option active" data-value="normal">Normal</button>
                                <button class="settings-option" data-value="large">Grande</button>
                            </div>
                        </div>
                    </div>

                    <!-- Background Tab -->
                    <div class="settings-tab-content" data-content="background">
                        <div class="settings-section">
                            <h3 class="settings-section-title">Efectos de fondo</h3>
                            <div class="settings-toggle-row">
                                <div><span class="settings-label">Partículas</span><span class="settings-desc">Partículas animadas en el fondo</span></div>
                                <label class="settings-switch"><input type="checkbox" id="particlesToggle" checked><span class="settings-switch-slider"></span></label>
                            </div>
                            <div class="settings-slider-row" id="particleCountRow">
                                <div class="settings-slider-header"><span class="settings-label">Cantidad</span><span class="settings-slider-val" id="particleCountVal">50</span></div>
                                <input type="range" id="particleCountSlider" min="10" max="120" value="50" class="settings-slider">
                            </div>
                            <div class="settings-slider-row" id="particleSpeedRow">
                                <div class="settings-slider-header"><span class="settings-label">Velocidad</span><span class="settings-slider-val" id="particleSpeedVal">0.35</span></div>
                                <input type="range" id="particleSpeedSlider" min="10" max="100" value="35" class="settings-slider">
                            </div>
                            <div class="settings-toggle-row">
                                <div><span class="settings-label">Esfera de brillo</span><span class="settings-desc">Efecto de resplandor ambiental</span></div>
                                <label class="settings-switch"><input type="checkbox" id="glowSphereToggle" checked><span class="settings-switch-slider"></span></label>
                            </div>
                            <div class="settings-toggle-row">
                                <div><span class="settings-label">Cuadrícula</span><span class="settings-desc">Rejilla de fondo sutil</span></div>
                                <label class="settings-switch"><input type="checkbox" id="gridToggle" checked><span class="settings-switch-slider"></span></label>
                            </div>
                            <div class="settings-toggle-row">
                                <div><span class="settings-label">Ruido</span><span class="settings-desc">Textura de ruido superpuesta</span></div>
                                <label class="settings-switch"><input type="checkbox" id="noiseToggle" checked><span class="settings-switch-slider"></span></label>
                            </div>
                            <div class="settings-toggle-row">
                                <div><span class="settings-label">Conexiones</span><span class="settings-desc">Líneas entre partículas cercanas</span></div>
                                <label class="settings-switch"><input type="checkbox" id="particleConnectionsToggle" checked><span class="settings-switch-slider"></span></label>
                            </div>
                            <div class="settings-slider-row" id="connectionDistRow">
                                <div class="settings-slider-header"><span class="settings-label">Distancia conexión</span><span class="settings-slider-val" id="connectionDistVal">120</span></div>
                                <input type="range" id="connectionDistSlider" min="50" max="250" value="120" class="settings-slider">
                            </div>
                            <div class="settings-slider-row" id="particleSizeRow">
                                <div class="settings-slider-header"><span class="settings-label">Tamaño partículas</span><span class="settings-slider-val" id="particleSizeVal">1.0</span></div>
                                <input type="range" id="particleSizeSlider" min="3" max="30" value="10" class="settings-slider">
                            </div>
                        </div>
                    </div>

                    <!-- Animations Tab -->
                    <div class="settings-tab-content" data-content="animations">
                        <div class="settings-section">
                            <h3 class="settings-section-title">Animaciones</h3>
                            <div class="settings-toggle-row">
                                <div><span class="settings-label">Animaciones globales</span><span class="settings-desc">Activar/desactivar todas las animaciones</span></div>
                                <label class="settings-switch"><input type="checkbox" id="globalAnimToggle" checked><span class="settings-switch-slider"></span></label>
                            </div>
                            <div class="settings-toggle-row">
                                <div><span class="settings-label">Efecto 3D en tarjetas</span><span class="settings-desc">Inclinación al pasar el mouse</span></div>
                                <label class="settings-switch"><input type="checkbox" id="tilt3DToggle" checked><span class="settings-switch-slider"></span></label>
                            </div>
                            <div class="settings-toggle-row">
                                <div><span class="settings-label">Scroll reveal</span><span class="settings-desc">Aparición al hacer scroll</span></div>
                                <label class="settings-switch"><input type="checkbox" id="scrollRevealToggle" checked><span class="settings-switch-slider"></span></label>
                            </div>
                            <div class="settings-toggle-row">
                                <div><span class="settings-label">Contadores animados</span><span class="settings-desc">Animación de conteo en estadísticas</span></div>
                                <label class="settings-switch"><input type="checkbox" id="counterAnimToggle" checked><span class="settings-switch-slider"></span></label>
                            </div>
                            <div class="settings-toggle-row">
                                <div><span class="settings-label">Efecto ripple</span><span class="settings-desc">Onda al hacer clic en botones</span></div>
                                <label class="settings-switch"><input type="checkbox" id="rippleToggle" checked><span class="settings-switch-slider"></span></label>
                            </div>
                            <div class="settings-toggle-row">
                                <div><span class="settings-label">Efecto typing</span><span class="settings-desc">Efecto de escritura en el saludo</span></div>
                                <label class="settings-switch"><input type="checkbox" id="typingToggle" checked><span class="settings-switch-slider"></span></label>
                            </div>
                        </div>
                        <div class="settings-section">
                            <h3 class="settings-section-title">Velocidad de animación</h3>
                            <div class="settings-option-group" id="animSpeedPicker">
                                <button class="settings-option" data-value="slow">Lenta</button>
                                <button class="settings-option active" data-value="normal">Normal</button>
                                <button class="settings-option" data-value="fast">Rápida</button>
                            </div>
                        </div>
                    </div>

                    <!-- Layout Tab -->
                    <div class="settings-tab-content" data-content="layout">
                        <div class="settings-section">
                            <h3 class="settings-section-title">Diseño</h3>
                            <div class="settings-toggle-row">
                                <div><span class="settings-label">Modo compacto</span><span class="settings-desc">Reducir espaciados y tamaños</span></div>
                                <label class="settings-switch"><input type="checkbox" id="compactToggle"><span class="settings-switch-slider"></span></label>
                            </div>
                        </div>
                        <div class="settings-section">
                            <h3 class="settings-section-title">Espaciado</h3>
                            <div class="settings-option-group" id="spacingPicker">
                                <button class="settings-option" data-value="compact">Compacto</button>
                                <button class="settings-option active" data-value="normal">Normal</button>
                                <button class="settings-option" data-value="spacious">Espacioso</button>
                            </div>
                        </div>
                    </div>

                    <!-- Clock Tab -->
                    <div class="settings-tab-content" data-content="clock">
                        <div class="settings-section">
                            <h3 class="settings-section-title">Reloj</h3>
                            <div class="settings-toggle-row">
                                <div><span class="settings-label">Mostrar reloj</span><span class="settings-desc">Reloj en tiempo real en el header</span></div>
                                <label class="settings-switch"><input type="checkbox" id="clockToggle" checked><span class="settings-switch-slider"></span></label>
                            </div>
                        </div>
                        <div class="settings-section">
                            <h3 class="settings-section-title">Formato</h3>
                            <div class="settings-option-group" id="clockFormatPicker">
                                <button class="settings-option active" data-value="24h">24 horas</button>
                                <button class="settings-option" data-value="12h">12 horas</button>
                            </div>
                        </div>
                    </div>

                    <!-- Info Tab -->
                    <div class="settings-tab-content" data-content="info">
                        <div class="settings-section">
                            <h3 class="settings-section-title">Atajos de teclado</h3>
                            <div class="kbd-shortcut-list">
                                <div class="kbd-shortcut-row">
                                    <span class="kbd-shortcut-label">Abrir búsqueda</span>
                                    <div class="kbd-shortcut-keys"><span class="kbd-key">Ctrl</span><span class="kbd-key">K</span></div>
                                </div>
                                <div class="kbd-shortcut-row">
                                    <span class="kbd-shortcut-label">Cerrar paneles</span>
                                    <div class="kbd-shortcut-keys"><span class="kbd-key">Esc</span></div>
                                </div>
                                <div class="kbd-shortcut-row">
                                    <span class="kbd-shortcut-label">Cambiar tema</span>
                                    <div class="kbd-shortcut-keys"><span class="kbd-key">Ctrl</span><span class="kbd-key">D</span></div>
                                </div>
                                <div class="kbd-shortcut-row">
                                    <span class="kbd-shortcut-label">Abrir ajustes</span>
                                    <div class="kbd-shortcut-keys"><span class="kbd-key">Ctrl</span><span class="kbd-key">,</span></div>
                                </div>
                                <div class="kbd-shortcut-row">
                                    <span class="kbd-shortcut-label">Toggle animaciones</span>
                                    <div class="kbd-shortcut-keys"><span class="kbd-key">Ctrl</span><span class="kbd-key">Shift</span><span class="kbd-key">A</span></div>
                                </div>
                            </div>
                        </div>
                        <div class="settings-section">
                            <h3 class="settings-section-title">Exportar / Importar</h3>
                            <p style="font-size:0.78rem;color:var(--text-muted);margin-bottom:0.6rem;">Guarda o restaura tu configuración como archivo JSON.</p>
                            <div class="settings-export-import">
                                <button class="settings-export-btn" id="settingsExportBtn"><i class="fas fa-download"></i> Exportar</button>
                                <button class="settings-import-btn" id="settingsImportBtn"><i class="fas fa-upload"></i> Importar</button>
                                <input type="file" class="settings-import-input" id="settingsImportInput" accept=".json">
                            </div>
                        </div>
                        <div class="settings-section">
                            <h3 class="settings-section-title">Acerca de</h3>
                            <div class="settings-about-card">
                                <div class="settings-about-logo">NEO//BASE</div>
                                <div class="settings-about-version">v3.0 · Dashboard Professional</div>
                                <div class="settings-about-desc">Panel de control con diseño futurista, animaciones fluidas y configuración completa.</div>
                                <div class="settings-about-stack">
                                    <span class="settings-about-chip">HTML5</span>
                                    <span class="settings-about-chip">CSS3</span>
                                    <span class="settings-about-chip">Vanilla JS</span>
                                    <span class="settings-about-chip">Chart.js</span>
                                    <span class="settings-about-chip">Font Awesome</span>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="settings-footer">
                    <button class="settings-reset-btn" id="settingsResetBtn">
                        <i class="fas fa-rotate-left"></i> Restablecer todo
                    </button>
                    <span class="settings-version">v3.0 · Panel de ajustes</span>
                </div>
            </aside>

        <!-- Back to Top -->
            <button class="back-to-top" id="backToTop" aria-label="Volver arriba" data-tooltip="Volver arriba">
                <i class="fas fa-arrow-up"></i>
            </button>
        </main>
    </div>

    <script src="Public/js/DashboardScript.js"></script>
</body>
</html>