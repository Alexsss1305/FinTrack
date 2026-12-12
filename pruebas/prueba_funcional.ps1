# =====================================================================
# FinTrack - Pruebas funcionales automáticas
# ---------------------------------------------------------------------
# Revisa que la aplicación funcione de punta a punta en XAMPP:
# sintaxis de PHP, páginas públicas y protegidas, carpetas internas,
# inicio de sesión, registro y borrado de un gasto, seguridad (CSRF y
# datos de otros usuarios), permisos de administrador e idiomas.
#
# Requisitos: Apache y MySQL iniciados, base fintrack importada y los
# datos de prueba cargados (database/datos_prueba.sql).
#
# Uso: doble clic en pruebas/ejecutar_pruebas.bat, o en PowerShell:
#   powershell -ExecutionPolicy Bypass -File pruebas\prueba_funcional.ps1
# =====================================================================

param(
    [string]$BaseUrl = 'http://localhost/FinTrack',
    [string]$Xampp   = 'C:\xampp'
)

$ErrorActionPreference = 'Stop'
$raiz   = Split-Path -Parent $PSScriptRoot
$php    = Join-Path $Xampp 'php\php.exe'
$mysql  = Join-Path $Xampp 'mysql\bin\mysql.exe'
$tmp    = Join-Path $env:TEMP 'fintrack-pruebas'
New-Item -ItemType Directory -Force $tmp | Out-Null

$script:ok = 0
$script:fallos = @()

function Probar([string]$nombre, [bool]$resultado, [string]$detalle = '') {
    if ($resultado) {
        $script:ok++
        Write-Host "  [OK]    $nombre" -ForegroundColor Green
    } else {
        $script:fallos += $nombre
        Write-Host "  [FALLA] $nombre $detalle" -ForegroundColor Red
    }
}

# Petición HTTP con curl.exe (incluido en Windows 10/11). Devuelve código, redirección y cuerpo.
function Pedir([string]$ruta, [string]$cookies = '', [hashtable]$datos = $null) {
    $cuerpo = Join-Path $tmp 'cuerpo.html'
    $argumentos = @('-s', '-o', $cuerpo, '-w', '%{http_code} %{redirect_url}')
    if ($cookies) { $argumentos += @('-b', $cookies, '-c', $cookies) }
    if ($datos) {
        foreach ($k in $datos.Keys) { $argumentos += @('--data-urlencode', "$k=$($datos[$k])") }
    }
    $argumentos += "$BaseUrl/$ruta"
    $salida = (& curl.exe @argumentos) -split ' ', 2
    [pscustomobject]@{
        Codigo = [int]$salida[0]
        Destino = $salida[1]
        Html = [IO.File]::ReadAllText($cuerpo, [Text.Encoding]::UTF8)
    }
}

function Sql([string]$consulta) {
    (& $mysql -u root -N -B --default-character-set=utf8mb4 fintrack -e $consulta) -join "`n"
}

function Token([string]$html) {
    if ($html -match 'name="csrf" value="([0-9a-f]+)"') { return $Matches[1] }
    return ''
}

function IniciarSesion([string]$usuario, [string]$clave) {
    $cookies = Join-Path $tmp "cookies-$usuario.txt"
    Remove-Item $cookies -ErrorAction SilentlyContinue
    $login = Pedir 'vistas/login.php' $cookies
    $r = Pedir 'vistas/login.php' $cookies @{ csrf = (Token $login.Html); identifier = $usuario; password = $clave }
    return @{ Cookies = $cookies; Respuesta = $r }
}

Write-Host "`nFinTrack - Pruebas funcionales ($BaseUrl)`n" -ForegroundColor Cyan

# ---------------------------------------------------------------------
Write-Host '1. Sintaxis de los archivos PHP'
$conError = Get-ChildItem $raiz -Recurse -Filter *.php | Where-Object {
    & $php -l $_.FullName 2>&1 | Out-Null
    $LASTEXITCODE -ne 0
}
Probar 'Todos los archivos PHP sin errores de sintaxis' ($conError.Count -eq 0) ($conError -join ', ')

# ---------------------------------------------------------------------
Write-Host '2. Páginas públicas'
foreach ($p in 'index.php', 'vistas/login.php', 'vistas/registro.php') {
    $r = Pedir $p
    Probar "$p responde 200" ($r.Codigo -eq 200) "(código $($r.Codigo))"
}
$landing = Pedir 'index.php'
Probar 'La landing incluye sus estilos y su script' (($landing.Html -match 'css/landing.css') -and ($landing.Html -match 'js/landing.js'))
Probar 'La landing tiene las 5 secciones animadas' ((@('inicio', 'movimiento', 'alcancia', 'meta', 'categorias') | Where-Object { $landing.Html -match "id=""$_""" }).Count -eq 5)
foreach ($recurso in 'css/estilos.css', 'css/landing.css', 'js/app.js', 'js/landing.js', 'js/graficos.js', 'img/favicon.svg', 'fuentes/manrope-latin.woff2') {
    $r = Pedir $recurso
    Probar "$recurso existe" ($r.Codigo -eq 200)
}

# ---------------------------------------------------------------------
Write-Host '3. Páginas privadas sin sesión (deben enviar al login)'
$privadas = 'dashboard', 'ingresos', 'gastos', 'presupuestos', 'ahorros', 'categorias', 'perfil', 'usuarios'
foreach ($p in $privadas) {
    $r = Pedir "vistas/$p.php"
    Probar "vistas/$p.php redirige al login" (($r.Codigo -eq 302) -and ($r.Destino -match 'login\.php'))
}

# ---------------------------------------------------------------------
Write-Host '4. Carpetas internas bloqueadas desde el navegador'
foreach ($p in 'config/config.php', 'includes/helpers.php', 'database/fintrack.sql', 'lang/es.php', 'pruebas/prueba_funcional.ps1') {
    $r = Pedir $p
    Probar "$p devuelve 403" ($r.Codigo -eq 403) "(código $($r.Codigo))"
}

# ---------------------------------------------------------------------
Write-Host '5. Inicio de sesión'
$malo = IniciarSesion 'demo' 'clave-incorrecta'
Probar 'Contraseña incorrecta no entra' ($malo.Respuesta.Destino -notmatch 'dashboard')
$demo = IniciarSesion 'demo' 'Demo1234'
Probar 'Usuario demo entra al dashboard' ($demo.Respuesta.Destino -match 'dashboard\.php')
$c = $demo.Cookies
foreach ($p in $privadas | Where-Object { $_ -ne 'usuarios' }) {
    $r = Pedir "vistas/$p.php" $c
    Probar "demo abre vistas/$p.php" (($r.Codigo -eq 200) -and ($r.Html -match '@demo'))
}
$dash = Pedir 'vistas/dashboard.php' $c
Probar 'El dashboard muestra montos animables (data-count)' ($dash.Html -match 'data-count=')
Probar 'El dashboard de demo no muestra Primeros pasos (ya tiene datos)' ($dash.Html -notmatch 'class="card onboarding"')

$r = Pedir 'vistas/usuarios.php' $c
Probar 'Un usuario normal NO puede abrir Administrar usuarios' (($r.Codigo -eq 302) -and ($r.Destino -match 'dashboard'))

# ---------------------------------------------------------------------
Write-Host '6. Registrar y eliminar un gasto'
$idComida = Sql "SELECT id_categoria FROM categorias WHERE clave = 'food' AND id_usuario IS NULL"
$hoy = Get-Date -Format 'yyyy-MM-dd'
$descripcion = 'Prueba automatica ' + (Get-Random)
$form = Pedir 'vistas/gastos.php' $c
$r = Pedir 'vistas/gastos.php' $c @{ csrf = (Token $form.Html); action = 'save'; id = '0'; descripcion = $descripcion; monto = '12.34'; fecha = $hoy; id_categoria = $idComida }
$idGasto = Sql "SELECT id_gasto FROM gastos WHERE descripcion = '$descripcion'"
Probar 'El gasto se guarda en la base de datos' ([bool]$idGasto)
$lista = Pedir 'vistas/gastos.php' $c
Probar 'El gasto aparece en la lista' ($lista.Html -match [regex]::Escape($descripcion))

$r = Pedir 'vistas/gastos.php' $c @{ action = 'save'; id = '0'; descripcion = 'Sin token'; monto = '1'; fecha = $hoy; id_categoria = $idComida }
Probar 'Sin token CSRF no se guarda nada' (-not (Sql "SELECT id_gasto FROM gastos WHERE descripcion = 'Sin token'"))

$r = Pedir 'vistas/gastos.php' $c @{ csrf = (Token $lista.Html); action = 'delete'; id = $idGasto }
Probar 'El gasto se elimina' (-not (Sql "SELECT id_gasto FROM gastos WHERE id_gasto = '$idGasto'"))

# ---------------------------------------------------------------------
Write-Host '7. Aislamiento de datos entre usuarios'
$gastoAna = Sql "SELECT g.id_gasto FROM gastos g JOIN usuarios u USING (id_usuario) WHERE u.username = 'ana' LIMIT 1"
$form = Pedir 'vistas/gastos.php' $c
$r = Pedir 'vistas/gastos.php' $c @{ csrf = (Token $form.Html); action = 'delete'; id = $gastoAna }
Probar 'demo NO puede borrar un gasto de ana' ([bool](Sql "SELECT id_gasto FROM gastos WHERE id_gasto = '$gastoAna'"))
$r = Pedir "vistas/gastos.php?edit=$gastoAna" $c
Probar 'demo NO puede abrir para editar un gasto de ana' ($r.Html -notmatch "name=""id"" value=""$gastoAna""")

# ---------------------------------------------------------------------
Write-Host '8. Cuenta nueva y administrador'
$carlos = IniciarSesion 'carlos' 'Demo1234'
$r = Pedir 'vistas/dashboard.php' $carlos.Cookies
Probar 'La cuenta nueva (carlos) ve la guía de Primeros pasos' ($r.Html -match 'class="card onboarding"')

$admin = IniciarSesion 'admin' 'adminX1473'
$r = Pedir 'vistas/usuarios.php' $admin.Cookies
Probar 'El administrador abre Administrar usuarios' (($r.Codigo -eq 200) -and ($r.Html -match 'demo') -and ($r.Html -match 'carlos'))

# ---------------------------------------------------------------------
Write-Host '9. Idiomas'
$cookiesIdioma = Join-Path $tmp 'cookies-idioma.txt'
Remove-Item $cookiesIdioma -ErrorAction SilentlyContinue
$r = Pedir 'index.php?lang=en' $cookiesIdioma
$r = Pedir 'index.php' $cookiesIdioma
Probar 'La landing cambia a inglés con ?lang=en' ($r.Html -match 'Every dollar counts')
$r = Pedir 'vistas/login.php' $cookiesIdioma
Probar 'El idioma se mantiene al navegar' ($r.Html -match 'Log in|Sign in')
$r = Pedir 'index.php?lang=es' $cookiesIdioma

# ---------------------------------------------------------------------
$total = $script:ok + $script:fallos.Count
Write-Host ''
if ($script:fallos.Count -eq 0) {
    Write-Host "Resultado: $($script:ok) de $total pruebas correctas." -ForegroundColor Green
    exit 0
} else {
    Write-Host "Resultado: $($script:fallos.Count) de $total pruebas fallaron:" -ForegroundColor Red
    $script:fallos | ForEach-Object { Write-Host "  - $_" -ForegroundColor Red }
    exit 1
}
