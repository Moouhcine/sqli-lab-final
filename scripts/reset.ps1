param(
    [ValidatePattern('^[a-z0-9][a-z0-9_-]*$')]
    [string]$ProjectName,
    [ValidateRange(1, 65535)]
    [int]$Port
)

$ErrorActionPreference = 'Stop'
$oldPort = $env:APP_PORT
Push-Location (Join-Path $PSScriptRoot '..')
try {
    if ($PSBoundParameters.ContainsKey('Port')) { $env:APP_PORT = [string]$Port }
    if (-not $ProjectName) {
        $config = docker compose config --format json
        if ($LASTEXITCODE -ne 0) { throw 'Lecture de la configuration Compose impossible.' }
        $ProjectName = ($config | ConvertFrom-Json).name
        $config = $null
    }
    if ($ProjectName -cnotmatch '^[a-z0-9][a-z0-9_-]*$') { throw 'Nom de projet Compose invalide.' }

    $confirmed = Read-Host "Saisis $ProjectName pour confirmer la suppression des volumes de ce projet Compose"
    if ($confirmed -cne $ProjectName) {
        Write-Output 'Réinitialisation annulée.'
        return
    }

    docker compose -p $ProjectName down --volumes
    if ($LASTEXITCODE -ne 0) { throw 'Arrêt du projet Compose impossible.' }
    docker compose -p $ProjectName up --build --pull never -d --wait
    if ($LASTEXITCODE -ne 0) { throw 'Redémarrage du projet Compose impossible.' }

    $binding = docker compose -p $ProjectName port app 80
    if ($LASTEXITCODE -ne 0 -or $binding -notmatch '^127\.0\.0\.1:[0-9]+$') { throw 'Liaison HTTP locale inattendue.' }
    $url = "http://$binding/"
    Add-Type -AssemblyName System.Net.Http
    $handler = [System.Net.Http.HttpClientHandler]::new()
    $handler.UseProxy = $false
    $client = [System.Net.Http.HttpClient]::new($handler)
    $client.Timeout = [TimeSpan]::FromSeconds(2)
    try {
        for ($attempt = 0; $attempt -lt 30; $attempt++) {
            try {
                $response = $client.GetAsync($url).GetAwaiter().GetResult()
                $ready = $response.IsSuccessStatusCode
                $response.Dispose()
                if ($ready) {
                    Write-Output "Projet $ProjectName prêt sur $url"
                    return
                }
            } catch [System.Net.Http.HttpRequestException], [System.Threading.Tasks.TaskCanceledException] {
                # Retry while Apache starts.
            }
            Start-Sleep -Seconds 1
        }
        throw 'Le service HTTP ne répond pas.'
    } finally {
        $client.Dispose()
    }
} finally {
    $env:APP_PORT = $oldPort
    Pop-Location
}
