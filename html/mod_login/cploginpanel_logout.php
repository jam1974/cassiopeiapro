<?php

/** Cassiopeia Pro alternative module layout. GPL-2.0-or-later. */

use Joomla\CMS\Helper\ModuleHelper;

\defined('_JEXEC') or die;

$cpOriginalParams = $params;
$params = clone $params;
$params->set('layout', 'default');
?>
<div class="cp-variant cp-login-panel">
<?php
try {
    require ModuleHelper::getLayoutPath('mod_login', 'default_logout');
} finally {
    $params = $cpOriginalParams;
}
?>
</div>
