<?php

/** Cassiopeia Pro. GPL-2.0-or-later. */

namespace CassiopeiaPro\Template\Site\Rule;

use CassiopeiaPro\Template\Site\Service\DesignProfileService;
use Joomla\CMS\Form\Form;
use Joomla\CMS\Form\FormRule;
use Joomla\Registry\Registry;

\defined('_JEXEC') or die;

final class CpprofileRule extends FormRule
{
    public function test(\SimpleXMLElement $element, $value, $group = null, ?Registry $input = null, ?Form $form = null)
    {
        try {
            DesignProfileService::library($value);

            return true;
        } catch (\Throwable $exception) {
            return false;
        }
    }
}
