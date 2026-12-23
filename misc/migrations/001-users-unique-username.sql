-- DD++ existing-database migration
--
-- Before running this migration, check whether two usernames share the same
-- first 16 characters. Resolve any returned rows manually before creating
-- the unique index.
--
-- SELECT LEFT(USERNAME, 16) AS username_key, COUNT(*) AS duplicate_count
-- FROM users
-- GROUP BY LEFT(USERNAME, 16)
-- HAVING COUNT(*) > 1;
--
-- Registration limits USERNAME to 16 characters. The prefix index therefore
-- covers the complete application-accepted username and remains compatible
-- with older InnoDB index-length limits.
--
-- Run this file once per existing database.

ALTER TABLE users
    ADD UNIQUE KEY uq_users_username (USERNAME(16));
