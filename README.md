# Борщ (Borscht) — Board Game Arena

**Digital adaptation of the Ukrainian board game Borscht (2024) for Board Game Arena (BGA).**

Compete with other players in cooking borscht! Collect ingredients, trade products at the market, complete your recipe, and prepare the best dish.

<p align="center">
  <strong>2–7 Players · 10–20 Minutes · Ages 8+</strong>
</p>

---

<p align="center">
  <img src="img/play-process.webp" width="800" alt="Borscht — Ukrainian board game by Oleksandr Kuksin, cards laid out during play">
</p>
<p align="center"><em>Borscht — Ukrainian board game by Oleksandr Kuksin.</em></p>

## About the Game

**Borscht** is a competitive card game about cooking the traditional Ukrainian dish.

At the beginning of the game, each player chooses a borscht recipe. It can include different ingredients, such as pears, beans, or fish.

Players collect ingredients, manage their hands, trade products at the market, and compete to complete their recipes.

The goal is to gather all required ingredients and cook your borscht.

### Game Information

| Property | Details |
|---|---|
| Game | Борщ (Borscht) |
| Release year | 2024 |
| Designer | Oleksandr Kuksin |
| Artist | Максим Гнатик (Maksym Hnatyk) |
| Publisher | Lord of Boards |
| Players | 2–7 |
| Playing time | 10–20 minutes |
| Recommended age | 8+ |
| BoardGameGeek ID | 423560 |
| Platform | Board Game Arena |

### Original Game

[View Borscht on BoardGameGeek](https://boardgamegeek.com/boardgame/423560/borscht)

---

## Gameplay Overview

The game focuses on three main activities:

### 1. Collect Ingredients

Find the ingredients required by your recipe. Some products are easy to obtain, while others are harder to find.

### 2. Trade at the Market

Players can exchange cards in several ways:

- Exchange multiple cards from their hand for one more valuable market card.
- Exchange several cheaper market cards for one more valuable card from their hand.
- Draw additional cards from the deck.

### 3. Cook Borscht

Collect all ingredients specified by your recipe.

Add sour cream and dill to complete your dish. Pepper can also be used to make your opponents' dishes more spicy.

---

## Digital Version

This repository contains the digital implementation of Borscht for Board Game Arena.

The project aims to bring the original tabletop experience online while supporting multiplayer gameplay through the BGA platform.

### Planned Features

- Multiplayer gameplay for 2–7 players.
- Digital card management.
- Ingredient collection and trading.
- Market interactions.
- Recipe selection and completion.
- Game state management.
- Player statistics.
- Game history and notifications.
- Responsive game interface.
- Integration with Board Game Arena.

---

## Technology Stack

The project uses the Board Game Arena Studio development framework.

| Technology | Purpose |
|---|---|
| PHP | Backend game logic |
| JavaScript | Frontend game interface |
| CSS | Game board and card styling |
| BGA Framework | Multiplayer and game lifecycle |
| Git | Version control |

---

## Project Structure

```text
.
├── modules/
│   ├── php/
│   │   ├── States/
│   │   └── Game.php
│   └── js/
│       └── Game.js
├── img/                  # Images; inventory in img/ASSETS.md
│   └── recipe/           # Recipe artwork
├── docs/                 # Rules summaries and ingredient card data
├── tranlsates/           # Recipe text (CSV)
├── gameinfos.jsonc
├── stats.jsonc
└── README.md
```

The structure follows the Board Game Arena Studio project conventions. Additional modules and assets will be introduced during development.

---

## Development

### Requirements

- Board Game Arena Studio developer account.
- PHP 8.4.
- PhpStorm or another PHP-compatible IDE.
- Git.
- SFTP access to the BGA Studio project.

### Local Setup

Clone the repository:

```bash
git clone <repository-url>
cd <repository-directory>
```

Configure your local development environment and BGA Studio SFTP deployment.

For detailed instructions, see the [BGA Studio Documentation](https://doc.studio.boardgamearena.com/).

### Deployment

The game is developed locally and synchronized with BGA Studio using SFTP.

Changes can be tested through the BGA Studio development environment.

---

## Project Status

<details>
<summary>Development roadmap</summary>

- [ ] Initial project setup.
- [ ] Implement game metadata and player configuration.
- [ ] Design game states.
- [ ] Implement card and ingredient management.
- [ ] Implement recipe selection.
- [ ] Implement market mechanics.
- [ ] Implement trading actions.
- [ ] Implement cooking mechanics.
- [ ] Implement scoring and statistics.
- [ ] Implement game-end conditions.
- [ ] Develop the game interface.
- [ ] Add animations and notifications.
- [ ] Test multiplayer gameplay.
- [ ] Prepare the game for publication on BGA.

</details>

---

## Credits

**Original Board Game:** Borscht (2024)

- Designer: Oleksandr Kuksin
- Artist: Maksym Hnatyk
- Publisher: Lord of Boards

Original game information:

[BoardGameGeek — Borscht](https://boardgamegeek.com/boardgame/423560/borscht)

---

## License and Intellectual Property

This repository contains the source code for the digital adaptation project.

### Licensing
The developer's own original contributions to this digital adaptation are licensed under the terms of `LICENSE` (Apache 2.0). The code is produced on the Board Game Arena Studio platform, as noted by the BGA attribution comment required by `LICENCE_BGA`:

> “This code has been produced on the BGA studio platform for use on http://boardgamearena.com”.

### Original game materials
The original board game Borscht (2024), its rules, artwork, illustrations, card designs, and other intellectual property remain the property of their respective rights holders.

The `img/` directory contains photos and artwork from the original board game. Their usage rights have not been confirmed; see [`img/ASSETS.md`](img/ASSETS.md).

Any commercial distribution, publication, or use of original game assets is subject to the necessary permissions and licensing agreements.
