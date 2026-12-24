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
            descriptionMyTurn: clienttranslate('${you} must add an ingredient, exchange with the Market or take cards'),
        );
    }

    /** Legal choices. Addable cards reveal hand contents, so only the active player receives them. */
    public function getArgs(int $activePlayerId): array
    {
        return [
            'canDraw' => $this->game->ingredients->canDraw(),
            'canReplaceMarket' => $this->game->ingredients->canReplaceMarket(),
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

    /**
     * Exchange with the Market: one hand card for one or more Market cards, or several hand cards for one.
     * The cards placed must cost at least as much as the cards taken.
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
        $manager = $this->game->ingredients;
        $placed = IngredientCardManager::selectByIds($manager->getHand($activePlayerId), $handCardIds);
        $taken = IngredientCardManager::selectByIds($manager->getMarket(), $marketCardIds);
        if (!$placed || !$taken) {
            throw new UserException(clienttranslate('Select cards from your hand and from the Market'));
        }
        if (count($placed) > 1 && count($taken) > 1) {
            throw new UserException(clienttranslate('Exchange 1 card for several, or several cards for 1'));
        }
        if (IngredientCardManager::totalCost($placed) < IngredientCardManager::totalCost($taken)) {
            throw new UserException(clienttranslate('The cards you place must cost at least as much as the cards you take'));
        }

        $manager->exchange($placed, $taken, $activePlayerId);

        $this->bga->notify->all('cardsExchanged', clienttranslate('${player_name} exchanges ${placed_names} for ${taken_names}'), [
            'player_id' => $activePlayerId,
            'placed_names' => IngredientCardManager::namesForLog($placed),
            'taken_names' => IngredientCardManager::namesForLog($taken),
            'placed' => IngredientCardManager::toClient($placed),
            'taken' => IngredientCardManager::toClient($taken),
            'handCount' => $manager->countHand($activePlayerId),
        ]);

        if ($manager->countMarketSurplus() > 0) {
            return DiscardMarket::class;
        }

        $newCards = $manager->refillMarket();
        if ($newCards !== []) {
            $this->bga->notify->all('marketRefilled', clienttranslate('New on the Market: ${card_names}'), [
                'card_names' => IngredientCardManager::namesForLog($newCards),
                'cards' => IngredientCardManager::toClient($newCards),
                'piles' => $manager->getPiles(),
            ]);
        }

        return $this->endAction($activePlayerId);
    }

    /** Replace the whole Market when it shows enough identical cards. This is free: the turn continues. */
    #[PossibleAction]
    public function actReplaceMarket(int $activePlayerId): string
    {
        if (!$this->game->ingredients->canReplaceMarket()) {
            throw new UserException(clienttranslate('The Market needs 3 identical ingredients to be replaced'));
        }

        $this->game->ingredients->replaceMarket();

        $this->bga->notify->all('marketReplaced', clienttranslate('${player_name} replaces the whole Market'), [
            'player_id' => $activePlayerId,
            'market' => IngredientCardManager::toClient($this->game->ingredients->getMarket()),
            'piles' => $this->game->ingredients->getPiles(),
        ]);

        return self::class;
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
