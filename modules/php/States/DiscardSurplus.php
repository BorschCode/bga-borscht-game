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
 * End of turn: the active player discards down to the hand limit.
 */
class DiscardSurplus extends GameState
{
    /** Declare the state. */
    public function __construct(protected Game $game)
    {
        parent::__construct(
            $game,
            id: 30,
            type: StateType::ACTIVE_PLAYER,
            description: clienttranslate('${actplayer} must discard ${count} card(s)'),
            descriptionMyTurn: clienttranslate('${you} must discard ${count} card(s)'),
        );
    }

    /** Number of cards to discard. Hand sizes are public, so this is too. */
    public function getArgs(int $activePlayerId): array
    {
        return ['count' => $this->game->ingredients->countSurplus($activePlayerId)];
    }

    /**
     * Discard exactly the surplus cards.
     *
     * @param int[] $cardIds
     */
    #[PossibleAction]
    public function actDiscard(#[IntArrayParam] array $cardIds, int $activePlayerId): string
    {
        $cards = array_values(array_filter(
            $this->game->ingredients->getHand($activePlayerId),
            static fn (IngredientCard $card): bool => in_array($card->id, $cardIds, true),
        ));
        $surplus = $this->game->ingredients->countSurplus($activePlayerId);
        if (count($cardIds) !== $surplus || count($cards) !== $surplus) {
            throw new UserException(clienttranslate('Select the exact number of cards to discard'));
        }

        $this->game->ingredients->discard($cards);

        $this->bga->notify->all('cardsDiscarded', clienttranslate('${player_name} discards ${count} card(s)'), [
            'player_id' => $activePlayerId,
            'count' => $surplus,
            'cards' => IngredientCardManager::toClient($cards),
            'handCount' => $this->game->ingredients->countHand($activePlayerId),
            'piles' => $this->game->ingredients->getPiles(),
        ]);

        return NextPlayer::class;
    }

    /** Discard random cards for a player who left. */
    public function zombie(int $playerId): string
    {
        $cardIds = array_map(
            static fn (IngredientCard $card): int => $card->id,
            $this->game->ingredients->getHand($playerId),
        );
        $chosen = [];
        for ($i = $this->game->ingredients->countSurplus($playerId); $i > 0; $i--) {
            $cardId = $this->getRandomZombieChoice($cardIds);
            $chosen[] = $cardId;
            $cardIds = array_values(array_diff($cardIds, [$cardId]));
        }

        return $this->actDiscard($chosen, $playerId);
    }
}
