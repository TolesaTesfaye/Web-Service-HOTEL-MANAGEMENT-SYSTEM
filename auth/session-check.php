<?php
/**
 * Session Check API
 * Returns current user session information
 */

require_once '../includes/functions.php';
header('Content-Type: application/json');

initSession();

if (isLoggedIn()) {
    $user = getCurrentUser();
    echo json_encode([
        'status' => 'success',
        'authenticated' => true,
        'user' => $user
    ]);
} else {
    echo json_encode([
        'status' => 'success',
        'authenticated' => false,
        'user' => null
    ]);
}
