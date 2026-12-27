<?php

namespace urgesta\adslots\services;

/** Small checks with no database, so they can be tested alone. */
class Rules
{
    /** A slot name is lower case letters, digits and hyphens, 1 to 64 characters. */
    public static function validSlot(string $slot): bool
    {
        return preg_match('/^[a-z0-9][a-z0-9-]{0,63}$/', $slot) === 1;
    }

    /**
     * A destination is an http or https address, or a path on this site that starts with one slash.
     * Anything else (javascript:, data:, //host, backslashes, control characters) is refused.
     */
    public static function validDestination(string $url): bool
    {
        $url = trim($url);
        if ($url === '' || strlen($url) > 2000 || preg_match('/[\x00-\x20\\\\]/', $url) === 1) {
            return false;
        }
        if ($url[0] === '/') {
            return !str_starts_with($url, '//');
        }
        $parts = parse_url($url);

        return is_array($parts)
            && in_array(strtolower($parts['scheme'] ?? ''), ['http', 'https'], true)
            && !empty($parts['host']);
    }

    /** Dates arrive as Y-m-d (or empty). Returns the same string or null. */
    public static function dateOrNull(mixed $value): ?string
    {
        if (!is_string($value)) {
            return null;
        }
        $value = trim($value);
        if ($value === '') {
            return null;
        }
        $d = \DateTimeImmutable::createFromFormat('!Y-m-d', $value);

        return ($d && $d->format('Y-m-d') === $value) ? $value : null;
    }

    /**
     * Raw HTML runs on the public page, so only an admin may write it. A user who is
     * not an admin may still edit the other fields of an HTML ad that already exists,
     * and the HTML they cannot edit is kept as it was.
     */
    public static function mayEditAs(bool $isAdmin, string $type, ?array $existing): bool
    {
        if ($type !== 'html' || $isAdmin) {
            return true;
        }

        return $existing !== null && ($existing['type'] ?? '') === 'html';
    }

    /**
     * The control panel shows a user only the assets they may view, so a saved ad may use only such an asset.
     * The one exception keeps an ad working when someone edits it: the image already on the ad stays, even if
     * another user with more access chose it.
     */
    public static function mayUseAsset(?int $assetId, bool $canView, ?array $existing): bool
    {
        if ($assetId === null || $canView) {
            return true;
        }

        return $existing !== null && (int)($existing['assetId'] ?? 0) === $assetId;
    }
}
