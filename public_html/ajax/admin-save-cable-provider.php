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
        $name = trim($_POST['name'] ?? '');
        if ($name === '') {
            echo json_encode(['success' => false, 'message' => 'Provider name is required.']);
            exit;
        }
        $ok = $admin->createCableProvider($name);
        echo json_encode([
            'success' => $ok,
            'message' => $ok ? 'Provider added.' : 'Could not add provider (name may already exist).',
        ]);
        exit;
    }

    if ($action === 'update') {
        $id = (int)($_POST['id'] ?? 0);
        $name = trim($_POST['name'] ?? '');
        if (!$id || $name === '') {
            echo json_encode(['success' => false, 'message' => 'Invalid provider data.']);
            exit;
        }
        $ok = $admin->updateCableProvider($id, $name);
        echo json_encode([
            'success' => $ok,
            'message' => $ok ? 'Provider updated.' : 'Could not update provider.',
        ]);
        exit;
    }

    if ($action === 'delete') {
        $id = (int)($_POST['id'] ?? 0);
        if (!$id) {
            echo json_encode(['success' => false, 'message' => 'Invalid provider.']);
            exit;
        }
        $ok = $admin->deleteCableProvider($id);
        echo json_encode([
            'success' => $ok,
            'message' => $ok ? 'Provider deleted.' : 'Could not delete provider (it may be in use).',
        ]);
        exit;
    }

    echo json_encode(['success' => false, 'message' => 'Unknown action.']);
} catch (Throwable $e) {
    echo json_encode(['success' => false, 'message' => 'Error: ' . $e->getMessage()]);
}
