<?php
 /**
  *------
  * BGA framework: © Gregory Isabelli <gisabelli@boardgamearena.com> & Emmanuel Colin <ecolin@boardgamearena.com>
  * MindUp implementation : © <Your name here> <Your email address here>
  * 
  * This code has been produced on the BGA studio platform for use on http://boardgamearena.com.
  * See http://en.boardgamearena.com/#!doc/Studio for more information.
  * -----
  * 
  * Game.php
  *
  * This is the main file for your game logic.
  *
  * In this PHP file, you are going to defines the rules of the game.
  *
  */

declare(strict_types=1);

namespace Bga\Games\Mindup;

use Bga\GameFramework\Table;
use Bga\Games\Mindup\States\NewRound;

require_once __DIR__ . '/constants.inc.php';

class Game extends Table {
    use DebugUtilTrait;

    public CardManager $cardManager;

	function __construct() {
        parent::__construct();

        $this->cardManager = new CardManager($this);
	}

    /*
        setupNewGame:
        
        This method is called only once, when a new game is launched.
        In this method, you must setup the game according to the game rules, so that
        the game is ready to be played.
    */
    protected function setupNewGame($players, $options = []): string {
        // Set the colors of the players with HTML color code
        // The default below is red/green/blue/orange/brown
        // The number of colors defined here must correspond to the maximum number of players allowed for the gams
        $gameinfos = $this->getGameinfos();
        $default_colors = $gameinfos['player_colors'];
 
        // Create players
        // Note: if you added some extra field on "player" table in the database (dbmodel.sql), you can initialize it there.
        $sql = "INSERT INTO player (player_id, player_color, player_name) VALUES ";
        $values = [];
        foreach( $players as $player_id => $player ) {
            $color = array_shift( $default_colors );
            $values[] = "('".$player_id."','$color','".addslashes( $player['player_name'] )."')";
        }
        $sql .= implode(',', $values);
        self::DbQuery( $sql );
        $this->reattributeColorsBasedOnPreferences( $players, $gameinfos['player_colors'] );
        $this->reloadPlayersBasicInfos();
        
        /************ Start the game initialization *****/

        // Init global values with their initial values
        
        // Init game statistics
        // (note: statistics used in this file must be defined in your stats.jsonc file)
        $this->bga->tableStats->init('roundNumber', 0);
        $this->bga->tableStats->init(['cardPoints', 'scoreCardPoints'], 0);
        $this->bga->playerStats->init(['cardPoints', 'scoreCardPoints'], 0);

        // setup the initial game situation here
        $this->cardManager->setupCards(array_keys($players));
       

        // Activate first player (which is in general a good idea :) )
        $this->activeNextPlayer();

        return NewRound::class;
    }

    /*
        getAllDatas: 
        
        Gather all informations about current game situation (visible by the current player).
        
        The method is called each time the game interface is displayed to a player, ie:
        _ when the game starts
        _ when a player refreshes the game page (F5)
    */
    protected function getAllDatas(int $currentPlayerId): array {
        $result = [];
    
        // Get information about players
        // Note: you can retrieve some extra field you added for "player" table in "dbmodel.sql" if you need it.
        $sql = "SELECT player_id id, player_score score, player_score_aux scoreAux, player_no playerNo FROM player ";
        $result['players'] = self::getCollectionFromDb( $sql );
  
        // Gather all information about current game situation (visible by player $current_player_id).

        $isEndScore = $this->gamestate->getCurrentMainStateId() >= ST_END_SCORE;
        
        foreach($result['players'] as $playerId => &$player) {
            $player['playerNo'] = intval($player['playerNo']);
            if (!$isEndScore) {
                $player['score'] = intval($player['score']) + intval($player['scoreAux']);
            }

            $player['scoresCards'] = [];
            for ($i=0; $i<5; $i++) {
                $player['scoresCards'][$i] = $this->cardManager->getCardsByLocation('score'.$playerId, $i);
            }

            if ($currentPlayerId == $playerId) {
                $player['hand'] = $this->cardManager->getCardsByLocation('hand', $playerId);
            }
        }

        $result['roundNumber'] = intval($this->bga->tableStats->get('roundNumber')) + 1;
        $result['costs'] = $this->getGlobalVariable(COSTS, true);

        $selected = $this->cardManager->getCardsByLocation('selected');
        $result['selected'] = array_map(fn($card) => $currentPlayerId == $card->locationArg ? $card : Card::onlyId($card), $selected);
        $result['table'] = $this->cardManager->getCardsByLocation('table');
        $result['objectives'] = $this->getGlobalVariable(BONUS_OBJECTIVES, true) ?? [];
  
        return $result;
    }

    /*
        getGameProgression:
        
        Compute and return the current game progression.
        The number returned must be an integer beween 0 (=the game just started) and
        100 (= the game is finished or almost finished).
    
        This method is called each time we are in a game state with the "updateGameProgression" property set to true 
        (see modules/php/States/)
    */
    function getGameProgression(): int|float {
        $roundNumber = intval($this->bga->tableStats->get('roundNumber'));

        if ($roundNumber >= 3) {
            return 100;
        }
        
        $remainingCardsInHand = $this->cardManager->getRemainingCardsInHand();
        $playedCards = [7, 15, 24][$roundNumber] - $remainingCardsInHand; // 0 based, 24 cards played in total
        return $playedCards * 100 / 24;
    }

    //////////////////////////////////////////////////////////////////////////////
    //////////// Utility functions
    ////////////

    function setGlobalVariable(string $name, array|object $obj): void {
        /*if ($obj == null) {
            throw new \Error('Global Variable null');
        }*/
        $jsonObj = json_encode($obj);
        $this->DbQuery("INSERT INTO `global_variables`(`name`, `value`)  VALUES ('$name', '$jsonObj') ON DUPLICATE KEY UPDATE `value` = '$jsonObj'");
    }

    function getGlobalVariable(string $name, ?bool $asArray = null): mixed {
        $json_obj = $this->getUniqueValueFromDB("SELECT `value` FROM `global_variables` where `name` = '$name'");
        return $json_obj ? json_decode($json_obj, $asArray) : null;
    }

    function deleteGlobalVariable(string $name): void {
        $this->DbQuery("DELETE FROM `global_variables` where `name` = '$name'");
    }

    function getPlayersIds(): array {
        return array_keys($this->loadPlayersBasicInfos());
    }

    function getRoundCardCount(): int {
        return count($this->getPlayersIds()) + 2;
    }

    function getObjectivePoints(int $objective, array $scoredCards, array $cardsByColor, array $costs): int {
        return match ($objective) {
            1 => in_array(count($cardsByColor[ORANGE]), [1, 3], true) ? 2 : 0,
            2 => $this->hasColumnCost($scoredCards, ORANGE, $costs, [1, 2]) ? -2 : 0,
            3 => in_array(count($cardsByColor[BLUE]), [2, 4], true) ? 2 : 0,
            4 => \array_all($cardsByColor, fn($cards) => count($cards) <= count($cardsByColor[BLUE])) ? 2 : 0,
            5 => \array_all($this->cardManager->getPlayerCardCountForColor(PINK), fn($count) => $count >= count($cardsByColor[PINK])) ? -2 : 0,
            6 => \array_all($this->cardManager->getPlayerCardCountForColor(PINK), fn($count) => $count <= count($cardsByColor[PINK])) ? 2 : 0,
            7 => $this->getLastColumnColor($scoredCards) === GREEN ? 2 : 0,
            8 => $this->hasColumnCost($scoredCards, GREEN, $costs, [4, 5]) ? 2 : 0,
            9 => count($cardsByColor[PURPLE]) >= count($cardsByColor[ORANGE]) ? 2 : 0,
            10 => \array_all($this->cardManager->getPlayerCardCountForColor(PURPLE), fn($count) => $count <= count($cardsByColor[PURPLE])) ? -2 : 0,
            11 => count(array_filter($cardsByColor)) === 5 ? 2 : 0,
            12 => count(array_filter($cardsByColor)) === 3 ? 2 : 0,
            13 => \array_any($cardsByColor, fn($cards) => count($cards) === 3) ? -2 : 0,
            14 => \array_any($cardsByColor, fn($cards) => count($cards) === 4) ? 2 : 0,
            default => 0,
        };
    }

    private function hasColumnCost(array $scoredCards, int $color, array $costs, array $allowedCosts): bool {
        $col = $this->cardManager->getColByColor($scoredCards, $color);
        return $col !== null && in_array($costs[$col], $allowedCosts);
    }

    private function getLastColumnColor(array $scoredCards): ?int {
        for ($col = 4; $col >= 0; $col--) {
            $card = \array_find($scoredCards, fn($card) => $card->locationArg === $col);
            if ($card !== null) {
                return $card->color;
            }
        }
        return null;
    }

    function getPlayerScoreDetails(int $playerId, array $costs, array $objectives): array {
        $scoreCardsPoints = 0;
        $bonusMalusPoints = 0;
        $objectivePoints = 0;

        $scoredCards = $this->cardManager->getCardsByLocation('score'.$playerId);
        $cardsByColor = [
            ORANGE => [],
            PINK => [],
            BLUE => [],
            GREEN => [],
            PURPLE => [],
        ];

        for ($i=0; $i<5; $i++) {
            $scoresCardsOfColor = array_values(array_filter($scoredCards, fn($card) => $card->locationArg == $i));
            foreach ($scoresCardsOfColor as $card) {
                $scoreCardsPoints += $costs[$i];
                $bonusMalusPoints += $card->points;
                $cardsByColor[$card->color][] = $card;
            }
        }

        foreach ($objectives as $objective) {
            $objectivePoints += $this->getObjectivePoints($objective, $scoredCards, $cardsByColor, $costs);
        }
        return [
            'scoreCardsPoints' => $scoreCardsPoints,
            'bonusMalusPoints' => $bonusMalusPoints,
            'objectivePoints' => $objectivePoints,
            'roundScore' => $scoreCardsPoints + $bonusMalusPoints + $objectivePoints,
        ];
    }

    function updatePlayerScore(int $playerId, array $costs, array $objectives): int {
        $roundScore = $this->getPlayerScoreDetails($playerId, $costs, $objectives)['roundScore'];

        $this->bga->playerScoreAux->set($playerId, $roundScore, null);

        return $this->bga->playerScore->get($playerId) + $roundScore;
    }

    function updateStats(int $playerId, int $cardPoints, int $scoreCardPoints): void {
        $this->bga->tableStats->inc('cardPoints', $cardPoints);
        $this->bga->playerStats->inc('cardPoints', $cardPoints, $playerId);
        $this->bga->tableStats->inc('scoreCardPoints', $scoreCardPoints);
        $this->bga->playerStats->inc('scoreCardPoints', $scoreCardPoints, $playerId);
    }

///////////////////////////////////////////////////////////////////////////////////:
////////// DB upgrade
//////////

    /*
        upgradeTableDb:
        
        You don't have to care about this until your game has been published on BGA.
        Once your game is on BGA, this method is called everytime the system detects a game running with your old
        Database scheme.
        In this case, if you change your Database scheme, you just have to apply the needed changes in order to
        update the game database and allow the game to continue to run with your new version.
    
    */
    
    function upgradeTableDb( $from_version )
    {
        // $from_version is the current version of this game database, in numerical form.
        // For example, if the game was running with a release of your game named "140430-1345",
        // $from_version is equal to 1404301345
        
        // Example:
//        if( $from_version <= 1404301345 )
//        {
//            // ! important ! Use DBPREFIX_<table_name> for all tables
//
//            $sql = "ALTER TABLE DBPREFIX_xxxxxxx ....";
//            $this->applyDbUpgradeToAllDB( $sql );
//        }
//        if( $from_version <= 1405061421 )
//        {
//            // ! important ! Use DBPREFIX_<table_name> for all tables
//
//            $sql = "CREATE TABLE DBPREFIX_xxxxxxx ....";
//            $this->applyDbUpgradeToAllDB( $sql );
//        }
//        // Please add your future database scheme changes here
//
//


    }    
}
