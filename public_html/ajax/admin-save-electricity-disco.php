<?php
header('Content-Type: application/json');
require_once '../config/config.php';
require_once '../config/constants.php';
require_once '../config/autoload.php';
require_once '../includes/helpers.php';

session_start();

if (!Auth::isAdmin()) {
    echo json_encode(['success' => false, 'message' => 'Unauthorized.']);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !Security::validateCsrfToken()) {
    echo json_encode(['success' => false, 'message' => 'Invalid request.']);
    exit;
}

$admin = new Admin();
$action = $_POST['action'] ?? '';

try {
    if ($action === 'create') {
        $data = [
            'name' => $_POST['name'] ?? '',
            'code' => $_POST['code'] ?? '',
            'status' => $_POST['status'] ?? 'active',
        ];
        if (trim($data['name']) === '' || trim($data['code']) === '') {
            echo json_encode(['success' => false, 'message' => 'Name and API code are required.']);
            exit;
        }
        $ok = $admin->createElectricityDisco($data);
        echo json_encode([
            'success' => $ok,
            'message' => $ok ? 'DISCO added.' : 'Could not add DISCO (code may already exist).',
        ]);
        exit;
    }

    if ($action === 'update') {
        $data = [
            'id' => (int)($_POST['id'] ?? 0),
            'name' => $_POST['name'] ?? '',
            'code' => $_POST['code'] ?? '',
            'status' => $_POST['status'] ?? 'active',
        ];
        if (!$data['id'] || trim($data['name']) === '' || trim($data['code']) === '') {
            echo json_encode(['success' => false, 'message' => 'Invalid DISCO data.']);
            exit;
        }
        $ok = $admin->updateElectricityDisco($data);
        echo json_encode([
            'success' => $ok,
            'message' => $ok ? 'DISCO updated.' : 'Could not update DISCO.',
        ]);
        exit;
    }

    if ($action === 'delete') {
        $id = (int)($_POST['id'] ?? 0);
        if (!$id) {
            echo json_encode(['success' => false, 'message' => 'Invalid DISCO.']);
            exit;
        }
        $ok = $admin->deleteElectricityDisco($id);
        echo json_encode([
            'success' => $ok,
            'message' => $ok ? 'DISCO deleted.' : 'Could not delete DISCO.',
        ]);
        exit;
    }

    echo json_encode(['success' => false, 'message' => 'Unknown action.']);
} catch (Throwable $e) {
    echo json_encode(['success' => false, 'message' => 'Error: ' . $e->getMessage()]);
}
