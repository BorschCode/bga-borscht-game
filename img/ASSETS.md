# Image Assets — Borscht (BGA)

Copyright / licensing: **UNKNOWN — NEEDS PERMISSION**. These images are not claimed as original work. They may belong to original game rights holders. Confirm rights before publishing to a public repository. Do not commit these images to public GitHub until rights confirmed.

## Photos and reference images

| Filename | Previous Filename | Description | Intended Use | Dimensions | Format |
|---|---|---|---|---|---|
| `play-process.webp` | `pic8271204.webp` | Cards laid out during play: market, deck, three borschts | README header | 900x519 | webp |
| `crds-extra-example.webp` | `pic8271205.webp` | Six cards from the "Шкварки" (Shkvarky) expansion | expansion reference | 617x600 | webp |
| `card-recipe.webp` | `pic8271206.webp` | Six printed recipe cards | recipe card layout reference | 900x485 | webp |
| `cards-ingridients-example.webp` | `pic8271207.webp` | Eight printed ingredient cards | ingredient card layout and value reference | 714x600 | webp |
| `game-box.webp` | `pic8271209.webp` | 3D view of the game box | box / product image | 609x600 | webp |
| `game-picture.webp` | `pic8271210.webp` | Front cover artwork | cover / thumbnail | 611x600 | webp |
| `recipe/wartoszna-hra-borshch.jpg` | `wartoszna-hra-borshch.jpg` | Back of the box, with the component list (not a recipe card) | component count reference | 1284x1285 | jpg |

**README header image:** `img/play-process.webp` (replaces the removed `bast-nastilna-hra-borshch.jpg`).

## Recipe card artwork (from dovdnik-40137306.pdf)

21 recipe images extracted from the ingredient reference PDF, 1211×1211 PNG each, rendered at 150 dpi. All are in `img/recipe/`; the `image_file` column in `tranlsates/recipes-uk.csv` holds bare filenames relative to that directory.

| New Filename | Recipe (Ukrainian) | Recipe (English) | Dimensions | Format | Notes |
|---|---|---|---|---|---|
| borscht-with-smoked-pear.png | Борщ із копченою грушею | Borscht with smoked pear | 1211x1211 | png | recipe card |
| fasting-borscht-with-smoked-pear.png | Пісний борщ із копченою грушею | Fasting borscht with smoked pear | 1211x1211 | png | recipe card |
| borscht-with-meatballs.png | Борщ із фрикадельками | Borscht with meatballs | 1211x1211 | png | recipe card |
| borscht-with-eggplants.png | Борщ із баклажанами | Borscht with eggplants | 1211x1211 | png | recipe card |
| hutsul-borscht.png | Гуцульський борщ | Hutsul borscht | 1211x1211 | png | recipe card |
| poltava-borscht.png | Полтавський борщ | Poltava borscht | 1211x1211 | png | recipe card |
| fasting-borscht-with-dumplings-and-kvass.png | Пісний борщ із галушками та квасом | Fasting borscht with dumplings and kvass | 1211x1211 | png | recipe card |
| donetsk-borscht.png | Донецький борщ | Donetsk borscht | 1211x1211 | png | recipe card |
| crimean-tatar-borscht.png | Кримськотатарський борщ | Crimean Tatar borscht | 1211x1211 | png | recipe card |
| zakarpattia-borscht-bogratch.png | Закарпатський борщ-бограч | Zakarpattia borscht-bogratch | 1211x1211 | png | recipe card |
| polissia-borscht.png | Поліський борщ | Polissia borscht | 1211x1211 | png | recipe card |
| fasting-borscht-with-mushroom-dumplings.png | Пісний борщ із грибними кльоцками | Fasting borscht with mushroom dumplings | 1211x1211 | png | recipe card |
| yellow-borscht.png | Жовтий борщ | Yellow borscht | 1211x1211 | png | recipe card |
| lviv-borscht.png | Львівський борщ | Lviv borscht | 1211x1211 | png | recipe card |
| ivano-frankivsk-borscht.png | Івано-франківський борщ | Ivano-Frankivsk borscht | 1211x1211 | png | recipe card |
| odesa-borscht.png | Одеський борщ | Odesa borscht | 1211x1211 | png | recipe card |
| cherkasy-borscht.png | Черкаський борщ | Cherkasy borscht | 1211x1211 | png | recipe card |
| green-borscht-with-chicken-broth.png | Зелений борщ на курячому бульйоні | Green borscht with chicken broth | 1211x1211 | png | recipe card |
| classic-green-borscht.png | Класичний зелений борщ | Classic green borscht | 1211x1211 | png | recipe card |
| volyn-borscht.png | Волинський борщ | Volyn borscht | 1211x1211 | png | recipe card |
| borscht-with-sour-tomatoes-and-prunes.png | Борщ із квашеними томатами та чорносливом | Borscht with sour tomatoes and prunes | 1211x1211 | png | recipe card |

These images are pages from the recipe booklet, not the recipe cards used in play.

## Recipe card test sheet

`recipe-cards-test.png` holds simple text versions of the 21 recipe cards in English, generated from [`docs/recipe-cards.json`](../docs/recipe-cards.json). See [`docs/recipe-cards.md`](../docs/recipe-cards.md).

- 2400x1200 px, 6 × 4 uniform grid without gaps, 400x300 px per card.
- Slots 1–21 are the cards (slot number equals card number), slot 22 is the back, slots 23–24 are empty.
- `background-size: 600% 400%`; with `i = card - 1`: `background-position: calc((i % 6) * 100% / 5) calc(floor(i / 6) * 100% / 3)`.
- For testing only: the text is baked in. In the game, render the text in HTML from the data so it can be translated.

## Ingredient card sheets

The 185-card deck contains many duplicates, so the sheets hold one image per unique card. Card data (names, cost, VP, type, copies) is in [`docs/ingredient-cards.md`](../docs/ingredient-cards.md).

| Filename | Contents | Grid | Dimensions | Format |
|---|---|---|---|---|
| `INGREDIENT-LIST.jpeg` | 27 of the 29 base ingredients, plus a card back | 7 × 4 | 1248x832 | jpeg |
| `INGREDIENT-LIST-UNIQUE.jpeg` | 7 special cards (row 1) and 6 extra cards (row 2); slot 14 is a duplicate Salo, do not use | 7 × 2 | 1344x756 | jpeg |

These replace the removed 185-slot placeholder sheet `cards-ingredients-test.png` and its 15 × 13 CSS formula.

**`INGREDIENT-LIST.jpeg` slots** (left to right, top to bottom): slots 1–21 are cards #001–#021; slots 22–27 are cards #024–#029; slot 28 is the back. The card number therefore does not equal the slot number after #021.

**`INGREDIENT-LIST-UNIQUE.jpeg` slots:** slots 1–14 are cards #001–#014. This numbering is separate from the base sheet.

### Known problems in the sheets

- Mutton on Bone (#022) and Chicken (#023) are missing.
- The artwork of Pork (#009) and Bell Pepper (#010) is swapped.
- Several printed values and type icons differ from the card list; see "Mismatches" in `ingredient-cards.md`.
- The card text is baked in and English only, so it cannot be translated.
- Both sheets have white margins and gaps between cards, so percentage-based sprite positioning will not line up. Crop the cards to a uniform grid before using them in CSS.

### Images used by the game

`python3 tools/build-card-sprite.py` (needs Pillow) cuts these files from the sheets above. Do not edit them by hand.

| Filename | Contents | Grid | Dimensions |
|---|---|---|---|
| `ingredient-cards.webp` | Artwork of all 42 ingredients, in ingredient type ID order | 7 × 6 | 1232x948 |
| `category-icons.webp` | Common, rare, special, additional | 4 × 1 | 192x48 |
| `card-back.webp` | Card back; still reads "Test cards" | 1 × 1 | 158x190 |

- Only the artwork is used. Names and values are HTML, and the badges on the card cover the values printed in the artwork.
- The swapped Pork and Bell Pepper artwork is corrected.
- Mutton on Bone and Chicken come from the small cards printed in `recipe/crimean-tatar-borscht.png` and `recipe/green-borscht-with-chicken-broth.png`. They are about 65 px wide, so they look blurry. Replace them when better art is available.

## Shkvarky (expansion) card sheet

| Filename | Contents | Grid | Dimensions | Format |
|---|---|---|---|---|
| `shkvarky-cards.jpeg` | All 20 event cards; slot number equals card number; no card back | 5 × 4 | 1344x756 | jpeg |

Card texts are in [`docs/shkvarky-cards.md`](../docs/shkvarky-cards.md). Much of the small text on the sheet is garbled, and #17 contradicts the printed card, so treat it as placeholder art. It also needs cropping before use as a sprite.

## Sample cards

Photos of real cards, usable as a reference for values:

| Filename | Card | Dimensions |
|---|---|---|
| `card1.png` | Вінницьке сало (cost 6, additional, replaces any recipe ingredient) | 200x297 |
| `card2.png` | Морква (cost 2, VP 0, common) | 209x301 |
| `card3.png` | Томатна паста (cost 2, VP 1, common) | 211x296 |

## BGA notes

- `img/README` says not to use subdirectories, but the recipe images are in `img/recipe/`. Resolve this before deployment.
- `img/README` also recommends fewer than 10 files, none larger than 4 MB. All files are under 4 MB; the file count is over.
- Original copies of the first supplied photos are in `/projects/bga/img-original-backup/`.
