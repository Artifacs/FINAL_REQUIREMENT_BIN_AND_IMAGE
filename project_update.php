<?php
/** project_update.php - UPDATE a child record. */
require_once 'config/dbconfig.php';
require_once 'includes/functions.php';
require_once 'includes/auth.php';
require_once 'includes/record_search.php';
require_once 'includes/project_image_upload.php';
require_login();   // not logged in -> redirected to login.php
if ($_SERVER['REQUEST_METHOD'] !== 'POST') redirect('index.php');

$id = (int) ($_POST['project_id'] ?? 0);
$clientId = (int) ($_POST['client_id'] ?? 0);
$search = search_term($_POST['q'] ?? null);
$listUrl = search_url('projects.php', $search, ['client_id' => $clientId]);
$editUrl = search_url('project_edit.php', $search, ['id' => $id]);
[$d, $err] = validateProject($_POST);
$image = null;
if (!$err) {
    try {
        $image = project_image_upload($_FILES['image'] ?? []);
    } catch (InvalidArgumentException $ex) {
        $err[] = $ex->getMessage();
    }
}
if ($err) { $_SESSION['errors'] = $err; $_SESSION['project_edit_fields'][$id] = $d; redirect($editUrl); }

$editorColumn = editor_column($pdo, 'projects');
$imageUpdate = $image === null ? '' : ', image_data = :image_data, image_mime = :image_mime';
$stmt = $pdo->prepare("UPDATE projects SET project_name = :project_name, service_type = :service_type, status = :status,
                              budget = :budget, start_date = :start_date, deadline = :deadline,
                              $editorColumn = :last_updated_by, last_updated = NOW()$imageUpdate
                       WHERE project_id = :project_id AND client_id = :client_id AND deleted_at IS NULL");
$d['project_id'] = $id;
$d['client_id'] = $clientId;
$d['last_updated_by'] = current_user_id();
if ($image !== null) {
    $d['image_data'] = $image['data'];
    $d['image_mime'] = $image['mime'];
}
try {
    $stmt->execute($d);
} catch (PDOException $ex) {
    unset($d['image_data'], $d['image_mime']);
    $_SESSION['errors'] = ['The project could not be saved. Please try again.'];
    $_SESSION['project_edit_fields'][$id] = $d;
    redirect($editUrl);
}
if ($stmt->rowCount() === 0) {
    $exists = $pdo->prepare('SELECT 1 FROM projects WHERE project_id = ? AND client_id = ? AND deleted_at IS NULL');
    $exists->execute([$id, $clientId]);
    if (!$exists->fetchColumn()) {
        redirect($listUrl, 'error', 'Project not found.');
    }
}
redirect($listUrl, 'success', 'Project updated.');
