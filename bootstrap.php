<?php
// Shared by index.php and game.php: games and sessions are stored under DATA_DIR.

define('DATA_DIR', rtrim(getenv('DATA_DIR') ?: '/data', '/'));
define('GAME_DIR', DATA_DIR . '/game_list');
define('CACHE_DIR', DATA_DIR . '/cache');

@mkdir(GAME_DIR, 0770, true);
@mkdir(DATA_DIR . '/sessions', 0770, true);
@mkdir(CACHE_DIR, 0770, true);

header('Content-Type: text/plain; charset=utf-8');

session_name('hockey_pool');
session_save_path(DATA_DIR . '/sessions');
session_set_cookie_params([
    'httponly' => true,
    'samesite' => 'Lax',
    'secure' => ($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https',
]);
session_start();

// A game id names its file, so it cannot hold path separators or start with a dot.
function game_file($game_id)
{
    if (!is_string($game_id) || $game_id === '' || $game_id[0] === '.' || strlen($game_id) > 64 || preg_match('/[\/\\\\\x00-\x1f]/', $game_id)) {
        return null;
    }
    return GAME_DIR . '/' . $game_id . '.json';
}

// Upstream stats responses are reused for $ttl seconds. The file name is a hash of the URL and each
// write goes to a temporary file that is renamed into place, so readers never see a partial file.
// If the upstream fails, the last cached copy is served even when it is older.
function fetch_cached($url, $ttl = 600)
{
    $file = CACHE_DIR . '/' . sha1($url) . '.cache';
    if (is_file($file) && time() - filemtime($file) < $ttl) {
        return file_get_contents($file);
    }

    $body = @file_get_contents($url);
    if ($body === false || $body === '') {
        return is_file($file) ? file_get_contents($file) : false;
    }

    $tmp = tempnam(CACHE_DIR, 'tmp');
    if ($tmp !== false && file_put_contents($tmp, $body) !== false) {
        rename($tmp, $file);
    }

    // About one write in 50 also removes entries older than two days and temporary files left by a
    // failed write. A temporary file is renamed moments after it is created, so one older than an hour
    // is never still in use.
    if (mt_rand(1, 50) === 1) {
        $now = time();
        foreach (glob(CACHE_DIR . '/*') ?: [] as $old) {
            $limit = str_starts_with(basename($old), 'tmp') ? 3600 : 172800;
            if ($now - (int) @filemtime($old) > $limit) {
                @unlink($old);
            }
        }
    }
    return $body;
}

// game.html inserts names as HTML and splits the saved game on line breaks.
function clean_name($name)
{
    if (is_array($name)) {
        return array_map('clean_name', $name);
    }
    return is_string($name) ? mb_substr(preg_replace('/[<>\x00-\x1f]/', '', $name), 0, 64) : '';
}
