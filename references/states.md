# Workflow states

Run the parent skill's gates and read the complete project rules before designing states. Inspect the target skeleton's backend state examples, frontend state example, main Game classes, framework declarations, and build configuration. Adapt their current conventions rather than copying assumed framework code.

Create or adapt the states intended for the agreed implementation scope, preserving existing behavior when adding content to a playable game. Name backend and frontend classes, action methods, state titles, and buttons for their actual role in the game. Keep implementation-stage wording such as “simulation” or “prototype” in developer comments and reports. New prototype actions only advance the workflow; do not replace implemented actions with stubs. Later [Actions](actions.md), [Automatic states](automatic-states.md), and [Scoring](scoring.md) workflows complete those states.

## Derive the state graph

Map setup, rounds/phases, player choices, automatic resolution, player rotation, simultaneous/private choices where required, and game end. Base the graph on the rules, including optional actions, passes, repeated turns, and meaningful branches. Group actions into states according to who can act and when; do not create one state per rulebook sentence.

Make the proposed graph reviewable with a compact table of state, acting player(s), actions, and destinations. Cite rule pages for decisions that are difficult to assess. When the rules or state design leave material doubt, ask the user and wait for that decision before implementing the affected flow. A clear graph does not need an extra approval gate.

Let players traverse the intended workflow before pieces, resources, decks, scoring, and legality checks are implemented. When a transition depends on missing game data, label the temporary buttons with the outcomes they select, such as “Start next round” and “End game”. Put these controls in an appropriate player state and keep automatic transitions in automatic states. Make game end reachable and require player interaction before cycling back through the round.

## Backend

- Create state classes in the skeleton's state directory, normally `modules/php/States/`, using the project's namespace, unique IDs, `StateType`, and the existing `GameState` constructor/lifecycle conventions.
- Add `act...` methods with `#[PossibleAction]` for player actions, following the skeleton's autowired action pattern. Each action is a stub that only transitions to its intended destination, normally by returning the next state class. Do not implement the actual game action, modify resources, award points, emit fake gameplay notifications, or require imaginary cards or pieces.
- Keep the minimal framework bookkeeping required for a functioning workflow: initialize/rotate the active player, activate simultaneous participants, and mark a participant complete before leaving a simultaneous phase. In simultaneous states, wait until the required participants finish rather than letting the first caller advance everyone. Verify the relevant APIs using helpers and public documentation. This bookkeeping is the only exception to transition-only action bodies.
- Automatic states perform only workflow bookkeeping and transition. Connect `setupNewGame` to the first intended state while preserving necessary player initialization. Connect the final state to the skeleton's framework game-end entry point without implementing scoring.
- Provide zombie handling that follows an available stub action or safe transition and cannot stall the workflow. Use the supplied zombie player ID rather than a browser current-player lookup.
- Remove or adapt sample-state references that would conflict with the new graph. Do not retain sample card/counter logic as a dependency of the new states. Keep unrelated project code intact.

## Frontend

Create a matching frontend state class for every game-owned backend state, including minimal lifecycle classes for automatic states when they have no buttons. Framework-owned setup/end states do not require duplicate implementations. Register each class using the exact backend state name and the skeleton's registration API.

**If the game root contains `src/`, use TypeScript:** create a separate `.ts` file for each frontend state alongside the existing TypeScript state example, following its imports, types, and directory conventions. Wire imports and registrations in the maintained Game TypeScript source. If `src/` exists but its source layout is unclear, inspect the build configuration and ask if necessary; do not fall back to editing generated JS.

**Otherwise, use JavaScript:** create the frontend state classes next to the example state class in the existing `Game.js`, normally `modules/js/Game.js`, and register them in that Game class. Do not add a TypeScript toolchain.

For player states, add buttons named for the game actions or outcomes they represent. Use the skeleton’s status-bar and action APIs, typically `bga.statusBar.addActionButton` and `bga.actions.performAction("act...")`. Each button calls its backend action stub so the server controls advancement. Use the project’s translation conventions for titles and labels, and keep inputs independent of unimplemented game material.

Show actionable buttons only to eligible active players. Follow the skeleton's lifecycle for cleanup, reloads, and activation changes; simultaneous players who have finished must lose their controls. Spectators and inactive players see the state description without actionable buttons.

Run the existing TypeScript/build task when using `src/`, and regenerate runtime outputs according to project conventions. Do not hand-patch generated JavaScript. Report the concrete blocker if dependencies or build tools prevent this.

## Verify

Lint changed PHP and run the project's applicable build/type/syntax checks. Inspect the resulting graph and wiring: unique IDs and names, resolvable destinations, first-state setup, matching frontend registrations, action names, active-player rotation, simultaneous completion, zombie paths, and a reachable framework game end. Every temporary button must have a backend handler. Check the generated names, titles, and labels for implementation-stage wording.

When a runnable Studio table is available within the authorized workflow, exercise setup, a full turn/round, important branches, simultaneous actions, refresh, and game end. Otherwise provide a concise manual route through the buttons and state explicitly that runtime behavior remains untested. Do not claim a working playthrough based on lint alone, or publish/deploy just to validate the states.
