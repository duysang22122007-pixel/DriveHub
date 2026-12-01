-- Add unique service_code to services for managing service codes (Mã dịch vụ).
USE autocare_hub;

ALTER TABLE services
    ADD COLUMN service_code VARCHAR(40) NULL AFTER category_id,
    ADD UNIQUE KEY uq_services_code (service_code);

UPDATE services
SET service_code = CONCAT('DV-', LPAD(id, 4, '0'))
WHERE service_code IS NULL OR TRIM(service_code) = '';
