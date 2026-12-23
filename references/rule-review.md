# Rule review

Apply the parent skill's gates. This workflow is read-only: selecting it, including in an all-workflows run, authorizes a review and findings, not automatic fixes.

Read the complete project rules as directed in [Read the project rules](../SKILL.md#read-the-project-rules), including examples, exceptions, and supported variants. Read the game's instructions and confirmed interpretations. Trace each requirement through actual setup, item/global data, legal moves, actions, automatic resolution, scoring/end conditions, viewer filtering, zombie behavior, and relevant frontend interactions. Inspect the actual implementation for each requirement and follow [Research rules clarifications](../SKILL.md#research-rules-clarifications) when evidence leaves a rule open.

Build a concise coverage map by rule section/page. Separate confirmed deviations or missing behavior from ambiguous rule interpretations and intentionally excluded variants. Look particularly for special player counts, empty supplies, no legal moves, optional actions, simultaneous/private choices, timing conflicts, final rounds, ties, and retained prototype controls.

For actionable findings, give the rule citation, concrete trigger, expected and implemented behavior, code location, and severity/impact. Label uncertainty clearly; ask the user when the rules or game-specific instructions do not resolve it. Include missing runtime evidence without equating it to a proven defect. Do not invent requirements for excluded editions.

Report findings before any fixes and wait for a separate execution request identifying the desired scope. Continue other independently selected workflows when possible, but do not let them silently implement a reported rule interpretation or treat review as approval. If no findings are identified, state the scope and limits of the review rather than claiming proof of correctness.
