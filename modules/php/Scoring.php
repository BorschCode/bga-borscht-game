<?php

declare(strict_types=1);

namespace Bga\Games\borscht;

/**
 * Value of a borscht for a recipe, from ingredient type IDs only. See RULES.md, end of the game and scoring.
 */
class Scoring
{
    /**
     * Points of a borscht. "offRecipe" is zero or negative.
     *
     * @param int[] $types ingredient types in the borscht
     * @return array{recipe: int, additional: int, offRecipe: int, doneness: int, total: int}
     */
    public static function score(int $recipeType, array $types): array
    {
        $recipe = Material::recipes()[$recipeType];
        $score = ['recipe' => 0, 'additional' => 0, 'offRecipe' => 0, 'doneness' => 0];
        foreach ($types as $type) {
            $definition = Material::ingredients()[$type];
            $vp = $definition['vp'] ?? 0;
            if (in_array($type, $recipe['ingredients'], true)) {
                $score['recipe'] += $vp;
            } elseif ($definition['type'] === Material::TYPE_ADDITIONAL) {
                $score['additional'] += $vp;
            } else {
                $score['offRecipe'] -= $vp;
            }
        }

        $cooked = self::countCooked($recipeType, $types);
        foreach ($recipe['doneness'] as $level) {
            if ($cooked >= $level['ingredients']) {
                $score['doneness'] = max($score['doneness'], $level['vp']);
            }
        }

        return $score + ['total' => array_sum($score)];
    }

    /**
     * Whether every ingredient of the recipe is in the borscht.
     *
     * @param int[] $types ingredient types in the borscht
     */
    public static function isComplete(int $recipeType, array $types): bool
    {
        return self::countCooked($recipeType, $types) === count(Material::recipes()[$recipeType]['ingredients']);
    }

    /**
     * Number of recipe ingredients in the borscht. Salo stands for one that is missing. The rulebook does not give it
     * the VP of the ingredient it replaces, and none is printed on the card.
     *
     * @param int[] $types ingredient types in the borscht
     */
    private static function countCooked(int $recipeType, array $types): int
    {
        $ingredients = Material::recipes()[$recipeType]['ingredients'];
        $cooked = count(array_intersect($ingredients, $types));

        return min(count($ingredients), $cooked + (in_array(Material::SALO, $types, true) ? 1 : 0));
    }
}
