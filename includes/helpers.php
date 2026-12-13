<?php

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
    while ($stmt->more_results() && $stmt->next_result()) {
        $extra = $stmt->get_result();
        if ($extra instanceof mysqli_result) {
            $extra->free();
        }
    }
    $stmt->close();

    return $rows;
}

function db_row(string $sql, string $types = '', array $params = []): ?array
{
    $rows = db_query($sql, $types, $params);
    return $rows[0] ?? null;
}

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

function csrf_field(): string
{
    return '<input type="hidden" name="csrf" value="' . e(csrf_token()) . '">';
}

function csrf_valid(): bool
{
    return isset($_POST['csrf']) && hash_equals(csrf_token(), (string) $_POST['csrf']);
}

function url(string $path = ''): string
{
    return BASE_URL . '/' . ltrim($path, '/');
}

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

function current_url_with(array $params): string
{
    $query = array_merge($_GET, $params);
    $query = array_filter($query, fn($v) => $v !== null);
    $path = strtok($_SERVER['REQUEST_URI'], '?');
    return $path . ($query ? '?' . http_build_query($query) : '');
}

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

function post(string $key, string $default = ''): string
{
    return isset($_POST[$key]) && is_string($_POST[$key]) ? trim($_POST[$key]) : $default;
}

function get_param(string $key, string $default = ''): string
{
    return isset($_GET[$key]) && is_string($_GET[$key]) ? trim($_GET[$key]) : $default;
}

function parse_amount(string $raw): ?float
{
    $clean = str_replace([',', ' ', CURRENCY], '', $raw);
    if ($clean === '' || !is_numeric($clean)) {
        return null;
    }
    $value = round((float) $clean, 2);
    return ($value > 0 && $value < 10000000000) ? $value : null;
}

function valid_date(string $date): bool
{
    $d = DateTime::createFromFormat('Y-m-d', $date);
    return $d !== false && $d->format('Y-m-d') === $date;
}

function selected_period(string $key = 'mes'): array
{
    $raw = get_param($key, date('Y-m'));
    if (!preg_match('/^(\d{4})-(\d{2})$/', $raw, $m) || (int) $m[2] < 1 || (int) $m[2] > 12) {
        $raw = date('Y-m');
        preg_match('/^(\d{4})-(\d{2})$/', $raw, $m);
    }
    return [(int) $m[1], (int) $m[2], $raw];
}

function money($amount, bool $signed = false): string
{
    $amount = (float) $amount;
    $text = CURRENCY . number_format(abs($amount), 2);
    if ($amount < 0) {
        return '-' . $text;
    }
    return ($signed && $amount > 0 ? '+' : '') . $text;
}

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

function format_period(int $year, int $month): string
{
    return t('months')[$month - 1] . ' ' . $year;
}

function category_name(array $row): string
{
    if (!empty($row['clave'])) {
        return t('cat.' . $row['clave']);
    }
    return $row['nombre'] ?? t('common.uncategorized');
}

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

function category_allowed(int $userId, int $categoryId, string $tipo): bool
{
    return db_row(
        'SELECT 1 FROM categorias
          WHERE id_categoria = ? AND tipo = ? AND (id_usuario IS NULL OR id_usuario = ?)',
        'isi',
        [$categoryId, $tipo, $userId]
    ) !== null;
}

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

function json_for_html($data): string
{
    return json_encode($data, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_UNICODE);
}

function password_toggle(): string
{
    return '<button type="button" class="pass-toggle" data-pass-toggle aria-pressed="false"'
        . ' data-label-show="' . e(t('auth.show_password')) . '" data-label-hide="' . e(t('auth.hide_password')) . '"'
        . ' aria-label="' . e(t('auth.show_password')) . '" title="' . e(t('auth.show_password')) . '">'
        . icon('eye', 'icon-show') . icon('eye-off', 'icon-hide') . '</button>';
}

function initials(string $name): string
{
    $parts = preg_split('/\s+/', trim($name)) ?: [];
    $letters = '';
    foreach (array_slice($parts, 0, 2) as $p) {
        $letters .= mb_strtoupper(mb_substr($p, 0, 1));
    }
    return $letters !== '' ? $letters : '?';
}
