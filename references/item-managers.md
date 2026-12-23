# Item managers

Apply the parent skill's rules and Git gates. Read the project rules and inspect existing item classes, managers, setup, and framework declarations before suggesting or creating anything.

## Selection before creation

If no item type was specified, list the types that appear to need managers, based on the rules and current project. For each candidate, give its purpose, main fields, locations, and whether a suitable manager already exists. Distinguish families needing separate managers from variants that can share one manager. Refer to rule pages where useful. Do not treat scalar scores or resource counters as individually managed items without a game-specific reason.

This is a read-only discovery step: do not create files or implement managers. Ask which type(s) to create and wait for a selection. An invocation such as "run item-managers", "create item managers", or "run all workflows" without named types follows this list-first behavior. Previously explicit selections in the same conversation remain valid.

If the user names a type, such as "create the card manager" or "create managers for tiles and workers", implement only those types. Do not create managers for other suggested types or require an additional confirmation for a clear selection. If a term such as "cards" spans materially different item families, ask which family is intended. Reuse or extend an existing suitable manager instead of introducing a duplicate.

## Follow the Hearts ItemManager pattern

Read the public [Hearts tutorial, Add the cards](https://doc.studio.boardgamearena.com/get-started/tutorials/tutorial-hearts/#add-the-cards) when executing this step. Adapt its backend ItemManager pattern to the selected item type, rather than its Hearts-specific content or its later frontend display examples. Verify current signatures with the project's `_ide_helper.php` and public [ItemManager documentation](https://doc.studio.boardgamearena.com/framework-documentation/back-end/libs/itemmanager/). No framework, library, or other game source checkout is required.

For each selected type:

1. Create the item model and manager in a cohesive namespace under `modules/php/`, following the target project's autoloading layout. For example, cards can use `Cards/Card.php` and `Cards/CardManager.php`. Use the project's namespace and `declare(strict_types=1)` conventions. Do not copy the tutorial's project-name placeholder or add manual includes where autoloading already applies.
2. Annotate the model with `#[Item]` and its persisted fields with `#[ItemField]`. Follow the tutorial's required ID, location, and order field kinds, including ordered location indexes. Add a nullable secondary location field when needed for player ownership or other subdivisions. Derive custom properties and types from the selected game's items, rather than copying Hearts suit/value fields indiscriminately.
3. Provide named location constants and matching `ItemLocation` definitions for the locations this type needs. Follow the tutorial's location representation and the project's class-file conventions; a separate location-constants file is appropriate if those constants must be autoloadable independently. Confirm whether location subdivisions use player numbers or IDs; never substitute one for the other.
4. Give the manager a typed `ItemManager` property with a generic PHPDoc for its model. Construct it using the game's BGA service and `itemManagerFactory->createItemManager`, with the model class and supported locations. Expose `initDb()` delegating to the underlying item manager. Let ItemManager create its storage from the model; do not also hand-create its table in `dbmodel.sql`.
5. Declare and instantiate a typed manager property in the main Game class after its parent constructor. Call its database initialization during `setupNewGame`. Preserve existing player setup and all other managers' initialization.
6. Preserve any existing component definitions and setup behavior. The [game-setup workflow](game-setup.md) owns the component catalog, quantities, and initial creation, shuffle, deal, and placement rules.
7. Add focused typed accessors or movement helpers required by the selected models, using ItemManager APIs to preserve a single source of persistence logic. Return the documented collection/item types. Keep full gameplay effects, scoring, and state-action implementation outside this step; the workflow prototype's stub handlers remain stubs.

The selected scope is backend item management. Do not create frontend rendering managers, load graphics libraries, download artwork, or build stock layouts unless the user also requests that work. If exposing selected items through `getAllDatas` is needed or requested, send only information visible to the current viewer, preserving hidden hands/decks and spectator behavior. Do not expose every persisted field by default.

## Verify and report

Lint changed PHP and run relevant existing static checks. Check model annotations, field/location types, class loading, manager construction, initialization order and all Game references. When an authorized runnable Studio table is available, use a fresh table to check generated storage; otherwise report that database/runtime initialization remains untested. Do not stop a running table, commit, push, or deploy just because the tutorial includes those actions.

Report the selected types, created/updated files, setup behavior, checks, and any unresolved questions. If a required fact or API contract remains unresolved, identify the affected work as incomplete.
