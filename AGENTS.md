# Borscht — Project Instructions

Board Game Arena adaptation of "Борщ" (Borscht), Lord of Boards, 2024.

## Rules

- **Default rules reference:** [RULES.md](RULES.md)
- **Official rulebook (PDF, Ukrainian):** [12 pages, with additional modes](misc/docs/rozshiren-pravila-54290529.pdf), [8 pages](misc/docs/pravila-63526920.pdf). `misc/` is ignored by git, so the PDFs exist only in local checkouts.
- The files `docs/pravila-*.md` and `docs/rozshiren-pravila-*.md` are older summaries with implementation ideas. If they differ from `RULES.md`, `RULES.md` wins.

## Card data

- [docs/recipe-cards.json](docs/recipe-cards.json): source for code. 42 ingredient cards (185 copies) and 21 recipes.
- [docs/ingredient-cards.md](docs/ingredient-cards.md), [docs/recipe-cards.md](docs/recipe-cards.md), [docs/shkvarky-cards.md](docs/shkvarky-cards.md): readable tables and known image errors.
- Copies of 11 special and additional cards are placeholders (`copies_placeholder` in the JSON). Replace them with real counts before release.
- Image inventory: [img/ASSETS.md](img/ASSETS.md).

## Scope

- **Current:** the base game for 2–7 players.
- **Next:** the Shkvarky mini-expansion, as a table option.
- **Deferred:** Tournament, Memo, Lost ingredients, Remember the recipe, and the children's mini-games.

## Implementation

- **Frontend:** plain JavaScript in `modules/js/`, no build step. Do not use the TypeScript template in `src-disabled/`.
- **Backend:** PHP 8.4, namespace `Bga\Games\borscht`, state classes in `modules/php/States/`.
- **Tests:** `php tests/run.php` plays random games against an in-memory stand-in for the framework (`tests/framework.php`). It does not replace a playthrough on BGA Studio.
- `modules/php/Material.php` must match `docs/recipe-cards.json`; the tests check this.
- `SKILL.md` and `references/` describe the development workflows. Run them in the listed order.
- Do not edit `_ide_helper.php` or `bga-framework.d.ts`.
- Render all card text in HTML with BGA translations. Images with baked-in text are for testing only.
- Recipe cards and hands are secret: never send them to other players or spectators before scoring.
- Follow the [BGA UX/UI guidelines](https://doc.studio.boardgamearena.com/framework-documentation/guidelines/).
- Artwork rights are not confirmed; see `img/ASSETS.md`. Do not commit, push or deploy unless asked.

## Game references

- Game BGG ID: 423560
- Publisher BGG ID: not provided
