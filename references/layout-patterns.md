# Compose the table around a turn

For each common decision, identify the source, the destination and what the viewer compares before choosing. Include temporary decisions such as choosing one of two drawn cards. Check how those needs change with player count and as the table fills.

Aim to keep these elements together in a centered, roughly square area below the native action bar. Leave an inactive margin for touch scrolling and deselection where supported. Let secondary areas continue down the page. Bring an opponent's area into the main comparison when the rules make it a frequent target. Keep public components inspectable on the table and essential information such as objectives, scores and turn context easy to review even when the player panels are collapsed.

Preserve adjacency, facing, order, meaningful distances and ownership from the rules. Adapt seating and spacing for a single viewer. Keep the table stable across turns and reserve a nearby space for frequent temporary choices so targets don't move under the pointer.

## Pick or combine arrangements

These examples describe design decisions. No other game checkout or assets are needed.

| When the decision depends on… | Arrange the table like this |
| --- | --- |
| A route or position on one board (Heat, Ticket to Ride) | Center the board as one unit. Anchor pieces to its coordinate system. Put the relevant supply along an edge and the viewer's hand close to that edge. |
| Drafting into fixed positions (Castle Combo, Pixies) | Align each deck and discard with its offer. Keep the viewer's placement grid close to the offer. Wrap whole player areas below it. |
| Drawing and comparing cards (Sea Salt & Paper) | Group deck and discards beside the viewer's area when space allows. Stack them above it on narrow tables. Place temporary draws next to their source. |
| A shared geometric supply (Azul) | Arrange factories around the common pool. Derive positions from the actual factory count and component footprint. Keep the center usable as it fills. |
| Building a personal area (Akropolis) | Put the supply beside or above the viewer's construction. Allow growth in legal directions and keep placement targets reachable. Give secondary constructions their own space. |
| Two opposing positions (King of Tokyo Duel) | Compose the two sides around their shared tracks and offer. Keep text upright and preserve directional relationships. |
| A growing tableau (Conspiracy) | Preserve row dependencies and exposed information. Wrap independent groups or extend the table vertically before obscuring relevant values. |

Example for a draft into a personal grid, within the available BGA play area

```text
Wide                                  Narrow
         Round 2 / 4                       Round 2 / 4
   [deck] [offer row] [discard]        [deck][offer row][discard]
   [deck] [offer row] [discard]        [deck][offer row][discard]

 [my grid] [grid B] [grid C]                 [my grid]
                                             [grid B]
                                             [grid C]
```

If comparison with the offer is difficult from the edge of a wide row, center the viewer's grid under the offer and start the remaining grids on the next row. Preserve player order. For spectators, omit private areas and use the public play order.
