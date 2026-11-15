
-- ------
-- BGA framework: Gregory Isabelli & Emmanuel Colin & BoardGameArena
-- doomtown implementation : © BugLaden
-- 
-- This code has been produced on the BGA studio platform for use on http://boardgamearena.com.
-- See http://en.boardgamearena.com/#!doc/Studio for more information.
-- -----

-- dbmodel.sql

-- Outfit card code chosen with the starter deck (e.g. 24009 / 24012).
ALTER TABLE `player` ADD `player_outfit` VARCHAR(32) NOT NULL DEFAULT '';

-- Full starter/custom deck JSON selected during deck picker (TEXT — lists exceed VARCHAR(1000)).
ALTER TABLE `player` ADD `deck_source` TEXT NULL;

-- Runtime outfit card row after BUILD_TABLE.
ALTER TABLE `player` ADD `outfit_card_id` INT UNSIGNED NULL;

-- Ghost rock stash (starting Wealth from outfit, then production / spends).
ALTER TABLE `player` ADD `player_ghost_rock` INT NOT NULL DEFAULT 0;

-- Available Ghost Rock (starting posse budget / unspent stash; starts at outfit Wealth).
ALTER TABLE `player` ADD `player_available_ghost_rock` INT NOT NULL DEFAULT 0;

-- BGA Deck component + serialized Card objects (same pattern as Studio Deck docs / 7s5s).
CREATE TABLE IF NOT EXISTS `card` (
  `card_id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `card_type` varchar(16) NOT NULL,
  `card_type_arg` int(11) NOT NULL,
  `card_location` varchar(32) NOT NULL,
  `card_location_arg` int(11) NOT NULL,
  `card_serialized` text NULL,
  PRIMARY KEY (`card_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8 AUTO_INCREMENT=1;

-- Queued World events (priority drain + FIFO via event_id).
CREATE TABLE IF NOT EXISTS `events` (
  `event_id` smallint unsigned NOT NULL AUTO_INCREMENT,
  `event_priority` tinyint NOT NULL,
  `event_serialized` text NULL,
  PRIMARY KEY (`event_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8 AUTO_INCREMENT=1;
