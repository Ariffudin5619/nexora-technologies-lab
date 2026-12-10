$ErrorActionPreference = 'Stop'
Set-Location (Split-Path -Parent $PSScriptRoot)
if (!(Get-Command docker -ErrorAction SilentlyContinue)) {
    throw 'Docker Desktop with Compose is required for this script. See docs/INSTALLATION-WINDOWS.md for manual PHP and MySQL setup.'
}
function Invoke-Compose {
    & docker compose @args
    if ($LASTEXITCODE -ne 0) { throw "Docker Compose failed ($LASTEXITCODE)." }
}
Invoke-Compose version
$configPath = Join-Path (Get-Location) '.env'
$sourcePath = if (Test-Path -LiteralPath $configPath) { $configPath } else { Join-Path (Get-Location) '.env.example' }
$content = [IO.File]::ReadAllText($sourcePath)
foreach ($key in @('DB_PASSWORD', 'MYSQL_ROOT_PASSWORD')) {
    $entry = "(?m)^$key="
    if ($content -notmatch "$entry[^\r\n]+") {
        $secret = [Guid]::NewGuid().ToString('N') + [Guid]::NewGuid().ToString('N')
        if ($content -match $entry) {
            $content = $content -replace "$entry(?=\r?$)", "$key=$secret"
        } else {
            $content += "`n$key=$secret`n"
        }
    }
}
if ($sourcePath -ne $configPath -or [IO.File]::ReadAllText($configPath) -ne $content) {
    [IO.File]::WriteAllText($configPath, $content)
}
Invoke-Compose up -d --build --wait
$state = Invoke-Compose exec -T --user www-data web php scripts/smoke-test.php --account-count
if ([int]$state -eq 0) {
    Invoke-Compose exec -T --user www-data web php scripts/seed-database.php
}
Invoke-Compose exec -T --user www-data web php scripts/smoke-test.php
$port = 8080
$portEntry = Select-String -LiteralPath .env -Pattern '^WEB_PORT=([0-9]+)$' | Select-Object -Last 1
if ($portEntry) { $port = [int]$portEntry.Matches[0].Groups[1].Value }
$url = "http://127.0.0.1:$port"
foreach ($path in '/', '/products', '/login', '/employee/login', '/admin/login') {
    $response = Invoke-WebRequest -UseBasicParsing -Uri "$url$path" -TimeoutSec 10
    if ($response.StatusCode -ne 200) { throw "Unexpected HTTP status at $path." }
}
Write-Output "Nexora is running at $url"
