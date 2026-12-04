<div class="migration-banner">
    <p class="migration-banner__text" role="status">
        База обновлена до версии <?= escape((int) $banner['version_to']) ?>: <?= escape($banner['label']) ?>.
        <a href="<?= escape($banner['url']) ?>">Открыть запись журнала</a>
    </p>
    <form action="/admin/migrations/read" method="post">
        <input type="hidden" name="csrf" value="<?= escape($csrf) ?>">
        <input type="hidden" name="attempt" value="<?= escape($banner['id']) ?>">
        <input type="hidden" name="return_path" value="<?= escape($banner['return_path']) ?>">
        <button class="migration-banner__button" type="submit">Понятно</button>
    </form>
</div>
