param(
    [string]$CommitMessage = "chore: update app and database"
)

$ErrorActionPreference = "Stop"
$Root = Split-Path -Parent $PSScriptRoot
Set-Location $Root

if (Test-Path ".env") {
    Write-Host "Running Supabase migrations..." -ForegroundColor Cyan
    & "C:\xampp\php\php.exe" "scripts/migrate.php"
    if ($LASTEXITCODE -ne 0) {
        throw "Database migration failed. Aborting push."
    }
} else {
    Write-Host "No .env found locally; skipping local migration (GitHub Actions will migrate on push if SUPABASE_DB_URL secret is set)." -ForegroundColor Yellow
}

Write-Host "Pushing changes to GitHub (triggers Vercel auto-deploy)..." -ForegroundColor Cyan
git add -A
git status --short

$staged = git diff --cached --name-only
if (-not $staged) {
    Write-Host "No changes to commit." -ForegroundColor Green
    exit 0
}

git commit -m $CommitMessage
git push origin main
Write-Host "Done! GitHub updated and Vercel deployment triggered." -ForegroundColor Green
