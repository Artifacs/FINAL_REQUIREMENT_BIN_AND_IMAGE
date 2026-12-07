<?php
require_once 'config/dbconfig.php';
require_once 'includes/functions.php';
require_once 'includes/auth.php';
require_once 'includes/record_search.php';
require_login();
if ($_SERVER['REQUEST_METHOD'] !== 'POST') redirect('index.php');

$clientId = (int) ($_POST['client_id'] ?? 0);
$listUrl = search_url('projects.php', search_term($_POST['q'] ?? null), ['client_id' => $clientId]);
$stmt = $pdo->prepare(
    'UPDATE projects SET deleted_at = NOW(), deleted_by = :actor
     WHERE project_id = :id AND client_id = :client_id AND deleted_at IS NULL'
);
$stmt->execute([
    ':id' => (int) ($_POST['project_id'] ?? 0),
    ':client_id' => $clientId,
    ':actor' => current_user_id(),
]);
if ($stmt->rowCount() === 0) {
    redirect($listUrl, 'error', 'This project is no longer in the active list.');
}
redirect($listUrl, 'success', 'Project moved to the Recycle Bin.');
