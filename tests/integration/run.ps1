$ErrorActionPreference = 'Stop'
$root = Split-Path (Split-Path $PSScriptRoot -Parent) -Parent
Push-Location $root
try {
    & docker compose cp tests/integration/fixture.php moodle:/tmp/seb-http-fixture.php
    if ($LASTEXITCODE) { throw 'Fixture copy failed' }
    & docker compose cp tests/integration/helper.php moodle:/tmp/sso-test-helper.php
    if ($LASTEXITCODE) { throw 'Helper copy failed' }
    try {
        & docker compose exec -T --user www-data moodle php /tmp/seb-http-fixture.php
        if ($LASTEXITCODE) { throw 'Fixture creation failed' }
        & docker compose cp moodle:/tmp/seb-http-fixture.json .tmp/seb-http-fixture.json
        if ($LASTEXITCODE) { throw 'Fixture metadata copy failed' }
        & py -3 -u tests/integration/check-sso.py
        if ($LASTEXITCODE) { throw 'SSO/access checks failed' }
        & py -3 -u tests/integration/check-attempt.py
        if ($LASTEXITCODE) { throw 'Exam attempt checks failed' }
        & py -3 -u tests/integration/check-close.py
        if ($LASTEXITCODE) { throw 'No-resume checks failed' }
    } finally {
        & docker compose exec -T --user www-data moodle php /tmp/seb-http-fixture.php cleanup
        foreach ($filename in @('seb-http-fixture.json', 'seb-sso-cookies.txt', 'attempt-error.html', 'seb-origin-cookies.txt', 'seb-watch.json')) {
            $target = Join-Path $root ('.tmp/' + $filename)
            if (Test-Path -LiteralPath $target) { Remove-Item -LiteralPath $target }
        }
    }
} finally { Pop-Location }
