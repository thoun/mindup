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
 * ChooseCard.php
 *
 * MindUp card selection state
 *
 */

declare(strict_types=1);

namespace Bga\Games\Mindup\States;

use Bga\GameFramework\Actions\CheckAction;
use Bga\GameFramework\States\GameState;
use Bga\GameFramework\States\PossibleAction;
use Bga\GameFramework\StateType;
use Bga\GameFramework\UserException;
use Bga\Games\Mindup\Card;
use Bga\Games\Mindup\Game;

class ChooseCard extends GameState {
    public function __construct(protected Game $game) {
        parent::__construct(
            $game,
            id: ST_MULTIPLAYER_CHOOSE_CARD,
            type: StateType::MULTIPLE_ACTIVE_PLAYER,
            name: 'chooseCard',
            description: clienttranslate('Waiting for other players'),
            descriptionMyTurn: clienttranslate('${you} must choose a card'),
        );
    }

    public function onEnteringState(): void {
        $this->game->gamestate->setAllPlayersMultiactive();
    }

    public function getArgs(): array {
        /*$playersIds = $this->game->getPlayersIds();

        $private = [];

        foreach($playersIds as $playerId) {
            $private[$playerId] = [
                'cards' => $this->game->cardManager->getCardsByLocation('hand', $playerId),
            ];
        }

        return [
            '_private' => $private,
        ];*/
        return [];
    }

    #[PossibleAction]
    #[CheckAction(false)]
    public function actChooseCard(int $id, int $currentPlayerId): void {
        $playerHand = $this->game->cardManager->getCardsByLocation('hand', $currentPlayerId);

        if (!\array_any($playerHand, fn($card) => $card->id == $id)) {
            throw new UserException("You must choose a card in your hand");
        }

        if ($this->game->cardManager->getPlayerSelectedCard($currentPlayerId) !== null) {
            $this->setPlayerSelectedCard($currentPlayerId, null);
        }

        $this->setPlayerSelectedCard($currentPlayerId, $id);

        $this->game->gamestate->setPlayerNonMultiactive($currentPlayerId, RevealCards::class);
    }

    #[PossibleAction]
    #[CheckAction(false)]
    public function actCancelChooseCard(int $currentPlayerId): void {
        $this->setPlayerSelectedCard($currentPlayerId, null);

        $this->game->gamestate->setPlayersMultiactive([$currentPlayerId], RevealCards::class, false);
    }

    public function zombie(int $playerId): void {
        // randomly play a card
        $playerHand = $this->game->cardManager->getCardsByLocation('hand', $playerId);
        $id = $playerHand[bga_rand(0, count($playerHand) - 1)]->id;

        $this->setPlayerSelectedCard($playerId, $id);

        $this->game->gamestate->setPlayerNonMultiactive($playerId, RevealCards::class);
    }

    private function setPlayerSelectedCard(int $playerId, ?int $selectedCardId): void {
        $selected = $selectedCardId !== null;
        $card = $this->game->cardManager->setPlayerSelectedCard($playerId, $selectedCardId);
        if ($card === null) {
            return;
        }
        $this->game->bga->notify->all('selectedCard', '', [
            'playerId' => $playerId,
            'card' => Card::onlyId($card),
            'cancel' => !$selected,
        ]);
        $this->game->bga->notify->player($playerId, 'selectedCard', '', [
            'playerId' => $playerId,
            'card' => $card,
            'cancel' => !$selected,
        ]);
    }
}
