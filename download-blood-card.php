<?php
session_start();

// Check if user is logged in
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'redcross') {
    header("Location: ../../loginredcross.php?role=redcross");
    exit;
}

require_once '../../config/db.php';
require_once '../../includes/helpers.php';

$requestId = isset($_GET['request_id']) ? sanitize($_GET['request_id']) : null;

if (!$requestId) {
    http_response_code(400);
    die('Request ID is required.');
}

// Fetch the blood card path
$request = getRow("
    SELECT br.blood_card_path, br.id, br.patient_id
    FROM blood_requests br
    WHERE br.id = ? AND br.organization_type = 'redcross'
", [$requestId]);

if (!$request || !$request['blood_card_path']) {
    http_response_code(404);
    die('Blood card not found.');
}

$filePath = '../../' . $request['blood_card_path'];

if (!file_exists($filePath)) {
    http_response_code(404);
    die('File not found.');
}

// Get file info
$fileInfo = pathinfo($filePath);
$fileName = $fileInfo['basename'];
$mimeType = mime_content_type($filePath);

// Set headers for download
header('Content-Type: ' . $mimeType);
header('Content-Disposition: attachment; filename="' . $fileName . '"');
header('Content-Length: ' . filesize($filePath));

// Output the file
readfile($filePath);
exit;
?>

