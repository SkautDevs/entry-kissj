<?php

declare(strict_types=1);

namespace EntryKissj\Application;

// Loads the git-ignored sign-people.txt (one full name per line) and matches participants
// against it. Matching is case-insensitive, whitespace-tolerant and name-order-agnostic
// ("Nováková Jana" == "Jana Nováková"); diacritics stay significant. Missing file = empty list.
class SignList
{
    /** @var array<string,string> normalized key => original line (whitespace-collapsed) */
    private array $names = [];

    /** @var array<string,bool> normalized keys already matched to a participant */
    private array $matched = [];

    public function __construct(string $path)
    {
        if (is_file($path) === false) {
            return;
        }
        $lines = file($path, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
        if ($lines === false) {
            return;
        }
        foreach ($lines as $line) {
            // trim also eats the \r of CRLF files; BOM needs explicit stripping
            $line = trim(str_replace("\u{FEFF}", '', $line));
            if ($line === '') {
                continue;
            }
            $this->names[self::normalizeName($line)] = preg_replace('/\s+/u', ' ', $line) ?? $line;
        }
    }

    public function isListed(string $firstname, string $lastname): bool
    {
        $key = self::normalizeName($firstname . ' ' . $lastname);
        if (array_key_exists($key, $this->names) === false) {
            return false;
        }
        $this->matched[$key] = true;

        return true;
    }

    /**
     * Names from the file that no participant matched so far - typos and cancelled registrations.
     *
     * @return list<string>
     */
    public function getUnmatchedNames(): array
    {
        $unmatched = [];
        foreach ($this->names as $key => $original) {
            if (isset($this->matched[$key]) === false) {
                $unmatched[] = $original;
            }
        }

        return $unmatched;
    }

    /**
     * @return list<string>
     */
    public function getNormalizedNames(): array
    {
        return array_keys($this->names);
    }

    // sorted-token key makes any word order equal; scanQr.js normalizes the same way
    public static function normalizeName(string $name): string
    {
        $tokens = preg_split('/\s+/u', mb_strtolower(trim($name))) ?: [];
        sort($tokens, SORT_STRING);

        return implode(' ', $tokens);
    }
}
