# Automatic states

Apply the parent skill's gates and guidelines. Read the rules and inspect every game-owned GAME state's lifecycle, shared manager operations, player actions, and persisted round/phase data. Replace prototype-only automatic behavior with the rules for round preparation, resolution, round/phase changes, cleanup, replenishment, and player rotation. Use the component definitions and starting position supplied by [game-setup](game-setup.md). Recurring effects also cover their first-round execution when the rules call for it.

Map each automatic state to its entry conditions, effects, and destination. Ask about ambiguous sequencing, simultaneous resolution, or rule interpretations before implementing them. Do not invent a tie-breaking order. The earlier `states` workflow's bookkeeping-only restriction applies to prototype creation, not this selected workflow.

Keep state orchestration in the state class and item operations in the appropriate manager. Update existing globals through their authoritative owner. Run required effects once at their correct lifecycle point; never place them in constructors, `getArgs`, `getAllDatas`, or frontend callbacks. Avoid duplicating an effect already executed by the preceding player action. Reset per-round/per-phase data at the rule-defined boundary while preserving game-long data.

Replace simulation outcome controls with actual data-based branches when the required mechanics exist. Ensure each automatic chain reaches a player decision or game end without an infinite loop, including empty supply, no legal move, and exhausted-player cases. Preserve private-state ownership and multiactive completion. Do not insert pauses or frontend choices into genuinely automatic resolution just to drive it forward.

Use existing scoring helpers if available; full scoring and final-result implementation belongs to `scoring`. If a required helper, manager, global, or end condition is absent, report the affected path as pending rather than silently running an unselected workflow. In an all-workflows run, recheck those paths after the selected dependency is implemented. Do not leave a simulated branch presented as complete gameplay.

Apply the parent skill’s [live game update guidance](../SKILL.md#live-game-updates) for the effects implemented here, including state-entry effects such as dealing and cleanup.

Lint PHP and run relevant checks. Exercise ordinary boundaries and edge cases, verify exact-once effects and reset scopes, correct next players, and terminating chains. When runtime is unavailable, report the untested paths. List implemented states/effects, removed simulation paths, checks, and concrete dependencies.
