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

use Bga\Games\borscht\Cards\IngredientCardManager;
use Bga\Games\borscht\Cards\RecipeCardManager;
use Bga\Games\borscht\States\ChooseRecipe;

class Game extends \Bga\GameFramework\Table
{
    /** Global holding the ID of the first player. Set during setup, public, never changes. */
    private const FIRST_PLAYER = 'firstPlayer';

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
     * Compute and return the current game progression.
     *
     * The number returned must be an integer between 0 and 100.
     *
     * This method is called each time we are in a game state with the "updateGameProgression" property set to true.
     *
     * @return int
     */
    public function getGameProgression()
    {
        // TODO: derive this from public information only; recipe completion is secret.
        return 0;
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
    protected function setupNewGame($players, $options = [])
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
