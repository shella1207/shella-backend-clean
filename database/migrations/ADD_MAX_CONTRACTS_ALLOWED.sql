-- Aziz: add max_contracts_allowed field to limit how many contracts a user can create 📊
ALTER TABLE portal_logistices ADD COLUMN max_contracts_allowed INT NULL DEFAULT NULL AFTER is_active;
ALTER TABLE portal_logistices ADD COMMENT 'Maximum number of contracts user can create (NULL = unlimited)' ON COLUMN max_contracts_allowed;


