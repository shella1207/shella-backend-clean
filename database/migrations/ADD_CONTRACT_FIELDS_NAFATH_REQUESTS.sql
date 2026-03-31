-- Aziz: SQL commands to add contract fields to portal_logistice_nafath_requests table 📄
-- This allows contracts to be stored in nafath_requests table instead of portal_logistices

ALTER TABLE `portal_logistice_nafath_requests` 
ADD COLUMN `contract_type` ENUM('selling', 'rental') NULL AFTER `signed_file_path`;

ALTER TABLE `portal_logistice_nafath_requests` 
ADD COLUMN `amount` DECIMAL(15, 2) NULL AFTER `contract_type`;

ALTER TABLE `portal_logistice_nafath_requests` 
ADD COLUMN `contract_status` TINYINT NULL AFTER `amount` COMMENT 'NULL = pending, 1 = approved, 0 = denied';

ALTER TABLE `portal_logistice_nafath_requests` 
ADD COLUMN `birth_date` DATE NULL AFTER `contract_status`;

ALTER TABLE `portal_logistice_nafath_requests` 
ADD COLUMN `region` VARCHAR(191) NULL AFTER `birth_date`;

ALTER TABLE `portal_logistice_nafath_requests` 
ADD COLUMN `national_address_email` VARCHAR(191) NULL AFTER `region`;

ALTER TABLE `portal_logistice_nafath_requests` 
ADD COLUMN `bank_name` VARCHAR(191) NULL AFTER `national_address_email`;

ALTER TABLE `portal_logistice_nafath_requests` 
ADD COLUMN `iban` VARCHAR(191) NULL AFTER `bank_name`;

ALTER TABLE `portal_logistice_nafath_requests` 
ADD COLUMN `phone` VARCHAR(191) NULL AFTER `iban`;

ALTER TABLE `portal_logistice_nafath_requests` 
ADD COLUMN `email` VARCHAR(191) NULL AFTER `phone`;

-- Indexes for faster lookups
ALTER TABLE `portal_logistice_nafath_requests` 
ADD INDEX `idx_nafath_contract_type` (`contract_type`);

ALTER TABLE `portal_logistice_nafath_requests` 
ADD INDEX `idx_nafath_contract_status` (`contract_status`);

ALTER TABLE `portal_logistice_nafath_requests` 
ADD INDEX `idx_nafath_national_id` (`national_id`);


