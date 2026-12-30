<?php

/** Cassiopeia Pro. GPL-2.0-or-later. */

namespace CassiopeiaPro\Template\Site\Rule;

use CassiopeiaPro\Template\Site\Service\NativeStyleService;
use Joomla\CMS\Form\Form;
use Joomla\CMS\Form\FormRule;
use Joomla\Registry\Registry;

\defined('_JEXEC') or die;

final class CpnativeRule extends FormRule
{
    public function test(\SimpleXMLElement $element, $value, $group = null, ?Registry $input = null, ?Form $form = null)
    {
        // Form validation also visits fields not submitted, e.g. hidden native fields.
        if ($value === null) {
            return true;
        }

        return NativeStyleService::validValue((string) $element['name'], $value);
    }
}
