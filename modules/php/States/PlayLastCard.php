<?php

declare(strict_types=1);

namespace Bga\Games\Mindup\States;

use Bga\GameFramework\StateType;
use Bga\GameFramework\States\GameState;
use Bga\Games\Mindup\Game;

class PlayLastCard extends GameState {
    public function __construct(protected Game $game) {
        parent::__construct(
            $game,
            id: ST_PLAY_LAST_CARD,
            type: StateType::GAME,
            name: 'playLastCard',
            description: clienttranslate('Score hand last card...'),
            updateGameProgression: true,
        );
    }

    public function onEnteringState(): string {
        $hands = $this->game->cardManager->getCardsByLocation('hand');

        $costs = $this->game->getGlobalVariable(COSTS, true);
        $objectives = $this->game->getGlobalVariable(BONUS_OBJECTIVES, true) ?? [];

        foreach ($hands as $card) {
            $playerId = $card->locationArg;
            $col = $this->game->cardManager->placeScoredCard($playerId, $card);
            $logCard = json_decode(json_encode($card));

            $playerScore = $this->game->updatePlayerScore($playerId, $costs, $objectives);
            $this->game->updateStats($playerId, $card->points, $costs[$col]);

            $this->game->bga->notify->all('scoreCard', clienttranslate('${player_name} adds card ${scoredCard} to its score column ${column} and scores ${incScoreColumn} points for score card and ${incScoreCard} points for added card points'), [
                'playerId' => $playerId,
                'player_name' => $this->game->getPlayerNameById($playerId),
                'card' => $logCard,
                'scoredCard' => $logCard->number,
                'scoredCardObj' => $logCard,
                'incScoreColumn' => $costs[$col],
                'incScoreCard' => $logCard->points,
                'column' => $col + 1,
                'playerScore' => $playerScore,
                'incScore' => $logCard->points,
                'preserve' => ['scoredCardObj'],
            ]);
        }

        return EndRound::class;
    }
}
