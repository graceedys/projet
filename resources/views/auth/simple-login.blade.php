<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>Connexion - Cour Suprême</title>
    <meta name="viewport" content="width=device-width, initial-scale=1">

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="{{ asset('css/cour-supreme.css') }}" rel="stylesheet">
</head>

<body class="d-flex align-items-center justify-content-center min-vh-100" style="background:#f4f7f6;">
    <div class="card shadow border-0" style="width:420px;border-radius:18px;">
        <div class="card-body p-4">
            <div class="text-center mb-4">
                <div style="font-size:52px;">⚖️</div>
                <h3 class="fw-bold mb-1">Cour Suprême</h3>
                <div class="text-muted">Connexion sécurisée</div>
            </div>

            @if($errors->any())
                <div class="alert alert-danger">
                    {{ $errors->first() }}
                </div>
            @endif

            <form method="POST" action="{{ route('login.post') }}">
                @csrf

                <div class="mb-3">
                    <label class="form-label">Adresse email</label>
                    <input type="email" name="email" class="form-control" value="{{ old('email') }}" required autofocus>
                </div>

                <div class="mb-3">
                    <label class="form-label">Mot de passe</label>
                    <input type="password" name="password" class="form-control" required>
                </div>

                <div class="form-check mb-3">
                    <input type="checkbox" name="remember" class="form-check-input" id="remember">
                    <label for="remember" class="form-check-label">Se souvenir de moi</label>
                </div>

                <button class="btn btn-success w-100">
                    Se connecter
                </button>
            </form>
        </div>
    </div>
</body>
</html>