# Inspect and refine the table

Use a running table when available. Otherwise, where practical, use an isolated temporary preview with the maintained rendering classes, styles and representative viewer snapshots. Keep fixture data out of production sources. Label fixture results and identify missing framework behavior. If neither is feasible, check the source and report visual verification as pending.

## Review a real decision

Capture and inspect the initial view at default zoom on desktop and a narrow phone. Exercise the most frequent decision from source to destination where implemented. Can the viewer compare the relevant values, identify legal choices before hover and reach the destination without repeatedly scrolling back and forth? Inspect temporary selections and the settled result. Check that the action bar stays compact (aim for at most four buttons plus context) and leaves replay controls usable.

Use these example viewport sizes or comparable available devices. Consider the actual width left by the BGA interface.

| View | Inspect |
| --- | --- |
| 1920 × 1080 desktop | Centering, excessive separation, unnecessarily stretched areas |
| 1366 × 768 laptop | Current decision visible below the action bar |
| 390 × 844 phone | Wrapping, touch spacing, upright labels, room to scroll |
| 844 × 390 landscape | Access to controls and destinations with limited height |

Check rendered hit areas after scaling. Keep interactive targets at least 32 × 32px, ideally 40–44px. Check that adjacent targets do not overlap. On mobile, four native player panels together should occupy at most a quarter of the screen. Check for clipped outlines, accidental horizontal page overflow and unreadable labels.

## Stress the layout

Choose applicable cases across the views above. A full cross-product is unnecessary.

- Compare minimum and maximum player counts, empty supplies and a crowded late game. Check long translated labels, player names and large counters.
- Inspect light and dark themes, background preferences and non-color cues for ownership and selection.
- Check viewer-first order and spectator first-player order, public information and absence of private hands or unauthorized highlights. Refresh to check positions, counts, controls and duplicate nodes.
- Compare meaningful spatial relationships with the project rules and available diagram descriptions. Confirm that selection, clearing and re-entry preserve positions and reachable targets.

Fix in-scope issues and inspect the affected views again. Report the views, positions and interactions actually checked, fixes made and remaining gaps. Separate fixture observations from Studio playthrough results.
