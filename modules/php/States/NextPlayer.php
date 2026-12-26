<?php

declare(strict_types=1);

namespace Bga\Games\borscht\States;

use Bga\GameFramework\States\GameState;
use Bga\GameFramework\StateType;
use Bga\Games\borscht\Game;

/**
 * Pass the turn clockwise, or end the game after the final round.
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
     * Check whether the player who just acted completed their borscht, then activate the next one. The game ends when
     * the turn comes back to the first player who did.
     */
    public function onEnteringState(int $activePlayerId): string
    {
        $this->game->checkFinished($activePlayerId);
        $this->game->giveExtraTime($activePlayerId);
        $this->game->activeNextPlayer();
        if ((int)$this->game->getActivePlayerId() === $this->game->getFinisher()) {
            return EndScore::class;
        }

        return PlayerTurn::class;
    }
}
