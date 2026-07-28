-- Update upstream provider endpoints for Smile / Alpha / Kirani (new provider API v1)
-- Run in phpMyAdmin after deploying code changes.

UPDATE `api_service_configs`
SET `endpoint_path` = '/api/v1/purchase/smile', `base_url` = TRIM(TRAILING '/' FROM REPLACE(REPLACE(`base_url`, '/api/smile-data', ''), '/api/smile-data/', ''))
WHERE `service_type` = 'smile';

UPDATE `api_service_configs`
SET `endpoint_path` = '/api/v1/purchase/alpha', `base_url` = TRIM(TRAILING '/' FROM REPLACE(REPLACE(`base_url`, '/api/alpha', ''), '/api/alpha/', ''))
WHERE `service_type` = 'alpha';

UPDATE `api_service_configs`
SET `endpoint_path` = '/api/v1/purchase/kirani', `base_url` = TRIM(TRAILING '/' FROM REPLACE(REPLACE(`base_url`, '/api/kirani', ''), '/api/kirani/', ''))
WHERE `service_type` = 'kirani';
