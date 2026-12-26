<?php

declare(strict_types=1);

namespace Bga\Games\borscht\Cards;

use Bga\GameFramework\Bga;
use Bga\GameFramework\Components\ItemManager\ItemLocation;
use Bga\GameFramework\Components\ItemManager\ItemManager;
use Bga\Games\borscht\Material;

/**
 * Owns every ingredient card: deck, discard pile, Market, hands and borschts.
 */
class IngredientCardManager
{
    public const DECK = 'deck';
    public const DISCARD = 'discard';
    public const MARKET = 'market';
    public const HAND = 'hand';
    public const BORSCHT = 'borscht';
    /** Top deck cards the active player is looking at because of Olive Oil. */
    public const LOOKED_AT = 'lookedAt';

    public const STARTING_HAND = 5;
    public const MARKET_SIZE = 8;
    public const CARDS_PER_DRAW = 2;
    public const HAND_LIMIT = 8;
    /** This many identical Market cards let a player replace the whole Market. */
    public const IDENTICAL_TO_REPLACE = 3;

    /** Market cards taken with Ginger. */
    public const GINGER_CARDS = 2;
    /** Deck cards seen with Olive Oil, and how many of them are kept. */
    public const OLIVE_OIL_SEEN = 5;
    public const OLIVE_OIL_KEPT = 2;

    /** @var ItemManager<IngredientCard> */
    private ItemManager $items;

    /** Register the card locations. The deck refills itself from the discard pile when it runs out. */
    public function __construct(Bga $bga)
    {
        $this->items = $bga->itemManagerFactory->createItemManager(IngredientCard::class, locations: [
            new ItemLocation(self::DECK, autoReshuffleFrom: self::DISCARD),
            new ItemLocation(self::DISCARD),
            new ItemLocation(self::MARKET),
            new ItemLocation(self::HAND),
            new ItemLocation(self::BORSCHT),
            new ItemLocation(self::LOOKED_AT),
        ]);
    }

    /** Create the card table. Call once, at the start of setupNewGame. */
    public function initDb(): void
    {
        $this->items->initDb();
    }

    /**
     * Create and shuffle the deck, deal the starting hands and open the Market.
     *
     * @param int[] $playerIds
     */
    public function setup(array $playerIds): void
    {
        $cards = [];
        foreach (Material::ingredients() as $type => $definition) {
            $cards[] = ['location' => self::DECK, 'type' => $type, 'item_nbr' => $definition['copies']];
        }
        $this->items->createItems($cards);
        $this->items->shuffle(self::DECK);

        foreach ($playerIds as $playerId) {
            $this->items->pickItems(self::STARTING_HAND, self::DECK, [self::HAND, $playerId]);
        }
        $this->items->pickItems(self::MARKET_SIZE, self::DECK, self::MARKET);
    }

    /** @return list<IngredientCard> */
    public function getMarket(): array
    {
        return $this->items->getItemsInLocation(self::MARKET)->values();
    }

    /** @return list<IngredientCard> */
    public function getHand(int $playerId): array
    {
        return $this->items->getItemsInLocation([self::HAND, $playerId])->values();
    }

    /** @return list<IngredientCard> cards in the order they were added */
    public function getBorscht(int $playerId): array
    {
        return $this->items->getItemsInLocation([self::BORSCHT, $playerId])->values();
    }

    /** Number of cards in a player's hand. This count is public. */
    public function countHand(int $playerId): int
    {
        return $this->items->countItemsInLocation([self::HAND, $playerId]);
    }

    /** How many cards the player must discard to respect the hand limit. */
    public function countSurplus(int $playerId): int
    {
        return max(0, $this->countHand($playerId) - self::HAND_LIMIT);
    }

    /**
     * Public view of the deck and the discard pile.
     *
     * @return array{deck: int, discard: int, discardTop: ?array{id: int, type: int}}
     */
    public function getPiles(): array
    {
        return [
            'deck' => $this->items->countItemsInLocation(self::DECK),
            'discard' => $this->items->countItemsInLocation(self::DISCARD),
            'discardTop' => $this->items->getItemOnTop(self::DISCARD)?->toClient(),
        ];
    }

    /** Whether at least one card can be drawn, counting the discard pile that would be reshuffled. */
    public function canDraw(): bool
    {
        return $this->items->countItemsInLocation(self::DECK) + $this->items->countItemsInLocation(self::DISCARD) > 0;
    }

    /**
     * Move the top cards of the deck to a player's hand.
     *
     * @return list<IngredientCard> fewer cards than requested only when deck and discard pile are both empty
     */
    public function draw(int $playerId): array
    {
        return $this->items->pickItems(self::CARDS_PER_DRAW, self::DECK, [self::HAND, $playerId])->values();
    }

    /**
     * Hand cards the player may add to their borscht: anything but special ingredients, and no duplicates.
     *
     * @return list<IngredientCard>
     */
    public function getAddableCards(int $playerId): array
    {
        $definitions = Material::ingredients();
        $present = array_map(static fn (IngredientCard $card): int => $card->type, $this->getBorscht($playerId));

        return array_values(array_filter(
            $this->getHand($playerId),
            static fn (IngredientCard $card): bool => $definitions[$card->type]['type'] !== Material::TYPE_SPECIAL
                && !in_array($card->type, $present, true),
        ));
    }

    /** Move a card, already checked as legal, to the player's borscht. */
    public function addToBorscht(IngredientCard $card, int $playerId): void
    {
        $this->items->moveItem($card, [self::BORSCHT, $playerId]);
    }

    /**
     * Move cards, already checked as legal, to the top of the discard pile.
     *
     * @param list<IngredientCard> $cards
     */
    public function discard(array $cards): void
    {
        $this->items->moveItems($cards, self::DISCARD);
    }

    /**
     * Special ingredients in hand whose effect can be applied now.
     *
     * @param int[] $rivalIds
     * @return list<IngredientCard>
     */
    public function getPlayableCards(int $playerId, array $rivalIds): array
    {
        return array_values(array_filter($this->getHand($playerId), fn (IngredientCard $card): bool => match ($card->type) {
            Material::HOT_PEPPER => $this->getAffectedByBorscht($rivalIds) !== [],
            Material::BLACK_PEPPER => $this->getAffectedByBorscht($rivalIds) !== [] || $this->getAffectedByHand($rivalIds) !== [],
            Material::GINGER => $this->getMarket() !== [],
            Material::CINNAMON => $this->items->countItemsInLocation(self::DISCARD) > 0,
            Material::OLIVE_OIL, Material::PAPRIKA => $this->canDraw(),
            default => false,
        }));
    }

    /**
     * Players with at least one ingredient in their borscht, in the given order.
     *
     * @param int[] $playerIds
     * @return list<int>
     */
    public function getAffectedByBorscht(array $playerIds): array
    {
        return array_values(array_filter($playerIds, fn (int $playerId): bool => $this->getBorscht($playerId) !== []));
    }

    /**
     * Players with at least one card in hand, in the given order.
     *
     * @param int[] $playerIds
     * @return list<int>
     */
    public function getAffectedByHand(array $playerIds): array
    {
        return array_values(array_filter($playerIds, fn (int $playerId): bool => $this->countHand($playerId) > 0));
    }

    /** A Sour Cream card in the player's hand, if any. */
    public function findSourCream(int $playerId): ?IngredientCard
    {
        return array_find($this->getHand($playerId), static fn (IngredientCard $card): bool => $card->type === Material::SOUR_CREAM);
    }

    /**
     * Move cards, already checked as legal, to a player's hand.
     *
     * @param list<IngredientCard> $cards
     */
    public function takeIntoHand(array $cards, int $playerId): void
    {
        $this->items->moveItems($cards, [self::HAND, $playerId]);
    }

    /** @return list<IngredientCard> from the top of the discard pile to the bottom */
    public function getDiscard(): array
    {
        return array_reverse($this->items->getItemsInLocation(self::DISCARD)->values());
    }

    /** Set the top cards of the deck aside for the active player to look at. */
    public function lookAtDeck(): void
    {
        $this->items->pickItems(self::OLIVE_OIL_SEEN, self::DECK, self::LOOKED_AT);
    }

    /** @return list<IngredientCard> cards set aside by lookAtDeck, the former top card first */
    public function getLookedAt(): array
    {
        return $this->items->getItemsInLocation(self::LOOKED_AT)->values();
    }

    /**
     * Put cards back on top of the deck.
     *
     * @param list<IngredientCard> $cards the first one becomes the top card
     */
    public function returnToDeck(array $cards): void
    {
        foreach (array_reverse($cards) as $card) {
            $this->items->moveItem($card, self::DECK);
        }
    }

    /** How many cards must leave the Market to bring it back to its normal size. */
    public function countMarketSurplus(): int
    {
        return max(0, $this->items->countItemsInLocation(self::MARKET) - self::MARKET_SIZE);
    }

    /** Whether enough identical ingredients are on the Market to replace it for free. */
    public function canReplaceMarket(): bool
    {
        $types = array_map(static fn (IngredientCard $card): int => $card->type, $this->getMarket());

        return $types !== [] && max(array_count_values($types)) >= self::IDENTICAL_TO_REPLACE;
    }

    /**
     * Swap cards, already checked as a legal exchange, between a hand and the Market.
     *
     * @param list<IngredientCard> $placed from the player's hand
     * @param list<IngredientCard> $taken from the Market
     */
    public function exchange(array $placed, array $taken, int $playerId): void
    {
        $this->items->moveItems($taken, [self::HAND, $playerId]);
        $this->items->moveItems($placed, self::MARKET);
    }

    /**
     * Fill the Market up to its normal size from the deck.
     *
     * @return list<IngredientCard> the new cards
     */
    public function refillMarket(): array
    {
        $missing = self::MARKET_SIZE - $this->items->countItemsInLocation(self::MARKET);

        return $missing > 0 ? $this->items->pickItems($missing, self::DECK, self::MARKET)->values() : [];
    }

    /** Discard every Market card and lay out new ones. */
    public function replaceMarket(): void
    {
        $this->discard($this->getMarket());
        $this->refillMarket();
    }

    /**
     * Total cost of some cards.
     *
     * @param list<IngredientCard> $cards
     */
    public static function totalCost(array $cards): int
    {
        $definitions = Material::ingredients();

        return array_sum(array_map(static fn (IngredientCard $card): int => $definitions[$card->type]['cost'], $cards));
    }

    /**
     * Pick the cards with the given IDs.
     *
     * @param list<IngredientCard> $cards
     * @param int[] $ids
     * @return list<IngredientCard>|null null when an ID is missing from the cards or repeated
     */
    public static function selectByIds(array $cards, array $ids): ?array
    {
        $selected = array_values(array_filter(
            $cards,
            static fn (IngredientCard $card): bool => in_array($card->id, $ids, true),
        ));

        return count($selected) === count($ids) ? $selected : null;
    }

    /**
     * Card names as a nested log argument, so that each player reads them in their own language.
     *
     * @param list<IngredientCard> $cards
     * @return array{log: string, args: array<string, mixed>}
     */
    public static function namesForLog(array $cards): array
    {
        $definitions = Material::ingredients();
        $args = [];
        foreach ($cards as $i => $card) {
            $args["card$i"] = $definitions[$card->type]['name'];
        }
        $keys = array_keys($args);

        return [
            'log' => implode(', ', array_map(static fn (string $key): string => '${' . $key . '}', $keys)),
            'args' => $args + ['i18n' => $keys],
        ];
    }

    /**
     * Convert cards to client data.
     *
     * @param list<IngredientCard> $cards
     * @return list<array{id: int, type: int}>
     */
    public static function toClient(array $cards): array
    {
        return array_map(static fn (IngredientCard $card): array => $card->toClient(), $cards);
    }
}
