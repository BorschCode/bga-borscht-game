# Prerequisites

This workflow prepares the project for the implementation workflows. Selecting `prerequisites`, or explicitly selecting all workflows, authorizes creating or updating the project's `AGENTS.md` and `RULES.md` and initializing Git where needed. The missing-rules and missing-repository gates do not prevent these preparation edits. Locate the existing target game root and read applicable instructions first. Do not modify a different project or copy a separate skeleton checkout.

## Prepare AGENTS.md

Create the root `AGENTS.md` if missing, or update its relevant sections while preserving existing instructions and unrelated content. Keep the document portable; do not introduce paths to private framework, library, or other game checkouts.

Ask the user to add all instructions specific to this game to `AGENTS.md`, such as implementation conventions, supported editions/variants, deliberate rule interpretations, exclusions, and other development constraints. They may edit the file themselves or provide the instructions in chat for you to record. Reuse instructions already explicitly supplied in this conversation; do not require the user to repeat them. Give the user an opportunity to respond before implementing choices that depend on those instructions. If they confirm there are no additional instructions, proceed; do not invent instructions or make extra instructions a mandatory prerequisite.

Store an identifiable Markdown link to the rules PDF. Reuse an already supplied link or ask for it if absent. Relative PDF links resolve from `AGENTS.md`. A rules webpage alone is insufficient. Check that the linked file is accessible and actually contains the intended rules; ask about ambiguous editions. Do not fabricate a link or report the prerequisite as complete while the PDF is absent or unreadable. Existing rules and Git checks can proceed independently while awaiting user input.

Keep `AGENTS.md` concise. Include links to the official PDF and the root `RULES.md` in the game project, identify `RULES.md` as the default rules reference, and retain stable game-specific instructions, edition and variant scope, and project references. If a rules-analysis record already exists, add or preserve a relative Markdown link to it with a brief instruction to read it before rule-dependent work. Preserve existing confirmed rule interpretations; keep detailed questions and decisions in the linked record rather than duplicating them. Do not create an empty record or perform rules analysis in this workflow; that belongs to the separately selected `rules-analysis` workflow.

## Establish implementation scope

Inspect the rules and existing project to identify whether a complete, playable basic game can be implemented independently of expansions, variants, solo mode, and similar optional content. If so, recommend implementing that basic game first and ask the user to confirm the intended scope, unless they have already specified it. Identify any optional content that is inseparable from the basic game or needed for supported player counts. If a basic version cannot reasonably stand alone, explain the dependencies and agree on a viable scope with the user. Continue independent preparation while awaiting their choice.

Record the agreed initial or current scope and deferred content concisely in `AGENTS.md`. On a later pass, reuse the existing project and recorded decisions; when the user requests deferred content, update the scope to include it and apply the relevant selected workflows to the addition. Preserve previously implemented content and do not treat deferred rules as missing implementation in the current scope. Still convert the complete rulebook to `RULES.md` so those rules are available for later work.

## Create RULES.md

Once the official PDF is available and the intended edition is clear, create `RULES.md` at the game root. Record the source PDF link, edition or version when identifiable, and PDF page references for each section. Link it from the game's `AGENTS.md` using `[RULES.md](RULES.md)`.

Convert the complete rulebook to searchable Markdown. Preserve its section order and every rule and explanation, including component lists, setup, timing, quantities, exceptions, examples, scoring, tie-breaks, variants, tables, captions, and quick-reference material. Convey the information from diagrams and illustrations in text, lists, or tables, including labels and spatial relationships the rulebook explains. Keep the source's terms and meaning. Keep project-specific decisions and interpretations in the existing project instructions or rules-analysis record.

Inspect the PDF visually page by page as well as reading its text layer. Use OCR if text is embedded in an image, then check it against the page. Replace every game icon used inline with its official name where provided. Use a consistent descriptive name when the rulebook identifies the icon's meaning without naming it. When a symbol cannot be identified, flag it with its page and context and ask for clarification. Check icon legends, captions, and tables for rules a text extraction might miss.

Check coverage page by page before marking the conversion complete. Verify that inline icon names carry the right meaning and that quantities, conditions, and exceptions agree with the source. Report any unreadable or unidentified content with page references. On reruns, reuse a complete `RULES.md` for the same source and edition. Refresh affected sections when the rulebook changes or a gap is found, preserving existing corrections that still match the source.

## Record optional BGG identifiers

Inspect maintained `gameinfos.jsonc` or `gameinfos.inc.php` as data, without executing arbitrary project code. The game's BGG ID should already be in its `bgg_id` field: reuse it when it is a real ID for this game. Do not mistake a skeleton/example value or zero for a confirmed ID. Ask about a missing, doubtful, or conflicting value rather than guessing.

Record the confirmed game BGG ID and publisher BGG ID in a small game-reference section of `AGENTS.md`, with distinct labels. Reuse values already supplied by the user or confirmed in project instructions. Ask the user for whichever identifiers are still unknown, especially the publisher BGG ID, which may not be present in gameinfos. Both identifiers are optional if the user cannot provide them; omit unknown IDs or mark them as not provided, without inventing numeric placeholders or blocking other work solely for these IDs. Do not repeat the question for an ID the user has already said they cannot provide.

This workflow stores IDs in `AGENTS.md`; it does not edit gameinfos or add a publisher BGG field there. If a user-provided game ID differs from the maintained gameinfos value, resolve the discrepancy with the user and leave any gameinfos edit to the selected `gameinfos` workflow. Do not replace established IDs silently.

## Initialize Git if needed

Inspect `git -C <game-root> rev-parse --show-toplevel` and repository status. Reuse an existing repository rooted at the game, including a linked worktree, without reinitializing it. If there is no repository, run `git init` in the game root; this selection already authorizes that action. Preserve all existing files and changes.

If Git resolves to a different parent repository, explain the nesting and ask before creating a nested repository. If existing Git metadata is broken or unexpected, report the concrete issue rather than deleting or replacing it. Do not stage files, create an initial commit, set global Git identity, configure a remote, or push implicitly. A remote is optional and requires the user's requested URL and scope before configuration.

## Choose the frontend language

Reuse a TypeScript or JavaScript choice already recorded in `AGENTS.md` or explicitly supplied in the conversation. Otherwise, inspect the game root: if `src/` exists, use TypeScript; if neither `src/` nor `src-disabled/` exists, use JavaScript. If `src-disabled/` exists without `src/`, ask the user to choose TypeScript or JavaScript, presenting TypeScript first. Wait for their answer before work that depends on the choice, while continuing independent preparation.

Record the choice in the root `AGENTS.md`. If TypeScript is chosen and the skeleton has `src-disabled/` but no `src/`, rename it to `src/` so the existing build can use it. If JavaScript is chosen, remove `src-disabled/` folder.

## Verify

Re-read the updated `AGENTS.md`, verify its PDF, `RULES.md`, and any rules-analysis links, and confirm that Git resolves to the game root and status is readable. Summarize the agreed implementation scope, deferred content, game-specific instructions and identifiers, distinguishing unavailable optional IDs from missing mandatory prerequisites. Recheck the parent skill's gates before any selected implementation workflow. Report the rules conversion and any missing source, unreadable content, or unresolved ambiguity as applicable. Mark incomplete parts as pending.
