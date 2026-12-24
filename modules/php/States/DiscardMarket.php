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
 * After paying with several cards, the active player discards Market cards down to the Market size.
 */
class DiscardMarket extends GameState
{
    /** Declare the state. */
    public function __construct(protected Game $game)
    {
        parent::__construct(
            $game,
            id: 25,
            type: StateType::ACTIVE_PLAYER,
            description: clienttranslate('${actplayer} must discard ${count} card(s) from the Market'),
            descriptionMyTurn: clienttranslate('${you} must discard ${count} card(s) from the Market'),
        );
    }

    /** Number of Market cards to discard. */
    public function getArgs(): array
    {
        return ['count' => $this->game->ingredients->countMarketSurplus()];
    }

    /**
     * Discard exactly the surplus Market cards. The hand shrank during the exchange, so the turn ends here.
     *
     * @param int[] $cardIds
     */
    #[PossibleAction]
    public function actDiscardMarket(#[IntArrayParam] array $cardIds, int $activePlayerId): string
    {
        $cards = IngredientCardManager::selectByIds($this->game->ingredients->getMarket(), $cardIds);
        if ($cards === null || count($cards) !== $this->game->ingredients->countMarketSurplus()) {
            throw new UserException(clienttranslate('Select the exact number of cards to discard'));
        }

        $this->game->ingredients->discard($cards);

        $this->bga->notify->all('marketDiscarded', clienttranslate('${player_name} discards ${card_names} from the Market'), [
            'player_id' => $activePlayerId,
            'card_names' => IngredientCardManager::namesForLog($cards),
            'cards' => IngredientCardManager::toClient($cards),
            'piles' => $this->game->ingredients->getPiles(),
        ]);

        return NextPlayer::class;
    }

    /** Discard random Market cards for a player who left. */
    public function zombie(int $playerId): string
    {
        $cardIds = array_map(
            static fn (IngredientCard $card): int => $card->id,
            $this->game->ingredients->getMarket(),
        );
        $chosen = [];
        for ($i = $this->game->ingredients->countMarketSurplus(); $i > 0; $i--) {
            $cardId = $this->getRandomZombieChoice($cardIds);
            $chosen[] = $cardId;
            $cardIds = array_values(array_diff($cardIds, [$cardId]));
        }

        return $this->actDiscardMarket($chosen, $playerId);
    }
}
