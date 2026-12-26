<?php

declare(strict_types=1);

namespace Bga\Games\borscht\States;

use Bga\GameFramework\Actions\Types\IntArrayParam;
use Bga\GameFramework\States\GameState;
use Bga\GameFramework\States\PossibleAction;
use Bga\GameFramework\StateType;
use Bga\GameFramework\UserException;
use Bga\Games\borscht\Game;

/**
 * After Paprika, the active player may exchange once with the new Market.
 */
class PaprikaExchange extends GameState
{
    /** Global: whether the Market was already refreshed again. Reset to false when Paprika is played. */
    public const REFRESHED = 'paprikaRefreshed';

    /** Declare the state. */
    public function __construct(protected Game $game)
    {
        parent::__construct(
            $game,
            id: 44,
            type: StateType::ACTIVE_PLAYER,
            description: clienttranslate('${actplayer} may exchange with the Market'),
            descriptionMyTurn: clienttranslate('${you} may exchange with the Market'),
        );
    }

    /** Whether the single extra refresh is available. */
    public function getArgs(): array
    {
        return ['canReplaceMarket' => $this->canRefresh()];
    }

    /**
     * Exchange following the normal rules. See Game::exchange.
     *
     * @param int[] $handCardIds
     * @param int[] $marketCardIds
     */
    #[PossibleAction]
    public function actExchange(
        #[IntArrayParam] array $handCardIds,
        #[IntArrayParam] array $marketCardIds,
        int $activePlayerId,
    ): string {
        return $this->game->exchange($handCardIds, $marketCardIds, $activePlayerId);
    }

    /** Replace the new Market once more when it shows enough identical cards. */
    #[PossibleAction]
    public function actReplaceMarket(int $activePlayerId): string
    {
        if (!$this->canRefresh()) {
            throw new UserException(clienttranslate('The Market cannot be replaced again'));
        }

        $this->bga->globals->set(self::REFRESHED, true);
        $this->game->ingredients->replaceMarket();
        $this->game->notifyMarketReplaced($activePlayerId);

        return self::class;
    }

    /** End the turn without an exchange. */
    #[PossibleAction]
    public function actSkipExchange(int $activePlayerId): string
    {
        return $this->game->endAction($activePlayerId);
    }

    /** Skip the exchange for a player who left. */
    public function zombie(int $playerId): string
    {
        return $this->actSkipExchange($playerId);
    }

    /** Three identical cards allow one refresh. */
    private function canRefresh(): bool
    {
        return !$this->bga->globals->get(self::REFRESHED, false) && $this->game->ingredients->canReplaceMarket();
    }
}
