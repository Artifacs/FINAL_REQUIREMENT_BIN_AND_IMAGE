<?php
/** client_edit.php - form pre-filled with one client; submits to client_update.php. */
require_once 'config/dbconfig.php';
require_once 'includes/functions.php';
require_once 'includes/auth.php';
require_once 'includes/record_search.php';
require_login();   // not logged in -> redirected to login.php

$search = search_term($_GET['q'] ?? null);
$listUrl = search_url('index.php', $search);
$id = (int) ($_GET['id'] ?? 0);
$stmt = $pdo->prepare("SELECT * FROM clients WHERE client_id = :id");
$stmt->execute([':id' => $id]);
$client = $stmt->fetch();
if (!$client) redirect($listUrl, 'error', 'Client not found.');

$v = $_SESSION['client_edit_fields'][$id] ?? $client;
unset($_SESSION['client_edit_fields'][$id]);
$title = 'Edit Client';
include 'includes/header.php';
?>
<a class="back-link" href="<?= e($listUrl) ?>">← Clients</a>
<header class="page-heading">
    <h1>Edit client</h1>
    <p><?= e($client['company_name']) ?> · Client #<?= $id ?></p>
</header>
<section class="card editor">
    <form action="client_update.php" method="post">
        <?= csrf_field() ?>
        <input type="hidden" name="q" value="<?= e($search) ?>">
        <input type="hidden" name="client_id" value="<?= (int) $client['client_id'] ?>">
        <?php include 'includes/client_fields.php'; ?>
        <button class="btn primary" type="submit">Save Changes</button>
        <a class="btn" href="<?= e($listUrl) ?>">Cancel</a>
    </form>
</section>
</main></body></html>
