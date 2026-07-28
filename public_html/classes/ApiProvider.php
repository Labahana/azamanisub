<?php
/**
 * ApiProvider Class
 *
 * Handles management of API Providers.
 */

defined('APP_RUNNING') or die('Direct access forbidden');

class ApiProvider {
    private $pdo;

    public function __construct() {
        $this->pdo = Database::getInstance()->getConnection();
    }

    /**
     * Create a new API Provider.
     *
     * @param string $name
     * @param string $baseUrl
     * @param array $services Array of service types (e.g. ['data', 'airtime'])
     * @return bool
     */
    public function create($name, $baseUrl, $services) {
        try {
            $stmt = $this->pdo->prepare("INSERT INTO api_providers (name, base_url, supported_services) VALUES (?, ?, ?)");
            $servicesJson = json_encode($services);
            return $stmt->execute([$name, $baseUrl, $servicesJson]);
        } catch (PDOException $e) {
            error_log("Error creating provider: " . $e->getMessage());
            return false;
        }
    }

    /**
     * Get all active providers.
     *
     * @return array
     */
    public function getAll() {
        try {
            $stmt = $this->pdo->query("SELECT * FROM api_providers ORDER BY name ASC");
            return $stmt->fetchAll();
        } catch (PDOException $e) {
            return [];
        }
    }

    /**
     * Get providers that support a specific service.
     *
     * @param string $serviceType
     * @return array
     */
    public function getProvidersByService($serviceType) {
        try {
            // Since supported_services is JSON, we can fetch all and filter in PHP 
            // OR use JSON_CONTAINS if MySQL version supports it (MySQL 5.7+).
            // For compatibility, let's fetch active ones and filter in PHP.
            $stmt = $this->pdo->query("SELECT * FROM api_providers WHERE status = 'active' ORDER BY name ASC");
            $all = $stmt->fetchAll();
            
            return array_filter($all, function($provider) use ($serviceType) {
                $services = json_decode($provider['supported_services'], true);
                return is_array($services) && in_array($serviceType, $services);
            });
        } catch (PDOException $e) {
            return [];
        }
    }

    /**
     * Get a single provider by ID.
     *
     * @param int $id
     * @return array|false
     */
    public function getprovider($id) {
        try {
            $stmt = $this->pdo->prepare("SELECT * FROM api_providers WHERE id = ?");
            $stmt->execute([$id]);
            return $stmt->fetch();
        } catch (PDOException $e) {
            return false;
        }
    }
    /**
     * Update a provider and cascade changes to api_service_configs.
     */
    public function update($id, $name, $baseUrl, $apiKey, $services) {
        try {
            $this->pdo->beginTransaction();
            
            // Get old provider name for cascade update
            $oldStmt = $this->pdo->prepare("SELECT name FROM api_providers WHERE id = ?");
            $oldStmt->execute([$id]);
            $oldName = $oldStmt->fetchColumn();
            
            // Update api_providers (including api_key)
            $stmt = $this->pdo->prepare("UPDATE api_providers SET name = ?, base_url = ?, api_key = ?, supported_services = ? WHERE id = ?");
            $servicesJson = json_encode($services);
            $stmt->execute([$name, $baseUrl, $apiKey, $servicesJson, $id]);
            
            // Cascade to api_service_configs - update rows that reference this provider
            $cascadeStmt = $this->pdo->prepare("
                UPDATE api_service_configs 
                SET provider_name = ?, base_url = ?, api_key = ? 
                WHERE provider_id = ? OR provider_name = ?
            ");
            $cascadeStmt->execute([$name, $baseUrl, $apiKey, $id, $oldName]);
            
            $this->pdo->commit();
            return true;
        } catch (PDOException $e) {
            $this->pdo->rollBack();
            error_log("Error updating provider: " . $e->getMessage());
            return false;
        }
    }

    /**
     * Delete a provider and set related service configs to NULL provider.
     */
    public function delete($id) {
        try {
            $this->pdo->beginTransaction();
            
            // Get provider name before delete
            $nameStmt = $this->pdo->prepare("SELECT name FROM api_providers WHERE id = ?");
            $nameStmt->execute([$id]);
            $providerName = $nameStmt->fetchColumn();
            
            // Set service configs referencing this provider to inactive
            $cascadeStmt = $this->pdo->prepare("
                UPDATE api_service_configs 
                SET provider_id = NULL, status = 'inactive' 
                WHERE provider_id = ? OR provider_name = ?
            ");
            $cascadeStmt->execute([$id, $providerName]);
            
            // Delete from api_providers
            $stmt = $this->pdo->prepare("DELETE FROM api_providers WHERE id = ?");
            $stmt->execute([$id]);
            
            $this->pdo->commit();
            return true;
        } catch (PDOException $e) {
            $this->pdo->rollBack();
            error_log("Error deleting provider: " . $e->getMessage());
            return false;
        }
    }

    /**
     * Set provider status and cascade to related service configs.
     */
    public function setStatus($id, $status) {
        try {
            $this->pdo->beginTransaction();
            
            // Get provider name
            $nameStmt = $this->pdo->prepare("SELECT name FROM api_providers WHERE id = ?");
            $nameStmt->execute([$id]);
            $providerName = $nameStmt->fetchColumn();
            
            // Update api_providers
            $stmt = $this->pdo->prepare("UPDATE api_providers SET status = ? WHERE id = ?");
            $stmt->execute([$status, $id]);
            
            // Cascade status to service configs
            $cascadeStmt = $this->pdo->prepare("
                UPDATE api_service_configs 
                SET status = ? 
                WHERE provider_id = ? OR provider_name = ?
            ");
            $cascadeStmt->execute([$status, $id, $providerName]);
            
            $this->pdo->commit();
            return true;
        } catch (PDOException $e) {
            $this->pdo->rollBack();
            error_log("Error setting provider status: " . $e->getMessage());
            return false;
        }
    }
}
?>
