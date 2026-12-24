<?php

declare(strict_types=1);

namespace Bga\Games\borscht\Cards;

use Bga\GameFramework\Components\ItemManager\Item;
use Bga\GameFramework\Components\ItemManager\ItemField;
use Bga\GameFramework\Components\ItemManager\ItemFieldKind;

/**
 * One recipe card. Recipes stay secret until final scoring.
 */
#[Item('recipe_card')]
class RecipeCard
{
    #[ItemField(kind: ItemFieldKind::ID)]
    public int $id;

    #[ItemField(kind: ItemFieldKind::LOCATION, locationIndex: 0)]
    public string $location;

    /** Player ID for the offer and chosen locations, null elsewhere. */
    #[ItemField(kind: ItemFieldKind::LOCATION, locationIndex: 1)]
    public ?int $locationArg;

    #[ItemField(kind: ItemFieldKind::ORDER)]
    public int $order;

    /** Recipe type ID, see Material::recipes(). */
    #[ItemField]
    public int $type;

    /**
     * Data describing the face of the card. Send it only to the player who owns the card.
     *
     * @return array{id: int, type: int}
     */
    public function toClient(): array
    {
        return ['id' => $this->id, 'type' => $this->type];
    }
}
