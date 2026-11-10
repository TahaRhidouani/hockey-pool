<?php
        // Current NHL season in Eastern time. A season starts in October and is named after that year, so
        // from July on it is this year's season, before July the previous one (rotowire 2025 = NHL 20252026).
        $season_date = new DateTime('now', new DateTimeZone('America/New_York'));
        $year = (int) $season_date->format('Y') - ((int) $season_date->format('n') < 7 ? 1 : 0);
        $season_id = $year . ($year + 1);
        require __DIR__ . '/bootstrap.php';
        $game_id = filter_var($_SESSION['game_id'] ?? '', FILTER_SANITIZE_STRING);
        $game_file = game_file($game_id);
        // Nothing below writes the session; releasing its lock lets the page's parallel calls run together.
        session_write_close();

        if(isSet($_POST['status']) && $_POST['status'] == 'loading'){
            if ($game_file !== null && file_exists($game_file)) {
                $game_data = file_get_contents($game_file);
                $jsonIterator = new RecursiveIteratorIterator(
                    new RecursiveArrayIterator(json_decode($game_data, TRUE)),
                    RecursiveIteratorIterator::SELF_FIRST);
                foreach ($jsonIterator as $key => $val) {
                    if(is_array($val)) {
                        echo "$key:\n";
                    } else {
                        echo "$key=>$val\n";
                    }
                }
            } else {
                echo "Invalid Game";
            }
        } elseif (isSet($_POST['status']) && $_POST['status'] == 'save'){
            if ($game_file === null || !file_exists($game_file)) {
                echo "Invalid Game";
                exit;
            }
            $Users = clean_name($_POST['names'] ?? []);
            $Players = isset($_POST['players_save']) ? clean_name($_POST['players_save']) : null;
            $indexname = array('a', 'b', 'c', 'd', 'e', 'f', 'g', 'h', 'i', 'j', 'k' ,'l', 'm', 'n', 'o', 'p', 'q', 'r', 's', 't', 'u', 'v', 'w', 'x', 'y', 'z');
            $player_list = array();
            $player_amount = min((int) ($_POST['player_amount'] ?? 0), count($indexname));

            if (is_null($Players)){
                for ($i=0; $i < $player_amount; $i++) {
                    $User = array(
                        ($Users[$i] ?? '') => array()
                    );
                    $player_list[$indexname[$i]] = $User;
                }
            } else {
                for ($i=0; $i < $player_amount; $i++) {
                    $User = array(
                        ($Users[$i] ?? '') => ($Players[$i] ?? array())
                    );
                    $player_list[$indexname[$i]] = $User;
                }
            }
            $game_data = fopen($game_file, 'w');
            fwrite($game_data, json_encode($player_list, JSON_FORCE_OBJECT));
            fclose($game_data);
            echo "created";
        } elseif (isSet($_POST['status']) && $_POST['status'] == 'PlayerInfo'){
            $player_pts = fetch_cached('https://www.rotowire.com/hockey/tables/stats.php?pos=skater&season='.$year);
            $goalie_pts = fetch_cached('https://www.rotowire.com/hockey/tables/stats.php?pos=goalie&season='.$year);
            $PlayerData = (array_merge(json_decode($player_pts, true),json_decode($goalie_pts, true)));
            foreach($PlayerData as $row)
            {
                foreach($row as $key => $value)
                {
                    if ($key == "player"){
                        //Surname adjustment
                        if ($value == "Mitch Marner") {
                            $PlayerList .= "Mitchell Marner,";
                        } elseif ($value == "Anthony DeAngelo") {
                            $PlayerList .= "Tony DeAngelo,";
                        } else {
                            $PlayerList .= $value.",";
                        }
                    } elseif ($key == "points"){
                        $PointsList .= $value.",";
                    } elseif ($key == "goals"){
                        $GoalsList .= $value.",";
                    } elseif ($key == "assists"){
                        $AssistList .= $value.",";
                    } elseif ($key == "wins"){
                        $WinsList .= $value.",";
                    } elseif ($key == "so"){
                        $SOList .= $value.",";
                    } elseif ($key == "otl"){
                        $OTLList .= $value.",";
                    } elseif ($key == "team"){
                        // Rotowire sends the team as a link whose text is the NHL code (e.g. TBL).
                        $TeamList .= trim(strip_tags($value)).",";
                    } elseif ($key == "position"){
                        $PositionList .= $value.",";
                    } elseif ($key == "gp"){
                        $GPList .= $value.",";
                    }
                }
            }
            echo $PlayerList.'*'.$PointsList.'*'.$GoalsList.'*'.$AssistList.'*'.$WinsList.'*'.$SOList.'*'.$OTLList.'*'.$TeamList.'*'.$PositionList.'*'.$GPList;
        } elseif (isSet($_POST['status']) && $_POST['status'] == 'LeagueLeaders'){
            $player_league_leaders = new RecursiveIteratorIterator(new RecursiveArrayIterator(json_decode(fetch_cached('https://api.nhle.com/stats/rest/en/skater/summary?isAggregate=false&isGame=false&sort=%5B%7B%22property%22:%22points%22,%22direction%22:%22DESC%22%7D,%7B%22property%22:%22goals%22,%22direction%22:%22DESC%22%7D,%7B%22property%22:%22assists%22,%22direction%22:%22DESC%22%7D%5D&start=0&limit=100&factCayenneExp=gamesPlayed%3E=1&cayenneExp=gameTypeId=2%20and%20seasonId%3C='.$season_id.'%20and%20seasonId%3E='.$season_id), true)),RecursiveIteratorIterator::SELF_FIRST);
            $goalie_league_leaders = new RecursiveIteratorIterator(new RecursiveArrayIterator(json_decode(fetch_cached('https://api.nhle.com/stats/rest/en/goalie/summary?isAggregate=false&isGame=false&sort=%5B%7B%22property%22:%22wins%22,%22direction%22:%22DESC%22%7D,%7B%22property%22:%22goals%22,%22direction%22:%22DESC%22%7D,%7B%22property%22:%22assists%22,%22direction%22:%22DESC%22%7D%5D&start=0&limit=100&factCayenneExp=gamesPlayed%3E=1&cayenneExp=gameTypeId=2%20and%20seasonId%3C='.$season_id.'%20and%20seasonId%3E='.$season_id), true)),RecursiveIteratorIterator::SELF_FIRST);

            foreach($player_league_leaders as $row)
            {
                foreach($row as $key => $value)
                {
                    if ($key == null) {
                    } elseif ($key == "skaterFullName"){
                        $TopPlayerList .= $value.",";
                    } elseif ($key == "points"){
                        $TopPointsList .= $value.",";
                    }
                }
            }
            foreach($goalie_league_leaders as $row)
            {
                foreach($row as $key => $value)
                {
                    if ($key == null) {
                    } elseif ($key == "goalieFullName"){
                        $TopPlayerList .= $value.",";
                    } elseif ($key == "points"){
                        $PointsAmount += $value;
                    } elseif ($key == "otLosses"){
                        $PointsAmount += $value;
                    } elseif ($key == "shutouts"){
                        $PointsAmount += ($value*3);
                    } elseif ($key == "wins"){
                        $PointsAmount += ($value*2);
                        $TopPointsList .= $PointsAmount.",";
                        $PointsAmount = 0;
                    }
                }
            }
            echo $TopPlayerList."*".$TopPointsList;
        } elseif (isSet($_POST['status']) && $_POST['status'] == 'TeamInfo'){
            $team_stats = fetch_cached('https://www.rotowire.com/hockey/tables/standings.php?type=league');
            $TeamData = json_decode($team_stats, true);
            foreach($TeamData as $row)
            {
                foreach($row as $key => $value)
                {
                    if ($key == "gp"){
                        $TeamGPList .= $value.",";
                    } elseif ($key == "statsCode"){
                        $TeamCodeList .= $value.",";
                    }
                }
            }
            echo $TeamGPList.'*'.$TeamCodeList;
        } elseif (isSet($_POST['status']) && $_POST['status'] == 'InjuryInfo'){
            echo fetch_cached('https://www.rotowire.com/hockey/tables/injury-report.php?team=ALL&pos=ALL');
        } elseif (isSet($_POST['status']) && $_POST['status'] == 'ScheduleInfo'){
            echo fetch_cached('https://www.rotowire.com/hockey/nhl-lineups.php');
        } elseif (isSet($_POST['status']) && $_POST['status'] == 'LastNightInfo'){
            // Goals and assists from last night's finished games, printed as name, assists, goals per player.
            $LastNightDate = date_create('yesterday', timezone_open('America/New_York'))->format('Y-m-d');
            $LastNightGames = json_decode(fetch_cached('https://api-web.nhle.com/v1/score/'.$LastNightDate), TRUE);
            $LastNightPoints = array();

            foreach ($LastNightGames['games'] ?? array() as $Game) {
                if (!in_array($Game['gameState'] ?? '', array('OFF', 'FINAL'), true)) {
                    continue;
                }
                $GameInfo = json_decode(fetch_cached('https://api-web.nhle.com/v1/gamecenter/'.(int) $Game['id'].'/landing'), TRUE);
                foreach ($GameInfo['summary']['scoring'] ?? array() as $Period) {
                    foreach ($Period['goals'] ?? array() as $Goal) {
                        $Scorer = $Goal['firstName']['default'].' '.$Goal['lastName']['default'];
                        $LastNightPoints[$Scorer]['goals'] = ($LastNightPoints[$Scorer]['goals'] ?? 0) + 1;
                        foreach ($Goal['assists'] ?? array() as $Assist) {
                            $Assister = $Assist['firstName']['default'].' '.$Assist['lastName']['default'];
                            $LastNightPoints[$Assister]['assists'] = ($LastNightPoints[$Assister]['assists'] ?? 0) + 1;
                        }
                    }
                }
            }

            foreach ($LastNightPoints as $Name => $Points) {
                echo $Name."\n".($Points['assists'] ?? 0)."\n".($Points['goals'] ?? 0)."\n";
            }
            echo "name\n0\n";
        }
    
    
    ?>