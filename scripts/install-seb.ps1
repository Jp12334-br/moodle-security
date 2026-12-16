param([string]$File = '')
$ErrorActionPreference = 'Stop'
$projectRoot = Split-Path $PSScriptRoot -Parent
$filename = 'SEB_3.10.2.920_SetupBundle.exe'
$expectedHash = '45e463ff49dcc39d6bb48cde3749ab7fa31d502f7dd271e9a86b04a8948893f9'
if (-not $File) {
    $cache = Join-Path $projectRoot '.tmp'
    New-Item -ItemType Directory -Path $cache -Force | Out-Null
    $File = Join-Path $cache $filename
    if (-not (Test-Path -LiteralPath $File)) {
        $download = $File + '.download'
        Invoke-WebRequest -UseBasicParsing -Uri ('https://github.com/SafeExamBrowser/seb-win-refactoring/releases/download/v3.10.2/' + $filename) -OutFile $download
        if ((Get-Item -LiteralPath $download).Length -ne 378974944 -or (Get-FileHash -LiteralPath $download -Algorithm SHA256).Hash -ne $expectedHash) {
            throw 'Invalid installer: size or SHA-256 mismatch.'
        }
        Move-Item -LiteralPath $download -Destination $File
    }
}
$File = (Resolve-Path -LiteralPath $File).Path
if ((Get-Item -LiteralPath $File).Length -ne 378974944 -or (Get-FileHash -LiteralPath $File -Algorithm SHA256).Hash -ne $expectedHash) {
    throw 'Invalid installer: size or SHA-256 mismatch.'
}
Push-Location $projectRoot
try {
    & docker compose cp $File ('moodle:/tmp/' + $filename)
    if ($LASTEXITCODE -ne 0) { throw 'Unable to copy installer to Moodle.' }
    & docker compose exec -T --user www-data moodle php /var/www/html/public/local/exam_seb/cli/import_installer.php ('--file=/tmp/' + $filename)
    if ($LASTEXITCODE -ne 0) { throw 'Unable to import installer.' }
    Write-Host 'SEB installer is available to enrolled students through the course page.'
} finally { Pop-Location }
