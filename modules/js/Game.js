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
 * @typedef {{ recipe: number, additional: number, offRecipe: number, doneness: number, total: number,
 *   recipeCard: CardData, cost: number, count: number }} FinalScore
 */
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
 *   finisherId: number|null,
 *   scores: { [playerId: number]: FinalScore }|null,
 *   ingredientTypes: { [type: number]: IngredientType },
 *   recipeTypes: { [type: number]: RecipeType },
 *   market: CardData[],
 *   piles: Piles,
 *   hand: CardData[],
 *   recipe: CardData|null
 * }} BorschtGamedatas
 */

/** Ingredient type IDs of the cards with an effect, as in Material.php. */
const HOT_PEPPER = 30;
const BLACK_PEPPER = 31;
const SOUR_CREAM = 32;
const GINGER = 33;
const CINNAMON = 34;
const OLIVE_OIL = 35;
const PAPRIKA = 36;
const SALO = 37;

/** Market cards taken with Ginger. */
const GINGER_CARDS = 2;

/** Images in img/ that the game does not display. */
const UNUSED_IMAGES = [
    'INGREDIENT-LIST.jpeg', 'INGREDIENT-LIST-UNIQUE.jpeg', 'shkvarky-cards.jpeg', 'recipe-cards-test.png',
    'card1.png', 'card2.png', 'card3.png', 'card-recipe.webp', 'cards-ingridients-example.webp',
    'crds-extra-example.webp', 'game-box.webp', 'game-picture.webp', 'play-process.webp',
];

/** Columns and rows of img/ingredient-cards.webp. Frames are in ingredient type order. */
const ART_COLUMNS = 7;
const ART_ROWS = 6;

let lastElementId = 0;

/**
 * Give an element a page-wide unique ID, as framework tooltips need one. Card IDs do not fit: a moving card may
 * briefly be shown twice.
 *
 * @param {HTMLElement} element
 */
function assignId(element) {
    lastElementId++;
    element.id = `bo-element-${lastElementId}`;
}

/**
 * Build a popup: a title, a picture on the left and titled paragraphs on the right.
 *
 * @param {string} title
 * @param {HTMLElement|null} picture
 * @param {{ title: string, text: string|number, warning?: boolean }[]} sections
 * @returns {string} HTML
 */
function buildTooltip(title, picture, sections) {
    const tooltip = el('div', 'bo-tooltip');
    const body = el('div', 'bo-tooltip-body');
    const details = el('div', 'bo-tooltip-details');
    sections.forEach(section => details.append(
        el('div', 'bo-tooltip-heading', section.title),
        el('div', `bo-tooltip-text${section.warning ? ' bo-tooltip-warning' : ''}`, section.text),
    ));
    if (picture) {
        body.append(picture);
    }
    body.append(details);
    tooltip.append(el('div', 'bo-tooltip-title', title), body);
    return tooltip.outerHTML;
}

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
 * Cards currently in a zone.
 *
 * @param {string} zoneId
 */
function getCards(zoneId) {
    return /** @type {HTMLElement[]} */ ([...document.getElementById(zoneId).children]);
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
     * @param {Game} game
     */
    constructor(types, game) {
        this.types = types;
        this.game = game;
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
     * Translated text printed on a card, or null when it has none.
     *
     * @param {number} type
     */
    getEffect(type) {
        switch (type) {
            case HOT_PEPPER: return _('Choose an ingredient in a rival\'s borscht: take it into yours or discard it. Sour Cream cancels this.');
            case BLACK_PEPPER: return _('Discard 1 ingredient from each rival\'s borscht, or take 1 card from each rival\'s hand. Sour Cream cancels this.');
            case SOUR_CREAM: return _('When a pepper is played on you, discard this card to cancel its effect.');
            case GINGER: return _('Take any 2 cards from the Market into your hand for free.');
            case CINNAMON: return _('Look through the discard pile and take 1 card, or take Cinnamon back.');
            case OLIVE_OIL: return _('Look at the top 5 cards of the deck. Take 2 and return the others in any order.');
            case PAPRIKA: return _('Replace the whole Market. You may then exchange cards with it.');
            case SALO: return _('Replaces any ingredient from the recipe.');
            default: return null;
        }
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
        const element = this.createFace(card.type);
        assignId(element);
        element.dataset.cardId = `${card.id}`;
        element.dataset.type = `${card.type}`;
        return element;
    }

    /**
     * Draw the face of an ingredient type: artwork with the name and the values in HTML.
     *
     * @param {number} typeId
     */
    createFace(typeId) {
        const type = this.types[typeId];
        const element = el('div', `bo-card bo-type-${type.type}`);

        const art = el('div', 'bo-card-art');
        const column = (typeId - 1) % ART_COLUMNS;
        const row = Math.floor((typeId - 1) / ART_COLUMNS);
        art.style.backgroundPosition = `${column * 100 / (ART_COLUMNS - 1)}% ${row * 100 / (ART_ROWS - 1)}%`;
        art.append(el('span', 'bo-cost', type.cost));
        if (type.vp !== null) {
            art.append(el('span', 'bo-vp', type.vp));
        }
        const category = el('span', 'bo-category');
        category.setAttribute('role', 'img');
        category.setAttribute('aria-label', this.getCategoryLabel(type.type));
        art.append(category);

        element.append(el('div', 'bo-card-name', this.getName(typeId)), art);
        return element;
    }

    /**
     * Popup with a large card and everything it says in words.
     *
     * @param {number} typeId
     */
    getTooltip(typeId) {
        const type = this.types[typeId];
        const effect = this.getEffect(typeId);
        const sections = [
            { title: _('Type'), text: this.getCategoryLabel(type.type) },
            { title: _('Cost'), text: type.cost },
        ];
        if (type.vp !== null) {
            sections.push({ title: _('Victory points'), text: type.vp });
        }
        if (effect) {
            sections.push({ title: _('Effect'), text: effect });
        } else if (type.type === 'additional') {
            sections.push({ title: _('Effect'), text: _('Can be added to any borscht.') });
        }
        const status = this.getRecipeStatus(typeId);
        if (status) {
            sections.push({ title: _('Your recipe'), ...status });
        }
        return buildTooltip(this.getName(typeId), this.createFace(typeId), sections);
    }

    /**
     * What a common or rare ingredient means for the viewer's own recipe, or null when that is not known.
     *
     * @param {number} typeId
     * @returns {{ text: string, warning?: boolean }|null}
     */
    getRecipeStatus(typeId) {
        const { type, vp } = this.types[typeId];
        if (!this.game.gamedatas.recipe || !['common', 'rare'].includes(type)) {
            return null;
        }
        if (this.game.isOffRecipe(typeId)) {
            return {
                text: vp > 0
                    ? _('Not in your recipe: in your borscht it costs you ${vp} VP at the end of the game.').replace('${vp}', `${vp}`)
                    : _('Not in your recipe.'),
                warning: true,
            };
        }
        // During setup the viewer's table does not exist yet; updateMyRecipe then updates every popup.
        return { text: this.game.getMyTable()?.getTypes().includes(typeId) ? _('Already in your borscht.') : _('Needed for your recipe.') };
    }

    /**
     * Attach the popup of a card that is on the page, replacing any earlier one.
     *
     * @param {HTMLElement} card
     */
    updateTooltip(card) {
        this.game.bga.gameui.addTooltipHtml(card.id, this.getTooltip(Number(card.dataset.type)));
    }

    /** Update every popup after the viewer's recipe or borscht changed. */
    updateTooltips() {
        document.querySelectorAll('#bo-table .bo-card[data-card-id]').forEach(card => this.updateTooltip(/** @type {HTMLElement} */ (card)));
    }

    /**
     * Remove a card from the page, together with its popup.
     *
     * @param {Element} card
     */
    removeCard(card) {
        this.game.bga.gameui.removeTooltip(card.id);
        card.remove();
    }

    /**
     * Remove every card from a zone.
     *
     * @param {HTMLElement} zone
     */
    clear(zone) {
        [...zone.children].forEach(card => this.removeCard(card));
    }

    /**
     * Append cards to a zone.
     *
     * @param {HTMLElement} zone
     * @param {CardData[]} cards
     */
    addCards(zone, cards) {
        const elements = cards.map(card => this.createCard(card));
        zone.append(...elements);
        elements.forEach(element => this.updateTooltip(element));
    }

    /**
     * Remove cards from a zone.
     *
     * @param {HTMLElement} zone
     * @param {CardData[]} cards
     */
    removeCards(zone, cards) {
        cards.forEach(({ id }) => {
            const card = this.findCard(zone, id);
            if (card) {
                this.removeCard(card);
            }
        });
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
        const oldTop = discard.querySelector('.bo-card');
        if (oldTop) {
            this.removeCard(oldTop);
        }
        if (piles.discardTop) {
            const top = this.createCard(piles.discardTop);
            discard.prepend(top);
            this.updateTooltip(top);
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
     * Create a recipe card showing its ingredients as small cards. Those already in the borscht are ticked.
     *
     * @param {CardData} recipe
     * @param {number[]} cookedTypes ingredient types in the player's borscht
     */
    createCard(recipe, cookedTypes = []) {
        const type = this.types[recipe.type];
        const element = el('div', 'bo-recipe');
        assignId(element);
        element.dataset.recipeId = `${recipe.id}`;

        const list = el('div', 'bo-recipe-ingredients');
        type.ingredients.forEach(ingredient => {
            const card = this.ingredients.createFace(ingredient);
            if (cookedTypes.includes(ingredient)) {
                card.classList.add('bo-cooked');
                card.append(el('span', 'bo-tick', '✓'));
            }
            list.append(card);
        });

        const doneness = el('div', 'bo-doneness');
        type.doneness.forEach(level => {
            const pair = el('span', 'bo-doneness-level', level.ingredients);
            pair.append(el('span', 'bo-doneness-vp', level.vp));
            doneness.append(pair);
        });

        element.append(el('div', 'bo-recipe-name', _(type.name)), list, doneness);
        return element;
    }

    /**
     * Attach the popup of a recipe that is on the page: its ingredients as cards, and the bonus points in words.
     *
     * @param {HTMLElement} element
     * @param {CardData} recipe
     */
    updateTooltip(element, recipe) {
        const type = this.types[recipe.type];
        const cards = el('div', 'bo-tooltip-cards');
        cards.append(...type.ingredients.map(ingredient => this.ingredients.createFace(ingredient)));
        this.ingredients.game.bga.gameui.addTooltipHtml(element.id, buildTooltip(_(type.name), cards, type.doneness.map(level => ({
            title: _('${n} ingredients').replace('${n}', `${level.ingredients}`),
            text: _('${vp} bonus VP').replace('${vp}', `${level.vp}`),
        }))));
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

    /** Cards in this borscht. */
    getCards() {
        return /** @type {HTMLElement[]} */ ([...this.borscht.children]);
    }

    /** Ingredient types in this borscht. */
    getTypes() {
        return this.getCards().map(card => Number(card.dataset.type));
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
        cards.forEach((card, i) => this.game.recipes.updateTooltip(card, args.recipes[i]));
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
        this.game.ingredients.clear(document.getElementById('bo-offer'));
    }
}

/** The active player adds or plays an ingredient, exchanges with the Market or draws cards. */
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
     * @param {{ canDraw?: boolean, canReplaceMarket: boolean, addableCardIds?: number[], playableCardIds?: number[] }} args
     * @param {boolean} isCurrentPlayerActive
     */
    onEnteringState(args, isCurrentPlayerActive) {
        if (!isCurrentPlayerActive) {
            return;
        }

        this.turnArgs = args;
        this.selectCards();
    }

    /** Let the player select hand and Market cards, starting from an empty selection. */
    selectCards() {
        this.release?.();
        /** @type {Set<HTMLElement>} */
        this.selectedHand = new Set();
        /** @type {Set<HTMLElement>} */
        this.selectedMarket = new Set();

        const hand = getCards('bo-hand');
        const market = getCards('bo-market');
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
        this.bga.statusBar.setTitle(_('${you} must add or play an ingredient, exchange with the Market or take cards'));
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
        const effect = this.game.ingredients.getEffect(type);
        if (effect) {
            this.bga.statusBar.setTitle('${card_name}: ${effect}', { card_name: name, effect });
            this.showPlayButtons(type, cardId, name);
            return;
        }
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
     * Offer to play a special ingredient. Sour Cream has no button: it only answers a pepper.
     *
     * @param {number} type
     * @param {number} cardId
     * @param {string} name translated ingredient name
     */
    showPlayButtons(type, cardId, name) {
        if (type === SOUR_CREAM) {
            return;
        }

        const disabled = !this.turnArgs.playableCardIds?.includes(cardId);
        if (type === BLACK_PEPPER) {
            const rivals = this.game.getRivalTables();
            this.bga.statusBar.addActionButton(
                _('Discard from each borscht'),
                () => this.chooseBlackPepperTargets(cardId),
                { disabled: disabled || rivals.every(table => table.getCards().length === 0) },
            );
            this.bga.statusBar.addActionButton(
                _('Take from each hand'),
                () => this.bga.actions.performAction('actPlayBlackPepperOnHands', { cardId }),
                { disabled: disabled || rivals.every(({ player }) => this.game.handCounters[player.id].getValue() === 0) },
            );
            return;
        }

        const play = {
            [HOT_PEPPER]: () => this.chooseHotPepperTarget(cardId),
            [GINGER]: () => this.chooseGingerCards(cardId),
            [CINNAMON]: () => this.bga.actions.performAction('actPlayCinnamon', { cardId }),
            [OLIVE_OIL]: () => this.bga.actions.performAction('actPlayOliveOil', { cardId }),
            [PAPRIKA]: () => this.bga.actions.performAction('actPlayPaprika', { cardId }),
        }[type];
        this.bga.statusBar.addActionButton(_('Play ${card_name}').replace('${card_name}', name), play, { disabled });
    }

    /**
     * Replace the main selection by the choice of targets for a special ingredient, until cancelled.
     *
     * @param {HTMLElement[]} cards
     * @param {(selected: Set<HTMLElement>, card: HTMLElement) => void} select adds the clicked card to the selection
     * @param {(selected: Set<HTMLElement>) => void} show sets the title and the buttons for the selection
     */
    chooseTargets(cards, select, show) {
        this.release();
        /** @type {Set<HTMLElement>} */
        const selected = new Set();
        const update = () => {
            cards.forEach(card => setSelected(card, selected.has(card)));
            this.bga.statusBar.removeActionButtons();
            show(selected);
            this.bga.statusBar.addActionButton(_('Cancel'), () => this.selectCards(), { color: 'alert' });
        };
        this.release = makeSelectable(cards, card => {
            if (!selected.delete(card)) {
                select(selected, card);
            }
            update();
        });
        update();
    }

    /**
     * Hot Pepper: one ingredient of one rival, to take or to discard.
     *
     * @param {number} cardId
     */
    chooseHotPepperTarget(cardId) {
        const ownTypes = this.game.getMyTable().getTypes();
        this.chooseTargets(
            this.game.getRivalTables().flatMap(table => table.getCards()),
            (selected, card) => {
                selected.clear();
                selected.add(card);
            },
            selected => {
                const [target] = selected;
                if (!target) {
                    this.bga.statusBar.setTitle(_('${you} must select an ingredient in a rival\'s borscht'));
                    return;
                }
                const type = Number(target.dataset.type);
                const card_name = this.game.ingredients.getName(type);
                const play = take => this.bga.actions.performAction('actPlayHotPepper', {
                    cardId,
                    targetCardId: Number(target.dataset.cardId),
                    take,
                });
                if (ownTypes.includes(type)) {
                    this.bga.statusBar.setTitle(_('${card_name} is already in your borscht: you can only discard it'), { card_name });
                } else if (this.game.isOffRecipe(type)) {
                    this.bga.statusBar.setTitle(_('${card_name} is not in your recipe. Take it or discard it?'), { card_name });
                } else {
                    this.bga.statusBar.setTitle(_('Take ${card_name} into your borscht, or discard it?'), { card_name });
                }
                this.bga.statusBar.addActionButton(_('Take'), () => play(true), { disabled: ownTypes.includes(type) });
                this.bga.statusBar.addActionButton(_('Discard'), () => play(false));
            },
        );
    }

    /**
     * Black Pepper: one ingredient of every rival who has any.
     *
     * @param {number} cardId
     */
    chooseBlackPepperTargets(cardId) {
        const borschts = this.game.getRivalTables().map(table => table.getCards()).filter(cards => cards.length > 0);
        this.chooseTargets(
            borschts.flat(),
            (selected, card) => {
                borschts.find(cards => cards.includes(card)).forEach(other => selected.delete(other));
                selected.add(card);
            },
            selected => {
                this.bga.statusBar.setTitle(_('${you} must select 1 ingredient in each rival\'s borscht'));
                this.bga.statusBar.addActionButton(
                    _('Discard selected cards (${n}/${count})').replace('${n}', `${selected.size}`).replace('${count}', `${borschts.length}`),
                    () => this.bga.actions.performAction('actPlayBlackPepperOnBorschts', { cardId, targetCardIds: joinCardIds(selected) }),
                    { disabled: selected.size !== borschts.length },
                );
            },
        );
    }

    /**
     * Ginger: Market cards to take for free.
     *
     * @param {number} cardId
     */
    chooseGingerCards(cardId) {
        const market = getCards('bo-market');
        const count = Math.min(GINGER_CARDS, market.length);
        this.chooseTargets(
            market,
            (selected, card) => {
                if (selected.size < count) {
                    selected.add(card);
                }
            },
            selected => {
                this.bga.statusBar.setTitle(_('${you} must select ${count} Market card(s) to take'), { count });
                this.bga.statusBar.addActionButton(
                    _('Take selected cards (${n}/${count})').replace('${n}', `${selected.size}`).replace('${count}', `${count}`),
                    () => this.bga.actions.performAction('actPlayGinger', { cardId, marketCardIds: joinCardIds(selected) }),
                    { disabled: selected.size !== count },
                );
            },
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

/** After Paprika, the active player may exchange once with the new Market. */
class PaprikaExchange extends PlayerTurn {
    /** Nothing selected: the exchange is optional. */
    showMainChoices() {
        this.bga.statusBar.setTitle(_('${you} may exchange with the Market'));
        if (this.turnArgs.canReplaceMarket) {
            this.bga.statusBar.addActionButton(
                _('Replace the Market again'),
                () => this.bga.actions.performAction('actReplaceMarket'),
                { color: 'secondary' },
            );
        }
        this.bga.statusBar.addActionButton(_('End turn'), () => this.bga.actions.performAction('actSkipExchange'));
    }

    /** Only hand cards selected: they can only be exchanged. */
    showHandSelection() {
        this.bga.statusBar.setTitle(this.selectedHand.size > 1
            ? _('Select 1 Market card to take for these cards')
            : _('Select Market cards to take for this card'));
    }
}

/** Players affected by a pepper accept it or cancel it with Sour Cream. */
class ReactToPepper {
    /**
     * @param {Game} game
     * @param {Bga} bga
     */
    constructor(game, bga) {
        this.game = game;
        this.bga = bga;
    }

    /**
     * Mark the threatened ingredients for everyone.
     *
     * @param {{ effect: string, targetCardIds: number[], sourCreamId?: number|null }} args
     * @param {boolean} isCurrentPlayerActive
     */
    onEnteringState(args, isCurrentPlayerActive) {
        args.targetCardIds.forEach(id => {
            this.game.ingredients.findCard(document.getElementById('bo-player-tables'), id)?.classList.add('bo-targeted');
        });
        this.onPlayerActivationChange(args, isCurrentPlayerActive);
    }

    /**
     * Offer the answers while this player still has to choose.
     *
     * @param {{ effect: string, targetCardIds: number[], sourCreamId?: number|null }} args
     * @param {boolean} isCurrentPlayerActive
     */
    onPlayerActivationChange(args, isCurrentPlayerActive) {
        if (!isCurrentPlayerActive) {
            return;
        }

        this.bga.statusBar.removeActionButtons();
        const target = this.game.getMyTable().getCards().find(card => args.targetCardIds.includes(Number(card.dataset.cardId)));
        const card_name = target ? this.game.ingredients.getName(Number(target.dataset.type)) : '';
        switch (args.effect) {
            case 'take':
                this.bga.statusBar.setTitle(_('Pepper: ${card_name} will be taken from your borscht'), { card_name });
                break;
            case 'discard':
                this.bga.statusBar.setTitle(_('Pepper: ${card_name} will be discarded from your borscht'), { card_name });
                break;
            case 'takeFromHand':
                this.bga.statusBar.setTitle(_('Pepper: a random card will be taken from your hand'));
                break;
        }
        this.bga.statusBar.addActionButton(
            _('Cancel it with Sour Cream'),
            () => this.bga.actions.performAction('actCancelPepper'),
            { disabled: !args.sourCreamId },
        );
        this.bga.statusBar.addActionButton(
            _('Accept'),
            () => this.bga.actions.performAction('actAcceptPepper'),
            { color: 'secondary' },
        );
    }

    /** Remove the marks. */
    onLeavingState() {
        document.querySelectorAll('.bo-targeted').forEach(card => card.classList.remove('bo-targeted'));
    }
}

/** Base of the states where the active player privately chooses from cards shown in the offer zone. */
class ChooseFromOffer {
    /**
     * @param {Game} game
     * @param {Bga} bga
     */
    constructor(game, bga) {
        this.game = game;
        this.bga = bga;
    }

    /**
     * @param {{ cards?: CardData[], count?: number }} args
     * @param {boolean} isCurrentPlayerActive
     */
    onEnteringState(args, isCurrentPlayerActive) {
        if (!isCurrentPlayerActive) {
            return;
        }

        this.stateArgs = args;
        /** @type {Set<HTMLElement>} in click order */
        this.selected = new Set();
        const offer = document.getElementById('bo-offer');
        this.game.ingredients.clear(offer);
        this.game.ingredients.addCards(offer, args.cards);
        this.cards = getCards('bo-offer');
        this.release = makeSelectable(this.cards, card => {
            this.select(card);
            this.update();
        });
        this.update();
    }

    /** Remove the offer. */
    onLeavingState() {
        this.release?.();
        this.release = null;
        this.game.ingredients.clear(document.getElementById('bo-offer'));
    }

    /** Show the selection and its commands. */
    update() {
        this.cards.forEach(card => setSelected(card, this.selected.has(card)));
        this.bga.statusBar.removeActionButtons();
        this.showChoices();
    }
}

/** After Cinnamon: one card of the discard pile, or the Cinnamon back. */
class ChooseFromDiscard extends ChooseFromOffer {
    /**
     * Keep a single card selected.
     *
     * @param {HTMLElement} card
     */
    select(card) {
        this.selected = new Set([card]);
    }

    /** Take the selected card, or take the Cinnamon back. */
    showChoices() {
        const [card] = this.selected;
        if (card) {
            this.bga.statusBar.addActionButton(
                _('Take ${card_name}').replace('${card_name}', this.game.ingredients.getName(Number(card.dataset.type))),
                () => this.bga.actions.performAction('actTakeFromDiscard', { cardId: Number(card.dataset.cardId) }),
            );
        }
        this.bga.statusBar.addActionButton(
            _('Take Cinnamon back and end turn'),
            () => this.bga.actions.performAction('actReturnCinnamon'),
            { color: 'secondary' },
        );
    }
}

/** After Olive Oil: first the cards to take, then the order of the others. Badges show both. */
class ChooseFromDeck extends ChooseFromOffer {
    /**
     * Add a card at the end of the sequence, or remove it.
     *
     * @param {HTMLElement} card
     */
    select(card) {
        if (!this.selected.delete(card)) {
            this.selected.add(card);
        }
    }

    /** Explain the next click, number the cards, and offer to confirm once every card has a place. */
    showChoices() {
        const { count } = this.stateArgs;
        const order = [...this.selected];
        // A single card left over has only one possible place.
        const rest = this.cards.filter(card => !this.selected.has(card));
        const complete = order.length >= count && rest.length <= 1;
        const sequence = complete ? [...order, ...rest] : order;

        this.cards.forEach(card => {
            const index = sequence.indexOf(card);
            card.querySelector('.bo-badge')?.remove();
            if (index >= 0) {
                card.append(el('span', 'bo-badge', index < count ? _('Take') : `${_('Deck')} ${index - count + 1}`));
            }
        });

        if (order.length < count) {
            this.bga.statusBar.setTitle(_('${you} must select ${count} card(s) to take'), { count });
        } else if (!complete) {
            this.bga.statusBar.setTitle(_('${you} must select the other cards in the order they will be drawn'));
        } else {
            this.bga.statusBar.setTitle(_('Take these cards and return the others in this order?'));
            this.bga.statusBar.addActionButton(_('Confirm'), () => {
                const returned = sequence.slice(count);
                this.bga.actions.performAction('actTakeFromDeck', {
                    takenCardIds: joinCardIds(new Set(sequence.slice(0, count))),
                    ...(returned.length > 0 && { returnedCardIds: joinCardIds(new Set(returned)) }),
                });
            });
        }
        if (order.length > 0) {
            this.bga.statusBar.addActionButton(_('Start over'), () => {
                this.selected.clear();
                this.update();
            }, { color: 'alert' });
        }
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

        const cards = getCards(this.zoneId);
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
        this.bga.states.register('ReactToPepper', new ReactToPepper(this, bga));
        this.bga.states.register('ChooseFromDiscard', new ChooseFromDiscard(this, bga));
        this.bga.states.register('ChooseFromDeck', new ChooseFromDeck(this, bga));
        this.bga.states.register('PaprikaExchange', new PaprikaExchange(this, bga));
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
        this.bga.images.dontPreloadImages(UNUSED_IMAGES);
        this.ingredients = new IngredientCardManager(gamedatas.ingredientTypes, this);
        this.recipes = new RecipeCardManager(gamedatas.recipeTypes, this.ingredients);

        this.bga.gameArea.getElement().insertAdjacentHTML('beforeend', `
            <div id="bo-table">
                <section id="bo-scores" class="bo-zone" hidden></section>
                <div id="bo-final-round" class="bo-zone" hidden></div>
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
        this.bga.gameui.addTooltip('bo-deck', _('Ingredient deck'), '');

        /** @type {{ [playerId: number]: PlayerTable }} */
        this.playerTables = {};
        this.ingredients.addCards(document.getElementById('bo-market'), gamedatas.market);
        this.ingredients.updatePiles(gamedatas.piles);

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

        this.showFinalRound();
        this.showScores();
        this.setupNotifications();
    }

    /** During the final round, say who finished and what that means. Does nothing before it, or after scoring. */
    showFinalRound() {
        const { finisherId, scores, players } = this.gamedatas;
        const banner = document.getElementById('bo-final-round');
        banner.hidden = !finisherId || Boolean(scores);
        if (!finisherId) {
            return;
        }
        document.getElementById(`bo-finished-${finisherId}`).hidden = false;
        banner.textContent = _('Final round: ${player_name} has cooked their borscht and is safe from peppers. Every other player takes 1 last turn.')
            .replace('${player_name}', () => players[finisherId].name);
    }

    /** After the end of the game, show the score of every player line by line. */
    showScores() {
        const { scores, playerorder } = this.gamedatas;
        if (!scores) {
            return;
        }

        const playerIds = playerorder.map(Number);
        const table = el('table', 'bo-score-table');
        /**
         * @param {string} label
         * @param {(playerId: number) => string|number} getValue
         * @param {string} [className]
         */
        const addRow = (label, getValue, className = '') => {
            const row = el('tr', className);
            const values = playerIds.map(playerId => el('td', '', getValue(playerId)));
            row.append(el('th', '', label), ...values);
            table.append(row);
            return values;
        };

        addRow('', id => this.gamedatas.players[id].name, 'bo-score-players')
            .forEach((cell, i) => { cell.style.color = `#${this.gamedatas.players[playerIds[i]].color}`; });
        const recipes = addRow(_('Recipe'), id => _(this.gamedatas.recipeTypes[scores[id].recipeCard.type].name), 'bo-score-recipes');
        addRow(_('Recipe ingredients'), id => scores[id].recipe);
        addRow(_('Additional ingredients'), id => scores[id].additional);
        addRow(_('Not in the recipe'), id => scores[id].offRecipe);
        addRow(_('Doneness bonus'), id => scores[id].doneness);
        addRow(_('Total'), id => scores[id].total, 'bo-score-total');
        addRow(_('Tie-break: total cost'), id => scores[id].cost, 'bo-score-tie');
        addRow(_('Tie-break: number of ingredients'), id => scores[id].count, 'bo-score-tie');

        const zone = document.getElementById('bo-scores');
        zone.replaceChildren(el('h3', 'bo-zone-title', _('Final scores')), table);
        zone.hidden = false;
        recipes.forEach((cell, i) => {
            assignId(cell);
            this.recipes.updateTooltip(cell, scores[playerIds[i]].recipeCard);
        });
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

        const finished = el('span', 'bo-panel-item bo-finished', `★ ${_('Borscht cooked')}`);
        finished.id = `bo-finished-${player.id}`;
        finished.hidden = true;
        row.append(finished);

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
            const cooked = this.getMyTable().getTypes();
            this.ingredients.clear(zone);
            const card = this.recipes.createCard(recipe, cooked);
            zone.append(card);
            this.recipes.updateTooltip(card, recipe);
            this.ingredients.updateTooltips();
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

    /** The viewer's own table. Not available to spectators. */
    getMyTable() {
        return this.playerTables[Number(this.bga.players.getCurrentPlayer().id)];
    }

    /** Tables of the players whom the viewer can affect with peppers: not the first to finish. */
    getRivalTables() {
        return Object.values(this.playerTables)
            .filter(({ player }) => !this.isMe(player.id) && player.id !== this.gamedatas.finisherId);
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
     * The first complete borscht starts the final round.
     *
     * @param {{ player_id: number }} args
     */
    async notif_borschtFinished({ player_id }) {
        this.gamedatas.finisherId = player_id;
        this.showFinalRound();
    }

    /**
     * The game is over: recipes and scores become public.
     *
     * @param {{ scores: { [playerId: number]: FinalScore } }} args
     */
    async notif_finalScores({ scores }) {
        this.gamedatas.scores = scores;
        this.showFinalRound();
        this.showScores();
    }

    /**
     * An ingredient moved from a hand to that player's borscht.
     *
     * @param {{ player_id: number, card: CardData, handCount: number }} args
     */
    async notif_ingredientAdded({ player_id, card, handCount }) {
        if (this.isMe(player_id)) {
            this.ingredients.removeCards(document.getElementById('bo-hand'), [card]);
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
        this.ingredients.clear(zone);
        this.ingredients.addCards(zone, market);
        this.ingredients.updatePiles(piles);
    }

    /**
     * Ginger: Market cards moved to a hand.
     *
     * @param {{ player_id: number, cards: CardData[], handCount: number }} args
     */
    async notif_marketCardsTaken({ player_id, cards, handCount }) {
        this.ingredients.removeCards(document.getElementById('bo-market'), cards);
        if (this.isMe(player_id)) {
            this.ingredients.addCards(document.getElementById('bo-hand'), cards);
        }
        this.handCounters[player_id].toValue(handCount);
    }

    /**
     * Cinnamon came back from the discard pile.
     *
     * @param {{ player_id: number, card: CardData, handCount: number, piles: Piles }} args
     */
    async notif_cardReturned({ player_id, card, handCount, piles }) {
        if (this.isMe(player_id)) {
            this.ingredients.addCards(document.getElementById('bo-hand'), [card]);
        }
        this.handCounters[player_id].toValue(handCount);
        this.ingredients.updatePiles(piles);
    }

    /**
     * Private: cards the viewer just lost to a rival.
     *
     * @param {{ cards: CardData[] }} args
     */
    async notif_cardsLost({ cards }) {
        this.ingredients.removeCards(document.getElementById('bo-hand'), cards);
    }

    /**
     * Public part of a card taken from a hand: counts only.
     *
     * @param {{ player_id: number, owner_id: number, handCount: number, ownerHandCount: number }} args
     */
    async notif_handCardTaken({ player_id, owner_id, handCount, ownerHandCount }) {
        this.handCounters[player_id].toValue(handCount);
        this.handCounters[owner_id].toValue(ownerHandCount);
    }

    /**
     * An ingredient moved from one borscht to another.
     *
     * @param {{ player_id: number, owner_id: number, card: CardData }} args
     */
    async notif_borschtCardTaken({ player_id, owner_id, card }) {
        this.ingredients.removeCards(this.playerTables[owner_id].borscht, [card]);
        this.ingredients.addCards(this.playerTables[player_id].borscht, [card]);
        this.updateMyRecipe();
    }

    /**
     * An ingredient left a borscht for the discard pile.
     *
     * @param {{ owner_id: number, card: CardData, piles: Piles }} args
     */
    async notif_borschtCardDiscarded({ owner_id, card, piles }) {
        this.ingredients.removeCards(this.playerTables[owner_id].borscht, [card]);
        this.ingredients.updatePiles(piles);
        this.updateMyRecipe();
    }
}
