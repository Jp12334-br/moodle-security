$ErrorActionPreference = 'Stop'
$target = Join-Path $PSScriptRoot '../.env'
if (Test-Path -LiteralPath $target) { Write-Host '.env existente preservado.'; exit 0 }
function New-LocalPassword {
    $bytes = New-Object byte[] 32
    $rng = [System.Security.Cryptography.RandomNumberGenerator]::Create()
    try { $rng.GetBytes($bytes) } finally { $rng.Dispose() }
    return 'Aa1!' + [Convert]::ToBase64String($bytes)
}
$content = [IO.File]::ReadAllText((Join-Path $PSScriptRoot '../.env.example'))
$content = $content.Replace('MOODLE_DB_PASSWORD=', ('MOODLE_DB_PASSWORD=' + (New-LocalPassword)))
$content = $content.Replace('MOODLE_ADMIN_PASSWORD=', ('MOODLE_ADMIN_PASSWORD=' + (New-LocalPassword)))
[IO.File]::WriteAllText($target, $content, (New-Object Text.UTF8Encoding($false)))
Write-Host 'Credenciais novas gravadas em .env. Consulte esse arquivo para entrar como admin.'
