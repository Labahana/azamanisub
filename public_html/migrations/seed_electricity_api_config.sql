-- Ensure electricity API config row exists (run once on existing databases)
INSERT IGNORE INTO `api_service_configs`
    (`service_type`, `provider_name`, `base_url`, `endpoint_path`, `api_key`, `status`, `test_mode`, `created_at`)
VALUES
    ('electricity', 'Electricity Provider', '', '/api/electricity/', '', 'inactive', 0, NOW());

-- After running, configure in Admin → Electricity API Settings:
-- 1. Base URL = your provider root (e.g. https://api.yourprovider.com)
-- 2. API Key = your provider token
-- 3. Status = Active
