<?php

/** Cassiopeia Pro. GPL-2.0-or-later. */

namespace CassiopeiaPro\Template\Site\Service;

use Joomla\Registry\Registry;

\defined('_JEXEC') or die;

final class CssCompiler
{
    public static function compile(Registry $params): string
    {
        $cpRules = DesignSchema::cssRules();
        $specs = DesignSchema::profiles()['fields'];
        $cpCss = ['base' => '', 'desktop' => '', 'tablet' => '', 'mobile' => ''];
        $cpSelected = [];
        // Fluid is a native layout choice and takes precedence over stored width caps.
        // Leave the stored values untouched so switching back to static restores them.
        $fluid = NativeStyleService::filterInput($params->get('fluidContainer', '0')) === '1';
        $staticWidths = ['cp_width', 'cp_header_max_width', 'cp_footer_max_width'];
        foreach ($cpRules as [$key, $selector, $property, $type, $unit, $min, $max]) {
            if ($fluid && in_array($key, $staticWidths, true)) {
                continue;
            }

            $value = DesignSchema::filterInput($params->get($key, ''));

            if ($value === '' || !isset($specs[$key]) || !DesignSchema::validValue($value, $specs[$key])) {
                continue;
            }

            if ($type === 'choice' || $type === 'fragment') {
                if (!isset($min[$value])) {
                    continue;
                }

                $value = $min[$value];
            } elseif ($type === 'number') {
                $value = (string) (float) $value . $unit;
            }

            $bucket = str_starts_with($key, 'cp_tablet_') ? 'tablet'
                : (str_starts_with($key, 'cp_mobile_') ? 'mobile'
                    : (str_starts_with($key, 'cp_desktop_') ? 'desktop' : 'base'));
            if ($key === 'cp_width' && (float) $value <= 0) {
                continue;
            }
            if (in_array($key, ['cp_gap', 'cp_layout_gap_x', 'cp_tablet_gap', 'cp_mobile_gap'], true)) {
                $cpCss[$bucket] .= 'body.site .site-grid{--cp-grid-gap:' . $value . ';}' . "\n";
            }
            if ($key === 'cp_brand_align') {
                $cpCss[$bucket] .= 'body.site .container-header .navbar-brand{margin-inline-end:0;}' . "\n";
            }
            $cpSelected[$key] = $value;
            if ($type === 'fragment') {
                $cpCss[$bucket] .= $value . "\n";
                // The custom desktop grid replaces the native tracks. Preserve a static
                // width even when no explicit content width was selected.
                if (!$fluid && $key === 'cp_desktop_page_grid') {
                    $cpCss[$bucket] .= 'body.site.wrapper-static .site-grid'
                        . '{max-width:var(--cp-content-width,1320px);}';
                }
                continue;
            }
            if ($key === 'cp_desktop_header_layout') {
                $layouts = DesignSchema::headerLayouts();
                // The compact header has its own static fallback width.
                if ($fluid && $value === 'inline') {
                    $cpCss['desktop'] .= 'body.site .container-header{--cp-header-width:100%;}';
                }
                $cpCss['desktop'] .= $layouts[$value] ?? '';
                continue;
            }
            if (
                in_array(
                    $key,
                    ['cp_logo_width', 'cp_tablet_logo_width', 'cp_mobile_logo_width', 'cp_logo_max_height'],
                    true
                )
            ) {
                $cpCss[$bucket] .= $selector . '{height:auto;max-width:100%;object-fit:contain;}' . "\n";
            }
            $cpCss[$bucket] .= $selector . '{' . $property . ':' . $value . ';}' . "\n";
        }
        $css = '';
        // Limit the four inner tracks, never the full-width site-grid itself.
        if (isset($cpSelected['cp_width'])) {
            $css .= "\n"
                . 'body.site .site-grid{--cp-grid-gap:1rem;width:100%;grid-template-columns:[full-start]'
                . ' minmax(0,1fr) [main-start] repeat(4,minmax(0,max(0px,'
                . 'calc((var(--cp-content-width) - 3 * var(--cp-grid-gap)) / 4))))'
                . ' [main-end] minmax(0,1fr) [full-end];}'
                . "\n"
                . 'body.site .container-header > .grid-child,body.site .footer > .grid-child'
                . '{max-width:var(--cp-content-width);}';
        }
        if (isset($cpSelected['cp_header_max_width'])) {
            $css .= "\n" . 'body.site .container-header > .grid-child{max-width:var(--cp-header-width);}';
        }
        // All values passed to the compatibility layer have already been validated.
        $css .= PaletteCompiler::compile($cpSelected);
        $css .= ComponentCompiler::compile($cpSelected);
        $css .= EditorialCompiler::compile($cpSelected);
        $css .= "\n" . $cpCss['base'];
        if ($cpCss['desktop'] !== '') {
            $css .= '@media (min-width:992px){' . $cpCss['desktop'] . '}';
        }
        if ($cpCss['tablet'] !== '') {
            $css .= '@media (min-width:768px) and (max-width:991.98px){' . $cpCss['tablet'] . '}';
        }
        if ($cpCss['mobile'] !== '') {
            $css .= '@media (max-width:767.98px){' . $cpCss['mobile'] . '}';
        }

        return $css;
    }
}
