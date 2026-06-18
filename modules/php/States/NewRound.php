<?php

declare(strict_types=1);

namespace Bga\Games\Mindup\States;

use Bga\GameFramework\StateType;
use Bga\GameFramework\States\GameState;
use Bga\Games\Mindup\Game;

class NewRound extends GameState {
    public function __construct(protected Game $game) {
        parent::__construct(
            $game,
            id: ST_NEW_ROUND,
            type: StateType::GAME,
            name: 'newRound',
        );
    }

    public function onEnteringState(): string {
        $this->game->bga->playerScoreAux->setAll(0, null);
        $roundNumber = intval($this->game->bga->tableStats->get('roundNumber'));
        $firstRound = $roundNumber == 0;
        $affectedCosts = [];
        $costs = [1, 2, 3, 4, 5];

        for ($i = 0; $i < 5; $i++) {
            $index = bga_rand(1, count($costs)) - 1;
            $affectedCosts[] = $costs[$index];
            array_splice($costs, $index, 1);
        }
        $this->game->setGlobalVariable(COSTS, $affectedCosts);

        $this->setBonusObjectives($firstRound);

        $playersIds = $this->game->getPlayersIds();
        $this->game->bga->notify->all('delayBeforeNewRound', '', []);

        // get back scored card to hand
        foreach ($playersIds as $playerId) {
            $this->game->cardManager->returnScoredCardsToHand($playerId);
        }

        $this->game->bga->notify->all('newRound', $firstRound ? '' : clienttranslate('Scoring cards order have been changed'), [
            'costs' => $affectedCosts,
            'number' => $roundNumber + 1,
        ]);

        if (!$firstRound) {

            foreach ($playersIds as $playerId) {
                $card = $this->game->cardManager->drawCard($playerId);

                $this->game->bga->notify->player($playerId, 'newCard', clienttranslate('A new card has been added to your hand : ${addedCard}'), [
                    'card' => $card,
                    'addedCard' => $card->number,
                    'addedCardObj' => $card,
                    'preserve' => ['addedCardObj'],
                ]);
            }
        }

        $objectives = $this->game->getGlobalVariable(BONUS_OBJECTIVES, true) ?? [];

        if (count($objectives) > 0) {
            foreach ($playersIds as $playerId) {
                $this->game->updatePlayerScore($playerId, $affectedCosts, $objectives);
            }
        }

        return ChooseCard::class;
    }

    private function getBonusObjectivesNumber(): int {
        return $this->game->bga->tableOptions->get(BONUS_OBJECTIVES_OPTION) ?? 0;
    }

    private function setBonusObjectives(bool $firstRound): void {
        $number = $this->getBonusObjectivesNumber();

        if ($number == 0 || ($number >= 3 && !$firstRound)) {
            return;
        }

        $selectedLetters = [];
        $usedLetters = $this->game->getGlobalVariable(USED_LETTERS, true) ?? [];
        $availableLetters = array_values(array_filter([0, 1, 2, 3, 4, 5, 6], fn($letter) => !in_array($letter, $usedLetters)));

        for ($i = 0; $i < $number; $i++) {
            $index = bga_rand(1, count($availableLetters)) - 1;
            $selectedLetters[] = $availableLetters[$index];
            array_splice($availableLetters, $index, 1);
        }

        $objectives = array_map(fn($letter) => $letter * 2 + bga_rand(1, 2), $selectedLetters);

        $this->game->setGlobalVariable(BONUS_OBJECTIVES, $objectives);
        $usedLetters = array_merge($usedLetters, $selectedLetters);
        $this->game->setGlobalVariable(USED_LETTERS, $usedLetters);

        $this->game->bga->notify->all('newObjectives', $firstRound ? '' : clienttranslate('Bonus objective cards have been changed'), [
            'objectives' => $objectives,
        ]);
    }
}
