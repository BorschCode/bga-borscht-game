<?php

declare(strict_types=1);

namespace Bga\Games\borscht\States;

use Bga\GameFramework\States\GameState;
use Bga\GameFramework\States\PossibleAction;
use Bga\GameFramework\StateType;
use Bga\GameFramework\UserException;
use Bga\Games\borscht\Cards\RecipeCard;
use Bga\Games\borscht\Game;

/**
 * Setup choice: all players simultaneously keep one of their three recipes.
 */
class ChooseRecipe extends GameState
{
    /** Declare the state. */
    public function __construct(protected Game $game)
    {
        parent::__construct(
            $game,
            id: 10,
            type: StateType::MULTIPLE_ACTIVE_PLAYER,
            description: clienttranslate('Other players are choosing a recipe'),
            descriptionMyTurn: clienttranslate('${you} must choose a recipe to cook'),
        );
    }

    /** Offer each player their own recipes, privately. */
    public function getArgs(): array
    {
        $private = [];
        foreach (array_keys($this->game->loadPlayersBasicInfos()) as $playerId) {
            $private[$playerId] = [
                'recipes' => array_map(
                    static fn (RecipeCard $recipe): array => $recipe->toClient(),
                    $this->game->recipes->getOffer((int)$playerId),
                ),
            ];
        }

        return ['_private' => $private];
    }

    /** Let everyone choose at the same time. */
    public function onEnteringState(): void
    {
        $this->gamestate->setAllPlayersMultiactive();
    }

    /** Keep the given recipe and wait for the other players. */
    #[PossibleAction]
    public function actChooseRecipe(int $recipeId, int $currentPlayerId): void
    {
        $recipe = array_find(
            $this->game->recipes->getOffer($currentPlayerId),
            static fn (RecipeCard $offered): bool => $offered->id === $recipeId,
        );
        if ($recipe === null) {
            throw new UserException(clienttranslate('This recipe is not available to you'));
        }

        $this->game->recipes->choose($recipe, $currentPlayerId);

        $this->bga->notify->player($currentPlayerId, 'recipeChosen', '', ['recipe' => $recipe->toClient()]);
        $this->bga->notify->all('recipeReady', clienttranslate('${player_name} has chosen a recipe'), [
            'player_id' => $currentPlayerId,
        ]);

        $this->gamestate->setPlayerNonMultiactive($currentPlayerId, PlayerTurn::class);
    }

    /** Choose a random recipe for a player who left. */
    public function zombie(int $playerId): void
    {
        $recipeIds = array_map(
            static fn (RecipeCard $recipe): int => $recipe->id,
            $this->game->recipes->getOffer($playerId),
        );
        $this->actChooseRecipe($this->getRandomZombieChoice($recipeIds), $playerId);
    }
}
