# Build Play Store AAB with IPv4 + long timeouts (fixes flaky dl.google.com on Windows).
$ErrorActionPreference = "Stop"
Set-Location $PSScriptRoot

if (-not $env:JAVA_HOME) {
    $jbr = "C:\Program Files\Android\Android Studio\jbr"
    if (Test-Path $jbr) { $env:JAVA_HOME = $jbr }
}

$env:JAVA_TOOL_OPTIONS = "-Djava.net.preferIPv4Stack=true"
$env:GRADLE_OPTS = "-Djava.net.preferIPv4Stack=true -Dorg.gradle.internal.http.connectionTimeout=600000 -Dorg.gradle.internal.http.socketTimeout=600000"

Write-Host "JAVA_HOME=$env:JAVA_HOME"
Write-Host "Building release AAB (IPv4 preferred)..."
flutter build appbundle --release
if ($LASTEXITCODE -ne 0) { exit $LASTEXITCODE }

$aab = Join-Path $PSScriptRoot "build\app\outputs\bundle\release\app-release.aab"
if (Test-Path $aab) {
    Write-Host ""
    Write-Host "SUCCESS: $aab"
    Get-Item $aab | Format-List FullName, Length, LastWriteTime
} else {
    Write-Host "Build reported success but AAB not at expected path. Searching..."
    Get-ChildItem (Join-Path $PSScriptRoot "build") -Recurse -Filter "*.aab" -ErrorAction SilentlyContinue |
        Select-Object FullName, Length
}
