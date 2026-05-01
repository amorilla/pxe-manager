<?php
require_once __DIR__ . '/includes/functions.php';

header('Content-Type: application/json');

// Validar y recoger parámetros
$distro  = $_GET['distro']  ?? '';
$name    = $_GET['name']    ?? '';
$type    = $_GET['type']    ?? '';

// Reutilizas tu función PHP existente
$params = default_boot_params($distro, $name, $type);

echo json_encode(['params' => $params]);
