<?php

/**
 * Plays random games through the real state classes and checks the rules after every step.
 *
 * Usage: php tests/run.php [replay.json]
 * With an argument, also writes one two-player game as seen by player 101 and by a spectator.
 */

declare(strict_types=1);

use Bga\GameFramework\StateType;
use Bga\GameFramework\States\GameState;
use Bga\GameFramework\UserException;
use Bga\Games\borscht\Game;
use Bga\Games\borscht\Material;
use Bga\Games\borscht\States\ChooseRecipe;
use Bga\Games\borscht\States\DiscardSurplus;
use Bga\Games\borscht\States\NextPlayer;
use Bga\Games\borscht\States\PlayerTurn;

const SPECTATOR = 999;

require __DIR__ . '/framework.php';
spl_autoload_register(static function (string $class): void {
    $prefix = 'Bga\\Games\\borscht\\';
    if (str_starts_with($class, $prefix)) {
        require __DIR__ . '/../modules/php/' . str_replace('\\', '/', substr($class, strlen($prefix))) . '.php';
    }
});

/** Fail the run with a message unless the condition holds. */
function check(bool $condition, string $message): void
{
    if (!$condition) {
        throw new LogicException("FAILED: $message");
    }
}

/** Check that a call is refused with a player-facing error. */
function checkRefused(callable $call, string $message): void
{
    try {
        $call();
    } catch (UserException) {
        return;
    }
    check(false, "$message should be refused");
}

/** One simulated table. */
class Simulation
{
    public Game $game;
    public GameState $state;
    /** @var list<array> everything a client receives, in order */
    public array $events = [];
    /** @var array<string, int> */
    public array $seen = [];
    private int $notified = 0;

    /** Set up a game and enter its first state. */
    public function __construct(public int $playerCount)
    {
        $this->game = new Game();
        $players = [];
        for ($i = 1; $i <= $playerCount; $i++) {
            $players[100 + $i] = ['player_name' => "Player $i"];
        }
        $first = (new ReflectionMethod($this->game, 'setupNewGame'))->invoke($this->game, $players);
        $this->enter($first);
    }

    /** What getAllDatas returns to a viewer. */
    public function datas(int $viewer): array
    {
        return (new ReflectionMethod($this->game, 'getAllDatas'))->invoke($this->game, $viewer);
    }

    /** Current state arguments. */
    public function args(): array
    {
        if (!method_exists($this->state, 'getArgs')) {
            return [];
        }

        return $this->state instanceof ChooseRecipe ? $this->state->getArgs() : $this->state->getArgs($this->game->activePlayerId);
    }

    /** Enter a state and follow automatic ones. */
    public function enter(string $class): void
    {
        $this->collect();
        $this->state = new $class($this->game);
        $this->seen[$class] = ($this->seen[$class] ?? 0) + 1;
        if ($this->state->type === StateType::GAME) {
            $this->enter($this->state->onEnteringState($this->game->activePlayerId));

            return;
        }
        if (method_exists($this->state, 'onEnteringState')) {
            $this->state->onEnteringState();
        }
        $active = $this->state instanceof ChooseRecipe ? $this->game->gamestate->multiactive : [$this->game->activePlayerId];
        $this->events[] = ['kind' => 'state', 'name' => (new ReflectionClass($class))->getShortName(), 'args' => $this->args(), 'active' => $active];
    }

    /** Continue after an action: follow the returned state, or the one set by the last multiactive player. */
    public function follow(?string $next): void
    {
        $this->collect();
        $next ??= $this->game->gamestate->next;
        $this->game->gamestate->next = null;
        if ($next !== null) {
            $this->enter($next);
        }
    }

    /** Append new notifications to the event list. */
    private function collect(): void
    {
        foreach (array_slice($this->game->bga->notify->sent, $this->notified) as $notif) {
            $this->events[] = ['kind' => 'notif'] + $notif;
        }
        $this->notified = count($this->game->bga->notify->sent);
    }

    /** Check rules that must hold after every step. */
    public function checkInvariants(): void
    {
        $definitions = Material::ingredients();
        $manager = $this->game->ingredients;
        $piles = $manager->getPiles();
        $total = $piles['deck'] + $piles['discard'] + count($manager->getMarket());
        check(count($manager->getMarket()) === 8, 'the Market holds 8 cards');
        foreach ($this->game->playerIds as $playerId) {
            $types = array_column($manager::toClient($manager->getBorscht($playerId)), 'type');
            check($types === array_unique($types), 'no duplicate ingredient in a borscht');
            foreach ($types as $type) {
                check($definitions[$type]['type'] !== 'special', 'no special ingredient in a borscht');
            }
            $total += count($types) + $manager->countHand($playerId);
            $discarding = $this->state instanceof DiscardSurplus && $playerId === $this->game->activePlayerId;
            check($manager->countHand($playerId) <= 8 || $discarding, 'hand limit respected between turns');
        }
        check($total === 185, "185 cards in play, found $total");
    }
}

/** Card definitions agree with the documented data. */
function testMaterial(): void
{
    $json = json_decode(file_get_contents(__DIR__ . '/../docs/recipe-cards.json'), true, flags: JSON_THROW_ON_ERROR);
    $expected = [];
    foreach ($json['ingredients'] as $i) {
        $expected[$i['id']] = ['name' => $i['name_en'], 'cost' => $i['cost'], 'vp' => $i['vp'], 'type' => $i['type'], 'copies' => $i['copies']];
    }
    check($expected === Material::ingredients(), 'ingredients match docs/recipe-cards.json');

    $ids = array_column($json['ingredients'], 'id', 'key');
    $expected = [];
    foreach ($json['recipes'] as $r) {
        $expected[$r['id']] = ['name' => $r['name_en'], 'doneness' => $r['doneness'], 'ingredients' => array_map(fn ($key) => $ids[$key], $r['ingredients'])];
    }
    check($expected === Material::recipes(), 'recipes match docs/recipe-cards.json');
}

/** Starting position for each player count. */
function testSetup(int $playerCount): void
{
    $sim = new Simulation($playerCount);
    $sim->checkInvariants();
    $recipes = [];
    foreach ($sim->game->playerIds as $playerId) {
        check($sim->game->ingredients->countHand($playerId) === 5, 'five starting cards');
        $offer = $sim->args()['_private'][$playerId]['recipes'];
        check(count($offer) === 3, 'three recipes offered');
        array_push($recipes, ...array_column($offer, 'type'));
    }
    check($recipes === array_unique($recipes), 'no recipe offered twice');
    check($sim->game->ingredients->getPiles()['deck'] === 185 - 8 - 5 * $playerCount, 'deck size after the deal');
}

/** Actions that break the rules are refused and change nothing. */
function testIllegalActions(): void
{
    $sim = new Simulation(2);
    $other = $sim->args()['_private'][102]['recipes'][0]['id'];
    checkRefused(fn () => $sim->state->actChooseRecipe($other, 101), 'choosing a recipe offered to someone else');
    foreach ([101, 102] as $playerId) {
        $sim->state->zombie($playerId);
    }
    checkRefused(fn () => $sim->state->actChooseRecipe($other, 102), 'choosing twice');
    $sim->follow(null);
    check($sim->state instanceof PlayerTurn && $sim->game->activePlayerId === 101, 'first player starts once all have chosen');

    $manager = $sim->game->ingredients;
    checkRefused(fn () => $sim->state->actAddIngredient($manager->getHand(102)[0]->id, 101), 'adding a card from another hand');
    checkRefused(fn () => $sim->state->actAddIngredient($manager->getMarket()[0]->id, 101), 'adding a Market card');

    // Force a special ingredient and a duplicate into the hand by retyping cards.
    [$a, $b, $c] = $manager->getHand(101);
    $a->type = 30;
    $b->type = 1;
    $c->type = 1;
    checkRefused(fn () => $sim->state->actAddIngredient($a->id, 101), 'adding a special ingredient');
    check($sim->state->actAddIngredient($b->id, 101) === NextPlayer::class, 'adding an ingredient ends the turn');
    checkRefused(fn () => $sim->state->actAddIngredient($c->id, 101), 'adding a duplicate');

    // Draw from 4 cards up to 10, then discard the surplus.
    foreach ([1, 2] as $_) {
        check($sim->state->actDraw(101) === NextPlayer::class, 'no discard at or below 8 cards');
    }
    check($sim->state->actDraw(101) === DiscardSurplus::class, 'more than 8 cards leads to a discard');
    $sim->enter(DiscardSurplus::class);
    check($sim->args() === ['count' => 2], 'two surplus cards');
    $ids = array_map(fn ($card) => $card->id, $manager->getHand(101));
    checkRefused(fn () => $sim->state->actDiscard([$ids[0]], 101), 'discarding too few');
    checkRefused(fn () => $sim->state->actDiscard(array_slice($ids, 0, 3), 101), 'discarding too many');
    checkRefused(fn () => $sim->state->actDiscard([$ids[0], $ids[0]], 101), 'discarding one card twice');
    checkRefused(fn () => $sim->state->actDiscard([$ids[0], $manager->getHand(102)[0]->id], 101), "discarding another player's card");
    check($manager->countHand(101) === 10, 'refused discards change nothing');
    check($sim->state->actDiscard([$ids[0], $ids[1]], 101) === NextPlayer::class, 'discarding ends the turn');
    check($manager->countHand(101) === 8 && $manager->getPiles()['discard'] === 2, 'surplus moved to the discard pile');
}

/** Nobody receives another player's hand, or any recipe but their own. */
function checkPrivacy(Simulation $sim): void
{
    $datas = $sim->datas(SPECTATOR);
    check($datas['hand'] === [] && $datas['recipe'] === null, 'a spectator sees no secrets');
    foreach ($sim->events as $event) {
        if ($event['kind'] === 'notif' && $event['to'] === null) {
            check(!isset($event['args']['recipe']), 'recipes are never announced');
            check($event['name'] !== 'cardsDrawn' || !isset($event['args']['cards']), 'drawn cards are never announced');
        }
        if ($event['kind'] === 'state') {
            check(array_diff(array_keys($event['args']), ['_private', 'canDraw', 'count']) === [], 'only known public arguments');
        }
    }
}

/** Play random legal moves. The zombie code picks them, so it is exercised too. */
function playGame(int $playerCount, int $steps): Simulation
{
    $sim = new Simulation($playerCount);
    foreach ($sim->game->playerIds as $playerId) {
        $sim->state->zombie($playerId);
        $sim->follow(null);
    }
    for ($i = 0; $i < $steps; $i++) {
        $sim->follow($sim->state->zombie($sim->game->activePlayerId));
        $sim->checkInvariants();
    }
    checkPrivacy($sim);

    return $sim;
}

mt_srand((int)(getenv('SEED') ?: 1));
testMaterial();
echo "ok material\n";
testIllegalActions();
echo "ok illegal actions\n";
foreach (range(2, 7) as $playerCount) {
    testSetup($playerCount);
    $sim = playGame($playerCount, 400);
    check(($sim->seen[DiscardSurplus::class] ?? 0) > 0, 'the discard state was reached');
    $deckSizes = array_map(fn ($e) => $e['args']['piles']['deck'], array_values(array_filter($sim->events, fn ($e) => isset($e['args']['piles']))));
    $reshuffles = 0;
    foreach ($deckSizes as $i => $size) {
        $reshuffles += (int)($i > 0 && $size > $deckSizes[$i - 1]);
    }
    check($reshuffles > 0, 'the discard pile was reshuffled');
    echo "ok $playerCount players: 400 steps, {$sim->seen[DiscardSurplus::class]} discards, $reshuffles reshuffles\n";
}

if (isset($argv[1])) {
    $sim = new Simulation(2);
    $start = [101 => $sim->datas(101), SPECTATOR => $sim->datas(SPECTATOR)];
    foreach ([101, 102] as $playerId) {
        $sim->state->zombie($playerId);
        $sim->follow(null);
    }
    for ($i = 0; $i < 60; $i++) {
        $sim->follow($sim->state->zombie($sim->game->activePlayerId));
    }
    $end = [101 => $sim->datas(101), SPECTATOR => $sim->datas(SPECTATOR)];
    file_put_contents($argv[1], json_encode(['start' => $start, 'events' => $sim->events, 'end' => $end], JSON_THROW_ON_ERROR));
}
