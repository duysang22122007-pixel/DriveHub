-- Rollback only after confirming FAQ data is no longer needed.
USE autocare_hub;

DROP TABLE IF EXISTS faqs;
