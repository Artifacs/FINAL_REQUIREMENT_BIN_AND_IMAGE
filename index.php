<?php
require_once 'config/dbconfig.php';
require_once 'includes/functions.php';
require_once 'includes/auth.php';
require_once 'includes/record_search.php';
require_login();

$search = search_term($_GET['q'] ?? null);
[$where, $parameters] = search_condition($search, 'c.client_id', [
    'c.company_name', 'c.contact_person', 'c.email', 'c.phone_number', 'c.industry',
]);
$editorColumn = editor_column($pdo, 'clients');
$stmt = $pdo->prepare(
    "SELECT c.*, c.$editorColumn AS last_updated_by, (SELECT COUNT(*) FROM projects p WHERE p.client_id = c.client_id AND p.deleted_at IS NULL) AS total_projects,
            CONCAT(ua.first_name, ' ', ua.last_name) AS added_by_name,
            CONCAT(uu.first_name, ' ', uu.last_name) AS updated_by_name
     FROM clients c
     LEFT JOIN users ua ON ua.user_id = c.added_by
     LEFT JOIN users uu ON uu.user_id = c.$editorColumn
     WHERE $where
     ORDER BY c.client_id DESC"
);
$stmt->execute($parameters);
$clients = $stmt->fetchAll();

$old = $_SESSION['new_client_fields'] ?? [];
unset($_SESSION['new_client_fields']);
$title = 'Clients';
$listPage = $clearUrl = 'index.php';
$searchLabel = 'Search clients';
$searchHint = 'Company, contact, email, phone, industry, or #ID';
include 'includes/header.php';
?>
<header class="page-heading has-add">
    <h1>Clients</h1>
    <p>Manage client accounts and open their project portfolios.</p>
</header>

<details class="add-panel" <?= $old ? 'open' : '' ?>>
    <summary class="btn primary">Add Client</summary>
    <form class="card add-form" action="client_create.php" method="post">
        <?= csrf_field() ?>
        <input type="hidden" name="q" value="<?= e($search) ?>">
        <?php $v = $old; include 'includes/client_fields.php'; ?>
        <button class="btn primary" type="submit">Create client</button>
    </form>
</details>

<section class="card directory" aria-labelledby="client-directory">
    <h2 id="client-directory">Client directory</h2>
    <?php include 'includes/search_form.php'; ?>
    <p class="result-count"><?= count($clients) ?> <?= count($clients) === 1 ? 'client' : 'clients' ?><?= $search !== '' ? ' found' : '' ?></p>
    <?php if (!$clients): ?>
        <p class="empty"><?= $search === '' ? 'No clients yet. Add a client to get started.' : 'No clients match this search.' ?></p>
    <?php else: ?>
        <table class="records" role="table" aria-labelledby="client-directory">
            <thead role="rowgroup"><tr role="row">
                <th scope="col" role="columnheader">Client</th>
                <th scope="col" role="columnheader">Contact</th>
                <th scope="col" role="columnheader">Projects</th>
                <th scope="col" role="columnheader">Record history</th>
                <th scope="col" role="columnheader">Actions</th>
            </tr></thead>
            <tbody role="rowgroup">
            <?php foreach ($clients as $c): ?>
                <tr role="row">
                    <td role="cell">
                        <strong class="record-name"><?= e($c['company_name']) ?></strong>
                        <span class="record-meta">#<?= (int) $c['client_id'] ?> · <?= e($c['industry']) ?></span>
                    </td>
                    <td role="cell">
                        <span class="mobile-label">Contact</span>
                        <strong><?= e($c['contact_person']) ?></strong>
                        <span class="record-meta"><?= e($c['email']) ?></span>
                        <span class="record-meta"><?= e($c['phone_number']) ?></span>
                    </td>
                    <td role="cell">
                        <span class="mobile-label">Projects</span>
                        <a class="count-link" href="projects.php?client_id=<?= (int) $c['client_id'] ?>"
                           aria-label="<?= e('View projects for ' . $c['company_name']) ?>"><?= (int) $c['total_projects'] ?> <span aria-hidden="true">→</span></a>
                    </td>
                    <td class="audit" role="cell">
                        <span class="mobile-label">Record history</span>
                        <?php $record = $c; include 'includes/record_audit.php'; ?>
                    </td>
                    <td role="cell">
                        <div class="actions">
                            <a class="btn" href="<?= e(search_url('client_edit.php', $search, ['id' => (int) $c['client_id']])) ?>">Edit</a>
                            <form action="client_delete.php" method="post"
                                  data-confirm="Permanently delete this client and all of its projects, including projects in the Recycle Bin?">
                                <?= csrf_field() ?>
                                <input type="hidden" name="client_id" value="<?= (int) $c['client_id'] ?>">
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
