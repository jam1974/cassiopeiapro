<?php

/** Cassiopeia Pro alternative layout. GPL-2.0-or-later. */

\defined('_JEXEC') or die;

$cpPreviousLayout = $this->getLayout();
$this->setLayout('default');
try {
    $cpLayoutOutput = $this->loadTemplate();
} finally {
    $this->setLayout($cpPreviousLayout);
}
?>
<div class="cp-variant cp-article-editorial"><?php echo $cpLayoutOutput; ?></div>
