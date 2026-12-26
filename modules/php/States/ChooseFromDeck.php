<?php

declare(strict_types=1);

namespace Bga\Games\borscht\States;

use Bga\GameFramework\Actions\Types\IntArrayParam;
use Bga\GameFramework\States\GameState;
use Bga\GameFramework\States\PossibleAction;
use Bga\GameFramework\StateType;
use Bga\GameFramework\UserException;
use Bga\Games\borscht\Cards\IngredientCard;
use Bga\Games\borscht\Cards\IngredientCardManager;
use Bga\Games\borscht\Game;

/**
 * After Olive Oil, the active player keeps some of the top deck cards and orders the others.
 */
class ChooseFromDeck extends GameState
{
    /** Declare the state. */
    public function __construct(protected Game $game)
    {
        parent::__construct(
            $game,
            id: 43,
            type: StateType::ACTIVE_PLAYER,
            description: clienttranslate('${actplayer} is looking at the top cards of the deck'),
            descriptionMyTurn: clienttranslate('${you} must take ${count} card(s)'),
        );
    }

    /** The cards, for the active player only, and how many to take. */
    public function getArgs(int $activePlayerId): array
    {
        $cards = $this->game->ingredients->getLookedAt();

        return [
            'count' => $this->countToTake(),
            '_private' => [$activePlayerId => ['cards' => IngredientCardManager::toClient($cards)]],
        ];
    }

    /**
     * Take cards into hand and put the others back on the deck.
     *
     * @param int[] $takenCardIds
     * @param int[]|null $returnedCardIds all the other cards, the new top card first; null when there are none
     */
    #[PossibleAction]
    public function actTakeFromDeck(
        #[IntArrayParam] array $takenCardIds,
        #[IntArrayParam] ?array $returnedCardIds,
        int $activePlayerId,
    ): string {
        $manager = $this->game->ingredients;
        $returnedCardIds ??= [];
        $cards = array_column($manager->getLookedAt(), null, 'id');
        $chosenIds = [...$takenCardIds, ...$returnedCardIds];
        if (
            count($takenCardIds) !== $this->countToTake()
            || count($chosenIds) !== count($cards)
            || array_diff(array_keys($cards), $chosenIds) !== []
        ) {
            throw new UserException(clienttranslate('Select the cards to take, then the order of all the others'));
        }

        $taken = array_map(static fn (int $id): IngredientCard => $cards[$id], array_values($takenCardIds));
        $manager->returnToDeck(array_map(static fn (int $id): IngredientCard => $cards[$id], array_values($returnedCardIds)));
        $manager->takeIntoHand($taken, $activePlayerId);
        $this->game->notifySecretDraw($taken, $activePlayerId, clienttranslate('${player_name} takes ${count} card(s) and returns the others to the deck'));

        return $this->game->endAction($activePlayerId);
    }

    /** Take and return cards at random for a player who left. */
    public function zombie(int $playerId): string
    {
        $cardIds = array_map(static fn (IngredientCard $card): int => $card->id, $this->game->ingredients->getLookedAt());
        $chosen = [];
        while ($cardIds !== []) {
            $cardId = $this->getRandomZombieChoice($cardIds);
            $chosen[] = $cardId;
            $cardIds = array_values(array_diff($cardIds, [$cardId]));
        }
        $count = $this->countToTake();

        return $this->actTakeFromDeck(array_slice($chosen, 0, $count), array_slice($chosen, $count), $playerId);
    }

    /** Number of cards to take, lower than usual only when cards run out. */
    private function countToTake(): int
    {
        return min(IngredientCardManager::OLIVE_OIL_KEPT, count($this->game->ingredients->getLookedAt()));
    }
}
