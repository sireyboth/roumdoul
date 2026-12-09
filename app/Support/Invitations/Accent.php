<?php

namespace App\Support\Invitations;

/**
 * The invitation's accent colour. One place decides what the colour is, so every template (and the editor's
 * live preview) gets the same three CSS variables on its root:
 *
 *   --accent           the customer's colour, or the template's own default when none (or an invalid one) is saved
 *   --accent-soft      a light tint of it, for backgrounds and borders
 *   --accent-contrast  white or near-black, whichever reads better on --accent (text on accent buttons)
 *
 * A saved value counts only when it is exactly `#rrggbb`; anything else is ignored.
 */
class Accent
{
    public const PATTERN = '/^#[0-9a-fA-F]{6}$/';

    /** The colour to use: the saved one if it is a valid 6-digit hex, else the template's default (lowercase). */
    public static function resolve(mixed $saved, string $default): string
    {
        return strtolower(is_string($saved) && preg_match(self::PATTERN, $saved) ? $saved : $default);
    }

    /** `#ffffff` or `#1c1412`: the text colour with the better contrast on $hex (WCAG relative luminance). */
    public static function contrast(string $hex): string
    {
        [$r, $g, $b] = array_map(function (int $channel) {
            $c = $channel / 255;

            return $c <= 0.03928 ? $c / 12.92 : (($c + 0.055) / 1.055) ** 2.4;
        }, self::rgb($hex));
        $luminance = 0.2126 * $r + 0.7152 * $g + 0.0722 * $b;

        // white text wins when the accent is darker than this midpoint between white and near-black
        return $luminance > 0.36 ? '#1c1412' : '#ffffff';
    }

    /** The three variables as a `style` fragment: «--accent:#d0668c;--accent-soft:…;--accent-contrast:#fff;». */
    public static function style(mixed $saved, string $default): string
    {
        $accent = self::resolve($saved, $default);

        return '--accent:'.$accent.';--accent-soft:color-mix(in srgb, '.$accent.' 18%, #fff);--accent-contrast:'.self::contrast($accent).';';
    }

    /**
     * The `style` fragment for one template's root: the three variables, plus — only when the customer chose a
     * colour other than the template's own — every tint/shade of the accent that the template's CSS, JS and
     * SVG use (`--ac-f6e2a6` …, listed in AccentFamilies). With the template's own colour nothing extra is
     * emitted: each use carries its original hex as the CSS fallback, so the template looks exactly as before.
     *
     * @param  string  $template  the key in AccentFamilies::ALL
     * @param  mixed  $saved  the invitation's accent_color (or an already-resolved colour)
     */
    public static function forTemplate(string $template, mixed $saved): string
    {
        $entry = AccentFamilies::ALL[$template];
        $accent = self::resolve($saved, $entry['default']);
        $style = self::style($accent, $entry['default']);

        if ($accent !== strtolower($entry['default'])) {
            // the text colour on accent-filled buttons: only for a chosen colour (the CSS keeps its own as the fallback)
            $style .= '--ac-on:'.self::contrast($accent).';';
            foreach ($entry['tints'] as $tint) {
                $style .= '--ac-'.ltrim($tint, '#').':'.self::shift($tint, $accent, $entry['default']).';';
            }
        }

        return $style;
    }

    /**
     * Moves a colour that belongs to the accent's family the way the accent moved: the same change of hue,
     * the same relative change of saturation and the same change of lightness as default → accent.
     * (With accent == default it is the colour itself.)
     */
    public static function shift(string $tint, string $accent, string $default): string
    {
        if (strtolower($accent) === strtolower($default)) {
            return strtolower($tint);
        }
        if (strtolower($tint) === strtolower($default)) {
            return strtolower($accent); // the accent itself, exactly
        }
        [$th, $ts, $tl] = self::hsl($tint);
        [$ah, $as, $al] = self::hsl($accent);
        [$dh, $ds, $dl] = self::hsl($default);

        $h = fmod($th + ($ah - $dh) + 720, 360);
        $s = $ds > 0.05 ? min(1, max(0, $ts * ($as / $ds))) : $as;
        $l = min(0.97, max(0.03, $tl + ($al - $dl)));

        return self::fromHsl($h, $s, $l);
    }

    /** @return array{0:float,1:float,2:float} hue 0–360, saturation 0–1, lightness 0–1 */
    private static function hsl(string $hex): array
    {
        [$r, $g, $b] = array_map(fn ($c) => $c / 255, self::rgb($hex));
        $max = max($r, $g, $b);
        $min = min($r, $g, $b);
        $l = ($max + $min) / 2;
        if ($max === $min) {
            return [0.0, 0.0, $l];
        }
        $d = $max - $min;
        $s = $l > 0.5 ? $d / (2 - $max - $min) : $d / ($max + $min);
        $h = match ($max) {
            $r => ($g - $b) / $d + ($g < $b ? 6 : 0),
            $g => ($b - $r) / $d + 2,
            default => ($r - $g) / $d + 4,
        };

        return [$h * 60, $s, $l];
    }

    private static function fromHsl(float $h, float $s, float $l): string
    {
        $c = (1 - abs(2 * $l - 1)) * $s;
        $x = $c * (1 - abs(fmod($h / 60, 2) - 1));
        $m = $l - $c / 2;
        [$r, $g, $b] = match (true) {
            $h < 60 => [$c, $x, 0],
            $h < 120 => [$x, $c, 0],
            $h < 180 => [0, $c, $x],
            $h < 240 => [0, $x, $c],
            $h < 300 => [$x, 0, $c],
            default => [$c, 0, $x],
        };

        return sprintf('#%02x%02x%02x', round(($r + $m) * 255), round(($g + $m) * 255), round(($b + $m) * 255));
    }

    /** @return array{0:int,1:int,2:int} */
    private static function rgb(string $hex): array
    {
        $hex = ltrim($hex, '#');

        return [hexdec(substr($hex, 0, 2)), hexdec(substr($hex, 2, 2)), hexdec(substr($hex, 4, 2))];
    }
}
