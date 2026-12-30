<?php

/** Cassiopeia Pro. GPL-2.0-or-later. */

use CassiopeiaPro\Template\Site\Service\AssetService;
use CassiopeiaPro\Template\Site\Service\CssCacheService;
use CassiopeiaPro\Template\Site\Service\CssCompiler;
use CassiopeiaPro\Template\Site\Service\NativeStyleService;
use Joomla\CMS\Factory;
use Joomla\CMS\Log\Log;

\defined('_JEXEC') or die;

// Render the native parent with a safe in-memory native options registry.
// Never write or modify the persisted template style.
$cpOriginalParams = $this->params;
$cpSafeParams = NativeStyleService::safeParams($cpOriginalParams);
$this->params = $cpSafeParams;

try {
    require JPATH_THEMES . '/cassiopeia/index.php';
} finally {
    $this->params = $cpOriginalParams;
}

$cpStylesheet = null;
$cpLog = static function (string $message, int $level): void {
    try {
        Log::add($message, $level, 'cassiopeiapro');
    } catch (\Throwable $exception) {
        // Diagnostics must not interrupt the parent layout.
    }
};

try {
    $cpCss = CssCompiler::compile($this->params);

    if (trim($cpCss) !== '') {
        $cpStyle = Factory::getApplication()->getTemplate(true);
        $cpError = '';
        $cpStylesheet = CssCacheService::publish($cpCss, (int) ($cpStyle->id ?? 0), $cpError);

        if ($cpStylesheet === null) {
            $cpLog('Cassiopeia Pro CSS generation failed: ' . $cpError, Log::WARNING);
        }
    }
} catch (\Throwable $cpException) {
    // Invalid/missing packaged configuration must not replace the parent output with an error page.
    $cpLog('Cassiopeia Pro CSS compilation failed.', Log::ERROR);
}

try {
    AssetService::frontend(
        $this->getWebAssetManager(),
        (string) $cpSafeParams->get('colorName', 'colors_standard'),
        $cpStylesheet
    );
} catch (\Throwable $cpException) {
    $cpLog('Cassiopeia Pro asset registration failed.', Log::ERROR);
}
