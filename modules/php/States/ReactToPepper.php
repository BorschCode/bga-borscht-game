<?php

declare(strict_types=1);

namespace Bga\Games\borscht\States;

use Bga\GameFramework\States\GameState;
use Bga\GameFramework\States\PossibleAction;
use Bga\GameFramework\StateType;
use Bga\GameFramework\UserException;
use Bga\Games\borscht\Game;

/**
 * Players affected by a pepper simultaneously accept it or cancel it with Sour Cream.
 *
 * Everyone with cards is asked, even without Sour Cream: skipping them would reveal their hand. The answers stay
 * secret until ResolvePepper applies them in turn order.
 */
class ReactToPepper extends GameState
{
    /** Global: PepperEffect value. Set when a pepper is played. */
    public const EFFECT = 'pepperEffect';
    /** Global: list of [player ID, card ID] in resolution order; the card ID is 0 for a random hand card. */
    public const TARGETS = 'pepperTargets';
    /** Global, secret: IDs of the players who chose to cancel. Emptied when a pepper is played. */
    public const CANCELLED = 'pepperCancelled';

    /** Declare the state. */
    public function __construct(protected Game $game)
    {
        parent::__construct(
            $game,
            id: 40,
            type: StateType::MULTIPLE_ACTIVE_PLAYER,
            description: clienttranslate('Other players may react to the pepper'),
            descriptionMyTurn: clienttranslate('${you} may react to the pepper'),
        );
    }

    /** The announced effect is public. Whether a player can cancel it is known only to them. */
    public function getArgs(): array
    {
        $targets = $this->bga->globals->get(self::TARGETS, []);
        $private = [];
        foreach ($targets as [$playerId]) {
            $private[$playerId] = ['sourCreamId' => $this->game->ingredients->findSourCream($playerId)?->id];
        }

        return [
            'effect' => $this->bga->globals->get(self::EFFECT),
            'targetCardIds' => array_values(array_filter(array_column($targets, 1))),
            '_private' => $private,
        ];
    }

    /** Ask the affected players who hold cards. */
    public function onEnteringState(): void
    {
        $this->gamestate->setPlayersMultiactive(
            $this->game->ingredients->getAffectedByHand(array_column($this->bga->globals->get(self::TARGETS, []), 0)),
            ResolvePepper::class,
            true,
        );
    }

    /** Discard Sour Cream to cancel the effect. The card leaves the hand once everyone has answered. */
    #[PossibleAction]
    public function actCancelPepper(int $currentPlayerId): void
    {
        $this->checkCanAnswer($currentPlayerId);
        if ($this->game->ingredients->findSourCream($currentPlayerId) === null) {
            throw new UserException(clienttranslate('You have no Sour Cream'));
        }

        $this->bga->globals->set(self::CANCELLED, [...$this->bga->globals->get(self::CANCELLED, []), $currentPlayerId]);
        $this->gamestate->setPlayerNonMultiactive($currentPlayerId, ResolvePepper::class);
    }

    /** Let the effect happen. */
    #[PossibleAction]
    public function actAcceptPepper(int $currentPlayerId): void
    {
        $this->checkCanAnswer($currentPlayerId);
        $this->gamestate->setPlayerNonMultiactive($currentPlayerId, ResolvePepper::class);
    }

    /** Answer at random for a player who left. */
    public function zombie(int $playerId): void
    {
        $canCancel = $this->game->ingredients->findSourCream($playerId) !== null;
        if ($canCancel && $this->getRandomZombieChoice([true, false])) {
            $this->actCancelPepper($playerId);
        } else {
            $this->actAcceptPepper($playerId);
        }
    }

    /** Refuse an answer from a player who is not, or no longer, asked. */
    private function checkCanAnswer(int $playerId): void
    {
        if (!$this->gamestate->isPlayerActive($playerId)) {
            throw new UserException(clienttranslate('You cannot react now'));
        }
    }
}
