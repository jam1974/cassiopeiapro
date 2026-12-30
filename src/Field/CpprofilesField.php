<?php

/** Cassiopeia Pro. GPL-2.0-or-later. */

namespace CassiopeiaPro\Template\Site\Field;

use CassiopeiaPro\Template\Site\Service\AssetService;
use CassiopeiaPro\Template\Site\Service\DesignProfileService;
use CassiopeiaPro\Template\Site\Service\DesignSchema;
use Joomla\CMS\Factory;
use Joomla\CMS\Form\FormField;
use Joomla\CMS\Language\Text;
use Joomla\CMS\Layout\LayoutHelper;
use Joomla\Registry\Registry;

\defined('_JEXEC') or die;

final class CpprofilesField extends FormField
{
    protected $type = 'Cpprofiles';

    public function filter($value, $group = null, ?Registry $input = null)
    {
        try {
            return DesignProfileService::encode(DesignProfileService::library($value));
        } catch (\Throwable $exception) {
            // A bounded, intentionally invalid value is refused by CpprofileRule.
            // Never turn invalid input into an empty (valid) profile library.
            return DesignSchema::INVALID_INPUT;
        }
    }

    protected function getInput()
    {
        $app = Factory::getApplication();
        if (!$app->isClient('administrator')) {
            return '';
        }
        $config = DesignSchema::profiles();
        foreach ($config['presets'] as &$preset) {
            $preset['name'] = Text::_($preset['label']);
            unset($preset['label']);
        }
        unset($preset);
        $keys = [
            'TITLE', 'INTRO', 'PRESETS', 'OWN', 'NAME', 'CREATE', 'APPLY', 'UPDATE', 'RENAME', 'DUPLICATE',
            'DELETE', 'EXPORT_CURRENT', 'EXPORT_SELECTED', 'EXPORT_ALL', 'IMPORT', 'UNDO', 'NONE', 'SAVED',
            'APPLIED', 'IMPORTED', 'INVALID', 'LIMIT', 'MISSING', 'CONFIRM_APPLY', 'CONFIRM_UPDATE',
            'CONFIRM_DELETE', 'CONFIRM_RENAME', 'DUP_NAME', 'CHOOSE', 'EXPORT_OK', 'UNDO_OK', 'DEFAULT_NAME',
            'STORAGE', 'IMPORT_HINT', 'NO_PROFILES', 'BROKEN', 'SELECT_NAME', 'SEARCH', 'NO_MATCHES',
        ];
        $config['messages'] = [];
        foreach ($keys as $key) {
            $config['messages'][$key] = Text::_('TPL_CP_PROFILE_' . $key);
        }
        $config['maxBytes'] = DesignProfileService::MAX_BYTES;
        $config['maxProfiles'] = DesignProfileService::MAX_PROFILES;
        $data = [
            'name' => $this->name,
            'id' => $this->id,
            'message' => Text::_('TPL_CP_PROFILE_MISSING'),
            'broken' => false,
        ];

        try {
            $data['storage'] = DesignProfileService::encode(DesignProfileService::library($this->value));
        } catch (\Throwable $exception) {
            $data['storage'] = is_string($this->value) && strlen($this->value) <= DesignProfileService::MAX_BYTES
                ? $this->value
                : DesignSchema::INVALID_INPUT;
            $data['message'] = Text::_('TPL_CP_PROFILE_BROKEN');
            $data['broken'] = true;

            return LayoutHelper::render('profiles', $data, dirname(__DIR__, 2) . '/layouts');
        }

        AssetService::backend($app->getDocument()->getWebAssetManager(), 'profiles');
        $data['config'] = DesignProfileService::encode($config);

        return LayoutHelper::render('profiles', $data, dirname(__DIR__, 2) . '/layouts');
    }
}
