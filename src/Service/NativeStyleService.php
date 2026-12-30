<?php

/** Cassiopeia Pro. GPL-2.0-or-later. */

namespace CassiopeiaPro\Template\Site\Service;

use Joomla\Registry\Registry;

\defined('_JEXEC') or die;

final class NativeStyleService
{
    // Conservative fallback if the packaged options configuration is unavailable.
    private const DEFAULTS = [
        'brand' => '1',
        'useFontScheme' => '0',
        'systemFontBody' => '',
        'systemFontHeading' => '',
        'colorName' => 'colors_standard',
        'fluidContainer' => '0',
        'stickyHeader' => '0',
        'backTop' => '0',
    ];

    public static function filterInput($value): string
    {
        if ($value === null || $value === '') {
            return '';
        }

        if (is_int($value)) {
            $value = (string) $value;
        }

        if (!is_string($value) || strlen($value) > 256 || preg_match('/[<>\x00-\x1f\x7f]/', $value)) {
            return DesignSchema::INVALID_INPUT;
        }

        return $value;
    }

    public static function validValue(string $name, $value): bool
    {
        if (!array_key_exists($name, self::DEFAULTS) || !is_string($value)) {
            return false;
        }

        try {
            $options = DesignSchema::nativeOptions()[$name]['options'] ?? [];

            return is_array($options) && in_array($value, $options, true);
        } catch (\Throwable $exception) {
            return false;
        }
    }

    /**
     * Return a copy only when a stored native option needs a safe fallback.
     * Never persist corrections and never mutate the original style registry.
     */
    public static function safeParams(Registry $params): Registry
    {
        $safe = $params;

        foreach (self::DEFAULTS as $field => $default) {
            $raw = $params->get($field, null);

            // Missing fields keep the native parent default.
            if ($raw === null || self::validValue($field, self::filterInput($raw))) {
                continue;
            }

            if ($safe === $params) {
                $safe = clone $params;
            }

            $safe->set($field, $default);
        }

        return $safe;
    }
}
