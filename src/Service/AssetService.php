<?php

/** Cassiopeia Pro. GPL-2.0-or-later. */

namespace CassiopeiaPro\Template\Site\Service;

use Joomla\CMS\WebAsset\WebAssetManager;

\defined('_JEXEC') or die;

final class AssetService
{
    public static function register(WebAssetManager $manager): void
    {
        $manager->getRegistry()->addTemplateRegistryFile('cassiopeia_pro', 0);
    }

    public static function frontend(WebAssetManager $manager, string $colorName, ?string $stylesheet): void
    {
        self::register($manager);
        $dependencies = [];

        // Only reference registered, enabled assets; no variables from the parent PHP file.
        foreach (['template.active', 'template.active.language', 'theme.' . $colorName] as $name) {
            if ($manager->assetExists('style', $name) && $manager->isAssetActive('style', $name)) {
                $dependencies[] = $name;
            }
        }

        $lastAsset = 'template.cassiopeia-pro.variants';
        $variant = $manager->getAsset('style', $lastAsset);
        $manager->registerAndUseStyle(
            $lastAsset,
            $variant->getUri(false),
            $variant->getOptions(),
            $variant->getAttributes(),
            $dependencies
        );

        if (
            $stylesheet !== null
            && preg_match(
                '~^media/templates/site/cassiopeia_pro/css/generated/user-style-\d+-[a-f0-9]{64}\.css$~D',
                $stylesheet
            )
        ) {
            $manager->registerAndUseStyle(
                'template.cassiopeia-pro.generated',
                $stylesheet,
                [],
                [],
                [$lastAsset]
            );
            $lastAsset = 'template.cassiopeia-pro.generated';
        }

        // Preserve Joomla's user asset, including its resolved file, attributes and dependencies.
        if ($manager->assetExists('style', 'template.user') && $manager->isAssetActive('style', 'template.user')) {
            $user = $manager->getAsset('style', 'template.user');
            $manager->registerAndUseStyle(
                'template.user',
                $user->getUri(false),
                $user->getOptions(),
                $user->getAttributes(),
                array_values(array_unique(array_merge($user->getDependencies(), [$lastAsset])))
            );
        }
    }

    public static function backend(WebAssetManager $manager, string $name): void
    {
        self::register($manager);
        $manager->useScript('cassiopeia-pro.' . $name);
        $manager->useStyle('cassiopeia-pro.' . $name);
    }
}
