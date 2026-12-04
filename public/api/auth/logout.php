<?php
/**
 * API: Logout
 */

require_once __DIR__ . '/../../../vendor/autoload.php';

session_start();
session_destroy();

header('Content-Type: application/json; charset=utf-8');
echo json_encode(['ok' => true, 'redirect' => '/']);