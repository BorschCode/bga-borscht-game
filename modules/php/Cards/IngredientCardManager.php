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

    public const STARTING_HAND = 5;
    public const MARKET_SIZE = 8;
    public const CARDS_PER_DRAW = 2;
    public const HAND_LIMIT = 8;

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
