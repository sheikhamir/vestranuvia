<?php

namespace App\Models;

use App\Core\Model;

/**
 * IntegrationConfig Model
 * Manages the integration_config table (exchange API/WS URLs, etc.)
 * Records are admin-editable only.
 */
class IntegrationConfig extends Model {

    protected $table = 'integration_config';

    /** @var array<string, string>  Request-level cache keyed by "name|key" */
    private static $cache = [];

    /**
     * Get all config records ordered by name, key
     */
    public function getAll() {
        $stmt = $this->db->query(
            "SELECT * FROM integration_config ORDER BY name ASC, `key` ASC"
        );
        return $stmt->fetchAll();
    }

    /**
     * Get all config records for a given exchange name
     */
    public function getByName($name) {
        $stmt = $this->db->prepare(
            "SELECT * FROM integration_config WHERE name = ? ORDER BY `key` ASC"
        );
        $stmt->execute([$name]);
        return $stmt->fetchAll();
    }

    /**
     * Get a single config value by name + key
     */
    public function getByNameAndKey($name, $key) {
        $cacheKey = $name . '|' . $key;
        if (isset(self::$cache[$cacheKey])) {
            return self::$cache[$cacheKey];
        }

        $stmt = $this->db->prepare(
            "SELECT * FROM integration_config WHERE name = ? AND `key` = ? LIMIT 1"
        );
        $stmt->execute([$name, $key]);
        $row = $stmt->fetch();

        if ($row) {
            self::$cache[$cacheKey] = $row;
        }

        return $row ?: null;
    }

    /**
     * Convenience: get the API base URL for an exchange + environment
     * e.g. getApiBaseUrl('bybit', 'DEMO') → 'https://api-demo.bybit.com'
     *
     * Key convention: {ENVIRONMENT}_API_URL  (LIVE_API_URL, TESTNET_API_URL, DEMO_API_URL)
     */
    public function getApiBaseUrl($exchangeName, $environment) {
        $key = strtoupper($environment) . '_API_URL';
        $row = $this->getByNameAndKey($exchangeName, $key);
        return $row ? $row['value'] : null;
    }

    /**
     * Convenience: get the WebSocket URL for an exchange + environment
     * Key convention: {ENVIRONMENT}_WS_URL  (LIVE_WS_URL, TESTNET_WS_URL, DEMO_WS_URL)
     */
    public function getWsUrl($exchangeName, $environment) {
        $key = strtoupper($environment) . '_WS_URL';
        $row = $this->getByNameAndKey($exchangeName, $key);
        return $row ? $row['value'] : null;
    }

    /**
     * Create a new config record
     */
    public function createConfig($name, $key, $value, $description = null) {
        $stmt = $this->db->prepare(
            "INSERT INTO integration_config (name, `key`, value, description) VALUES (?, ?, ?, ?)"
        );
        $ok = $stmt->execute([$name, $key, $value, $description]);
        self::$cache = []; // bust cache
        return $ok ? (int)$this->db->lastInsertId() : false;
    }

    /**
     * Update an existing config record
     */
    public function updateConfig($id, $name, $key, $value, $description = null) {
        $stmt = $this->db->prepare(
            "UPDATE integration_config SET name = ?, `key` = ?, value = ?, description = ? WHERE id = ?"
        );
        self::$cache = [];
        return $stmt->execute([$name, $key, $value, $description, $id]);
    }

    /**
     * Delete a config record
     */
    public function deleteConfig($id) {
        $stmt = $this->db->prepare(
            "DELETE FROM integration_config WHERE id = ?"
        );
        self::$cache = [];
        return $stmt->execute([$id]);
    }
}
