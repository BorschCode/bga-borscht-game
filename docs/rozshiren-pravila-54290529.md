# Borscht Expansion Rules — Feature Business Logic (rozshiren-pravila-54290529)

> Older summary. The authoritative rules are in [`RULES.md`](../RULES.md).

Source: `misc/docs/rozshiren-pravila-54290529.pdf` (expansion / alternative game modes for Borscht board game, Ukrainian).
This document lists the extra game modes and features that can be implemented in the BGA digital adaptation.

---------------------------------------------------------------
## 1. Tournament mode («Турнір»)

Players: 2–7 | Age: 8+ | Duration: 1–1.5 hours

- Purpose: longer competitive series when single game feels too simple or VP balance across recipes is uneven.
- Setup: tournament score sheet with all player names; set target VP (example: 100 VP).
- Note: average VP per single game is ~22–29, so reaching 100 VP likely needs ~4 games (~1 hour total).
- Flow:
  1. Play first game under standard rules.
  2. Record each player's VP in the sheet.
  3. Start a new game; play; add results cumulatively.
- End: tournament ends when, after any game, at least one player reaches or exceeds the target VP. Winner = player with most cumulative VP.
- Tiebreak: most VP in the last game; if still tied, tied players share the win.

### BGA implementation notes
- New "Tournament" game mode / session wrapper outside a single table.
- Persistent cumulative VP score sheet across games (players table + tournament_sessions table).
- Configurable target VP (default 100).
- UI: leaderboard table showing cumulative VP per game round.

---------------------------------------------------------------
## 2. Memo mode («Мемо»)

Players: 2–10 | Age: 5+ | Duration: 3–5 minutes

- Setup: select 9–16 pairs of ingredient cards (18–32 cards). Example pairs: 2x Potato, 2x Carrot, 2x Chicken, 2x Hot pepper, 2x Garlic, etc. May take any number of pairs; too few = too easy, too many = too hard.
- Shuffle selected cards; lay face-down in a square/rectangle. Example: 24 cards as 6×4 rectangle.
- Youngest cook starts.
- Turn: player reveals any 2 cards face-up.
  - If identical → they form a pair; player takes the cards and takes another turn (reveals 2 new cards).
  - If different → player turns them face-down in place (no position change); next player clockwise.
- End: when all pairs revealed. Winner = player with most pairs.

### BGA implementation notes
- Separate mini-game mode, uses ingredient card artwork as tile faces.
- Grid layout (square/rectangle), configurable pair count (9–16 pairs).
- Face-down/face-up card state per grid cell; match logic on pairs.
- Turn passes on mismatch; extra turn on match.
- Score = pairs collected per player.

---------------------------------------------------------------
## 3. Lost Ingredients mode («Загублені інгредієнти»)

Players: 2–6 | Age: 5+ | Duration: 10–15 minutes

- Setup: take all Common and Rare ingredient cards; shuffle into a deck; deal 5 face-down to each player (do not look!). Place Recipe deck face-down in center.
- Round flow:
  1. Reveal top Recipe card. All players look at it for exactly 5 seconds, trying to memorize its ingredients.
  2. Recipe card turned face-down. Players look at their own 5 cards and play those they believe are in that recipe.
  3. Recipe card revealed face-up; players check:
     - Each ingredient the player has that IS in the recipe → moved to that player's personal supply (points).
     - Each ingredient NOT in the recipe → discarded, plus 1 extra card from supply (if any).
  4. End of round: everyone refills hand to 5 cards (do not look). Discard the revealed Recipe card.
  5. Next round: reveal a new Recipe card.
- Game length: 21 rounds (one per Recipe card); may shorten by using fewer recipes.
- If Ingredient Deck runs out: shuffle discard to form new deck.
- Winner: player with most ingredients in personal supply at game end. Ties share the win.

### BGA implementation notes
- Separate mini-game mode (memory + recipe matching).
- Recipe card revealed for fixed 5-second timer; hidden before/after.
- Player hand visible only to owner; play matching cards into personal supply.
- Penalty: discard non-matching card + 1 supply card.
- Refill to 5 cards each round.
- 21-round counter; configurable number of recipes.

---------------------------------------------------------------
## 4. Remember the Recipe mode («Запам'ятай рецепт»)

Players: 2–∞ | Age: 5+ | Duration: 2–3 minutes

- Setup: take all Common and Rare ingredient cards; shuffle; lay all face-up so all players can see them.
- Deal each player 1 random Recipe card face-down (do not look).
- Last player to receive a recipe card triggers: all players simultaneously reveal their Recipe cards, read the ingredient list for exactly 15 seconds, then place them face-down aside.
- From memory, players try to collect ingredients for their borscht from the common face-up supply.
- Then reveal Recipe cards and check whether players collected correctly. Winners = players who correctly collected their borscht.
- Team variant: players split into teams; the whole team memorizes the recipe and collects the ingredients together (same rules otherwise).

### BGA implementation notes
- Separate mini-game mode (memory race).
- Shared visible ingredient supply (all cards face-up).
- Per-player hidden Recipe card revealed simultaneously for 15 seconds.
- Players drag ingredients from shared supply to their collection area; correctness checked against recipe after collection.
- Team variant: team collection area.

---------------------------------------------------------------
## 5. Mini-games for youngest players («Мініігри з інгредієнтами для наймолодших»)

Ingredient cards from Borscht can be educational material for young children:

1. Take random ingredient card; ask child to name other dishes that use this product. Encourage imagination: how many dishes? Which do they like/dislike? Which dishes could this ingredient be added to?
2. Ask child to sort ingredients by various criteria: cooked vs raw-edible; grows in ground / on ground / not plant; color; first letter of name; etc.
3. (more mini-game suggestions in PDF)

### BGA implementation notes
- Optional educational side content, not core BGA gameplay. Could be a parent/child activity screen outside the game table. Low priority for implementation.

---------------------------------------------------------------
## 6. Implementation priority & feature list

| Feature | Mode | BGA complexity | Notes |
|---------|------|----------------|-------|
| Shkvarky | event cards in main game | high | 20 cards; permanent effects override base rules; see section 8 |
| Tournament | wrapper around main game | medium | cumulative score sheet across tables |
| Memo | mini-game | low | grid matching, ingredient artwork |
| Lost Ingredients | mini-game | low–medium | 5-second recipe timer, memory matching |
| Remember the Recipe | mini-game | low | simultaneous reveal, 15s timer, shared supply |
| Mini-games for kids | educational side content | low | optional, non-core |

All modes reuse the same ingredient card + recipe card data from `dovdnik-40137306.pdf` (ingredient reference) and `pravila-63526920.pdf` (base rules).

---------------------------------------------------------------
## 7. Data dependencies

- Ingredient cards: name, cost, type, VP and copies are in `ingredient-cards.md`; artwork is listed in `img/ASSETS.md`.
- Recipe cards: name, ingredient list, VP values, doneness level, artwork.
- Recipe data (ingredients, doneness levels, VP) is in `recipe-cards.md` and `recipe-cards.json`.

---------------------------------------------------------------
## 8. Shkvarky mini-expansion («Шкварки»)

20 event cards with kitchen mishaps. Roughly doubles game length; recommended for experienced players. Card list: `shkvarky-cards.md`.

- Setup: take 3 to 8 random Shkvarky cards without looking at them (more cards = more chaos). Set up the game as usual, then shuffle them evenly into the ingredient deck, face-down, before the first turn.
- When a Shkvarka is drawn: place it face-up so everyone can see it and draw a replacement card from the deck. The player finishes their action first; only then does the Shkvarka take effect.
- This also applies when the card is drawn while refilling the Market (rules example: during Paprika, the Market refresh and exchange finish first).
- Shkvarky effects take priority over other card effects and the general rules.
- If an effect applies to several tied players (e.g. three players share the lowest VP), it applies to all of them.
- Duration:
  - **Instant:** resolve, then remove the card from the game.
  - **Permanent:** resolve, then place the card by the Market; its effect lasts until the end of the game. Titles are printed in red.
- When the discard pile is reshuffled into a new deck, do not shuffle Shkvarky cards into it.

### BGA implementation notes
- Table option: off, or number of cards (3–8).
- Queue drawn Shkvarky during an action and resolve them after it ends.
- Keep active permanent effects in global state. They change the hand limit (#16), Market size (#7), exchange cost (#13), Sour Cream cost (#3), Hot Pepper (#17), adding additional ingredients (#6). Also store that recipes are face-up after #2, which is an instant card with a lasting result.

---------------------------------------------------------------

Do not modify game source code unless implementing these features intentionally. Do not commit or push unless authorized.
