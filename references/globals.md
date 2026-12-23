# Globals

Apply the parent skill's rules and Git gates. Read the project rules, game-specific instructions, and existing setup, states, item models/managers, counters, options, and global usage.

Selecting `globals` authorizes creating all globals needed for the game's supported rules and variants. Unlike `item-managers`, this workflow does not stop at a proposal list or require users to name each variable. Ask when a material requirement, initial value, scope, or representation is uncertain; do not invent gameplay decisions.

## Identify persisted data

Derive the complete set of data that must survive separate requests and game reloads but does not belong to an item. Examples include the current round, starting player for a round, a selected trump suit, or a round-level flag, only when the rules need them.

Make the inventory reviewable with a compact table: global key, purpose, type, initial value, lifetime/reset point, and visibility. Distinguish game-wide values from per-player values. Explain any global tied to a non-obvious rule. A clear inventory needs no extra approval before implementation.

- Keep item identity, location, order, and properties in their item model/manager, including references and choices that are already represented there. Do not create parallel globals for the same authoritative data.
- Reuse framework state, active-player tracking, options, score services, and existing counters rather than mirroring them in globals. Do not use statistics as authoritative gameplay state.
- Do not persist values that can be reliably derived from existing authoritative data, temporary request variables, or frontend display state. A round number is gameplay state, whereas an item's current location belongs to the item manager.
- Include per-player non-item state when required, using the project's established persisted representation and a consistent, documented player identifier. Avoid confusing player IDs and player numbers. For a new persisted integer counter, prefer [`bga->counterFactory`](https://doc.studio.boardgamearena.com/framework-documentation/back-end/main-game-logic/counter-factory/) when its lifetime and visibility fit. Use a `TableCounter` for table-wide values and a `PlayerCounter` for per-player values.
- Reuse valid existing globals. Preserve their persisted key names and consumers; do not duplicate or rename established keys just for style.

## Create and initialize globals

Use the framework's persisted globals service, normally `$this->bga->globals`, following the target project's conventions and verified APIs. Read relevant declarations in its `_ide_helper.php` and the public [globals documentation](https://doc.studio.boardgamearena.com/framework-documentation/back-end/main-game-logic/globals/) as needed. No private source checkout is required.

Define stable, meaningful key constants and typed accessors where they help keep callers consistent, using the project's existing Game/helper structure. Do not add PHP traits or create a second persistence system, custom SQL table, or legacy numbered game-state labels for these globals. Verify supported serialization before persisting structured values; do not store live service objects or manager instances.

Initialize each required value during `setupNewGame`, after any player or item initialization it depends on. Use real, rules-based initial values for supported player counts/options. If a global derives from a setup result, such as a selected starting player, initialize it from that result once the [game-setup workflow](game-setup.md) supplies it. Values meaningful only after a later choice may start at a documented unset/null value when the API supports it; do not fabricate a choice. Reads with fallback defaults alone do not initialize persisted storage. Do not reset globals in constructors, `getAllDatas`, refresh handlers, or state re-entry merely to make them exist.

For framework counters, create the service-backed instance in the Game constructor and initialize its storage during `setupNewGame`. When a counter is displayed, use its framework binding with `ebg.counter` where visibility permits. Filter viewer snapshots. For a player counter that can be private or hidden, use visibility-aware individual updates or suppress bulk `setAll` notifications and send updates only to authorized recipients. Handle visibility changes explicitly. See [PlayerCounter visibility](https://doc.studio.boardgamearena.com/framework-documentation/back-end/libs/playercounter/).

Record each value's intended update/reset lifecycle in concise code documentation or its accessor documentation. Add focused getters/setters/reset helpers when useful, but keep this workflow scoped to defining and initializing persisted data. It does not implement complete turn/round logic, scoring, or effects. Existing prototype action handlers stay transition-only; do not insert gameplay mutations into them. Report lifecycle updates that remain for later gameplay implementation instead of claiming those mechanics are complete.

If a real existing consumer needs a narrowly necessary reference to an initialized value, keep names/types consistent and preserve its behavior. Do not introduce speculative frontend consumers or expose hidden globals to all players. If frontend data exposure is explicitly needed, filter it for the viewer and keep maintained TypeScript and generated output consistent with the existing build.

For a new skeleton, initialize new games without introducing unsolicited live-table migrations. If actual in-progress games need the new globals, identify that compatibility requirement and use the project's established migration mechanism within the authorized scope; never reset their current progress.

## Verify and report

Lint changed PHP and run relevant existing static checks. Inspect that every required non-item persisted value is accounted for, keys are unique, initial values match declared types, initialization occurs once per new game, player identifiers are consistent, and existing consumers still resolve. Verify option/player-count-dependent defaults and null handling. If frontend sources changed, run the existing build.

When an authorized fresh Studio table is available, verify persisted initial values and that refreshing preserves them. Otherwise report that persistence/runtime initialization remains untested. List created/reused globals, changed files, checks, and any unresolved rule questions or deferred lifecycle logic. Do not deploy, push, or claim gameplay implementation merely because globals now exist.
