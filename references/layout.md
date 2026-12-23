# Layout

Apply the parent skill's rules and Git gates. Use the component lists, setup descriptions, and diagram descriptions in the project rules. Ask about material layout details that the Markdown does not establish. Read game-specific instructions and the project's frontend setup, state classes, gamedatas contract, styles, and build configuration.

Apply the [action placement guidance](actions.md#connect-each-legal-action) when wiring or reviewing piece selection and status-bar commands.

## Plan the table

Read and apply [layout patterns](layout-patterns.md). Identify the main decisions and choose or combine arrangements within this workflow. Map the physical board, tracks, offers, supplies, player areas and private hand where present. Preserve rule-relevant geometry and prioritize the current turn when adapting the setup for the screen. Resolve ordinary presentation choices using the patterns and project conventions.

## Implement the arrangement

Read and apply [layout style](layout-style.md) for grouping, component geometry and interaction feedback.

Implement the arrangement in the project's maintained frontend and stylesheet sources. When `src/` exists, use its TypeScript and maintained CSS/SCSS conventions and run the existing build. Otherwise use the skeleton's Game.js and stylesheet conventions. Follow the existing game-area API rather than replacing framework chrome. Keep names and rendering helpers clear so artwork can replace placeholders later.

Create one JavaScript or TypeScript class for each backend item manager whose items are displayed. Name it after the corresponding item manager and put that item's rendering and stock updates in the class. Reuse shared rendering helpers for common behavior. Instantiate the classes during frontend setup and use them for both the initial snapshot and existing live updates. Create a frontend class for the player table and instantiate it for every player shown. Create a frontend class for each distinct main board design and instantiate it for every such board shown. Let each table or board class own the arrangement and live updates of its area, using the shared item managers. Keep the top-level layout responsible for composing the areas and coordinating updates that span them.

When the project uses SCSS, create or reuse one partial per displayed item manager. Name it after the corresponding frontend class, such as `_CardManager.scss` for `CardManager.ts`, and keep the item's display and stock styles there. Load the partials from the existing stylesheet entry point using the project's Sass module convention. Give distinct main boards, player tables and native player panels their own partials where applicable, following existing naming conventions. Keep overall composition and shared styles in the common stylesheets.

Use [`bga-dice`](https://doc.studio.boardgamearena.com/framework-documentation/front-end/libs/bga-dice/) for dice and [`bga-cards`](https://doc.studio.boardgamearena.com/framework-documentation/front-end/libs/bga-cards/) for cards, tiles, and card-like tokens. The frontend class may extend `BgaDice.Manager` or `BgaCards.Manager` as appropriate, or compose with the library manager. Use their stocks for placeholder faces and backs. Follow the published loading instructions and reuse a single animation manager across them.

When the game displays a final scoring table, use [bga-score-sheet](https://doc.studio.boardgamearena.com/framework-documentation/front-end/libs/bga-score-sheet/) for its display. Follow the published loading and type setup, use the existing final-score data and notifications, and show the same results on refresh and in live play. Respect animation settings, player and spectator views, and the game's scoring rows and variants. If scoring data is not available yet, leave integration pending rather than inventing results.

For components without mapped art, use styled, labelled placeholders with the intended physical footprint. Repeated pieces may share a renderer with data-driven labels. Use translated labels and safe text insertion for dynamic values. Do not generate/download artwork, add decorative fake images, or depend on unavailable assets.

Render known pieces and counts from `getAllDatas`, with stable containers and IDs appropriate to the existing data contract. Keep structural placeholder areas possible when empty. Do not fabricate a populated game position to conceal missing backend data; report affected rendering as pending. Hidden pieces use generic backs/counts only where authorized, and must not reveal secret identities in labels, attributes, or DOM data. Spectators get public areas without a private hand.

For games with a fixed number of rounds, display the round indicator as `Round <current> / <total>`. Translate the round label, derive the total from the same authoritative limit that ends the game for the active options, and keep the current number synchronized during play and on refresh.

Represent shared decks, bags, and reserves near their corresponding board areas. Show one representative card back, bag, stack, or token with its public count, including zero when empty. For a face-up stack, place the count on the visible top piece. Use supplied back artwork when it represents the hidden supply accurately, and use a neutral placeholder for double-sided pieces or when the back would reveal a hidden attribute. Keep the counts in sync on setup, refresh, and live updates.

Omit visible headings for zones that players can identify from their game components and placement. Use headings where they convey information players need, such as whose area it is or which phase is active. Give sections without visible headings accessible labels, and keep labels on individual components when they are needed to identify or use them.

Respond to available play-area width. Wrap or stack independent groups first, then tighten spacing. Scale an indivisible board and its pieces together only while text and targets remain usable. Where necessary allow local scrolling instead of shrinking targets further. Keep the default view playable without manual zoom.

When the game has per-player tabletop areas, render its player boards and zones in the order of the player IDs in `gamedatas.playerorder`. The framework supplies this list in play order, starting with the viewing player or, for a spectator, the first player. Put player counters in the native BGA player panels and inherit the framework's default text size for their labels and values. Use the tabletop player areas for played components. Preserve implemented action targets and selection behavior when rearranging the board. Complete and verify any action bindings that were waiting for this layout. Keep existing prototype action buttons usable where their actions are pending. This workflow creates the display and placeholder rendering, not complete move interaction, animations, gameplay notifications, or action effects.

When the game has a physical first-player token or tile, display it in the native BGA player panel of its current holder. Initialize it from the viewer snapshot and move it to the new holder’s panel when the first player changes. If the game designates a first player and players need to know who started, use a translated “First player” tag in that panel when the game has no physical marker. Keep this indicator in the player panel.

When passing leaves a player inactive for the rest of a round or phase, show that status through the native BGA player panel. Use `this.bga.gameui.disablePlayerPanel(playerId)` for that player and restore the disabled panels with `enablePlayerPanel(playerId)` when passes reset. Apply the same panel state from the viewer snapshot on setup/refresh and from live pass and reset updates. Keep the pass indicator in the player panel.

Build the display from the current snapshot on setup/refresh without duplicating elements. Integrate existing state hooks only as needed to keep the layout compatible; do not implement unrelated mechanics or create unavailable data sources implicitly.

## Verify and report

Run relevant frontend build/type/syntax checks. Apply [layout verification](layout-verification.md), including visual review and refinement when a runtime or preview is available.

Report the chosen arrangement and why it fits the turn, physical areas reproduced, placeholder conventions, relevant rulebook pages, changed files, checks and any data/layout ambiguities. Do not claim final-art fidelity or a finished playable interface.
