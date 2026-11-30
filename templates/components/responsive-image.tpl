<img class="<?= escape($imageClass) ?>" src="<?= escape($image['src']) ?>"
    <?php if ($image['srcset'] !== ''): ?>srcset="<?= escape($image['srcset']) ?>" sizes="<?= escape($sizes) ?>"<?php endif; ?>
    alt="<?= escape($alt) ?>" width="<?= escape($image['width']) ?>" height="<?= escape($image['height']) ?>" loading="lazy">
