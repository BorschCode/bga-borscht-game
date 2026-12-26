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
use Bga\Games\borscht\PepperEffect;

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
            descriptionMyTurn: clienttranslate('${you} must add or play an ingredient, exchange with the Market or take cards'),
        );
    }

    /** Legal choices. Addable and playable cards reveal hand contents, so only the active player receives them. */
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
                    'playableCardIds' => array_map(
                        static fn (IngredientCard $card): int => $card->id,
                        $this->game->ingredients->getPlayableCards($activePlayerId, $this->game->getRivals($activePlayerId)),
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

        return $this->game->endAction($activePlayerId);
    }

    /** Take the top cards of the ingredient deck. */
    #[PossibleAction]
    public function actDraw(int $activePlayerId): string
    {
        if (!$this->game->ingredients->canDraw()) {
            throw new UserException(clienttranslate('There are no cards left to take'));
        }

        $cards = $this->game->ingredients->draw($activePlayerId);

        $this->game->notifySecretDraw($cards, $activePlayerId, clienttranslate('${player_name} takes ${count} card(s) from the deck'));

        return $this->game->endAction($activePlayerId);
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
        return $this->game->exchange($handCardIds, $marketCardIds, $activePlayerId);
    }

    /** Replace the whole Market when it shows enough identical cards. This is free: the turn continues. */
    #[PossibleAction]
    public function actReplaceMarket(int $activePlayerId): string
    {
        if (!$this->game->ingredients->canReplaceMarket()) {
            throw new UserException(clienttranslate('The Market needs 3 identical ingredients to be replaced'));
        }

        $this->game->ingredients->replaceMarket();

        $this->game->notifyMarketReplaced($activePlayerId);

        return self::class;
    }

    /** Play Hot Pepper on one ingredient of a rival's borscht: take it or make its owner discard it. */
    #[PossibleAction]
    public function actPlayHotPepper(int $cardId, int $targetCardId, bool $take, int $activePlayerId): string
    {
        $card = $this->getPlayableCard($cardId, Material::HOT_PEPPER, $activePlayerId);
        [$target] = $this->selectBorschtCards([$targetCardId], $activePlayerId);
        $ownTypes = array_map(
            static fn (IngredientCard $own): int => $own->type,
            $this->game->ingredients->getBorscht($activePlayerId),
        );
        if ($take && in_array($target->type, $ownTypes, true)) {
            throw new UserException(clienttranslate('This ingredient is already in your borscht'));
        }

        $this->game->discardFromHand(
            $card,
            $activePlayerId,
            $take
                ? clienttranslate('${player_name} plays ${card_name} to take ${target_names} from the borscht of ${target_player_name}')
                : clienttranslate('${player_name} plays ${card_name} to discard ${target_names} from the borscht of ${target_player_name}'),
            [
                'target_names' => IngredientCardManager::namesForLog([$target]),
                'target_player_name' => $this->game->getPlayerNameById($target->locationArg),
            ],
        );

        return $this->startPepper($take ? PepperEffect::TAKE : PepperEffect::DISCARD, [[$target->locationArg, $target->id]]);
    }

    /**
     * Play Black Pepper to discard one ingredient from every rival's borscht.
     *
     * @param int[] $targetCardIds one card for each rival who has any
     */
    #[PossibleAction]
    public function actPlayBlackPepperOnBorschts(int $cardId, #[IntArrayParam] array $targetCardIds, int $activePlayerId): string
    {
        $card = $this->getPlayableCard($cardId, Material::BLACK_PEPPER, $activePlayerId);
        $affected = $this->game->ingredients->getAffectedByBorscht($this->game->getRivals($activePlayerId));
        $cards = $this->selectBorschtCards($targetCardIds, $activePlayerId);
        $owners = array_map(static fn (IngredientCard $target): int => $target->locationArg, $cards);
        if ($cards === [] || $owners !== $affected) {
            throw new UserException(clienttranslate('Select 1 ingredient from the borscht of each rival'));
        }

        $this->game->discardFromHand(
            $card,
            $activePlayerId,
            clienttranslate('${player_name} plays ${card_name} to discard from each borscht: ${target_names}'),
            ['target_names' => IngredientCardManager::namesForLog($cards)],
        );

        return $this->startPepper(PepperEffect::DISCARD, array_map(
            static fn (IngredientCard $target): array => [$target->locationArg, $target->id],
            $cards,
        ));
    }

    /** Play Black Pepper to take one random card from every rival's hand. */
    #[PossibleAction]
    public function actPlayBlackPepperOnHands(int $cardId, int $activePlayerId): string
    {
        $card = $this->getPlayableCard($cardId, Material::BLACK_PEPPER, $activePlayerId);
        $affected = $this->game->ingredients->getAffectedByHand($this->game->getRivals($activePlayerId));
        if ($affected === []) {
            throw new UserException(clienttranslate('Your rivals have no cards in hand'));
        }

        $this->game->discardFromHand(
            $card,
            $activePlayerId,
            clienttranslate('${player_name} plays ${card_name} to take a card from each hand'),
        );

        return $this->startPepper(PepperEffect::TAKE_FROM_HAND, array_map(static fn (int $rivalId): array => [$rivalId, 0], $affected));
    }

    /**
     * Play Ginger to take Market cards for free.
     *
     * @param int[] $marketCardIds
     */
    #[PossibleAction]
    public function actPlayGinger(int $cardId, #[IntArrayParam] array $marketCardIds, int $activePlayerId): string
    {
        $manager = $this->game->ingredients;
        $card = $this->getPlayableCard($cardId, Material::GINGER, $activePlayerId);
        $market = $manager->getMarket();
        $taken = IngredientCardManager::selectByIds($market, $marketCardIds);
        if ($taken === null || count($taken) !== min(IngredientCardManager::GINGER_CARDS, count($market))) {
            throw new UserException(clienttranslate('Select 2 Market cards'));
        }

        $this->game->discardFromHand($card, $activePlayerId, clienttranslate('${player_name} plays ${card_name}'));
        $manager->takeIntoHand($taken, $activePlayerId);
        $this->bga->notify->all('marketCardsTaken', clienttranslate('${player_name} takes ${card_names} from the Market'), [
            'player_id' => $activePlayerId,
            'card_names' => IngredientCardManager::namesForLog($taken),
            'cards' => IngredientCardManager::toClient($taken),
            'handCount' => $manager->countHand($activePlayerId),
        ]);
        $this->game->notifyMarketRefill($manager->refillMarket());

        return $this->game->endAction($activePlayerId);
    }

    /** Play Cinnamon to look through the discard pile. */
    #[PossibleAction]
    public function actPlayCinnamon(int $cardId, int $activePlayerId): string
    {
        $card = $this->getPlayableCard($cardId, Material::CINNAMON, $activePlayerId);
        $this->game->discardFromHand($card, $activePlayerId, clienttranslate('${player_name} plays ${card_name} and looks through the discard pile'));

        return ChooseFromDiscard::class;
    }

    /** Play Olive Oil to look at the top of the deck. */
    #[PossibleAction]
    public function actPlayOliveOil(int $cardId, int $activePlayerId): string
    {
        $card = $this->getPlayableCard($cardId, Material::OLIVE_OIL, $activePlayerId);
        // Look first: if the deck runs out, the discard pile is reshuffled without this card.
        $this->game->ingredients->lookAtDeck();
        $this->game->discardFromHand($card, $activePlayerId, clienttranslate('${player_name} plays ${card_name} and looks at the top cards of the deck'));

        return ChooseFromDeck::class;
    }

    /** Play Paprika to replace the Market, then maybe exchange. */
    #[PossibleAction]
    public function actPlayPaprika(int $cardId, int $activePlayerId): string
    {
        $card = $this->getPlayableCard($cardId, Material::PAPRIKA, $activePlayerId);
        // Replace first: if the deck runs out, the discard pile is reshuffled without this card.
        $this->game->ingredients->replaceMarket();
        $this->game->discardFromHand($card, $activePlayerId, clienttranslate('${player_name} plays ${card_name}'));
        $this->game->notifyMarketReplaced($activePlayerId);
        $this->bga->globals->set(PaprikaExchange::REFRESHED, false);

        return $this->game->ingredients->countHand($activePlayerId) > 0 ? PaprikaExchange::class : NextPlayer::class;
    }

    /** The given hand card, if it has the expected type and can be played now. */
    private function getPlayableCard(int $cardId, int $type, int $playerId): IngredientCard
    {
        $card = array_find(
            $this->game->ingredients->getPlayableCards($playerId, $this->game->getRivals($playerId)),
            static fn (IngredientCard $playable): bool => $playable->id === $cardId && $playable->type === $type,
        );

        return $card ?? throw new UserException(clienttranslate('You cannot play this card now'));
    }

    /**
     * Cards in the borschts of the player's rivals, clockwise by owner.
     *
     * @param int[] $cardIds
     * @return list<IngredientCard>
     */
    private function selectBorschtCards(array $cardIds, int $playerId): array
    {
        $borschts = array_map($this->game->ingredients->getBorscht(...), $this->game->getRivals($playerId));

        return IngredientCardManager::selectByIds(array_merge(...$borschts), $cardIds)
            ?? throw new UserException(clienttranslate('Select ingredients in the borschts of your rivals'));
    }

    /**
     * Store the announced effect and let the affected players react.
     *
     * @param list<array{int, int}> $targets player ID and card ID (0 for a random hand card), in resolution order
     */
    private function startPepper(PepperEffect $effect, array $targets): string
    {
        $this->bga->globals->set(ReactToPepper::EFFECT, $effect->value);
        $this->bga->globals->set(ReactToPepper::TARGETS, $targets);
        $this->bga->globals->set(ReactToPepper::CANCELLED, []);

        return ReactToPepper::class;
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
}
