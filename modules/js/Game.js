/**
 *------
 * BGA framework: Gregory Isabelli & Emmanuel Colin & BoardGameArena
 *
 * This code has been produced on the BGA studio platform for use on http://boardgamearena.com.
 *
 * User interface of Borscht. All card text is HTML so that BGA can translate it.
 */

/** @typedef {{ id: number, type: number }} CardData */
/** @typedef {{ name: string, cost: number, vp: number|null, type: 'common'|'rare'|'special'|'additional' }} IngredientType */
/** @typedef {{ name: string, doneness: { ingredients: number, vp: number }[], ingredients: number[] }} RecipeType */
/** @typedef {{ deck: number, discard: number, discardTop: CardData|null }} Piles */
/**
 * @typedef {Player & {
 *   id: number,
 *   no: number,
 *   handCount: number,
 *   hasRecipe: boolean,
 *   borscht: CardData[]
 * }} BorschtPlayer
 */
/**
 * @typedef {Gamedatas<BorschtPlayer> & {
 *   firstPlayerId: number,
 *   ingredientTypes: { [type: number]: IngredientType },
 *   recipeTypes: { [type: number]: RecipeType },
 *   market: CardData[],
 *   piles: Piles,
 *   hand: CardData[],
 *   recipe: CardData|null
 * }} BorschtGamedatas
 */

/**
 * Build an element. Text is inserted as text, never as HTML.
 *
 * @param {string} tag
 * @param {string} className
 * @param {string|number} [text]
 * @returns {HTMLElement}
 */
function el(tag, className, text) {
    const element = document.createElement(tag);
    element.className = className;
    if (text !== undefined) {
        element.textContent = `${text}`;
    }
    return element;
}

/**
 * Make cards clickable, by mouse and keyboard, until the returned function is called.
 *
 * @param {HTMLElement[]} elements
 * @param {(element: HTMLElement) => void} onClick
 * @returns {() => void} removes the handlers and all selection styling
 */
function makeSelectable(elements, onClick) {
    const controller = new AbortController();
    elements.forEach(element => {
        element.classList.add('bo-selectable');
        element.tabIndex = 0;
        element.setAttribute('role', 'button');
        element.setAttribute('aria-pressed', 'false');
        element.addEventListener('click', () => onClick(element), { signal: controller.signal });
        element.addEventListener('keydown', event => {
            if (event.key === 'Enter' || event.key === ' ') {
                event.preventDefault();
                onClick(element);
            }
        }, { signal: controller.signal });
    });
    return () => {
        controller.abort();
        elements.forEach(element => {
            element.classList.remove('bo-selectable', 'bo-selected', 'bo-off-recipe');
            ['tabindex', 'role', 'aria-pressed'].forEach(name => element.removeAttribute(name));
        });
    };
}

/**
 * Show whether a selectable card is selected.
 *
 * @param {HTMLElement} element
 * @param {boolean} selected
 */
function setSelected(element, selected) {
    element.classList.toggle('bo-selected', selected);
    element.setAttribute('aria-pressed', `${selected}`);
}

/**
 * Card IDs in the comma-separated form expected by the backend.
 *
 * @param {Set<HTMLElement>} cards
 */
function joinCardIds(cards) {
    return [...cards].map(card => card.dataset.cardId).join(',');
}

/** Renders ingredient cards and keeps the Market, the piles, the hand and the borschts up to date. */
class IngredientCardManager {
    /**
     * @param {{ [type: number]: IngredientType }} types
     */
    constructor(types) {
        this.types = types;
    }

    /**
     * Translated name of an ingredient type.
     *
     * @param {number} type
     */
    getName(type) {
        return _(this.types[type].name);
    }

    /**
     * Translated label of a card category.
     *
     * @param {IngredientType['type']} category
     */
    getCategoryLabel(category) {
        switch (category) {
            case 'common': return _('Common');
            case 'rare': return _('Rare');
            case 'special': return _('Special');
            case 'additional': return _('Additional');
        }
    }

    /**
     * Create a face-up ingredient card.
     *
     * @param {CardData} card
     */
    createCard(card) {
        const type = this.types[card.type];
        const element = el('div', `bo-card bo-type-${type.type}`);
        element.dataset.cardId = `${card.id}`;
        element.dataset.type = `${card.type}`;

        const values = el('div', 'bo-card-values');
        const cost = el('span', 'bo-cost', type.cost);
        cost.title = _('Cost');
        values.append(cost);
        if (type.vp !== null) {
            const vp = el('span', 'bo-vp', `${type.vp} ★`);
            vp.title = _('Victory points');
            values.append(vp);
        }
        element.append(
            values,
            el('div', 'bo-card-name', this.getName(card.type)),
            el('div', 'bo-card-category', this.getCategoryLabel(type.type)),
        );
        return element;
    }

    /**
     * Append cards to a zone.
     *
     * @param {HTMLElement} zone
     * @param {CardData[]} cards
     */
    addCards(zone, cards) {
        zone.append(...cards.map(card => this.createCard(card)));
    }

    /**
     * Remove cards from a zone.
     *
     * @param {HTMLElement} zone
     * @param {CardData[]} cards
     */
    removeCards(zone, cards) {
        cards.forEach(card => this.findCard(zone, card.id)?.remove());
    }

    /**
     * Find a card in a zone.
     *
     * @param {HTMLElement} zone
     * @param {number} cardId
     * @returns {HTMLElement|null}
     */
    findCard(zone, cardId) {
        return zone.querySelector(`[data-card-id="${cardId}"]`);
    }

    /**
     * Show the deck and discard pile counts and the visible top of the discard pile.
     *
     * @param {Piles} piles
     */
    updatePiles(piles) {
        const deck = document.getElementById('bo-deck');
        deck.classList.toggle('bo-empty', piles.deck === 0);
        deck.querySelector('.bo-pile-count').textContent = `${piles.deck}`;

        const discard = document.getElementById('bo-discard');
        discard.classList.toggle('bo-empty', piles.discard === 0);
        discard.querySelector('.bo-pile-count').textContent = `${piles.discard}`;
        discard.querySelector('.bo-card')?.remove();
        if (piles.discardTop) {
            discard.prepend(this.createCard(piles.discardTop));
        }
    }
}

/** Renders recipe cards. */
class RecipeCardManager {
    /**
     * @param {{ [type: number]: RecipeType }} types
     * @param {IngredientCardManager} ingredients
     */
    constructor(types, ingredients) {
        this.types = types;
        this.ingredients = ingredients;
    }

    /**
     * Create a recipe card. Ingredients already in the borscht are ticked.
     *
     * @param {CardData} recipe
     * @param {number[]} cookedTypes ingredient types in the player's borscht
     */
    createCard(recipe, cookedTypes = []) {
        const type = this.types[recipe.type];
        const element = el('div', 'bo-recipe');
        element.dataset.recipeId = `${recipe.id}`;

        const list = el('ul', 'bo-recipe-ingredients');
        type.ingredients.forEach(ingredient => {
            const cooked = cookedTypes.includes(ingredient);
            const item = el('li', cooked ? 'bo-cooked' : '', `${cooked ? '✓ ' : ''}${this.ingredients.getName(ingredient)}`);
            list.append(item);
        });

        const doneness = el('div', 'bo-doneness');
        doneness.title = _('Bonus points for the number of common and rare ingredients');
        type.doneness.forEach(level => doneness.append(el('span', '', `${level.ingredients} → ${level.vp} ★`)));

        element.append(el('div', 'bo-recipe-name', _(type.name)), list, doneness);
        return element;
    }
}

/** One player's public area: their borscht. */
class PlayerTable {
    /**
     * @param {Game} game
     * @param {BorschtPlayer} player
     * @param {HTMLElement} parent
     */
    constructor(game, player, parent) {
        this.game = game;
        this.player = player;

        const table = el('section', 'bo-zone bo-player-table');
        table.id = `bo-player-table-${player.id}`;
        const name = el('h3', 'bo-zone-title', player.name);
        name.style.color = `#${player.color}`;
        this.borscht = el('div', 'bo-cards bo-borscht');
        this.borscht.dataset.empty = _('No ingredients yet');
        table.append(name, this.borscht);
        parent.append(table);

        game.ingredients.addCards(this.borscht, player.borscht);
    }

    /** Ingredient types in this borscht. */
    getTypes() {
        return [...this.borscht.children].map(card => Number(/** @type {HTMLElement} */ (card).dataset.type));
    }
}

/** All players choose one of their three recipes. */
class ChooseRecipe {
    /**
     * @param {Game} game
     * @param {Bga} bga
     */
    constructor(game, bga) {
        this.game = game;
        this.bga = bga;
    }

    /**
     * @param {{ recipes?: CardData[] }} args
     * @param {boolean} isCurrentPlayerActive
     */
    onEnteringState(args, isCurrentPlayerActive) {
        this.onPlayerActivationChange(args, isCurrentPlayerActive);
    }

    /**
     * Show the offer only while the player still has to choose.
     *
     * @param {{ recipes?: CardData[] }} args
     * @param {boolean} isCurrentPlayerActive
     */
    onPlayerActivationChange(args, isCurrentPlayerActive) {
        this.clear();
        if (!isCurrentPlayerActive || !args.recipes?.length) {
            return;
        }

        const offer = document.getElementById('bo-offer');
        const cards = args.recipes.map(recipe => this.game.recipes.createCard(recipe));
        offer.append(...cards);
        this.release = makeSelectable(cards, card => {
            cards.forEach(other => setSelected(other, other === card));
            this.bga.statusBar.removeActionButtons();
            const recipe = args.recipes.find(({ id }) => id === Number(card.dataset.recipeId));
            this.bga.statusBar.addActionButton(
                _('Cook ${recipe_name}').replace('${recipe_name}', _(this.game.gamedatas.recipeTypes[recipe.type].name)),
                () => this.bga.actions.performAction('actChooseRecipe', { recipeId: recipe.id }),
            );
        });
    }

    /** Remove the offer. */
    onLeavingState() {
        this.clear();
    }

    /** Drop the handlers and the offered cards. */
    clear() {
        this.release?.();
        this.release = null;
        document.getElementById('bo-offer').replaceChildren();
    }
}

/** The active player adds an ingredient, exchanges with the Market or draws cards. */
class PlayerTurn {
    /**
     * @param {Game} game
     * @param {Bga} bga
     */
    constructor(game, bga) {
        this.game = game;
        this.bga = bga;
    }

    /**
     * @param {{ canDraw: boolean, canReplaceMarket: boolean, addableCardIds?: number[] }} args
     * @param {boolean} isCurrentPlayerActive
     */
    onEnteringState(args, isCurrentPlayerActive) {
        if (!isCurrentPlayerActive) {
            return;
        }

        this.turnArgs = args;
        /** @type {Set<HTMLElement>} */
        this.selectedHand = new Set();
        /** @type {Set<HTMLElement>} */
        this.selectedMarket = new Set();

        const hand = /** @type {HTMLElement[]} */ ([...document.getElementById('bo-hand').children]);
        const market = /** @type {HTMLElement[]} */ ([...document.getElementById('bo-market').children]);
        hand.forEach(card => card.classList.toggle('bo-off-recipe', this.game.isOffRecipe(Number(card.dataset.type))));
        this.cards = [...hand, ...market];
        const releaseHand = makeSelectable(hand, card => this.toggle(this.selectedHand, card));
        const releaseMarket = makeSelectable(market, card => this.toggle(this.selectedMarket, card));
        this.release = () => {
            releaseHand();
            releaseMarket();
        };
        this.update();
    }

    /** Stop accepting clicks. */
    onLeavingState() {
        this.release?.();
        this.release = null;
    }

    /**
     * Select or deselect a card.
     *
     * @param {Set<HTMLElement>} selection
     * @param {HTMLElement} card
     */
    toggle(selection, card) {
        if (!selection.delete(card)) {
            selection.add(card);
        }
        this.update();
    }

    /** Clear both selections. */
    cancel() {
        this.selectedHand.clear();
        this.selectedMarket.clear();
        this.update();
    }

    /** Show the selection, with the title and commands that match it. */
    update() {
        this.cards.forEach(card => setSelected(card, this.selectedHand.has(card) || this.selectedMarket.has(card)));
        this.bga.statusBar.removeActionButtons();

        if (this.selectedMarket.size > 0) {
            this.showExchange();
        } else if (this.selectedHand.size > 0) {
            this.showHandSelection();
        } else {
            this.showMainChoices();
            return;
        }
        this.bga.statusBar.addActionButton(_('Cancel'), () => this.cancel(), { color: 'alert' });
    }

    /** Nothing selected: actions that need no card. */
    showMainChoices() {
        this.bga.statusBar.setTitle(_('${you} must add an ingredient, exchange with the Market or take cards'));
        this.bga.statusBar.addActionButton(
            _('Take 2 cards'),
            () => this.bga.actions.performAction('actDraw'),
            { disabled: !this.turnArgs.canDraw },
        );
        if (this.turnArgs.canReplaceMarket) {
            this.bga.statusBar.addActionButton(
                _('Replace the Market (free)'),
                () => this.bga.actions.performAction('actReplaceMarket'),
                { color: 'secondary' },
            );
        }
    }

    /** Only hand cards selected: a single one may be added to the borscht. */
    showHandSelection() {
        if (this.selectedHand.size > 1) {
            this.bga.statusBar.setTitle(_('Select 1 Market card to take for these cards'));
            return;
        }

        const [card] = this.selectedHand;
        const type = Number(card.dataset.type);
        const cardId = Number(card.dataset.cardId);
        const name = this.game.ingredients.getName(type);
        if (!this.turnArgs.addableCardIds?.includes(cardId)) {
            this.bga.statusBar.setTitle(_('Select Market cards to take for ${card_name}'), { card_name: name });
            return;
        }

        this.showAddTitle(type, name);
        this.bga.statusBar.addActionButton(
            _('Add ${card_name}').replace('${card_name}', name),
            () => this.bga.actions.performAction('actAddIngredient', { cardId }),
        );
    }

    /**
     * Describe a card that can be added, warning when it is legal but costs points at the end of the game.
     *
     * @param {number} type
     * @param {string} name translated ingredient name
     */
    showAddTitle(type, name) {
        const vp = this.game.gamedatas.ingredientTypes[type].vp;
        if (!this.game.isOffRecipe(type)) {
            this.bga.statusBar.setTitle(_('Add ${card_name} to your borscht, or select Market cards to exchange it'), { card_name: name });
        } else if (vp > 0) {
            this.bga.statusBar.setTitle(
                _('${card_name} is not in your recipe: you will lose ${vp} VP at the end of the game'),
                { card_name: name, vp },
            );
        } else {
            this.bga.statusBar.setTitle(_('${card_name} is not in your recipe'), { card_name: name });
        }
    }

    /** Market cards selected: explain what is missing, or offer the exchange. */
    showExchange() {
        const paid = this.getCost(this.selectedHand);
        const cost = this.getCost(this.selectedMarket);
        const oneSided = this.selectedHand.size === 1 || this.selectedMarket.size === 1;

        if (this.selectedHand.size === 0) {
            this.bga.statusBar.setTitle(_('Select cards from your hand worth at least ${cost}'), { cost });
        } else if (!oneSided) {
            this.bga.statusBar.setTitle(_('Exchange 1 card for several, or several cards for 1'));
        } else if (paid < cost) {
            this.bga.statusBar.setTitle(_('Your cards are worth ${paid}, but you need ${cost}'), { paid, cost });
        } else {
            this.bga.statusBar.setTitle(_('Exchange cards worth ${paid} for cards worth ${cost}?'), { paid, cost });
        }

        this.bga.statusBar.addActionButton(
            _('Exchange'),
            () => this.bga.actions.performAction('actExchange', {
                handCardIds: joinCardIds(this.selectedHand),
                marketCardIds: joinCardIds(this.selectedMarket),
            }),
            { disabled: this.selectedHand.size === 0 || !oneSided || paid < cost },
        );
    }

    /**
     * Total cost of the selected cards.
     *
     * @param {Set<HTMLElement>} cards
     */
    getCost(cards) {
        return [...cards].reduce((sum, card) => sum + this.game.gamedatas.ingredientTypes[Number(card.dataset.type)].cost, 0);
    }
}

/** The active player discards an exact number of cards from one zone. */
class DiscardCards {
    /**
     * @param {Game} game
     * @param {Bga} bga
     * @param {string} zoneId element holding the cards to choose from
     * @param {string} action backend action receiving the chosen card IDs
     */
    constructor(game, bga, zoneId, action) {
        this.game = game;
        this.bga = bga;
        this.zoneId = zoneId;
        this.action = action;
    }

    /**
     * @param {{ count: number }} args
     * @param {boolean} isCurrentPlayerActive
     */
    onEnteringState(args, isCurrentPlayerActive) {
        if (!isCurrentPlayerActive) {
            return;
        }

        const cards = /** @type {HTMLElement[]} */ ([...document.getElementById(this.zoneId).children]);
        /** @type {Set<HTMLElement>} */
        const selected = new Set();
        const showButton = () => {
            this.bga.statusBar.removeActionButtons();
            this.bga.statusBar.addActionButton(
                _('Discard selected cards (${n}/${count})').replace('${n}', `${selected.size}`).replace('${count}', `${args.count}`),
                () => this.bga.actions.performAction(this.action, { cardIds: joinCardIds(selected) }),
                { disabled: selected.size !== args.count },
            );
        };
        this.release = makeSelectable(cards, card => {
            if (!selected.delete(card) && selected.size < args.count) {
                selected.add(card);
            }
            setSelected(card, selected.has(card));
            showButton();
        });
        showButton();
    }

    /** Stop accepting clicks. */
    onLeavingState() {
        this.release?.();
        this.release = null;
    }
}

export class Game {
    /**
     * @param {Bga} bga
     */
    constructor(bga) {
        this.bga = bga;

        this.bga.states.register('ChooseRecipe', new ChooseRecipe(this, bga));
        this.bga.states.register('PlayerTurn', new PlayerTurn(this, bga));
        this.bga.states.register('DiscardSurplus', new DiscardCards(this, bga, 'bo-hand', 'actDiscard'));
        this.bga.states.register('DiscardMarket', new DiscardCards(this, bga, 'bo-market', 'actDiscardMarket'));
    }

    /**
     * Build the table from the position visible to this player, at game start and on every refresh.
     *
     * @param {BorschtGamedatas} gamedatas
     */
    setup(gamedatas) {
        this.gamedatas = gamedatas;
        this.ingredients = new IngredientCardManager(gamedatas.ingredientTypes);
        this.recipes = new RecipeCardManager(gamedatas.recipeTypes, this.ingredients);

        this.bga.gameArea.getElement().insertAdjacentHTML('beforeend', `
            <div id="bo-table">
                <section id="bo-offer"></section>
                <section id="bo-market-zone" class="bo-zone">
                    <h3 class="bo-zone-title"></h3>
                    <div class="bo-market-row">
                        <div class="bo-piles">
                            <div id="bo-deck" class="bo-pile"><div class="bo-card-back"></div><span class="bo-pile-count"></span></div>
                            <div id="bo-discard" class="bo-pile"><span class="bo-pile-count"></span></div>
                        </div>
                        <div id="bo-market" class="bo-cards"></div>
                    </div>
                </section>
                <section id="bo-my-zone" class="bo-zone">
                    <div class="bo-my-hand">
                        <h3 class="bo-zone-title"></h3>
                        <div id="bo-hand" class="bo-cards"></div>
                    </div>
                    <div id="bo-my-recipe"></div>
                </section>
                <div id="bo-player-tables"></div>
            </div>
        `);
        document.querySelector('#bo-market-zone .bo-zone-title').textContent = _('Market');
        document.querySelector('#bo-my-zone .bo-zone-title').textContent = _('Your hand');
        document.getElementById('bo-deck').title = _('Ingredient deck');
        document.getElementById('bo-discard').title = _('Discard pile');

        this.ingredients.addCards(document.getElementById('bo-market'), gamedatas.market);
        this.ingredients.updatePiles(gamedatas.piles);

        /** @type {{ [playerId: number]: PlayerTable }} */
        this.playerTables = {};
        /** @type {{ [playerId: number]: Counter }} */
        this.handCounters = {};
        const tables = document.getElementById('bo-player-tables');
        gamedatas.playerorder.forEach(id => {
            const player = gamedatas.players[Number(id)];
            this.playerTables[player.id] = new PlayerTable(this, player, tables);
            this.setupPlayerPanel(player);
        });

        if (this.bga.players.isCurrentPlayerSpectator()) {
            document.getElementById('bo-my-zone').remove();
        } else {
            this.ingredients.addCards(document.getElementById('bo-hand'), gamedatas.hand);
            this.updateMyRecipe();
        }

        this.setupNotifications();
    }

    /**
     * Add the hand counter and the recipe and first player indicators to a player panel.
     *
     * @param {BorschtPlayer} player
     */
    setupPlayerPanel(player) {
        const row = el('div', 'bo-panel');
        const hand = el('span', 'bo-panel-item', `${_('Hand:')} `);
        const count = el('span', '');
        count.id = `bo-hand-count-${player.id}`;
        hand.append(count);
        row.append(hand);

        const recipe = el('span', 'bo-panel-item bo-recipe-ready', `✓ ${_('Recipe')}`);
        recipe.id = `bo-recipe-ready-${player.id}`;
        recipe.hidden = !player.hasRecipe;
        row.append(recipe);

        if (player.id === this.gamedatas.firstPlayerId) {
            row.append(el('span', 'bo-panel-item bo-first-player', _('First player')));
        }
        this.bga.playerPanels.getElement(player.id).append(row);

        const counter = new ebg.counter();
        counter.create(count.id, { value: player.handCount });
        this.handCounters[player.id] = counter;
    }

    /** Redraw the viewer's own recipe, ticking the ingredients already cooked. */
    updateMyRecipe() {
        const recipe = this.gamedatas.recipe;
        const zone = document.getElementById('bo-my-recipe');
        if (zone && recipe) {
            const cooked = this.playerTables[this.bga.players.getCurrentPlayer().id].getTypes();
            zone.replaceChildren(this.recipes.createCard(recipe, cooked));
        }
    }

    /**
     * Whether adding this ingredient would subtract its VP: a common or rare one missing from the viewer's recipe.
     *
     * @param {number} type
     */
    isOffRecipe(type) {
        const { ingredientTypes, recipeTypes, recipe } = this.gamedatas;
        return ['common', 'rare'].includes(ingredientTypes[type].type)
            && recipe !== null
            && !recipeTypes[recipe.type].ingredients.includes(type);
    }

    /**
     * Whether a player ID is the viewer's.
     *
     * @param {number} playerId
     */
    isMe(playerId) {
        return !this.bga.players.isCurrentPlayerSpectator() && Number(this.bga.players.getCurrentPlayer().id) === playerId;
    }

    /** Connect every notif_ method of this class. */
    setupNotifications() {
        this.bga.notifications.setupPromiseNotifications();
    }

    /**
     * Private: the viewer's recipe choice was accepted.
     *
     * @param {{ recipe: CardData }} args
     */
    async notif_recipeChosen({ recipe }) {
        this.gamedatas.recipe = recipe;
        this.updateMyRecipe();
    }

    /**
     * A player finished choosing.
     *
     * @param {{ player_id: number }} args
     */
    async notif_recipeReady({ player_id }) {
        document.getElementById(`bo-recipe-ready-${player_id}`).hidden = false;
    }

    /**
     * An ingredient moved from a hand to that player's borscht.
     *
     * @param {{ player_id: number, card: CardData, handCount: number }} args
     */
    async notif_ingredientAdded({ player_id, card, handCount }) {
        if (this.isMe(player_id)) {
            this.ingredients.findCard(document.getElementById('bo-hand'), card.id)?.remove();
        }
        this.ingredients.addCards(this.playerTables[player_id].borscht, [card]);
        this.handCounters[player_id].toValue(handCount);
        if (this.isMe(player_id)) {
            this.updateMyRecipe();
        }
    }

    /**
     * Private: faces of the cards the viewer just drew.
     *
     * @param {{ cards: CardData[] }} args
     */
    async notif_cardsReceived({ cards }) {
        this.ingredients.addCards(document.getElementById('bo-hand'), cards);
    }

    /**
     * Public part of a draw: counts only.
     *
     * @param {{ player_id: number, handCount: number, piles: Piles }} args
     */
    async notif_cardsDrawn({ player_id, handCount, piles }) {
        this.handCounters[player_id].toValue(handCount);
        this.ingredients.updatePiles(piles);
    }

    /**
     * Surplus cards left a hand for the discard pile.
     *
     * @param {{ player_id: number, cards: CardData[], handCount: number, piles: Piles }} args
     */
    async notif_cardsDiscarded({ player_id, cards, handCount, piles }) {
        if (this.isMe(player_id)) {
            this.ingredients.removeCards(document.getElementById('bo-hand'), cards);
        }
        this.handCounters[player_id].toValue(handCount);
        this.ingredients.updatePiles(piles);
    }

    /**
     * Cards were swapped between a hand and the Market. All of them are public.
     *
     * @param {{ player_id: number, placed: CardData[], taken: CardData[], handCount: number }} args
     */
    async notif_cardsExchanged({ player_id, placed, taken, handCount }) {
        const market = document.getElementById('bo-market');
        this.ingredients.removeCards(market, taken);
        this.ingredients.addCards(market, placed);
        if (this.isMe(player_id)) {
            const hand = document.getElementById('bo-hand');
            this.ingredients.removeCards(hand, placed);
            this.ingredients.addCards(hand, taken);
        }
        this.handCounters[player_id].toValue(handCount);
    }

    /**
     * New cards joined the Market from the deck.
     *
     * @param {{ cards: CardData[], piles: Piles }} args
     */
    async notif_marketRefilled({ cards, piles }) {
        this.ingredients.addCards(document.getElementById('bo-market'), cards);
        this.ingredients.updatePiles(piles);
    }

    /**
     * Surplus cards left the Market.
     *
     * @param {{ cards: CardData[], piles: Piles }} args
     */
    async notif_marketDiscarded({ cards, piles }) {
        this.ingredients.removeCards(document.getElementById('bo-market'), cards);
        this.ingredients.updatePiles(piles);
    }

    /**
     * The whole Market was replaced.
     *
     * @param {{ market: CardData[], piles: Piles }} args
     */
    async notif_marketReplaced({ market, piles }) {
        const zone = document.getElementById('bo-market');
        zone.replaceChildren();
        this.ingredients.addCards(zone, market);
        this.ingredients.updatePiles(piles);
    }
}
