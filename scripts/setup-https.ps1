param([int]$Port = 8443)
$ErrorActionPreference = 'Stop'
if ($Port -lt 1024 -or $Port -gt 65535) { throw 'Invalid HTTPS port.' }
$root = Split-Path $PSScriptRoot -Parent
$tls = Join-Path $root '.tls'
New-Item -ItemType Directory -Path $tls -Force | Out-Null
$generator = @'
#!/bin/sh
set -eu
if [ ! -s /tls/localhost.key ] || [ ! -s /tls/localhost.crt ]; then
  openssl req -x509 -newkey rsa:3072 -nodes -days 365 -sha256 \
    -keyout /tls/localhost.key -out /tls/localhost.crt -subj '/CN=localhost/O=Moodle Security Local' \
    -addext 'subjectAltName=DNS:localhost,IP:127.0.0.1,IP:::1' \
    -addext 'basicConstraints=critical,CA:FALSE' \
    -addext 'keyUsage=critical,digitalSignature,keyEncipherment' \
    -addext 'extendedKeyUsage=serverAuth'
fi
openssl x509 -in /tls/localhost.crt -outform DER -out /tls/localhost.cer
cat /etc/ssl/certs/ca-certificates.crt /tls/localhost.crt > /tls/ca-bundle.crt
openssl verify -CAfile /tls/localhost.crt /tls/localhost.crt
'@
[IO.File]::WriteAllText((Join-Path $tls 'generate.sh'), $generator.Replace("`r`n", "`n"), (New-Object Text.UTF8Encoding($false)))
& docker run --rm --mount ('type=bind,src=' + $tls + ',dst=/tls') --entrypoint sh moodle-security:local /tls/generate.sh
if ($LASTEXITCODE -ne 0) { throw 'Local TLS certificate generation failed.' }
$cert = Import-Certificate -FilePath (Join-Path $tls 'localhost.cer') -CertStoreLocation Cert:\CurrentUser\Root
[IO.File]::WriteAllText((Join-Path $tls 'thumbprint.txt'), $cert.Thumbprint)
$envFile = Join-Path $root '.env'
$content = [IO.File]::ReadAllText($envFile)
$content = [regex]::Replace($content, '(?m)^MOODLE_URL=.*$', ('MOODLE_URL=https://localhost:' + $Port))
if ($content -match '(?m)^HTTPS_PORT=') {
    $content = [regex]::Replace($content, '(?m)^HTTPS_PORT=.*$', ('HTTPS_PORT=' + $Port))
} else { $content += "`nHTTPS_PORT=$Port`n" }
[IO.File]::WriteAllText($envFile, $content, (New-Object Text.UTF8Encoding($false)))
Write-Host "HTTPS prepared at https://localhost:$Port. Restart Docker Compose to apply."
