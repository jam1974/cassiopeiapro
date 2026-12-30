<?php

/** Cassiopeia Pro alternative layout. GPL-2.0-or-later. */

\defined('_JEXEC') or die;

$cpPreviousLayout = $this->getLayout();
$this->setLayout(($this->params->get('layout_type') === 'blog' ? 'blog' : 'default'));
try {
    $cpLayoutOutput = $this->loadTemplate();
} finally {
    $this->setLayout($cpPreviousLayout);
}
?>
<div class="cp-variant cp-blog-compact"><?php echo $cpLayoutOutput; ?></div>
