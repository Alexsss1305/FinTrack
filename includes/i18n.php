<?php

function current_lang(): string
{
    $lang = $_SESSION['lang'] ?? DEFAULT_LANG;
    return in_array($lang, AVAILABLE_LANGS, true) ? $lang : DEFAULT_LANG;
}

function translations(): array
{
    static $cache = [];
    $lang = current_lang();
    if (!isset($cache[$lang])) {
        $cache[$lang] = require __DIR__ . '/../lang/' . $lang . '.php';
    }
    return $cache[$lang];
}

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
