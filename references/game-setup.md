# Game setup

Apply the parent skill's gates and guidelines. Read the rules source and decision record. Inspect the existing item managers, globals, options, game entry point, viewer data, and supported player counts and variants.

## Define the components

- Establish stable definitions and printed attributes for cards, tiles, tokens, dice, board spaces, player aids, and other components used by the game. Use the rules and supplied component references. Record material uncertainties and continue with confirmed definitions.
- Keep shared definitions in the existing material data or appropriate manager. Give each physical copy its own item identity where the rules track it separately. Keep mutable location, order, owner, and state on the existing persisted items or globals. Separate rules data from art mappings.

## Read table options

Use [`gameoptions.jsonc`](https://doc.studio.boardgamearena.com/framework-documentation/back-end/table-options/) for any new table-option definitions needed by the supported rules. Read chosen values through [`bga->tableOptions`](https://doc.studio.boardgamearena.com/framework-documentation/back-end/main-game-logic/table-options/) and use the configured default as the fallback for a missing selection. Resolve a random option in game logic and publish the resolved value through the service. Keep option IDs stable and use the selected value directly without mirroring it in globals.

## Build the starting position

- Use the existing `setupNewGame` lifecycle and managers. Initialize players and storage before creating items, then apply the required stack construction, shuffles, deals, placements, starting resources and markers, and first-player rule. Follow the rules for each supported player count and option. Reuse existing setup code and framework randomization APIs.
- Keep storage registration in [item-managers](item-managers.md) and persisted non-item value definitions in [globals](globals.md). Use existing starting-state transitions. When a missing dependency or an interactive setup choice prevents a path from working, identify it and complete independent setup work. Implement player-facing setup decisions through [actions](actions.md). Recurring effects, including round-one preparation that repeats in later rounds, belong to [automatic-states](automatic-states.md).
- Update affected viewer data and its existing frontend consumers so the starting position can be reconstructed on refresh. Keep hidden definitions, shuffled order, and private allocations out of public payloads. Use the parent skill's live-update guidance for setup effects that occur after the interface loads.

## Verify and report

Check component counts, inventory and copy IDs, initial placement and resources, turn order, and constraints on randomized draws. Exercise relevant player counts and variants, including hidden information from another player and spectator view. For changed table options, verify the offered selections and defaults and the values used by setup. Lint and build as applicable. Distinguish checks using a fresh Studio table from static or fixture checks, and name any pending rule decisions or dependencies.
