<?php

namespace App\Support;

class Linkify
{
    public static function html(?string $text): string
    {
        $text = trim((string) $text);

        if ($text === '') {
            return '—';
        }

        $parts = preg_split('#(https?://[^\s<]+)#i', $text, -1, PREG_SPLIT_DELIM_CAPTURE) ?: [];
        $html = '';

        foreach ($parts as $part) {
            if (!preg_match('#^https?://#i', $part)) {
                $html .= e($part);
                continue;
            }

            $url = rtrim($part, '.,);]');
            $tail = substr($part, strlen($url));
            $label = str_contains(strtolower($url), 'drive.google.com') ? 'Open Drive file' : e($url);
            $html .= '<a href="'.e($url).'" target="_blank" rel="noopener noreferrer">'.$label.'</a>'.e($tail);
        }

        return nl2br($html, false);
    }
}
