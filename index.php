<?php
    require __DIR__ . '/bootstrap.php';
    if (isSet($_POST['status']) && $_POST['status'] == 'create_clicked') {
        $game_id = filter_var($_POST['game_request'], FILTER_SANITIZE_STRING);
        if (game_file($game_id) === null || file_exists(game_file($game_id))) {
            echo "false";
        } else {
            echo "true";
        }
    } elseif(isSet($_POST['status']) && $_POST['status'] == 'create_confirmed'){
        $Players = clean_name($_POST['players'] ?? []);
        $player_list = array();
        $indexname = array('a', 'b', 'c', 'd', 'e', 'f', 'g', 'h', 'i', 'j', 'k' ,'l', 'm', 'n', 'o', 'p', 'q', 'r', 's', 't', 'u', 'v', 'w', 'x', 'y', 'z');
        $player_amount = min((int) ($_POST['player_amount'] ?? 0), count($indexname) + 1);
        for ($i=1; $i < $player_amount; $i++) {
            $User = array(
                ($Players[$i] ?? '') => array()
            );
            $player_list[$indexname[$i-1]] = $User;
        }
        $game_id = filter_var($_POST['game_id_create'], FILTER_SANITIZE_STRING);
        $game_file = game_file($game_id);
        // Never overwrite an existing game.
        if ($game_file === null || file_exists($game_file)) {
            echo "false";
            exit;
        }
        $game_data = fopen($game_file, 'w');
        fwrite($game_data, json_encode($player_list, JSON_FORCE_OBJECT));
        fclose($game_data);
        $_SESSION['game_id'] = $game_id;
        echo "created";
    } elseif (isSet($_POST['status']) && $_POST['status'] == 'load_clicked') {
        $game_id = filter_var($_POST['game_id_login'], FILTER_SANITIZE_STRING);
        if (game_file($game_id) !== null && file_exists(game_file($game_id))) {
            $_SESSION['game_id'] = $game_id;
            echo "true";
        } else {
            echo "false";
        }
    }
?>