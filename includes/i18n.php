<?php
/**
 * Internacionalización (Español / Inglés).
 *
 * El idioma elegido se guarda en $_SESSION['lang'], por lo que se mantiene
 * al navegar entre secciones. Si el usuario inició sesión, también se guarda
 * en su perfil (columna usuarios.idioma) para recordarlo en su próximo login.
 *
 * Para cambiar de idioma basta con añadir ?lang=es o ?lang=en a cualquier URL.
 */

function current_lang(): string
{
    $lang = $_SESSION['lang'] ?? DEFAULT_LANG;
    return in_array($lang, AVAILABLE_LANGS, true) ? $lang : DEFAULT_LANG;
}

/** Diccionario del idioma actual (se carga una sola vez por petición). */
function translations(): array
{
    static $cache = [];
    $lang = current_lang();
    if (!isset($cache[$lang])) {
        $cache[$lang] = require __DIR__ . '/../lang/' . $lang . '.php';
    }
    return $cache[$lang];
}

/**
 * Traduce una clave. Admite reemplazos con {nombre}:
 *   t('dash.greeting', ['name' => 'Ana'])  =>  "Hola, Ana"
 * Si la clave no existe devuelve la propia clave (fácil de detectar).
 */
function t(string $key, array $replace = [])
{
    $value = translations()[$key] ?? $key;
    if (is_string($value) && $replace) {
        foreach ($replace as $k => $v) {
            $value = str_replace('{' . $k . '}', (string) $v, $value);
        }
    }
    return $value;
}

/** Procesa ?lang=xx: guarda el idioma y recarga la misma página sin el parámetro. */
function handle_language_switch(): void
{
    $requested = $_GET['lang'] ?? null;
    if (!is_string($requested) || !in_array($requested, AVAILABLE_LANGS, true)) {
        return;
    }

    $_SESSION['lang'] = $requested;

    if (!empty($_SESSION['user_id'])) {
        db_exec('UPDATE usuarios SET idioma = ? WHERE id_usuario = ?', 'si', [$requested, (int) $_SESSION['user_id']]);
    }

    header('Location: ' . current_url_with(['lang' => null]));
    exit;
}
