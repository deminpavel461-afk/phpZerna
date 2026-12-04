<form class="admin__form admin__form--login" action="/admin" method="post" data-admin-form>
    <input type="hidden" name="csrf" value="<?= escape($csrf) ?>">
    <label for="password">Пароль</label>
    <div class="admin__password">
        <input type="password" name="password" id="password" autocomplete="current-password" required
            <?= isset($errors['password']) ? 'aria-invalid="true" aria-describedby="password-error"' : '' ?>>
        <button class="admin__button admin__button--quiet" type="button" data-show-password aria-controls="password" hidden>Показать пароль</button>
    </div>
    <?php if (isset($errors['password'])): ?><p class="admin__field-error" id="password-error"><?= escape($errors['password']) ?></p><?php endif; ?>
    <div><button class="admin__button" type="submit">Войти</button></div>
</form>
