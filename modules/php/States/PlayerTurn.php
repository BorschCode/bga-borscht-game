<?php

declare(strict_types=1);

namespace Bga\Games\borscht\States;

use Bga\GameFramework\States\GameState;
use Bga\GameFramework\States\PossibleAction;
use Bga\GameFramework\StateType;
use Bga\GameFramework\UserException;
use Bga\Games\borscht\Cards\IngredientCard;
use Bga\Games\borscht\Cards\IngredientCardManager;
use Bga\Games\borscht\Game;
use Bga\Games\borscht\Material;

/**
 * The active player performs exactly one action.
 */
class PlayerTurn extends GameState
{
    /** Declare the state. */
    public function __construct(protected Game $game)
    {
        parent::__construct(
            $game,
            id: 20,
            type: StateType::ACTIVE_PLAYER,
            description: clienttranslate('${actplayer} must take an action'),
            descriptionMyTurn: clienttranslate('${you} must add an ingredient or take cards'),
        );
    }

    /** Legal choices. Addable cards reveal hand contents, so only the active player receives them. */
    public function getArgs(int $activePlayerId): array
    {
        return [
            'canDraw' => $this->game->ingredients->canDraw(),
            '_private' => [
                $activePlayerId => [
                    'addableCardIds' => array_map(
                        static fn (IngredientCard $card): int => $card->id,
                        $this->game->ingredients->getAddableCards($activePlayerId),
                    ),
                ],
            ],
        ];
    }

    /** Add one ingredient from hand to the player's own borscht. */
    #[PossibleAction]
    public function actAddIngredient(int $cardId, int $activePlayerId): string
    {
        $card = array_find(
            $this->game->ingredients->getAddableCards($activePlayerId),
            static fn (IngredientCard $addable): bool => $addable->id === $cardId,
        );
        if ($card === null) {
            throw new UserException(clienttranslate('You cannot add this card to your borscht'));
        }

        $this->game->ingredients->addToBorscht($card, $activePlayerId);

        $this->bga->notify->all('ingredientAdded', clienttranslate('${player_name} adds ${card_name} to their borscht'), [
            'player_id' => $activePlayerId,
            'card' => $card->toClient(),
            'card_name' => Material::ingredients()[$card->type]['name'],
            'i18n' => ['card_name'],
            'handCount' => $this->game->ingredients->countHand($activePlayerId),
        ]);

        return $this->endAction($activePlayerId);
    }

    /** Take the top cards of the ingredient deck. */
    #[PossibleAction]
    public function actDraw(int $activePlayerId): string
    {
        if (!$this->game->ingredients->canDraw()) {
            throw new UserException(clienttranslate('There are no cards left to take'));
        }

        $cards = $this->game->ingredients->draw($activePlayerId);

        $this->bga->notify->player($activePlayerId, 'cardsReceived', '', [
            'cards' => IngredientCardManager::toClient($cards),
        ]);
        $this->bga->notify->all('cardsDrawn', clienttranslate('${player_name} takes ${count} card(s) from the deck'), [
            'player_id' => $activePlayerId,
            'count' => count($cards),
            'handCount' => $this->game->ingredients->countHand($activePlayerId),
            'piles' => $this->game->ingredients->getPiles(),
        ]);

        return $this->endAction($activePlayerId);
    }

    /** Play a random legal action for a player who left. */
    public function zombie(int $playerId): string
    {
        $choices = array_map(
            static fn (IngredientCard $card): int => $card->id,
            $this->game->ingredients->getAddableCards($playerId),
        );
        if ($this->game->ingredients->canDraw()) {
            $choices[] = 0; // 0 stands for drawing; card IDs start at 1
        }
        if ($choices === []) {
            return NextPlayer::class;
        }

        $choice = $this->getRandomZombieChoice($choices);

        return $choice === 0 ? $this->actDraw($playerId) : $this->actAddIngredient($choice, $playerId);
    }

    /** Next state once the action is resolved: surplus cards are discarded before the turn passes. */
    private function endAction(int $playerId): string
    {
        return $this->game->ingredients->countSurplus($playerId) > 0 ? DiscardSurplus::class : NextPlayer::class;
    }
}
