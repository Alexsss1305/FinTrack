<?php
/**
 * Funciones auxiliares: base de datos, seguridad (CSRF, escapado),
 * redirecciones, mensajes flash y formato de montos/fechas.
 */

/* ------------------------------------------------------------------
 * Base de datos (siempre con sentencias preparadas)
 * ------------------------------------------------------------------ */

/**
 * Ejecuta una consulta preparada que devuelve filas (SELECT o CALL a un procedimiento).
 * Ej: db_query('SELECT * FROM gastos WHERE id_usuario = ?', 'i', [$uid]);
 *     db_query('CALL sp_resumen_financiero(?, ?, ?)', 'iii', [$uid, $anio, $mes]);
 */
function db_query(string $sql, string $types = '', array $params = []): array
{
    $stmt = db()->prepare($sql);
    if ($types !== '') {
        $stmt->bind_param($types, ...$params);
    }
    $stmt->execute();

    $rows = [];
    $result = $stmt->get_result();
    if ($result instanceof mysqli_result) {
        $rows = $result->fetch_all(MYSQLI_ASSOC);
        $result->free();
    }
    // Un CALL devuelve un conjunto de resultados extra (estado): se consume para liberar la conexión.
    while ($stmt->more_results() && $stmt->next_result()) {
        $extra = $stmt->get_result();
        if ($extra instanceof mysqli_result) {
            $extra->free();
        }
    }
    $stmt->close();

    return $rows;
}

/** Igual que db_query pero devuelve solo la primera fila (o null). */
function db_row(string $sql, string $types = '', array $params = []): ?array
{
    $rows = db_query($sql, $types, $params);
    return $rows[0] ?? null;
}

/** Ejecuta INSERT/UPDATE/DELETE preparado y devuelve el número de filas afectadas. */
function db_exec(string $sql, string $types = '', array $params = []): int
{
    $stmt = db()->prepare($sql);
    if ($types !== '') {
        $stmt->bind_param($types, ...$params);
    }
    $stmt->execute();
    $affected = $stmt->affected_rows;
    $stmt->close();
    return $affected;
}

/* ------------------------------------------------------------------
 * Seguridad
 * ------------------------------------------------------------------ */

/** Escapa texto para imprimirlo en HTML (previene XSS). */
function e($value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

function csrf_token(): string
{
    if (empty($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf'];
}

/** Campo oculto con el token CSRF; se incluye en todo formulario POST. */
function csrf_field(): string
{
    return '<input type="hidden" name="csrf" value="' . e(csrf_token()) . '">';
}

function csrf_valid(): bool
{
    return isset($_POST['csrf']) && hash_equals(csrf_token(), (string) $_POST['csrf']);
}

/* ------------------------------------------------------------------
 * Navegación
 * ------------------------------------------------------------------ */

/** Construye una URL interna: url('vistas/gastos.php') => /FinTrack/vistas/gastos.php */
function url(string $path = ''): string
{
    return BASE_URL . '/' . ltrim($path, '/');
}

/**
 * URL de un recurso estático con su versión (fecha de modificación).
 * Al cambiar el archivo cambia la URL, y el navegador descarga la versión nueva
 * en lugar de usar la copia guardada en caché.
 */
function asset(string $path): string
{
    $file = __DIR__ . '/../' . ltrim($path, '/');
    $version = is_file($file) ? filemtime($file) : 0;
    return url($path) . '?v=' . $version;
}

function redirect(string $path): never
{
    header('Location: ' . url($path));
    exit;
}

/** URL de la página actual con parámetros GET adicionales/reemplazados. */
function current_url_with(array $params): string
{
    $query = array_merge($_GET, $params);
    $query = array_filter($query, fn($v) => $v !== null);
    $path = strtok($_SERVER['REQUEST_URI'], '?');
    return $path . ($query ? '?' . http_build_query($query) : '');
}

/* ------------------------------------------------------------------
 * Mensajes flash (notificaciones que sobreviven a una redirección)
 * ------------------------------------------------------------------ */

function flash(string $type, string $message): void
{
    $_SESSION['flash'][] = ['type' => $type, 'message' => $message];
}

function take_flashes(): array
{
    $messages = $_SESSION['flash'] ?? [];
    unset($_SESSION['flash']);
    return $messages;
}

/* ------------------------------------------------------------------
 * Entrada de datos
 * ------------------------------------------------------------------ */

function post(string $key, string $default = ''): string
{
    return isset($_POST[$key]) && is_string($_POST[$key]) ? trim($_POST[$key]) : $default;
}

function get_param(string $key, string $default = ''): string
{
    return isset($_GET[$key]) && is_string($_GET[$key]) ? trim($_GET[$key]) : $default;
}

/** Convierte un monto escrito por el usuario ("1,250.50") en float; null si no es válido. */
function parse_amount(string $raw): ?float
{
    $clean = str_replace([',', ' ', CURRENCY], '', $raw);
    if ($clean === '' || !is_numeric($clean)) {
        return null;
    }
    $value = round((float) $clean, 2);
    return ($value > 0 && $value < 10000000000) ? $value : null;
}

/** Valida una fecha AAAA-MM-DD. */
function valid_date(string $date): bool
{
    $d = DateTime::createFromFormat('Y-m-d', $date);
    return $d !== false && $d->format('Y-m-d') === $date;
}

/** Lee un período AAAA-MM de GET (por defecto el mes actual) y devuelve [año, mes, 'AAAA-MM']. */
function selected_period(string $key = 'mes'): array
{
    $raw = get_param($key, date('Y-m'));
    if (!preg_match('/^(\d{4})-(\d{2})$/', $raw, $m) || (int) $m[2] < 1 || (int) $m[2] > 12) {
        $raw = date('Y-m');
        preg_match('/^(\d{4})-(\d{2})$/', $raw, $m);
    }
    return [(int) $m[1], (int) $m[2], $raw];
}

/* ------------------------------------------------------------------
 * Formato
 * ------------------------------------------------------------------ */

function money($amount, bool $signed = false): string
{
    $amount = (float) $amount;
    $text = CURRENCY . number_format(abs($amount), 2);
    if ($amount < 0) {
        return '-' . $text;
    }
    return ($signed && $amount > 0 ? '+' : '') . $text;
}

/** 2026-12-11 => "11 dic 2026" (es) / "Dec 11, 2026" (en) */
function format_date(?string $date): string
{
    if (!$date) {
        return '—';
    }
    $ts = strtotime($date);
    $month = t('months_short')[(int) date('n', $ts) - 1];
    return current_lang() === 'en'
        ? $month . ' ' . date('j, Y', $ts)
        : date('j', $ts) . ' ' . $month . ' ' . date('Y', $ts);
}

/** "2026-12" => "Diciembre 2026" / "December 2026" */
function format_period(int $year, int $month): string
{
    return t('months')[$month - 1] . ' ' . $year;
}

/* ------------------------------------------------------------------
 * Categorías (globales + propias del usuario)
 * ------------------------------------------------------------------ */

/** Nombre visible de una categoría: las predefinidas se traducen por su clave. */
function category_name(array $row): string
{
    if (!empty($row['clave'])) {
        return t('cat.' . $row['clave']);
    }
    return $row['nombre'] ?? t('common.uncategorized');
}

/** Categorías que el usuario puede usar para un tipo ('ingreso' | 'gasto'). */
function user_categories(int $userId, string $tipo): array
{
    $rows = db_query(
        'SELECT id_categoria, id_usuario, clave, nombre, tipo, color
           FROM categorias
          WHERE tipo = ? AND (id_usuario IS NULL OR id_usuario = ?)
          ORDER BY id_usuario IS NOT NULL, nombre',
        'si',
        [$tipo, $userId]
    );
    foreach ($rows as &$row) {
        $row['label'] = category_name($row);
    }
    return $rows;
}

/** ¿La categoría existe, es del tipo indicado y la puede usar este usuario? */
function category_allowed(int $userId, int $categoryId, string $tipo): bool
{
    return db_row(
        'SELECT 1 FROM categorias
          WHERE id_categoria = ? AND tipo = ? AND (id_usuario IS NULL OR id_usuario = ?)',
        'isi',
        [$categoryId, $tipo, $userId]
    ) !== null;
}

/**
 * Estado de un presupuesto según el porcentaje gastado.
 * Devuelve [clase CSS, ícono, clave de traducción].
 */
function budget_status(float $percent): array
{
    if ($percent > 100) {
        return ['over', 'x-circle', 'bud.status_over'];
    }
    if ($percent >= 80) {
        return ['warning', 'alert', 'bud.status_warning'];
    }
    return ['ok', 'check-circle', 'bud.status_ok'];
}

/** Codifica datos para incrustarlos de forma segura en <script type="application/json">. */
function json_for_html($data): string
{
    return json_encode($data, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_UNICODE);
}

/** Iniciales para el avatar del usuario. */
function initials(string $name): string
{
    $parts = preg_split('/\s+/', trim($name)) ?: [];
    $letters = '';
    foreach (array_slice($parts, 0, 2) as $p) {
        $letters .= mb_strtoupper(mb_substr($p, 0, 1));
    }
    return $letters !== '' ? $letters : '?';
}
