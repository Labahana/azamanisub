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

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'message' => 'Invalid request method.']);
    exit;
}

if (!Security::validateCsrfToken()) {
    echo json_encode(['success' => false, 'message' => 'Invalid security token.']);
    exit;
}

try {
    $mailer = new Mailer();
    $id = (int)($_POST['id'] ?? 0);

    if (!$id) {
        echo json_encode(['success' => false, 'message' => 'Invalid template ID.']);
        exit;
    }

    $data = [
        'subject' => $_POST['subject'] ?? '',
        'body' => $_POST['body'] ?? ''
    ];

    if (empty($data['subject'])) {
        echo json_encode(['success' => false, 'message' => 'Subject is required.']);
        exit;
    }

    if ($mailer->updateTemplate($id, $data)) {
        echo json_encode(['success' => true, 'message' => 'Email template updated successfully!']);
    } else {
        echo json_encode(['success' => false, 'message' => 'Failed to update template.']);
    }
} catch (Throwable $e) {
    echo json_encode(['success' => false, 'message' => 'Error: ' . $e->getMessage()]);
}
