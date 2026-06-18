<?php

declare(strict_types=1);

namespace Bga\Games\Mindup;

use Bga\GameFramework\Components\Deck;

class CardManager {
    private Deck $deck;

    public function __construct(private Game $game) {
        $this->deck = $game->bga->deckFactory->createDeck('card');
        $this->deck->autoreshuffle = false;
    }

    public function setupCards(array $playersIds): void {
        // number cards
        $cards = [];
        for ($i = 1; $i <= 60; $i++) {
            $cards[] = [ 'type' => 1, 'type_arg' => $i, 'nbr' => 1 ];
        }
        $this->deck->createCards($cards, 'deck');
        $this->deck->shuffle('deck');

        foreach ($playersIds as $playerId) {
            $this->deck->pickCards(7, 'deck', $playerId);
        }

        $tableDb = $this->deck->getCardsOnTop(count($playersIds), 'deck');
        $table = array_map(fn($dbCard) => new Card($dbCard), array_values($tableDb));
        usort($table, fn($a, $b) => $a->number - $b->number);
        foreach ($table as $index => $card) {
            $this->deck->moveCard($card->id, 'table', $index);
        }
    }

    public function getCardById(int $id): ?Card {
        $row = $this->game->getObjectFromDB("SELECT * FROM `card` WHERE `card_id` = $id");
        return $row ? new Card($row) : null;
    }

    public function getCardsByLocation(string $location, ?int $location_arg = null, ?int $type = null, ?int $number = null): array {
        $sql = "SELECT * FROM `card` WHERE `card_location` = '$location'";
        if ($location_arg !== null) {
            $sql .= " AND `card_location_arg` = $location_arg";
        }
        if ($type !== null) {
            $sql .= " AND `card_type` = $type";
        }
        if ($number !== null) {
            $sql .= " AND `card_type_arg` = $number";
        }
        $sql .= " ORDER BY `card_location_arg`";
        $dbResults = $this->game->getCollectionFromDb($sql);
        return array_map(fn($dbCard) => new Card($dbCard), array_values($dbResults));
    }

    public function getPlayerSelectedCard(int $playerId): ?Card {
        return $this->getCardsByLocation('selected', $playerId)[0] ?? null;
    }

    public function setPlayerSelectedCard(int $playerId, ?int $selectedCardId): ?Card {
        $card = $selectedCardId === null ? $this->getPlayerSelectedCard($playerId) : $this->getCardById($selectedCardId);
        if ($card !== null) {
            $this->deck->moveCard($card->id, $selectedCardId === null ? 'hand' : 'selected', $playerId);
        }
        return $card;
    }

    public function returnScoredCardsToHand(int $playerId): void {
        $this->deck->moveAllCardsInLocation('score'.$playerId, 'hand', null, $playerId);
    }

    public function drawCard(int $playerId): Card {
        return new Card($this->deck->pickCard('deck', $playerId));
    }

    public function placeCardUnder(Card $card, int $index): void {
        $this->deck->moveCard($card->id, 'tableUnder', $index);
        $card->locationArg = $index;
    }

    public function replaceTableCards(): void {
        $this->deck->moveAllCardsInLocationKeepOrder('tableUnder', 'table');
    }

    public function placeScoredCard(int $playerId, Card $card): int {
        $cards = $this->getCardsByLocation('score'.$playerId);
        $col = $this->getColByColor($cards, $card->color) ?? (empty($cards) ? 0 : max(array_column($cards, 'locationArg')) + 1);
        $this->deck->moveCard($card->id, 'score'.$playerId, $col);
        $card->locationArg = $col;
        return $col;
    }

    public function getColByColor(array $scoredCards, int $color): ?int {
        return \array_find($scoredCards, fn($card) => $card->color === $color)?->locationArg;
    }

    public function getPlayerCardCountForColor(int $color): array {
        $cardCountForColor = [];

        $playersIds = $this->game->getPlayersIds();
        foreach($playersIds as $playerId) {
            $scoredCards = $this->getCardsByLocation('score'.$playerId);
            $cardCountForColor[$playerId] = count(array_filter($scoredCards, fn($card) => $card->color === $color));
        }

        return $cardCountForColor;
    }

    public function getRemainingCardsInHand(): int {
        $playerId = $this->game->getPlayersIds()[0];
        return (int) $this->deck->countCardInLocation('hand', $playerId);
    }
}
