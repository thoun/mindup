<?php

declare(strict_types=1);

namespace Bga\Games\Mindup\States;

use Bga\GameFramework\StateType;
use Bga\GameFramework\States\GameState;
use Bga\Games\Mindup\Game;

class RevealCards extends GameState {
    public function __construct(protected Game $game) {
        parent::__construct(
            $game,
            id: ST_REVEAL_CARDS,
            type: StateType::GAME,
            name: 'revealCards',
            description: clienttranslate('Revealing and placing chosen cards...'),
            updateGameProgression: true,
        );
    }

    public function onEnteringState(): string {
        $playersIds = $this->game->getPlayersIds();
        foreach ($playersIds as $playerId) {
            $this->game->giveExtraTime($playerId);
        }

        $tableUnder = $this->game->cardManager->getCardsByLocation('selected');

        $this->game->bga->notify->all('delayBeforeReveal', '', []);
        $this->game->bga->notify->all('revealCards', '', [
            'cards' => json_decode(json_encode($tableUnder)),
        ]);

        foreach($tableUnder as &$card) {
            $card->playerId = $card->locationArg;
        }
        $table = $this->game->cardManager->getCardsByLocation('table');

        usort($tableUnder, fn($a, $b) => $a->number - $b->number);

        foreach ($tableUnder as $index => $cardUnder) {
            $this->game->cardManager->placeCardUnder($cardUnder, $index);
            $logCardUnder = json_decode(json_encode($cardUnder));
            $logCardOver = $table[$index];

            $this->game->bga->notify->all('placeCardUnder', clienttranslate('${player_name} places card ${cardUnder} under ${cardOver} at column ${column}'), [
                'card' => $logCardUnder,
                'playerId' => $cardUnder->playerId,
                'player_name' => $this->game->getPlayerNameById($cardUnder->playerId),
                'cardOver' => $logCardOver->number,
                'cardUnder' => $logCardUnder->number,
                'cardOverObj' => $logCardOver,
                'cardUnderObj' => $logCardUnder,
                'column' => $index + 1,
                'preserve' => ['cardOverObj', 'cardUnderObj'],
            ]);
        }

        $this->game->bga->notify->all('delayAfterLineUnder', '', []);

        $costs = $this->game->getGlobalVariable(COSTS, true);
        $objectives = $this->game->getGlobalVariable(BONUS_OBJECTIVES, true) ?? [];

        foreach ($tableUnder as $index => $cardUnder) {
            $cardOver = $table[$index];
            $col = $this->game->cardManager->placeScoredCard($cardUnder->playerId, $cardOver);
            $logCard = json_decode(json_encode($cardOver));

            $playerScore = $this->game->updatePlayerScore($cardUnder->playerId, $costs, $objectives);
            $this->game->updateStats($cardUnder->playerId, $cardOver->points, $costs[$col]);

            $this->game->bga->notify->all('scoreCard', clienttranslate('${player_name} adds card ${scoredCard} to its score column ${column} and scores ${incScoreColumn} points for score card and ${incScoreCard} points for added card points'), [
                'playerId' => $cardUnder->playerId,
                'player_name' => $this->game->getPlayerNameById($cardUnder->playerId),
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

        $this->game->cardManager->replaceTableCards();
        $this->game->bga->notify->all('moveTableLine', '', []);

        $lastCard = $this->game->cardManager->getRemainingCardsInHand() == 1;
        return $lastCard ? PlayLastCard::class : ChooseCard::class;
    }
}
