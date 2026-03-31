-- Aziz: add fields to link selling contracts to rental contracts - each selling must have a rental 📄
ALTER TABLE portal_logistices ADD COLUMN linked_rental_contract_id BIGINT UNSIGNED NULL AFTER contract_type COMMENT 'ID of linked rental contract (for selling contracts)';
ALTER TABLE portal_logistices ADD COLUMN linked_selling_contract_id BIGINT UNSIGNED NULL AFTER linked_rental_contract_id COMMENT 'ID of linked selling contract (for rental contracts)';

-- Aziz: indexes for faster lookups 🔍
ALTER TABLE portal_logistices ADD INDEX idx_linked_rental_contract (linked_rental_contract_id);
ALTER TABLE portal_logistices ADD INDEX idx_linked_selling_contract (linked_selling_contract_id);


