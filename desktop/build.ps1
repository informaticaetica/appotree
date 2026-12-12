$ErrorActionPreference = 'Stop'
Set-Location $PSScriptRoot
$version = ([xml](Get-Content Appotree.csproj -Raw)).Project.PropertyGroup.Version
if (!(Select-String -Path appotree.html -SimpleMatch "v$version") -or !(Select-String -Path setup.iss -SimpleMatch "AppVersion=$version")) {throw 'Version mismatch'}
foreach ($folder in 'published','dist') {
    if (Test-Path $folder) {throw "Use a clean project directory. Found $folder."}
}
dotnet publish Appotree.csproj -c Release -r win-x64 --self-contained true -o published
if ($LASTEXITCODE) {throw 'Publish failed'}
$smoke = Start-Process -FilePath "$PSScriptRoot\published\Appotree.exe" -ArgumentList '--smoke-test' -PassThru
if (!$smoke.WaitForExit(60000)) { $smoke.Kill(); throw 'WebView2 startup timeout' }
if ($smoke.ExitCode -ne 0) {throw "Appotree smoke test failed ($($smoke.ExitCode))"}
$compiler = "${env:ProgramFiles(x86)}\Inno Setup 6\ISCC.exe"
if (!(Test-Path $compiler)) { $compiler = (Get-Command ISCC.exe).Source }
& $compiler setup.iss
if ($LASTEXITCODE) {throw 'Setup failed'}
New-Item -ItemType File -Path published/portable.flag | Out-Null
Compress-Archive -Path published/* -DestinationPath "dist/Appotree-Portable-$version.zip"
Get-FileHash -Algorithm SHA256 -Path dist/* | ForEach-Object { "$($_.Hash)  $(Split-Path $_.Path -Leaf)" } | Set-Content dist/SHA256SUMS.txt -Encoding ascii
