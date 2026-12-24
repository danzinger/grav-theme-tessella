<?php
namespace Grav\Theme\Tessella;

/**
 * Colours that stay readable, whatever colours somebody picks.
 */
class Palette
{
    /** @return int[]|null Red, green and blue, null for anything but a hex colour */
    private static function rgb(string $color)
    {
        if (!preg_match('/^#([0-9a-f]{3}|[0-9a-f]{6})$/i', $color, $match)) {
            return null;
        }
        $hex = strlen($match[1]) === 3 ? preg_replace('/(.)/', '$1$1', $match[1]) : $match[1];

        return array_map('hexdec', str_split($hex, 2));
    }

    /** A hex colour without transparency, or null */
    public static function hex($color)
    {
        $color = trim((string)$color);
        if (preg_match('/^rgba?\(\s*(\d+)[\s,]+(\d+)[\s,]+(\d+)/i', $color, $match)) {
            return sprintf('#%02x%02x%02x', min(255, $match[1]), min(255, $match[2]), min(255, $match[3]));
        }
        if (preg_match('/^#([0-9a-f]{6})[0-9a-f]{2}$/i', $color, $match)) {
            return '#' . $match[1];
        }

        return self::rgb($color) ? $color : null;
    }

    /** How bright a colour looks, from 0 to 1 (WCAG) */
    public static function luminance(string $color): float
    {
        $sum = 0;
        foreach (self::rgb($color) ?: [128, 128, 128] as $i => $value) {
            $value /= 255;
            $sum += [0.2126, 0.7152, 0.0722][$i] * ($value <= 0.04045 ? $value / 12.92 : (($value + 0.055) / 1.055) ** 2.4);
        }

        return $sum;
    }

    /** The contrast of two colours, from 1 to 21 (WCAG) */
    public static function contrast(string $one, string $other): float
    {
        $one = self::luminance($one);
        $other = self::luminance($other);

        return (max($one, $other) + 0.05) / (min($one, $other) + 0.05);
    }

    public static function mix(string $one, string $other, float $share): string
    {
        $a = self::rgb($one);
        $b = self::rgb($other);
        if (!$a || !$b) {
            return $one;
        }
        $mixed = array_map(static function ($x, $y) use ($share) {
            return (int)round($x + ($y - $x) * $share);
        }, $a, $b);

        return vsprintf('#%02x%02x%02x', $mixed);
    }

    /** The first of the colours that is readable on a background */
    private static function ink(string $background, array $inks): string
    {
        foreach (array_merge($inks, ['#ffffff', '#000000']) as $ink) {
            if (self::contrast($background, $ink) >= 4.5) {
                return $ink;
            }
        }

        return $inks[0];
    }

    public static function isLight(array $colors): bool
    {
        return self::luminance($colors['base']) > self::luminance($colors['contrast']);
    }

    /** The same colours for the other time of the day: dark for a light look, light for a dark one */
    public static function other(array $colors): array
    {
        $light = self::isLight($colors);
        $ground = $colors['contrast'];
        for ($i = 0; $i < 12; $i++) {
            $now = self::luminance($ground);
            if ($light ? $now <= 0.012 : $now >= 0.88) {
                break;
            }
            $ground = self::mix($ground, $light ? '#000000' : '#ffffff', 0.18);
        }
        $text = self::mix($colors['base'], $light ? '#ffffff' : '#000000', 0.2);

        return [
            'base' => $ground,
            'contrast' => $text,
            'surface' => self::mix($ground, $text, 0.12),
            'muted' => self::mix($ground, $text, 0.68)
        ] + $colors;
    }

    /** The colours as CSS variables, with a readable text colour for each of them */
    public static function css(array $colors): string
    {
        $css = 'color-scheme:' . (self::isLight($colors) ? 'light' : 'dark') . ';';
        foreach (['base', 'contrast', 'surface', 'muted'] as $name) {
            $css .= '--' . $name . ':' . $colors[$name] . ';';
        }
        $link = null;
        foreach (['1', '2', '3', '4'] as $i) {
            $css .= '--color-' . $i . ':' . $colors[$i] . ';--ink-' . $i . ':' . self::ink($colors[$i], [$colors['contrast'], $colors['base']]) . ';';
            // The first colour that can be read is the one for links and buttons
            if (!$link && self::contrast($colors[$i], $colors['base']) >= 4.5) {
                $link = $colors[$i];
            }
        }
        $link = $link ?: $colors['contrast'];

        return $css . '--link:' . $link . ';--link-ink:' . self::ink($link, [$colors['base'], $colors['contrast']]) . ';';
    }
}
