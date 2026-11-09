<?php
// Shared by index.php and game.php: games and sessions are stored under DATA_DIR.

define('DATA_DIR', rtrim(getenv('DATA_DIR') ?: '/data', '/'));
define('GAME_DIR', DATA_DIR . '/game_list');

@mkdir(GAME_DIR, 0770, true);
@mkdir(DATA_DIR . '/sessions', 0770, true);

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

// game.html inserts names as HTML and splits the saved game on line breaks.
function clean_name($name)
{
    if (is_array($name)) {
        return array_map('clean_name', $name);
    }
    return is_string($name) ? mb_substr(preg_replace('/[<>\x00-\x1f]/', '', $name), 0, 64) : '';
}
