<?php

/** Cassiopeia Pro. GPL-2.0-or-later. */

namespace CassiopeiaPro\Template\Site\Service;

use Joomla\CMS\Language\Text;

\defined('_JEXEC') or die;

final class DesignProfileService
{
    public const MAX_BYTES = 24000;
    public const MAX_PROFILES = 20;

    private static function config(): array
    {
        return DesignSchema::profiles();
    }

    private static function invalid(): \UnexpectedValueException
    {
        return new \UnexpectedValueException(Text::_('TPL_CP_PROFILE_INVALID'));
    }

    private static function cleanValue($value, array $spec): string
    {
        if (!is_string($value) || !DesignSchema::validValue($value, $spec)) {
            throw self::invalid();
        }
        return $value;
    }

    public static function encode($value): string
    {
        return json_encode($value, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR);
    }

    public static function library($raw): array
    {
        if ($raw === '' || $raw === null) {
            return ['schema' => 1, 'template' => 'cassiopeia_pro', 'profiles' => []];
        }
        if (!is_string($raw) || strlen($raw) > self::MAX_BYTES) {
            throw self::invalid();
        }
        try {
            $data = json_decode($raw, false, 16, JSON_THROW_ON_ERROR);
        } catch (\JsonException $e) {
            throw self::invalid();
        }
        if (
            !is_object($data)
            || ($data->schema ?? null) !== 1
            || ($data->template ?? null) !== 'cassiopeia_pro'
            || !is_array($data->profiles ?? null)
            || count($data->profiles) > self::MAX_PROFILES
        ) {
            throw self::invalid();
        }
        $specs = self::config()['fields'];
        $profiles = [];
        $names = [];
        foreach ($data->profiles as $profile) {
            if (
                !is_object($profile)
                || !is_string($profile->name ?? null)
                || !is_object($profile->params ?? null)
            ) {
                throw self::invalid();
            }
            $name = trim($profile->name);
            if ($name === '' || mb_strlen($name, 'UTF-8') > 80 || preg_match('/[<>\p{Cc}]/u', $name)) {
                throw self::invalid();
            }
            $nameKey = mb_strtolower($name, 'UTF-8');
            if (isset($names[$nameKey])) {
                throw self::invalid();
            }
            $names[$nameKey] = true;
            $params = [];
            foreach (get_object_vars($profile->params) as $key => $value) {
                if (!isset($specs[$key])) {
                    throw self::invalid();
                }
                $value = self::cleanValue($value, $specs[$key]);
                if ($value !== '') {
                    $params[$key] = $value;
                }
            }
            $profiles[] = ['name' => $name, 'params' => (object) $params];
        }
        $result = ['schema' => 1, 'template' => 'cassiopeia_pro', 'profiles' => $profiles];
        if (strlen(self::encode($result)) > self::MAX_BYTES) {
            throw self::invalid();
        }
        return $result;
    }
}
