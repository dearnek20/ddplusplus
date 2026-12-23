-- DD++ existing-database migration
--
-- Before running this migration, check whether duplicate usernames already
-- exist. Resolve any returned rows manually before creating the unique index.
--
-- SELECT USERNAME, COUNT(*) AS duplicate_count
-- FROM users
-- GROUP BY USERNAME
-- HAVING COUNT(*) > 1;
--
-- Registration limits USERNAME to 16 characters. The prefix index therefore
-- covers the complete application-accepted username and remains compatible
-- with older InnoDB index-length limits.
--
-- Run this file once per existing database.

ALTER TABLE users
    ADD UNIQUE KEY uq_users_username (USERNAME(16));
