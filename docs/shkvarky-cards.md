 # Shkvarky (Cracklings) Event Cards

The "Шкварки" mini-expansion: 20 unique event cards, one copy each. Expansion rules are in section 8 of `rozshiren-pravila-54290529.md`.

Image: `img/shkvarky-cards.jpeg`. Slot number equals card number (5 × 4 grid, left to right, top to bottom).

## Cards

Duration is **instant** (resolve, then remove from the game) or **permanent** (stays by the Market until the end of the game). On the printed cards, permanent cards have a red title. "Confirmed" means it was checked against a printed card or the rules PDF; "wording" means it was inferred from the effect text.

| # | English | Ukrainian | Effect | Duration | Basis |
|---|---|---|---|---|---|
| 1 | The supplier mixed everything up | Постачальник усе переплутав | Starting with the active player, each player in turn discards all ingredient cards from their hand and draws 5 new ones from the deck. | instant | confirmed |
| 2 | The talkative cook blabbed everything | Балакучий кухар усе розбазікав | All players place their recipe cards face-up and leave them that way until the end of the game. | instant | confirmed |
| 3 | The dairy went sour | Молочка скисла | From now on, to protect yourself from any pepper card, you must play 2 Sour Creams. | permanent | confirmed |
| 4 | Animal rights rally | Мітинг захисників тварин | Each player discards pork or beef from their borscht. | instant | wording |
| 5 | Harvest day | День збору врожаю | Each player discards 1 ingredient from their borscht that is currently on the Market. | instant | wording |
| 6 | Over-salted | Пересолили | From now on, no new additional ingredients can be added to a borscht (already added ingredients remain). | permanent | wording |
| 7 | Sanitary inspection closed the market | Санепідемстанція закрила ринок | The active player discards any 2 ingredients from the Market. From now on, the Market cannot have more than 6 ingredients. | permanent | confirmed |
| 8 | The cook lost their sense of smell after COVID | Кухар втратив нюх після ковіду | Each player discards any additional ingredient from the borscht of the player to their right. | instant | wording |
| 9 | Lost the shopping list | Загубили список покупок | Each player discards 1 ingredient from their borscht that is NOT currently on the Market. | instant | confirmed |
| 10 | Mice got into the pantry | У коморі завелися миші | Each player discards any 2 ingredients from the hand of the player to their left. | instant | confirmed |
| 11 | Unlucky thief | Злодюжка-невдаха | The player with the lowest number of VP may take an ingredient from another player's borscht into their own. | instant | wording |
| 12 | Spilled the spices | Розсипали спеції | Each player discards an ingredient from the borscht of the player to their left (they may protect themselves with Sour Cream). | instant | wording |
| 13 | Default, crisis, inflation | Дефолт, криза, інфляція | From now on, when exchanging at the Market, you must pay 1 more. | permanent | wording |
| 14 | Envious neighbors | Заздрісні сусіди | The player with the highest number of VP discards any rare ingredient from their borscht. | instant | wording |
| 15 | Fair | Ярмарок | Each player may once exchange 1 ingredient from their hand for 1 ingredient from any other player's hand. | instant | wording |
| 16 | The bag ripped | Порвалася торбинка | From now on, each player may hold no more than 4 cards in their hand. | permanent | wording |
| 17 | Bought cayenne pepper | Закупили каєнський перець | From now on, the Hot Pepper effect is to take / discard 2 ingredients instead of 1. Protecting against this effect takes 1 Sour Cream (exception cut off, see below). | permanent | confirmed |
| 18 | Blackout | Блекаут | Each player may immediately put down 1 ingredient card from their hand into their borscht. (incomplete, see below) | instant | wording |
| 19 | Total chaos in the kitchen | Тотальний гармидер на кухні | Each player passes their recipe card to the player on their left and now cooks that new borscht. (incomplete, see below) | instant | wording |
| 20 | Burnt sauté (zasmazhka) | Згоріла засмажка | All players discard onion and carrot from their borschts. | instant | confirmed |

**#2 is instant even though its result lasts:** its title is printed in black in both rulebooks. The recipe cards stay face-up, but the event card itself is removed from the game.

## Incomplete card text

The last lines of #17–#19 were cut off in the source photo.

- **#17:** the printed card in `img/crds-extra-example.webp` reads "Для захисту від цього ефекту потрібна 1 сметана (якщо в грі …" ("Protecting against this effect takes 1 Sour Cream (if in play …"). The rest is hidden. It probably refers to #3 "The dairy went sour", but this is unconfirmed.
- **#18:** the number "1 ingredient" comes only from the generated sheet, not from the photo.
- **#19:** the ending in the generated sheet is also not confirmed by the photo.

## Problems in `img/shkvarky-cards.jpeg`

- Much of the small text is garbled, for example #1 "drawa 8 usw unos", #12 "disparda" and #17 "3 ingradiants".
- #17 asks for several Sour Creams; the printed card says 1.
- Some card numbers are misprinted, for example #002, #004 and #005.
- The corner icons are inconsistent and do not show the instant/permanent difference.
- Text is baked in and English only, so it cannot be translated. Use this document as the text source.
- The cards have margins and gaps between them; crop to a uniform grid before using the sheet as a CSS sprite.
