-- Introduce multi-level (bitmask) ACL and per-menu role access levels.

ALTER TABLE acl
    CHANGE can_access access_level TINYINT NOT NULL DEFAULT 0;

ALTER TABLE menu_roles
    ADD COLUMN access_level TINYINT NOT NULL DEFAULT 0 AFTER role_id;

-- Lift existing boolean permissions to a safe default of Read Only (bitmask 2).
UPDATE acl
   SET access_level = CASE WHEN access_level > 0 THEN 2 ELSE 0 END;

-- Backfill legacy menu role assignments to Read Only.
UPDATE menu_roles
   SET access_level = CASE WHEN access_level > 0 THEN access_level ELSE 2 END;
