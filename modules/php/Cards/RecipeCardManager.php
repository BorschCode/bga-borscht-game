<?php

declare(strict_types=1);

namespace Bga\Games\borscht\Cards;

use Bga\GameFramework\Bga;
use Bga\GameFramework\Components\ItemManager\ItemLocation;
use Bga\GameFramework\Components\ItemManager\ItemManager;
use Bga\Games\borscht\Material;

/**
 * Owns the recipe cards: the three offered to each player, the chosen one, and the unused rest.
 */
class RecipeCardManager
{
    public const DECK = 'deck';
    public const OFFER = 'offer';
    public const CHOSEN = 'chosen';
    public const REMOVED = 'removed';

    public const OFFER_SIZE = 3;

    /** @var ItemManager<RecipeCard> */
    private ItemManager $items;

    /** Register the recipe locations. */
    public function __construct(Bga $bga)
    {
        $this->items = $bga->itemManagerFactory->createItemManager(RecipeCard::class, locations: [
            new ItemLocation(self::DECK),
            new ItemLocation(self::OFFER),
            new ItemLocation(self::CHOSEN),
            new ItemLocation(self::REMOVED),
        ]);
    }

    /** Create the recipe table. Call once, at the start of setupNewGame. */
    public function initDb(): void
    {
        $this->items->initDb();
    }

    /**
     * Create and shuffle the recipes, then offer three to each player.
     *
     * @param int[] $playerIds
     */
    public function setup(array $playerIds): void
    {
        $this->items->createItems(array_map(
            static fn (int $type): array => ['location' => self::DECK, 'type' => $type],
            array_keys(Material::recipes()),
        ));
        $this->items->shuffle(self::DECK);

        foreach ($playerIds as $playerId) {
            $this->items->pickItems(self::OFFER_SIZE, self::DECK, [self::OFFER, $playerId]);
        }
    }

    /** @return list<RecipeCard> recipes the player can still choose from; secret */
    public function getOffer(int $playerId): array
    {
        return $this->items->getItemsInLocation([self::OFFER, $playerId])->values();
    }

    /** The recipe the player chose, or null before the choice; secret. */
    public function getChosen(int $playerId): ?RecipeCard
    {
        return $this->items->getItemOnTop([self::CHOSEN, $playerId]);
    }

    /** Keep a recipe, already checked as offered to the player, and remove the others from the game. */
    public function choose(RecipeCard $recipe, int $playerId): void
    {
        $this->items->moveItem($recipe, [self::CHOSEN, $playerId]);
        $this->items->moveAllItemsInLocation([self::OFFER, $playerId], self::REMOVED);
    }
}
