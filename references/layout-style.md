# Style the table and pieces

## Group by position and spacing

Start with the existing BGA background and a transparent centered table. Let components determine the width of each group. Use close spacing within a group (around 5–10px) and more between independent areas (around 20px). Avoid full-width panels, nested boxes, decorative gradients, extra branding and instructional paragraphs on the table.

Where ownership needs emphasis, try a single translucent surface (`#FFFFFF66` on a light background), a 15px radius and an optional 2px outline in the player's BGA color. Center the player's name in bold, using their assigned color with a contrasting stroke or backing. Inherit BGA typography by default. Keep native panels compact, with related counters together. Adapt surfaces for dark themes and background preferences. Aim for at least 4.5:1 text contrast and pair color with shapes, symbols or text.

These are starting values. Reuse existing project conventions. For example, independent player areas can wrap while slots within each area keep their relationship.

```scss
.player-tables {
  display: flex;
  flex-wrap: wrap;
  justify-content: center;
  align-items: flex-start;
  gap: 20px;
}

.placement-grid {
  display: grid;
  grid-template-columns: repeat(var(--columns), var(--card-width));
  gap: 8px;
}

.placement-slot {
  width: var(--card-width);
  aspect-ratio: var(--card-ratio);
}
```

Scope selectors to the game. Define the column count from the rules and give slots and pieces the same dimensions. Keep appearance styles available when a piece moves outside its stock. Use absolute positioning inside a positioned board for printed spaces, with coordinates relative to the board's aspect ratio.

## Make placeholders playable

- Establish the intended footprint, orientation and proportions before artwork. Use simple CSS geometry and short translated labels. Distinguish card fronts from generic backs, hex tiles from square ones, and tokens from slots.
- Show the information needed to decide on the piece itself. For instance, a visible card can show cost in a corner, name in the center and effect below. Use actual viewer data. Keep technical IDs out of visible labels.
- Give stacks a visible edge and an attached public count when permitted. Reserve the same footprint for empty slots, changing only the visible contents. Keep targets and counts clear of overlapping pieces.
- Keep the renderer, stock membership, dimensions and click area stable when replacing placeholders with supplied art. Preserve existing mapped artwork when extending a game.

## Show what can be played

Style the project's existing stock and state hooks. Make eligible pieces apparent before hover with a clear outline or glow. Distinguish selected pieces with a stronger solid outline and a second cue such as a check mark. Mark legal empty destinations with dashed outlines. Subdue unavailable pieces only where useful and keep their information readable. Use outlines or overlays that leave geometry unchanged and allow pointer events through decorative layers.

Provide equivalent touch feedback and visible keyboard focus where supported. Hover may reinforce a cue. Drive highlights from authorized state choices and clear them on exit or loss of eligibility. If action logic is pending, prepare the styles and report the missing hooks. Never infer legality from an empty slot.
