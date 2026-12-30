<?php

/** Cassiopeia Pro. GPL-2.0-or-later. */

\defined('_JEXEC') or die;

$escape = static fn ($value) => htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
?>
<div class="cp-cc" data-cp-cc="<?php echo $escape($displayData['config']); ?>">
    <noscript><?php echo $escape($displayData['missing']); ?></noscript>
</div>
