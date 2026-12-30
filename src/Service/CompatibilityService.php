<?php

/** Cassiopeia Pro. GPL-2.0-or-later. */

namespace CassiopeiaPro\Template\Site\Service;

use Joomla\CMS\Version;

\defined('_JEXEC') or die;

final class CompatibilityService
{
    private static function xml(string $path): ?\SimpleXMLElement
    {
        if (!is_file($path) || !is_readable($path)) {
            return null;
        }

        $xml = @simplexml_load_file($path, \SimpleXMLElement::class, LIBXML_NONET);

        return $xml === false ? null : $xml;
    }

    private static function fields(\SimpleXMLElement $xml, string $xpath): array
    {
        $names = [];

        foreach ($xml->xpath($xpath) ?: [] as $field) {
            $names[] = (string) $field['name'];
        }

        return array_unique($names);
    }

    public static function inspect(?string $joomlaRoot = null, ?string $templateRoot = null): array
    {
        $root = $templateRoot ?? dirname(__DIR__, 2);
        $joomlaRoot = $joomlaRoot ?? JPATH_ROOT;
        $child = self::xml($root . '/templateDetails.xml');
        $parent = self::xml($joomlaRoot . '/templates/cassiopeia/templateDetails.xml');
        $result = [
            'joomla' => (new Version())->getShortVersion(),
            'parentVersion' => $parent ? (string) $parent->version : '',
            'version' => $child ? (string) $child->version : '',
            'inheritance' => $child && $parent
                && (string) $child->name === 'cassiopeia_pro'
                && (string) $parent->name === 'cassiopeia'
                && (string) $child->parent === 'cassiopeia'
                && (string) $parent->inheritable === '1'
                && is_file($joomlaRoot . '/templates/cassiopeia/index.php'),
            'missingParams' => [],
            'metadataIssues' => [],
            'unexpectedLayouts' => [],
            'layoutCount' => 0,
            'metadataCount' => 0,
            'missingLayouts' => [],
            'baselineVersion' => '',
            'baselineAvailable' => false,
            'coreMatches' => 0,
            'coreTotal' => 0,
            'coreChanged' => [],
            'coreMissing' => [],
            'manifestAvailable' => $child !== null && $parent !== null,
        ];

        if ($child && $parent) {
            $result['missingParams'] = array_values(array_diff(
                self::fields($parent, '//config/fields//field'),
                self::fields($child, '//config/fields//field')
            ));
        }

        $expected = [
            'com_content/article' => ['cparticlepanel', 'cpeditorial', 'cpmenuarticlepanel', 'cpmenueditorial'],
            'com_content/category' => ['cpblogcards', 'cpblogcompact', 'cpblogrows', 'cplistcompact', 'cpliststriped'],
            'com_content/featured' => ['cpfeaturedcards', 'cpfeaturedrows'],
            'com_contact/contact' => ['cpcontactpanel', 'cpcontactsplit', 'cpmenucontactpanel', 'cpmenucontactsplit'],
            'mod_articles' => ['cparticlescards', 'cparticlescompact'],
            'mod_custom' => ['cpcustomcallout', 'cpcustompanel'],
            'mod_login' => ['cploginpanel', 'cploginpanel_logout'],
            'mod_menu' => ['cpsidebarmenu'],
        ];
        $known = [];

        foreach ($expected as $directory => $names) {
            foreach ($names as $name) {
                $relative = $directory . '/' . $name . '.php';
                $known[] = $relative;

                if ($name !== 'cploginpanel_logout' && is_file($root . '/html/' . $relative)) {
                    $result['layoutCount']++;
                }
                if (!is_file($root . '/html/' . $relative)) {
                    $result['missingLayouts'][] = $relative;
                }
            }
        }

        $metadata = [
            'com_content/article' => ['cpmenuarticlepanel', 'cpmenueditorial'],
            'com_contact/contact' => ['cpmenucontactpanel', 'cpmenucontactsplit'],
            'com_content/category' => $expected['com_content/category'],
            'com_content/featured' => $expected['com_content/featured'],
        ];

        foreach ($metadata as $directory => $names) {
            [$component, $view] = explode('/', $directory);

            foreach ($names as $name) {
                $standard = str_starts_with($name, 'cpblog') ? 'blog' : 'default';
                $local = self::xml($root . '/html/' . $directory . '/' . $name . '.xml');
                $core = self::xml(
                    $joomlaRoot . '/components/' . $component . '/tmpl/' . $view . '/' . $standard . '.xml'
                );

                if ($local && $core) {
                    $result['metadataCount']++;
                    $missing = array_diff(
                        self::fields($core, '//fields//field'),
                        self::fields($local, '//fields//field')
                    );

                    if ($missing) {
                        $result['metadataIssues'][] = $name . ': ' . implode(', ', $missing);
                    }
                } else {
                    $result['metadataIssues'][] = $name . ': XML';
                }
            }
        }

        try {
            $iterator = new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator(
                $root . '/html',
                \FilesystemIterator::SKIP_DOTS
            ));

            foreach ($iterator as $file) {
                if (!$file->isLink() && $file->isFile() && $file->getExtension() === 'php') {
                    $relative = str_replace('\\', '/', substr($file->getPathname(), strlen($root . '/html/')));

                    if (!in_array($relative, $known, true)) {
                        $result['unexpectedLayouts'][] = $relative;
                    }
                }
            }
        } catch (\RuntimeException $exception) {
            $result['unexpectedLayouts'][] = 'html: unavailable';
        }

        self::inspectBaseline($root, $joomlaRoot, $result);

        return $result;
    }

    private static function inspectBaseline(string $root, string $joomlaRoot, array &$result): void
    {
        // Only these upstream dependencies are covered, not every Joomla file.
        $paths = [
            'templates/cassiopeia/index.php',
            'templates/cassiopeia/templateDetails.xml',
        ];
        $componentPaths = [
            'com_content/tmpl/article/default',
            'com_content/tmpl/category/blog',
            'com_content/tmpl/category/default',
            'com_content/tmpl/featured/default',
            'com_contact/tmpl/contact/default',
        ];
        foreach ($componentPaths as $path) {
            $paths[] = 'components/' . $path . '.php';
            $paths[] = 'components/' . $path . '.xml';
        }
        foreach (['mod_articles', 'mod_custom', 'mod_login', 'mod_menu'] as $module) {
            $paths[] = 'modules/' . $module . '/tmpl/default.php';
        }
        $paths[] = 'modules/mod_login/tmpl/default_logout.php';
        $result['coreTotal'] = count($paths);

        $raw = @file_get_contents($root . '/config/core-baseline.json');
        $baseline = is_string($raw) ? json_decode($raw, true) : null;
        if (
            !is_array($baseline)
            || !is_string($baseline['joomla'] ?? null)
            || !is_array($baseline['files'] ?? null)
            || count($baseline['files']) !== count($paths)
        ) {
            return;
        }

        foreach ($paths as $path) {
            $hash = $baseline['files'][$path] ?? null;
            if (!is_string($hash) || !preg_match('/^[a-f0-9]{64}$/D', $hash)) {
                return;
            }
        }

        $result['baselineVersion'] = $baseline['joomla'];
        $result['baselineAvailable'] = true;
        foreach ($paths as $path) {
            $file = $joomlaRoot . '/' . $path;
            $contents = is_file($file) ? @file_get_contents($file) : false;

            if ($contents === false) {
                $result['coreMissing'][] = $path;
                continue;
            }

            // Ignore line-end differences between Windows and Unix installations.
            $hash = hash('sha256', str_replace(["\r\n", "\r"], "\n", $contents));
            if (hash_equals($baseline['files'][$path], $hash)) {
                $result['coreMatches']++;
            } else {
                $result['coreChanged'][] = $path;
            }
        }
    }
}
