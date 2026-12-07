<div class="audit-line">
    <strong>Added</strong>
    <span><?= e($record['added_by_name'] ?? '') ?></span>
    <time datetime="<?= e(str_replace(' ', 'T', $record['date_added'])) ?>"><?= e($record['date_added']) ?></time>
</div>
<div class="audit-line">
    <strong>Last edited</strong>
    <?php if ($record['last_updated_by'] !== null): ?>
        <span><?= e($record['updated_by_name'] ?? '') ?> · User #<?= (int) $record['last_updated_by'] ?></span>
        <time datetime="<?= e(str_replace(' ', 'T', $record['last_updated'])) ?>"><?= e($record['last_updated']) ?></time>
    <?php else: ?>
        <span>No editor recorded</span>
    <?php endif; ?>
</div>
