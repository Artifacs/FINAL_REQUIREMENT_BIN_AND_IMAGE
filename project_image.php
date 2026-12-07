<?php
require_once 'config/dbconfig.php';
require_once 'includes/functions.php';
require_once 'includes/auth.php';
require_once 'includes/project_image_upload.php';
require_login();
session_write_close();

$stmt = $pdo->prepare(
    'SELECT image_data, image_mime
     FROM projects
     WHERE project_id = ? AND deleted_at IS NULL AND image_data IS NOT NULL'
);
$stmt->execute([(int) ($_GET['id'] ?? 0)]);
$image = $stmt->fetch();
if (!$image || !isset(PROJECT_IMAGE_TYPES[$image['image_mime']])) {
    http_response_code(404);
    exit;
}

header('Content-Type: ' . $image['image_mime']);
header('Cache-Control: private, no-store');
header('Content-Length: ' . strlen($image['image_data']));
echo $image['image_data'];
