<?php

declare(strict_types=1);

namespace Bga\Games\borscht\States;

use Bga\GameFramework\States\GameState;
use Bga\GameFramework\StateType;
use Bga\Games\borscht\Game;
use Bga\Games\borscht\Material;

/**
 * Reveal the recipes, score every borscht and end the game.
 */
class EndScore extends GameState
{
    public const ID = 98;

    /** Framework state that closes the game. */
    private const END_GAME = 99;

    /** Declare the state. */
    public function __construct(protected Game $game)
    {
        parent::__construct(
            $game,
            id: self::ID,
            type: StateType::GAME,
            updateGameProgression: true,
        );
    }

    /** Set absolute scores, so that running this again would change nothing. */
    public function onEnteringState(): int
    {
        $scores = $this->game->getScores();
        $this->bga->notify->all('finalScores', clienttranslate('The recipes are revealed and the borschts are scored'), [
            'scores' => $scores,
        ]);

        foreach ($scores as $playerId => $score) {
            $this->bga->notify->all('playerScored', clienttranslate('${player_name} cooked ${recipe_name}: ${total} VP'), [
                'player_id' => $playerId,
                'recipe_name' => Material::recipes()[$score['recipeCard']['type']]['name'],
                'i18n' => ['recipe_name'],
                'total' => $score['total'],
            ]);
            $this->bga->playerScore->set($playerId, $score['total']);
            // Ties: total cost, then number of ingredients. Keep the factor equal to tie_breaker_split in gameinfos.jsonc.
            $this->bga->playerScoreAux->set($playerId, 100 * $score['cost'] + $score['count']);
        }

        return self::END_GAME;
    }
}
