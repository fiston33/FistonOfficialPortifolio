<?php
/**
 * Router for PHP's built-in server (`npm run dev`).
 *
 * The built-in server ignores .htaccess, so this file re-applies the same
 * access rules Apache enforces from portal/data, portal/includes and
 * portal/uploads. It also blocks dotfiles such as .git and .env.
 * Apache does not use this file.
 */

$raw = rawurldecode(parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?? '/');

// Windows paths are case-insensitive, accept "\" as a separator and drop
// trailing dots and spaces, so normalise the same way before matching.
$segments = [];
foreach (explode('/', str_replace('\\', '/', strtolower($raw))) as $seg) {
    $seg = rtrim($seg, '. ');
    if ($seg !== '') { $segments[] = $seg; }
}
$path = '/' . implode('/', $segments);

$deny = static function (): bool {
    http_response_code(403);
    header('Content-Type: text/plain; charset=utf-8');
    echo "403 Forbidden\n";
    return true;
};

// NUL bytes and NTFS stream names (file.php::$DATA) never belong in a URL.
if (str_contains($raw, "\0") || str_contains($raw, ':')) { return $deny(); }

// Dotfiles and dot-directories: .git, .env, .htaccess, .vscode ...
foreach ($segments as $seg) {
    if ($seg[0] === '.') { return $deny(); }
}

// portal/data and portal/includes: "Require all denied".
if (preg_match('#^/portal/(data|includes)(/|$)#', $path)) { return $deny(); }

// portal/uploads: serve media only, never code or HTML.
if (str_starts_with($path, '/portal/uploads/')
    && preg_match('/\.(php|phtml|php[0-9]|phar|pl|py|cgi|sh|html?|svg|js)$/', $path)) {
    return $deny();
}

// Project tooling that should not be downloadable.
if (preg_match('#^/(node_modules|scripts)(/|$)#', $path)
    || in_array($path, ['/router.php', '/package.json', '/package-lock.json'], true)) {
    return $deny();
}

// Anything else: let the built-in server serve the file or run the script.
return false;
