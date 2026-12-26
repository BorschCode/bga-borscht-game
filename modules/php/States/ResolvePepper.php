<?php

declare(strict_types=1);

namespace Bga\Games\borscht\States;

use Bga\GameFramework\States\GameState;
use Bga\GameFramework\StateType;
use Bga\Games\borscht\Cards\IngredientCard;
use Bga\Games\borscht\Cards\IngredientCardManager;
use Bga\Games\borscht\Game;
use Bga\Games\borscht\PepperEffect;

/**
 * Apply the announced pepper to each affected player, clockwise, unless they cancelled it.
 */
class ResolvePepper extends GameState
{
    /** Declare the state. */
    public function __construct(protected Game $game)
    {
        parent::__construct(
            $game,
            id: 41,
            type: StateType::GAME,
        );
    }

    /** Resolve every target, then finish the turn of the player who played the pepper. */
    public function onEnteringState(int $activePlayerId): string
    {
        $effect = PepperEffect::from($this->bga->globals->get(ReactToPepper::EFFECT));
        $cancelled = $this->bga->globals->get(ReactToPepper::CANCELLED, []);
        foreach ($this->bga->globals->get(ReactToPepper::TARGETS, []) as [$ownerId, $cardId]) {
            if (in_array($ownerId, $cancelled, true)) {
                $this->game->discardFromHand(
                    $this->game->ingredients->findSourCream($ownerId),
                    $ownerId,
                    clienttranslate('${player_name} discards ${card_name} to cancel the pepper'),
                );
            } elseif ($effect === PepperEffect::TAKE_FROM_HAND) {
                $this->takeFromHand($ownerId, $activePlayerId);
            } else {
                $this->removeFromBorscht($ownerId, $cardId, $effect === PepperEffect::TAKE, $activePlayerId);
            }
        }

        return $this->game->endAction($activePlayerId);
    }

    /** Move a random card between two hands. Only the two players see it. */
    private function takeFromHand(int $ownerId, int $takerId): void
    {
        $manager = $this->game->ingredients;
        $hand = $manager->getHand($ownerId);
        $card = $hand[bga_rand(0, count($hand) - 1)];
        $manager->takeIntoHand([$card], $takerId);

        $names = IngredientCardManager::namesForLog([$card]);
        $this->bga->notify->player($takerId, 'cardsReceived', clienttranslate('You take ${card_names} from ${owner_name}'), [
            'card_names' => $names,
            'owner_name' => $this->game->getPlayerNameById($ownerId),
            'cards' => [$card->toClient()],
        ]);
        $this->bga->notify->player($ownerId, 'cardsLost', clienttranslate('${player_name} takes ${card_names} from you'), [
            'player_id' => $takerId,
            'card_names' => $names,
            'cards' => [$card->toClient()],
        ]);
        $this->bga->notify->all('handCardTaken', clienttranslate('${player_name} takes a card from the hand of ${owner_name}'), [
            'player_id' => $takerId,
            'owner_id' => $ownerId,
            'owner_name' => $this->game->getPlayerNameById($ownerId),
            'handCount' => $manager->countHand($takerId),
            'ownerHandCount' => $manager->countHand($ownerId),
        ]);
    }

    /** Discard an ingredient from a borscht, or move it to the borscht of the player who played the pepper. */
    private function removeFromBorscht(int $ownerId, int $cardId, bool $take, int $takerId): void
    {
        $manager = $this->game->ingredients;
        $card = array_find($manager->getBorscht($ownerId), static fn (IngredientCard $own): bool => $own->id === $cardId);
        $args = [
            'player_id' => $take ? $takerId : $ownerId,
            'owner_id' => $ownerId,
            'card' => $card->toClient(),
            'card_names' => IngredientCardManager::namesForLog([$card]),
        ];

        if ($take) {
            $manager->addToBorscht($card, $takerId);
            $this->bga->notify->all('borschtCardTaken', clienttranslate('${player_name} takes ${card_names} into their borscht'), $args);
        } else {
            $manager->discard([$card]);
            $this->bga->notify->all('borschtCardDiscarded', clienttranslate('${player_name} loses ${card_names} from their borscht'), $args + [
                'piles' => $manager->getPiles(),
            ]);
        }
    }
}
