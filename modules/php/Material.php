<?php

declare(strict_types=1);

namespace Bga\Games\borscht;

/**
 * Printed card definitions. They mirror docs/recipe-cards.json; tests/run.php checks that both agree.
 */
class Material
{
    public const TYPE_COMMON = 'common';
    public const TYPE_RARE = 'rare';
    public const TYPE_SPECIAL = 'special';
    public const TYPE_ADDITIONAL = 'additional';

    /** Ingredient type IDs of the cards with an effect. */
    public const HOT_PEPPER = 30;
    public const BLACK_PEPPER = 31;
    public const SOUR_CREAM = 32;
    public const GINGER = 33;
    public const CINNAMON = 34;
    public const OLIVE_OIL = 35;
    public const PAPRIKA = 36;
    public const SALO = 37;

    /**
     * Ingredient card definitions keyed by ingredient type ID.
     * "vp" is null when no value is printed on the card.
     * Copies marked "placeholder" are estimates to replace with real counts before release.
     *
     * @return array<int, array{name: string, cost: int, vp: ?int, type: string, copies: int}>
     */
    public static function ingredients(): array
    {
        return [
            1 => ['name' => clienttranslate('Potato'), 'cost' => 1, 'vp' => 0, 'type' => self::TYPE_COMMON, 'copies' => 9],
            2 => ['name' => clienttranslate('Onion'), 'cost' => 1, 'vp' => 1, 'type' => self::TYPE_COMMON, 'copies' => 9],
            3 => ['name' => clienttranslate('Carrot'), 'cost' => 2, 'vp' => 0, 'type' => self::TYPE_COMMON, 'copies' => 9],
            4 => ['name' => clienttranslate('Beetroot'), 'cost' => 2, 'vp' => 1, 'type' => self::TYPE_COMMON, 'copies' => 7],
            5 => ['name' => clienttranslate('White Cabbage'), 'cost' => 1, 'vp' => 1, 'type' => self::TYPE_COMMON, 'copies' => 7],
            6 => ['name' => clienttranslate('Celery Root'), 'cost' => 2, 'vp' => 1, 'type' => self::TYPE_COMMON, 'copies' => 7],
            7 => ['name' => clienttranslate('Tomato Paste'), 'cost' => 2, 'vp' => 1, 'type' => self::TYPE_COMMON, 'copies' => 6],
            8 => ['name' => clienttranslate('Fresh Tomato'), 'cost' => 2, 'vp' => 2, 'type' => self::TYPE_COMMON, 'copies' => 6],
            9 => ['name' => clienttranslate('Pork'), 'cost' => 2, 'vp' => 1, 'type' => self::TYPE_COMMON, 'copies' => 6],
            10 => ['name' => clienttranslate('Bell Pepper'), 'cost' => 2, 'vp' => 2, 'type' => self::TYPE_COMMON, 'copies' => 6],
            11 => ['name' => clienttranslate('Beef'), 'cost' => 3, 'vp' => 2, 'type' => self::TYPE_RARE, 'copies' => 4],
            12 => ['name' => clienttranslate('Flour'), 'cost' => 3, 'vp' => 2, 'type' => self::TYPE_RARE, 'copies' => 4],
            13 => ['name' => clienttranslate('Eggs'), 'cost' => 4, 'vp' => 3, 'type' => self::TYPE_RARE, 'copies' => 4],
            14 => ['name' => clienttranslate('Beans'), 'cost' => 3, 'vp' => 2, 'type' => self::TYPE_RARE, 'copies' => 3],
            15 => ['name' => clienttranslate('Mushrooms'), 'cost' => 3, 'vp' => 2, 'type' => self::TYPE_RARE, 'copies' => 3],
            16 => ['name' => clienttranslate('Sauerkraut'), 'cost' => 3, 'vp' => 2, 'type' => self::TYPE_RARE, 'copies' => 3],
            17 => ['name' => clienttranslate('White Beet'), 'cost' => 5, 'vp' => 4, 'type' => self::TYPE_RARE, 'copies' => 3],
            18 => ['name' => clienttranslate('Fish'), 'cost' => 5, 'vp' => 3, 'type' => self::TYPE_RARE, 'copies' => 3],
            19 => ['name' => clienttranslate('Beetroot Kvass'), 'cost' => 6, 'vp' => 3, 'type' => self::TYPE_RARE, 'copies' => 3],
            20 => ['name' => clienttranslate('Homemade Sausage'), 'cost' => 6, 'vp' => 4, 'type' => self::TYPE_RARE, 'copies' => 2],
            21 => ['name' => clienttranslate('Honey'), 'cost' => 6, 'vp' => 4, 'type' => self::TYPE_RARE, 'copies' => 2],
            22 => ['name' => clienttranslate('Mutton on Bone'), 'cost' => 6, 'vp' => 4, 'type' => self::TYPE_RARE, 'copies' => 2],
            23 => ['name' => clienttranslate('Chicken'), 'cost' => 5, 'vp' => 4, 'type' => self::TYPE_RARE, 'copies' => 2],
            24 => ['name' => clienttranslate('Eggplant'), 'cost' => 4, 'vp' => 2, 'type' => self::TYPE_RARE, 'copies' => 2],
            25 => ['name' => clienttranslate('Pickled Tomato'), 'cost' => 6, 'vp' => 3, 'type' => self::TYPE_RARE, 'copies' => 3],
            26 => ['name' => clienttranslate('Smoked Pear'), 'cost' => 6, 'vp' => 4, 'type' => self::TYPE_RARE, 'copies' => 3],
            27 => ['name' => clienttranslate('Sorrel'), 'cost' => 5, 'vp' => 4, 'type' => self::TYPE_RARE, 'copies' => 2],
            28 => ['name' => clienttranslate('Prunes'), 'cost' => 5, 'vp' => 3, 'type' => self::TYPE_RARE, 'copies' => 3],
            29 => ['name' => clienttranslate('Apple'), 'cost' => 6, 'vp' => 4, 'type' => self::TYPE_RARE, 'copies' => 2],
            30 => ['name' => clienttranslate('Hot Pepper'), 'cost' => 4, 'vp' => null, 'type' => self::TYPE_SPECIAL, 'copies' => 5], // placeholder
            31 => ['name' => clienttranslate('Black Pepper'), 'cost' => 3, 'vp' => null, 'type' => self::TYPE_SPECIAL, 'copies' => 5],
            32 => ['name' => clienttranslate('Sour Cream'), 'cost' => 4, 'vp' => null, 'type' => self::TYPE_SPECIAL, 'copies' => 5],
            33 => ['name' => clienttranslate('Ginger'), 'cost' => 3, 'vp' => null, 'type' => self::TYPE_SPECIAL, 'copies' => 4], // placeholder
            34 => ['name' => clienttranslate('Cinnamon'), 'cost' => 5, 'vp' => null, 'type' => self::TYPE_SPECIAL, 'copies' => 4], // placeholder
            35 => ['name' => clienttranslate('Olive Oil'), 'cost' => 3, 'vp' => null, 'type' => self::TYPE_SPECIAL, 'copies' => 4], // placeholder
            36 => ['name' => clienttranslate('Paprika'), 'cost' => 4, 'vp' => null, 'type' => self::TYPE_SPECIAL, 'copies' => 4], // placeholder
            37 => ['name' => clienttranslate('Vinnytsia Bacon / Salo'), 'cost' => 6, 'vp' => null, 'type' => self::TYPE_ADDITIONAL, 'copies' => 4], // placeholder
            38 => ['name' => clienttranslate('Bay Leaf'), 'cost' => 4, 'vp' => 3, 'type' => self::TYPE_ADDITIONAL, 'copies' => 5], // placeholder
            39 => ['name' => clienttranslate('Salt'), 'cost' => 1, 'vp' => 2, 'type' => self::TYPE_ADDITIONAL, 'copies' => 5], // placeholder
            40 => ['name' => clienttranslate('Garlic'), 'cost' => 5, 'vp' => 4, 'type' => self::TYPE_ADDITIONAL, 'copies' => 5], // placeholder
            41 => ['name' => clienttranslate('Herb Bundle'), 'cost' => 2, 'vp' => 2, 'type' => self::TYPE_ADDITIONAL, 'copies' => 5], // placeholder
            42 => ['name' => clienttranslate('Rye Bread'), 'cost' => 6, 'vp' => 5, 'type' => self::TYPE_ADDITIONAL, 'copies' => 5], // placeholder
        ];
    }

    /**
     * Recipe definitions keyed by recipe type ID. "ingredients" lists ingredient type IDs.
     *
     * @return array<int, array{name: string, doneness: list<array{ingredients: int, vp: int}>, ingredients: list<int>}>
     */
    public static function recipes(): array
    {
        return [
            1 => [
                'name' => clienttranslate('Borscht with smoked pear'),
                'doneness' => [['ingredients' => 5, 'vp' => 4], ['ingredients' => 7, 'vp' => 6], ['ingredients' => 11, 'vp' => 8]],
                'ingredients' => [1, 2, 3, 4, 5, 6, 7, 8, 9, 10, 26],
            ],
            2 => [
                'name' => clienttranslate('Fasting borscht with smoked pear'),
                'doneness' => [['ingredients' => 5, 'vp' => 4], ['ingredients' => 7, 'vp' => 6], ['ingredients' => 10, 'vp' => 8]],
                'ingredients' => [1, 2, 3, 4, 5, 6, 7, 10, 14, 26],
            ],
            3 => [
                'name' => clienttranslate('Borscht with meatballs'),
                'doneness' => [['ingredients' => 4, 'vp' => 3], ['ingredients' => 6, 'vp' => 4], ['ingredients' => 8, 'vp' => 5]],
                'ingredients' => [1, 2, 3, 4, 5, 6, 10, 23],
            ],
            4 => [
                'name' => clienttranslate('Borscht with eggplants'),
                'doneness' => [['ingredients' => 5, 'vp' => 4], ['ingredients' => 7, 'vp' => 6], ['ingredients' => 10, 'vp' => 8]],
                'ingredients' => [1, 2, 3, 4, 5, 7, 8, 9, 14, 24],
            ],
            5 => [
                'name' => clienttranslate('Hutsul borscht'),
                'doneness' => [['ingredients' => 4, 'vp' => 3], ['ingredients' => 5, 'vp' => 5], ['ingredients' => 7, 'vp' => 6]],
                'ingredients' => [1, 2, 3, 11, 17, 19, 20],
            ],
            6 => [
                'name' => clienttranslate('Poltava borscht'),
                'doneness' => [['ingredients' => 5, 'vp' => 4], ['ingredients' => 7, 'vp' => 6], ['ingredients' => 10, 'vp' => 8]],
                'ingredients' => [1, 2, 3, 4, 5, 6, 9, 10, 12, 13],
            ],
            7 => [
                'name' => clienttranslate('Fasting borscht with dumplings and kvass'),
                'doneness' => [['ingredients' => 8, 'vp' => 3], ['ingredients' => 10, 'vp' => 4], ['ingredients' => 12, 'vp' => 6]],
                'ingredients' => [1, 2, 3, 4, 5, 6, 7, 10, 12, 13, 16, 19],
            ],
            8 => [
                'name' => clienttranslate('Donetsk borscht'),
                'doneness' => [['ingredients' => 5, 'vp' => 4], ['ingredients' => 7, 'vp' => 7], ['ingredients' => 10, 'vp' => 9]],
                'ingredients' => [1, 2, 3, 4, 5, 7, 8, 11, 16, 18],
            ],
            9 => [
                'name' => clienttranslate('Crimean Tatar borscht'),
                'doneness' => [['ingredients' => 5, 'vp' => 4], ['ingredients' => 8, 'vp' => 6], ['ingredients' => 10, 'vp' => 8]],
                'ingredients' => [1, 2, 3, 4, 5, 6, 8, 10, 13, 22],
            ],
            10 => [
                'name' => clienttranslate('Zakarpattia borscht-bogratch'),
                'doneness' => [['ingredients' => 5, 'vp' => 3], ['ingredients' => 7, 'vp' => 4], ['ingredients' => 10, 'vp' => 6]],
                'ingredients' => [1, 2, 3, 4, 5, 6, 7, 9, 10, 20],
            ],
            11 => [
                'name' => clienttranslate('Polissia borscht'),
                'doneness' => [['ingredients' => 4, 'vp' => 4], ['ingredients' => 6, 'vp' => 7], ['ingredients' => 8, 'vp' => 8]],
                'ingredients' => [1, 2, 3, 4, 5, 9, 16, 21],
            ],
            12 => [
                'name' => clienttranslate('Fasting borscht with mushroom dumplings'),
                'doneness' => [['ingredients' => 5, 'vp' => 4], ['ingredients' => 7, 'vp' => 6], ['ingredients' => 10, 'vp' => 8]],
                'ingredients' => [1, 2, 3, 4, 5, 6, 12, 13, 14, 15],
            ],
            13 => [
                'name' => clienttranslate('Yellow borscht'),
                'doneness' => [['ingredients' => 7, 'vp' => 6], ['ingredients' => 9, 'vp' => 7], ['ingredients' => 11, 'vp' => 8]],
                'ingredients' => [1, 2, 3, 5, 6, 8, 9, 10, 15, 17, 24],
            ],
            14 => [
                'name' => clienttranslate('Lviv borscht'),
                'doneness' => [['ingredients' => 5, 'vp' => 4], ['ingredients' => 7, 'vp' => 7], ['ingredients' => 10, 'vp' => 9]],
                'ingredients' => [1, 2, 3, 4, 5, 7, 8, 11, 14, 15],
            ],
            15 => [
                'name' => clienttranslate('Ivano-Frankivsk borscht'),
                'doneness' => [['ingredients' => 4, 'vp' => 4], ['ingredients' => 6, 'vp' => 6], ['ingredients' => 8, 'vp' => 7]],
                'ingredients' => [1, 2, 3, 4, 5, 7, 11, 29],
            ],
            16 => [
                'name' => clienttranslate('Odesa borscht'),
                'doneness' => [['ingredients' => 4, 'vp' => 3], ['ingredients' => 6, 'vp' => 5], ['ingredients' => 8, 'vp' => 6]],
                'ingredients' => [1, 2, 3, 5, 8, 17, 18, 25],
            ],
            17 => [
                'name' => clienttranslate('Cherkasy borscht'),
                'doneness' => [['ingredients' => 4, 'vp' => 3], ['ingredients' => 6, 'vp' => 4], ['ingredients' => 9, 'vp' => 6]],
                'ingredients' => [1, 2, 3, 4, 5, 7, 8, 12, 18],
            ],
            18 => [
                'name' => clienttranslate('Green borscht with chicken broth'),
                'doneness' => [['ingredients' => 4, 'vp' => 3], ['ingredients' => 5, 'vp' => 4], ['ingredients' => 7, 'vp' => 7]],
                'ingredients' => [1, 2, 3, 6, 13, 23, 27],
            ],
            19 => [
                'name' => clienttranslate('Classic green borscht'),
                'doneness' => [['ingredients' => 4, 'vp' => 3], ['ingredients' => 5, 'vp' => 4], ['ingredients' => 7, 'vp' => 5]],
                'ingredients' => [1, 2, 3, 6, 9, 13, 27],
            ],
            20 => [
                'name' => clienttranslate('Volyn borscht'),
                'doneness' => [['ingredients' => 5, 'vp' => 4], ['ingredients' => 7, 'vp' => 7], ['ingredients' => 10, 'vp' => 9]],
                'ingredients' => [1, 2, 3, 4, 5, 7, 8, 10, 15, 28],
            ],
            21 => [
                'name' => clienttranslate('Borscht with sour tomatoes and prunes'),
                'doneness' => [['ingredients' => 5, 'vp' => 3], ['ingredients' => 7, 'vp' => 4], ['ingredients' => 9, 'vp' => 7]],
                'ingredients' => [1, 2, 3, 4, 5, 6, 7, 25, 28],
            ],
        ];
    }
}
