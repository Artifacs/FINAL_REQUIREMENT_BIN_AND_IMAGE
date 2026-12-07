<?php
/** client_update.php - UPDATE a parent record (client). */
require_once 'config/dbconfig.php';
require_once 'includes/functions.php';
require_once 'includes/auth.php';
require_once 'includes/record_search.php';
require_login();   // not logged in -> redirected to login.php
if ($_SERVER['REQUEST_METHOD'] !== 'POST') redirect('index.php');

$id = (int) ($_POST['client_id'] ?? 0);
$search = search_term($_POST['q'] ?? null);
$listUrl = search_url('index.php', $search);
$editUrl = search_url('client_edit.php', $search, ['id' => $id]);
[$d, $err] = validateClient($_POST);
if ($err) { $_SESSION['errors'] = $err; $_SESSION['client_edit_fields'][$id] = $d; redirect($editUrl); }

try {
    $editorColumn = editor_column($pdo, 'clients');
    $stmt = $pdo->prepare("UPDATE clients SET company_name = :company_name, contact_person = :contact_person,
                                  email = :email, phone_number = :phone_number, industry = :industry,
                                  $editorColumn = :last_updated_by, last_updated = NOW()   -- WHO + WHEN
                           WHERE client_id = :client_id");
    $d['client_id']  = $id;
    $d['last_updated_by'] = current_user_id();
    $stmt->execute($d);
    if ($stmt->rowCount() === 0) {
        $exists = $pdo->prepare('SELECT 1 FROM clients WHERE client_id = ?');
        $exists->execute([$id]);
        if (!$exists->fetchColumn()) {
            redirect($listUrl, 'error', 'Client not found.');
        }
    }
    redirect($listUrl, 'success', 'Client updated.');
} catch (PDOException $ex) {
    $_SESSION['errors'] = [$ex->errorInfo[1] === 1062 ? 'That email belongs to another client.' : 'Database error: ' . $ex->getMessage()];
    $_SESSION['client_edit_fields'][$id] = $d;
    redirect($editUrl);
}
