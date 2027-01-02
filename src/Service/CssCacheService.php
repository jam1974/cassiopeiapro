<?php

/** Cassiopeia Pro. GPL-2.0-or-later. */

namespace CassiopeiaPro\Template\Site\Service;

\defined('_JEXEC') or die;

final class CssCacheService
{
    private const RELATIVE = 'media/templates/site/cassiopeia_pro/css/generated';
    private const FILE_PATTERN = '/^user-style-\d+-[a-f0-9]{64}\.css$/D';

    public static function directory(): string
    {
        return JPATH_ROOT . '/' . self::RELATIVE;
    }

    private static function samePath(string $left, string $right): bool
    {
        if (DIRECTORY_SEPARATOR === '\\') {
            return strcasecmp(str_replace('\\', '/', $left), str_replace('\\', '/', $right)) === 0;
        }

        // A backslash is an ordinary filename character on POSIX, not a path separator.
        return $left === $right;
    }

    /**
     * Allow a deployment's media root to be mounted separately, but never
     * follow a redirection beneath that root when publishing generated CSS.
     */
    private static function baseDirectory(): ?string
    {
        clearstatcache(true);
        $media = realpath(JPATH_ROOT . '/media');
        $base = realpath(dirname(self::directory()));

        if (
            $media === false
            || $base === false
            || !is_dir($base)
            || is_link(dirname(self::directory()))
            || !self::samePath($base, $media . '/templates/site/cassiopeia_pro/css')
        ) {
            return null;
        }

        return $base;
    }

    private static function resolvedDirectory(string $base): ?string
    {
        clearstatcache(true);
        $directory = self::directory();
        $resolved = realpath($directory);

        if (
            $resolved === false
            || is_link($directory)
            || !is_dir($resolved)
            || !self::samePath($resolved, $base . '/generated')
        ) {
            return null;
        }

        return $resolved;
    }

    private static function matches(string $file, string $content, string $hash): bool
    {
        clearstatcache(true, $file);

        return !is_link($file)
            && is_file($file)
            && @filesize($file) === strlen($content)
            && @hash_file('sha256', $file) === $hash;
    }

    public static function inspect(): array
    {
        $directory = self::directory();
        $base = self::baseDirectory();
        $resolved = $base === null ? null : self::resolvedDirectory($base);
        $stats = [
            'exists' => is_dir($directory),
            'writable' => false,
            'count' => 0,
            'size' => 0,
            'temp' => 0,
            'available' => false,
            'older' => 0,
            'pathSafe' => $base !== null && ($resolved !== null || (!file_exists($directory) && !is_link($directory))),
            'userCss' => is_file(JPATH_ROOT . '/media/templates/site/cassiopeia_pro/css/user.css'),
            'version' => '1.0.0-rc.3',
        ];

        if ($resolved !== null) {
            $stats['writable'] = is_writable($resolved);

            try {
                foreach (new \FilesystemIterator($resolved, \FilesystemIterator::SKIP_DOTS) as $entry) {
                    if ($entry->isLink() || !$entry->isFile()) {
                        continue;
                    }

                    if (preg_match(self::FILE_PATTERN, $entry->getFilename())) {
                        $stats['count']++;
                        $stats['size'] += $entry->getSize();

                        if ($entry->getMTime() < time() - 30 * 86400) {
                            $stats['older']++;
                        }
                    } elseif (preg_match('/^\.cp-[a-f0-9]{32}\.tmp$/D', $entry->getFilename())) {
                        $stats['temp']++;
                    }
                }

                $stats['available'] = true;
            } catch (\RuntimeException $exception) {
                // Report unavailable, rather than failing the template style form.
            }
        }

        return $stats;
    }

    public static function publish(string $css, int $cpStyleId, string &$cpCssError): ?string
    {
        $cpCssError = '';
        $base = self::baseDirectory();

        if ($base === null || $cpStyleId < 0) {
            $cpCssError = 'CP-CSS-02';

            return null;
        }

        $directory = self::directory();

        // Never create a directory outside an already verified template CSS directory.
        if (!is_dir($directory) && !is_link($directory) && !file_exists($directory)) {
            @mkdir($directory, 0755);
        }

        $resolved = self::resolvedDirectory($base);

        if ($resolved === null) {
            $cpCssError = 'CP-CSS-01';

            return null;
        }

        $content = '/* Cassiopeia Pro – generated from template style ' . $cpStyleId
            . ". Do not edit; use user.css for custom rules. */\n" . $css . "\n";
        $hash = hash('sha256', $content);
        $filename = 'user-style-' . $cpStyleId . '-' . $hash . '.css';
        $target = $resolved . DIRECTORY_SEPARATOR . $filename;
        $relative = self::RELATIVE . '/' . $filename;
        clearstatcache(true, $target);

        if (is_link($target) || (file_exists($target) && !is_file($target))) {
            $cpCssError = 'CP-CSS-03';

            return null;
        }

        if (self::matches($target, $content, $hash)) {
            return $relative;
        }

        if (!is_writable($resolved)) {
            $cpCssError = 'CP-CSS-04';

            return null;
        }

        try {
            $temp = $resolved . DIRECTORY_SEPARATOR . '.cp-' . bin2hex(random_bytes(16)) . '.tmp';
        } catch (\Throwable $exception) {
            $cpCssError = 'CP-CSS-05';

            return null;
        }

        $handle = @fopen($temp, 'xb');

        if ($handle === false) {
            $cpCssError = 'CP-CSS-06';

            return null;
        }

        try {
            try {
                $written = @fwrite($handle, $content);
                $flushed = @fflush($handle);
            } finally {
                @fclose($handle);
            }

            if ($written !== strlen($content) || !$flushed || !self::matches($temp, $content, $hash)) {
                $cpCssError = 'CP-CSS-07';

                return null;
            }

            // Recheck the directory and target immediately before publishing.
            $currentBase = self::baseDirectory();
            $current = $currentBase === null ? null : self::resolvedDirectory($currentBase);
            clearstatcache(true, $target);

            if (
                $current === null
                || !self::samePath($current, $resolved)
                || is_link($target)
                || (file_exists($target) && !is_file($target))
            ) {
                $cpCssError = 'CP-CSS-03';

                return null;
            }

            if (self::matches($target, $content, $hash)) {
                return $relative;
            }

            @chmod($temp, 0644);

            if (@rename($temp, $target) && self::matches($target, $content, $hash)) {
                return $relative;
            }

            // A concurrent request may have published the same immutable stylesheet.
            if (self::matches($target, $content, $hash)) {
                return $relative;
            }

            $cpCssError = 'CP-CSS-08';

            return null;
        } finally {
            // Do not clean up through a redirected directory. No other files are removed.
            $cleanupBase = self::baseDirectory();
            $cleanup = $cleanupBase === null ? null : self::resolvedDirectory($cleanupBase);
            clearstatcache(true, $temp);

            if ($cleanup !== null && self::samePath($cleanup, $resolved) && !is_link($temp) && is_file($temp)) {
                @unlink($temp);
            }
        }
    }
}
