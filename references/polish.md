# Polish

Apply the parent skill's gates and read the BGA Studio UX/UI guidelines as directed in [BGA guidelines](../SKILL.md#bga-guidelines). Inspect the actual game and existing styles/components before making focused presentation and usability improvements. This workflow permits fixes in that scope; it is not a redesign or permission to change rules, add unselected features, or generate artwork.

Use [layout patterns](layout-patterns.md) to diagnose placement issues and [layout style](layout-style.md) for visual conventions. Check supported desktop and narrow/mobile layouts, scaling/overflow, component proportions, label/text legibility, light/dark themes and background preferences, contrast, player-color distinctions, and relevant accessibility guidance. Preserve the physical layout where practical; ask before a material redesign. Keep game art sourced only from supplied originals, following `game-art` rules for any necessary used export.

Apply the [action placement guidance](actions.md#connect-each-legal-action) when wiring or reviewing piece selection and status-bar commands.

Check selectable/selected/disabled feedback, status-bar prompts/buttons, touch targets, piece clicks, tooltip usability, and cleanup after state/activation changes. Verify that animations do not leave incorrect positions or lock controls, and that disabled/skipped animations still produce the same final display. Preserve spectators' public view and private-data boundaries.

Make bounded CSS/rendering/interaction-feedback fixes using maintained sources and existing libraries. Preserve framework chrome, game mechanics, translation conventions, and notification-versus-refresh consistency. Report missing mechanics or guideline decisions requiring broader changes instead of hiding them with cosmetic workarounds.

For in-scope preferences, use [`bga.userPreferences`](https://doc.studio.boardgamearena.com/framework-documentation/front-end/game-interface-logic/user-preferences/) and its change handling. Place supplied fonts in [`fonts/`](https://doc.studio.boardgamearena.com/framework-documentation/front-end/game-fonts/) and supplied audio in `sounds/`. Use [`bga.sounds.play`](https://doc.studio.boardgamearena.com/framework-documentation/front-end/game-interface-logic/sounds/) with the filename stem for custom sound playback.

Run relevant build/type/syntax checks and use [layout verification](layout-verification.md) to inspect and recheck affected areas. Document confirmed improvements and remaining issues with reproducible conditions; identify untested visual/runtime behavior. Do not infer guideline compliance from a successful build, or publish/deploy as part of polish.
