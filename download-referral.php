<?php
require_once '../../config/db.php';
$request_id = $_GET['request_id'] ?? null;
if (!$request_id) exit('Invalid request.');

$row = getRow("SELECT referral_document_name, referral_document_type, referral_document_data FROM referrals WHERE blood_request_id = ?", [$request_id]);
if (!$row) exit('No referral found.');

header('Content-Type: ' . $row['referral_document_type']);
header('Content-Disposition: attachment; filename="' . $row['referral_document_name'] . '"');
echo $row['referral_document_data'];
exit;
?>