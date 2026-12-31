/**
 *------
 * BGA framework: Gregory Isabelli & Emmanuel Colin & BoardGameArena
 * doomtown implementation : © BugLaden
 *
 * This code has been produced on the BGA studio platform for use on http://boardgamearena.com.
 * See http://en.boardgamearena.com/#!doc/Studio for more information.
 * -----
 *
 * modules/js/OnLeavingState.dt2.js
 *
 * Weird West Edition (dt2) card-specific onLeavingState handlers
 * (7s5s OnLeavingState.7s5s.js pattern).
 *
 */

import { OnLeavingState as OnLeavingStateCore } from './OnLeavingState.js';

/**
 * Core leave cleanup, then dt2 card states.
 */
export class OnLeavingState extends OnLeavingStateCore {
    /**
     * @param {string} stateName
     */
    onLeavingState(stateName) {
        super.onLeavingState(stateName);
        this.onLeavingState_dt2(stateName);
    }

    /**
     * @param {string} stateName
     */
    onLeavingState_dt2(stateName) {
        switch (stateName) {
            case 'highNoon24009':
                this.clearHighNoon24009();
                break;
            case 'highNoon24009Boot':
                this.clearHighNoon24009Boot();
                break;
            case 'highNoon24012':
                this.clearHighNoon24012();
                break;
            case 'highNoon24078':
                this.clearHighNoon24078();
                break;
            case 'highNoon24079':
                this.clearHighNoon24079();
                break;
            case 'highNoon24081':
                this.clearHighNoon24081();
                break;
            case 'highNoon24112':
                this.clearHighNoon24112();
                break;
            case 'highNoon24223_1':
            case 'highNoon24223_2':
            case 'highNoon24226':
            case 'highNoon24238':
                this.clearHighNoon24223();
                break;
            case 'highNoon24123':
                this.clearHighNoon24123();
                break;
            case 'highNoon24121':
                this.clearHighNoon24121();
                break;
            case 'highNoon24141':
                this.clearHighNoon24141();
                break;
            case 'highNoon24117':
                this.clearHighNoon24117();
                break;
            case 'highNoon24117Dude':
                this.clearHighNoon24117Dude();
                break;
            case 'highNoon24117Inventor':
                this.clearHighNoon24117Inventor();
                break;
            case 'highNoon24117Joker':
                this.clearHighNoon24117Joker();
                break;
            case 'highNoon24113':
                this.clearHighNoon24113();
                break;
            case 'highNoon24113Mode':
                this.clearHighNoon24113Mode();
                break;
            case 'highNoon24111':
                this.clearHighNoon24111();
                break;
            case 'highNoon24114':
                this.clearHighNoon24114();
                break;
            case 'highNoon24125':
                this.clearHighNoon24125();
                break;
            case 'highNoon24105':
                this.clearHighNoon24105();
                break;
            case 'highNoon24105Mode':
                this.clearHighNoon24105Mode();
                break;
            case 'highNoon24116':
                this.clearHighNoon24116();
                break;
            case 'highNoon24116Mode':
                this.clearHighNoon24116Mode();
                break;
            case 'highNoon24090':
                this.clearHighNoon24090();
                break;
            case 'highNoon24073':
                this.clearHighNoon24073();
                break;
            case 'highNoon24216':
                this.clearHighNoon24216();
                break;
            case 'highNoon24216Boot':
                this.clearHighNoon24216Boot();
                break;
            case 'highNoon24216Ace':
                this.clearHighNoon24216Ace();
                break;
            case 'highNoon24235':
                this.clearHighNoon24235();
                break;
            case 'shootoutResolution24085':
                this.clearShootoutResolution24085();
                break;
            case 'shootoutResolution24162Cheatin':
            case 'shootoutResolution24162':
                this.clearShootoutResolution24162();
                break;
            case 'cheatinResolution24165':
                this.clearCheatinResolution24165();
                break;
            case 'cheatinResolution24224':
                this.clearCheatinResolution24224();
                break;
            case 'cheatinResolution24240':
                this.clearCheatinResolution24240();
                break;
            case 'cheatinResolution24240Pay':
                this.clearCheatinResolution24240Pay();
                break;
            case 'shootoutResolution24257':
                this.clearShootoutResolution24257();
                break;
            case 'shootoutResolution24257Ace':
                this.clearShootoutResolution24257Ace();
                break;
            case 'shootout24181':
                this.clearShootout24181();
                break;
            case 'shootout24181Joker':
                this.clearShootout24181Joker();
                break;
            case 'shootout24086':
                this.clearShootout24086();
                break;
            case 'shootout24094':
                this.clearShootout24094();
                break;
            case 'shootout24071':
                this.clearShootout24071();
                break;
            case 'shootout24076':
                this.clearShootout24076();
                break;
            case 'shootout24118':
                this.clearShootout24118();
                break;
            case 'shootout24145':
                this.clearShootout24145();
                break;
            case 'shootout24163':
                this.clearShootout24163();
                break;
            case 'shootout24149':
                this.clearShootout24149();
                break;
            case 'shootout24151':
                this.clearShootout24151();
                break;
            case 'shootout24160':
                this.clearShootout24160();
                break;
            case 'shootout24236':
                this.clearShootout24236();
                break;
            case 'shootout24228':
                this.clearShootout24228();
                break;
            case 'shootout24231':
                this.clearShootout24231();
                break;
            case 'shootout24221':
                this.clearShootout24221();
                break;
            case 'shootout24220':
                this.clearShootout24220();
                break;
            case 'shootout24153':
                this.clearShootout24153();
                break;
            case 'shootout24153Joker':
                this.clearShootout24153Joker();
                break;
            case 'shootout24153Choice':
                this.clearShootout24153Choice();
                break;
            case 'highNoon24015':
                this.clearHighNoon24015();
                break;
            case 'cheatinReveal24066':
                this.clearCheatinReveal24066();
                break;
            case 'highNoon24077':
                this.clearHighNoon24077();
                break;
            case 'highNoon24155':
                this.clearHighNoon24155();
                break;
            case 'nightfallBegin24012':
                this.clearNightfallBegin24012();
                break;
            case 'joinPosse24093':
                this.clearJoinPosse24093();
                break;
        }
    }
}
