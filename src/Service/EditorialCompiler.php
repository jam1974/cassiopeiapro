<?php

/** Cassiopeia Pro. GPL-2.0-or-later. */

namespace CassiopeiaPro\Template\Site\Service;

\defined('_JEXEC') or die;

final class EditorialCompiler
{
    public static function compile(array $cpSelected): string
    {
        // Validated values only. All rules are returned to the existing external CSS
        // pipeline. With an unconfigured standard style this helper returns nothing.
        $cpEdCss = '';
        $cpEdPalette = isset($cpSelected['cp_link'], $cpSelected['cp_body_bg']);
        $cpEdSurface = $cpEdPalette ? ($cpSelected['cp_card_bg'] ?? $cpSelected['cp_body_bg']) : null;
        $cpEdText = $cpEdPalette ? ($cpSelected['cp_card_fg'] ?? $cpSelected['cp_body_fg'] ?? null) : null;
        $cpEdAccent = $cpEdPalette ? $cpSelected['cp_link'] : null;
        $cpEdBorder = $cpEdPalette ? ($cpSelected['cp_card_border'] ?? null) : null;
        $cpEdRadius = $cpEdPalette ? ($cpSelected['cp_btn_radius'] ?? null) : null;
        $cpEdActive = $cpEdPalette ? ($cpSelected['cp_btn_bg'] ?? $cpEdAccent) : null;
        $cpEdActiveText = $cpEdPalette ? ($cpSelected['cp_btn_fg'] ?? '#ffffff') : null;
        $cpEdTint = static function (?string $color, ?string $surface, int $percent): ?string {
            if ($color === null || $surface === null) {
                return null;
            }
            return 'color-mix(in srgb,' . $color . ' ' . $percent . '%,' . $surface . ')';
        };
        $cpEdGet = static fn (string $name, ?string $fallback = null): ?string =>
            $cpSelected['cp_' . $name] ?? $fallback;
        $cpEdEmit = static function (string $selector, array $properties) use (&$cpEdCss): void {
            $out = '';
            foreach ($properties as $property => $value) {
                if ($value !== null && $value !== '') {
                    $out .= $property . ':' . $value . ';';
                }
            }
            if ($out !== '') {
                $cpEdCss .= $selector . '{' . $out . "}\n";
            }
        };
        $cpEdVars = static function (string $prefix, array $items): array {
            $out = [];
            foreach ($items as $property => $value) {
                $out['--' . $prefix . '-' . $property] = $value;
                $out['--bs-' . $prefix . '-' . $property] = $value;
            }
            return $out;
        };
        $cpEdBase = 'body.site .site-grid';
        $cpEdSoft = $cpEdPalette ? ($cpSelected['cp_crumb_bg'] ?? $cpEdTint($cpEdAccent, $cpEdSurface, 9)) : null;
        $cpEdHeading = $cpEdPalette
            ? ($cpSelected['cp_module_title_bg'] ?? $cpEdTint($cpEdAccent, $cpEdSurface, 13)) : null;

        // Tabs: Joomla/Bootstrap markup and Joomla's native tab custom element.
        // Content visibility, ARIA, focus management and tab switching are untouched.
        $tabs = $cpEdBase . ' :is(.nav-tabs,joomla-tab [role="tablist"])';
        $tab = $cpEdBase . ' :is(.nav-tabs .nav-link,joomla-tab [role="tab"])';
        $activeTab = $tab . ':is(.active,[aria-selected="true"])';
        $panel = $cpEdBase . ' :is(.nav-tabs + .tab-content,joomla-tab > joomla-tab-element,joomla-tab '
            . '[role="tabpanel"])';
        $tabBg = $cpEdGet('tabs_bg', $cpEdHeading);
        $tabFg = $cpEdGet('tabs_fg', $cpEdText);
        $tabHoverBg = $cpEdGet('tabs_hover_bg', $cpEdSoft);
        $tabHoverFg = $cpEdGet('tabs_hover_fg', $cpEdAccent);
        $tabActiveBg = $cpEdGet('tabs_active_bg', $cpEdSurface);
        $tabActiveFg = $cpEdGet('tabs_active_fg', $cpEdAccent);
        $tabBorder = $cpEdGet('tabs_border', $cpEdBorder);
        $tabRadius = $cpEdGet('tabs_radius', $cpEdRadius);
        $tabIndicator = $cpEdGet('tabs_indicator', $cpEdAccent);
        $cpEdEmit($tabs, [
            'background-color' => $cpEdGet('tabs_bar_bg', $cpEdHeading),
            'border-color' => $tabBorder,
            'border-start-start-radius' => $tabRadius,
            'border-start-end-radius' => $tabRadius,
        ] + $cpEdVars('nav-tabs', [
            'border-color' => $tabBorder, 'link-active-color' => $tabActiveFg,
            'link-active-bg' => $tabActiveBg, 'link-active-border-color' => $tabBorder,
        ]));
        $cpEdEmit($tab, [
            'background-color' => $tabBg, 'color' => $tabFg, 'border-color' => $tabBorder,
            'padding-inline' => $cpEdGet('tabs_pad_x'), 'padding-block' => $cpEdGet('tabs_pad_y'),
        ]);
        $cpEdEmit(
            $tab . ':not(:is(.active,[aria-selected="true"],.disabled,[aria-disabled="true"],:disabled)):'
                . 'is(:hover,:focus-visible)',
            [
                'background-color' => $tabHoverBg, 'color' => $tabHoverFg,
            ]
        );
        $cpEdEmit($activeTab, ['background-color' => $tabActiveBg, 'color' => $tabActiveFg]);
        $cpEdEmit($activeTab . '::after', ['background-color' => $tabIndicator]);
        if ($tabIndicator !== null) {
            $cpEdEmit(
                $cpEdBase . ' joomla-tab [role="tab"][aria-selected="true"]',
                ['box-shadow' => 'inset 0 -3px 0 ' . $tabIndicator]
            );
        }
        $cpEdEmit($panel, [
            'background-color' => $cpEdGet('tabs_panel_bg', $cpEdSurface),
            'color' => $cpEdGet('tabs_panel_fg', $cpEdText),
            'border-color' => $tabBorder,
            'border-end-start-radius' => $tabRadius, 'border-end-end-radius' => $tabRadius,
            'padding' => $cpEdGet('tabs_panel_pad'),
        ]);

        // Accordions: Bootstrap and native details/summary in editorial content.
        // No change to display, height, collapse classes or click handlers.
        $acc = $cpEdBase . ' .accordion';
        $accHeader = $acc . ' .accordion-button';
        $details = $cpEdBase . ' :is(.com-content-article__body,.blog-item .item-content,.mod-custom) details';
        $summary = $details . ' > summary';
        $accBg = $cpEdGet('acc_bg', $cpEdHeading);
        $accFg = $cpEdGet('acc_fg', $cpEdText);
        $accOpenBg = $cpEdGet('acc_open_bg', $cpEdActive);
        $accOpenFg = $cpEdGet('acc_open_fg', $cpEdActiveText);
        $accBorder = $cpEdGet('acc_border', $cpEdBorder);
        $accWidth = $cpEdGet('acc_border_width');
        $accRadius = $cpEdGet('acc_radius', $cpEdRadius);
        $accPanelBg = $cpEdGet('acc_panel_bg', $cpEdSurface);
        $accPanelFg = $cpEdGet('acc_panel_fg', $cpEdText);
        $cpEdEmit($acc, $cpEdVars('accordion', [
            'bg' => $accPanelBg, 'color' => $accPanelFg, 'border-color' => $accBorder,
            'border-width' => $accWidth, 'border-radius' => $accRadius, 'inner-border-radius' => $accRadius,
            'btn-bg' => $accBg, 'btn-color' => $accFg, 'active-bg' => $accOpenBg, 'active-color' => $accOpenFg,
            'btn-padding-x' => $cpEdGet('acc_pad_x'), 'btn-padding-y' => $cpEdGet('acc_pad_y'),
            'body-padding-x' => $cpEdGet('acc_panel_pad'), 'body-padding-y' => $cpEdGet('acc_panel_pad'),
        ]));
        $cpEdEmit($accHeader . ',' . $summary, [
            'background-color' => $accBg, 'color' => $accFg,
            'padding-inline' => $cpEdGet('acc_pad_x'), 'padding-block' => $cpEdGet('acc_pad_y'),
        ]);
        $cpEdEmit(
            $accHeader . '.collapsed:is(:hover,:focus-visible),' . $details . ':not([open]) > summary:is(:hover,:'
                . 'focus-visible)',
            [
                'background-color' => $cpEdGet('acc_hover_bg', $cpEdSoft),
                'color' => $cpEdGet('acc_hover_fg', $cpEdAccent),
            ]
        );
        $cpEdEmit($accHeader . ':not(.collapsed),' . $details . '[open] > summary', [
            'background-color' => $accOpenBg, 'color' => $accOpenFg,
        ]);
        // The native Bootstrap arrow is an encoded SVG with a fixed color. When
        // customized, use a small currentColor chevron instead, keeping open/closed
        // direction and contrast without replacing any functional controls.
        if ($accFg !== null || $accOpenFg !== null) {
            $cpEdEmit($accHeader . '::after', [
                'background-image' => 'none', 'border-inline-end' => '2px solid currentColor',
                'border-block-end' => '2px solid currentColor', 'width' => '.7em', 'height' => '.7em',
                'transform' => 'rotate(45deg)', 'margin-inline-start' => 'auto', 'margin-inline-end' => '.2em',
            ]);
            $cpEdEmit($accHeader . ':not(.collapsed)::after', ['transform' => 'rotate(225deg)']);
        }
        $cpEdEmit($acc . ' .accordion-item', [
            'border-color' => $accBorder, 'border-width' => $accWidth,
            'background-color' => $accPanelBg, 'color' => $accPanelFg,
        ]);
        $cpEdEmit($acc . ' .accordion-body', [
            'background-color' => $accPanelBg, 'color' => $accPanelFg, 'padding' => $cpEdGet('acc_panel_pad'),
        ]);
        $cpEdEmit($details, [
            'background-color' => $accPanelBg, 'color' => $accPanelFg,
            'border-color' => $accBorder, 'border-width' => $accWidth ?? ($accBorder !== null ? '1px' : null),
            'border-style' => $accBorder !== null || $accWidth !== null ? 'solid' : null,
            'border-radius' => $accRadius,
        ]);
        if ($cpEdGet('acc_panel_pad') !== null) {
            $cpEdEmit($details . ' > :not(summary)', ['margin-inline' => $cpEdGet('acc_panel_pad')]);
        }

        // Badges: only neutral/primary/secondary color schemes are recolored.
        // Success, danger, warning and info badges retain their semantic colors.
        $badge = $cpEdBase . ' .badge';
        $neutral = $cpEdBase . ' .badge:is(:not([class*="bg-"]),.bg-primary,.bg-secondary,.text-bg-primary,'
            . '.text-bg-secondary):not(.bg-success,.bg-danger,.bg-warning,.bg-info,.text-bg-success,'
            . '.text-bg-danger,.text-bg-warning,.text-bg-info)';
        $badgeBg = $cpEdGet('badge_bg', $cpEdActive);
        $badgeFg = $cpEdGet('badge_fg', $cpEdActiveText);
        $cpEdEmit($neutral, [
            // Bootstrap color utility classes use !important; use it only in this
            // narrowly scoped group when the template palette actually supplies a color.
            'background-color' => $badgeBg !== null ? $badgeBg . '!important' : null,
            'color' => $badgeFg !== null ? $badgeFg . '!important' : null,
        ]);
        $cpEdEmit($badge, [
            'border-radius' => $cpEdGet('badge_radius', $cpEdRadius),
            'font-size' => $cpEdGet('badge_size'), 'font-weight' => $cpEdGet('badge_weight'),
            'padding-inline' => $cpEdGet('badge_pad_x'), 'padding-block' => $cpEdGet('badge_pad_y'),
        ]);

        // Progress: only the default fill is recolored, not purpose-colored or
        // striped bars. No changes to the given progress value or aria attributes.
        $progress = $cpEdBase . ' .progress';
        $bar = $cpEdBase . ' .progress-bar:is(:not([class*="bg-"]),.bg-primary):not(.bg-success,.bg-danger,'
            . '.bg-warning,.bg-info)';
        $progressBg = $cpEdGet('progress_bg', $cpEdSoft);
        $progressBar = $cpEdGet('progress_bar', $cpEdActive);
        $progressFg = $cpEdGet('progress_fg', $cpEdActiveText);
        $cpEdEmit($progress, [
            'background-color' => $progressBg, 'height' => $cpEdGet('progress_height'),
            'border-radius' => $cpEdGet('progress_radius', $cpEdRadius),
        ] + $cpEdVars('progress', [
            'bg' => $progressBg, 'height' => $cpEdGet('progress_height'),
            'border-radius' => $cpEdGet('progress_radius', $cpEdRadius),
        ]));
        $cpEdEmit($bar, [
            'background-color' => $progressBar !== null ? $progressBar . '!important' : null,
            'color' => $progressFg,
        ]);

        // Scope editorial content styling to article bodies, blog teasers and
        // custom HTML modules, not to navigation lists or functional UI elements.
        $content = $cpEdBase . ' :is(.com-content-article__body,.blog-item .item-content,.mod-custom)';
        $quote = $content . ' blockquote';
        $quoteBorder = $cpEdGet('quote_border', $cpEdAccent);
        $quoteWidth = $cpEdGet('quote_border_width', $quoteBorder !== null ? '4px' : null);
        $cpEdEmit($quote, [
            'background-color' => $cpEdGet('quote_bg', $cpEdSoft),
            'color' => $cpEdGet('quote_fg', $cpEdText),
            'border-inline-start-color' => $quoteBorder, 'border-inline-start-width' => $quoteWidth,
            'border-inline-start-style' => $quoteBorder !== null || $quoteWidth !== null ? 'solid' : null,
            'border-radius' => $cpEdGet('quote_radius', $cpEdRadius),
            'padding' => $cpEdGet('quote_pad'), 'font-size' => $cpEdGet('quote_size'),
        ]);
        $cpEdEmit($quote . ' :is(cite,.blockquote-footer)', ['color' => $cpEdGet('quote_cite', $cpEdAccent)]);
        $pre = $content . ' pre';
        $preBorder = $cpEdGet('pre_border', $cpEdBorder);
        $preFg = $cpEdGet('pre_fg', $cpEdText);
        $cpEdEmit($pre, [
            'background-color' => $cpEdGet('pre_bg', $cpEdHeading),
            'color' => $preFg, 'border-color' => $preBorder,
            'border-width' => $preBorder !== null ? '1px' : null,
            'border-style' => $preBorder !== null ? 'solid' : null,
            'border-radius' => $cpEdGet('pre_radius', $cpEdRadius), 'padding' => $cpEdGet('pre_pad'),
            'font-size' => $cpEdGet('pre_size'),
            'overflow-x' => $cpEdGet('pre_pad') !== null || $cpEdPalette ? 'auto' : null,
        ]);
        $cpEdEmit($content . ' :not(pre) > code:not(pre code)', [
            'background-color' => $cpEdGet('inline_code_bg', $cpEdSoft),
            'color' => $cpEdGet('inline_code_fg', $cpEdAccent),
        ]);
        if ($preFg !== null) {
            $cpEdEmit($pre . ' code', ['color' => 'inherit']);
        }
        $list = $content . ' :is(ul,ol):not([class],[role])';
        $cpEdEmit($list, ['padding-inline-start' => $cpEdGet('list_indent')]);
        $cpEdEmit($list . ' > li', ['margin-block-end' => $cpEdGet('list_spacing')]);
        $cpEdEmit($list . ' > li::marker', ['color' => $cpEdGet('list_marker', $cpEdAccent)]);
        $divider = $cpEdGet('content_divider', $cpEdBorder);
        $cpEdEmit($content . ' hr', [
            'border-top-color' => $divider, 'border-top-width' => $cpEdGet('content_divider_width'),
            'margin-block' => $cpEdGet('content_divider_gap'),
            'opacity' => $divider !== null ? '1' : null,
        ]);
        $images = $cpEdBase . ' :is(.item-image img,.com-content-article__body img,.blog-item .item-content img)';
        $imgBorder = $cpEdGet('content_image_border');
        $imgWidth = $cpEdGet('content_image_border_width', $imgBorder !== null ? '1px' : null);
        $shadow = [
            'none' => 'none',
            'soft' => '0 2px 8px rgba(0,0,0,.12)',
            'medium' => '0 6px 16px rgba(0,0,0,.18)',
            'strong' => '0 10px 24px rgba(0,0,0,.25)',
        ];
        $cpEdEmit($images, [
            'border-radius' => $cpEdGet('content_image_radius', $cpEdRadius),
            'border-color' => $imgBorder, 'border-width' => $imgWidth,
            'border-style' => $imgBorder !== null || $imgWidth !== null ? 'solid' : null,
            'box-shadow' => $shadow[$cpEdGet('content_image_shadow') ?? ''] ?? null,
        ]);
        $cpEdEmit(
            $cpEdBase . ' :is(.com-content-article__body figcaption,.item-image figcaption,.blog-item '
                . 'figcaption,.mod-custom figcaption)',
            [
                'color' => $cpEdGet('caption_color', $cpEdText),
                'font-size' => $cpEdGet('caption_size'), 'margin-block-start' => $cpEdGet('caption_gap'),
            ]
        );
        return $cpEdCss;
    }
}
