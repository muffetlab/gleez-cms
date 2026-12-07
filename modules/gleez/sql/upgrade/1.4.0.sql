-- Upgrade SQL from Gleez 1.3.x to 1.4.0
-- Apply this script to an existing Gleez 1.3.x database
--
-- This script is idempotent: it can be run multiple times without errors.
-- All DDL statements use IF EXISTS or IF NOT EXISTS guards.

-- 1. Add per-user delete flags to messages (1.4.0 new feature)
--    A message is hidden from the party whose flag is set and removed entirely once both flags are set.
ALTER TABLE {messages} ADD COLUMN IF NOT EXISTS sender_deleted TINYINT UNSIGNED NOT NULL DEFAULT '0' AFTER sent;
ALTER TABLE {messages} ADD COLUMN IF NOT EXISTS recipient_deleted TINYINT UNSIGNED NOT NULL DEFAULT '0' AFTER sender_deleted;
