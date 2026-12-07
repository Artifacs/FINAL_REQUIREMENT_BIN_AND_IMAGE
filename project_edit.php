<?php
/** project_edit.php - form pre-filled with one project; submits to project_update.php. */
require_once 'config/dbconfig.php';
require_once 'includes/functions.php';
require_once 'includes/auth.php';
require_once 'includes/record_search.php';
require_login();   // not logged in -> redirected to login.php

$id = (int) ($_GET['id'] ?? 0);
// JOIN so we can show which client (parent) the project belongs to
$stmt = $pdo->prepare("SELECT p.project_id, p.client_id, p.project_name, p.service_type, p.status,
                              p.budget, p.start_date, p.deadline, (p.image_mime IS NOT NULL) AS has_image,
                              c.company_name FROM projects p
                       INNER JOIN clients c ON c.client_id = p.client_id WHERE p.project_id = :id AND p.deleted_at IS NULL");
$stmt->execute([':id' => $id]);
$project = $stmt->fetch();
if (!$project) redirect('index.php', 'error', 'Project not found.');

$search = search_term($_GET['q'] ?? null);
$listUrl = search_url('projects.php', $search, ['client_id' => (int) $project['client_id']]);
$v = $_SESSION['project_edit_fields'][$id] ?? $project;
unset($_SESSION['project_edit_fields'][$id]);
$title = 'Edit Project';
include 'includes/header.php';
?>
<a class="back-link" href="<?= e($listUrl) ?>">← Projects</a>
<header class="page-heading">
    <h1>Edit project</h1>
    <p><?= e($project['company_name']) ?> · Project #<?= $id ?></p>
</header>
<section class="card editor">
    <form action="project_update.php" method="post" enctype="multipart/form-data">
        <?= csrf_field() ?>
        <input type="hidden" name="q" value="<?= e($search) ?>">
        <input type="hidden" name="project_id" value="<?= (int) $project['project_id'] ?>">
        <input type="hidden" name="client_id" value="<?= (int) $project['client_id'] ?>">
        <?php include 'includes/project_fields.php'; ?>
        <?php if ($project['has_image']): ?>
            <div class="edit-image">
                <img class="project-thumb" src="project_image.php?id=<?= $id ?>" alt="Current project image">
            </div>
        <?php endif; ?>
        <?php $imageLabel = $project['has_image'] ? 'Replace project image' : 'Project image'; include 'includes/project_image_field.php'; ?>
        <button class="btn primary" type="submit">Save Changes</button>
        <a class="btn" href="<?= e($listUrl) ?>">Cancel</a>
    </form>
</section>
</main></body></html>
