# Actions

Apply the parent skill's rules and Git gates and its BGA guidelines requirement. Inspect the rules, game-specific instructions, all player/private states, existing `act...` stubs, `getArgs` move generation, item managers, globals, viewer data, and rendered layout. Selecting `actions` authorizes replacing prototype action stubs with actual effects and transitions for each player decision in the state graph. Earlier workflows' transition-only constraints describe the prototype stage; they do not prevent this selected workflow from implementing actions.

## Connect each legal action

Map every possible player action to its eligible participant, frontend trigger, submitted parameters, backend handler, persisted effects, and destination. Include passes, confirmations, optional branches, and simultaneous/private decisions where the rules allow them. Ask about uncertain rules or missing destinations rather than inventing mechanics.

- Use the board for target selection. Highlight eligible pieces, spaces and labelled placeholders before hover. Reuse stock selection or existing click handlers. If clicking a piece fully specifies an immediate action, allow direct play without a redundant button.
- Put basic commands and confirmations in the native status bar with `bga.statusBar.addActionButton`, including actions on a selected piece. For example, selecting a property shows Buy with its price and Auction in the status bar. If the state already identifies the target, show its actions immediately on entry and refresh. Avoid duplicating commands in the game area.
- Keep the bar compact by showing only the current target’s legal actions. Allow switching targets or returning to the main choices without submitting. Keep complex inputs such as trade terms, bid amounts and long option lists near the relevant components. Preserve the server's original choice identifiers when filtering.
- Support necessary multi-step selections, target choices, or confirmation without submitting incomplete inputs. Keep local selection distinct from persisted game data and clear it when the state or player eligibility changes.
- Show or enable actions only for the participant eligible in that state, using current `getArgs` choices, including merged private fields. Handle absent private fields for inactive players and spectators. In simultaneous states, update controls when a player becomes active/inactive. Remove listeners/highlights on leaving and avoid duplicate handlers after refresh or state re-entry.
- Bind controls after any asynchronous stock population. On later state entries, reconcile the specific stock that contains selectable pieces from authoritative state arguments when necessary. Use the rendered board to verify that every legal choice has a reachable control, including newly revealed pieces.
- Submit through the project's modern action API, normally `bga.actions.performAction`, preserving its normal action checks and interface locking. Use maintained TypeScript when `src/` exists; otherwise follow the existing Game.js state structure. Do not bypass eligibility checks to make a click work.

Retire simulation buttons and prototype outcome-selection controls as real actions replace them. Do not remove a prototype path until its rules-based replacement is available. Report remaining simulation paths and their blockers explicitly.

## Implement authoritative effects

Use state-owned `act...` methods with `#[PossibleAction]`, following the project's autowired signatures, framework declarations, and public [state-class documentation](https://doc.studio.boardgamearena.com/framework-documentation/back-end/game-state-classes/) and [action documentation](https://doc.studio.boardgamearena.com/framework-documentation/back-end/main-game-logic/actions/).

Use native parameter types for submitted values and documented action attributes for constraints such as bounds, allowed values, or array shape. Inject `int $currentPlayerId` for the requester and use `int $activePlayerId` only in single-active states that need the active player. Send only game inputs from the client. Where the rules let a player choose another player, validate that target independently.

Validate state eligibility, actor identity, ownership, all submitted values, and current legality on the backend before mutation. Share move-generation logic with state arguments. Framework argument checks cover input shape and declared constraints, so also check the game's current rules before applying an effect. Keep validation consistent with `getArgs`, including hidden information and simultaneous decisions. Reject stale/illegal choices without partial effects.

Apply the action's rules-based effects through the associated item manager and/or persisted globals (or an existing authoritative framework service where appropriate). For example, playing a card moves that actual card through its manager; a pass updates a pass flag only if the rules require one. Do not duplicate item properties in globals or introduce frontend-only authoritative state. Keep item behavior in its manager and shared persisted state in its existing owner. Update the relevant lifecycle globals that the selected actions now require.

After successful effects, perform the intended transition using the project's state-class conventions. Support actions that remain in the same state, player rotation, phase branches, and simultaneous completion; one participant finishing must not prematurely finish everyone. Use actual game data for implemented branch decisions, replacing prototype choices for those branches.

Apply the parent skill's data-contract instructions to all changed actions. If the full `layout` workflow is also selected, connect actions to existing elements where possible and finish any remaining bindings once those elements exist. Report missing foundational managers, globals, or states and continue the independent work. Identify any action or transition depending on unfinished automatic resolution as incomplete.

When also selected, [Automatic states](automatic-states.md) and [Scoring](scoring.md) complete those mechanics in the table's order. Recheck the affected action paths afterwards; do not report a temporary dependency as a finished game path.

## Synchronize action effects

Apply the parent skill’s [live game update guidance](../SKILL.md#live-game-updates) for the effects implemented here. Use authoritative state arguments for the stock reconciliation needed to keep controls reachable on state entry.

## Implement zombie choices

For each affected player state, update its zombie callbacks in the same change as the actions. Inspect the state classes, actions, legal-move helpers, and `getArgs`, including associated PRIVATE states. Report missing game-owned state classes as dependencies. Read the project's helpers and public [Zombie Mode](https://doc.studio.boardgamearena.com/framework-documentation/back-end/zombie-mode/) and [state zombie callback](https://doc.studio.boardgamearena.com/framework-documentation/back-end/game-state-classes/#function-zombie) documentation.

Fill or upgrade `zombie` in affected ACTIVE_PLAYER states, PRIVATE states, and MULTIPLE_ACTIVE_PLAYER states without associated PRIVATE states. A multiactive parent with PRIVATE states must have an empty zombie callback: implement choices only in the appropriate PRIVATE callbacks, including dynamically initialized private states. Do not add a parent pass/deactivation/dispatch that would execute alongside private zombie handling. GAME states need no zombie callback.

Leave existing random or more capable legal behavior intact. Replace skip-only behavior with a random legal player move when choices exist. Preserve genuine no-move handling, forced actions, and cases where passing is the only legal action. Ask about missing rules or unresolved fallbacks instead of inventing a move.

Prefer documented injected `array $args` in `zombie(int $playerId, array $args)` to obtain existing legal choices. Inspect their actual shape and the PHP private recipient map: frontend private merging does not imply that PHP arguments are merged. Otherwise reuse the existing legal-move helper for that zombie player. Do not choose from every item/space when only some are legal, or change public/private argument visibility just to obtain zombie choices.

Use inherited `getRandomZombieChoice` on a numerically indexed list of legal values. Normalize sparse lists with `array_values`; choose map keys if those keys are the action's IDs, or records if the action needs records. For multiple parameters, select a complete legal combination instead of independently choosing incompatible inputs. Guard empty lists; never cast a missing choice to ID 0. Do not duplicate the framework RNG, add traits, retry random invalid input, or swallow validation errors.

Call the existing `act...` handler once with the chosen move, the zombie's supplied player ID where its signature expects an actor, and every other required parameter. Internal PHP calls do not perform automatic magic-parameter injection. Respect actual parameter types and distinguish actor, private-state owner, targets, IDs, and player numbers. Do not identify the zombie through `getCurrentPlayerId`/`getCurrentPlayerName`: zombie execution has no browser requester.

Preserve the handler's validation, manager/global effects, notifications, and transitions rather than duplicating them in zombie code. Propagate supported returned redirects/results, or call and return normally for a void action. Preserve simultaneous completion: one zombie cannot finish other participants. PRIVATE transitions must use the appropriate per-player transition mechanism (such as `nextPrivateState`), not a returned private destination interpreted as a main-state redirect. Never append a skip that advances again after the action already transitioned.

If request-only assumptions prevent safe internal calls, make only a justified local adjustment preserving human authorization checks, or report the blocker. Do not globally disable action checks. Treat transition-only handlers and missing legal-move data as dependencies. Keep a safe existing fallback until the corresponding actions and legal choices are available.

If legal moves cannot be computed yet, preserve the existing safe fallback and report the dependency. A missing move generator is different from a verified empty list. Use a no-move branch only when the rules or existing workflow define one for that position.

## Verify and report

Check where actions render. Select two different targets, clear the selection, and revisit a state with a predefined target. Verify that the status bar updates without duplicate or stale commands, submits the correct target, and clears on deactivation or exit.

Lint PHP and run applicable type/build checks. Add focused tests where meaningful for nontrivial legality/effects: legal and illegal choices, wrong actor/ownership, stale or duplicate submissions, affected item/global values, and resulting transitions. Cover simultaneous completion and zombie paths where relevant. Verify that `getArgs` remains consistent after mutations and `getAllDatas` reconstructs the resulting position without leaking hidden data.

For zombie callbacks, check zero/one/multiple legal choices, sparse/ID-keyed data, full move combinations, strict types, private ownership, and multiactive completion with others still active. Verify the action runs exactly once with the correct actor, no requester context, and preserved transitions/notifications. Confirm multiactive parents with private states stay empty. Report upgraded/preserved callbacks, legal-choice sources, no-move behavior, checks, and untested runtime paths.

When a runnable Studio table is available, exercise visible-piece actions and status-bar actions on first load and after a turn change. Check database effects, state transitions, and refresh behavior. Use a browser fixture with staged stock population when Studio is unavailable, and report Studio interaction as untested. Report implemented actions per state, their triggers, persisted effects, live updates, checks, and unresolved dependencies. Do not deploy or publish.
