# Atajos para desarrollar StockFlow con Docker (no requiere PHP, Composer, Node ni MySQL locales).
#
#   .\dev.ps1 up                         levanta app (8000), vite (5173) y MySQL (3317)
#   .\dev.ps1 down                       detiene (conserva la base de datos)
#   .\dev.ps1 artisan migrate:status     cualquier comando de artisan
#   .\dev.ps1 composer require x/y       cualquier comando de composer
#   .\dev.ps1 npm run build              cualquier comando de npm
#   .\dev.ps1 test                       ejecuta las pruebas
#   .\dev.ps1 demo                       carga datos de ejemplo
#   .\dev.ps1 shell | logs | ps | php -v
#
# Todos los argumentos después del comando se pasan tal cual (incluidos los que empiezan con -).

$cmd = if ($args.Count -gt 0) { $args[0] } else { 'help' }
$rest = @(if ($args.Count -gt 1) { $args[1..($args.Count - 1)] })
$file = Join-Path $PSScriptRoot 'compose.dev.yml'

function Invoke-Dev { & docker compose -f $file @args; exit $LASTEXITCODE }

switch ($cmd) {
    'up'       { Invoke-Dev up -d --build @rest }
    'down'     { Invoke-Dev down @rest }
    'logs'     { Invoke-Dev logs -f @rest }
    'ps'       { Invoke-Dev ps }
    'shell'    { Invoke-Dev exec app bash }
    'artisan'  { Invoke-Dev run --rm --no-deps app php artisan @rest }
    'composer' { Invoke-Dev run --rm --no-deps app composer @rest }
    'php'      { Invoke-Dev run --rm --no-deps app php @rest }
    'test'     { Invoke-Dev run --rm --no-deps app php artisan test @rest }
    'npm'      { Invoke-Dev run --rm --no-deps vite npm @rest }
    'demo'     { Invoke-Dev exec app php artisan db:seed --class=DemoSeeder --force }
    default    { Get-Content $PSCommandPath | Select-Object -First 12 }
}
