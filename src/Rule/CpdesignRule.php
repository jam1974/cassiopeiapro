<?php

/** Cassiopeia Pro. GPL-2.0-or-later. */

namespace CassiopeiaPro\Template\Site\Rule;

use CassiopeiaPro\Template\Site\Service\DesignSchema;
use Joomla\CMS\Form\Form;
use Joomla\CMS\Form\FormRule;
use Joomla\Registry\Registry;

\defined('_JEXEC') or die;

final class CpdesignRule extends FormRule
{
    public function test(\SimpleXMLElement $element, $value, $group = null, ?Registry $input = null, ?Form $form = null)
    {
        try {
            $spec = DesignSchema::profiles()['fields'][(string) $element['name']] ?? null;

            return $spec !== null && DesignSchema::validValue($value === null ? '' : $value, $spec);
        } catch (\Throwable $exception) {
            return false;
        }
    }
}
