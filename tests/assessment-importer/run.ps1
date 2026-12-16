param([string]$Python = 'python')
$ErrorActionPreference = 'Stop'
$root = Resolve-Path (Join-Path $PSScriptRoot '../..')
Push-Location $root
$project = 'assessment-smoke-' + [guid]::NewGuid().ToString('N').Substring(0, 8)
$envfile = ".tmp/$project.env"
try {
    if (!(Test-Path '.tls/localhost.crt') -or !(Test-Path '.tls/localhost.key')) {
        throw 'Prepare the local HTTPS certificate using scripts/setup-https.ps1 before running the test.'
    }
    New-Item -ItemType Directory -Force .tmp | Out-Null
    $password = 'A9!' + [guid]::NewGuid().ToString('N')
    $token = [guid]::NewGuid().ToString('N') + [guid]::NewGuid().ToString('N')
    @("MOODLE_DB_PASSWORD=$password", "MOODLE_ADMIN_PASSWORD=$password", "ASSESSMENT_TOKEN=$token",
        'HTTP_PORT=19088', 'HTTPS_PORT=19443', 'MOODLE_URL=https://localhost:19443') |
        Set-Content -Encoding Ascii $envfile
    docker compose --env-file $envfile -p $project up -d --build --wait --wait-timeout 600 database moodle assessment-engine
    if ($LASTEXITCODE -ne 0) { throw 'Disposable Moodle failed to start.' }
    & $Python tests/assessment-importer/smoke.py --project $project --env $envfile
    if ($LASTEXITCODE -ne 0) { throw 'Assessment smoke test failed.' }
} finally {
    if (Test-Path $envfile) {
        docker compose --env-file $envfile -p $project down --volumes
        Remove-Item -LiteralPath $envfile
    }
    $pdf = ".tmp/$project.pdf"
    if (Test-Path $pdf) { Remove-Item -LiteralPath $pdf }
    Pop-Location
}
