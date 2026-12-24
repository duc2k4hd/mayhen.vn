<?php

namespace App\Support;

/**
 * Escape giá trị TEXT theo RFC 5545 (mục 3.3.11).
 */
class IcsText
{
    public static function escape(string $text): string
    {
        return trim(str_replace(
            ['\\', ';', ',', "\r\n", "\n", "\r"],
            ['\\\\', '\;', '\,', '\n', '\n', '\n'],
            $text
        ));
    }
}
