<?php

/** Cassiopeia Pro. GPL-2.0-or-later. */

namespace CassiopeiaPro\Template\Site\Service;

\defined('_JEXEC') or die;

final class DesignSchema
{
    public const INVALID_INPUT = '__cp_invalid__';

    private static array $cache = [];

    private static function read(string $name): array
    {
        if (!isset(self::$cache[$name])) {
            $path = dirname(__DIR__, 2) . '/config/' . $name . '.json';
            $data = is_file($path) && is_readable($path) ? @file_get_contents($path) : false;
            if ($data === false) {
                throw new \RuntimeException('Cassiopeia Pro configuration unavailable.');
            }

            $decoded = json_decode($data, true, 64, JSON_THROW_ON_ERROR);

            if (!is_array($decoded)) {
                throw new \RuntimeException('Cassiopeia Pro configuration invalid.');
            }

            self::$cache[$name] = $decoded;
        }

        return self::$cache[$name];
    }

    public static function cssRules(): array
    {
        return self::read('css-rules');
    }

    public static function headerLayouts(): array
    {
        return self::read('header-layouts');
    }

    public static function profiles(): array
    {
        return self::read('profiles-schema');
    }

    public static function nativeOptions(): array
    {
        return self::read('native-options');
    }

    public static function controls(): array
    {
        return self::read('control-schema');
    }

    /**
     * Joomla filters a form before running its validation rules. Preserve
     * invalid values as a bounded, deliberately invalid marker instead of
     * stripping markup into an apparently valid color, number or choice.
     */
    public static function filterInput($value): string
    {
        if ($value === null || $value === '') {
            return '';
        }

        if (is_int($value) || (is_float($value) && is_finite($value))) {
            $value = (string) $value;
        }

        if (!is_string($value) || strlen($value) > 24 || !preg_match('/^[A-Za-z0-9#.-]+$/D', $value)) {
            return self::INVALID_INPUT;
        }

        return $value;
    }

    public static function validValue($value, array $spec): bool
    {
        if (!is_string($value) || $value === self::INVALID_INPUT) {
            return false;
        }

        if ($value === '') {
            return $spec['kind'] !== 'core';
        }

        if ($spec['kind'] === 'color') {
            return preg_match('/^#[0-9a-fA-F]{6}$/D', $value) === 1;
        }

        if ($spec['kind'] === 'number') {
            if (strlen($value) > 24 || !preg_match('/^-?(?:\d+(?:\.\d+)?|\.\d+)$/D', $value)) {
                return false;
            }

            $number = (float) $value;
            $steps = ($number - $spec['min']) / $spec['step'];

            return is_finite($number)
                && $number >= $spec['min']
                && $number <= $spec['max']
                && abs($steps - round($steps)) <= 0.000001;
        }

        return in_array($value, $spec['options'], true);
    }
}
