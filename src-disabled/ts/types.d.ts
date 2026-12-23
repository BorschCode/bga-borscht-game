/**
 * This code has been produced on the BGA studio platform for use on http://boardgamearena.com.
 */
interface borschtPlayer extends Player {
    id: number;
    no: number;
    energy: number; // any information you add on each result['players']
}

interface borschtGamedatas extends Gamedatas<borschtPlayer> {
    // Add here variables you set up in getAllDatas
}
   
/*
 * Describe here the types for your state args
 */
interface PlayerTurnArgs {
    playableCardsIds: number[];
}
   
/*
 * Describe here the types for your notif args
 */
