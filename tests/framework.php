<?php

/**
 * Minimal in-memory stand-in for the parts of the BGA framework this game uses.
 * It lets the rules run without BGA Studio. It does not replace a playthrough on Studio.
 */

declare(strict_types=1);

namespace {
    /** Same contract as the framework: marks text for translation and returns it. */
    function clienttranslate(string $text): string
    {
        return $text;
    }

    /** Same contract as the framework: a random integer, both bounds included. */
    function bga_rand(int $min, int $max): int
    {
        return mt_rand($min, $max);
    }
}

namespace Bga\GameFramework {
    enum StateType: string
    {
        case ACTIVE_PLAYER = 'activeplayer';
        case MULTIPLE_ACTIVE_PLAYER = 'multipleactiveplayer';
        case GAME = 'game';
    }

    class UserException extends \Exception
    {
    }

    class Bga
    {
        public object $notify;
        public object $globals;
        public object $itemManagerFactory;
        public object $playerScore;
        public object $playerScoreAux;
    }

    /** Records notifications instead of sending them. */
    class FakeNotify
    {
        /** @var list<array{to: ?int, name: string, args: array}> */
        public array $sent = [];
        private array $decorators = [];

        public function alwaysMergePrivate(): void
        {
        }

        public function addDecorator(callable $fn): void
        {
            $this->decorators[] = $fn;
        }

        public function all(string $name, string $message = '', array $args = []): void
        {
            $this->record(null, $name, $message, $args);
        }

        public function player(int $playerId, string $name, string $message = '', array $args = []): void
        {
            $this->record($playerId, $name, $message, $args);
        }

        private function record(?int $to, string $name, string $message, array $args): void
        {
            foreach ($this->decorators as $fn) {
                $args = $fn($message, $args);
            }
            preg_match_all('/\$\{(\w+)}/', $message, $placeholders);
            foreach ($placeholders[1] as $placeholder) {
                if (!isset($args[$placeholder])) {
                    throw new \LogicException("$name: no argument for $placeholder");
                }
            }
            $this->sent[] = ['to' => $to, 'name' => $name, 'args' => $args];
        }
    }

    /** Stores JSON, like the framework: associative arrays come back as objects. */
    class FakeGlobals
    {
        private array $values = [];

        public function get(string $name, mixed $defaultValue = null): mixed
        {
            return isset($this->values[$name]) ? json_decode($this->values[$name]) : $defaultValue;
        }

        public function set(string $name, mixed $value): void
        {
            $this->values[$name] = json_encode($value, JSON_THROW_ON_ERROR);
        }
    }

    /** Built-in score counters, without their notifications. */
    class FakePlayerCounter
    {
        /** @var array<int, int> */
        public array $values = [];

        public function set(int $playerId, int $value): int
        {
            return $this->values[$playerId] = $value;
        }
    }

    /** Active player bookkeeping. */
    class FakeGamestate
    {
        /** @var int[] */
        public array $multiactive = [];
        public ?string $next = null;
        public int $mainStateId = 0;

        public function __construct(private Table $table)
        {
        }

        public function getCurrentMainStateId(): int
        {
            return $this->mainStateId;
        }

        /** Multiactive states only: the single active player is tracked by the table. */
        public function isPlayerActive(int $playerId): bool
        {
            return in_array($playerId, $this->multiactive, true);
        }

        public function setAllPlayersMultiactive(): void
        {
            $this->multiactive = $this->table->playerIds;
        }

        /** @param int[] $playerIds */
        public function setPlayersMultiactive(array $playerIds, string $nextState, bool $exclusive = false): bool
        {
            $this->multiactive = $exclusive ? $playerIds : array_values(array_unique([...$this->multiactive, ...$playerIds]));
            if ($this->multiactive === []) {
                $this->next = $nextState;
            }

            return $this->multiactive === [];
        }

        public function setPlayerNonMultiactive(int $playerId, string $nextState): bool
        {
            $this->multiactive = array_values(array_diff($this->multiactive, [$playerId]));
            if ($this->multiactive === []) {
                $this->next = $nextState;
            }

            return $this->multiactive === [];
        }
    }

    abstract class Table
    {
        public Bga $bga;
        public FakeGamestate $gamestate;
        /** @var int[] */
        public array $playerIds = [];
        public ?int $activePlayerId = null;

        public function __construct()
        {
            $this->bga = new Bga();
            $this->bga->notify = new FakeNotify();
            $this->bga->globals = new FakeGlobals();
            $this->bga->playerScore = new FakePlayerCounter();
            $this->bga->playerScoreAux = new FakePlayerCounter();
            $this->bga->itemManagerFactory = new Components\ItemManagerFactory();
            $this->gamestate = new FakeGamestate($this);
        }

        public static function DbQuery(string $sql): void
        {
        }

        public function getGameinfos(): array
        {
            return ['player_colors' => array_fill(0, 12, '000000')];
        }

        public function reattributeColorsBasedOnPreferences(array $players, array $colors): void
        {
            $this->playerIds = array_keys($players);
        }

        public function reloadPlayersBasicInfos(): void
        {
        }

        public function loadPlayersBasicInfos(): array
        {
            return array_fill_keys($this->playerIds, []);
        }

        public function getPlayerNoById(int $playerId): string
        {
            return (string)(array_search($playerId, $this->playerIds, true) + 1);
        }

        public function getPlayerNameById(int $playerId): string
        {
            return "Player $playerId";
        }

        public function getActivePlayerId(): string
        {
            return (string)$this->activePlayerId;
        }

        public function activeNextPlayer(): int
        {
            $index = array_search($this->activePlayerId, $this->playerIds, true);
            $next = $index === false ? 0 : ($index + 1) % count($this->playerIds);

            return $this->activePlayerId = $this->playerIds[$next];
        }

        public function getPlayerAfter(int $playerId): int
        {
            $index = array_search($playerId, $this->playerIds, true);

            return $this->playerIds[($index + 1) % count($this->playerIds)];
        }

        public function giveExtraTime(int $playerId): void
        {
        }
    }
}

namespace Bga\GameFramework\Actions\Types {
    #[\Attribute]
    class IntArrayParam
    {
    }
}

namespace Bga\GameFramework\States {
    #[\Attribute]
    class PossibleAction
    {
    }

    abstract class GameState
    {
        public object $bga;
        public object $gamestate;

        public function __construct(
            \Bga\GameFramework\Table $game,
            public int $id,
            public \Bga\GameFramework\StateType $type,
            public string $description = '',
            public string $descriptionMyTurn = '',
            public bool $updateGameProgression = false,
        ) {
            $this->bga = $game->bga;
            $this->gamestate = $game->gamestate;
        }

        public function getRandomZombieChoice(array $choices): mixed
        {
            return $choices[mt_rand(0, count($choices) - 1)];
        }
    }
}

namespace Bga\GameFramework\Helpers {
    class Collection extends \ArrayObject
    {
        public function values(): array
        {
            return array_values($this->getArrayCopy());
        }
    }
}

namespace Bga\GameFramework\Components {
    class ItemManagerFactory
    {
        public function createItemManager(string $className, array $locations = []): ItemManager\ItemManager
        {
            return new ItemManager\ItemManager($className, $locations);
        }
    }
}

namespace Bga\GameFramework\Components\ItemManager {
    use Bga\GameFramework\Helpers\Collection;

    #[\Attribute]
    class Item
    {
        public function __construct(public ?string $tableName = null)
        {
        }
    }

    enum ItemFieldKind: string
    {
        case ID = 'id';
        case LOCATION = 'location';
        case ORDER = 'order';
    }

    #[\Attribute]
    class ItemField
    {
        public function __construct(public ?ItemFieldKind $kind = null, public int $locationIndex = 0)
        {
        }
    }

    class ItemLocation
    {
        public function __construct(public string $name, public ?string $autoReshuffleFrom = null)
        {
        }
    }

    /** Keeps items in memory, following the documented order rules: the highest order is the top. */
    class ItemManager
    {
        /** @var array<int, object> */
        public array $items = [];
        /** @var array<string, ItemLocation> */
        private array $locations = [];

        /** @param ItemLocation[] $locations */
        public function __construct(private string $className, array $locations)
        {
            foreach ($locations as $location) {
                $this->locations[$location->name] = $location;
            }
        }

        public function initDb(): void
        {
        }

        public function createItems(array $rows): void
        {
            $copies = [];
            foreach ($rows as $row) {
                $number = $row['item_nbr'] ?? 1;
                unset($row['item_nbr']);
                array_push($copies, ...array_fill(0, $number, $row));
            }
            shuffle($copies);
            foreach ($copies as $row) {
                $item = new $this->className();
                $item->id = count($this->items) + 1;
                $item->type = $row['type'];
                $this->place($item, $row['location']);
                $this->items[$item->id] = $item;
            }
        }

        public function shuffle(string|array $location): void
        {
            $items = $this->getItemsInLocation($location)->values();
            shuffle($items);
            foreach ($items as $order => $item) {
                $item->order = $order;
            }
        }

        public function pickItems(int $number, string|array $from, string|array $to): Collection
        {
            $picked = [];
            while (count($picked) < $number) {
                $item = $this->getItemOnTop($from);
                if ($item === null) {
                    $source = $this->locations[((array)$from)[0]]->autoReshuffleFrom;
                    if ($source === null || $this->countItemsInLocation($source) === 0) {
                        break;
                    }
                    $this->moveAllItemsInLocation($source, $from);
                    $this->shuffle($from);
                    continue;
                }
                $this->moveItem($item, $to);
                $picked[$item->id] = $item;
            }

            return new Collection($picked);
        }

        public function moveItem(object $item, string|array $to): void
        {
            $this->place($item, $to);
        }

        public function moveItems(array $items, string|array $to): void
        {
            foreach ($items as $item) {
                $this->place($item, $to);
            }
        }

        public function moveAllItemsInLocation(string|array $from, string|array $to): void
        {
            $this->moveItems($this->getItemsInLocation($from)->values(), $to);
        }

        public function getItemsInLocation(string|array $location): Collection
        {
            $location = (array)$location;
            $found = array_filter($this->items, static fn (object $item): bool => $item->location === $location[0]
                && (!isset($location[1]) || $item->locationArg === $location[1]));
            uasort($found, static fn (object $a, object $b): int => $a->order <=> $b->order);

            return new Collection($found);
        }

        public function countItemsInLocation(string|array $location): int
        {
            return count($this->getItemsInLocation($location));
        }

        public function getItemOnTop(string|array $location): ?object
        {
            $items = $this->getItemsInLocation($location)->values();

            return $items === [] ? null : $items[count($items) - 1];
        }

        private function place(object $item, string|array $location): void
        {
            $location = (array)$location;
            if (!isset($this->locations[$location[0]])) {
                throw new \LogicException("Unknown location $location[0]");
            }
            $orders = array_map(static fn (object $other): int => $other->order, $this->getItemsInLocation($location)->values());
            $item->location = $location[0];
            $item->locationArg = $location[1] ?? null;
            $item->order = $orders === [] ? 0 : max($orders) + 1;
        }
    }
}
