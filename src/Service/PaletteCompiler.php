<?php

/** Cassiopeia Pro. GPL-2.0-or-later. */

namespace CassiopeiaPro\Template\Site\Service;

\defined('_JEXEC') or die;

final class PaletteCompiler
{
    public static function compile(array $cpSelected): string
    {
        // $cpSelected contains only values validated by the main CSS compiler.
        $cpCompat = '';
        $cpVars = [];
        $cpPutColor = static function (array &$vars, string $hex, array $names, array $rgbNames = []): void {
            foreach ($names as $name) {
                $vars[$name] = $hex;
            }
            $rgb = hexdec(substr($hex, 1, 2)) . ',' . hexdec(substr($hex, 3, 2)) . ',' . hexdec(substr($hex, 5, 2));
            foreach ($rgbNames as $name) {
                $vars[$name] = $rgb;
            }
        };
        $cpRule = static function (string $selector, array $vars): string {
            if (!$vars) {
                return '';
            }
            $out = $selector . '{';
            foreach ($vars as $name => $value) {
                $out .= $name . ':' . $value . ';';
            }
            return $out . "}\n";
        };

        // Set Joomla's native (unprefixed) and Bootstrap-compatible variables.
        // This also styles module links, pagination and other native UI elements
        // that use CSS variables rather than our explicit main-content selectors.
        foreach (
            [
                'cp_link' => [
                    [
                        '--link-color',
                        '--bs-link-color',
                        '--cassiopeia-color-link',
                        '--template-link-color',
                        '--template-special-color',
                        '--focus',
                    ],
                    ['--link-color-rgb', '--bs-link-color-rgb']
                ],
                'cp_link_hover' => [
                    ['--link-hover-color', '--bs-link-hover-color', '--template-link-hover-color'],
                    ['--link-hover-color-rgb', '--bs-link-hover-color-rgb']
                ],
                'cp_body_fg' => [
                    ['--body-color', '--bs-body-color', '--template-text-dark'],
                    ['--body-color-rgb', '--bs-body-color-rgb']
                ],
                'cp_body_bg' => [
                    ['--body-bg', '--bs-body-bg', '--template-bg-light'],
                    ['--body-bg-rgb', '--bs-body-bg-rgb']
                ],
                'cp_btn_bg' => [['--primary', '--bs-primary'], ['--primary-rgb', '--bs-primary-rgb']],
            ] as $key => [$names, $rgbNames]
        ) {
            if (isset($cpSelected[$key])) {
                $cpPutColor($cpVars, $cpSelected[$key], $names, $rgbNames);
            }
        }
        foreach (
            [
                'cp_btn_radius' => '--cp-control-radius',
                'cp_btn_size' => '--cp-control-size',
                'cp_btn_pady' => '--cp-control-py',
                'cp_btn_padx' => '--cp-control-px',
                'cp_btn_border_width' => '--cp-control-border-width',
                'cp_card_border' => '--cp-control-border-color',
                'cp_card_bg' => '--cp-control-bg',
                'cp_body_fg' => '--cp-control-fg',
                'cp_link' => '--cp-control-accent',
                'cp_desktop_nav_gap' => '--cp-nav-gap',
            ] as $key => $name
        ) {
            if (isset($cpSelected[$key])) {
                $cpVars[$name] = $cpSelected[$key];
            }
        }
        $cpCompat .= $cpRule('body.site', $cpVars);
        if (isset($cpSelected['cp_link'])) {
            $cpCompat .= $cpRule('body.site .site-grid .pagination', [
                '--pagination-color' => $cpSelected['cp_link'],
                '--pagination-hover-color' => $cpSelected['cp_link_hover'] ?? $cpSelected['cp_link'],
                '--pagination-active-bg' => $cpSelected['cp_btn_bg'] ?? $cpSelected['cp_link'],
                '--pagination-active-border-color' => $cpSelected['cp_btn_border'] ?? $cpSelected['cp_link'],
                '--pagination-active-color' => $cpSelected['cp_btn_fg'] ?? '#ffffff',
            ]);
        }

        // Keep primary/hover accents separate from the header's native gradient.
        $cpAccent = [];
        if (isset($cpSelected['cp_btn_bg'])) {
            $cpAccent['--cassiopeia-color-primary'] = $cpSelected['cp_btn_bg'];
        }
        if (isset($cpSelected['cp_btn_hover'])) {
            $cpAccent['--cassiopeia-color-hover'] = $cpSelected['cp_btn_hover'];
        }
        $cpCompat .= $cpRule('body.site :is(.site-grid,.container-search,.footer)', $cpAccent);

        // Bootstrap buttons have component-local variables (including hover/active).
        $cpButton = [];
        foreach (
            [
                'cp_btn_bg' => ['--btn-bg', '--btn-disabled-bg'],
                'cp_btn_fg' => ['--btn-color', '--btn-disabled-color'],
                'cp_btn_border' => ['--btn-border-color', '--btn-disabled-border-color'],
                'cp_btn_hover' => [
                    '--btn-hover-bg', '--btn-hover-border-color',
                    '--btn-active-bg', '--btn-active-border-color'
                ],
                'cp_btn_hover_fg' => ['--btn-hover-color', '--btn-active-color'],
            ] as $key => $names
        ) {
            if (!isset($cpSelected[$key])) {
                continue;
            }
            foreach ($names as $name) {
                $cpButton[$name] = $cpSelected[$key];
                $cpButton['--bs-' . substr($name, 2)] = $cpSelected[$key];
            }
        }
        if (isset($cpSelected['cp_btn_bg'])) {
            $cpPutColor(
                $cpButton,
                $cpSelected['cp_btn_bg'],
                [],
                ['--btn-focus-shadow-rgb', '--bs-btn-focus-shadow-rgb']
            );
        }
        $cpCompat .= $cpRule('body.site .btn-primary', $cpButton);
        if (isset($cpSelected['cp_btn_hover'])) {
            $cpCompat .= $cpRule(
                'body.site .btn-primary:is(:hover,:focus-visible,:active,.active)',
                ['border-color' => $cpSelected['cp_btn_hover']]
            );
        }

        // Links in module headings, sidebars, breadcrumbs and read-more controls
        // must share the same palette. Leave all other secondary buttons alone.
        if (isset($cpSelected['cp_link'])) {
            $cpCompat .= $cpRule('body.site .site-grid :where(.readmore,.mod-articles-item-readmore) .btn-secondary', [
                'color' => $cpSelected['cp_link'],
                'border-color' => $cpSelected['cp_link'],
            ]);
            $cpCompat .= $cpRule(
                'body.site .site-grid :where(.readmore,.mod-articles-item-readmore) .btn-secondary:'
                    . 'is(:hover,:focus-visible)',
                [
                    'color' => $cpSelected['cp_btn_hover_fg'] ?? $cpSelected['cp_btn_fg'] ?? '#ffffff',
                    'background-color' => $cpSelected['cp_link_hover'] ?? $cpSelected['cp_link'],
                    'border-color' => $cpSelected['cp_link_hover'] ?? $cpSelected['cp_link'],
                ]
            );
        }
        if (isset($cpSelected['cp_header_fg'])) {
            $headerColors = [];
            $cpPutColor(
                $headerColors,
                $cpSelected['cp_header_fg'],
                ['--link-color', '--link-hover-color', '--bs-link-color', '--bs-link-hover-color'],
                ['--link-color-rgb', '--link-hover-color-rgb', '--bs-link-color-rgb', '--bs-link-hover-color-rgb']
            );
            $cpCompat .= $cpRule('body.site .container-header', $headerColors);
            // Light header presets must not inherit the native white topbar text.
            $cpCompat .= $cpRule(
                'body.site .container-header :where(h1,h2,h3,h4,h5,h6)',
                ['color' => $cpSelected['cp_header_fg']]
            );
        }

        if (isset($cpSelected['cp_footer_link_fg'])) {
            $footerColors = [];
            $cpPutColor(
                $footerColors,
                $cpSelected['cp_footer_link_fg'],
                ['--link-color', '--bs-link-color'],
                ['--link-color-rgb', '--bs-link-color-rgb']
            );
            if (isset($cpSelected['cp_footer_link_hover'])) {
                $cpPutColor(
                    $footerColors,
                    $cpSelected['cp_footer_link_hover'],
                    ['--link-hover-color', '--bs-link-hover-color'],
                    ['--link-hover-color-rgb', '--bs-link-hover-color-rgb']
                );
            }
            $cpCompat .= $cpRule('body.site .footer', $footerColors);
        }

        // Old saved design profiles did not include these area colors. Derive
        // coherent fallbacks from their existing validated palette; explicit area
        // settings are always emitted afterwards by index.php and win.
        $cpModuleHeading = 'body.site :is(.site-grid,.container-header,.footer) .card:where(.sidebar-left,'
            . '.sidebar-right,.top-a,.top-b,.main-top,.main-bottom,.bottom-a,.bottom-b,.banner,'
            . '.breadcrumbs,.footer,.below-top,.topbar) > .card-header,body.site :is(.site-grid,'
            . '.container-header,.footer) .card:where(.sidebar-left,.sidebar-right,.top-a,.top-b,'
            . '.main-top,.main-bottom,.bottom-a,.bottom-b,.banner,.breadcrumbs,.footer,.below-top,'
            . '.topbar) > .card-body > .card-title';
        $cpBreadcrumb = 'body.site .site-grid > .container-component .breadcrumb,body.site .mod-breadcrumbs';
        $cpHasPalette = isset($cpSelected['cp_link'], $cpSelected['cp_body_bg']);
        if ($cpHasPalette) {
            $cpSurface = $cpSelected['cp_card_bg'] ?? $cpSelected['cp_body_bg'];
            $cpSurfaceFg = $cpSelected['cp_card_fg'] ?? $cpSelected['cp_body_fg'] ?? null;
            $cpAccentColor = $cpSelected['cp_link'];
            $moduleVars = [];
            if (!isset($cpSelected['cp_module_title_bg'])) {
                $moduleVars['background-color'] = 'color-mix(in srgb,' . $cpAccentColor . ' 13%,' . $cpSurface . ')';
            }
            if (!isset($cpSelected['cp_module_title_fg']) && $cpSurfaceFg !== null) {
                $moduleVars['color'] = $cpSurfaceFg;
            }
            $cpCompat .= $cpRule($cpModuleHeading, $moduleVars);
            $crumbVars = [];
            if (!isset($cpSelected['cp_crumb_bg'])) {
                $crumbVars['background-color'] = 'color-mix(in srgb,' . $cpAccentColor . ' 9%,' . $cpSurface . ')';
            }
            if (!isset($cpSelected['cp_crumb_fg']) && $cpSurfaceFg !== null) {
                $crumbVars['color'] = $cpSurfaceFg;
                $crumbVars['--breadcrumb-item-active-color'] = $cpSurfaceFg;
                $crumbVars['--breadcrumb-divider-color'] = $cpSurfaceFg;
            }
            $cpCompat .= $cpRule($cpBreadcrumb, $crumbVars);
            if (!isset($cpSelected['cp_crumb_fg']) && $cpSurfaceFg !== null) {
                $cpCompat .= $cpRule(
                    'body.site .site-grid > .container-component .breadcrumb .breadcrumb-item.active,'
                        . 'body.site .mod-breadcrumbs .breadcrumb-item.active',
                    ['color' => $cpSurfaceFg]
                );
            }
        }
        if (isset($cpSelected['cp_crumb_fg'])) {
            $cpCompat .= $cpRule($cpBreadcrumb, [
                '--breadcrumb-item-active-color' => $cpSelected['cp_crumb_fg'],
                '--breadcrumb-divider-color' => $cpSelected['cp_crumb_fg'],
            ]);
        }

        // Joomla renders native article tags as btn-info. Only the native tag
        // context is affected, never unrelated info buttons or component badges.
        // An explicitly set tag palette also styles alternative tag button classes.
        $cpTagSelector = 'body.site .tags a.btn-info';
        $cpTagExplicit = isset($cpSelected['cp_tag_bg']) || isset($cpSelected['cp_tag_fg'])
            || isset($cpSelected['cp_tag_hover_bg']) || isset($cpSelected['cp_tag_hover_fg'])
            || isset($cpSelected['cp_tag_radius']);
        if ($cpTagExplicit) {
            $cpTagSelector = 'body.site .tags a.btn';
        }
        if ($cpHasPalette || $cpTagExplicit) {
            $tag = [];
            $tagHover = [];
            $tagBg = $cpSelected['cp_tag_bg']
                ?? ($cpHasPalette ? ($cpSelected['cp_btn_bg'] ?? $cpSelected['cp_link']) : null);
            $tagFg = $cpSelected['cp_tag_fg'] ?? ($cpHasPalette ? ($cpSelected['cp_btn_fg'] ?? null) : null);
            $tagHoverBg = $cpSelected['cp_tag_hover_bg']
                ?? ($cpHasPalette ? ($cpSelected['cp_btn_hover'] ?? $cpSelected['cp_link_hover'] ?? $tagBg) : null);
            $tagHoverFg = $cpSelected['cp_tag_hover_fg']
                ?? ($cpHasPalette ? ($cpSelected['cp_btn_hover_fg'] ?? $tagFg) : null);
            if ($tagBg !== null) {
                $tag += [
                    'background-color' => $tagBg,
                    'border-color' => $tagBg,
                    '--btn-bg' => $tagBg,
                    '--btn-border-color' => $tagBg,
                    '--bs-btn-bg' => $tagBg,
                    '--bs-btn-border-color' => $tagBg
                ];
            }
            if ($tagFg !== null) {
                $tag += ['color' => $tagFg, '--btn-color' => $tagFg, '--bs-btn-color' => $tagFg];
            }
            if ($tagHoverBg !== null) {
                $tagHover += ['background-color' => $tagHoverBg, 'border-color' => $tagHoverBg];
                $tag += [
                    '--btn-hover-bg' => $tagHoverBg,
                    '--btn-hover-border-color' => $tagHoverBg,
                    '--btn-active-bg' => $tagHoverBg,
                    '--btn-active-border-color' => $tagHoverBg,
                    '--bs-btn-hover-bg' => $tagHoverBg,
                    '--bs-btn-hover-border-color' => $tagHoverBg,
                    '--bs-btn-active-bg' => $tagHoverBg,
                    '--bs-btn-active-border-color' => $tagHoverBg
                ];
            }
            if ($tagHoverFg !== null) {
                $tagHover['color'] = $tagHoverFg;
                $tag += [
                    '--btn-hover-color' => $tagHoverFg,
                    '--btn-active-color' => $tagHoverFg,
                    '--bs-btn-hover-color' => $tagHoverFg,
                    '--bs-btn-active-color' => $tagHoverFg
                ];
            }
            if (isset($cpSelected['cp_tag_radius'])) {
                $tag['border-radius'] = $cpSelected['cp_tag_radius'];
            } elseif ($cpHasPalette && isset($cpSelected['cp_btn_radius'])) {
                $tag['border-radius'] = $cpSelected['cp_btn_radius'];
            }
            $cpCompat .= $cpRule($cpTagSelector, $tag);
            $cpCompat .= $cpRule($cpTagSelector . ':is(:hover,:focus-visible,:active)', $tagHover);
        }

        // The stock layout must remain unchanged if no Pro navigation design is
        // selected. All six alternative profiles already set one or both options.
        if (isset($cpSelected['cp_desktop_header_layout']) || isset($cpSelected['cp_desktop_nav_align'])) {
            $cpCompat .= <<<'CP_HEADER'
body.site .container-header .container-nav {
    align-items:center;
    gap:0.75rem;
    min-width:0;
}
body.site .container-header .container-nav > nav,
body.site .container-header .container-nav > .container-search {
    margin-block:0;
    min-width:0;
    max-width:100%;
}
body.site .container-header .container-nav > .container-search:only-child {
    margin-inline:0;
}
body.site .container-header .container-search {
    flex:0 1 19rem;
    max-width:100%;
    min-width:0;
}
body.site .container-header .container-search :is(search,.mod-finder) {
    display:block;
    width:100%;
    margin:0;
    min-width:0;
}
body.site .container-header .container-search .mod-finder__search.input-group {
    display:flex;
    flex-wrap:nowrap;
    align-items:stretch;
    width:100%;
    min-width:0;
}
body.site .container-header .container-search .input-group > .awesomplete {
    display:flex;
    flex:1 1 0%;
    min-width:0;
    max-width:100%;
}
body.site .container-header .container-search .form-control {
    width:100%;
    min-width:0;
    max-width:100%;
    font-size:var(--cp-control-size,1rem);
    line-height:1.5;
    padding-block:var(--cp-control-py,.6rem);
    padding-inline:var(--cp-control-px,1rem);
    border-width:var(--cp-control-border-width,1px);
    border-color:var(--cp-control-border-color,var(--border-color,#ced4da));
    border-radius:var(--cp-control-radius,var(--border-radius,.25rem));
    background-color:var(--cp-control-bg,var(--body-bg,#fff));
    color:var(--cp-control-fg,var(--body-color,#212529));
}
body.site .container-header .container-search .mod-finder__search.input-group > .form-control {
    flex:1 1 0%;
    width:1%;
}
body.site .container-header .container-search .mod-finder__search.input-group:has(> button) .form-control {
    border-start-end-radius:0;
    border-end-end-radius:0;
}
body.site .container-header .container-search .mod-finder__search.input-group > button {
    display:inline-flex;
    align-items:center;
    justify-content:center;
    gap:.3em;
    flex:0 0 auto;
    white-space:nowrap;
    line-height:1.5;
    margin-inline-start:-1px;
    border-start-start-radius:0;
    border-end-start-radius:0;
}
body.site .container-header .container-search .form-control:focus {
    position:relative;
    z-index:3;
    border-color:var(--cp-control-accent,var(--link-color));
    box-shadow:0 0 0 .18rem color-mix(in srgb,var(--cp-control-accent,var(--link-color)) 26%,transparent);
}
body.site .container-header .container-search .awesomplete > ul {
    background:var(--cp-control-bg,#fff);
    color:var(--cp-control-fg,var(--body-color,#212529));
}
body.site .container-header .container-search .awesomplete > ul > li:is(:hover,[aria-selected="true"]) {
    background:var(--cp-control-accent,var(--link-color));
    color:var(--btn-color,#fff);
}
@media(min-width:992px) {
    body.site .container-header .container-nav > nav {
        flex:0 1 auto;
    }
    body.site .container-header .container-nav .navbar-collapse {
        flex-grow:0;
        min-width:0;
    }
    body.site .container-header .container-nav .mod-menu {
        align-items:center;
        flex-wrap:wrap;
        gap:var(--cp-nav-gap,6px);
        min-width:0;
    }
    body.site .container-header .container-nav .mod-menu > li + li {
        margin-inline-start:0;
    }
    body.site .container-header .container-nav .metismenu > li.level-1:not(.divider) {
        padding:0;
    }
}
@media(max-width:991.98px) {
    body.site .container-header .container-nav > nav {
        flex:1 1 100%;
        width:100%;
    }
    body.site .container-header .container-nav > .container-search {
        flex:0 1 100%;
        width:100%;
    }
}
CP_HEADER;
        }
        return "\n" . $cpCompat . "\n";
    }
}
