type ElementOrId = Element | string;

type BgaLibraryName = 'bga-animations' | 'bga-autofit' | 'bga-cards' | 'bga-dice' | 'bga-jump-to' | 'bga-score-sheet' | 'bga-zoom';

declare const define: Function;

declare const ebg: {
  core: {
    gamegui: any;
  }
  counter: {
    new (): Counter;
  };
  popindialog: {
    new (): PopinDialog;
  };
};

declare const dojo: Dojo;

declare const gameui: GameGui;

/**
 * Global contains replay number in live game, it is set to undefined (i.e. not set) when it is not a replay mode, so consequentially the good check is typeof g_replayFrom != 'undefined' which returns true if the game is in replay mode during the game (the game is ongoing but the user clicked "replay from this move" in the log)
 */
declare const g_replayFrom: number | undefined;

/**
 * The URL to the root of the game files, for example to access dynamically to an image.
 * 
 * @deprecated use this.bga.images.getImgUrl()
 */
declare const g_gamethemeurl: string;

/**
 * Returns true if the game is in archive mode after the game (the game has ended)
 */
declare const g_archive_mode: boolean;

/**
 * Returns an object if the game is in tutorial mode, or undefined otherwise. 
 */
declare const g_tutorialwritten: Object | undefined;

/**
 * Returns a translated sentence.
 * 
 * @param str english sentence
 */
declare function _(str: string): string;

/**
 * Alias for `dojo.byId`. Pass an element through unchanged, or look up an
 * element by its ID. An ID with no match returns `null`.
 */
declare const $: Dojo['byId'];

/**
 * Loads a versionned BGA game lib.
 * 
 * @param name the name of the lib, usually prefixed by `bga-`
 * @param version the version, either taking the last available version `1.x` or a fixed version `1.0.0`
 */
declare function getLibUrl(name: BgaLibraryName, version: string): string;

/**
 * Loads a versionned ESM lib.
 * 
 * Example of usage: `const BgaAnimations = await importEsmLib('bga-animations', '1.x');`
 */
declare function importEsmLib(name: BgaLibraryName, version: string): Promise<any>;

/**
 * Loads Dojo (UMD) libs.
 * 
 * Example of usage: `const [Counter, Stock] = await importDojoLibs(["ebg/counter", "ebg/stock"]);`
 */
declare function importDojoLibs(names: string[]): Promise<any[]>;

interface Gamestate {
    active_player?: string;
    args: any;
    id: string;
    name: string;
    type: string;
    description?: string;
    descriptionmyturn?: string;
    private_state?: Gamestate;
}

interface Gamedatas<P extends Player = Player> {
  gamestate: Gamestate;
  gamestates: { [gamestateId: number]: Gamestate };
  playerorder: number[];
  players: { [playerId: number]: P };
}

interface Player {
  beginner: boolean;
  color: string;
  eliminated: number;
  id: string | number;
  is_ai: string;
  name: string;
  score: string;
  zombie: number;
}

declare class GameNotifQueue {
  next_log_id: number;

  /**
   * Set the notification deinfed by notif_type as "synchronous"
   * @param notif_type - the type of notification
   * @param duration - the duration of notification wait in milliseconds
   * If "duration" is specified: set a simple timer for it (milliseconds)
   * If "duration" is not specified, the notification handler MUST call "setSynchronousDuration"
   */
  setSynchronous(notif_type: string, duration?: number): void;
  /**
   * Set dynamically the duration of a synchronous notification
   * MUST be called if your notification has not been associated with a duration in "setSynchronous"
   * @param duration - how long to hold off till next notficiation received (milliseconds)
   */
  setSynchronousDuration(duration: number): void;

  /**
   * Ignore notification if predicate is true
   * @param notif_type  - the type of notificatio
   * @param predicate - the function that if returned true will make framework not dispatch notification.
   * NOTE: this cannot be used for syncronious unbound notifications
   */
  setIgnoreNotificationCheck(notif_type: string, predicate: (notif: object) => boolean): void;
}

interface AddActionButtonParams {
  color?: 'primary' | 'secondary' | 'alert';
  id?: string;
  classes?: string | string[];
  destination?: HTMLElement;
  title?: string;
  disabled?: boolean;
  tooltip?: string;
  confirm?: string | (() => string | undefined | null); 
  autoclick?: boolean | { abortSignal?: AbortSignal, pausable?: boolean };
}

declare class StatusBar {
  /**
   * Set the title displayed on the status bar. Il will automatically apply styling on `${you}`, `${actplayer}`, or any variable passed in args (for example, entering state args).
   * 
   * @param {string} title the title to set
   * @param {Object} args the optional args to use in format_string_recursive to format the title
   */
  setTitle(title: string, args?: any): void;

  /**
   * Add a button to the status bar.
   * 
   * @param {string} label the button text
   * @param {Function} callback the function to trigger when clicked
   * @param {AddActionButtonParams} params the optional parameters, by default { color: 'primary', id: null, classes: '', destination: document.getElementById('generalactions'), title: undefined, disabled: false, tooltip: undefined, confirm: undefined, autoclick: false }. 
   *   `color` can be primary (default) (blue), secondary (gray), alert (red)
   *   `id` is the id to set. If null/undefined, the button will not have an id, but you can still manipulate it by storing the reference to the DOM Element returned by the function
   *   `classes` can be a string or an array, so `'disabled blinking'` and `['disabled', 'blinking']` are both possible.
   *   `destination` the DOM Element to add the button to. If not specified, will add it to the status bar.
   *   `title` plain text description of the label. Should be set when the button label is an icon, for accessibility
   *   `disabled` boolean to make the button disabled. Will prevent the callback to be executed
   *   `tooltip` the tooltip of the button
   *   `confirm` the confirm message to display before triggering the callback, if set.
   *   `autoclick` if the button should be auto clicked after a small delay (for Confirmation buttons).
   * 
   * @returns the button DOM element
   */
  addActionButton(label: string, callback: Function, params?: AddActionButtonParams): HTMLButtonElement;

  /**
   * Remove all buttons on the status bar
   */
  removeActionButtons(): void;
}

declare class Images {
  /**
   * Tell the interface to not preload a specific image in your img root directory.
   * 
   * @param {string} image the filename
   */
  dontPreloadImage(image: string): void;

  /**
   * Tell the interface to not preload specific images in your img root directory.
   * 
   * @param {string[]} images the filenames
   */
  dontPreloadImages(images: string[]): void;

  /**
   * Tell the interface to preload a specific image in your img directory.
   * 
   * @param {string} image the filename
   */
  preloadImage(image: string): void;

  /**
   * Tell the interface to preload specific images in your img directory.
   * 
   * @param {string[]} images the filenames
   */
  preloadImages(images: string[]): void;

  /**
   * Returns the img root url, or the image url if a file name is provided.
   * 
   * @param {string | undefined} filename 
   * @returns string
   */
  getImgUrl(filename?: string): string;
}

declare class Sounds {
  /**
   * Load a sound file (from img folder) to be used with play.
   * 
   * @deprecated move the sounds in the `sounds` folder to benefit from autoloading, then remove this call.
   * 
   * @param {string} id the id to be used by play
   * @param {string} fileName the file name, without extension (there should be a .ogg and a .mp3 with that file name in the img folder). If unset, it will try with the id as file name.
   */
  load(id: string, fileName: string): void;

  /**
   * Play the sound with the given id (or filename without extension for preloaded sounds in the `sounds` folder).
   * 
   * @param {string} id the sound id
   */
  play(id: string): void;

  /**
   * Tell the interface to not preload specific sounds in your sound root directory.
   * 
   * @param {string[]} sounds the filenames (without extension)
   */
  dontPreloadSounds(sounds: string[]): void;

  /**
   * Tell the interface to preload specific sounds in your sound directory.
   * 
   * @param {string[]} sounds the filenames (without extension)
   */
  preloadSounds(sounds: string[]): void;
}

declare class UserPreferences {
  onChange?: (prefId: number, value: number) => void;

  /**
   * Get a game-specific user preference value.
   */
  get(prefId: number): number;

  /**
   * Method to programmatically change a game-specific user preference.
   */
  set(prefId: number, value: number): void;

  /**
   * Hide or show a game-specific user preference.
   */
  toggleVisibility(prefId: number, visible?: boolean): void;
}

declare class Players<P extends Player = Player> {
  /**
   * Return the id of the player who is looking at the game. The player may not be part of the game (i.e. spectator)
   * @returns {number} the current player id
   */
  getCurrentPlayerId(): number;

  /**
   * Return the no of the player who is looking at the game. The player may not be part of the game (i.e. spectator)
   * @returns {number | null} the current player no
   */
  getCurrentPlayerNo(): number | null;

  /**
   * Return the current player data stored in gamedatas.players.
   * Can be undefined, if the player isn't at this table (spectator).
   * 
   * @returns {P | undefined} the player
   */
  getCurrentPlayer(): P | undefined;

  /**
   * Returns true if the player on whose browser the code is running is a spectator.
   *
   * @returns {boolean} is current player spectator
   */
  isCurrentPlayerSpectator(): boolean;

  /**
   * Returns true if the player on whose browser the code is running is currently active (it's his turn to play).
   *
   * @returns {boolean} is current player active
   */
  isCurrentPlayerActive(): boolean;

  /**
   * Returns true if the player is currently active (it's his turn to play).
   *
   * @param {number} player_id the player to check
   * @returns {boolean} is specified player active
   */
  isPlayerActive(player_id: number): boolean;

  /**
   * Return the id of the active player, or null if we are not in an ACTIVE_PLAYER type state.
   * @returns {number | null} the active player id
   */
  getActivePlayerId(): number | null;

  /**
   * Return the no of the active player, or null if we are not in an ACTIVE_PLAYER type state.
   * @returns {number | null} the active player no
   */
  getActivePlayerNo(): number | null;

  /**
   * Return the active player, or null if we are not in an ACTIVE_PLAYER type state.
   * 
   * @returns {P | null} the active player
   */
  getActivePlayer(): P | null;

  /**
   * @deprecated use getPlayerById.
   */
  getPlayer(playerId: number) : P | undefined;

  /**
   * Return the player data stored in gamedatas.players.
   * Can be undefined, if the player isn't at this table (spectator).
   * 
   * @returns {Object | undefined} the player
   */
  getPlayerById(playerId: number) : P | undefined;

  /**
   * Return the player data stored in gamedatas.players.
   * Can be undefined, if the player isn't at this table (spectator).
   * 
   * @returns {Object | undefined} the player
   */
  getPlayerByNo(playerNo: number) : P | undefined;

  /**
   * Return the HTML code for a player name, colored and with optional background.
   * Set params `replaceByYou: true` to write "You" in current player's language instead of the player's name.
   *
   * @param {number} playerId the player id
   * @param {Object} params the call parameters, by default { replaceByYou: false }.
   * @return {string} the formatted player name
   */
  getFormattedPlayerName(playerId: number, params?: {
    replaceByYou?: boolean;
  }): string;

  /**
   * Get the list of current active players ids
   * @returns {number[]} the active player ids
   */
  getActivePlayerIds(): number[];

  /**
   * Get the avatar url of a player.
   * 
   * @param {number} playerId the player id to get the avatar from (or 0 to get the default avatar)
   * @param {32 | 50 | 92 | 184} size the size of the avatar, can be 32, 50, 92 or 184 (default)
   * @returns the avatar url
   */
  getPlayerAvatarUrl(playerId: number, size?: number): string;

  /**
   * Return the no of the player, by id
   * @returns {number | null} the player no, or null if the player id is not a player on this table
   */
  getPlayerNoById(playerId: number): number | null;

  /**
   * Return the id of the player, by no
   * @returns {number} the player id
   */
  getPlayerIdByNo(playerNo: number): number;
}

interface PerformActionParams {
  lock?: boolean;
  checkAction?: boolean;
  checkPossibleActions?: boolean; 
  ignoreDefaultErrorHandler?: boolean;
}

declare class Actions {
  /**
   * Trigger an ajax call for a game action.
   *
   * @param {string} action the action name
   * @param {Object} args the action arguments
   * @param {PerformActionParams} params the call parameters, by default { lock: true, checkAction: true, checkPossibleActions: false, ignoreDefaultErrorHandler: false }. Must be overriden to disable interface lock, or to disable checkAction.
   * @returns Promise of the ajax call, or undefined if there is no call (prevented by checkAction/checkPossibleActions)
   */
  performAction(action: string, args?: any, params?: PerformActionParams): Promise<any>;

  /**
   * Check if player can do the specified action by taking into account:
   *  - if interface is locked it will return false and show message "An action is already in progress", unless nomessage set to true
   *  - if player is not active it will return false and show message "This is not your turn", unless nomessage set to true
   *  - if action is not in list of possible actions (defined by "possibleaction" in current game state) it will return false and show "This move is not authorized now" error (unconditionally).
   *  - otherwise returns true
   *
   * @param {string} action the action to test
   * @param {boolean} nomessage if we want a silent check
   * @returns {boolean} the action is possible
   */
  checkAction(action: string, nomessage?: boolean): boolean;

  /**
   * This is independent of the player being active, so can be used instead of this.checkAction(). This is particularly useful for multiplayer states when the player is not active in a 'player may like to change their mind' scenario. Unlike this.checkAction, this function does NOT take interface locking into account
   * if action is not in list of possible actions (defined by "possibleaction" in current game state) it will return false and show "This move is not authorized now" error (unconditionally).
   * otherwise returns true
   *
   * @param {string} action the action to test
   * @returns {boolean} the action is possible
   */
  checkPossibleActions(action: string): boolean;
}

declare class Notifications {
    /**
     * Auto-detect all notifications declared on the game object (functions starting with `notif_`)
     * and register them with dojo.subscribe.
     * Registered notifications will be synchronous and will have a minimum duration (if animations are active, by default 500ms with text and 1ms without).
     * If the notification function returns a Promise, the notification will end when the promise AND the minimum durations are over.
     * In case of a notification function returning a Promise, the dev is rsponsible to make it resolve instantaneously if animations are not active.
     *
     * Example of usage: `setupNotifications() { this.notifications.setupPromiseNotifications(); }`
     * And declaration of a notif will just be :
     * `notif_playedCard: function(args) { this.getPlayerTable(args.playerId).playCard(args.card); }`
     *
     * @param {Object} params the call parameters, by default { prefix: 'notif_', minDuration: 500, minDurationNoText: 1, logger: null, ignoreNotifications: [], onStart: undefined, onEnd: undefined, }.
     */
    setupPromiseNotifications(params?: {
      prefix?: string;
      minDuration?: number;
      minDurationNoText?: number;
      handlers?: Object[];
      logger?: Function;
      ignoreNotifications?: string[];
      onStart?: (notifName: string, msg: string, args: any) => any;
      onEnd?: (notifName: string, msg: string, args: any) => any;
    }): void;
}

interface Display3DViewSettings {
  minXAxis?: number;
  maxXAxis?: number;
  minZAxis?: number;
  maxZAxis?: number;
  minXPos?: number;
  maxXPos?: number;
  minYPos?: number;
  maxYPos?: number;
  minZoom?: number;
  maxZoom?: number;
  xAxis?: number;
  zAxis?: number;
  xPos?: number;
  yPos?: number;
  zoom?: number;
}

interface Display3DDraggableSettings {
  enabled?: boolean;
  multiplier?: number;
  rotationMultiplier?: number;
  slideMultiplier?: number;
}

interface Display3DZoomByWheelSettings {
  enabled?: boolean;
  multiplier?: number;
  zoomMultiplier?: number;
}

interface Display3DInitSettings {
  elements?: HTMLElement[];
  showControls?: boolean;
  view?: Display3DViewSettings;
  draggable?: boolean | number | Display3DDraggableSettings;
  zoomByWheel?: boolean | number | Display3DZoomByWheelSettings;
}

declare class Display3D {
        /**
         * Initializes the 3D display mode.
         *
         * @param {Object} [settings]
         * @param {HTMLElement[]} [settings.elements] Elements transformed by the 3D view.
         * @param {boolean} [settings.showControls=true] Whether to show the legacy 3D controls.
         * @param {Object} [settings.view] Initial view values and optional min/max bounds.
         * @param {boolean|number|Object} [settings.draggable] Enables drag controls, optionally with multipliers.
         * @param {boolean|number|Object} [settings.zoomByWheel] Enables wheel zoom, optionally with a multiplier.
         */
        init3d(settings?: Display3DInitSettings): void;

        /**
         * Replaces the elements transformed by this 3D view.
         *
         * @param {HTMLElement[]} elements
         */
        setElements(elements: HTMLElement[]): void;

        /**
         * Add new elements transformed by this 3D view.
         *
         * @param {HTMLElement[]} elements
         */
        addElements(elements: HTMLElement[]): void;

        /**
         * Applies relative changes to the current 3D view.
         *
         * @param {number} xaxis Relative X-axis rotation delta.
         * @param {number} xpos Relative X-position delta.
         * @param {number} ypos Relative Y-position delta.
         * @param {number} zaxis Relative Z-axis rotation delta.
         * @param {number} scale Relative zoom delta.
         */
        change3d(xaxis: number, xpos: number, ypos: number, zaxis: number, scale: number): void;

        /**
         * Resets the 3D view to the neutral position, respecting configured bounds.
         */
        resetView(): void;

        /**
         * Applies a relative rotation to the 3D view.
         *
         * @param {number} x Relative X-axis rotation delta.
         * @param {number} y Relative Z-axis rotation delta.
         */
        rotate(x: number, y: number): void;

        /**
         * Applies a relative translation to the 3D view.
         *
         * @param {number} x Relative X-position delta.
         * @param {number} y Relative Y-position delta.
         */
        slide(x: number, y: number): void;

        /**
         * Applies a relative zoom change to the 3D view.
         *
         * @param {number} inc Relative zoom delta.
         */
        zoom(inc: number): void;

        /**
         * Sets the zoom to an absolute value.
         *
         * @param {number} value
         */
        setZoom(value: number): void;

        /**
         * Enables or disables right-button rotation and middle-button slide dragging.
         *
         * @param {boolean|number|Object} [enabled=true] Enable flag, shared multiplier, or settings object.
         * @param {Object|number} [settings] Drag multipliers, or a shared multiplier.
         * @param {boolean} [settings.enabled=true] Enable flag when using object form.
         * @param {number} [settings.multiplier] Shared rotation and slide multiplier.
         * @param {number} [settings.rotationMultiplier=0.1] Right-button rotation multiplier.
         * @param {number} [settings.slideMultiplier=1] Middle-button slide multiplier.
         */
        setDraggable(enabled?: boolean | number | Display3DDraggableSettings, settings?: number | Display3DDraggableSettings): void;

        /**
         * Enables or disables mouse wheel zoom.
         *
         * @param {boolean|number|Object} [enabled=true] Enable flag, zoom multiplier, or settings object.
         * @param {Object|number} [settings] Wheel zoom settings, or a zoom multiplier.
         * @param {boolean} [settings.enabled=true] Enable flag when using object form.
         * @param {number} [settings.multiplier=0.1] Wheel zoom multiplier.
         * @param {number} [settings.zoomMultiplier=0.1] Wheel zoom multiplier alias.
         */
        setZoomByWheel(enabled?: boolean | number | Display3DZoomByWheelSettings, settings?: number | Display3DZoomByWheelSettings): void;

        /**
         * Sets the minimum X-axis rotation, or clears it with null.
         *
         * @param {?number} [value=null]
         */
        setMinXAxis(value?: number | null): void;

        /**
         * Sets the maximum X-axis rotation, or clears it with null.
         *
         * @param {?number} [value=null]
         */
        setMaxXAxis(value?: number | null): void;

        /**
         * Sets the minimum Z-axis rotation, or clears it with null.
         *
         * @param {?number} [value=null]
         */
        setMinZAxis(value?: number | null): void;

        /**
         * Sets the maximum Z-axis rotation, or clears it with null.
         *
         * @param {?number} [value=null]
         */
        setMaxZAxis(value?: number | null): void;

        /**
         * Sets the minimum X-position, or clears it with null.
         *
         * @param {?number} [value=null]
         */
        setMinXPos(value?: number | null): void;

        /**
         * Sets the maximum X-position, or clears it with null.
         *
         * @param {?number} [value=null]
         */
        setMaxXPos(value?: number | null): void;

        /**
         * Sets the minimum Y-position, or clears it with null.
         *
         * @param {?number} [value=null]
         */
        setMinYPos(value?: number | null): void;

        /**
         * Sets the maximum Y-position, or clears it with null.
         *
         * @param {?number} [value=null]
         */
        setMaxYPos(value?: number | null): void;

        /**
         * Sets the minimum zoom, or clears it with null.
         *
         * @param {?number} [value=null]
         */
        setMinZoom(value?: number | null): void;

        /**
         * Sets the maximum zoom, or clears it with null.
         *
         * @param {?number} [value=null]
         */
        setMaxZoom(value?: number | null): void;
    }

declare class GameArea {
  /**
   * Return the Game Area div (for all displayed game components).
   *
   * @returns the Game Area div element
   */
  getElement(): HTMLDivElement;

  /**
   * Display a banner to tell the players it's the last turn.
   * 
   * @param {string} message the message to display. It should be translated, so surrounded by `_()`. If unset: "This is the last turn!"
   * @param {Object} args (optional) the args to replace in the message.
   */
  addLastTurnBanner(message?: string, args?: any): void;

  /**
   * Remove the last turn banner (for example if the player cancelled a move triggering the last turn).
   */
  removeLastTurnBanner(): void;

  /**
   * Display a banner to tell the players what win condition was reached (for games with multiple win conditions).
   * 
   * @param {string} message the message to display. It should be translated, so surrounded by `_()`.
   * @param {Object} args (optional) the args to replace in the message.
   */
  addWinConditionBanner(message: string, args?: any): void;
}

declare class PlayerPanels {
  /**
   * Return the div on the player board where the dev can add counters and other game specific indicators.
   *
   * @param {number} playerId the player id
   * @returns the div element for game specific content on player panels
   */
  getElement(playerId: number): HTMLDivElement;

  /**
   * Return the div on the player board where the dev can add counters and other game specific indicators.
   *
   * @param {number} playerNo the player no
   * @returns the div element for game specific content on player panels
   */
  getElementByNo(playerNo: number): HTMLDivElement;

  /**
   * Return the score counter of a player.
   *
   * @param {number} playerId the player id
   * @returns the score counter
   */
  getScoreCounter(playerId: number): Counter;

  /**
   * Return the score counter of a player.
   *
   * @param {number} playerNo the player no
   * @returns the score counter
   */
  getScoreCounterByNo(playerNo: number): Counter;

  /**
   * Add a player panel for an automata.
   *
   * @param {number} id the automata id, used to setup scoreCtrl and playerPanels.getElement. 0 or negative value is recommended, to avoid conflict with real player ids.
   * @param {string} name the name of the automata
   * @param {Object} params an object with optional params: color (default black), iconClass (default unset) to set a background image (32px x 32px), score (default undefined)
   */
  addAutomataPlayerPanel(id: number, name: string, params: {
      color?: string;
      iconClass?: string;
      score?: number;
  }): void;
}

interface GenericDialogParams {
  id?: string;
  beforeShow?: (dialog: PopinDialog) => void;
  maxWidth?: number;
  hideCloseIcon?: boolean;
  closeOnOverlayClick?: boolean;
}

declare class Dialogs {
  /**
   * Show an information message during few seconds on page head
   * @param {string} msg the string to display. It should be translated.
   * @param {string} type "info", "error", "only_to_log" If set to "info", the message will be an informative message on a white background. If set to "error", the message will be an error message on a red background and it will be added to log. If set to "only_to_log", the message will be added to the game log but will not popup at the top of the screen.
   */
  showMessage(msg: string, type: 'info' | 'error' | 'only_to_log'): void;

  /**
   * Shows predefined user error that move is unauthorized now.
   */
  showMoveUnauthorized(): void;

  /**
   * Show a dialog with custom HTML. Translate the title and content.
   * The promise resolves when the dialog is hidden or destroyed.
   *
   * @param {string} title dialog title
   * @param {string} content dialog HTML
   * @param {GenericDialogParams} params optional dialog settings
   * @param {string} params.id unique dialog id (automatically generated if omitted)
   * @param {Function} params.beforeShow called with the dialog before showing it, for example to populate its content
   * @param {number} params.maxWidth maximum width in pixels
   * @param {boolean} params.hideCloseIcon hide the default close icon (default false)
   * @param {boolean} params.closeOnOverlayClick close when the overlay is clicked (default true; always false when hideCloseIcon is true)
   * @return {Promise<void>} resolves when the dialog closes
   */
  generic(title: string, content: string, params?: GenericDialogParams): Promise<void>;

  /**
   * Display an information message in a popin.
   *
   * @param {string} text message shown to the user, use _() to translate
   * @param {string} title title of the popin, use _() to translate
   * @return {Promise<void>} resolves when the user clicks Ok
   */
  info(text: string, title: string): Promise<void>;

  /**
   * When an important action with a lot of consequences is triggered by the player, you may want to propose a confirmation dialog. 
   * 
   * @param {string} text message will be shown to user, use _() to translate
   * @return {Promise<boolean>} the result of the user choice
   */
  confirmation(text: string): Promise<boolean>;

  /**
   * You can use this dialog to give user a choice with small amount of options.
   *
   * @param {string} text message will be shown to user, use _() to translate
   * @param {Object} choices associative array "value => text to display"
   * @return {Promise<string | null>} the key of the selected choice, or null if closed
   */
  multipleChoice(text: string, choices: { [value: number]: string }): Promise<string | null>;
}

interface StateClass<TArgs> {
  onEnteringState?(args: TArgs, isCurrentPlayerActive: boolean): void;
  onLeavingState?(args: TArgs, isCurrentPlayerActive: boolean): void;
  onPlayerActivationChange?(args: TArgs, isCurrentPlayerActive: boolean): void;
  args?: TArgs;
}

declare class States {
    /**
     * Set a logger to log entering/leaving state.
     * 
     * Typical usage would be: `this.bga.states.logger = console.log;`
     */
    logger: Function | null;

    /**
     * Associate a state class with a state name (or id).
     * 
     * Typical usage would be: `this.bga.states.register('chooseAction', new ChooseActionState(this, this.bga));`.
     * 
     * The state instance can declare `onEnteringState` / `onLeavingState` / `onPlayerActivationChange` and can access a property called `args` that is automatically filled.
     * 
     * @param {string|number} stateIdOrName the name (or id) of the state
     * @param {StateClass<any>} stateClass the instanciated state class
     */
    register(stateIdOrName: string|number, stateClass: StateClass<any>): void;

    /**
     * Get a state class by state name
     * 
     * @param {string} stateName state name
     * @returns {StateClass<any>} the instanciated state class
     */
    getStateClass(stateName: string): StateClass<any>;

    /**
     * Get the current main state name (ignore private states)
     * 
     * @returns {string} the current main state name
     */
    getCurrentMainStateName(): string;

    /**
     * Get the current player state name (private state name if there is one)
     * 
     * @returns {string} the current player state name
     */
    getCurrentPlayerStateName(): string;

    /**
     * Get the current main state class (ignore private states)
     * 
     * @returns {StateClass<any>} the current main state class (instance)
     */
    getCurrentMainStateClass(): StateClass<any>;

    /**
     * Get the current player state class (private state if there is one)
     * 
     * @returns {StateClass<any>} the current player state class (instance)
     */
    getCurrentPlayerStateClass(): StateClass<any>;

    /**
     * @returns {StateClass<any>[]} the registered state classes (instances)
     */
    getStateClasses(): StateClass<any>[];

    /**
     * Client state is an override of a real server game state, useful in some situations where several steps  must be done on client side without any server interaction.
     * Client state acts like a server game state. Real current server game state can be restored with "restoreServerGameState" method.
     *
     * @param {string} stateName the name of the state
     * @param {Object} args the state args
     */
    setClientState(stateName: string, args: Object): void;

    /**
     * Restore the current server state (when you are in client state).
     */
    restoreServerGameState(): void;
    
    /**
     * @returns if the current state is a client state
     */
    isOnClientState(): boolean;
}

declare class TableOptions {
  /**
   * Get the value of a table option.
   *
   * @param optionId the option id as in the gameoptions.json file
   */
  get(optionId: number): number;

  /**
   * Return true if the table uses turn-based play.
   */
  isTurnBased(): boolean;

  /**
   * Return true if the table uses real-time play.
   */
  isRealTime(): boolean;

  /**
   * Get the table's game version when the game page was loaded.
   */
  getGameVersion(): number;

  /**
   * Get the selected language index from the gameinfos file, or null if the table has no language option.
   */
  getGameLanguage(): number | null;
}

interface Bga<P extends Player = Player, G extends Gamedatas<P> = Gamedatas<P>> {
  gameui: GameGui<P, G>;
  display3D: Display3D;
  statusBar: StatusBar;
  images: Images;
  sounds: Sounds;
  tableOptions: TableOptions;
  userPreferences: UserPreferences;
  players: Players<P>;
  actions: Actions;
  notifications: Notifications;
  gameArea: GameArea;
  playerPanels: PlayerPanels;
  dialogs: Dialogs;
  states: States;
}

declare class GameGui<P extends Player = Player, G extends Gamedatas<P> = Gamedatas<P>> {
  /**
   * Return true if the game is in realtime. Note that having a distinct behavior in realtime and turn-based should be exceptional.
   */
  bRealtime: boolean;  

  /**
   * Returns true during replay/archive mode if animations should be skipped.
   * 
   * @deprecated use this.bga.gameui.bgaAnimationsActive() instead
   */
  instantaneousMode: boolean;

  /**
   * Contains the initial set of data to init the game, created at game start or by game refresh (F5).
   */
  gamedatas: G;

  /**
   * id of the player who is looking at the game. The player may not be part of the game (i.e. spectator) 
   */
  player_id: number;

  /**
   * Flag set to true if the user at the table is a spectator (not a player). 
   * 
   * @deprecated use this.bga.players.isCurrentPlayerSpectator()
   */  
  isSpectator: boolean;

  /**
   * @deprecated use this.bga.states.isOnClientState();
   */  
  on_client_state: boolean;

  /**
   * The player panel score counters.
   * 
   * @deprecated use this.bga.playerPanels.getScoreCounter
   */
  scoreCtrl: {[player_id: number]: Counter};

  bga: Bga<P, G>;

  statusBar: StatusBar;
  sounds: Sounds;

  /**
   * Setup the whole game GUI with datas from the game
   */
  setup(gamedatas: G): void;

  /**
   * This method is called each time we enter a new game state. You can use this method to perform some user interface changes at this moment. To access state arguments passed via calling php arg* method use args?.args. Typically you would do something only for active player, using this.isCurrentPlayerActive() check. It is also called (for the current game state only) when doing a browser refresh (after the setup method is called).
   * 
   * Warning: for MULTIPLE_ACTIVE_PLAYER states: the active players are NOT active yet so you must use onUpdateActionButtons to perform the client side operation which depends on a player active/inactive status. If you are doing initialization of some structures which do not depend on the active player, you can just replace (this.isCurrentPlayerActive()) with (!this.isSpectator) for the main switch in that method. 
   * 
   * @param {string} stateName the name of the state
   * @param {Object} args an object containing the state args
   */
  onEnteringState(stateName: string, args: { args: {[key: string]: any} | null; }): void;

  /**
   * This method is called each time we leave a game state. You can use this method to perform some user interface changes at this point (i.e. cleanup). 
   * 
   * @param {string} stateName the name of the state
   */
  onLeavingState(stateName: string): void;

  /**
   * In this method you can manage "action buttons" that are displayed in the action status bar and highlight active UI elements. 
   * To access state arguments passed via calling php arg* method use args parameter. 
   * 
   * Note: args can be null! For game states and when you don't supply state args function - it is null.
   * 
   * This method is called when the active or multiactive player changes. In a classic ACTIVE_PLAYER state this method is called before the onEnteringState state. 
   * In MULTIPLE_ACTIVE_PLAYER state it is called when a player "active" state changes, so it can be called multiple times during the state.
   * 
   * @param {string} stateName the name of the state
   * @param {Object} args the state args
   */
  onUpdateActionButtons(stateName: string, args: {[key: string]: any} | null): void;

  /**
   * @deprecated use this.bga.states.setClientState
   */
  setClientState(stateName: string, args: {[key: string]: any}): void;

  /**
   * @deprecated use this.bga.states.restoreServerGameState
   */
  restoreServerGameState(): void;

  /**
   * Disable the standard "move" sound for this move (to replace it with your custom sound).
   * To be added in a notification handler.
   */
  disableNextMoveSound(): void;


  /**
   * This function can be overridden in your game to manage some resizing on the client side when the browser window is resized. This function is also triggered at load time, so it can be used to adapt to the :viewport size at the start of the game too.
   */
  onScreenWidthChange(): void;

  /**
   * Returns the getBoundingClientRect ignoring the possible zoom factor linked to the autoscale.
   * Same behaviour as getBoundingClientRect/dojo.position for old browser, but the result is different for browser using the new CSS property norm (Chrome 128+, Firefox mobile)
   * 
   * @param {*} obj element or id of element
   * @returns the bounding client rect full size
   */
  getBoundingClientRectIgnoreZoom(obj: ElementOrId): DOMRect;

  /**
   * Returns true if the player on whose browser the code is running is currently active (it's his turn to play).
   * 
   * @returns {boolean} is current player active
   * 
   * @deprecated use this.bga.players.isCurrentPlayerActive()
   */
  isCurrentPlayerActive(): boolean;

  /**
   * Returns true if the player is currently active (it's his turn to play).
   * 
   * @param {number} player_id the player to check
   * @returns {boolean} is specified player active
   * 
   * @deprecated use this.bga.players.isPlayerActive
   */
  isPlayerActive(player_id: number): boolean;

  /**
   * Get the list of current active players ids
   * @returns {number[]} the active player ids
   * 
   * @deprecated use this.bga.players.getActivePlayerIds
   */
  getActivePlayers(): number[];

  /**
   * Return the id of the active player, or null if we are not in an ACTIVE_PLAYER type state. 
   * @returns {number | null} the active player id
   * 
   * @deprecated use this.bga.players.getActivePlayerId
   */
  getActivePlayerId(): number | null;

  /**
   * Return the HTML code for a player name, colored and with optional background.
   * Set params `replaceByYou: true` to write "You" in current player's language instead of the player's name.
   * 
   * @param {number} playerId the player id
   * @param {Object} params the call parameters, by default { replaceByYou: false }.
   * @return {string} the formatted player name
   * 
   * @deprecated use this.bga.players.getFormattedPlayerName
   */
  getFormattedPlayerName(playerId: number, params?: {
    replaceByYou?: boolean;
  }): string;

  /**
   * This function allows to update the current page title and turn description according to the game state arguments. 
   * Note: this functional also will calls this.onUpdateActionButtons.
   * 
   * @deprecated If you just want to change the page title, use `this.bga.statusBar.setTitle`
   */
  updatePageTitle(): void;

  /**
   * @deprecated use this.bga.statusBar.addActionButton instead
   */
  addActionButton(id: string, label: string, method: string | Function, destination?: string, blinking?: boolean, color?: string): void;

  /**
   * @deprecated use this.bga.statusBar.removeActionButtons instead
   */
  removeActionButtons(): void;

  /**
   * @deprecated use the.bga.actions.performAction
   */
  ajaxcall(url: string, args: object, bind: GameGui, resultHandler: (result: any) => void, allHandler?: (err: any, result?: any) => void): void;

  /**
   * Check if player can do the specified action by taking into account:
   *  - if interface is locked it will return false and show message "An action is already in progress", unless nomessage set to true
   *  - if player is not active it will return false and show message "This is not your turn", unless nomessage set to true
   *  - if action is not in list of possible actions (defined by "possibleaction" in current game state) it will return false and show "This move is not authorized now" error (unconditionally).
   *  - otherwise returns true
   * 
   * @param {string} action the action to test
   * @param {boolean} nomessage if we want a silent check. default false.
   * @returns {boolean} the action is possible
   * 
   * @deprecated use this.bga.actions.checkAction
   */
  checkAction(action: string, nomessage?: boolean): boolean;

  /**
   * This is independent of the player being active, so can be used instead of this.checkAction(). This is particularly useful for multiplayer states when the player is not active in a 'player may like to change their mind' scenario. Unlike this.checkAction, this function does NOT take interface locking into account
   * if action is not in list of possible actions (defined by "possibleaction" in current game state) it will return false and show "This move is not authorized now" error (unconditionally).
   * otherwise returns true
   * 
   * @param {string} action the action to test
   * @returns {boolean} the action is possible
   * 
   * @deprecated use this.bga.actions.checkPossibleActions
   */
  checkPossibleActions(action: string): boolean;

  /**
   * Shows predefined user error that move is unauthorized now.
   * 
   * @deprecated use this.bga.dialogs.showMoveUnauthorized
   */
  showMoveUnauthorized(): void;

  /**
   * Tell the interface to not preload a specific image in your img root directory. 
   * @param {string} image the filename
   * 
   * @deprecated use this.bga.images.dontPreloadImage / dontPreloadImages
   */
  dontPreloadImage(image: string): void;

  /**
   * Ensure some specific images are loaded.
   * 
   * @deprecated use this.bga.images.preloadImage / preloadImages
   */
  ensureSpecificGameImageLoading( imagelist: string[]): void;

  /**
   * Function to know if animations should be played.
   * Animations should not be played in instantaneousMode, or if the tab is not displayed in the browser.
   * 
   * @returns {boolean} if animations should be played
   */
  bgaAnimationsActive(): boolean;

  /**
   * Return a Promise that resolves at the end of a given number of ms.
   * If animations are not active, resolve instantaneously.
   * 
   * @param {number} delay the time to wait, in milliseconds
   * @returns a promise when the timer ends
   */
  wait(delay: number): Promise<any>;

  /**
   * Auto-detect all notifications declared on the game object (functions starting with `notif_`)
   * and register them with dojo.subscribe.
   * Registered notifications will be synchronous and will have a minimum duration (if animations are active, by default 500ms with text and 1ms without).
   * If the notification function returns a Promise, the notification will end when the promise AND the minimum durations are over.
   * In case of a notification function returning a Promise, the dev is rsponsible to make it resolve instantaneously if animations are not active.
   * 
   * Example of usage: `setupNotifications() { this.bgaSetupPromiseNotifications(); }`
   * And declaration of a notif will just be :
   * `notif_playedCard: function(args) { this.getPlayerTable(args.playerId).playCard(args.card); }`
   * 
   * @param {Object} params the call parameters, by default { prefix: 'notif_', minDuration: 500, minDurationNoText: 1, logger: null, ignoreNotifications: [], onStart: undefined, onEnd: undefined, }.
   * 
   * @deprecated use this.bga.notifications.setupPromiseNotifications
   */
  bgaSetupPromiseNotifications(params?: {
    prefix?: string;
    minDuration?: number;
    minDurationNoText?: number;
    handlers?: Object[];
    logger?: Function;
    ignoreNotifications?: string[];
    onStart?: (notifName: string, msg: string, args: any) => any;
    onEnd?: (notifName: string, msg: string, args: any) => any;
  }): void;

  /**
   * Play a dojo animation and returns a promise resolved when it ends.
   * 
   * @param {Object} anim the dojo animation.
   */
  bgaPlayDojoAnimation(anim: DojoAnimation): Promise<any>;

  /**
   * @deprecated use this.bga.userPreferences.get(pref_id)
   */
  getGameUserPreference(pref_id: number): number;

  /**
   * @deprecated use this.bga.userPreferences.set(pref_id, value)
   */
  setGameUserPreference(pref_id: number, value: number): void;

  /**
   * Trigger an ajax call for a game action.
   * 
   * @param {string} action the action name
   * @param {Object} args the action arguments
   * @param {Object} params the call parameters, by default { lock: true, checkAction: true, checkPossibleActions: false }. Must be overriden to disable interface lock, or to disable checkAction.
   * @returns Promise of the ajax call, or undefined if there is no call (prevented by checkAction/checkPossibleActions)
   * 
   * @deprecated use the.bga.actions.performAction, note that the result of the catch is now `{ message, args }` instead of `message`
   */
  bgaPerformAction(action: string, args?: any, params?: {
    lock?: boolean;
    checkAction?: boolean;
    checkPossibleActions?: boolean; 
  }): Promise<any>;

  /**
   * Return the Game Area div (for all displayed game components).
   * 
   * @returns the Game Area div element
   * 
   * @deprecated use this.bga.gameArea.getElement()
   */
  getGameAreaElement(): HTMLDivElement;

  /**
   * Return the div on the player board where the dev can add counters and other game specific indicators.
   * 
   * @param {number} playerId the player id
   * @returns the div element for game specific content on player panels
   * 
   * @deprecated use this.bga.playerPanels.getElement
   */
  getPlayerPanelElement(playerId: number): HTMLDivElement;

  /**
   * Updates the log/args before display, for example for formatting text notification with icons.
   * 
   * @param log the log text
   * @param args the log args
   * @returns {Object} you must `return { log, args };`
   */
  bgaFormatText(log: string, args: any): { log: string; args: any; };

  /**
   * Allow the games to declare a `bgaFormatText` function that will be called at the beginning of each 
   * format_string_recursive call. 
   * 
   * @deprecated use bgaFormatText instead
   */
  format_string_recursive(log: string, args: any): string;

  /**
   * Show an information message during few seconds on page head
   * @param {string} msg the string to display. It should be translated.
   * @param {string} type "info", "error", "only_to_log" If set to "info", the message will be an informative message on a white background. If set to "error", the message will be an error message on a red background and it will be added to log. If set to "only_to_log", the message will be added to the game log but will not popup at the top of the screen.
   * 
   * @deprecated use this.bga.dialogs.showMessage
   */
  showMessage(msg: string, type: 'info' | 'error' | 'only_to_log'): void;

  /**
   * substitute variables in a string
   * @param {string} string the string
   * @param {Object} args the substitutions
   * @returns {string} the updated string
   */
  format_string( string: string, args: {[key: string]: string}): string;

  /**
   * Places mobile_obj on target_obj, set the absolute positions and centers the mobile_obj on target_obj, effect is immediate 
   * This is not really an animation, but placeOnObject is frequently used before starting an animation. 
   * 
   * Note: if it does not work check that:
   *  1°) mobile_obj has a position:absolute or position:relative
   *  2°) a fixed mobile_obj parent has a position absolute or relative
   */
  placeOnObject(mobile_obj: ElementOrId, target_obj: ElementOrId): void;
  
  /**
   * Place an object on another one with a delta (in px).
   * 
   * Note: if it does not work check that:
   *  1°) mobile_obj has a position:absolute or position:relative
   *  2°) a fixed mobile_obj parent has a position absolute or relative
   */
  placeOnObjectPos(mobile_obj: ElementOrId, target_obj: ElementOrId, target_x: number, target_y: number): void;
        
  /**
   * Attach mobile_obj to a new parent, keeping its absolute position in the screen constant.
   * !! mobile_obj is no longer valid after that (a new corresponding mobile_obj is returned)
   */
  attachToNewParent( mobile_obj: ElementOrId, new_parent: ElementOrId): HTMLElement;
               
  /**
   * Return an animation that is moving (slide) a DOM object over another one
   */
  slideToObject(mobile_obj: ElementOrId, target_obj: ElementOrId, duration?: number, delay?: number): DojoAnimation;
  
  /**
   * Return an animation that is moving (slide) a DOM object over another one at the given coordinates
   */
  slideToObjectPos(mobile_obj: ElementOrId, target_obj: ElementOrId, target_x: number, target_y: number, duration?: number, delay?: number): DojoAnimation;

  /**
   * Create a temporary object and slide it from a point to another one, then destroy it.
   */
  slideTemporaryObject(mobile_obj_html: string, mobile_obj_parent: ElementOrId, from: ElementOrId, to: ElementOrId, duration?: number, delay?: number): DojoAnimation;

  /**
   * Slide an existing object to a destination, then destroy it.
   */
  slideToObjectAndDestroy(mobile_obj: ElementOrId, target_obj: ElementOrId, duration?: number, delay?: number): DojoAnimation;

  /**
   * Destroy an existing node with a smooth fadeout.
   */
  fadeOutAndDestroy(node: ElementOrId, duration?: number, delay?: number): DojoAnimation;
        
  /**
   * It starts the animation, and stored the rotation degree in the class, so next time you rotate object - it is additive.
   * The animation is triggered instantly.
   */
  rotateTo(node: ElementOrId, degree: number): DojoAnimation;
        
  /**
   * Rotate with no animation.
   */
  rotateInstantTo(node: ElementOrId, degree: number): void;

  /**
   * Add a simple text tooltip to the DOM node.
   * Specify 'helpStringTranslated' to display some information about "what is this game element?". 
   * Specify 'actionStringTranslated' to display some information about "what happens when I click on this element?". 
   * Set one of them to '' if unused.
   * 
   * @param {string} id the object id to attach the tooltip to.
   * @param {string} help the help message
   * @param {string} action the action message
   * @param {number} delay optional delay, in ms (default 400) 
   */
  addTooltip(nodeId: string, helpStringTranslated: string, actionStringTranslated: string, delay?: number): void;

  /**
   * Add an HTML tooltip to the DOM node.
   * 
   * @param {string} id the object id to attach the tooltip to.
   * @param {string} html the html code of the message
   * @param {number} delay optional delay, in ms (default 400) 
   */
  addTooltipHtml(nodeId: string, html: string, delay?: number): void;
        
  /**
   * Same as addTooltip but for all elements of a given class.
   */
  addTooltipToClass(cssclass: string, helpStringTranslated: string, actionStringTranslated: string, delay?: number): void;
  
  /**
   * Same as addTooltipHtml but for all elements of a given class.
   */
  addTooltipHtmlToClass( cssclass: string, html: string, delay?: number): void;

  /**
   * Remove a tooltip from the DOM node with given id. 
   * 
   * @param {string} id the object id to attach the tooltip to.
   */
  removeTooltip(nodeId: string): void;

  /**
   * When an important action with a lot of consequences is triggered by the player, you may want to propose a confirmation dialog. 
   * 
   * @param {string} text message will be shown to user, use _() to translate
   * @param {Function} callback callback if confirmed
   * @param {Function} callback_cancel callback if cancelled
   * 
   * @deprecated use this.bga.dialogs.confirmation. Note that signature changed and it now uses Promise.
   */
  confirmationDialog(text: string, callback: Function, callback_cancel?: Function): void;

  /**
   * You can use this dialog to give user a choice with small amount of options .
   * 
   * @param {string} text message will be shown to user, use _() to translate
   * @param {Object} choices associative array "value => text to display"
   * @param {Function} callback callback returning the choice
   * 
   * @deprecated use this.bga.dialogs.multipleChoice. Note that signature changed and it now uses Promise.
   */
  multipleChoiceDialog(text: string, choices: { [value: number]: string }, callback: Function): void;

  /**
   * Display a score over an element.
   * 
   * @param {string} anchor_id the element to show the score on
   * @param {string} color the score color
   * @param {number} score  the score number
   * @param {number} duration  duration
   * @param {number} dx delta x
   * @param {number} dy delta y
   */
  displayScoring(anchor_id: string, color: string, score: number|string, duration?: number, offset_x?: number, offset_y?: number): void;

  /**
   * Display a text bubble over an element.
   * 
   * @param {string} anchor_id the element to show the bubble on
   * @param {string} text the bubble text
   * @param {number} duration  duration
   * @param {string} custom_class CSS class
   */
  showBubble(anchor_id: string, text: string, delay?: number, duration?: number, custom_class?: string): void;

  /**
   * Mark the player panel as disabled (by darkening the background).
   * 
   * @param {number} player_id the player to disable
   */
  disablePlayerPanel(player_id: number): void;

  /**
   * Mark the player panel as enabled.
   * 
   * @param {number} player_id the player to enable
   */
  enablePlayerPanel(player_id: number): void;

  /**
   * Mark all player panels as enabled.
   */
  enableAllPlayerPanels(): void;

  /**
   * Add a player panel for an automata.
   *
   * @param {number} id the automata id, used to setup scoreCtrl and getPlayerPanelElement. 0 or negative value is recommended, to avoid conflict with real player ids.
   * @param {string} name the name of the automata
   * @param {Object} params an object with optional params: color (default black), iconClass (default unset) to set a background image (32px x 32px), score (default undefined)
   * 
   * @deprecated use this.bga.players.addAutomataPlayerPanel
   */
  addAutomataPlayerPanel(id: number, name: string, params: {
      color?: string;
      iconClass?: string;
      score?: number;
  }): void;

  /**
   * Display a banner to tell the players it's the last turn.
   * 
   * @param {string} message the message to display. It should be translated, so surrounded by `_()`. If unset: "This is the last turn!"
   * @param {Object} args (optional) the args to replace in the message.
   * 
   * @deprecated use this.bga.gameArea.addLastTurnBanner
   */
  addLastTurnBanner(message?: string, args?: any): void;

  /**
   * Remove the last turn banner (for example if the player cancelled a move triggering the last turn).
   * 
   * @deprecated use this.bga.gameArea.removeLastTurnBanner
   */
  removeLastTurnBanner(): void;

  /**
   * Display a banner to tell the players what win condition was reached (for games with multiple win conditions).
   * 
   * @param {string} message the message to display. It should be translated, so surrounded by `_()`.
   * @param {Object} args (optional) the args to replace in the message.
   * 
   * @deprecated use this.bga.gameArea.addWinConditionBanner
   */
  addWinConditionBanner(message: string, args?: any): void;
}

declare interface Notif<T = any> {
  type: string; // type of the notification (as passed by php function)
  log: string; // the log string passed from php notification
  args: T; // This is the arguments that you passed on your notification method on php
  bIsTableMsg: boolean; // is true when you use [[Main_game_logic:_yourgamename.game.php#NotifyAllPlayers|NotifyAllPlayers]] method (false otherwise)
  move_id: number; // ID of the move associated with the notification
  time: number; // UNIX GMT timestamp
  uid: number; // unique identifier of the notification
}

interface SetCounterArgs {
  name: string;
  value: number;
  oldValue: number;
  inc: number;
  absInc: number;
}

interface SetPlayerCounterArgs extends SetCounterArgs {
  playerId: number;
}

interface SetTableCounterArgs extends SetCounterArgs {
}

interface CreateCounterSettings { 
  value?: number | null; tableCounter?: string; playerCounter?: string; playerId?: number; }

declare class Counter {
  constructor();

  /**
   * Associate the counter with an existing HTML element.
   * 
   * @param {HTMLElement | string} target the HTML Element that will display the counter
   * @param {CreateCounterSettings | undefined} settings to set the initial value, define settings.value (null to disable). Set settings.tableCounter to link it to a TableCounter, or settings.playerCounter and settings.playerId to link it to a PlayerCounter.
   */
  create(target: ElementOrId, settings?: CreateCounterSettings): void;

  /**
   * Return the current value.
   * 
   * @returns the current value
   */
  getValue(): number;

  /**
   * Increment the value and animate from the previous value.
   * 
   * @param {number} increment the increment to add to current value
   * @returns the new value
   */
  incValue(by: number): number;
  
  /**
   * Set the value (no animation).
   * 
   * @param {number} value the new value
   */
  setValue(value: number): void;

  /**
   * Set the value, with animation.
   * 
   * @param {number} value the new value
   */
  toValue(value: number): void;

  /**
   * Sets the value to "-". 
   * 
   * Note it just changes display value once, it does not actually disable it, i.e. if you set it again, it will be shown again.
   */
  disable(): void;
}

declare class PopinDialog {
  /**
   * Create the popin on the DOM.
   * 
   * @param {string} id popin id
   */
  create(id: string): void;

  /**
   * Remove the popin.
   */
  destroy(): void;

  /**
   * Replace the close callback (top right corner 'close' icon) by a custom one.
   * 
   * @param {Function} callback the new callback
   */
  replaceCloseCallback(callback: Function): void;
  
  /**
   * Hide the close button.
   */
  hideCloseIcon(): void;

  /**
   * Set the popin title.
   * 
   * @param {string} title the title
   */
  setTitle(title: string): void;

  /**
   * Set the popin max width.
   * 
   * @param {number} maxwidth the max width, in px
   */
  setMaxWidth(maxwidth: number): void;
  
  /**
   * Set the content of the popin.
   * 
   * @param {string} html the popin content
   */
  setContent(html: string): void;

  /**
   * Show the popin.
   */
  show(): void;
  
  /**
   * Hide the popin.
   */
  hide(): void;
}

declare interface StockItems {
    id: string;
    type: number;
    loc?: string;
}

declare interface StockItemType {
    weight: number;
    image: string;
    image_position: number;
}

declare class Stock {
    items: StockItems[];
    item_type: { [cardUniqueId: number]: StockItemType };
    selectionClass: string;
    container_div: HTMLDivElement;
    control_name: string; // the container_div id
    centerItems: boolean;
    image_items_per_row: number;

    create(game: GameGui, container_div: HTMLDivElement, cardwidth: number, cardheight: number): void;
    setSelectionMode(selectionMode: number): void; 
    updateDisplay(from?: string): void;
    setSelectionAppearance(appearance: string): void;
    addToStock(cardUniqueId: number): void;
    addToStockWithId(cardUniqueId: number, cardId: string, from?: string): void;
    addItemType(cardUniqueId: number, cardWeight: number, cardsurl: string, imagePosition: number): void;	
    getSelectedItems(): any[];
    unselectAll(): void;
    removeAll(): void;
    removeFromStockById(id: string, to?: string): void;
    removeAllTo(to: string): void;
    unselectItem(id: string): void;
    setOverlap(horizontal_percent: number, vertical_percent: number): void;
    onItemCreate(itemDiv: HTMLElement, itemType: number, itemDivId: string): any; 
    onChangeSelection(control_name: string, item_id?: string ): any;
}

/** An animation returned by Dojo effects and BGA animation helpers. */
declare class DojoAnimation {
    /** Duration in milliseconds. */
    duration: number;
    /** Start or resume playback. Pass `true` as `restart` to start from the beginning. */
    play(delay?: number, restart?: boolean): this;
    /** Pause playback at the current position. */
    pause(): this;
    /** Set progress from `0` to `1`. Pass `true` as `andPlay` to resume playback. */
    gotoPercent(percent: number, andPlay?: boolean): this;
    /** Stop playback. Pass `true` as `gotoEnd` to request the end position. */
    stop(gotoEnd?: boolean): this;
    /** Return the playback state. */
    status(): 'paused' | 'playing' | 'stopped';
    /** Stop playback and clean up the animation. */
    destroy(): void;
}

/** Legacy Dojo 1.15.0 browser APIs available to BGA games. */
interface Dojo {
    /** Read a normalized attribute or DOM property. An absent attribute returns `null`. */
    attr(element: ElementOrId, name: string): DojoAttributeValue;
    /** Set a single attribute and return the element. Use a style map for multiple CSS properties. */
    attr<T extends Element = HTMLElement>(element: T | string, name: string, value: DojoAttributeValue | DojoStyles): T;
    /** Set several attributes and return the element. Function values are connected as handlers. */
    attr<T extends Element = HTMLElement>(element: T | string, attributes: DojoAttributes): T;
    /** Create an HTML element, optionally set its attributes, and place it relative to a node or ID. */
    create<K extends keyof HTMLElementTagNameMap>(tag: K, attributes?: DojoAttributes | null, reference?: Node | string | null, position?: DojoPlacement): HTMLElementTagNameMap[K];
    /** Apply attributes or placement to an existing element and return that same element. */
    create<T extends Element>(element: T, attributes?: DojoAttributes | null, reference?: Node | string | null, position?: DojoPlacement): T;
    /** Create an element by tag name, including custom element names. Placement defaults to `last`. */
    create(tag: string, attributes?: DojoAttributes | null, reference?: Node | string | null, position?: DojoPlacement): HTMLElement;
    /**
     * Place an existing node relative to another node or an element ID, and
     * return the same node. The default position is `last`. A numeric position
     * is an index into the reference node's `childNodes`.
     */
    place<T extends Node>(node: T, reference: Node | string, position?: DojoPlacement): T;
    /**
     * Place a node, an element identified by ID, or an HTML fragment whose
     * first non-whitespace character is `<`. The reference can be a node or
     * an element ID. Returns the placed node or fragment, unlike
     * `insertAdjacentHTML`, which returns nothing.
     */
    place(node: Node | string, reference: Node | string, position?: DojoPlacement): Node;
    /** Read the computed styles for an element or element ID. */
    style(element: ElementOrId): CSSStyleDeclaration;
    /** Read a normalized computed style value, using a DOM property name such as `borderWidth`. */
    style(element: ElementOrId, property: string): string | number | undefined;
    /**
     * Set several styles on an element or element ID and return its computed
     * styles. Dojo resolves string IDs internally. Native style helpers need
     * the actual element, so resolve an ID first and check for a missing match.
     */
    style(element: ElementOrId, properties: DojoStyles): CSSStyleDeclaration;
    /**
     * Set a style on an element or element ID, such as
     * `dojo.style(cardId, 'backgroundColor', 'white')`. When switching to
     * `element.style.setProperty('background-color', 'white')`, resolve the
     * ID first. Include units for lengths, such as `'200px'`.
     */
    style(element: ElementOrId, property: string, value: string | number): string | number;
    /** Use a function directly, or resolve the name of a global function. */
    hitch<Args extends unknown[], Result>(method: (...args: Args) => Result): (...args: Args) => Result;
    hitch(method: string): DojoCallback;
    /** Bind a function to a scope, optionally supplying some of its leading arguments. */
    hitch<Scope, First extends unknown[], Rest extends unknown[], Result>(scope: Scope, method: (this: Scope, ...args: [...First, ...Rest]) => Result, ...leadingArgs: First): (...args: Rest) => Result;
    /** Bind a method by name, looking it up on the scope or on the global object when the scope is `null`. */
    hitch(scope: object | null, method: string, ...leadingArgs: unknown[]): DojoCallback;
    /** Check for a single CSS class on an element or element ID. */
    hasClass(element: ElementOrId, className: string): boolean;
    /** Add classes given as a space-separated string or an array of class names. */
    addClass(element: ElementOrId, classNames: DojoClassNames): void;
    /** Remove the given classes. Omit `classNames` to clear all classes. */
    removeClass(element: ElementOrId, classNames?: DojoClassNames): void;
    /** Toggle each class independently and return `undefined`. */
    toggleClass(element: ElementOrId, classNames: DojoClassNames): undefined;
    /** With `force`, add or remove all the classes and return `force`. */
    toggleClass<Force extends boolean | undefined>(element: ElementOrId, classNames: DojoClassNames, force: Force): Force;
    /**
     * Listen for a DOM event (such as `onclick`) or observe calls to an object method.
     * The listener receives the original arguments. Pass a scope to bind `this` or
     * to resolve a named method. A `null` source, or an omitted source, uses the global object.
     * @deprecated Use `addEventListener` for DOM events in new code.
     */
    connect<K extends keyof GlobalEventHandlersEventMap>(source: GlobalEventHandlers, event: K | `on${K}`, listener: (event: GlobalEventHandlersEventMap[K]) => void, dontFix?: boolean): DojoHandle;
    connect(source: object | null, event: string, listener: DojoCallback | string, dontFix?: boolean): DojoHandle;
    connect(source: object | null, event: string, scope: object | null, method: DojoCallback | string, dontFix?: boolean): DojoHandle;
    connect(event: string, listener: DojoCallback | string, dontFix?: boolean): DojoHandle;
    connect(event: string, scope: object | null, method: DojoCallback | string, dontFix?: boolean): DojoHandle;
    /** Remove a listener registered with `dojo.connect`. The handle also has a `remove()` method. */
    disconnect(handle?: DojoHandle | null): void;
    /** Find elements by CSS selector. Search the document by default or scope the search to a node or element ID. */
    query<K extends keyof HTMLElementTagNameMap>(selector: K, root?: Node | string): DojoNodeList<HTMLElementTagNameMap[K]>;
    query<T extends Element = Element>(selector: string, root?: Node | string): DojoNodeList<T>;
    /** Wrap a node in a Dojo list, or return an existing Dojo list unchanged. */
    query<T extends Node>(node: T | DojoNodeList<T>): DojoNodeList<T>;
    /** Listen for messages on a named topic. Supply a scope to bind a callback or resolve a method name. */
    subscribe(topic: string, listener: DojoCallback | string): DojoHandle;
    subscribe(topic: string, scope: object | null, method: DojoCallback | string): DojoHandle;
    /** Remove a subscription. The handle also has a `remove()` method. */
    unsubscribe(handle?: DojoHandle | null): void;
    /** Publish to a topic, passing the entries in `args` as individual arguments to each listener. */
    publish(topic: string, args?: readonly unknown[]): void;
    /** String helpers from `dojo/string`. */
    string: DojoString;
    /** Animation composition and effects from `dojo/fx`. */
    fx: DojoFx;
    /** Read the margin box in pixels, including the element's margins. */
    marginBox(element: ElementOrId, box?: null): DojoBox;
    /** Set the margin box using any of `l`, `t`, `w`, and `h`. */
    marginBox(element: ElementOrId, box: Partial<DojoBox>): void;
    /** Return the border box in pixels relative to the viewport, or to the document when `includeScroll` is `true`. */
    position(element: ElementOrId, includeScroll?: boolean): DojoPosition;
    /** Read the content box in pixels. The width and height exclude padding, borders, and margins. */
    contentBox(element: ElementOrId, box?: null): DojoBox;
    /** Set the content width (`w`) and/or height (`h`) in pixels. */
    contentBox(element: ElementOrId, box: Partial<Pick<DojoBox, 'w' | 'h'>>): void;
    /** Deep-clone an object or DOM node. Pass only acyclic structures. */
    clone<T>(value: T): T;
    /** Create an animation to fade an element to full opacity by default. Call `play()` to start it. */
    fadeIn(options: DojoFadeOptions): DojoAnimation;
    /** Create an animation to fade an element to zero opacity by default. Call `play()` to start it. */
    fadeOut(options: DojoFadeOptions): DojoAnimation;
    /** Remove leading and trailing whitespace. */
    trim(text: string): string;
    /** Prevent the event's default action and stop it from propagating. */
    stopEvent(event: Event): void;
    /** Remove a node and its descendants. A missing ID is ignored. */
    destroy(node: Node | string | null): void;
    /**
     * Call the callback with each item, its index, and the input array-like object.
     * Sparse slots are visited with `undefined`. A string callback is treated as a function body.
     */
    forEach<T, Scope = unknown>(items: ArrayLike<T> | null | undefined, callback: ((this: Scope, item: T, index: number, items: ArrayLike<T>) => void) | string, scope?: Scope): void;
    /** Remove all children of a node or element ID, keeping the node itself. The ID must resolve to a node. */
    empty(node: Node | string): void;
    /** Return a node unchanged, or resolve an element ID in the given document (the current document by default). */
    byId<T extends Node>(node: T, document?: Document): T;
    /** Look up an element by ID. An ID with no match returns `null`. */
    byId(id: string, document?: Document): HTMLElement | null;
    byId<T extends Node>(nodeOrId: T | string, document?: Document): T | HTMLElement | null;
}

type DojoPlacement = 'before' | 'after' | 'replace' | 'only' | 'first' | 'last' | number;
type DojoClassNames = string | readonly string[];
type DojoStyles = Readonly<Record<string, string | number>>;
type DojoCallback = (...args: any[]) => unknown;
type DojoAttributeValue = string | number | boolean | SVGAnimatedString | DojoCallback | null;
type DojoAttributes = Readonly<Record<string, DojoAttributeValue | DojoStyles>>;

interface DojoHandle {
    /** Detach the listener. */
    remove(): void;
}

interface DojoBox {
    l: number;
    t: number;
    w: number;
    h: number;
}

interface DojoPosition {
    x: number;
    y: number;
    w: number;
    h: number;
}

/** The array returned by `dojo.query`, with chainable Dojo methods. */
interface DojoNodeList<T> extends Omit<Array<T>, 'at' | 'slice' | 'splice' | 'forEach' | 'map' | 'filter'> {
    /** Collect the items at the given indexes. Negative indexes count from the end. */
    at(...indexes: number[]): DojoNodeList<T>;
    /** Return to the list that produced this one, or an empty list if there is no parent list. */
    end(): DojoNodeList<T>;
    /** Copy a range of items to a new Dojo list. */
    slice(start?: number, end?: number): DojoNodeList<T>;
    /** Remove or replace items, returning the removed items as a Dojo list. */
    splice(start: number, deleteCount?: number): DojoNodeList<T>;
    splice(start: number, deleteCount: number, ...items: T[]): DojoNodeList<T>;
    /** Visit every item and return the same list for chaining. */
    forEach(callback: ((item: T, index: number, items: DojoNodeList<T>) => void) | string, scope?: unknown): this;
    /** Transform each item and return a new Dojo list. */
    map<U>(callback: (item: T, index: number, items: DojoNodeList<T>) => U, scope?: unknown): DojoNodeList<U>;
    /** Filter by a CSS selector, a predicate, or both. */
    filter<S extends T>(predicate: (item: T, index: number, items: DojoNodeList<T>) => item is S, scope?: unknown): DojoNodeList<S>;
    filter(predicate: (item: T, index: number, items: DojoNodeList<T>) => unknown, scope?: unknown): DojoNodeList<T>;
    filter(selector: string, predicate?: (item: T, index: number, items: DojoNodeList<T>) => unknown, scope?: unknown): DojoNodeList<T>;
    /** Search the descendants of each node in the list. */
    query<U extends Element = Element>(selector: string): DojoNodeList<U>;
    /** Attach listeners and return the list of handles, with `remove()` to detach them all. */
    on<K extends keyof GlobalEventHandlersEventMap>(event: K, listener: (event: GlobalEventHandlersEventMap[K]) => void): DojoNodeList<DojoHandle> & DojoHandle;
    on(event: string, listener: DojoCallback): DojoNodeList<DojoHandle> & DojoHandle;
    /** Attach a legacy `dojo.connect` listener to each item and return the same list. */
    connect(event: string, listener: DojoCallback | string): this;
    connect(event: string, scope: object | null, method: DojoCallback | string): this;
    /** Read a normalized attribute from each element. */
    attr(name: string): DojoNodeList<DojoAttributeValue>;
    /** Set attributes on every element. */
    attr(name: string, value: DojoAttributeValue | DojoStyles): this;
    attr(attributes: DojoAttributes): this;
    /** Read a computed property from each element. */
    style(property: string): DojoNodeList<string | number | undefined>;
    /** Set styles on every element. */
    style(property: string, value: string | number): this;
    style(properties: DojoStyles): this;
    /** Add the classes to every element. */
    addClass(classNames: DojoClassNames): this;
    /** Remove the classes from every element. Omit `classNames` to clear all classes. */
    removeClass(classNames?: DojoClassNames): this;
    /** Toggle the classes on every element, or pass `force` to set their presence. */
    toggleClass(classNames: DojoClassNames, force?: boolean): this;
    /** Remove all children of every node in the list. */
    empty(): this;
}

interface DojoString {
    /** Escape HTML entity characters in a string. */
    escape(text: string): string;
    /** Repeat a string `count` times. */
    rep(text: string, count: number): string;
    /** Pad to the requested length with `character` (default `'0'`). Pass `true` to pad on the right. */
    pad(text: string | number, length: number, character?: string, end?: boolean): string;
    /**
     * Replace `${key}` placeholders with values from an object or array. Dotted paths
     * address nested values. `${key:format}` looks up a formatter in `scope`, which
     * defaults to the global object. The optional transform runs before string conversion.
     */
    substitute<Scope = unknown>(template: string, values: object, transform?: ((this: Scope, value: any, key: string) => unknown) | null, scope?: Scope): string;
    /** Remove leading and trailing whitespace. */
    trim(text: string): string;
}

interface DojoFx {
    /** Create one animation that plays the supplied animations in sequence. */
    chain(animations: readonly DojoAnimation[]): DojoAnimation;
    /** Create one animation that plays the supplied animations in parallel. */
    combine(animations: readonly DojoAnimation[]): DojoAnimation;
    /** Create an animation that reveals a node by increasing its height. */
    wipeIn(options: DojoEffectOptions): DojoAnimation;
    /** Create an animation that reduces a node's height and then hides it. */
    wipeOut(options: DojoEffectOptions): DojoAnimation;
    /** Create an animation that moves a node to the requested `top` and `left` offsets in pixels. */
    slideTo(options: DojoEffectOptions & { top?: number | string; left?: number | string; units?: string }): DojoAnimation;
    /** Easing functions such as `linear`, `quadIn`, and `cubicInOut`. */
    easing: Readonly<Record<'linear' | `${'quad' | 'cubic' | 'quart' | 'quint' | 'sine' | 'expo' | 'circ' | 'back' | 'elastic' | 'bounce'}${'In' | 'Out' | 'InOut'}`, (progress: number) => number>>;
}

interface DojoEffectOptions {
    node: ElementOrId;
    /** Duration in milliseconds. Defaults to 350. */
    duration?: number;
    /** Delay before playback in milliseconds. */
    delay?: number;
    /** Number of times to repeat after the first run. Use `-1` to repeat indefinitely. */
    repeat?: number;
    /** Interval between animation updates in milliseconds. */
    rate?: number;
    easing?: (progress: number) => number;
    beforeBegin?: (node: Element) => void;
    onBegin?: (values: DojoStyles) => void;
    onAnimate?: (values: DojoStyles) => void;
    onPlay?: (values: DojoStyles) => void;
    onPause?: (values: DojoStyles) => void;
    onStop?: (values: DojoStyles) => void;
    onEnd?: (node: Element) => void;
}

interface DojoFadeOptions extends DojoEffectOptions {
    /** Starting opacity. Defaults to the element's current opacity. */
    start?: number;
    /** Ending opacity. Defaults to `1` for `fadeIn` and `0` for `fadeOut`. */
    end?: number;
}
