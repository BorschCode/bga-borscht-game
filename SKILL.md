---
name: create-bga-game-project
description: "Create a BGA game from its skeleton and rules through selectable setup, rules analysis, gameplay, interface, art, scoring, review, testing, and polish workflows following BGA guidelines. List workflows by default."
---

# Create BGA game project

## Select workflows

For invocation alone or an unqualified creation request, list the unnumbered workflows under Prepare, Build, and Verify & polish. Recommend running each applicable workflow one at a time in the listed order, starting with `prerequisites` and reviewing each result before selecting the next workflow. Include the first playable turn as a milestone in Build. Wait for an explicit selection before editing.

An explicit selection by name or intent authorizes those workflows. Run selected workflows in the order listed across the three groups. An explicit "all" selects all workflows, subject to the scope rules below. Resolve phrases like "both workflows" from context. Work in the existing game skeleton.

### Prepare

| Workflow | Result | Instructions |
| --- | --- | --- |
| `prerequisites` | Establish implementation scope, link the official PDF and create a complete `RULES.md`, record the frontend language, project instructions and available BGG IDs, and initialize Git if needed | [Prerequisites](references/prerequisites.md) |
| `rules-analysis` | Analyze game flow and exceptions, record open questions and confirmed interpretations, and link the record from AGENTS.md | [Rules analysis](references/rules-analysis.md) |
| `gameinfos` | Edit the game's metadata using its rules and confirmed information | [Game information](references/gameinfos.md) |

### Build

| Workflow | Result | Instructions |
| --- | --- | --- |
| `states` | Create the game’s backend and frontend states with transition-only actions | [Workflow states](references/states.md) |
| `item-managers` | Suggest item types by default; create a manager only for explicitly selected types | [Item managers](references/item-managers.md) |
| `globals` | Create and initialize all required persisted game data that belongs outside items | [Globals](references/globals.md) |
| `game-setup` | Define game components and build the rules-based starting position for a fresh table | [Game setup](references/game-setup.md) |
| `actions` | Implement validated player actions, controls, effects, transitions, and zombie choices | [Actions](references/actions.md) |
| `automatic-states` | Implement round preparation, automatic resolution, cleanup, round changes, and player rotation | [Automatic states](references/automatic-states.md) |
| `scoring` | Implement scoring, end conditions, tie-breaks, and framework final results | [Scoring](references/scoring.md) |
| `getGameProgression` | Compute rules-based progression between 0 and 100, including progress within rounds with multiple actions | [Game progression](references/game-progression.md) |
| `statistics` | Propose interesting game statistics; implement only the user-approved set | [Statistics](references/statistics.md) |
| `layout` | Recreate the physical game's arrangement with labelled placeholders and frontend classes for displayed item managers, player tables, and main boards | [Layout](references/layout.md) |
| `game-art` | Extract supplied art, deduplicate sprites, replace mapped placeholders, and list remaining placeholders | [Game art](references/game-art.md) |

### Verify & polish

| Workflow | Result | Instructions |
| --- | --- | --- |
| `rule-review` | Compare implementation against the official rules and report findings before fixes | [Rule review](references/rule-review.md) |
| `testing` | Test rules, complete games, privacy, zombie behavior, and display consistency | [Testing](references/testing.md) |
| `tooltips` | Add translated component, symbol, action, and scoring explanations | [Tooltips](references/tooltips.md) |
| `polish` | Improve responsive layout, themes, readability, feedback, and guideline compliance | [Polish](references/polish.md) |

### Workflow scope

- Apply selected workflows to the agreed implementation scope recorded in the game's `AGENTS.md`. A basic game may be implemented first; later selections can add excluded expansions, variants, solo mode, or other content to the existing implementation using the same workflows. Reconcile the requested scope with the recorded scope and update it when the user explicitly expands it. Inspect and preserve existing behavior while adapting the selected workflows to the additional content. An "all" selection covers all workflows within the agreed scope, not automatically all content in the rulebook.
- Check dependencies against the existing project. Report missing inputs and continue independent work. Leave unselected workflows, scaffold creation, and checkout copying outside the scope. `rules-analysis` is optional for implementation. `states` needs suitable game metadata. `item-managers` and `globals` can run without `states`. `globals` can run without item managers. `game-setup` uses existing managers and globals.
- Even with "all", `item-managers` implements only explicitly selected types, `statistics` implements only user-approved metrics, and `game-art` requires a folder of user-supplied originals. Ask for the folder if missing. Use only the supplied originals for art.
- `rule-review` reports findings. `testing` may write tests. Gameplay fixes from either workflow require a scoped request.
- Prototype limits apply to the workflow that creates them. Complete gameplay in its selected owning workflow. Recheck paths held up by a dependency completed later in the same run, such as automatic resolution awaiting scoring.

## Mandatory gates for game implementation

Locate the game root and read applicable instructions. Before editing in implementation workflows or `rules-analysis`, check both gates. A selected [prerequisites workflow](references/prerequisites.md) may prepare missing inputs and recheck them.

- A readable `RULES.md` covering the intended edition and variants must be available and linked from `AGENTS.md`. Relative links resolve from that file.
- Run `git -C <game-root> rev-parse --show-toplevel` and `git -C <game-root> status --short`. Git must resolve to the game root, including linked worktrees.

If a gate fails, stop implementation and rules-analysis edits and direct the user to `prerequisites` as appropriate. Preserve working-tree changes. Git initialization belongs to `prerequisites`. A remote, BGG IDs, and extra game-specific instructions are optional. Configuring a remote, staging, committing, or pushing requires separate authorization.

## Read the project rules

Use the `RULES.md` linked by the project instructions as the rules source, alongside any linked analysis record. Ask about material ambiguities or missing details; do not open or require the original PDF during these workflows. If `RULES.md` is missing, unreadable, incomplete, or covers the wrong edition, stop affected work and direct the user to select [prerequisites](references/prerequisites.md) to create or refresh it from the official PDF. Continue independent work where possible.

## Shared rules analysis and decisions

Read any analysis record linked from `AGENTS.md` with the project rules. Reuse confirmed decisions within their edition and variant scope. Resolve conflicts with the official rules or project instructions and leave open decisions pending. Ask the user about material uncertainty in rules, variants, metadata, or state design. Continue independent work while waiting for an explicit answer.

During implementation, update an existing record with newly found questions and user-confirmed answers. Include rule references and affected mechanics. Keep the link and scope in `AGENTS.md` concise. Read-only workflows report proposed edits. Creating the analysis record belongs to the selected `rules-analysis` workflow.

### Research rules clarifications

For unresolved rule questions, search the game's BoardGameGeek Rules forum before asking the user. Locate the game by its confirmed link or ID in `AGENTS.md` or metadata, or by title and publisher. Search for the mechanic using relevant component names and synonyms.

Prefer designer or publisher answers and official errata that match the edition and variant. Treat community suggestions as leads. Record the direct source in the existing decision record when edits are in scope. If research is inconclusive, unavailable, or conflicts with an established decision, summarize the result and ask the user. Reuse answers already confirmed.

## BGA guidelines

Read and apply the [BGA Studio UX/UI guidelines](https://doc.studio.boardgamearena.com/framework-documentation/guidelines/) before implementation.

## Portable sources of truth

Start with the game's skeleton examples, namespaces, configuration, and build files. Verify APIs against its `_ide_helper.php` and `bga-framework.d.ts`. Treat these as declarations and leave them intact when troubleshooting. Consult [public BGA Studio documentation](https://doc.studio.boardgamearena.com/) for lifecycle and API details the project cannot establish. If a necessary sample or declaration is missing, consult the docs or ask for the file. The [development environment setup guide](https://doc.studio.boardgamearena.com/get-started/vscode-setup/) covers refreshing helpers. Keep workflows independent of private framework or library sources and other game or emptygame checkouts.

Prefer current Studio APIs for new code. Use namespaced, autoloaded PHP classes with `declare(strict_types=1)` and the framework's services. If custom queries are needed for game-owned tables, use [`bga->db`](https://doc.studio.boardgamearena.com/framework-documentation/back-end/main-game-logic/database/) with bound values. Keep frontend code in ES modules with native DOM APIs, using the project's maintained JavaScript or TypeScript and existing build. Apply these defaults within the selected workflow.

Add a short doc comment above each new named function or method, including private helpers and state callbacks. Use PHPDoc, JSDoc, or the language equivalent. Describe what it does and include contract details when they matter.

## Data contracts

Update backend reads, frontend types, consumers, and live updates together when a workflow changes viewer data. Keep both reads free of mutations.

### State arguments

Use `getArgs()` for the current state's legal choices, constraints, and title arguments, derived from persisted data. Share read-only legality helpers with action validation; don't resend the board or invent choices when dependencies are missing. Omit `getArgs()` if it would only return an empty array. Follow the [state-class documentation](https://doc.studio.boardgamearena.com/framework-documentation/back-end/game-state-classes/#function-getargs) and the project's declarations for signatures and injection. Compute choices separately when participants' information or eligibility differs.

Top-level arguments are public. Put recipient-only fields, including choices that reveal hidden information, under `_private` keyed by the correct recipient ID or number. Configure `$this->bga->notify->alwaysMergePrivate();` once in the main Game constructor after `parent::__construct()`. Return the recipient map on the server and consume merged fields on the frontend; avoid public/private name collisions. Preserve any existing `setUseNo` mode and check existing private notification consumers when enabling merging. Handle absent private fields for other players and spectators.

### Viewer data

Use `getAllDatas` to return the persisted position visible to the current viewer on load or refresh. Preserve the required players structure and valid existing fields; obtain public areas, pieces, counters, phase indicators, and the viewer's private information through existing managers and services. Use the framework-injected viewer, not the active player, and check its ID/number and spectator conventions against the [main Game documentation](https://doc.studio.boardgamearena.com/framework-documentation/back-end/main-game-logic/) and project declarations.

Filter secrets on the server. Return only the viewer's authorized private fields directly, not a map of all players' secrets or an `_private` recipient map. Show hidden areas as counts or backs only where permitted; never expose hidden identities, attributes, deck order, or private globals through generic dumps. Leave state-specific choices to `getArgs`. Report missing dependencies instead of inventing data.

For both contracts, update frontend types and consumers to match, keeping existing consumers working. Use maintained TypeScript when present and regenerate runtime code with the existing build. Lint PHP and run relevant frontend checks. Check affected player and spectator views, including simultaneous participants where applicable, privacy, and refresh reconstruction; report runtime scenarios as untested when unavailable.

## Live game updates

Keep `this.setupNotifications()` in frontend `setup()`. Restore it if missing and verify that `setup()` registers handlers. Initialize custom player-panel counters during setup using [`ebg.counter`](https://doc.studio.boardgamearena.com/framework-documentation/front-end/libs/counter/). Bind framework-backed counters to their supported automatic updates and update the others through the component API.

When changing live updates, Cover every gameplay effect in scope, including actions, state entries, managers, and scoring. Reuse framework updates where sufficient. Otherwise emit one event from the owner after successful validation and mutation, and add its frontend handler in the same workflow. Constructors and read-only callbacks must be free of gameplay emissions.

Send each recipient only the changed data needed by their UI, animation, or game log. Restrict private fields to authorized viewers. Reserve full-board reconstruction for `getAllDatas`. Verify that state arguments, live updates, and refresh agree for affected viewers, including with animations disabled.


Apply this guidance to live updates in the selected workflow, alongside the shared rules and gates. Inspect affected actions, state entries, mutations, frontend rendering, and `getAllDatas`/`getArgs` contracts. Consult the [notification documentation](https://doc.studio.boardgamearena.com/framework-documentation/back-end/main-game-logic/notify/) and project declarations.

### Match the current position

Map each effect in scope to its recipients and frontend update, including secondary effects such as dealing and cleanup. After updates and automatic transitions settle, each viewer's displayed position and controls must match a fresh snapshot and state lifecycle. Cover visible pieces, ordering, faces, counts, counters, round indicators, and private areas. Logs and completed animations need not match a fresh page. For a pass or other action without a board mutation, provide an appropriate action log and rely on framework state updates for eligibility.

Reuse existing notifications and framework-managed score, counter, and state updates. Emit custom events from the owner after successful validation and mutation; check helpers for existing emissions first. Payloads must describe committed server outcomes, including random results, visible item identity, destination/order, changed attributes, and resulting counters. Send only the changed data needed by the UI, animation, or log; prefer absolute counts where practical. Do not recalculate authoritative outcomes on the client.

Send public effects to all relevant players and spectators. Use `_private` with the correct recipient ID/number or targeted notifications for private additions, and consume merged fields according to the project's `alwaysMergePrivate()` configuration. Protect secrets in payloads, logs, IDs, animation metadata, and DOM attributes; use backs or counts only when permitted. Make public and private deliveries correct without assuming their interleaving. Handle the acting player through the same authoritative updates as other recipients, without applying effects twice.

Use a literal, single-quoted PHP `clienttranslate` log template with named `${...}` placeholders and a separate argument map for ordinary notify calls. When the API takes a `NotificationMessage`, put the template and arguments in that object. Preserve translatable argument metadata and follow current notification limits.

### Frontend updates and animations

Register promise-based notifications using the project's setup, normally `bga.notifications.setupPromiseNotifications`, with matching `notif_...` handlers. Update displayed components and maintained client data together. Reuse setup's rendering and placement helpers so incremental updates and refresh agree.

Use existing managers or integrate the relevant public libraries through the project's ESM and build conventions: [bga-animations](https://doc.studio.boardgamearena.com/framework-documentation/front-end/libs/bga-animations/) for movement, [bga-cards](https://doc.studio.boardgamearena.com/framework-documentation/front-end/libs/bga-cards/) for cards, and [bga-dice](https://doc.studio.boardgamearena.com/framework-documentation/front-end/libs/bga-dice/) for dice. Consult their documentation and public declarations, load bga-animations where required, and bind animation enablement to the documented `bgaAnimationsActive()` pattern. Keep labelled placeholders usable and preserve layout, visibility, IDs, and click wiring when introducing stocks.

During movement, `bga-animations` can place the animated element or a copy in a temporary container outside its original stock or board. Style the element and its contents, such as a card front and back, with classes or data attributes that travel with it. Keep appearance variables on the moving element or its contents so artwork, colors, and dimensions stay correct without their original ancestors. Reserve stock and board selectors for placement and verify the element's appearance during the animation.

Animate meaningful changes where possible and await promises so the notification queue and subsequent selection setup respect ordering. Finish with correct stock membership and visibility, including concealed or removed items. Essential updates must also work with animations disabled, skipped, fast-forwarded, or in replay/catch-up. Avoid fixed sleeps, duplicate nodes, stale selections, optimistic item mutations, client-side state jumps, and refresh or polling as a synchronization mechanism. Rejected actions must not change the displayed position.

Use maintained TypeScript when present, update payload and gamedatas types, and run the existing build. Preserve existing JavaScript conventions otherwise.

### Verify

Lint PHP and run relevant frontend checks. Check event and handler names, recipient conventions, privacy, and coverage of visible effects. Add focused tests when complex update or privacy logic warrants them.

When runtime is available, exercise representative actions, state entries, multi-effect and simultaneous branches, and private draws or reveals. For relevant players and spectators, compare the settled display and controls with a manual refresh, including pieces, order, faces, counts, and hidden information. Repeat representative cases with animations disabled or skipped and in replay/catch-up where supported. Verify rejected actions leave the display unchanged apart from error feedback.

Report covered effects, checks, missing dependencies, and remaining parity gaps. Without runtime, report live animation and refresh equivalence as unverified. Resolve in-scope mismatches before claiming completion; do not invent rules or run unselected workflows to fill gaps.

## Verify and report

Inspect the combined diff after the selected workflows. Report changes and checks, distinguishing static validation from an actual Studio playthrough. Do not deploy or publish.
