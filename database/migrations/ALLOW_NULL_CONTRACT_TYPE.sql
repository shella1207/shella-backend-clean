-- Aziz: allow NULL for contract_type so we can distinguish user accounts (NULL) from contracts (selling/rental) 🎯
ALTER TABLE portal_logistices MODIFY COLUMN contract_type ENUM('selling', 'rental') NULL DEFAULT NULL;


