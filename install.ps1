param(
    [switch]$SkipNode,
    [switch]$SkipAdmin,
    [string]$ProjectRoot = $PSScriptRoot
)

$ErrorActionPreference = 'Stop'

function Write-Step {
    param([string]$Message)
    Write-Host ""
    Write-Host "==> $Message" -ForegroundColor Cyan
}

function Get-ComposeCommand {
    $dockerCmd = Get-Command docker -ErrorAction SilentlyContinue
    if ($dockerCmd) {
        try {
            $null = & docker compose version 2>$null
            if ($LASTEXITCODE -eq 0) {
                return @('docker', 'compose')
            }
        } catch {}
    }

    $dockerComposeCmd = Get-Command docker-compose -ErrorAction SilentlyContinue
    if ($dockerComposeCmd) {
        return @('docker-compose')
    }

    throw "Docker Compose n'est pas disponible. Installe Docker Desktop ou docker-compose."
}

$ComposeCmd = Get-ComposeCommand

function Invoke-Compose {
    param(
        [Parameter(Mandatory = $true)]
        [string[]]$Args
    )
    & $ComposeCmd[0] $ComposeCmd[1..($ComposeCmd.Length-1)] @Args
    if ($LASTEXITCODE -ne 0) {
        throw "La commande Docker Compose a échoué : $($Args -join ' ')"
    }
}

function Invoke-AppShell {
    param(
        [Parameter(Mandatory = $true)]
        [string]$CommandText,
        [switch]$IgnoreErrors
    )

    & $ComposeCmd[0] $ComposeCmd[1..($ComposeCmd.Length-1)] exec -T app sh -lc $CommandText
    if (($LASTEXITCODE -ne 0) -and (-not $IgnoreErrors)) {
        throw "La commande applicative a échoué : $CommandText"
    }
}

Set-Location $ProjectRoot

Write-Step "Vérification des fichiers de configuration"
if (-not (Test-Path ".env")) {
    if (Test-Path ".env.example") {
        Copy-Item ".env.example" ".env"
        Write-Host ".env créé depuis .env.example"
    } else {
        throw "Le fichier .env.example est introuvable."
    }
} else {
    Write-Host ".env existe déjà"
}

Write-Step "Construction et démarrage des conteneurs"
Invoke-Compose -Args @('up', '-d', '--build')

Write-Step "Attente de disponibilité du conteneur applicatif"
Start-Sleep -Seconds 8

Write-Step "Installation des dépendances PHP (Composer)"
Invoke-AppShell -CommandText 'composer install --no-interaction --prefer-dist'

if (-not $SkipNode) {
    Write-Step "Installation des dépendances frontend et build Vite"
    if (Test-Path "package.json") {
        & $ComposeCmd[0] $ComposeCmd[1..($ComposeCmd.Length-1)] exec -T node sh -lc 'npm install && npm run build'
        if ($LASTEXITCODE -ne 0) {
            throw "L'installation/build Node a échoué."
        }
    } else {
        Write-Host "package.json non trouvé, étape Node ignorée."
    }
}

Write-Step "Initialisation Laravel"
Invoke-AppShell -CommandText 'php artisan key:generate --force'
Invoke-AppShell -CommandText 'php artisan storage:link' -IgnoreErrors

Write-Step "Migrations de base de données"
Invoke-AppShell -CommandText 'php artisan migrate --force'

Write-Step "Seeders"
Invoke-AppShell -CommandText 'php artisan db:seed --force' -IgnoreErrors

if (-not $SkipAdmin) {
    Write-Step "Création ou mise à jour du compte administrateur par défaut"
    $adminCommand = @'
php artisan tinker --execute="
\$name = 'Administrateur';
\$email = 'admin@cour-supreme.local';
\$password = 'Admin@123456';

if (class_exists(App\\Models\\User::class)) {
    \$userClass = App\\Models\\User::class;
    \$user = \$userClass::firstOrNew(['email' => \$email]);
    \$user->name = \$name;
    \$user->password = bcrypt(\$password);
    if (property_exists(\$user, 'email_verified_at')) {
        \$user->email_verified_at = now();
    }
    \$user->save();
    echo 'Compte administrateur prêt : ' . \$email;
} else {
    echo 'Modèle User introuvable';
}
"
'@
    Invoke-AppShell -CommandText $adminCommand -IgnoreErrors
}

Write-Step "Récapitulatif"
Write-Host "Application Laravel : http://localhost:8080" -ForegroundColor Green
Write-Host "Vite dev/build statique : voir conteneur node" -ForegroundColor Green
Write-Host "Nextcloud : http://localhost:8081" -ForegroundColor Green
Write-Host "Admin Laravel : admin@cour-supreme.local / Admin@123456" -ForegroundColor Yellow
Write-Host "Admin Nextcloud : admin / admin123456" -ForegroundColor Yellow

Write-Host ""
Write-Host "Installation terminée." -ForegroundColor Cyan
