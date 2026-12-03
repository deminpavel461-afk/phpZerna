<aside class="landing-editor" aria-label="Редактор текстов лендинга" data-landing-editor
    data-csrf="<?= escape($editorCsrf) ?>" data-revision="<?= escape($editorRevision) ?>">
    <div class="container landing-editor__inner">
        <div class="landing-editor__controls">
            <a href="/admin/menu" data-editor-exit>В админку</a>
            <button class="button button--light" type="button" data-editor-preview aria-pressed="false" disabled>Предпросмотр</button>
            <button class="button button--light" type="button" data-editor-reset disabled>Сбросить правки</button>
            <button class="button" type="button" data-editor-publish disabled>Опубликовать</button>
        </div>
        <div class="landing-editor__details">
            <p id="landing-editor-status" data-editor-status role="status"><?= $editorRevision === null
                ? 'Для публикации нужно обновить схему базы данных.'
                : 'Нажмите на текст в рамке, чтобы изменить его.' ?></p>
            <button class="landing-editor__restore" type="button" data-editor-restore hidden>Вернуть исходный текст</button>
            <a href="/admin/landing" target="_blank" rel="noopener noreferrer" data-editor-reopen hidden>Открыть редактор в новой вкладке</a>
        </div>
        <noscript><p>Для редактирования включите JavaScript.</p></noscript>
    </div>
    <dialog class="landing-editor__dialog" data-editor-dialog aria-labelledby="landing-editor-dialog-title" aria-describedby="landing-editor-dialog-description">
        <h2 id="landing-editor-dialog-title" data-editor-dialog-title></h2>
        <p id="landing-editor-dialog-description" data-editor-dialog-description></p>
        <form class="landing-editor__controls" method="dialog">
            <button class="button button--light" value="cancel" autofocus>Продолжить правки</button>
            <button class="button" value="discard" data-editor-confirm></button>
        </form>
    </dialog>
</aside>
