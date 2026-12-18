const BgaAnimations = await globalThis.importEsmLib('bga-animations', '1.x');
const BgaCards = await globalThis.importEsmLib('bga-cards', '1.x');
const BgaZoom = await globalThis.importEsmLib('bga-zoom', '1.x');

class CardsManager extends BgaCards.Manager {
    constructor(game) {
        super({
            type: 'card',
            animationManager: game.animationManager,
            cardWidth: 100,
            cardHeight: 152,
            cardBorderRadius: '8px',
            setupDiv: (card, div) => {
                div.dataset.cardId = '' + card.id;
            },
            setupFrontDiv: (card, div) => {
                div.dataset.color = '' + card.color;
                div.dataset.number = '' + card.number;
            },
            isCardVisible: card => Boolean(card.number),
        });
    }
}

class ObjectivesManager extends BgaCards.Manager {
    constructor(game) {
        super({
            type: 'objective',
            animationManager: game.animationManager,
            cardWidth: 100,
            cardHeight: 152,
            cardBorderRadius: '8px',
            getId: card => card,
            setupDiv: (card, div) => {
                div.classList.add('card');
                game.setTooltip(div.id, this.getTooltip(card));
            },
            setupFrontDiv: (card, div) => {
                div.dataset.number = '' + card;
            },
            isCardVisible: () => true,
        });
    }
    getTooltip(number) {
        let message = '';
        switch (number) {
            case 1:
                message = _("(+2) if you have 1 or 3 orange cards.");
                break;
            case 2:
                message = _("(-2) if orange cards are in the scoring column with either value (1) or value (2).");
                break;
            case 3:
                message = _("(+2) if you have 2 or 4 blue cards.");
                break;
            case 4:
                message = _("(+2) if blue is the colour you have the most cards of (or if blue is tied).");
                break;
            case 5:
                message = _("(-2) if you are the player with the least pink cards (or are tied for the least pink cards).");
                break;
            case 6:
                message = _("(+2) if you are the player with the most pink cards (or are tied for the most pink cards).");
                break;
            case 7:
                message = _("(+2) if no colour is on the right of the green column.");
                break;
            case 8:
                message = _("(+2) if green cards are in the scoring column with either value (4) or value (5).");
                break;
            case 9:
                message = _("(+2) if you have more purple cards than orange cards (or the same number).");
                break;
            case 10:
                message = _("(-2) if you are the player with the most purple cards (or are tied for the most purple cards).");
                break;
            case 11:
                message = _("(+2) if you have cards in all 5 colours.");
                break;
            case 12:
                message = _("(+2) if you have exactly 3 colours.");
                break;
            case 13:
                message = _("(-2) if you have at least 1 colour with exactly 3 cards.");
                break;
            case 14:
                message = _("(+2) if you have at least 1 colour with exactly 4 cards.");
                break;
        }
        message = message.replaceAll(/\(([+-]?\d)\)/g, (a, b) => {
            return `<div class="points-circle" data-negative="${Number(b) < 0}">${b}</div>`;
        });
        return message;
    }
}

class TableCenter {
    constructor(game, gamedatas) {
        this.game = game;
        const playersIds = (gamedatas.playerorder.length > 1 ? gamedatas.playerorder : Object.keys(gamedatas.players)).map(key => Number(key));
        const playerCount = playersIds.length;
        const slotSettings = {
            wrap: 'nowrap',
            slotsIds: [],
            mapCardToSlot: card => card.locationArg,
        };
        for (let i = 0; i < playerCount; i++) {
            slotSettings.slotsIds.push(i);
        }
        const playerCardsDiv = document.getElementById(`player-cards`);
        this.playerCards = new BgaCards.SlotStock(this.game.cardsManager, playerCardsDiv, {
            wrap: 'nowrap',
            slotsIds: playersIds,
            mapCardToSlot: card => card.locationArg,
        });
        this.tableOver = new BgaCards.SlotStock(this.game.cardsManager, document.getElementById(`table-over`), slotSettings);
        this.tableUnder = new BgaCards.SlotStock(this.game.cardsManager, document.getElementById(`table-under`), slotSettings);
        this.playerCards.addCards(gamedatas.selected);
        this.tableOver.addCards(gamedatas.table);
        playersIds.forEach(playerId => playerCardsDiv.querySelector(`[data-slot-id="${playerId}"]`).appendChild(this.createPlayerBlock(playerId)));
        if (!gamedatas.objectives.length) {
            document.getElementById(`objectives`).style.display = 'none';
        }
        this.objectivesManager = new ObjectivesManager(this.game);
        this.objectives = new BgaCards.LineStock(this.objectivesManager, document.getElementById(`objectives`));
        this.changeObjectives(gamedatas.objectives);
    }
    createPlayerBlock(playerId) {
        const player = this.game.getPlayer(playerId);
        const block = document.createElement('div');
        block.classList.add('player-block');
        let url = document.getElementById(`avatar_${playerId}`).src;
        // ? Custom image : Bga Image
        //url = url.replace('_32', url.indexOf('data/avatar/defaults') > 0 ? '' : '_184');
        block.innerHTML = `
            <div class="player-block-avatar" style="background-image: url('${url}');"></div>
            <div class="player-block-name" style="color: #${player.color}">${player.name}</div>
        `;
        return block;
    }
    setPlacedCard(card, currentPlayer) {
        this.playerCards.addCard(card, currentPlayer ? undefined : { fromElement: document.getElementById(`player-table-${card.locationArg}`) });
    }
    cancelPlacedCard(card) {
        this.playerCards.removeCard(card);
    }
    revealCards(cards) {
        cards.forEach(card => this.playerCards.setCardVisible(card, true));
    }
    placeCardUnder(playerId, card) {
        this.tableUnder.addCard(card);
        document.getElementById(`table-under`).querySelector(`[data-slot-id="${card.locationArg}"]`).appendChild(this.createPlayerBlock(playerId));
    }
    moveTableLine() {
        this.tableOver.addCards(this.tableUnder.getCards());
        Array.from(document.querySelectorAll(`#table-under .player-block`)).forEach(elem => elem.remove());
    }
    changeObjectives(objectives) {
        if (objectives.length) {
            document.getElementById(`objectives`).style.removeProperty('display');
        }
        this.objectives.removeAll();
        this.objectives.addCards(objectives);
    }
}

const isDebug = window.location.host == 'studio.boardgamearena.com' || window.location.hash.indexOf('debug') > -1;
;
const log = isDebug ? console.log.bind(window.console) : function () { };
class PlayerTable {
    constructor(game, player, costs) {
        this.game = game;
        this.scores = [];
        this.playerId = Number(player.id);
        this.currentPlayer = this.playerId == this.game.getPlayerId();
        let html = `
        <div id="player-table-${this.playerId}" class="player-table" style="--player-color: #${player.color};">
            <div class="name-wrapper">${player.name}</div>
        `;
        if (this.currentPlayer) {
            html += `
            <div class="block-with-text hand-wrapper">
                <div class="block-label">${_('Your hand')}</div>
                <div id="player-table-${this.playerId}-hand" class="hand cards"></div>
            </div>`;
        }
        html += `<div class="score cards">`;
        for (let i = 0; i < 5; i++) {
            html += `
            <div class="score-card-wrapper">
                <div id="player-table-${this.playerId}-score${i}" class="score card"></div>
                <div id="player-table-${this.playerId}-score${i}-cards" class="cards"></div>
            </div>`;
        }
        html += `
            </div>
        </div>
        `;
        document.getElementById('tables').insertAdjacentHTML('beforeend', html);
        if (this.currentPlayer) {
            const handDiv = document.getElementById(`player-table-${this.playerId}-hand`);
            this.hand = new BgaCards.LineStock(this.game.cardsManager, handDiv, {
                sort: (a, b) => a.number - b.number,
            });
            this.hand.onCardClick = (card) => {
                if (this.hand.isSelectable(card)) {
                    this.game.onHandCardClick(card);
                }
            };
            this.hand.addCards(player.hand);
        }
        if (costs) {
            this.setCosts(costs);
        }
        for (let i = 0; i < 5; i++) {
            const scoreDiv = document.getElementById(`player-table-${this.playerId}-score${i}-cards`);
            this.scores[i] = new BgaCards.LineStock(this.game.cardsManager, scoreDiv, {
                direction: 'column',
            });
            scoreDiv.style.setProperty('--card-overlap', '125px');
            this.scores[i].addCards(player.scoresCards[i]);
        }
    }
    setSelectable(selectable) {
        this.hand.setSelectionMode(selectable ? 'single' : 'none');
    }
    newRound(costs) {
        for (let i = 0; i < 5; i++) {
            if (this.currentPlayer) {
                this.hand.addCards(this.scores[i].getCards());
            }
            else {
                this.scores[i].removeAll();
            }
        }
        this.setCosts(costs);
    }
    setCosts(costs) {
        for (let i = 0; i < 5; i++) {
            document.getElementById(`player-table-${this.playerId}-score${i}`).dataset.cost = '' + costs[i];
        }
    }
    placeScoreCard(card) {
        this.scores[card.locationArg].addCard(card);
    }
}

const ANIMATION_MS = 500;
const LOCAL_STORAGE_ZOOM_KEY = 'MindUp-zoom';
class Game {
    constructor(bga) {
        this.playersTables = [];
        this.TOOLTIP_DELAY = document.body.classList.contains('touch-device') ? 1500 : undefined;
        this.bga = bga;
    }
    /*
        setup:

        This method must set up the game user interface according to current game situation specified
        in parameters.

        The method is called each time the game interface is displayed to a player, ie:
        _ when the game starts
        _ when a player refreshes the game page (F5)

        "gamedatas" argument contains all datas retrieved by your "getAllDatas" PHP method.
    */
    setup(gamedatas) {
        log("Starting game setup");
        this.bga.gameArea.getElement().insertAdjacentHTML('beforeend', `
            <div id="table">
                <div id="round-counter-row">
                    <div id="round-counter-block">${_("Round number:")} <span id="round-counter"></span> / 3</div>
                </div>
                <div id="tables-and-center">
                    <div id="table-center">
                        <div id="objectives" class="card-line"></div>
                        <div id="player-cards" class="card-line label-top"></div>
                        <hr/>
                        <div id="table-over" class="card-line"></div>
                        <div id="table-under" class="card-line label-top"></div>
                    </div>
                    <div id="tables"></div>
                </div>
            </div>
        `);
        this.gamedatas = gamedatas;
        log('gamedatas', gamedatas);
        this.roundCounter = new ebg.counter();
        this.roundCounter.create(`round-counter`);
        this.roundCounter.setValue(gamedatas.roundNumber);
        this.animationManager = new BgaAnimations.Manager({
            duration: ANIMATION_MS,
            animationsActive: () => this.bga.gameui.bgaAnimationsActive(),
        });
        this.cardsManager = new CardsManager(this);
        this.tableCenter = new TableCenter(this, gamedatas);
        this.createPlayerTables(gamedatas);
        this.zoomManager = new BgaZoom.Manager({
            element: document.getElementById('table'),
            zoomControls: {
                color: 'white',
            },
            localStorageZoomKey: LOCAL_STORAGE_ZOOM_KEY,
        });
        this.setupNotifications();
        // BGA resets the counters to completed-round scores just after setup() returns.
        queueMicrotask(() => {
            for (const player of Object.values(gamedatas.players)) {
                this.bga.playerPanels.getScoreCounter(Number(player.id)).setValue(Number(player.score));
            }
        });
        log("Ending game setup");
    }
    ///////////////////////////////////////////////////
    //// Game & client states
    // onEnteringState: this method is called each time we are entering into a new game state.
    //                  You can use this method to perform some user interface changes at this moment.
    //
    onEnteringState(stateName, args) {
        log('Entering state: ' + stateName, args.args);
        switch (stateName) {
            case 'chooseCard':
                this.getCurrentPlayerTable()?.setSelectable(true);
                break;
        }
    }
    onLeavingState(stateName) {
        log('Leaving state: ' + stateName);
        switch (stateName) {
            case 'chooseCard':
                this.getCurrentPlayerTable()?.setSelectable(false);
                break;
        }
    }
    // onUpdateActionButtons: in this method you can manage "action buttons" that are displayed in the
    //                        action status bar (ie: the HTML links in the status bar).
    //
    onUpdateActionButtons(stateName, args) {
        if (stateName === 'chooseCard') {
            if (!this.bga.players.isCurrentPlayerActive() && Object.keys(this.gamedatas.players).includes('' + this.getPlayerId())) { // ignore spectators
                this.bga.statusBar.addActionButton(_("I changed my mind"), () => this.bga.actions.performAction('actCancelChooseCard', null, { checkAction: false }), { color: 'secondary' });
            }
        }
    }
    ///////////////////////////////////////////////////
    //// Utility methods
    ///////////////////////////////////////////////////
    setTooltip(id, html) {
        this.bga.gameui.addTooltipHtml(id, html, this.TOOLTIP_DELAY);
    }
    setTooltipToClass(className, html) {
        this.bga.gameui.addTooltipHtmlToClass(className, html, this.TOOLTIP_DELAY);
    }
    getPlayerId() {
        return this.bga.players.getCurrentPlayerId();
    }
    getPlayer(playerId) {
        return Object.values(this.gamedatas.players).find(player => Number(player.id) == playerId);
    }
    getPlayerTable(playerId) {
        return this.playersTables.find(playerTable => playerTable.playerId === playerId);
    }
    getCurrentPlayerTable() {
        return this.playersTables.find(playerTable => playerTable.playerId === this.getPlayerId());
    }
    getOrderedPlayers(gamedatas) {
        const players = Object.values(gamedatas.players).sort((a, b) => a.playerNo - b.playerNo);
        const playerIndex = players.findIndex(player => Number(player.id) === this.bga.players.getCurrentPlayerId());
        const orderedPlayers = playerIndex > 0 ? [...players.slice(playerIndex), ...players.slice(0, playerIndex)] : players;
        return orderedPlayers;
    }
    createPlayerTables(gamedatas) {
        const orderedPlayers = this.getOrderedPlayers(gamedatas);
        orderedPlayers.forEach(player => this.createPlayerTable(gamedatas, Number(player.id)));
    }
    createPlayerTable(gamedatas, playerId) {
        const table = new PlayerTable(this, gamedatas.players[playerId], gamedatas.costs);
        this.playersTables.push(table);
    }
    setScore(playerId, score) {
        this.bga.playerPanels.getScoreCounter(playerId).toValue(score);
    }
    onHandCardClick(card) {
        this.bga.actions.performAction('actChooseCard', { id: card.id }, { checkAction: false });
    }
    ///////////////////////////////////////////////////
    //// Reaction to cometD notifications
    /*
        setupNotifications:

        In this method, you associate each of your game notifications with your local method to handle it.

        Note: game notification names correspond to "notifyAllPlayers" and "notifyPlayer" calls in
                your pylos.game.php file.

    */
    setupNotifications() {
        //log( 'notifications subscriptions setup' );
        const notifs = [
            ['newRound', 1],
            ['selectedCard', 1],
            ['delayBeforeReveal', ANIMATION_MS],
            ['revealCards', ANIMATION_MS * 2],
            ['placeCardUnder', ANIMATION_MS],
            ['delayAfterLineUnder', ANIMATION_MS * 2],
            ['scoreCard', ANIMATION_MS * 2],
            ['moveTableLine', ANIMATION_MS],
            ['delayBeforeNewRound', ANIMATION_MS],
            ['newCard', 1],
            ['newObjectives', 1],
        ];
        notifs.forEach((notif) => {
            dojo.subscribe(notif[0], this, (notifDetails) => {
                log(`notif_${notif[0]}`, notifDetails.args);
                const promise = this[`notif_${notif[0]}`](notifDetails.args);
                // tell the UI notification ends, if the function returned a promise
                promise?.then(() => this.bga.gameui.notifqueue.onSynchronousNotificationEnd());
            });
            this.bga.gameui.notifqueue.setSynchronous(notif[0], notif[1]);
        });
        if (isDebug) {
            notifs.forEach((notif) => {
                if (!this[`notif_${notif[0]}`]) {
                    console.warn(`notif_${notif[0]} function is not declared, but listed in setupNotifications`);
                }
            });
            Object.getOwnPropertyNames(Game.prototype).filter(item => item.startsWith('notif_')).map(item => item.slice(6)).forEach(item => {
                if (!notifs.some(notif => notif[0] == item)) {
                    console.warn(`notif_${item} function is declared, but not listed in setupNotifications`);
                }
            });
        }
    }
    notif_newRound(args) {
        this.roundCounter.toValue(args.number);
        this.playersTables.forEach(table => table.newRound(args.costs));
    }
    notif_selectedCard(args) {
        const currentPlayer = this.getPlayerId() == args.playerId;
        if (args.card.number || !currentPlayer) {
            if (args.cancel) {
                if (currentPlayer) {
                    this.getCurrentPlayerTable().hand.addCard(args.card);
                }
                else {
                    this.tableCenter.cancelPlacedCard(args.card);
                }
            }
            else {
                this.tableCenter.setPlacedCard(args.card, currentPlayer);
            }
        }
    }
    notif_delayBeforeReveal() { }
    notif_revealCards(args) {
        this.tableCenter.revealCards(args.cards);
    }
    notif_placeCardUnder(args) {
        this.tableCenter.placeCardUnder(args.playerId, args.card);
    }
    notif_delayAfterLineUnder() { }
    notif_scoreCard(args) {
        this.getPlayerTable(args.playerId).placeScoreCard(args.card);
        this.setScore(args.playerId, args.playerScore);
    }
    notif_moveTableLine() {
        this.tableCenter.moveTableLine();
    }
    notif_delayBeforeNewRound() { }
    notif_newCard(args) {
        this.getCurrentPlayerTable().hand.addCard(args.card);
    }
    notif_newObjectives(args) {
        this.tableCenter.changeObjectives(args.objectives);
    }
    /* This enable to inject translatable styled things to logs or action bar */
    bgaFormatText(log, args) {
        try {
            if (log && args && !args.processed) {
                ['scoredCard', 'cardOver', 'cardUnder', 'addedCard'].forEach(attr => {
                    if ((typeof args[attr] !== 'string' || args[attr][0] !== '<') && args[attr + 'Obj']) {
                        const obj = args[attr + 'Obj'];
                        args[attr] = `<strong data-color="${obj.color}">${obj.number}</strong>`;
                        if (obj.points != 0) {
                            args[attr] += ` <div class="points-circle" data-negative="${(obj.points < 0).toString()}">${obj.points > 0 ? '+' : ''}${obj.points}</div>`;
                        }
                    }
                });
                for (const property in args) {
                    if (['column', 'incScoreColumn', 'incScoreCard', 'roundNumber', 'totalScore', 'roundScore'].includes(property) && args[property][0] != '<') {
                        args[property] = `<strong>${_(args[property])}</strong>`;
                    }
                }
            }
        }
        catch (e) {
            console.error(log, args, "Exception thrown", e.stack);
        }
        return { log, args };
    }
}

export { Game };
