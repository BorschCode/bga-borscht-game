# Rules analysis

Apply the parent skill's rules and Git gates before writing. Read the complete project rules as directed in [Read the project rules](../SKILL.md#read-the-project-rules), along with the project's game-specific instructions. Confirm the intended edition and supported variants; ask when they are materially ambiguous. This workflow creates documentation and updates its link in `AGENTS.md`; it does not implement gameplay, design a framework state graph, edit game metadata, or initialize a repository.

## Analyze the game

Explain the rules in terms useful for implementation while preserving the distinction between source facts and interpretations. Cover:

- Components and setup, including quantities, initial locations, player-count differences, and supported options.
- Turn/round structure, who chooses at each point, available actions, automatic effects, and timing/order of resolution. Identify simultaneous or private choices where applicable.
- Important boundaries and interactions: exhausted supplies, no legal moves, passes, optional/repeated actions, conflicting effects, and special player counts.
- Scoring, end triggers, final-round behavior, victory/defeat conditions, and tie-breaks.

Walk through concrete examples for difficult timing, legality, or ending cases. Cite `RULES.md` sections and any recorded page references for the flow and exceptions, including described diagrams. Record gaps or contradictions as questions instead of filling them with plausible rules. Describe game flow without creating backend/frontend states or prescribing unselected implementation architecture.

## Maintain one analysis and decision record

Reuse an existing suitable project document; otherwise create `RULES-ANALYSIS.md`. Keep it concise and searchable, with the rules source and edition/variant scope, a game-flow and exception summary, and a question/decision table. Resolve document-relative links correctly. Cite the relevant sections of `RULES.md` and their PDF page references. Keep the analysis focused on game flow and decisions.

For each material question or confirmed interpretation, record a stable identifier, rule page/section, the issue or answer, status (`Open` or `Confirmed`), and affected mechanics. For example:

| ID | Rule reference | Question or confirmed interpretation | Status | Affects |
| --- | --- | --- | --- | --- |
| Q1 | p. 6, refill | Does the market refill after each purchase or after all purchases? | Open | Market refill timing |

Examples illustrate the format only; do not copy their rules into a project's record. Confirmed entries need the answer's source, such as a user clarification and date. Reuse answers already explicitly supplied in chat or maintained project instructions. Keep rules-source facts distinguishable from these confirmed interpretations. When an answer arrives, update the same entry; record what changed and identify affected existing implementation or checks without silently changing code.

Follow [Research rules clarifications](../SKILL.md#research-rules-clarifications) for material open questions. Ask the user about questions that remain unresolved, prioritizing those affecting upcoming work. Do not treat a suggestion, proposed assumption, or silence as confirmation. Continue documenting clear parts while waiting. An open question blocks only implementation that depends on its answer; it does not block unrelated selected workflows once the mandatory prerequisites are satisfied.

## Update AGENTS.md

Add or update a small rules-reference section in the project's root `AGENTS.md`, preserving unrelated instructions and its rules links. Include a relative Markdown link to the actual analysis record, the concise supported edition/variant scope when established, and an instruction to read the record alongside the project rules before rule-dependent work. The analysis file owns detailed questions and confirmed interpretations; avoid duplicating them in `AGENTS.md`. Resolve any conflict with existing instructions with the user instead of silently replacing an established decision.

Selection of `rules-analysis` authorizes these bounded documentation edits without a separate approval step. It does not authorize changing other project conventions or treating an unanswered question as an instruction.

## Verify and report

Check rule citations against the page and section references in the project rules. Verify that local links resolve from their containing files and that facts, open questions, and confirmed answers are distinguishable. Check consistency with existing project instructions and preserve existing content when rerunning the workflow. Report the record's location, the `AGENTS.md` update, covered rules, and open questions with the mechanics they affect. An analysis may be documented with unresolved questions, but do not claim those mechanics are ready for implementation or that the game has been tested.
