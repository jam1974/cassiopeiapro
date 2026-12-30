<?php

/** Cassiopeia Pro. GPL-2.0-or-later. */

namespace CassiopeiaPro\Template\Site\Field;

use CassiopeiaPro\Template\Site\Service\AssetService;
use CassiopeiaPro\Template\Site\Service\CompatibilityService;
use CassiopeiaPro\Template\Site\Service\CssCacheService;
use CassiopeiaPro\Template\Site\Service\DesignSchema;
use Joomla\CMS\Factory;
use Joomla\CMS\Form\FormField;
use Joomla\CMS\Language\Text;
use Joomla\CMS\Layout\LayoutHelper;

\defined('_JEXEC') or die;

final class CpcontrolcenterField extends FormField
{
    protected $type = 'Cpcontrolcenter';

    protected function getInput()
    {
        $app = Factory::getApplication();
        if (!$app->isClient('administrator')) {
            return '';
        }
        $cfg = DesignSchema::controls();
        foreach ($cfg['groups'] as &$group) {
            $group['label'] = Text::_($group['label']);
            foreach ($group['fields'] as &$field) {
                $field['label'] = Text::_($field['label']);
                if (isset($field['choices'])) {
                    foreach ($field['choices'] as &$choice) {
                        $choice['label'] = Text::_($choice['label']);
                    }
                    unset($choice);
                }
            }
            unset($field);
        }
        unset($group);
        $profiles = DesignSchema::profiles();
        $cfg['presets'] = [];
        foreach ($profiles['presets'] as $preset) {
            $cfg['presets'][] = [
                'name' => Text::_($preset['label']),
                'params' => $preset['params'],
                'swatches' => $preset['swatches'],
            ];
        }
        $keys = [
            'TITLE', 'INTRO', 'SETTINGS', 'GROUPS', 'ALL', 'SEARCH', 'FILTER', 'CONFIGURED', 'UNSAVED',
            'FAVORITES', 'DEFAULT', 'VALUE', 'RESET', 'RESET_GROUP', 'CONFIRM_RESET', 'PREV', 'NEXT', 'RESULTS',
            'NO_RESULTS', 'SAVE_HINT', 'FAVORITE_ADD', 'FAVORITE_REMOVE', 'PREVIEW', 'PREVIEW_HINT', 'DESKTOP',
            'TABLET', 'MOBILE', 'SAMPLE_TITLE', 'SAMPLE_TEXT', 'SAMPLE_LINK', 'SAMPLE_BUTTON', 'SAMPLE_HOME',
            'SAMPLE_CONTACT', 'SAMPLE_CARD', 'SAMPLE_INPUT', 'SAMPLE_TAG', 'COMPARE', 'COMPARE_HINT', 'DRAFT',
            'LEFT', 'RIGHT', 'DIFFERENCES', 'IDENTICAL', 'BUILTIN', 'OWN', 'DIAGNOSTICS', 'VERSION', 'FILES',
            'SIZE', 'WRITABLE', 'YES', 'NO', 'DIRECTORY', 'USER_CSS', 'CACHE_HINT', 'TEMP_FILES',
            'CACHE_MANAGEMENT', 'CACHE_MANUAL', 'MISSING', 'ERROR', 'FAVORITE_LOCAL', 'CHANGE_COUNT',
            'SHOW_GROUPS', 'BASIC_DESIGN', 'HEADER_NAV', 'PAGE_MODULES', 'CONTENT_UI', 'CLASSIC', 'COMPACT',
            'HISTORY', 'HISTORY_TEXT', 'RESTORE_DRAFT', 'CONFIRM_RESTORE_DRAFT', 'RESTORED_DRAFT', 'EXPORT_DRAFT',
            'EXPORT_LIMIT', 'EXPORT_DONE', 'ORIGINAL_DRAFT', 'REVERT_VALUE', 'JOOMLA_VERSION', 'PARENT_VERSION',
            'INHERITANCE', 'LAYOUT_COUNT', 'METADATA_COUNT', 'MISSING_PARAMS', 'METADATA_ISSUES', 'EXTRA_LAYOUTS',
            'COMPAT_NOTE', 'OLD_FILES', 'PATH_SAFE', 'MISSING_LAYOUTS', 'CORE_BASELINE', 'CORE_MATCHES',
            'CORE_CHANGED', 'CORE_MISSING', 'CORE_REVIEW', 'CORE_REVIEW_HINT', 'CORE_UNAVAILABLE',
        ];
        foreach ($keys as $key) {
            $cfg['messages'][$key] = Text::_('TPL_CP_CC_' . $key);
        }
        $cfg['diagnostics'] = CssCacheService::inspect();
        $cfg['compatibility'] = CompatibilityService::inspect();
        AssetService::backend($app->getDocument()->getWebAssetManager(), 'control-center');

        return LayoutHelper::render('controlcenter', [
            'config' => json_encode($cfg, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR),
            'missing' => $cfg['messages']['MISSING'],
        ], dirname(__DIR__, 2) . '/layouts');
    }
}
