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
use Bga\Games\borscht\States\DiscardMarket;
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
        $marketSize = count($manager->getMarket());
        $exhausted = !$manager->canDraw(); // only in these endless test games: every card is held by a player
        check($marketSize === 8 || $this->state instanceof DiscardMarket || ($exhausted && $marketSize < 8), 'the Market holds 8 cards between turns');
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

/** Market exchanges follow the rulebook, including its two worked examples. */
function testExchange(): void
{
    /** Start a turn with the given ingredient types in hand and on the Market. */
    $start = static function (array $hand, array $market): Simulation {
        $sim = new Simulation(2);
        foreach ([101, 102] as $playerId) {
            $sim->state->zombie($playerId);
        }
        $sim->follow(null);
        while ($sim->game->ingredients->countHand(101) < count($hand)) {
            $sim->game->ingredients->draw(101);
        }
        foreach ($hand as $i => $type) {
            $sim->game->ingredients->getHand(101)[$i]->type = $type;
        }
        foreach ($market as $i => $type) {
            $sim->game->ingredients->getMarket()[$i]->type = $type;
        }

        return $sim;
    };
    $ids = static fn (array $cards, int ...$positions): array => array_map(static fn (int $i): int => $cards[$i]->id, $positions);
    $byName = array_flip(array_map(static fn (array $definition): string => $definition['name'], Material::ingredients()));
    $types = static fn (string ...$names): array => array_map(static fn (string $name): int => $byName[$name], $names);
    $potatoes = array_fill(0, 6, $byName['Potato']);

    // Example 1: White Beet (5) for Pork (2) and Herb Bundle (2); one card refills the Market.
    $sim = $start($types('White Beet', 'Potato', 'Onion', 'Beetroot', 'Black Pepper'), [...$types('Pork', 'Herb Bundle'), ...$potatoes]);
    $manager = $sim->game->ingredients;
    $deck = $manager->getPiles()['deck'];
    $next = $sim->state->actExchange($ids($manager->getHand(101), 0), $ids($manager->getMarket(), 0, 1), 101);
    check($next === NextPlayer::class && $manager->countHand(101) === 6, 'example 1: two cards for one');
    check(count($manager->getMarket()) === 8 && $manager->getPiles()['deck'] === $deck - 1, 'example 1: one card refills the Market');

    // Example 2: Onion (1), Beetroot (2) and Black Pepper (3) for Honey (6); two Market cards are discarded.
    $sim = $start($types('Onion', 'Beetroot', 'Black Pepper', 'Potato', 'Potato'), [...$types('Honey', 'Pork'), ...$potatoes]);
    $manager = $sim->game->ingredients;
    check($sim->args()['canReplaceMarket'], 'three identical cards allow a replacement');
    $hand = $manager->getHand(101);
    $market = $manager->getMarket();
    checkRefused(fn () => $sim->state->actExchange($ids($hand, 0, 1), $ids($market, 0), 101), 'paying too little');
    checkRefused(fn () => $sim->state->actExchange($ids($hand, 1, 2), $ids($market, 1, 2), 101), 'several cards for several');
    checkRefused(fn () => $sim->state->actExchange([], $ids($market, 1), 101), 'paying nothing');
    checkRefused(fn () => $sim->state->actExchange($ids($hand, 0), [], 101), 'taking nothing');
    checkRefused(fn () => $sim->state->actExchange($ids($hand, 1, 1), $ids($market, 0), 101), 'paying twice with one card');
    checkRefused(fn () => $sim->state->actExchange($ids($manager->getHand(102), 0), $ids($market, 2), 101), "paying with another player's card");
    check($manager->countHand(101) === 5 && count($manager->getMarket()) === 8, 'refused exchanges change nothing');
    check($sim->state->actExchange($ids($hand, 0, 1, 2), $ids($market, 0), 101) === DiscardMarket::class, 'example 2: surplus on the Market');
    $sim->enter(DiscardMarket::class);
    check($sim->args() === ['count' => 2], 'example 2: two cards to discard');
    checkRefused(fn () => $sim->state->actDiscardMarket($ids($manager->getMarket(), 0), 101), 'discarding too few Market cards');
    check($sim->state->actDiscardMarket($ids($manager->getMarket(), 0, 9), 101) === NextPlayer::class, 'example 2: turn ends');
    check(count($manager->getMarket()) === 8 && $manager->countHand(101) === 3, 'example 2: final position');

    // A full hand can exceed the limit when one card buys several.
    $sim = $start($types('Honey', 'Onion', 'Onion', 'Onion', 'Onion', 'Onion', 'Onion', 'Onion'), [...$types('Pork', 'Honey'), ...$potatoes]);
    $manager = $sim->game->ingredients;
    $count = $manager->countHand(101);
    $next = $sim->state->actExchange($ids($manager->getHand(101), 0), $ids($manager->getMarket(), 2, 3, 4), 101);
    check($manager->countHand(101) === $count + 2 && $next === DiscardSurplus::class, 'hand limit applies after an exchange');

    // Replacing the Market is free, and needs three identical cards.
    $sim = $start($types('Onion'), [...$types('Pork', 'Honey'), ...$potatoes]);
    $manager = $sim->game->ingredients;
    $before = $ids($manager->getMarket(), ...range(0, 7));
    check($sim->state->actReplaceMarket(101) === PlayerTurn::class, 'replacing the Market keeps the turn');
    check(array_intersect($before, $ids($manager->getMarket(), ...range(0, 7))) === [] && $manager->getPiles()['discard'] === 8, 'all Market cards replaced');
    $sim = $start($types('Onion'), $types('Pork', 'Pork', 'Honey', 'Honey', 'Potato', 'Potato', 'Onion', 'Onion'));
    check(!$sim->args()['canReplaceMarket'], 'pairs do not allow a replacement');
    checkRefused(fn () => $sim->state->actReplaceMarket(101), 'replacing without three identical cards');
}

/** Take a random step: often an exchange or a free replacement, otherwise whatever the zombie code picks. */
function randomStep(Simulation $sim): string
{
    $playerId = $sim->game->activePlayerId;
    if ($sim->state instanceof PlayerTurn) {
        if ($sim->args()['canReplaceMarket'] && mt_rand(0, 1)) {
            return $sim->state->actReplaceMarket($playerId);
        }
        if (mt_rand(0, 2) === 0) {
            $hand = array_map(fn ($card) => $card->id, $sim->game->ingredients->getHand($playerId));
            $market = array_map(fn ($card) => $card->id, $sim->game->ingredients->getMarket());
            shuffle($hand);
            shuffle($market);
            [$placed, $taken] = mt_rand(0, 1) ? [1, mt_rand(1, 3)] : [mt_rand(1, 3), 1];
            try {
                return $sim->state->actExchange(array_slice($hand, 0, $placed), array_slice($market, 0, $taken), $playerId);
            } catch (UserException) {
                // Not affordable: fall through to another action.
            }
        }
    }

    return $sim->state->zombie($playerId);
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
            check(array_diff(array_keys($event['args']), ['_private', 'canDraw', 'canReplaceMarket', 'count']) === [], 'only known public arguments');
        }
    }
}

/** Play random legal moves. The zombie code picks many of them, so it is exercised too. */
function playGame(int $playerCount, int $steps): Simulation
{
    $sim = new Simulation($playerCount);
    foreach ($sim->game->playerIds as $playerId) {
        $sim->state->zombie($playerId);
        $sim->follow(null);
    }
    for ($i = 0; $i < $steps; $i++) {
        $sim->follow(randomStep($sim));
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
testExchange();
echo "ok exchange\n";
foreach (range(2, 7) as $playerCount) {
    testSetup($playerCount);
    $sim = playGame($playerCount, 400);
    check(($sim->seen[DiscardSurplus::class] ?? 0) > 0, 'the discard state was reached');
    check(($sim->seen[DiscardMarket::class] ?? 0) > 0, 'the Market discard state was reached');
    $deckSizes = array_map(fn ($e) => $e['args']['piles']['deck'], array_values(array_filter($sim->events, fn ($e) => isset($e['args']['piles']))));
    $reshuffles = 0;
    foreach ($deckSizes as $i => $size) {
        $reshuffles += (int)($i > 0 && $size > $deckSizes[$i - 1]);
    }
    check($reshuffles > 0, 'the discard pile was reshuffled');
    echo "ok $playerCount players: 400 steps, {$sim->seen[DiscardSurplus::class]} hand discards, {$sim->seen[DiscardMarket::class]} Market discards, $reshuffles reshuffles\n";
}

if (isset($argv[1])) {
    $sim = new Simulation(2);
    $start = [101 => $sim->datas(101), SPECTATOR => $sim->datas(SPECTATOR)];
    foreach ([101, 102] as $playerId) {
        $sim->state->zombie($playerId);
        $sim->follow(null);
    }
    for ($i = 0; $i < 120; $i++) {
        $sim->follow(randomStep($sim));
    }
    $end = [101 => $sim->datas(101), SPECTATOR => $sim->datas(SPECTATOR)];
    file_put_contents($argv[1], json_encode(['start' => $start, 'events' => $sim->events, 'end' => $end], JSON_THROW_ON_ERROR));
}
