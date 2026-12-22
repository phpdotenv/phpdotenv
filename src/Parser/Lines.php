<?php

declare(strict_types=1);

namespace Dotenv\Parser;

use Dotenv\Util\Regex;

final class Lines
{
    /**
     * This class is a singleton.
     *
     * @codeCoverageIgnore
     *
     * @return void
     */
    private function __construct()
    {
        //
    }

    /**
     * Process the array of lines of environment variables.
     *
     * This will produce an array of raw entries, one per variable.
     *
     * @param string[] $lines
     *
     * @return string[]
     */
    public static function process(array $lines)
    {
        $output = [];
        $multiline = false;
        $multilineBuffer = [];

        foreach ($lines as $line) {
            $startsOnCurrentLine = $multiline ? false : self::looksLikeMultilineStart($line);

            if ($startsOnCurrentLine) {
                $multiline = true;
            }

            if ($multiline) {
                $multilineBuffer[] = $line;

                if (self::looksLikeMultilineStop($line, $startsOnCurrentLine)) {
                    $multiline = false;
                    $line = \implode("\n", $multilineBuffer);
                    $multilineBuffer = [];
                }
            }

            if (!$multiline && !self::isCommentOrWhitespace($line)) {
                $output[] = $line;
            }
        }

        // Emit an unterminated multiline value so the parser reports the missing quote.
        if ($multiline) {
            $output[] = \implode("\n", $multilineBuffer);
        }

        return $output;
    }

    /**
     * Determine if the given line can be the start of a multiline variable.
     *
     * @param string $line
     *
     * @return bool
     */
    private static function looksLikeMultilineStart(string $line)
    {
        $pos = \strpos($line, '=');

        if ($pos === false) {
            return false;
        }

        // Match the first assignment and skip the whitespace trimmed by EntryParser.
        $start = $pos + 1;
        $start += \strspn($line, " \n\r\t\0\x0B", $start);

        if (!isset($line[$start]) || $line[$start] !== '"') {
            return false;
        }

        $hash = \strpos($line, '#');

        if ($hash !== false && $hash < $pos) {
            return false;
        }

        return self::looksLikeMultilineStop($line, true) === false;
    }

    /**
     * Determine if the given line can be the start of a multiline variable.
     *
     * @param string $line
     * @param bool   $started
     *
     * @return bool
     */
    private static function looksLikeMultilineStop(string $line, bool $started)
    {
        return Regex::occurrences('/(?<!\\\\)"/', \str_replace('\\\\', '', $line))->map(static function (int $count) use ($started) {
            return $started ? $count > 1 : $count >= 1;
        })->success()->getOrElse(false);
    }

    /**
     * Determine if the line in the file is a comment or whitespace.
     *
     * @param string $line
     *
     * @return bool
     */
    private static function isCommentOrWhitespace(string $line)
    {
        $line = \trim($line, " \n\r\t\0\x0B");

        return $line === '' || (isset($line[0]) && $line[0] === '#');
    }
}
