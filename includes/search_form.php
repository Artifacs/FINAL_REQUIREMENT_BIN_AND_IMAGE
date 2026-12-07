<form class="search-bar" action="<?= e($listPage) ?>" method="get" role="search">
    <?php if (isset($clientId)): ?>
        <input type="hidden" name="client_id" value="<?= (int) $clientId ?>">
    <?php endif; ?>
    <label for="record-search"><?= e($searchLabel) ?>
        <input type="search" id="record-search" name="q" maxlength="<?= SEARCH_LIMIT ?>"
               placeholder="<?= e($searchHint) ?>" value="<?= e($search) ?>">
    </label>
    <div class="search-actions">
        <button class="btn primary" type="submit">Search</button>
        <?php if ($search !== ''): ?>
            <a class="btn" href="<?= e($clearUrl) ?>">Clear</a>
        <?php endif; ?>
    </div>
</form>
