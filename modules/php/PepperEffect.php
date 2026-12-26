<?php

declare(strict_types=1);

namespace Bga\Games\borscht;

/**
 * What a played Hot Pepper or Black Pepper does to each affected player.
 */
enum PepperEffect: string
{
    /** Move the named ingredient to the borscht of the player who played the pepper. */
    case TAKE = 'take';
    /** Discard the named ingredient from its borscht. */
    case DISCARD = 'discard';
    /** Take a random card from the hand. */
    case TAKE_FROM_HAND = 'takeFromHand';
}
