<?php

/** Cassiopeia Pro alternative layout. GPL-2.0-or-later. */

\defined('_JEXEC') or die;

$cpPreviousLayout = $this->getLayout();
// This menu layout represents a category blog, never the category list.
$this->setLayout('blog');
try {
    $cpLayoutOutput = $this->loadTemplate();
} finally {
    $this->setLayout($cpPreviousLayout);
}
?>
<div class="cp-variant cp-blog-compact"><?php echo $cpLayoutOutput; ?></div>
