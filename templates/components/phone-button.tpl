<?php if ($phone !== ''): ?>
    <a class="button button--light" href="<?= escape($phoneHref) ?>">Позвонить <img src="/assets/icons/phone.svg" alt="" width="18" height="18"></a>
<?php else: ?>
    <button class="button button--light" type="button" disabled aria-describedby="phone-note">Позвонить <img src="/assets/icons/phone.svg" alt="" width="18" height="18"></button>
<?php endif; ?>
