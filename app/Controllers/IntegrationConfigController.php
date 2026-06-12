<?php

namespace App\Controllers;

use App\Core\Controller;
use App\Models\IntegrationConfig;

class IntegrationConfigController extends Controller {

    private $configModel;

    public function __construct() {
        $this->configModel = new IntegrationConfig();
    }

    private function requireAdmin() {
        if (!isAdmin()) {
            $this->redirect('/dashboard');
            exit;
        }
    }

    /**
     * List all integration config records
     */
    public function index() {
        $this->requireAdmin();

        $configs = $this->configModel->getAll();

        $this->view('admin/integration-config', [
            'title'   => 'Integration Config',
            'configs' => $configs,
        ]);
    }

    /**
     * Create a new config record (AJAX)
     */
    public function store() {
        $this->requireAdmin();

        $name        = trim($this->post('name', ''));
        $key         = trim($this->post('key', ''));
        $value       = trim($this->post('value', ''));
        $description = trim($this->post('description', ''));

        if ($name === '' || $key === '' || $value === '') {
            $this->json(['success' => false, 'message' => 'Name, key and value are required.'], 400);
            return;
        }

        // Check for duplicate name+key
        $existing = $this->configModel->getByNameAndKey($name, $key);
        if ($existing) {
            $this->json(['success' => false, 'message' => "Config '$name / $key' already exists."], 409);
            return;
        }

        $id = $this->configModel->createConfig($name, $key, $value, $description ?: null);

        if ($id) {
            $this->json(['success' => true, 'message' => 'Config created.', 'id' => $id]);
        } else {
            $this->json(['success' => false, 'message' => 'Failed to create config.'], 500);
        }
    }

    /**
     * Update an existing config record (AJAX)
     */
    public function update() {
        $this->requireAdmin();

        $id          = intval($this->post('id', 0));
        $name        = trim($this->post('name', ''));
        $key         = trim($this->post('key', ''));
        $value       = trim($this->post('value', ''));
        $description = trim($this->post('description', ''));

        if ($id <= 0 || $name === '' || $key === '' || $value === '') {
            $this->json(['success' => false, 'message' => 'ID, name, key and value are required.'], 400);
            return;
        }

        // Verify record exists
        $record = $this->configModel->find($id);
        if (!$record) {
            $this->json(['success' => false, 'message' => 'Config not found.'], 404);
            return;
        }

        // Check for duplicate name+key (excluding current record)
        $existing = $this->configModel->getByNameAndKey($name, $key);
        if ($existing && (int)$existing['id'] !== $id) {
            $this->json(['success' => false, 'message' => "Config '$name / $key' already exists."], 409);
            return;
        }

        $ok = $this->configModel->updateConfig($id, $name, $key, $value, $description ?: null);

        if ($ok) {
            $this->json(['success' => true, 'message' => 'Config updated.']);
        } else {
            $this->json(['success' => false, 'message' => 'Failed to update config.'], 500);
        }
    }

    /**
     * Delete a config record (AJAX)
     */
    public function destroy() {
        $this->requireAdmin();

        $id = intval($this->post('id', 0));

        if ($id <= 0) {
            $this->json(['success' => false, 'message' => 'Invalid ID.'], 400);
            return;
        }

        $record = $this->configModel->find($id);
        if (!$record) {
            $this->json(['success' => false, 'message' => 'Config not found.'], 404);
            return;
        }

        $ok = $this->configModel->deleteConfig($id);

        if ($ok) {
            $this->json(['success' => true, 'message' => 'Config deleted.']);
        } else {
            $this->json(['success' => false, 'message' => 'Failed to delete config.'], 500);
        }
    }
}
