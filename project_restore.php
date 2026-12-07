<?php
require_once 'config/dbconfig.php';
require_once 'includes/functions.php';
require_once 'includes/auth.php';
require_once 'includes/record_search.php';
require_login();
if ($_SERVER['REQUEST_METHOD'] !== 'POST') redirect('recycle_bin.php');

$id = (int) ($_POST['project_id'] ?? 0);
$clientId = (int) ($_POST['client_id'] ?? 0);
$stmt = $pdo->prepare(
    'UPDATE projects SET deleted_at = NULL, deleted_by = NULL
     WHERE project_id = ? AND client_id = ? AND deleted_at IS NOT NULL'
);
$stmt->execute([$id, $clientId]);
if ($stmt->rowCount() === 0) {
    redirect('recycle_bin.php', 'error', 'This project is no longer in the Recycle Bin.');
}

$listUrl = search_url('projects.php', '#' . $id, ['client_id' => $clientId]);
redirect($listUrl, 'success', 'Project restored.');
