<?php
require_once 'config/dbconfig.php';
require_once 'includes/functions.php';
require_once 'includes/auth.php';
require_once 'includes/record_search.php';
require_login();

$clientId = (int) ($_GET['client_id'] ?? 0);
$stmt = $pdo->prepare('SELECT * FROM clients WHERE client_id = ?');
$stmt->execute([$clientId]);
$client = $stmt->fetch();
if (!$client) {
    redirect('index.php', 'error', 'Client not found.');
}

$search = search_term($_GET['q'] ?? null);
[$where, $parameters] = search_condition($search, 'p.project_id', [
    'p.project_name', 'p.service_type', 'p.status',
]);
$editorColumn = editor_column($pdo, 'projects');
$stmt = $pdo->prepare(
    "SELECT p.project_id, p.project_name, p.service_type, p.status, p.budget, p.start_date, p.deadline,
            p.date_added, p.last_updated, (p.image_mime IS NOT NULL) AS has_image, p.$editorColumn AS last_updated_by, CONCAT(ua.first_name, ' ', ua.last_name) AS added_by_name,
            CONCAT(uu.first_name, ' ', uu.last_name) AS updated_by_name
     FROM projects p
     LEFT JOIN users ua ON ua.user_id = p.added_by
     LEFT JOIN users uu ON uu.user_id = p.$editorColumn
     WHERE p.client_id = ? AND p.deleted_at IS NULL AND $where
     ORDER BY p.project_id DESC"
);
$stmt->execute([$clientId, ...$parameters]);
$projects = $stmt->fetchAll();

$old = $_SESSION['new_project_fields'][$clientId] ?? [];
unset($_SESSION['new_project_fields'][$clientId]);
$title = 'Projects · ' . $client['company_name'];
$listPage = 'projects.php';
$clearUrl = search_url($listPage, '', ['client_id' => $clientId]);
$searchLabel = 'Search this client’s projects';
$searchHint = 'Project name, service, status, or #ID';
include 'includes/header.php';
?>
<a class="back-link" href="index.php">← All clients</a>
<header class="page-heading has-add">
    <h1><?= e($client['company_name']) ?> projects</h1>
    <p>Client #<?= $clientId ?> · <?= e($client['contact_person']) ?> · <?= e($client['email']) ?></p>
</header>

<details class="add-panel" <?= $old ? 'open' : '' ?>>
    <summary class="btn primary">Add Project</summary>
    <form class="card add-form" action="project_create.php" method="post" enctype="multipart/form-data">
        <?= csrf_field() ?>
        <input type="hidden" name="client_id" value="<?= $clientId ?>">
        <input type="hidden" name="q" value="<?= e($search) ?>">
        <?php $v = $old; include 'includes/project_fields.php'; ?>
        <?php $imageLabel = 'Project image'; include 'includes/project_image_field.php'; ?>
        <button class="btn primary" type="submit">Create project</button>
    </form>
</details>

<nav class="list-tabs" aria-label="Project views">
    <a href="<?= e($clearUrl) ?>" aria-current="page">Active projects</a>
    <a href="recycle_bin.php?client_id=<?= $clientId ?>">Recycle Bin</a>
</nav>

<section class="card directory" aria-labelledby="project-directory">
    <h2 id="project-directory">Project directory</h2>
    <?php include 'includes/search_form.php'; ?>
    <p class="result-count"><?= count($projects) ?> <?= count($projects) === 1 ? 'project' : 'projects' ?><?= $search !== '' ? ' found' : '' ?></p>
    <?php if (!$projects): ?>
        <p class="empty"><?= $search === '' ? 'No projects yet for this client.' : 'No projects match this search.' ?></p>
    <?php else: ?>
        <table class="records" role="table" aria-labelledby="project-directory">
            <thead role="rowgroup"><tr role="row">
                <th scope="col" role="columnheader">Project</th>
                <th scope="col" role="columnheader">Status and budget</th>
                <th scope="col" role="columnheader">Schedule</th>
                <th scope="col" role="columnheader">Record history</th>
                <th scope="col" role="columnheader">Actions</th>
            </tr></thead>
            <tbody role="rowgroup">
            <?php foreach ($projects as $p): ?>
                <tr role="row">
                    <td role="cell">
                        <div class="project-identity">
                            <?php if ($p['has_image']): ?>
                                <a class="project-thumb" href="project_image.php?id=<?= (int) $p['project_id'] ?>">
                                    <img src="project_image.php?id=<?= (int) $p['project_id'] ?>"
                                         alt="<?= e('View image for ' . $p['project_name']) ?>" loading="lazy">
                                </a>
                            <?php else: ?>
                                <span class="project-thumb placeholder" aria-hidden="true"></span>
                            <?php endif; ?>
                            <div>
                                <strong class="record-name"><?= e($p['project_name']) ?></strong>
                                <span class="record-meta">#<?= (int) $p['project_id'] ?> · <?= e($p['service_type']) ?></span>
                            </div>
                        </div>
                    </td>
                    <td role="cell">
                        <span class="mobile-label">Status and budget</span>
                        <span class="badge <?= e(strtolower(str_replace(' ', '-', $p['status']))) ?>"><?= e($p['status']) ?></span>
                        <span class="record-meta">₱<?= number_format((float) $p['budget'], 2) ?></span>
                    </td>
                    <td role="cell">
                        <span class="mobile-label">Schedule</span>
                        <span class="record-meta">Start <time datetime="<?= e($p['start_date']) ?>"><?= e(date('M j, Y', strtotime($p['start_date']))) ?></time></span>
                        <span class="record-meta">Due <time datetime="<?= e($p['deadline']) ?>"><?= e(date('M j, Y', strtotime($p['deadline']))) ?></time></span>
                    </td>
                    <td class="audit" role="cell">
                        <span class="mobile-label">Record history</span>
                        <?php $record = $p; include 'includes/record_audit.php'; ?>
                    </td>
                    <td role="cell">
                        <div class="actions">
                            <a class="btn" href="<?= e(search_url('project_edit.php', $search, ['id' => (int) $p['project_id']])) ?>">Edit</a>
                            <form action="project_delete.php" method="post" data-confirm="Move this project to the Recycle Bin?">
                                <?= csrf_field() ?>
                                <input type="hidden" name="project_id" value="<?= (int) $p['project_id'] ?>">
                                <input type="hidden" name="client_id" value="<?= $clientId ?>">
                                <input type="hidden" name="q" value="<?= e($search) ?>">
                                <button class="btn danger" type="submit">Delete</button>
                            </form>
                        </div>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    <?php endif; ?>
</section>
</main></body></html>
