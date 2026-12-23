# Game art

Apply the parent skill's gates and BGA guidelines. Ask the user for a folder containing original game art if one has not already been provided. Inspect its files and the implemented layout, cards/dice renderers, and styles. Inventory supplied sources against both current components and components planned for the selected rules and variants. Ask about ambiguous files, editions, or component mappings.

## Prepare assets for the selected scope

Never use AI image generation, generative edits, synthetic replacements, or AI upscaling. Work only from the supplied originals using deterministic cutting, cropping, scaling, and web-format export. Preserve the originals. Do not redraw, recolor, vector-trace raster art, invent missing faces, or download substitute art. If required art is missing, keep that component's labelled placeholder and report it.

Before finishing, account for every supplied asset used now or planned for the selected scope, including boards, player mats, fronts and backs, dice, tokens, markers, and tiles. Export a web-ready asset or sprite frame into `img/` even when its renderer, inventory, or backend mapping is pending. A confirmed source key makes such artwork addressable until the backend mapping exists. Leave expansions and other out-of-scope artwork out of the export. Preserve aspect ratio, useful transparency, and component boundaries; remove print bleed/margins when appropriate without cutting meaningful art. Scale to suitable display resolution, including reasonable high-density display support, rather than serving unnecessarily huge print files.

Choose the most suitable of WebP and SVG per asset: retain/optimize supplied vector artwork as SVG when it preserves fidelity efficiently; export raster artwork as WebP with an appropriate quality/size balance. Do not wrap a bitmap in SVG or trace it merely to claim vector output. SVG exports must be self-contained and browser-renderable, without broken external assets, unwanted print content, scripts, or missing fonts. Inspect transparency, text legibility, cropping, and file size before choosing the result. Record the source-to-output mapping concisely in the report.

## Reuse identical artwork

Trim and normalize assets before comparing them. Export each distinct appearance once, including identical art repeated across print sheets, copies, card families, or interchangeable faces. Map all source keys and backed or hidden variants to the canonical frame without merging game item identities or discarding distinct values, symbols, orientations, or edition art. Confirm apparent matches when minor print-placement or rasterization differences prevent byte equality. Preserve separate dimensions or render variants only where needed to retain a distinct appearance. Repack sheets and update lookups together when removing duplicates.

## Card-front sprite sheets

For every in-scope card family with supplied fronts, export an ordered WebP sprite sheet by default. Keep distinct component families separate when their source dimensions, proportions, or lookup contracts differ. Record the source page or region for each frame and its row and column in a lookup used by the renderer. Preserve the frame order on reruns, or update the lookup together with the sheet. Use dedicated backs, and share a frame for fronts only when the supplied images are identical after trimming.

Resolve a card's artwork using a confirmed family and definition-to-art mapping. When definitions are pending, export the in-scope sheets and provide a lookup keyed by a stable source identifier. Keep the affected cards on labelled placeholders until the mapping exists. Ask for the missing mapping when the source or project is ambiguous. Never infer that a database ID is the same as a print page number.

Check the first and last frame of each sheet against the supplied source and check every frame for fit, clipping, and untrimmed print guides. Verify the lookup at runtime with authorised faces and include an unmapped card and a face-down card in the checks.

## Dice-face sprite sheets

Export the supplied faces of each in-scope die type to WebP sprites by default. Dice with a common frame size may share a sheet. For unfolded print nets, crop each face and order frames by the rules value or named outcome. Record the die type, value or outcome, source page or region, and sprite coordinates in the renderer lookup. Keep alternate editions and ambiguous symbols out of the mappings until confirmed.

Use the sprite lookup in the existing dice manager's face renderer. Keep an accessible text label for the die type and result. An unrolled, hidden, or unmapped die keeps its corresponding placeholder and must not display an invented result. Verify the first and last face for each die type and check that all expected values map to the supplied art.

## Punchboard sprite sheets

Export the supplied faces of in-scope tokens, coins, markers, and tiles to WebP sprite sheets by default. Keep the face-to-back relationship from the production source. Group frames by component role or aspect ratio as appropriate. For a print sheet with cut outlines, crop to each piece and retain transparency outside its cut shape. Exclude printer guides, color swatches, bleed, and alternate editions outside the selected scope.

Record each frame's source sheet, side, and position. Map generic pieces by confirmed type, denomination, or face, and distinct pieces by a stable source key until the backend definition-to-art mapping exists. Share frames for repeated identical pieces. A player balance may use a denomination as a decorative icon while retaining its numeric total. Only show individual denominations as holdings when the backend tracks actual coins. Keep private faces out of public markup and use shared backs for hidden pieces. Verify the sheet lookup against the source, including double-sided pieces and all displayed denominations.

## Replace placeholder rendering

Replace the placeholder art-description text for mapped components with the exported artwork in the existing div/card/dice renderers and styles. Preserve component identities, layout, backs/faces, selection/click behavior, tooltips, counters, and notifications/animations. Retain useful accessible labels and gameplay text; remove only obsolete placeholder descriptions. Use the same art in initial setup and incremental updates so refresh equivalence remains true. Do not reveal hidden faces through DOM attributes, CSS classes, or filenames tied to hidden identities in a viewer's markup.

Use maintained TypeScript/CSS/SCSS sources and the existing build when applicable. Do not hand-edit generated files. Ask about uncertain component sizing rather than stretching the art to fit an incorrect placeholder.

## Physical score sheets

If supplied art includes a physical final score sheet and the game displays a final scoring table, use [bga-score-sheet](https://doc.studio.boardgamearena.com/framework-documentation/front-end/libs/bga-score-sheet/) for the table. Export the supplied sheet under the asset rules above and use it as the library's background where appropriate, aligning its entries and player cells without compromising readability or responsive layout. Preserve live and refreshed scores, accessibility, and animation behavior; retain a readable layout if the art is unsuitable.

## Body background

If the user supplies a background, apply it to `body`, not merely the inner game container. If both light and dark versions exist, follow the public [background option compatible with dark mode example](https://doc.studio.boardgamearena.com/framework-documentation/front-end/game-interface-stylesheet/#example-of-a-background-option-compatible-with-dark-mode). Read its current implementation when executing this workflow.

Implement its Automatic/Light/Dark user preference in the project's maintained preferences format, choosing an unused preference ID rather than blindly copying the example's ID. Automatic follows the framework's theme selector; explicit Light/Dark override it. Set `document.body.dataset.background` from the current preference during setup and update it when the preference changes, integrating with existing callbacks rather than replacing other handlers. Use the documented body selectors and actual exported `img/` paths. A single supplied background needs no fabricated light/dark counterpart. Preserve readability and relevant guideline requirements.

## Verify and report

Inspect exported assets and the rendered game at desktop/narrow sizes when available. Check faces/backs, cropping, proportions, crispness, labels, interaction, animations, and both initial and notification rendering. Test background preference initialization, changes, and automatic theme switching when variants exist. Run applicable builds. Reconcile the final exports against the inventory, verify that aliases share their canonical frame, and report any component whose source or mapping remains unresolved. Every export should have a current reference or an explicit source-key entry for its planned use. Report sources used, exported formats/sizes, replaced placeholders, and any visual checks that remain untested. Do not publish or deploy.

End the report with a **Remaining placeholders** list. Check the in-scope component inventory and the final renderer mappings so the list includes fallback placeholders that might not appear in the table tested. For each unresolved placeholder, name the component and the relevant face, variant, or area, and state what prevented replacement, such as missing original art, an unconfirmed mapping, or a pending renderer. Group repeated copies only when they use the same placeholder and have the same blocker. If no in-scope artwork placeholders remain, say so.
