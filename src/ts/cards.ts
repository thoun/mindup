import { BgaCards } from './libs';

export class CardsManager extends BgaCards.Manager<Card> {
    constructor (game: MindUpGame) {
        super({
            type: 'card',
            animationManager: game.animationManager,
            cardWidth: 100,
            cardHeight: 152,
            cardBorderRadius: '8px',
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