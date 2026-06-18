import { CardManager } from './libs';

export class CardsManager extends CardManager<Card> {
    constructor (game: MindUpGame) {
        super(game.bga.gameui, {
            getId: (card) => `card-${card.id}`,
            setupDiv: (card: Card, div: HTMLElement) => {
                div.dataset.cardId = ''+card.id;
            },
            setupFrontDiv: (card: Card, div: HTMLElement) => { 
                div.dataset.color = ''+card.color;
                div.dataset.number = ''+card.number;
            },
            isCardVisible: card => Boolean(card.number),
        });
    }
}