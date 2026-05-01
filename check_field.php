<?php
require_once __DIR__ . '/includes/functions.php';
session_start_secure();
require_login();

header('Content-Type: application/json');

$field = $_GET['field'] ?? '';
$value = trim($_GET['value'] ?? '');

if (!$value) {
    echo json_encode(['exists' => false]);
    exit;
}

if ($field === 'name') {
    $stmt = db()->prepare('SELECT id FROM pxe_systems WHERE name = ?');
    $stmt->execute([sanitize_name($value)]);
    echo json_encode(['exists' => (bool)$stmt->fetch()]);

} elseif ($field === 'label') {
    $stmt = db()->prepare('SELECT id FROM pxe_systems WHERE label = ?');
    $stmt->execute([$value]);
    echo json_encode(['exists' => (bool)$stmt->fetch()]);

} else {
    echo json_encode(['error' => 'Camp no vàlid']);
}
