
-- ------
-- BGA framework: Gregory Isabelli & Emmanuel Colin & BoardGameArena
-- doomtown implementation : © BugLaden
-- 
-- This code has been produced on the BGA studio platform for use on http://boardgamearena.com.
-- See http://en.boardgamearena.com/#!doc/Studio for more information.
-- -----

-- dbmodel.sql

-- Outfit chosen during the deck picker (law_dogs / outlaws).
ALTER TABLE `player` ADD `player_outfit` VARCHAR(32) NOT NULL DEFAULT '';
