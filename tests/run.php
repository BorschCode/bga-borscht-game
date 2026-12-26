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
use Bga\Games\borscht\Scoring;
use Bga\Games\borscht\States\ChooseFromDeck;
use Bga\Games\borscht\States\ChooseFromDiscard;
use Bga\Games\borscht\States\ChooseRecipe;
use Bga\Games\borscht\States\DiscardMarket;
use Bga\Games\borscht\States\DiscardSurplus;
use Bga\Games\borscht\States\EndScore;
use Bga\Games\borscht\States\NextPlayer;
use Bga\Games\borscht\States\PaprikaExchange;
use Bga\Games\borscht\States\PlayerTurn;
use Bga\Games\borscht\States\ReactToPepper;
use Bga\Games\borscht\States\ResolvePepper;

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
    public bool $ended = false;
    private int $notified = 0;
    /** Set once the deck and discard pile were both empty: the Market may stay short from then on. */
    private bool $ranOut = false;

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
        $this->game->gamestate->mainStateId = $this->state->id;
        $this->seen[$class] = ($this->seen[$class] ?? 0) + 1;
        if ($this->state->type === StateType::GAME) {
            $next = $this->state->onEnteringState($this->game->activePlayerId);
            if ($next === 99) {
                $this->collect();
                $this->game->gamestate->mainStateId = 99;
                $this->ended = true;
            } else {
                $this->enter($next);
            }

            return;
        }
        if (method_exists($this->state, 'onEnteringState')) {
            $this->state->onEnteringState();
        }
        if ($this->state->type === StateType::MULTIPLE_ACTIVE_PLAYER && $this->game->gamestate->multiactive === []) {
            $this->follow(null);

            return;
        }
        $active = $this->state->type === StateType::MULTIPLE_ACTIVE_PLAYER ? $this->game->gamestate->multiactive : [$this->game->activePlayerId];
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
        $total = $piles['deck'] + $piles['discard'] + count($manager->getMarket()) + count($manager->getLookedAt());
        check($manager->getLookedAt() === [] || $this->state instanceof ChooseFromDeck, 'cards are only set aside for Olive Oil');
        $marketSize = count($manager->getMarket());
        $this->ranOut = $this->ranOut || $marketSize < 8; // only in these endless test games: players hold nearly every card
        check(!$this->ranOut || $piles['deck'] + $piles['discard'] < 30, 'the Market is only short when cards run out');
        check($marketSize === 8 || $this->state instanceof DiscardMarket || ($this->ranOut && $marketSize < 8), 'the Market holds 8 cards between turns');
        foreach ($this->game->playerIds as $playerId) {
            $types = array_column($manager::toClient($manager->getBorscht($playerId)), 'type');
            check($types === array_unique($types), 'no duplicate ingredient in a borscht');
            foreach ($types as $type) {
                check($definitions[$type]['type'] !== 'special', 'no special ingredient in a borscht');
            }
            $total += count($types) + $manager->countHand($playerId);
            $discarding = ($this->state instanceof DiscardSurplus || $this->state instanceof DiscardMarket) && $playerId === $this->game->activePlayerId;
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

/** Ingredient type IDs for some card names. */
function types(string ...$names): array
{
    $byName = array_flip(array_map(static fn (array $definition): string => $definition['name'], Material::ingredients()));

    return array_map(static fn (string $name): int => $byName[$name], $names);
}

/** Start the turn of player 101 with the given ingredient types in hand and on the Market. */
function startTurn(array $hand, array $market = [], int $playerCount = 2): Simulation
{
    $sim = new Simulation($playerCount);
    foreach ($sim->game->playerIds as $playerId) {
        $sim->state->zombie($playerId);
    }
    $sim->follow(null);
    setHand($sim, 101, $hand);
    foreach ($market as $i => $type) {
        $sim->game->ingredients->getMarket()[$i]->type = $type;
    }

    return $sim;
}

/** Retype a player's first hand cards, drawing more when the hand is too small. */
function setHand(Simulation $sim, int $playerId, array $types): void
{
    while ($sim->game->ingredients->countHand($playerId) < count($types)) {
        $sim->game->ingredients->draw($playerId);
    }
    foreach ($types as $i => $type) {
        $sim->game->ingredients->getHand($playerId)[$i]->type = $type;
    }
}

/** Move new cards of the given types from the deck to a player's borscht. */
function setBorscht(Simulation $sim, int $playerId, array $types): void
{
    foreach ($types as $type) {
        $hand = $sim->game->ingredients->getHand($playerId);
        $drawn = $sim->game->ingredients->draw($playerId);
        $drawn[0]->type = $type;
        $sim->game->ingredients->addToBorscht($drawn[0], $playerId);
        $sim->game->ingredients->discard([$drawn[1]]);
        check($sim->game->ingredients->countHand($playerId) === count($hand), 'setup keeps the hand');
    }
}

/** IDs of some cards. */
function ids(array $cards): array
{
    return array_values(array_map(static fn ($card): int => $card->id, $cards));
}

/** Names of the notifications sent since the given index. */
function sentSince(Simulation $sim, int $index): array
{
    return array_slice($sim->game->bga->notify->sent, $index);
}

/** Hot Pepper takes or discards one named ingredient; Sour Cream cancels it. */
function testHotPepper(): void
{
    $start = static function (): Simulation {
        $sim = startTurn(types('Hot Pepper', 'Potato', 'Potato', 'Potato', 'Potato'), [], 3);
        setBorscht($sim, 101, types('Onion'));
        setBorscht($sim, 102, types('Onion', 'Honey'));
        setHand($sim, 102, types('Potato', 'Potato', 'Potato', 'Potato', 'Potato'));

        return $sim;
    };

    $sim = $start();
    $manager = $sim->game->ingredients;
    $pepper = $manager->getHand(101)[0]->id;
    [$onion, $honey] = ids($manager->getBorscht(102));
    checkRefused(fn () => $sim->state->actPlayHotPepper($manager->getHand(101)[1]->id, $honey, true, 101), 'playing Potato as Hot Pepper');
    checkRefused(fn () => $sim->state->actPlayHotPepper($pepper, $onion, true, 101), 'taking a duplicate ingredient');
    checkRefused(fn () => $sim->state->actPlayHotPepper($pepper, $manager->getBorscht(101)[0]->id, false, 101), 'targeting your own borscht');
    checkRefused(fn () => $sim->state->actPlayHotPepper($pepper, $manager->getMarket()[0]->id, false, 101), 'targeting a Market card');
    check($manager->countHand(101) === 5, 'refused plays change nothing');

    $sim->follow($sim->state->actPlayHotPepper($pepper, $honey, true, 101));
    check($sim->state instanceof ReactToPepper && $sim->game->gamestate->multiactive === [102], 'only the chosen player reacts');
    check($manager->getPiles()['discardTop']['id'] === $pepper, 'Hot Pepper is discarded');
    check($sim->args()['_private'][102]['sourCreamId'] === null, 'no Sour Cream to discard');
    checkRefused(fn () => $sim->state->actCancelPepper(102), 'cancelling without Sour Cream');
    check(count($manager->getBorscht(102)) === 2, 'nothing happens before the reaction');
    $sim->state->actAcceptPepper(102);
    $sim->follow(null);
    check(array_column($manager::toClient($manager->getBorscht(101)), 'type') === types('Onion', 'Honey'), 'the ingredient moves to your borscht');
    check(ids($manager->getBorscht(102)) === [$onion], 'the ingredient leaves their borscht');
    check($sim->state instanceof PlayerTurn && $sim->game->activePlayerId === 102, 'the turn passes after Hot Pepper');

    $sim = $start();
    $manager = $sim->game->ingredients;
    [$onion, $honey] = ids($manager->getBorscht(102));
    $sim->follow($sim->state->actPlayHotPepper($manager->getHand(101)[0]->id, $onion, false, 101));
    $sim->state->actAcceptPepper(102);
    $sim->follow(null);
    check(ids($manager->getBorscht(102)) === [$honey] && $manager->getPiles()['discardTop']['id'] === $onion, 'the ingredient is discarded');
    check(count($manager->getBorscht(101)) === 1, 'a discarded ingredient is not taken');

    $sim = $start();
    $manager = $sim->game->ingredients;
    setHand($sim, 102, types('Sour Cream'));
    $cream = $manager->getHand(102)[0]->id;
    $sim->follow($sim->state->actPlayHotPepper($manager->getHand(101)[0]->id, $manager->getBorscht(102)[1]->id, true, 101));
    check($sim->args()['_private'][102]['sourCreamId'] === $cream, 'the player sees their Sour Cream');
    check(!isset($sim->args()['_private'][101]) && !isset($sim->args()['_private'][103]), 'nobody else learns about it');
    $sim->state->actCancelPepper(102);
    $sim->follow(null);
    check(count($manager->getBorscht(102)) === 2 && $manager->countHand(102) === 4, 'Sour Cream cancels Hot Pepper');
    check($manager->getPiles()['discardTop']['id'] === $cream, 'Sour Cream is discarded');

    // A player without cards cannot react.
    $sim = $start();
    $manager = $sim->game->ingredients;
    $manager->discard($manager->getHand(102));
    $sim->follow($sim->state->actPlayHotPepper($manager->getHand(101)[0]->id, $manager->getBorscht(102)[1]->id, true, 101));
    check($sim->state instanceof PlayerTurn && count($manager->getBorscht(101)) === 2, 'an empty hand skips the reaction');
}

/** Black Pepper hits every rival, each of whom may cancel it for themselves. */
function testBlackPepper(): void
{
    $start = static function (): Simulation {
        $sim = startTurn(types('Black Pepper', 'Potato', 'Potato', 'Potato', 'Potato'), [], 4);
        setBorscht($sim, 102, types('Onion', 'Honey'));
        setBorscht($sim, 103, types('Beef'));
        foreach ([102, 103, 104] as $playerId) {
            setHand($sim, $playerId, types('Potato', 'Potato', 'Potato', 'Potato', 'Potato'));
        }

        return $sim;
    };

    $sim = $start();
    $manager = $sim->game->ingredients;
    $pepper = $manager->getHand(101)[0]->id;
    [$onion, $honey] = ids($manager->getBorscht(102));
    [$beef] = ids($manager->getBorscht(103));
    checkRefused(fn () => $sim->state->actPlayBlackPepperOnBorschts($pepper, [$onion], 101), 'skipping a rival');
    checkRefused(fn () => $sim->state->actPlayBlackPepperOnBorschts($pepper, [$onion, $honey], 101), 'two ingredients of one rival');
    checkRefused(fn () => $sim->state->actPlayBlackPepperOnBorschts($pepper, [$onion, $honey, $beef], 101), 'too many ingredients');
    checkRefused(fn () => $sim->state->actPlayBlackPepperOnBorschts($pepper, [$onion, $manager->getMarket()[0]->id], 101), 'a Market card');
    setHand($sim, 103, types('Sour Cream'));
    $sim->follow($sim->state->actPlayBlackPepperOnBorschts($pepper, [$beef, $honey], 101));
    check($sim->game->gamestate->multiactive === [102, 103], 'every rival with a borscht reacts');
    $sim->state->actCancelPepper(103);
    checkRefused(fn () => $sim->state->actAcceptPepper(103), 'reacting twice');
    check($manager->countHand(103) === 5, 'the answer stays secret until everyone has reacted');
    $sim->state->actAcceptPepper(102);
    $sim->follow(null);
    check(ids($manager->getBorscht(102)) === [$onion] && ids($manager->getBorscht(103)) === [$beef], 'only the unprotected borscht loses an ingredient');
    check($manager->countHand(103) === 4, 'Sour Cream was spent');

    $sim = $start();
    $manager = $sim->game->ingredients;
    setHand($sim, 104, types('Sour Cream'));
    $manager->discard($manager->getHand(103));
    $sent = count($sim->game->bga->notify->sent);
    $before = [102 => ids($manager->getHand(102)), 104 => ids($manager->getHand(104))];
    $sim->follow($sim->state->actPlayBlackPepperOnHands($manager->getHand(101)[0]->id, 101));
    check($sim->game->gamestate->multiactive === [102, 104], 'rivals without cards are not affected');
    $sim->state->actAcceptPepper(102);
    $sim->state->actCancelPepper(104);
    $sim->follow(null);
    check($manager->countHand(101) === 5 && $manager->countHand(102) === 4 && $manager->countHand(104) === 4, 'one card taken from the unprotected hand');
    check(count(array_intersect($before[102], ids($manager->getHand(101)))) === 1, 'the card comes from that hand');
    foreach (sentSince($sim, $sent) as $notif) {
        if ($notif['name'] === 'handCardTaken') {
            check($notif['to'] === null && !isset($notif['args']['cards']) && !isset($notif['args']['card']), 'the taken card stays secret');
        }
    }
    check(count(array_filter(sentSince($sim, $sent), fn ($n) => $n['name'] === 'cardsReceived' && $n['to'] === 101)) === 1, 'the taker sees the card');
    check(count(array_filter(sentSince($sim, $sent), fn ($n) => $n['name'] === 'cardsLost' && $n['to'] === 102)) === 1, 'the victim sees which card is gone');

    // Taking many cards can exceed the hand limit.
    $sim = $start();
    $manager = $sim->game->ingredients;
    setHand($sim, 101, types('Black Pepper', 'Potato', 'Potato', 'Potato', 'Potato', 'Potato', 'Potato', 'Potato'));
    $sim->follow($sim->state->actPlayBlackPepperOnHands($manager->getHand(101)[0]->id, 101));
    foreach ([102, 103, 104] as $playerId) {
        $sim->state->actAcceptPepper($playerId);
    }
    $sim->follow(null);
    check($sim->state instanceof DiscardSurplus && $sim->game->activePlayerId === 101, 'the hand limit applies after Black Pepper');
}

/** Sour Cream and peppers without a target are not playable; the arguments say which cards are. */
function testPlayableSpecials(): void
{
    $sim = startTurn(types('Hot Pepper', 'Black Pepper', 'Sour Cream', 'Ginger', 'Cinnamon', 'Olive Oil', 'Paprika', 'Potato'));
    $manager = $sim->game->ingredients;
    $hand = $manager->getHand(101);
    $playable = fn (): array => array_values(array_intersect($sim->state->getArgs(101)['_private'][101]['playableCardIds'], ids(array_slice($hand, 0, 8))));
    check($playable() === ids([$hand[1], $hand[3], $hand[5], $hand[6]]), 'no target for Hot Pepper, no discard pile for Cinnamon, Sour Cream only reacts');
    checkRefused(fn () => $sim->state->actPlayCinnamon($hand[4]->id, 101), 'Cinnamon with an empty discard pile');
    checkRefused(fn () => $sim->state->actPlayBlackPepperOnBorschts($hand[1]->id, [], 101), 'Black Pepper without borschts');
    setBorscht($sim, 102, types('Onion'));
    check($playable() === ids([$hand[0], $hand[1], $hand[3], $hand[4], $hand[5], $hand[6]]), 'peppers and Cinnamon become playable');
    $manager->discard($manager->getBorscht(102));
    $manager->discard($manager->getHand(102));
    checkRefused(fn () => $sim->state->actPlayBlackPepperOnHands($hand[1]->id, 101), 'Black Pepper on empty hands');
    check(!in_array($hand[1]->id, $playable(), true), 'Black Pepper needs a target');
}

/** Ginger takes two Market cards for free. */
function testGinger(): void
{
    $sim = startTurn(types('Ginger', 'Potato'));
    $manager = $sim->game->ingredients;
    $ginger = $manager->getHand(101)[0]->id;
    $market = ids($manager->getMarket());
    $deck = $manager->getPiles()['deck'];
    checkRefused(fn () => $sim->state->actPlayGinger($ginger, [$market[0]], 101), 'taking one card');
    checkRefused(fn () => $sim->state->actPlayGinger($ginger, array_slice($market, 0, 3), 101), 'taking three cards');
    checkRefused(fn () => $sim->state->actPlayGinger($ginger, [$market[0], $market[0]], 101), 'taking one card twice');
    checkRefused(fn () => $sim->state->actPlayGinger($ginger, [$market[0], $manager->getHand(102)[0]->id], 101), "taking another player's card");
    check($sim->state->actPlayGinger($ginger, [$market[7], $market[2]], 101) === NextPlayer::class, 'Ginger ends the turn');
    check($manager->countHand(101) === 6 && array_diff([$market[7], $market[2]], ids($manager->getHand(101))) === [], 'both cards are in hand');
    check(count($manager->getMarket()) === 8 && $manager->getPiles()['deck'] === $deck - 2, 'two cards refill the Market');
    check($manager->getPiles()['discardTop']['id'] === $ginger, 'Ginger is discarded');
}

/** Cinnamon takes one card from the discard pile, or comes back. */
function testCinnamon(): void
{
    $start = static function (): Simulation {
        $sim = startTurn(types('Cinnamon', 'Potato'));
        $sim->game->ingredients->discard(array_slice($sim->game->ingredients->getHand(102), 0, 3));

        return $sim;
    };
    $sim = $start();
    $manager = $sim->game->ingredients;
    $cinnamon = $manager->getHand(101)[0]->id;
    $sent = count($sim->game->bga->notify->sent);
    $sim->follow($sim->state->actPlayCinnamon($cinnamon, 101));
    check($sim->state instanceof ChooseFromDiscard, 'Cinnamon opens the discard pile');
    $offered = array_column($sim->args()['_private'][101]['cards'], 'id');
    check(count($offered) === 3 && !in_array($cinnamon, $offered, true), 'the discard pile without the Cinnamon itself');
    checkRefused(fn () => $sim->state->actTakeFromDiscard($cinnamon, 101), 'taking the Cinnamon');
    checkRefused(fn () => $sim->state->actTakeFromDiscard($manager->getMarket()[0]->id, 101), 'taking a Market card');
    check($sim->state->actTakeFromDiscard($offered[1], 101) === NextPlayer::class, 'taking a card ends the turn');
    check(in_array($offered[1], ids($manager->getHand(101)), true) && $manager->countHand(101) === 5, 'the card is in hand');
    check(ids($manager->getDiscard()) === [$cinnamon, $offered[0], $offered[2]], 'the order of the discard pile is kept');
    foreach (sentSince($sim, $sent) as $notif) {
        check($notif['to'] !== null || !str_contains(json_encode($notif['args']), "\"id\":$offered[1],"), 'other players do not see the card');
    }

    $sim = $start();
    $manager = $sim->game->ingredients;
    $cinnamon = $manager->getHand(101)[0]->id;
    $sim->follow($sim->state->actPlayCinnamon($cinnamon, 101));
    check($sim->state->actReturnCinnamon(101) === NextPlayer::class, 'returning Cinnamon ends the turn');
    check(in_array($cinnamon, ids($manager->getHand(101)), true) && $manager->getPiles()['discard'] === 3, 'Cinnamon is back in hand');
}

/** Olive Oil takes two of the top five cards and orders the rest. */
function testOliveOil(): void
{
    $sim = startTurn(types('Olive Oil', 'Potato'));
    $manager = $sim->game->ingredients;
    $oil = $manager->getHand(101)[0]->id;
    $deck = $manager->getPiles()['deck'];
    $sim->follow($sim->state->actPlayOliveOil($oil, 101));
    check($sim->state instanceof ChooseFromDeck, 'Olive Oil shows cards');
    $seen = array_column($sim->args()['_private'][101]['cards'], 'id');
    check(count($seen) === 5 && $sim->args()['count'] === 2, 'five cards seen, two to take');
    checkRefused(fn () => $sim->state->actTakeFromDeck([$seen[0]], array_slice($seen, 1), 101), 'taking one card');
    checkRefused(fn () => $sim->state->actTakeFromDeck([$seen[0], $seen[1]], [$seen[2], $seen[3]], 101), 'forgetting a card');
    checkRefused(fn () => $sim->state->actTakeFromDeck([$seen[0], $seen[1]], [$seen[1], $seen[2], $seen[3]], 101), 'using a card twice');
    checkRefused(fn () => $sim->state->actTakeFromDeck([$seen[0], $manager->getMarket()[0]->id], [$seen[1], $seen[2], $seen[3]], 101), 'taking a Market card');
    check($sim->state->actTakeFromDeck([$seen[4], $seen[1]], [$seen[3], $seen[0], $seen[2]], 101) === NextPlayer::class, 'Olive Oil ends the turn');
    check($manager->countHand(101) === 6 && $manager->getPiles()['deck'] === $deck - 2 && $manager->getLookedAt() === [], 'two cards taken, three returned');
    $drawn = [...ids($manager->draw(102)), ...ids($manager->draw(102))];
    check(array_slice($drawn, 0, 3) === [$seen[3], $seen[0], $seen[2]], 'returned cards are drawn in the chosen order');

    // Deck and discard pile almost empty: take what is left.
    $sim = startTurn(types('Olive Oil', 'Potato'));
    $manager = $sim->game->ingredients;
    while ($manager->getPiles()['deck'] > 1) {
        $manager->addToBorscht($manager->draw(102)[0], 102);
    }
    $sim->follow($sim->state->actPlayOliveOil($manager->getHand(101)[0]->id, 101));
    $seen = array_column($sim->args()['_private'][101]['cards'], 'id');
    check(count($seen) === 1 && $sim->args()['count'] === 1, 'a single card left to take');
    check($sim->state->actTakeFromDeck($seen, null, 101) === NextPlayer::class, 'nothing to return');
}

/** Paprika replaces the Market and allows one exchange, after at most one more replacement. */
function testPaprika(): void
{
    $sim = startTurn(types('Paprika', 'Honey', 'Potato'));
    $manager = $sim->game->ingredients;
    $market = ids($manager->getMarket());
    $paprika = $manager->getHand(101)[0]->id;
    $sim->follow($sim->state->actPlayPaprika($paprika, 101));
    check($sim->state instanceof PaprikaExchange && array_intersect($market, ids($manager->getMarket())) === [], 'the whole Market is new');
    check($manager->getPiles()['discard'] === 9 && $manager->getPiles()['discardTop']['id'] === $paprika, 'Market and Paprika are discarded');
    foreach (types('Pork', 'Pork', 'Honey', 'Honey', 'Potato', 'Potato', 'Onion', 'Onion') as $i => $type) {
        $manager->getMarket()[$i]->type = $type;
    }
    checkRefused(fn () => $sim->state->actReplaceMarket(101), 'refreshing without three identical cards');
    $manager->getMarket()[2]->type = types('Pork')[0];
    check($sim->args()['canReplaceMarket'], 'three identical cards allow a refresh');
    $sim->follow($sim->state->actReplaceMarket(101));
    check($sim->state instanceof PaprikaExchange, 'an exchange is still possible after the refresh');
    foreach ([0, 1, 2] as $i) {
        $manager->getMarket()[$i]->type = types('Pork')[0];
    }
    check(!$sim->args()['canReplaceMarket'], 'only one refresh');
    checkRefused(fn () => $sim->state->actReplaceMarket(101), 'refreshing twice');
    checkRefused(fn () => $sim->state->actExchange([$manager->getHand(101)[1]->id], ids(array_slice($manager->getMarket(), 0, 1)), 101), 'paying too little');
    check($sim->state->actExchange([$manager->getHand(101)[0]->id], ids(array_slice($manager->getMarket(), 0, 2)), 101) === NextPlayer::class, 'the exchange ends the turn');
    check($manager->countHand(101) === 5 && count($manager->getMarket()) === 8, 'the exchange follows the normal rules');

    $sim = startTurn(types('Paprika', 'Honey'));
    $sim->follow($sim->state->actPlayPaprika($sim->game->ingredients->getHand(101)[0]->id, 101));
    check($sim->state->actSkipExchange(101) === NextPlayer::class, 'the exchange is optional');

    $sim = startTurn(types('Paprika'));
    $manager = $sim->game->ingredients;
    $manager->discard(array_slice($manager->getHand(101), 1));
    check($sim->state->actPlayPaprika($manager->getHand(101)[0]->id, 101) === NextPlayer::class, 'no exchange without cards');
}

/** Scores match values added up by hand from the printed cards. */
function testScoring(): void
{
    $score = static fn (string $recipe, string ...$names): array => Scoring::score(
        array_find_key(Material::recipes(), static fn (array $definition): bool => $definition['name'] === $recipe),
        types(...$names),
    );
    $total = static fn (string $recipe, string ...$names): int => $score($recipe, ...$names)['total'];

    // Rulebook example (RULES.md, with the printed Salt value): 3 + 0 + 1 + 3 + 0 + 1 + 2.
    $example = ['Eggs', 'Potato', 'Onion', 'Beetroot Kvass', 'Carrot', 'Celery Root', 'Salt'];
    $kvass = 'Fasting borscht with dumplings and kvass'; // levels 8 → 3, 10 → 4, 12 → 6
    check($total($kvass, ...$example) === 10, 'rulebook example');
    check($score($kvass, ...$example) === ['recipe' => 8, 'additional' => 2, 'offRecipe' => 0, 'doneness' => 0, 'total' => 10], 'score breakdown');
    check($score($kvass, 'Honey', 'Eggs') === ['recipe' => 3, 'additional' => 0, 'offRecipe' => -4, 'doneness' => 0, 'total' => -1], 'ingredients outside the recipe are subtracted');
    check($total($kvass) === 0, 'empty borscht');

    $pear = 'Borscht with smoked pear'; // levels 5 → 4, 7 → 6, 11 → 8
    $four = ['Potato', 'Onion', 'Carrot', 'Beetroot'];
    $ten = [...$four, 'White Cabbage', 'Celery Root', 'Tomato Paste', 'Fresh Tomato', 'Pork', 'Bell Pepper'];
    check($total($pear, ...$four) === 2, 'below the first level');
    check($total($pear, ...$four, ...['Salt', 'Garlic']) === 8, 'additional ingredients do not raise the level');
    check($total($pear, ...$four, ...['Smoked Pear']) === 10, 'first level reached');
    check($total($pear, ...$ten) === 16, 'the highest level reached counts alone');
    check($total($pear, ...$ten, ...['Smoked Pear']) === 22, 'complete borscht');
    check($total($pear, ...$four, ...['Vinnytsia Bacon / Salo']) === 6, 'Salo counts as a missing ingredient, without VP of its own');
    check($total($pear, ...$ten, ...['Vinnytsia Bacon / Salo']) === 18, 'Salo can complete the borscht');
    check($total($pear, ...$ten, ...['Smoked Pear', 'Vinnytsia Bacon / Salo']) === 22, 'Salo adds nothing to a complete borscht');

    $complete = static fn (string ...$names): bool => Scoring::isComplete(1, types(...$names));
    check(!$complete(...$ten) && !$complete(...$ten, ...['Honey']), 'one ingredient missing');
    check($complete(...$ten, ...['Smoked Pear']) && $complete(...$ten, ...['Vinnytsia Bacon / Salo']), 'complete with the ingredient or with Salo');
}

/** Finishing a borscht gives every other player one more turn, safe from their peppers, then the scores. */
function testFinalRound(): void
{
    $sim = startTurn(types('Smoked Pear', 'Potato'), [], 3);
    $manager = $sim->game->ingredients;
    $sim->game->recipes->getChosen(101)->type = 1;
    $names = ['Potato', 'Onion', 'Carrot', 'Beetroot', 'White Cabbage', 'Celery Root', 'Tomato Paste', 'Fresh Tomato', 'Pork', 'Bell Pepper'];
    setBorscht($sim, 101, types(...$names));
    // The others can neither finish nor stop on an extra decision.
    foreach ([102, 103] as $playerId) {
        $sim->game->recipes->getChosen($playerId)->type = 7;
        setHand($sim, $playerId, types('Black Pepper', 'Hot Pepper', 'Onion', 'Honey', 'Salt'));
    }
    check($sim->datas(102)['finisherId'] === null, 'nobody has finished');
    check($sim->datas(102)['scores'] === null, 'no scores during the game');
    $before = $sim->game->getGameProgression();

    $sent = count($sim->game->bga->notify->sent);
    $sim->follow($sim->state->actAddIngredient($manager->getHand(101)[0]->id, 101));
    check(array_column(sentSince($sim, $sent), 'name') === ['ingredientAdded', 'borschtFinished'], 'finishing is announced');
    check($sim->datas(102)['finisherId'] === 101 && $sim->game->activePlayerId === 102, 'the others continue');
    check($sim->game->getGameProgression() > $before && $sim->game->getGameProgression() < 100, 'progression rises');

    // 102 can only affect 103.
    $hand = $manager->getHand(102);
    checkRefused(fn () => $sim->state->actPlayHotPepper($hand[1]->id, $manager->getBorscht(101)[0]->id, false, 102), 'Hot Pepper on the first to finish');
    check(!in_array($hand[1]->id, $sim->args()['_private'][102]['playableCardIds'], true), 'no target is left for Hot Pepper');
    $sim->follow($sim->state->actPlayBlackPepperOnHands($hand[0]->id, 102));
    check($sim->state instanceof ReactToPepper && $sim->game->gamestate->multiactive === [103], 'Black Pepper skips the first to finish');
    $sim->state->actAcceptPepper(103);
    $sim->follow(null);

    check(!$sim->ended && $sim->game->activePlayerId === 103, 'the last player still has a turn');
    check($sim->datas(102)['scores'] === null, 'no scores before the end');
    $salt = array_find($manager->getHand(103), fn ($card) => $card->type === types('Salt')[0]);
    if ($salt === null) { // Black Pepper took it
        $salt = $manager->getHand(103)[0];
        $salt->type = types('Salt')[0];
    }
    $sim->follow($sim->state->actAddIngredient($salt->id, 103));
    check($sim->ended, 'the game ends before the first to finish plays again');
    check($sim->game->bga->playerScore->values === [101 => 22, 102 => 0, 103 => 2], 'final scores');
    // Tie-break: total cost, then number of ingredients. Costs 1+1+2+2+1+2+2+2+2+2+6 = 23 for 11 cards.
    check($sim->game->bga->playerScoreAux->values === [101 => 2311, 102 => 0, 103 => 101], 'tie-break values');
    check($sim->game->getGameProgression() === 100, 'the game is over');
    foreach ([101, SPECTATOR] as $viewer) {
        $scores = $sim->datas($viewer)['scores'];
        check($scores[101]['total'] === 22 && $scores[102]['recipe'] === 0 && $scores[103]['recipeCard']['type'] === 7, 'scores and recipes are public after a refresh');
    }
}

/** A game where everyone cooks their own recipe reaches its natural end. */
function playToTheEnd(int $playerCount): Simulation
{
    $sim = new Simulation($playerCount);
    for ($i = 0; $i < 5000 && !$sim->ended; $i++) {
        $playerId = $sim->game->activePlayerId;
        $next = null;
        if ($sim->state instanceof ChooseRecipe) {
            $sim->state->zombie($sim->game->gamestate->multiactive[0]);
        } elseif ($sim->state instanceof PlayerTurn) {
            $wanted = Material::recipes()[$sim->game->recipes->getChosen($playerId)->type]['ingredients'];
            $card = array_find($sim->game->ingredients->getAddableCards($playerId), fn ($card) => in_array($card->type, $wanted, true));
            $next = $card !== null ? $sim->state->actAddIngredient($card->id, $playerId) : randomStep($sim);
        } else {
            $next = randomStep($sim);
        }
        $sim->follow($next);
        $sim->checkInvariants();
    }
    check($sim->ended, "a $playerCount-player game ends");
    checkPrivacy($sim);
    $finisher = $sim->datas(SPECTATOR)['finisherId'];
    check(Scoring::isComplete($sim->game->recipes->getChosen($finisher)->type, array_column($sim->datas(SPECTATOR)['players'][$finisher]['borscht'], 'type')), 'the first to finish stays complete');
    check(count($sim->game->bga->playerScore->values) === $playerCount, 'everyone is scored');

    return $sim;
}

/** Market exchanges follow the rulebook, including its two worked examples. */
function testExchange(): void
{
    $start = startTurn(...);
    $ids = static fn (array $cards, int ...$positions): array => array_map(static fn (int $i): int => $cards[$i]->id, $positions);
    $types = types(...);
    $potatoes = types(...array_fill(0, 6, 'Potato'));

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

/** Play a random playable special ingredient with random legal targets, or return null when there is none. */
function playRandomSpecial(Simulation $sim, int $playerId): ?string
{
    $manager = $sim->game->ingredients;
    $playable = $sim->args()['_private'][$playerId]['playableCardIds'];
    if ($playable === []) {
        return null;
    }
    $cardId = $playable[array_rand($playable)];
    $card = array_find($manager->getHand($playerId), fn ($card) => $card->id === $cardId);
    $borschts = array_filter(array_map(
        $manager->getBorscht(...),
        $sim->game->getRivals($playerId),
    ));
    switch (Material::ingredients()[$card->type]['name']) {
        case 'Hot Pepper':
            $targets = array_merge(...array_values($borschts));
            $target = $targets[array_rand($targets)];
            $owned = array_map(fn ($own) => $own->type, $manager->getBorscht($playerId));

            return $sim->state->actPlayHotPepper($card->id, $target->id, !in_array($target->type, $owned, true), $playerId);
        case 'Black Pepper':
            if ($borschts !== [] && mt_rand(0, 1)) {
                $targets = array_values(array_map(fn (array $cards): int => $cards[array_rand($cards)]->id, $borschts));

                return $sim->state->actPlayBlackPepperOnBorschts($card->id, $targets, $playerId);
            }
            try {
                return $sim->state->actPlayBlackPepperOnHands($card->id, $playerId);
            } catch (UserException) {
                return null; // every rival has an empty hand
            }
        case 'Ginger':
            return $sim->state->actPlayGinger($card->id, array_slice(ids($manager->getMarket()), 0, 2), $playerId);
        case 'Cinnamon':
            return $sim->state->actPlayCinnamon($card->id, $playerId);
        case 'Olive Oil':
            return $sim->state->actPlayOliveOil($card->id, $playerId);
        case 'Paprika':
            return $sim->state->actPlayPaprika($card->id, $playerId);
        default:
            throw new LogicException('FAILED: only special ingredients are playable');
    }
}

/** Take a random step: often an exchange or a free replacement, otherwise whatever the zombie code picks. */
function randomStep(Simulation $sim): ?string
{
    $playerId = $sim->game->activePlayerId;
    if ($sim->state->type === StateType::MULTIPLE_ACTIVE_PLAYER) {
        return $sim->state->zombie($sim->game->gamestate->multiactive[array_rand($sim->game->gamestate->multiactive)]);
    }
    if ($sim->state instanceof PlayerTurn) {
        if (mt_rand(0, 1) && ($next = playRandomSpecial($sim, $playerId)) !== null) {
            return $next;
        }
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
            check(!in_array($event['name'], ['cardsReceived', 'cardsLost'], true), 'cards entering or leaving a hand in secret are never announced');
            check($event['name'] !== 'cardsDrawn' || !isset($event['args']['cards']), 'drawn cards are never announced');
        }
        if ($event['kind'] === 'state') {
            check(array_diff(array_keys($event['args']), ['_private', 'canDraw', 'canReplaceMarket', 'count', 'effect', 'targetCardIds']) === [], 'only known public arguments');
        }
    }
}

/**
 * Play random legal moves. The zombie code picks many of them, so it is exercised too.
 *
 * @return list<Simulation> a new game starts when one ends before all steps are used
 */
function playGames(int $playerCount, int $steps): array
{
    $sims = [];
    for ($i = 0; $i < $steps; $i++) {
        if ($sims === [] || end($sims)->ended) {
            $sims[] = new Simulation($playerCount);
            foreach (end($sims)->game->playerIds as $playerId) {
                end($sims)->state->zombie($playerId);
                end($sims)->follow(null);
            }
        }
        end($sims)->follow(randomStep(end($sims)));
        end($sims)->checkInvariants();
    }
    array_walk($sims, checkPrivacy(...));

    return $sims;
}

mt_srand((int)(getenv('SEED') ?: 1));
testMaterial();
echo "ok material\n";
testIllegalActions();
echo "ok illegal actions\n";
testExchange();
echo "ok exchange\n";
foreach (['Scoring', 'FinalRound', 'PlayableSpecials', 'HotPepper', 'BlackPepper', 'Ginger', 'Cinnamon', 'OliveOil', 'Paprika'] as $name) {
    ('test' . $name)();
    echo "ok $name\n";
}
foreach (range(2, 7) as $playerCount) {
    testSetup($playerCount);
    $sims = playGames($playerCount, 400);
    $seen = [];
    foreach ($sims as $sim) {
        foreach ($sim->seen as $class => $count) {
            $seen[$class] = ($seen[$class] ?? 0) + $count;
        }
    }
    check(($seen[DiscardSurplus::class] ?? 0) > 0, 'the discard state was reached');
    foreach ([ReactToPepper::class, ResolvePepper::class, ChooseFromDiscard::class, ChooseFromDeck::class, PaprikaExchange::class] as $class) {
        check(($seen[$class] ?? 0) > 0, "$class was reached");
    }
    check(($seen[DiscardMarket::class] ?? 0) > 0, 'the Market discard state was reached');
    $reshuffles = 0;
    foreach ($sims as $sim) {
        $deckSizes = array_map(fn ($e) => $e['args']['piles']['deck'], array_values(array_filter($sim->events, fn ($e) => isset($e['args']['piles']))));
        foreach ($deckSizes as $i => $size) {
            $reshuffles += (int)($i > 0 && $size > $deckSizes[$i - 1]);
        }
    }
    playToTheEnd($playerCount);
    check($reshuffles > 0, 'the discard pile was reshuffled');
    echo "ok $playerCount players: 400 steps, {$seen[DiscardSurplus::class]} hand discards, {$seen[DiscardMarket::class]} Market discards, $reshuffles reshuffles\n";
}

if (isset($argv[1])) {
    $sim = new Simulation(2);
    $start = [101 => $sim->datas(101), SPECTATOR => $sim->datas(SPECTATOR)];
    foreach ([101, 102] as $playerId) {
        $sim->state->zombie($playerId);
        $sim->follow(null);
    }
    for ($i = 0; $i < 2000 && !$sim->ended; $i++) {
        $sim->follow(randomStep($sim));
    }
    $end = [101 => $sim->datas(101), SPECTATOR => $sim->datas(SPECTATOR)];
    file_put_contents($argv[1], json_encode(['start' => $start, 'events' => $sim->events, 'end' => $end], JSON_THROW_ON_ERROR));
}
