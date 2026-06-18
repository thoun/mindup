<?php

declare(strict_types=1);

namespace Bga\Games\Mindup\States;

use Bga\GameFramework\StateType;
use Bga\GameFramework\States\GameState;
use Bga\Games\Mindup\Game;

class EndRound extends GameState {
    public function __construct(protected Game $game) {
        parent::__construct(
            $game,
            id: ST_END_ROUND,
            type: StateType::GAME,
            name: 'endRound',
            updateGameProgression: true,
        );
    }

    public function onEnteringState(): string {
        $this->game->bga->tableStats->inc('roundNumber', 1);

        $roundNumber = $this->game->bga->tableStats->get('roundNumber');
        $lastRound = $roundNumber >= 3;

        // Header line
        $headers = [''];
        $pointsBefore = [ ['str' => clienttranslate('Points before this round'), 'args' => [] ] ];
        $pointsScoreCards = [ ['str' => clienttranslate('Points from Score cards'), 'args' => [] ] ];
        $pointsBonusMalus = [ ['str' => clienttranslate('Points from bonus/malus'), 'args' => [] ] ];
        $pointsVariant = [ ['str' => clienttranslate('Points from bonus objectives'), 'args' => [] ] ];
        $pointsRound = [ ['str' => clienttranslate('Total points for this round'), 'args' => [] ] ];
        $pointsAfter = [ ['str' => clienttranslate('Points after this round'), 'args' => [] ] ];

        $costs = $this->game->getGlobalVariable(COSTS, true);
        $objectives = $this->game->getGlobalVariable(BONUS_OBJECTIVES, true) ?? [];

        // count points remaining in hands
        $playersIds = $this->game->getPlayersIds();
        foreach($playersIds as $playerId) {

            $score = $this->game->bga->playerScore->get($playerId);
            $scoreAux = $this->game->bga->playerScoreAux->get($playerId);
            $playerName = $this->game->getPlayerNameById($playerId);
            $roundScoreDetail = $this->game->getPlayerScoreDetails($playerId, $costs, $objectives);

            $headers[] = [
                    'str' => '${player_name}',
                    'args' => ['player_name' => $playerName],
                    'type' => 'header'
            ];
            $pointsBefore[] = $score;
            $pointsScoreCards[] = $roundScoreDetail['scoreCardsPoints'];
            $pointsBonusMalus[] = $roundScoreDetail['bonusMalusPoints'];
            $pointsVariant[] = $roundScoreDetail['objectivePoints'];
            $pointsRound[] = $scoreAux;
            $pointsAfter[] = $score + $scoreAux;

            $this->game->bga->notify->all('log', clienttranslate('${player_name} ends round ${roundNumber} with ${totalScore} points (${roundScore} points this round)'), [
                'playerId' => $playerId,
                'player_name' => $playerName,
                'roundNumber' => $roundNumber,
                'totalScore' => $score + $scoreAux,
                'roundScore' => $scoreAux,
            ]);
        }

        $table = [$headers, $pointsBefore, $pointsScoreCards, $pointsBonusMalus, $pointsVariant, $pointsRound, $pointsAfter];
        if (count($objectives) == 0) {
            array_splice($table, 4, 1); // remove variant line if no bonus objectives set
        }

        $this->game->bga->notify->all('tableWindow', '', [
            "id" => 'finalScoring',
            "title" =>  clienttranslate('Result of the round'),
            "table" => $table,
            "closing" => $lastRound ? clienttranslate("End of game") : clienttranslate("Next round"),
        ]);

        // apply round score (scoreAux) to score
        foreach ($this->game->bga->playerScoreAux->getAll() as $playerId => $roundScore) {
            $this->game->bga->playerScore->inc($playerId, $roundScore, null);
        }

        return $lastRound ? EndScore::class : NewRound::class;
    }
}
