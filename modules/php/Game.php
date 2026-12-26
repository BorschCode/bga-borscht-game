<?php
/**
 *------
 * BGA framework: Gregory Isabelli & Emmanuel Colin & BoardGameArena
 *
 * This code has been produced on the BGA studio platform for use on http://boardgamearena.com.
 *
 * Game.php
 *
 * This is the main file for your game logic.
 *
 * In this PHP file, you are going to defines the rules of the game.
 */
declare(strict_types=1);

namespace Bga\Games\borscht;

use Bga\GameFramework\UserException;
use Bga\Games\borscht\Cards\IngredientCard;
use Bga\Games\borscht\Cards\IngredientCardManager;
use Bga\Games\borscht\Cards\RecipeCardManager;
use Bga\Games\borscht\States\ChooseRecipe;
use Bga\Games\borscht\States\DiscardMarket;
use Bga\Games\borscht\States\DiscardSurplus;
use Bga\Games\borscht\States\EndScore;
use Bga\Games\borscht\States\NextPlayer;

class Game extends \Bga\GameFramework\Table
{
    /** Global holding the ID of the first player. Set during setup, public, never changes. */
    private const FIRST_PLAYER = 'firstPlayer';

    /** Global holding the ID of the first player to complete their borscht. Public; unset until the final round. */
    private const FINISHER = 'finisher';

    /** Common and rare ingredients in the largest borscht that would mean 100% progression. Recipes need 12 at most. */
    private const PROGRESS_INGREDIENTS = 13;

    public IngredientCardManager $ingredients;
    public RecipeCardManager $recipes;

    /** Create the item managers and configure notifications. */
    public function __construct()
    {
        parent::__construct();

        $this->bga->notify->alwaysMergePrivate();
        $this->bga->notify->addDecorator(function (string $message, array $args): array {
            if (isset($args['player_id']) && !isset($args['player_name']) && str_contains($message, '${player_name}')) {
                $args['player_name'] = $this->getPlayerNameById($args['player_id']);
            }

            return $args;
        });

        $this->ingredients = new IngredientCardManager($this->bga);
        $this->recipes = new RecipeCardManager($this->bga);
    }

    /**
     * Players whom a player can affect with peppers, clockwise from their left. The first player to complete their
     * borscht is protected.
     *
     * @return list<int>
     */
    public function getRivals(int $playerId): array
    {
        $rivals = [];
        for ($id = $this->getPlayerAfter($playerId); $id !== $playerId; $id = $this->getPlayerAfter($id)) {
            $rivals[] = $id;
        }

        return array_values(array_diff($rivals, [$this->getFinisher()]));
    }

    /** The first player who completed their borscht, or null before the final round. */
    public function getFinisher(): ?int
    {
        return $this->bga->globals->get(self::FINISHER);
    }

    /** Start the final round if this player, at the end of their turn, is the first with a complete borscht. */
    public function checkFinished(int $playerId): void
    {
        $recipe = $this->recipes->getChosen($playerId);
        if ($this->getFinisher() !== null || !Scoring::isComplete($recipe->type, $this->getBorschtTypes($playerId))) {
            return;
        }

        $this->bga->globals->set(self::FINISHER, $playerId);
        $this->bga->notify->all('borschtFinished', clienttranslate('${player_name} has cooked their borscht! Every other player takes 1 more turn'), [
            'player_id' => $playerId,
        ]);
    }

    /**
     * Final scores with the revealed recipes, and the values that break ties. Send them only once the game is over.
     *
     * @return array<int, array<string, mixed>> keyed by player ID
     */
    public function getScores(): array
    {
        $scores = [];
        foreach (array_keys($this->loadPlayersBasicInfos()) as $playerId) {
            $playerId = (int)$playerId;
            $recipe = $this->recipes->getChosen($playerId);
            $borscht = $this->ingredients->getBorscht($playerId);
            $scores[$playerId] = Scoring::score($recipe->type, $this->getBorschtTypes($playerId)) + [
                'recipeCard' => $recipe->toClient(),
                'cost' => IngredientCardManager::totalCost($borscht),
                'count' => count($borscht),
            ];
        }

        return $scores;
    }

    /** @return list<int> ingredient types in a player's borscht */
    private function getBorschtTypes(int $playerId): array
    {
        return array_map(static fn (IngredientCard $card): int => $card->type, $this->ingredients->getBorscht($playerId));
    }

    /** Whether the game has reached the final scoring. */
    private function isScored(): bool
    {
        return (int)$this->gamestate->getCurrentMainStateId() >= EndScore::ID;
    }

    /** Next state once a player's action is resolved: surplus cards are discarded before the turn passes. */
    public function endAction(int $playerId): string
    {
        return $this->ingredients->countSurplus($playerId) > 0 ? DiscardSurplus::class : NextPlayer::class;
    }

    /**
     * Exchange with the Market: one hand card for one or more Market cards, or several hand cards for one.
     * The cards placed must cost at least as much as the cards taken.
     *
     * @param int[] $handCardIds
     * @param int[] $marketCardIds
     * @return string the next state
     */
    public function exchange(array $handCardIds, array $marketCardIds, int $playerId): string
    {
        $placed = IngredientCardManager::selectByIds($this->ingredients->getHand($playerId), $handCardIds);
        $taken = IngredientCardManager::selectByIds($this->ingredients->getMarket(), $marketCardIds);
        if (!$placed || !$taken) {
            throw new UserException(clienttranslate('Select cards from your hand and from the Market'));
        }
        if (count($placed) > 1 && count($taken) > 1) {
            throw new UserException(clienttranslate('Exchange 1 card for several, or several cards for 1'));
        }
        if (IngredientCardManager::totalCost($placed) < IngredientCardManager::totalCost($taken)) {
            throw new UserException(clienttranslate('The cards you place must cost at least as much as the cards you take'));
        }

        $this->ingredients->exchange($placed, $taken, $playerId);

        $this->bga->notify->all('cardsExchanged', clienttranslate('${player_name} exchanges ${placed_names} for ${taken_names}'), [
            'player_id' => $playerId,
            'placed_names' => IngredientCardManager::namesForLog($placed),
            'taken_names' => IngredientCardManager::namesForLog($taken),
            'placed' => IngredientCardManager::toClient($placed),
            'taken' => IngredientCardManager::toClient($taken),
            'handCount' => $this->ingredients->countHand($playerId),
        ]);

        if ($this->ingredients->countMarketSurplus() > 0) {
            return DiscardMarket::class;
        }
        $this->notifyMarketRefill($this->ingredients->refillMarket());

        return $this->endAction($playerId);
    }

    /**
     * Announce the cards that joined the Market, if any.
     *
     * @param list<IngredientCard> $cards
     */
    public function notifyMarketRefill(array $cards): void
    {
        if ($cards === []) {
            return;
        }
        $this->bga->notify->all('marketRefilled', clienttranslate('New on the Market: ${card_names}'), [
            'card_names' => IngredientCardManager::namesForLog($cards),
            'cards' => IngredientCardManager::toClient($cards),
            'piles' => $this->ingredients->getPiles(),
        ]);
    }

    /** Announce the whole new Market. */
    public function notifyMarketReplaced(int $playerId): void
    {
        $this->bga->notify->all('marketReplaced', clienttranslate('${player_name} replaces the whole Market'), [
            'player_id' => $playerId,
            'market' => IngredientCardManager::toClient($this->ingredients->getMarket()),
            'piles' => $this->ingredients->getPiles(),
        ]);
    }

    /**
     * Discard one card from a hand and announce it.
     *
     * @param string $message log using ${player_name} and ${card_name}
     * @param array<string, mixed> $args further log arguments
     */
    public function discardFromHand(IngredientCard $card, int $playerId, string $message, array $args = []): void
    {
        $this->ingredients->discard([$card]);

        $this->bga->notify->all('cardsDiscarded', $message, $args + [
            'player_id' => $playerId,
            'card_name' => Material::ingredients()[$card->type]['name'],
            'i18n' => ['card_name'],
            'cards' => [$card->toClient()],
            'handCount' => $this->ingredients->countHand($playerId),
            'piles' => $this->ingredients->getPiles(),
        ]);
    }

    /**
     * Announce that a player secretly took cards from a pile: faces for that player only, counts for everyone.
     *
     * @param list<IngredientCard> $cards
     * @param string $message log using ${player_name} and optionally ${count}
     */
    public function notifySecretDraw(array $cards, int $playerId, string $message): void
    {
        $this->bga->notify->player($playerId, 'cardsReceived', '', ['cards' => IngredientCardManager::toClient($cards)]);
        $this->bga->notify->all('cardsDrawn', $message, [
            'player_id' => $playerId,
            'count' => count($cards),
            'handCount' => $this->ingredients->countHand($playerId),
            'piles' => $this->ingredients->getPiles(),
        ]);
    }

    /**
     * Compute and return the current game progression.
     *
     * The number returned must be an integer between 0 and 100.
     *
     * This method is called each time we are in a game state with the "updateGameProgression" property set to true.
     *
     * @return int
     */
    public function getGameProgression(): int
    {
        if ($this->isScored()) {
            return 100;
        }

        $playerIds = array_map(intval(...), array_keys($this->loadPlayersBasicInfos()));
        $finisher = $this->getFinisher();
        if ($finisher !== null) {
            $turnsLeft = 0;
            for ($id = (int)$this->getActivePlayerId(); $id !== $finisher; $id = $this->getPlayerAfter($id)) {
                $turnsLeft++;
            }

            return 99 - intdiv(9 * $turnsLeft, count($playerIds));
        }

        // Recipes are secret, so only the public size of the borschts counts, not how complete they are.
        $definitions = Material::ingredients();
        $largest = max(array_map(fn (int $playerId): int => count(array_filter(
            $this->getBorschtTypes($playerId),
            static fn (int $type): bool => $definitions[$type]['type'] !== Material::TYPE_ADDITIONAL,
        )), $playerIds));

        return min(89, intdiv(100 * $largest, self::PROGRESS_INGREDIENTS));
    }

    /**
     * Migrate database.
     *
     * You don't have to care about this until your game has been published on BGA. Once your game is on BGA, this
     * method is called everytime the system detects a game running with your old database scheme. In this case, if you
     * change your database scheme, you just have to apply the needed changes in order to update the game database and
     * allow the game to continue to run with your new version.
     *
     * @param int $from_version
     * @return void
     */
    public function upgradeTableDb($from_version)
    {
//       if ($from_version <= 1404301345)
//       {
//            // ! important ! Use `DBPREFIX_<table_name>` for all tables
//
//            $sql = "ALTER TABLE `DBPREFIX_xxxxxxx` ....";
//            $this->applyDbUpgradeToAllDB( $sql );
//       }
//
//       if ($from_version <= 1405061421)
//       {
//            // ! important ! Use `DBPREFIX_<table_name>` for all tables
//
//            $sql = "CREATE TABLE `DBPREFIX_xxxxxxx` ....";
//            $this->applyDbUpgradeToAllDB( $sql );
//       }
    }

    /*
     * Gather all information about current game situation (visible by the current player).
     *
     * The method is called each time the game interface is displayed to a player, i.e.:
     *
     * - when the game starts
     * - when a player refreshes the game page (F5)
     */
    protected function getAllDatas(int $currentPlayerId): array
    {
        $players = [];
        foreach (array_keys($this->loadPlayersBasicInfos()) as $playerId) {
            $playerId = (int)$playerId;
            $players[$playerId] = [
                'id' => $playerId,
                'no' => (int)$this->getPlayerNoById($playerId),
                'handCount' => $this->ingredients->countHand($playerId),
                'hasRecipe' => $this->recipes->getChosen($playerId) !== null,
                'borscht' => IngredientCardManager::toClient($this->ingredients->getBorscht($playerId)),
            ];
        }

        return [
            'players' => $players,
            'firstPlayerId' => $this->bga->globals->get(self::FIRST_PLAYER),
            'finisherId' => $this->getFinisher(),
            'scores' => $this->isScored() ? $this->getScores() : null,
            'ingredientTypes' => Material::ingredients(),
            'recipeTypes' => Material::recipes(),
            'market' => IngredientCardManager::toClient($this->ingredients->getMarket()),
            'piles' => $this->ingredients->getPiles(),
            // The viewer's own secrets. A spectator owns no cards, so these stay empty.
            'hand' => IngredientCardManager::toClient($this->ingredients->getHand($currentPlayerId)),
            'recipe' => $this->recipes->getChosen($currentPlayerId)?->toClient(),
        ];
    }

    /**
     * This method is called only once, when a new game is launched. In this method, you must setup the game
     *  according to the game rules, so that the game is ready to be played.
     */
    protected function setupNewGame($players, $options = []): string
    {
        $this->ingredients->initDb();
        $this->recipes->initDb();

        // Set the colors of the players with HTML color code. The default below is red/green/blue/orange/brown. The
        // number of colors defined here must correspond to the maximum number of players allowed for the gams.
        $gameinfos = $this->getGameinfos();
        $default_colors = $gameinfos['player_colors'];

        $query_values = [];
        foreach ($players as $player_id => $player) {
            // Now you can access both $player_id and $player array
            $query_values[] = vsprintf("(%s, '%s', '%s')", [
                $player_id,
                array_shift($default_colors),
                addslashes($player["player_name"]),
            ]);
        }

        // Create players based on generic information.
        //
        // NOTE: You can add extra field on player table in the database (see dbmodel.sql) and initialize
        // additional fields directly here.
        static::DbQuery(
            sprintf(
                "INSERT INTO `player` (`player_id`, `player_color`, `player_name`) VALUES %s",
                implode(",", $query_values)
            )
        );

        $this->reattributeColorsBasedOnPreferences($players, $gameinfos["player_colors"]);
        $this->reloadPlayersBasicInfos();

        $playerIds = array_map(intval(...), array_keys($players));
        $this->ingredients->setup($playerIds);
        $this->recipes->setup($playerIds);

        // The rulebook gives the first turn to whoever last cooked or ate borscht. BGA's seating order decides instead.
        $this->activeNextPlayer();
        $this->bga->globals->set(self::FIRST_PLAYER, (int)$this->getActivePlayerId());

        return ChooseRecipe::class;
    }
}
