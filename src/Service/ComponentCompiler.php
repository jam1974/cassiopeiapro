<?php

/** Cassiopeia Pro. GPL-2.0-or-later. */

namespace CassiopeiaPro\Template\Site\Service;

\defined('_JEXEC') or die;

final class ComponentCompiler
{
    public static function compile(array $cpSelected): string
    {
        // All explicit values have been validated by index.php; this helper does not
        // read request parameters or emit HTML. An empty style yields no rules.
        $cpUiCss = '';
        $cpUiPalette = isset($cpSelected['cp_link'], $cpSelected['cp_body_bg']);
        $cpUiAccent = $cpUiPalette ? $cpSelected['cp_link'] : null;
        $cpUiSurface = $cpUiPalette ? ($cpSelected['cp_card_bg'] ?? $cpSelected['cp_body_bg']) : null;
        $cpUiText = $cpUiPalette ? ($cpSelected['cp_card_fg'] ?? $cpSelected['cp_body_fg'] ?? null) : null;
        $cpUiBorder = $cpUiPalette ? ($cpSelected['cp_card_border'] ?? null) : null;
        $cpUiRadius = $cpUiPalette ? ($cpSelected['cp_btn_radius'] ?? null) : null;
        $cpUiTint = static function (?string $color, ?string $surface, int $percent): ?string {
            if ($color === null || $surface === null) {
                return null;
            }
            return 'color-mix(in srgb,' . $color . ' ' . $percent . '%,' . $surface . ')';
        };
        $cpUiGet = static fn (string $name, ?string $fallback = null): ?string =>
            $cpSelected['cp_' . $name] ?? $fallback;
        $cpUiEmit = static function (string $selector, array $properties) use (&$cpUiCss): void {
            $out = '';
            foreach ($properties as $property => $value) {
                if ($value !== null && $value !== '') {
                    $out .= $property . ':' . $value . ';';
                }
            }
            if ($out !== '') {
                $cpUiCss .= $selector . '{' . $out . "}\n";
            }
        };
        $cpUiVars = static function (string $prefix, array $items): array {
            $out = [];
            foreach ($items as $property => $value) {
                $out['--' . $prefix . '-' . $property] = $value;
                $out['--bs-' . $prefix . '-' . $property] = $value;
            }
            return $out;
        };
        $cpUiBase = 'body.site .site-grid';

        // Forms: header search remains governed by its existing dedicated styling.
        $fields = $cpUiBase . ' :is(.form-control,.form-select)';
        $normalFields = $fields . ':not(.invalid,.is-invalid)';
        $formBg = $cpUiGet('form_bg', $cpUiSurface);
        $formFg = $cpUiGet('form_fg', $cpUiText);
        $formBorder = $cpUiGet('form_border', $cpUiBorder);
        $formRadius = $cpUiGet('form_radius', $cpUiRadius);
        $formFocus = $cpUiGet('form_focus_border', $cpUiAccent);
        $formRing = $cpUiGet('form_focus_ring', $formFocus);
        $cpUiEmit($fields, [
            'background-color' => $formBg,
            'padding-inline' => $cpUiGet('form_pad_x'),
            'padding-block' => $cpUiGet('form_pad_y'),
            'font-size' => $cpUiGet('form_size'),
            'border-width' => $cpUiGet('form_border_width'),
        ]);
        $cpUiEmit($normalFields, ['color' => $formFg]);
        $cpUiEmit($fields . ':not(.invalid,.is-invalid,.valid,.is-valid)', ['border-color' => $formBorder]);
        $cpUiEmit($fields . ':not(.input-group > *)', ['border-radius' => $formRadius]);
        $cpUiEmit($cpUiBase . ' .input-group', ['--border-radius' => $formRadius, '--bs-border-radius' => $formRadius]);
        $cpUiEmit(
            $cpUiBase . ' .input-group > :is(.form-control,.form-select,.input-group-text)',
            ['border-radius' => $formRadius]
        );
        if ($formRadius !== null) {
            // Preserve the joined corners of native input groups, including login
            // and password controls. Do not change their DOM or event handlers.
            $cpUiEmit(
                $cpUiBase . ' .input-group > :is(.form-control,.form-select,.input-group-text):first-child:not(:'
                    . 'only-child)',
                [
                    'border-start-end-radius' => '0', 'border-end-end-radius' => '0',
                ]
            );
            $cpUiEmit(
                $cpUiBase . ' .input-group > :is(.form-control,.form-select,.input-group-text):not(:first-child)',
                [
                    'border-start-start-radius' => '0', 'border-end-start-radius' => '0',
                ]
            );
            $cpUiEmit(
                $cpUiBase . ' .input-group > :is(.form-control,.form-select,.input-group-text):not(:first-child):'
                    . 'not(:last-child):has(~ :is(.btn,.input-group-text,.form-control,.form-select))',
                [
                    'border-start-end-radius' => '0', 'border-end-end-radius' => '0',
                ]
            );
        }
        $cpUiEmit($cpUiBase . ' :is(.form-label,.control-label label,legend,.form-check-label):not(.invalid)', [
            'color' => $cpUiGet('form_label', $cpUiText),
            'font-weight' => $cpUiGet('form_label_weight'),
        ]);
        $cpUiEmit($cpUiBase . ' .form-control::placeholder', ['color' => $cpUiGet('form_placeholder')]);
        $focusRule = ['border-color' => $formFocus];
        if ($formRing !== null || $cpUiGet('form_focus_width') !== null) {
            $focusRule['box-shadow'] = '0 0 0 ' . ($cpUiGet('form_focus_width') ?? '3px')
                . ' color-mix(in srgb,' . ($formRing ?? 'currentColor') . ' 34%,transparent)';
        }
        $cpUiEmit($fields . ':not(.invalid,.is-invalid,.valid,.is-valid):focus', $focusRule);
        $cpUiEmit($fields . ':is(:disabled,[readonly])', [
            'background-color' => $cpUiGet('form_disabled_bg', $cpUiTint($cpUiText, $cpUiSurface, 7)),
            'color' => $cpUiGet('form_disabled_fg', $cpUiText),
        ]);
        $cpUiEmit($cpUiBase . ' .input-group-text', [
            'background-color' => $cpUiGet('form_group_bg', $cpUiTint($cpUiAccent, $cpUiSurface, 9)),
            'color' => $cpUiGet('form_group_fg', $cpUiText),
            'border-color' => $formBorder,
            'border-width' => $cpUiGet('form_border_width'),
        ]);
        $cpUiEmit($cpUiBase . ' .form-check-input:not(.invalid,.is-invalid)', [
            'border-color' => $cpUiGet('form_check_border', $cpUiAccent),
        ]);
        $checked = $cpUiGet('form_check_bg', $cpUiAccent);
        $cpUiEmit($cpUiBase . ' .form-check-input:is(:checked,:indeterminate)', [
            'background-color' => $checked, 'border-color' => $checked,
        ]);
        $cpUiEmit($cpUiBase . ' .form-check-input:not(.invalid,.is-invalid):focus', $focusRule);

        // Joomla's Proof-of-Work CAPTCHA uses ALTCHA, not Bootstrap form-check-input.
        // Set only visual variables on its host; do not touch verification or form submission.
        $captcha = 'body.site altcha-widget';
        $checkedContent = null;
        if ($checked !== null) {
            // The chosen hex color may be light or dark. Pick a readable checkmark
            // color for widget versions which expose a success foreground variable.
            $channels = [];
            foreach ([1, 3, 5] as $offset) {
                $srgb = hexdec(substr($checked, $offset, 2)) / 255;
                $channels[] = $srgb <= 0.04045 ? $srgb / 12.92 : (($srgb + 0.055) / 1.055) ** 2.4;
            }
            $luminance = $channels[0] * 0.2126 + $channels[1] * 0.7152 + $channels[2] * 0.0722;
            $checkedContent = $luminance > 0.179 ? '#000000' : '#FFFFFF';
        }
        $cpUiEmit($captcha, [
            '--altcha-color-active' => $checked,
            '--altcha-color-success' => $checked,
            '--altcha-color-success-content' => $checkedContent,
            '--altcha-checkbox-native-accent-color' => $checked,
            '--altcha-checkbox-border-color' => $cpUiGet('form_check_border', $cpUiAccent),
            'accent-color' => $checked,
        ]);
        $cpUiEmit($captcha . ' input[type="checkbox"]', ['accent-color' => $checked]);
        $invalid = $cpUiGet('form_invalid');
        $valid = $cpUiGet('form_valid');
        $cpUiEmit(
            $cpUiBase . ' :is(.form-control,.form-select,.form-check-input):is(.invalid,.is-invalid)',
            ['border-color' => $invalid]
        );
        $cpUiEmit($cpUiBase . ' :is(.invalid-feedback,.form-control-feedback,label.invalid)', ['color' => $invalid]);
        $cpUiEmit(
            $cpUiBase . ' :is(.form-control,.form-select,.form-check-input):is(.valid,.is-valid)',
            ['border-color' => $valid]
        );
        $cpUiEmit($cpUiBase . ' .valid-feedback', ['color' => $valid]);
        $cpUiEmit(
            $cpUiBase . ' :is(.control-group,.mb-3):has(:is(.form-control,.form-select,.form-check-input))',
            ['margin-block' => $cpUiGet('form_gap')]
        );
        $cpUiEmit($cpUiBase . ' textarea.form-control', ['min-height' => $cpUiGet('form_textarea_height')]);

        // Tables (native Joomla/Bootstrap .table only). Preserve table semantics,
        // capacity to scroll within existing responsive wrappers, and cell content.
        $table = $cpUiBase . ' table.table';
        $tableBg = $cpUiGet('table_bg', $cpUiSurface);
        $tableFg = $cpUiGet('table_fg', $cpUiText);
        $tableHeadBg = $cpUiGet('table_head_bg', $cpUiGet('module_title_bg', $cpUiTint($cpUiAccent, $cpUiSurface, 13)));
        $tableHeadFg = $cpUiGet('table_head_fg', $cpUiText);
        $tableBorder = $cpUiGet('table_border', $cpUiBorder);
        $stripeBg = $cpUiGet('table_stripe_bg', $cpUiTint($cpUiAccent, $cpUiSurface, 5));
        $stripeFg = $cpUiGet('table_stripe_fg', $tableFg);
        $hoverBg = $cpUiGet('table_hover_bg', $cpUiTint($cpUiAccent, $cpUiSurface, 11));
        $hoverFg = $cpUiGet('table_hover_fg', $tableFg);
        $cpUiEmit($table, $cpUiVars('table', [
            'bg' => $tableBg, 'color' => $tableFg, 'border-color' => $tableBorder,
            'striped-bg' => $stripeBg, 'striped-color' => $stripeFg, 'hover-bg' => $hoverBg, 'hover-color' => $hoverFg,
        ]) + ['font-size' => $cpUiGet('table_size')]);
        $cpUiEmit($table . ' > :is(thead,tbody,tfoot) > tr > :is(td,th)', [
            'border-color' => $tableBorder, 'border-width' => $cpUiGet('table_border_width'),
            'padding-inline' => $cpUiGet('table_pad_x'), 'padding-block' => $cpUiGet('table_pad_y'),
        ]);
        $cpUiEmit($table . ' > thead > tr > :is(th,td)', [
            'background-color' => $tableHeadBg, 'color' => $tableHeadFg, 'font-weight' => $cpUiGet('table_head_weight'),
        ] + $cpUiVars('table', ['bg' => $tableHeadBg, 'color' => $tableHeadFg]));
        // When requested, extend native striped/hover behavior to all native tables.
        if ($cpUiGet('table_stripe_mode') === 'on') {
            $cpUiEmit($table . ' > tbody > tr:nth-of-type(odd) > *', $cpUiVars('table', [
                'bg-type' => $stripeBg ?? 'var(--table-striped-bg)',
                'color-type' => $stripeFg ?? 'var(--table-striped-color)',
            ]));
        } elseif ($cpUiGet('table_stripe_mode') === 'off') {
            $cpUiEmit($table . '.table-striped > tbody > tr:nth-of-type(odd) > *', $cpUiVars('table', [
                'bg-type' => 'transparent', 'color-type' => $tableFg ?? 'var(--table-color)',
            ]));
        }
        if ($cpUiGet('table_hover_mode') === 'on') {
            $cpUiEmit($table . ' > tbody > tr:hover > *', $cpUiVars('table', [
                'bg-state' => $hoverBg ?? 'var(--table-hover-bg)',
                'color-state' => $hoverFg ?? 'var(--table-hover-color)',
            ]));
        } elseif ($cpUiGet('table_hover_mode') === 'off') {
            $cpUiEmit($table . '.table-hover > tbody > tr:hover > *', $cpUiVars('table', [
                'bg-state' => 'var(--table-bg-type,transparent)',
                'color-state' => 'var(--table-color-type,var(--table-color))',
            ]));
        }

        // Native pagination. Specific link selectors beat the general link palette,
        // and active/disabled states are emitted after hover without changing links.
        $pagination = $cpUiBase . ' .pagination';
        $page = $pagination . ' .page-link';
        $pageFg = $cpUiGet('pagination_fg', $cpUiAccent);
        $pageBg = $cpUiGet('pagination_bg', $cpUiSurface);
        $pageBorder = $cpUiGet('pagination_border', $cpUiBorder);
        $pageHoverFg = $cpUiGet(
            'pagination_hover_fg',
            $cpUiPalette ? ($cpSelected['cp_link_hover'] ?? $cpUiAccent) : null
        );
        $pageHoverBg = $cpUiGet('pagination_hover_bg', $cpUiTint($cpUiAccent, $cpUiSurface, 9));
        $pageActiveBg = $cpUiGet(
            'pagination_active_bg',
            $cpUiPalette ? ($cpSelected['cp_btn_bg'] ?? $cpUiAccent) : null
        );
        $pageActiveFg = $cpUiGet('pagination_active_fg', $cpUiPalette ? ($cpSelected['cp_btn_fg'] ?? '#ffffff') : null);
        $pageDisabledBg = $cpUiGet('pagination_disabled_bg', $cpUiTint($cpUiText, $cpUiSurface, 7));
        $pageDisabledFg = $cpUiGet('pagination_disabled_fg', $cpUiText);
        $cpUiEmit($pagination, $cpUiVars('pagination', [
            'color' => $pageFg, 'bg' => $pageBg, 'border-color' => $pageBorder,
            'hover-color' => $pageHoverFg, 'hover-bg' => $pageHoverBg,
            'active-bg' => $pageActiveBg, 'active-color' => $pageActiveFg, 'active-border-color' => $pageActiveBg,
            'disabled-bg' => $pageDisabledBg, 'disabled-color' => $pageDisabledFg,
            'border-radius' => $cpUiGet('pagination_radius', $cpUiRadius),
            'border-width' => $cpUiGet('pagination_border_width'),
            'padding-x' => $cpUiGet('pagination_pad_x'), 'padding-y' => $cpUiGet('pagination_pad_y'),
            'font-size' => $cpUiGet('pagination_size'),
        ]) + ['gap' => $cpUiGet('pagination_gap')]);
        $cpUiEmit($page, ['color' => $pageFg, 'background-color' => $pageBg, 'border-color' => $pageBorder]);
        $cpUiEmit($page . ':is(:hover,:focus-visible)', ['color' => $pageHoverFg, 'background-color' => $pageHoverBg]);
        $cpUiEmit($pagination . ' .page-item.active > .page-link,' . $page . ':is(.active,[aria-current="page"])', [
            'background-color' => $pageActiveBg, 'color' => $pageActiveFg, 'border-color' => $pageActiveBg,
        ]);
        $cpUiEmit(
            $pagination . ' .page-item.disabled > .page-link,' . $page . ':is(.disabled,[aria-disabled="true"])',
            [
                'background-color' => $pageDisabledBg, 'color' => $pageDisabledFg,
            ]
        );
        $gap = $cpUiGet('pagination_gap');
        if ($gap !== null && (float) $gap > 0) {
            $cpUiEmit($page, ['border-radius' => $cpUiGet('pagination_radius', $cpUiRadius)]);
            $cpUiEmit($pagination . ' .page-item + .page-item .page-link', ['margin-inline-start' => '0']);
        }
        if ($cpUiPalette || $gap !== null || $cpUiGet('pagination_size') !== null) {
            $cpUiEmit($pagination, ['flex-wrap' => 'wrap']);
        }
        $pageFocus = $cpUiGet('pagination_focus', $cpUiAccent);
        if ($pageFocus !== null) {
            $cpUiEmit(
                $page . ':focus-visible',
                ['box-shadow' => '0 0 0 3px color-mix(in srgb,' . $pageFocus . ' 35%,transparent)']
            );
        }

        // Joomla system messages, including script-generated joomla-alert elements
        // and Bootstrap/noscript alerts. Keep success/warning/error hues by default.
        $alert = 'body.site :is(#system-message-container joomla-alert,#system-message-container '
            . '.alert,.site-grid .alert)';
        $cpUiEmit($alert, [
            'border-radius' => $cpUiGet('msg_radius', $cpUiPalette ? ($cpSelected['cp_card_radius'] ?? null) : null),
            'border-width' => $cpUiGet('msg_border_width'),
            'font-size' => $cpUiGet('msg_size'),
            'margin-block-end' => $cpUiGet('msg_gap'),
        ]);
        $cpUiEmit(
            'body.site :is(#system-message-container .alert,.site-grid .alert,'
                . '#system-message-container joomla-alert .alert-wrapper)',
            ['padding' => $cpUiGet('msg_padding')]
        );
        foreach (['success', 'info', 'warning', 'danger'] as $type) {
            $selector = 'body.site :is(#system-message-container joomla-alert[type="' . $type . '"]'
                . ',#system-message-container .alert-' . $type . ',.site-grid .alert-' . $type . ')';
            $bg = $cpUiGet('msg_' . $type . '_bg');
            $fg = $cpUiGet('msg_' . $type . '_fg');
            $border = $cpUiGet('msg_' . $type . '_border');
            $cpUiEmit($selector, ['background-color' => $bg, 'color' => $fg, 'border-color' => $border]
                + $cpUiVars('alert', ['bg' => $bg, 'color' => $fg, 'border-color' => $border]));
            $cpUiEmit($selector . ' :is(.alert-heading,.alert-wrapper,.alert-message)', ['color' => $fg]);
            $cpUiEmit($selector . ' .alert-link', ['color' => $fg]);
        }
        return $cpUiCss;
    }
}
