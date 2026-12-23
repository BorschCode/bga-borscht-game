# Statistics

Apply the parent skill's gates. Read the rules, supported variants, existing statistics definitions, actions, managers, round/end logic, and public framework documentation/type declarations for table/player statistics. Propose statistics that help players understand this particular game rather than a generic exhaustive catalog.

## Propose before implementing

List interesting candidate statistics without editing project files. For each, give a proposed stable key, readable translated label, table or player scope, value type, precise meaning, and when it changes or is finalized. Distinguish totals, maxima, averages, and final values. Mention existing matching statistics to avoid duplicates. Prioritize meaningful choices, strategy, resource use, or outcomes supported by actual rules and implemented events; avoid metrics that would disclose hidden information during play.

Ask the user to validate the proposed set or select a subset. Wait for an explicit answer before creating definitions or instrumentation. Selecting `statistics` or "run all workflows" authorizes the proposal only, not implementation of every suggestion. Silence is not approval. A request explicitly naming and authorizing particular statistics can validate that subset directly; do not add unapproved metrics. Resolve ambiguous definitions before implementing them.

## Implement the approved set

Use [`stats.jsonc`](https://doc.studio.boardgamearena.com/framework-documentation/back-end/game-statistics/) for new statistics configuration and preserve the maintained format in an existing project. Use `bga->tableStats` for table metrics and `bga->playerStats` for player metrics. Verify supported value types and API signatures in project declarations and current public documentation. Keep keys/IDs stable, assign nonconflicting identifiers where required, and translate labels according to existing conventions. Preserve unrelated statistics.

Initialize approved statistics once per new game at the correct table/player scope. Instrument their authoritative successful event exactly once, after validation, using the action/manager/automatic state that owns the event. Count zombie moves through the same handlers as human moves. Do not increment from `getArgs`, `getAllDatas`, progression reads, notification handlers, frontend clicks, or page refresh. Avoid double counting across action and shared helper or repeated state entry. Use correct player ID/number conventions.

For ratios/averages, use the supported framework representation and well-defined numerator/denominator or finalization, handling zero events. Do not create an unsupported numeric type or misleading denominator. Statistics describe gameplay; they must not become its authoritative state. If an approved statistic depends on an unfinished mechanic or endgame hook, report that metric as blocked rather than silently implementing the whole mechanic or claiming it works.

## Verify and report

Validate configuration, lint PHP, and run applicable existing checks. Verify initialization and representative successful events, that rejected actions/reads/refresh do not count, attribution for every player, zombie reuse, and round/game finalization where relevant. Test nontrivial aggregation when warranted. Report approved metrics implemented, existing metrics reused, declined/pending suggestions, checks, and concrete blockers; distinguish static verification from a runtime playthrough.
