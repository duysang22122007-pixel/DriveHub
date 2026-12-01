USE autocare_hub;

ALTER TABLE services
    DROP INDEX uq_services_code,
    DROP COLUMN service_code;
