<?php
namespace Grav\Theme\Tessella;

/**
 * The mosaic: a drawing made from words. The same words always give the same drawing.
 *
 * admin-next/fields/tessella.js draws the same mosaics in the admin. What changes here has to change there.
 */
class Mosaic
{
    /** Each shape fills a square of 100 x 100. 0 is the ground of the tile, 1 and 2 are the colours on it. */
    const SHAPES = [
        // Round.
        'quarter' => '<path class="1" d="M0 0H100A100 100 0 0 1 0 100Z"/>',
        'arcs' => '<path class="1" d="M0 0H100A100 100 0 0 1 0 100Z"/><path class="0" d="M0 0H72A72 72 0 0 1 0 72Z"/><path class="2" d="M0 0H44A44 44 0 0 1 0 44Z"/>',
        'leaf' => '<path class="1" d="M0 0A100 100 0 0 1 100 100A100 100 0 0 1 0 0Z"/>',
        'leaves' => '<path class="1" d="M0 0A50 50 0 0 1 50 50A50 50 0 0 1 0 0ZM100 100A50 50 0 0 1 50 50A50 50 0 0 1 100 100Z"/><path class="2" d="M100 0A50 50 0 0 1 50 50A50 50 0 0 1 100 0ZM0 100A50 50 0 0 1 50 50A50 50 0 0 1 0 100Z"/>',
        'circle' => '<circle class="1" cx="50" cy="50" r="50"/>',
        'eye' => '<circle class="1" cx="50" cy="50" r="50"/><circle class="2" cx="50" cy="50" r="22"/>',
        'half' => '<path class="1" d="M0 0H100A50 50 0 0 1 0 0Z"/>',
        'halves' => '<path class="1" d="M0 0H100A50 50 0 0 1 0 0Z"/><path class="2" d="M0 50H100A50 50 0 0 1 0 50Z"/>',
        'wide' => '<path class="1" d="M0 100V50A50 50 0 0 1 100 50V100Z"/><path class="2" d="M28 100V60A22 22 0 0 1 72 60V100Z"/>',
        'scales' => '<circle class="1" cx="50" cy="50" r="50"/><path class="0" d="M14 50A36 36 0 0 1 86 50Z"/><path class="2" d="M28 50A22 22 0 0 1 72 50Z"/>',
        'waves' => '<path class="1" d="M0 25Q25 0 50 25T100 25V50Q75 75 50 50T0 50Z"/><path class="2" d="M0 75Q25 50 50 75T100 75V100H0Z"/>',
        'dots' => '<g class="1"><circle cx="25" cy="25" r="13"/><circle cx="75" cy="75" r="13"/></g><g class="2"><circle cx="75" cy="25" r="13"/><circle cx="25" cy="75" r="13"/></g>',
        'sun' => '<path class="1" d="M0 0L38 8L24 24L8 38ZM100 0L92 38L76 24L62 8ZM100 100L62 92L76 76L92 62ZM0 100L8 62L24 76L38 92Z"/><circle class="1" cx="50" cy="50" r="33"/><circle class="2" cx="50" cy="50" r="17"/>',
        'lemon' => '<path class="1" d="M8 8Q30 4 52 14A44 44 0 0 1 86 48Q96 70 92 92Q70 96 48 86A44 44 0 0 1 14 52Q4 30 8 8Z"/><path class="2" d="M100 0A48 48 0 0 1 62 38A48 48 0 0 1 100 0Z"/>',
        // Straight.
        'corner' => '<path class="1" d="M0 0H100L0 100Z"/>',
        'kite' => '<path class="1" d="M0 0H100L50 50ZM0 100H100L50 50Z"/>',
        'diamond' => '<path class="1" d="M50 0L100 50L50 100L0 50Z"/><path class="2" d="M50 27L73 50L50 73L27 50Z"/>',
        'star' => '<path class="1" d="M50 0L64.6 14.6H85.4V35.4L100 50L85.4 64.6V85.4H64.6L50 100L35.4 85.4H14.6V64.6L0 50L14.6 35.4V14.6H35.4Z"/><path class="2" d="M50 26L67 33L74 50L67 67L50 74L33 67L26 50L33 33Z"/>',
        'cross' => '<path class="1" d="M50 0L65 35L100 50L65 65L50 100L35 65L0 50L35 35Z"/><path class="2" d="M0 0H24L0 24ZM100 0V24L76 0ZM100 100H76L100 76ZM0 100V76L24 100Z"/>',
        'squares' => '<path class="1" d="M12 12H88V88H12Z"/><path class="0" d="M26 26H74V74H26Z"/><path class="2" d="M39 39H61V61H39Z"/>',
        'check' => '<path class="1" d="M0 0H50V100H100V50H0Z"/>',
        'grid' => '<path class="1" d="M0 0H25V25H0ZM50 0H75V25H50ZM25 25H50V50H25ZM75 25H100V50H75ZM0 50H25V75H0ZM50 50H75V75H50ZM25 75H50V100H25ZM75 75H100V100H75Z"/>',
        'bars' => '<path class="1" d="M0 0H20V100H0ZM40 0H60V100H40ZM80 0H100V100H80Z"/>',
        'half-bar' => '<path class="1" d="M0 0H50V100H0Z"/>',
        'steps' => '<path class="1" d="M0 100V0H25V25H50V50H75V75H100V100Z"/><path class="2" d="M0 100V50H25V75H50V100Z"/>',
        'zigzag' => '<path class="1" d="M0 30L25 5L50 30L75 5L100 30V55L75 30L50 55L25 30L0 55Z"/><path class="2" d="M0 80L25 55L50 80L75 55L100 80V100H0Z"/>',
        'peaks' => '<path class="1" d="M0 100L62 12L100 66V100Z"/><path class="2" d="M0 100L30 57L60 100Z"/>',
        'beam' => '<path class="1" d="M0 0H40L100 60V100H60L0 40Z"/>',
        'beams' => '<path class="1" d="M0 0H25L100 75V100H75L0 25Z"/><path class="2" d="M50 0H75L100 25V50ZM0 50L50 100H25L0 75Z"/>',
        'chips' => '<path class="1" d="M12 18L38 8L46 30L22 40ZM62 60L90 54L84 84L66 88Z"/><path class="2" d="M60 14L84 20L78 40L58 34ZM16 62L34 56L44 78L20 88Z"/>',
        'squiggle' => '<path class="1" d="M0 38Q12.500 14 25 38T50 38T75 38T100 38V62Q87.500 86 75 62T50 62T25 62T0 62Z"/>'
    ];

    /** Which shapes a look uses */
    const SETS = [
        'lisbon' => ['quarter', 'quarter', 'arcs', 'leaf', 'leaves', 'eye', 'halves'],
        'marrakesh' => ['star', 'star', 'cross', 'diamond', 'kite', 'corner'],
        'vienna' => ['squares', 'squares', 'check', 'grid', 'bars', 'half-bar'],
        'kyoto' => ['scales', 'scales', 'waves', 'circle', 'leaf', 'half'],
        'palermo' => ['lemon', 'lemon', 'leaves', 'sun', 'quarter', 'circle'],
        'oaxaca' => ['steps', 'steps', 'zigzag', 'sun', 'diamond', 'corner'],
        'copenhagen' => ['half', 'quarter', 'wide', 'circle', 'half-bar'],
        'miami' => ['chips', 'squiggle', 'dots', 'half', 'quarter', 'zigzag'],
        'reykjavik' => ['peaks', 'peaks', 'beams', 'beam', 'corner', 'circle'],
        'zurich' => ['quarter', 'circle', 'bars', 'beam', 'half', 'half-bar']
    ];

    /**
     * @param string $words What the drawing is made from
     * @param array $options set: name of the set of tiles, seed: another number gives other drawings,
     *   cols, rows, large: number of tiles, tones: number of colours, moves: tiles can turn,
     *   fit: preserveAspectRatio, colors: fixed colours instead of the ones of the page
     * @return string SVG
     */
    public static function draw(string $words, array $options = []): string
    {
        $options += [
            'set' => 'lisbon', 'seed' => 0, 'cols' => 4, 'rows' => 4, 'large' => 2, 'tones' => 5,
            'moves' => false, 'fit' => 'xMidYMid slice', 'colors' => []
        ];
        $name = isset(self::SETS[$options['set']]) ? $options['set'] : 'lisbon';
        $set = self::SETS[$name];
        $cols = max(1, (int)$options['cols']);
        $rows = max(1, (int)$options['rows']);
        $state = crc32($name . '|' . (int)$options['seed'] . '|' . $words);

        // Warm up, so that similar words are far apart
        for ($i = 0; $i < 5; $i++) {
            self::next($state, 2);
        }

        // a = text, b = soft background, 1 to 4 = the colours of the site. One of the four leads.
        $accents = ['1', '2', '3', '4'];
        $lead = array_splice($accents, self::next($state, 4), 1);
        $second = array_splice($accents, self::next($state, 3), 1);
        $tones = [$lead[0], $second[0], 'b', 'a', $accents[0], $accents[1]];
        $tones = array_slice($tones, 0, max(3, min(6, (int)$options['tones'])));

        // The big tiles first, then the small ones around them
        $taken = [];
        $placed = [];
        $left = (int)$options['large'];
        for ($tries = 40; $left > 0 && $tries > 0 && $cols > 1 && $rows > 1; $tries--) {
            $x = self::next($state, $cols - 1);
            $y = self::next($state, $rows - 1);
            $cells = [[$x, $y], [$x + 1, $y], [$x, $y + 1], [$x + 1, $y + 1]];
            foreach ($cells as $cell) {
                if (isset($taken[$cell[0]][$cell[1]])) {
                    continue 2;
                }
            }
            foreach ($cells as $cell) {
                $taken[$cell[0]][$cell[1]] = true;
            }
            $placed[] = [$x, $y, 2];
            $left--;
        }
        for ($y = 0; $y < $rows; $y++) {
            for ($x = 0; $x < $cols; $x++) {
                if (!isset($taken[$x][$y])) {
                    $placed[] = [$x, $y, 1];
                }
            }
        }

        $out = '';
        $last = '';
        foreach ($placed as $tile) {
            list($x, $y, $size) = $tile;
            // The leading colour is the ground of about every second tile
            $ground = self::next($state, 100) < 45 ? $tones[0] : $tones[self::next($state, count($tones))];
            $rest = array_values(array_diff($tones, [$ground]));
            $first = $rest[self::next($state, count($rest))];
            $rest = array_values(array_diff($rest, [$first]));
            $other = $rest[self::next($state, count($rest))];
            $shape = $set[self::next($state, count($set))];
            if ($shape === $last) {
                $shape = $set[self::next($state, count($set))];
            }
            $last = $shape;
            $turns = self::next($state, 4);

            $fill = static function ($tone) use ($options) {
                return isset($options['colors'][$tone]) ? 'fill="' . $options['colors'][$tone] . '"' : 'class="m' . $tone . '"';
            };
            // Sharp edges, so that no line shows between two tiles
            $art = '<path ' . $fill($ground) . ' shape-rendering="crispEdges" d="M0 0H100V100H0Z"/>'
                . str_replace(['class="0"', 'class="1"', 'class="2"'], [$fill($ground), $fill($first), $fill($other)], self::SHAPES[$shape]);
            $place = 'translate(' . $x * 100 . ' ' . $y * 100 . ')' . ($size > 1 ? ' scale(2)' : '');

            if ($options['moves']) {
                $out .= '<g transform="' . $place . '"><g class="t" style="--r:' . $turns . ';--d:' . ($x + $y) . '">' . $art . '</g></g>';
            } else {
                $out .= '<g transform="' . $place . ($turns ? ' rotate(' . $turns * 90 . ' 50 50)' : '') . '">' . $art . '</g>';
            }
        }

        return '<svg xmlns="http://www.w3.org/2000/svg" class="mosaic" viewBox="0 0 ' . $cols * 100 . ' ' . $rows * 100
            . '" preserveAspectRatio="' . $options['fit'] . '" aria-hidden="true" focusable="false">' . $out . '</svg>';
    }

    /** The next number of a repeatable row of numbers, smaller than $max */
    private static function next(int &$state, int $max): int
    {
        $state = ($state * 1664525 + 1013904223) & 0xffffffff;

        return ($state >> 12) % max(1, $max);
    }
}
