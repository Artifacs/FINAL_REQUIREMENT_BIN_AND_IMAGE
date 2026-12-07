<?php
require_once 'config/dbconfig.php';
require_once 'includes/functions.php';
require_once 'includes/auth.php';
require_once 'includes/record_search.php';
require_login();

$clientId = (int) ($_GET['client_id'] ?? 0);
$client = null;
if ($clientId > 0) {
    $stmt = $pdo->prepare('SELECT company_name FROM clients WHERE client_id = ?');
    $stmt->execute([$clientId]);
    $client = $stmt->fetch();
    if (!$client) {
        redirect('recycle_bin.php', 'error', 'Client not found.');
    }
}

$scope = $client ? ' AND p.client_id = ?' : '';
$stmt = $pdo->prepare(
    "SELECT p.project_id, p.client_id, p.project_name, p.service_type, p.deleted_at, p.deleted_by,
            c.company_name, u.username, CONCAT(u.first_name, ' ', u.last_name) AS actor_name
     FROM projects p
     JOIN clients c ON c.client_id = p.client_id
     LEFT JOIN users u ON u.user_id = p.deleted_by
     WHERE p.deleted_at IS NOT NULL$scope
     ORDER BY p.deleted_at DESC, p.project_id DESC"
);
$stmt->execute($client ? [$clientId] : []);
$projects = $stmt->fetchAll();
$title = 'Recycle Bin';
include 'includes/header.php';
?>
<header class="page-heading">
    <h1>Recycle Bin</h1>
    <p><?= $client ? 'Deleted projects for ' . e($client['company_name']) . '.' : 'Restore deleted projects to their original client.' ?></p>
</header>

<?php if ($client): ?>
    <nav class="list-tabs" aria-label="Project views">
        <a href="projects.php?client_id=<?= $clientId ?>">Active projects</a>
        <a href="recycle_bin.php?client_id=<?= $clientId ?>" aria-current="page">Recycle Bin</a>
        <a href="recycle_bin.php">All clients’ deleted projects</a>
    </nav>
<?php endif; ?>

<section class="card directory" aria-labelledby="recycle-directory">
    <h2 id="recycle-directory">Deleted projects</h2>
    <p class="result-count"><?= count($projects) ?> <?= count($projects) === 1 ? 'project' : 'projects' ?></p>
    <?php if (!$projects): ?>
        <p class="empty">There are no deleted projects<?= $client ? ' for this client' : '' ?>.</p>
    <?php else: ?>
        <table class="records recycle-table" role="table" aria-labelledby="recycle-directory">
            <thead role="rowgroup"><tr role="row">
                <th scope="col" role="columnheader">Project</th>
                <th scope="col" role="columnheader">Client</th>
                <th scope="col" role="columnheader">Deleted by</th>
                <th scope="col" role="columnheader">Deleted at</th>
                <th scope="col" role="columnheader">Actions</th>
            </tr></thead>
            <tbody role="rowgroup">
                <?php foreach ($projects as $project): ?>
                    <tr role="row">
                        <td role="cell">
                            <strong class="record-name"><?= e($project['project_name']) ?></strong>
                            <span class="record-meta">#<?= (int) $project['project_id'] ?> · <?= e($project['service_type']) ?></span>
                        </td>
                        <td role="cell">
                            <span class="mobile-label">Client</span>
                            <a href="projects.php?client_id=<?= (int) $project['client_id'] ?>"><?= e($project['company_name']) ?></a>
                        </td>
                        <td role="cell">
                            <span class="mobile-label">Deleted by</span>
                            <?php if ($project['deleted_by'] !== null): ?>
                                <strong><?= e($project['actor_name']) ?></strong>
                                <span class="record-meta"><?= e($project['username']) ?> · User #<?= (int) $project['deleted_by'] ?></span>
                            <?php else: ?>
                                <span>Account unavailable</span>
                            <?php endif; ?>
                        </td>
                        <td role="cell">
                            <span class="mobile-label">Deleted at</span>
                            <time datetime="<?= e(str_replace(' ', 'T', $project['deleted_at'])) ?>"><?= e($project['deleted_at']) ?></time>
                        </td>
                        <td role="cell">
                            <form action="project_restore.php" method="post">
                                <?= csrf_field() ?>
                                <input type="hidden" name="project_id" value="<?= (int) $project['project_id'] ?>">
                                <input type="hidden" name="client_id" value="<?= (int) $project['client_id'] ?>">
                                <button class="btn primary" type="submit">Restore</button>
                            </form>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    <?php endif; ?>
</section>
</main></body></html>
