<?php

declare(strict_types=1);

namespace Bga\Games\borscht\Cards;

use Bga\GameFramework\Components\ItemManager\Item;
use Bga\GameFramework\Components\ItemManager\ItemField;
use Bga\GameFramework\Components\ItemManager\ItemFieldKind;

/**
 * One physical ingredient card.
 */
#[Item('ingredient_card')]
class IngredientCard
{
    #[ItemField(kind: ItemFieldKind::ID)]
    public int $id;

    #[ItemField(kind: ItemFieldKind::LOCATION, locationIndex: 0)]
    public string $location;

    /** Player ID for the hand and borscht locations, null elsewhere. */
    #[ItemField(kind: ItemFieldKind::LOCATION, locationIndex: 1)]
    public ?int $locationArg;

    #[ItemField(kind: ItemFieldKind::ORDER)]
    public int $order;

    /** Ingredient type ID, see Material::ingredients(). */
    #[ItemField]
    public int $type;

    /**
     * Data describing the face of the card. Send it only to players allowed to see that face.
     *
     * @return array{id: int, type: int}
     */
    public function toClient(): array
    {
        return ['id' => $this->id, 'type' => $this->type];
    }
}
