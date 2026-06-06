<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>{{ config('app.name', 'Cour Suprême') }}</title>
    <meta name="viewport" content="width=device-width, initial-scale=1">

    @vite(['resources/css/app.css', 'resources/js/app.js'])

    <link href="{{ asset('css/cour-supreme.css') }}" rel="stylesheet">

    @stack('styles')
</head>

<body>
<div class="cs-top-flag">
    <div class="flag-green"></div>
    <div class="flag-yellow"></div>
    <div class="flag-red"></div>
</div>

<header class="cs-header">
    <div class="d-flex align-items-center gap-3">
        <div class="cs-emblem">
            <img 
                src="{{ asset('images/logo-cour-supreme.png') }}" 
                alt="Cour Suprême"
                class="cs-logo"
            >
        </div>
        <div>
            <h1>COUR SUPRÊME</h1>
            <div class="subtitle">DE LA RÉPUBLIQUE DU CONGO</div>
            <div class="motto">Justice - Équité - Intégrité</div>
        </div>
    </div>

    <div class="cs-user-box d-flex align-items-center gap-3">

        <div class="text-end d-none d-md-block">
            <div class="small text-muted">Bienvenue,</div>
            <strong>{{ auth()->user()?->display_name ?? 'Utilisateur' }}</strong>
            <div class="small text-muted">
                {{ auth()->user()?->role?->name ?? '-' }}
            </div>
        </div>

        <div class="dropdown">
            <button class="btn p-0 border-0 bg-transparent d-flex align-items-center gap-2"
                    type="button"
                    data-bs-toggle="dropdown"
                    aria-expanded="false">

                <div class="cs-user-avatar">
                    {{ strtoupper(substr(auth()->user()?->first_name ?? 'U', 0, 1)) }}{{ strtoupper(substr(auth()->user()?->last_name ?? '', 0, 1)) }}
                </div>

                <i class="bi bi-chevron-down text-muted"></i>
            </button>

            <ul class="dropdown-menu dropdown-menu-end shadow border-0 mt-2">
                <li class="px-3 py-2 border-bottom">
                    <div class="fw-semibold">
                        {{ auth()->user()?->display_name ?? 'Utilisateur' }}
                    </div>
                    <div class="small text-muted">
                        {{ auth()->user()?->role?->name ?? '-' }}
                    </div>
                </li>

                <li>
                    <a class="dropdown-item" href="{{ route('password.request') }}">
                        <i class="bi bi-key me-2"></i>
                        Mot de passe
                    </a>
                </li>

                <li>
                    <form method="POST" action="{{ route('logout') }}">
                        @csrf
                        <button type="submit" class="dropdown-item text-danger">
                            <i class="bi bi-box-arrow-right me-2"></i>
                            Déconnexion
                        </button>
                    </form>
                </li>
            </ul>
        </div>

    </div>
</header>

<div class="cs-wrapper">
    <aside class="cs-sidebar">
        <nav>
            <a href="{{ route('dashboard', request()->query()) }}" class="{{ request()->routeIs('dashboard') ? 'active' : '' }}">
                <i class="bi bi-house-door-fill"></i> Tableau de bord
            </a>

            <a href="{{ route('court-cases.index', request()->query()) }}" class="{{ request()->routeIs('court-cases.*') ? 'active' : '' }}">
                <i class="bi bi-folder-fill"></i> Dossiers
            </a>

            <a href="{{ route('court-cases.create') }}">
                <i class="bi bi-folder-plus"></i> Nouveau dossier
            </a>

            <a href="{{ route('references.index') }}" class="{{ request()->routeIs('references.*') ? 'active' : '' }}">
                <i class="bi bi-journal-text"></i> Référentiels
            </a>

            <a href="{{ route('nextcloud.index', request()->query()) }}" class="{{ request()->routeIs('nextcloud.*') ? 'active' : '' }}">
                <i class="bi bi-cloud-arrow-up-fill"></i> Nextcloud
            </a>

            <a href="{{ route('statistics.index', request()->query()) }}" class="{{ request()->routeIs('statistics.*') ? 'active' : '' }}">
                <i class="bi bi-bar-chart-line-fill"></i> Statistiques
            </a>
        </nav>

        <div class="cs-sidebar-footer">
            <div class="scale">⚖️</div>
            <strong>Cour Suprême</strong><br>
            République du Congo
            <div class="small mt-3">Version 1.0.0</div>
        </div>
    </aside>

    <main class="cs-main">
        @if(session('success'))
            <div class="alert alert-success cs-alert">
                {{ session('success') }}
            </div>
        @endif

        @if($errors->any())
            <div class="alert alert-danger cs-alert">
                <ul class="mb-0">
                    @foreach($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        @yield('content')
    </main>
</div>



@stack('scripts')
</body>
</html>