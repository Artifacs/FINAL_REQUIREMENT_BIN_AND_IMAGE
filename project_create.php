<?php
/** project_create.php - INSERT a child record; client_id is the foreign key to the parent. */
require_once 'config/dbconfig.php';
require_once 'includes/functions.php';
require_once 'includes/auth.php';
require_once 'includes/record_search.php';
require_once 'includes/project_image_upload.php';
require_login();   // not logged in -> redirected to login.php
if ($_SERVER['REQUEST_METHOD'] !== 'POST') redirect('index.php');

$clientId = (int) ($_POST['client_id'] ?? 0);
$listUrl = search_url('projects.php', search_term($_POST['q'] ?? null), ['client_id' => $clientId]);
[$d, $err] = validateProject($_POST);
$image = null;
if (!$err) {
    try {
        $image = project_image_upload($_FILES['image'] ?? []);
    } catch (InvalidArgumentException $ex) {
        $err[] = $ex->getMessage();
    }
}
if ($err) { $_SESSION['errors'] = $err; $_SESSION['new_project_fields'][$clientId] = $d; redirect($listUrl); }

try {
    $stmt = $pdo->prepare("INSERT INTO projects (client_id, project_name, service_type, status, budget, start_date, deadline, added_by, image_data, image_mime)
                           VALUES (:client_id, :project_name, :service_type, :status, :budget, :start_date, :deadline, :added_by, :image_data, :image_mime)");
    $d['client_id'] = $clientId;
    $d['added_by']  = current_user_id();   // WHO inserted this record
    $d['image_data'] = $image['data'] ?? null;
    $d['image_mime'] = $image['mime'] ?? null;
    $stmt->execute($d);
    redirect($listUrl, 'success', 'Project added.');
} catch (PDOException $ex) {
    // 1452 = the parent client does not exist (foreign key fails)
    $_SESSION['errors'] = [$ex->errorInfo[1] === 1452 ? 'That client does not exist.' : 'The project could not be saved. Please try again.'];
    if ($ex->errorInfo[1] === 1452) {
        redirect('index.php');
    }
    unset($d['image_data'], $d['image_mime']);
    $_SESSION['new_project_fields'][$clientId] = $d;
    redirect($listUrl);
}
