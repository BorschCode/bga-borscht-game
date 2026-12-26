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
 * After Cinnamon, the active player takes a card from the discard pile or takes the Cinnamon back.
 *
 * The Cinnamon itself is the top card of the discard pile during this state.
 */
class ChooseFromDiscard extends GameState
{
    /** Declare the state. */
    public function __construct(protected Game $game)
    {
        parent::__construct(
            $game,
            id: 42,
            type: StateType::ACTIVE_PLAYER,
            description: clienttranslate('${actplayer} is looking through the discard pile'),
            descriptionMyTurn: clienttranslate('${you} must take a card from the discard pile or take Cinnamon back'),
        );
    }

    /** The whole pile, top card first, for the active player only. */
    public function getArgs(int $activePlayerId): array
    {
        return ['_private' => [$activePlayerId => ['cards' => IngredientCardManager::toClient($this->getChoices())]]];
    }

    /** Take one card. The other players only learn that a card was taken. */
    #[PossibleAction]
    public function actTakeFromDiscard(int $cardId, int $activePlayerId): string
    {
        $cards = IngredientCardManager::selectByIds($this->getChoices(), [$cardId]);
        if ($cards === null) {
            throw new UserException(clienttranslate('This card is not in the discard pile'));
        }

        $this->game->ingredients->takeIntoHand($cards, $activePlayerId);
        $this->game->notifySecretDraw($cards, $activePlayerId, clienttranslate('${player_name} takes a card from the discard pile'));

        return $this->game->endAction($activePlayerId);
    }

    /** Take the Cinnamon back instead. It was still the action of this turn. */
    #[PossibleAction]
    public function actReturnCinnamon(int $activePlayerId): string
    {
        $cinnamon = $this->game->ingredients->getDiscard()[0];
        $this->game->ingredients->takeIntoHand([$cinnamon], $activePlayerId);

        $this->bga->notify->all('cardReturned', clienttranslate('${player_name} takes ${card_name} back'), [
            'player_id' => $activePlayerId,
            'card_name' => Material::ingredients()[$cinnamon->type]['name'],
            'i18n' => ['card_name'],
            'card' => $cinnamon->toClient(),
            'handCount' => $this->game->ingredients->countHand($activePlayerId),
            'piles' => $this->game->ingredients->getPiles(),
        ]);

        return $this->game->endAction($activePlayerId);
    }

    /** Take a random card for a player who left. */
    public function zombie(int $playerId): string
    {
        $cardIds = array_map(static fn (IngredientCard $card): int => $card->id, $this->getChoices());

        return $this->actTakeFromDiscard($this->getRandomZombieChoice($cardIds), $playerId);
    }

    /** @return list<IngredientCard> the discard pile below the Cinnamon */
    private function getChoices(): array
    {
        return array_slice($this->game->ingredients->getDiscard(), 1);
    }
}
