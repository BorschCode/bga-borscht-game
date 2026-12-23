# Game information

Run the parent skill's rules and Git gates before editing.

Use [`gameinfos.jsonc`](https://doc.studio.boardgamearena.com/framework-documentation/back-end/game-meta-information/) for new game information. For existing legacy PHP configuration, edit the maintained file and leave format conversion to a selected modernization workflow. If a new skeleton needs an empty preferences file, use `gamepreferences.jsonc` containing the object `{}`. Preserve real preferences.

Use `gameinfos.jsonc` for supported runtime settings. Leave catalog fields such as designer, artist, publication year, and tags in the [Game Metadata Manager](https://doc.studio.boardgamearena.com/framework-documentation/game-metadata/).

Replace sample metadata with facts established by the project rules and information already confirmed for the project. Cover the game title, supported player counts, duration, publisher, cooperative mode, language dependency, and ranking/tie-break descriptions where relevant. Keep framework settings and appropriate defaults unless the game requires a change. Ensure enough player colors are available for the maximum supported count.

Read any game and publisher BGG identifiers recorded in `AGENTS.md`. Keep `bgg_id` consistent with the confirmed game ID, resolving discrepancies with the user. A publisher BGG ID may be documented only in `AGENTS.md`; do not require a publisher ID field to exist in gameinfos or introduce an unsupported configuration key. If the maintained format supports such a field and already uses it, keep it consistent with the confirmed publisher ID.

Do not invent publisher websites, BGG identifiers, player-count recommendations, or other facts absent from the rules. Ask for missing game-specific information needed to replace sample values, or use an explicitly supported empty/default value where it accurately represents the situation. Do not leave another game's sample title, publisher, website, or BGG ID presented as real data. Verify any external facts against authoritative sources if looking them up.

Check syntax with a parser that supports the maintained format, or PHP lint for PHP configuration. Check internal consistency, especially player counts, colors, cooperative behavior, and tie-break text. Report unresolved fields and do not mark the step complete while required facts are still uncertain.

Tell the user to fill the Studio Game Metadata Manager for this game.