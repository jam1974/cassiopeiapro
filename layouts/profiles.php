<?php

/** Cassiopeia Pro. GPL-2.0-or-later. */

\defined('_JEXEC') or die;

$escape = static fn ($value) => htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
?>
<?php if ($displayData['broken']) : ?>
    <div class="alert alert-danger"><?php echo $escape($displayData['message']); ?></div>
    <input type="hidden" name="<?php echo $escape($displayData['name']); ?>"
        value="<?php echo $escape($displayData['storage']); ?>">
<?php else : ?>
    <div class="cp-profile-manager" data-cp-config="<?php echo $escape($displayData['config']); ?>">
        <input type="hidden" data-cp-storage id="<?php echo $escape($displayData['id']); ?>"
            name="<?php echo $escape($displayData['name']); ?>"
            value="<?php echo $escape($displayData['storage']); ?>">
        <div data-cp-ui></div>
        <noscript><?php echo $escape($displayData['message']); ?></noscript>
    </div>
<?php endif; ?>
