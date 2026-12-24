<?php

declare(strict_types=1);

namespace Bga\Games\borscht\States;

use Bga\GameFramework\States\GameState;
use Bga\GameFramework\StateType;
use Bga\Games\borscht\Game;

/**
 * Pass the turn clockwise.
 */
class NextPlayer extends GameState
{
    /** Declare the state. */
    public function __construct(protected Game $game)
    {
        parent::__construct(
            $game,
            id: 90,
            type: StateType::GAME,
            updateGameProgression: true,
        );
    }

    /**
     * Give the player who just acted some extra time and activate the next one.
     *
     * TODO: the final round (RULES.md, end of the game) will branch to EndScore here.
     */
    public function onEnteringState(int $activePlayerId): string
    {
        $this->game->giveExtraTime($activePlayerId);
        $this->game->activeNextPlayer();

        return PlayerTurn::class;
    }
}
