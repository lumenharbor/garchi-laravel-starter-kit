<?php

namespace App\Helper;

class SafeUrl
{
    private const ALLOWED_SCHEMES = ['http', 'https', 'mailto', 'tel'];

    /**
     * Link addresses come from the CMS. Relative addresses and the schemes above
     * are allowed. Anything else, such as "javascript:", becomes "#".
     */
    public static function clean(?string $url): string
    {
        // Browsers ignore spaces and control characters here, so "java\nscript:" still runs.
        $compact = preg_replace('/[\x00-\x20]/', '', (string) $url);

        if ($compact === '') {
            return '#';
        }

        if (preg_match('~^([^/?#:]*):~', $compact, $match)
            && ! in_array(strtolower($match[1]), self::ALLOWED_SCHEMES, true)) {
            return '#';
        }

        return (string) $url;
    }
}
