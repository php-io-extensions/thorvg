<?php

declare(strict_types=1);

it('builds and reads back a path', function (): void {
    $shape = tvg_shape_new();
    tvg_shape_move_to($shape, 0, 0);
    tvg_shape_line_to($shape, 4, 0);
    tvg_shape_cubic_to($shape, 4, 2, 2, 4, 0, 4);
    tvg_shape_close($shape);
    tvg_shape_get_path($shape, $cmds, $cmdCount, $points, $pointCount);

    expect($cmds)->toBe([TVG_PATH_COMMAND_MOVE_TO, TVG_PATH_COMMAND_LINE_TO, TVG_PATH_COMMAND_CUBIC_TO, TVG_PATH_COMMAND_CLOSE])
        ->and($cmdCount)->toBe(4)
        ->and($pointCount)->toBe(5)
        ->and([$points[4]->x, $points[4]->y])->toBe([0.0, 4.0]);
});

it('appends a path from lists and checks the counts', function (): void {
    $shape = tvg_shape_new();
    $cmds = [TVG_PATH_COMMAND_MOVE_TO, TVG_PATH_COMMAND_LINE_TO];
    $points = [new Tvg_Point(1, 2), new Tvg_Point(3, 4)];

    expect(tvg_shape_append_path($shape, $cmds, 2, $points, 2))->toBe(TVG_RESULT_SUCCESS)
        ->and(fn () => tvg_shape_append_path($shape, $cmds, 3, $points, 2))->toThrow(ValueError::class, 'count of 3')
        ->and(fn () => tvg_shape_append_path($shape, [9], 1, $points, 2))->toThrow(ValueError::class, 'TVG_PATH_COMMAND_')
        ->and(fn () => tvg_shape_append_path($shape, $cmds, 2, [1, 2], 2))->toThrow(TypeError::class, 'Tvg_Point');
});

it('strokes with width, colour, cap, join, miter and dash', function (): void {
    $shape = tvg_shape_new();
    tvg_shape_set_stroke_width($shape, 3);
    tvg_shape_set_stroke_color($shape, 10, 20, 30, 40);
    tvg_shape_set_stroke_cap($shape, TVG_STROKE_CAP_ROUND);
    tvg_shape_set_stroke_join($shape, TVG_STROKE_JOIN_BEVEL);
    tvg_shape_set_stroke_miterlimit($shape, 7);
    tvg_shape_set_stroke_dash($shape, [2.0, 1.0], 2, 0.5);
    tvg_shape_get_stroke_width($shape, $width);
    tvg_shape_get_stroke_color($shape, $r, $g, $b, $a);
    tvg_shape_get_stroke_cap($shape, $cap);
    tvg_shape_get_stroke_join($shape, $join);
    tvg_shape_get_stroke_miterlimit($shape, $miter);
    tvg_shape_get_stroke_dash($shape, $dash, $count, $offset);

    expect([$width, $r, $g, $b, $a, $cap, $join, $miter])->toBe([3.0, 10, 20, 30, 40, TVG_STROKE_CAP_ROUND, TVG_STROKE_JOIN_BEVEL, 7.0])
        ->and([$dash, $count, $offset])->toBe([[2.0, 1.0], 2, 0.5])
        ->and(fn () => tvg_shape_set_stroke_dash($shape, [-1.0], 1, 0))->toThrow(ValueError::class, 'non-negative')
        ->and(fn () => tvg_shape_set_stroke_dash($shape, [NAN], 1, 0))->toThrow(ValueError::class)
        ->and(tvg_shape_set_stroke_dash($shape, null, 0, 0))->toBe(TVG_RESULT_SUCCESS);
});

it('fills with a rule and a solid colour', function (): void {
    $shape = tvg_shape_new();
    tvg_shape_set_fill_rule($shape, TVG_FILL_RULE_EVEN_ODD);
    tvg_shape_get_fill_rule($shape, $rule);
    tvg_shape_set_fill_color($shape, 5, 6, 7, 8);
    tvg_shape_get_fill_color($shape, $r, $g, $b, $a);

    expect($rule)->toBe(TVG_FILL_RULE_EVEN_ODD)
        ->and([$r, $g, $b, $a])->toBe([5, 6, 7, 8])
        ->and(fn () => tvg_shape_set_fill_color($shape, 256, 0, 0, 0))->toThrow(ValueError::class);
});

it('refuses a paint that is not a shape', function (): void {
    expect(fn () => tvg_shape_append_rect(tvg_scene_new(), 0, 0, 1, 1, 0, 0, true))->toThrow(TypeError::class, 'must be a shape, a scene given')
        ->and(fn () => tvg_shape_set_fill_color(tvg_text_new(), 0, 0, 0, 0))->toThrow(TypeError::class, 'a text given');
});

it('draws a circle and a trimmed path', function (): void {
    $canvas = tvg_test_canvas($buffer, 16, 16);
    $circle = tvg_shape_new();
    tvg_shape_append_circle($circle, 8, 8, 6, 6, true);
    tvg_shape_set_fill_color($circle, 0, 0, 255, 255);
    tvg_shape_set_trimpath($circle, 0, 1, false);
    tvg_canvas_add($canvas, $circle);
    tvg_test_draw($canvas);

    expect(tvg_test_pixel($buffer, 8, 8, 16))->toBe('0000ffff')
        ->and(tvg_test_pixel($buffer, 0, 0, 16))->toBe('00000000');
});

it('resets a shape', function (): void {
    $shape = tvg_test_rect(0, 0, 1, 1, [1, 1, 1, 1]);
    tvg_shape_reset($shape);
    tvg_shape_get_path($shape, $cmds, $count, $points, $pointCount);

    expect($count)->toBe(0)->and($cmds)->toBe([]);
});

it('refuses NaN and infinite path geometry, on which ThorVG\'s stroker never finishes', function (): void {
    $shape = tvg_shape_new();

    expect(fn () => tvg_shape_append_circle($shape, 5, 5, NAN, 5, true))->toThrow(ValueError::class, 'must be finite')
        ->and(fn () => tvg_shape_move_to($shape, 0, INF))->toThrow(ValueError::class, 'Argument #3')
        ->and(fn () => tvg_shape_cubic_to($shape, 0, 0, 0, 0, -INF, 0))->toThrow(ValueError::class)
        ->and(fn () => tvg_shape_append_rect($shape, 0, 0, NAN, 1, 0, 0, true))->toThrow(ValueError::class)
        ->and(fn () => tvg_shape_append_path($shape, [TVG_PATH_COMMAND_MOVE_TO], 1, [new Tvg_Point(NAN, 0)], 1))->toThrow(ValueError::class, 'finite points')
        ->and(tvg_shape_move_to($shape, 1e30, -1e30))->toBe(TVG_RESULT_SUCCESS);
});

/** [x, y] pairs of a Tvg_Point list, rounded to a thousandth. */
function strokePoints(array $points): array
{
    return array_map(fn (Tvg_Point $p): array => [round($p->x, 3) + 0.0, round($p->y, 3) + 0.0], $points);
}

it('gives the outline of a stroke from ThorVG\'s own stroker, in the shape\'s own coordinates', function (): void {
    $shape = tvg_shape_new();
    tvg_shape_move_to($shape, 10, 10);
    tvg_shape_line_to($shape, 50, 10);
    tvg_shape_set_stroke_width($shape, 8.0);
    tvg_shape_set_stroke_cap($shape, TVG_STROKE_CAP_BUTT);

    expect(tvg_shape_get_stroke_outline($shape, $cmds, $cmdCount, $points, $pointCount))->toBe(TVG_RESULT_SUCCESS)
        ->and($cmds[0])->toBe(TVG_PATH_COMMAND_MOVE_TO)
        ->and(end($cmds))->toBe(TVG_PATH_COMMAND_CLOSE)
        ->and($cmdCount)->toBe(count($cmds))
        ->and($pointCount)->toBe(count($points))
        // a butt-capped band 8 wide: the rectangle (10, 6)–(50, 14)
        ->and(array_values(array_unique(strokePoints($points), SORT_REGULAR)))->toEqualCanonicalizing([[10.0, 14.0], [50.0, 14.0], [50.0, 6.0], [10.0, 6.0]])
        // the path itself is untouched
        ->and(tvg_shape_get_path($shape, $own, $ownCount, $ownPoints, $ownPointCount))->toBe(TVG_RESULT_SUCCESS)
        ->and(strokePoints($ownPoints))->toBe([[10.0, 10.0], [50.0, 10.0]]);
});

it('follows the shape\'s cap and join: square caps reach past the ends, a miter join meets at the corner', function (): void {
    $square = tvg_shape_new();
    tvg_shape_move_to($square, 10, 10);
    tvg_shape_line_to($square, 50, 10);
    tvg_shape_set_stroke_width($square, 8.0);
    tvg_shape_set_stroke_cap($square, TVG_STROKE_CAP_SQUARE);
    tvg_shape_get_stroke_outline($square, $cmds, $count, $points, $pointCount);
    $xs = array_column(strokePoints($points), 0);

    $corner = tvg_shape_new();
    tvg_shape_move_to($corner, 0, 0);
    tvg_shape_line_to($corner, 40, 0);
    tvg_shape_line_to($corner, 40, 40);
    tvg_shape_set_stroke_width($corner, 10.0);
    tvg_shape_set_stroke_cap($corner, TVG_STROKE_CAP_BUTT);
    tvg_shape_set_stroke_join($corner, TVG_STROKE_JOIN_MITER);
    tvg_shape_get_stroke_outline($corner, $c, $n, $cornerPoints, $m);

    expect([min($xs), max($xs)])->toBe([6.0, 54.0])
        ->and(strokePoints($cornerPoints))->toContain([45.0, -5.0]);
});

it('gives an empty outline for a shape with no stroke width', function (): void {
    $shape = tvg_shape_new();
    tvg_shape_move_to($shape, 0, 0);
    tvg_shape_line_to($shape, 5, 5);

    expect(tvg_shape_get_stroke_outline($shape, $cmds, $count, $points, $pointCount))->toBe(TVG_RESULT_SUCCESS)
        ->and([$cmds, $count, $points, $pointCount])->toBe([[], 0, [], 0]);
});

it('refuses a stroke outline for a paint that is not a shape', function (): void {
    expect(fn () => tvg_shape_get_stroke_outline(tvg_scene_new(), $c, $n, $p, $m))->toThrow(TypeError::class);
});

/**
 * The address of $bytes, as memory a canvas holds: the canvas keeps the string, and nothing draws into it.
 * The canvases are kept for the rest of the run.
 */
function tvg_test_address(string $bytes): int
{
    static $kept = [];
    $buffer = str_pad($bytes, max(4, (int) ceil(strlen($bytes) / 4) * 4), "\0");
    $canvas = tvg_swcanvas_create(TVG_ENGINE_OPTION_DEFAULT);
    $width = intdiv(strlen($buffer), 4);
    expect(tvg_swcanvas_set_target($canvas, $buffer, $width, $width, 1, TVG_COLORSPACE_ARGB8888))->toBe(TVG_RESULT_SUCCESS);
    $kept[] = $canvas;

    return tvg_swcanvas_get_target_address($canvas);
}

/** Appends $kinds with $numbers through tvg_shape_append_segments. */
function tvg_test_append_segments(Tvg_Paint $shape, string $kinds, array $numbers): int
{
    return tvg_shape_append_segments($shape, tvg_test_address($kinds), strlen($kinds), tvg_test_address(pack('d*', ...$numbers)), count($numbers));
}

/** Appends $kinds with $numbers through the plain calls, one a segment. */
function tvg_test_append_plain(Tvg_Paint $shape, string $kinds, array $numbers): void
{
    foreach (str_split($kinds) as $kind) {
        match ($kind) {
            'M' => tvg_shape_move_to($shape, ...array_splice($numbers, 0, 2)),
            'L' => tvg_shape_line_to($shape, ...array_splice($numbers, 0, 2)),
            'C' => tvg_shape_cubic_to($shape, ...array_splice($numbers, 0, 6)),
            'Z' => tvg_shape_close($shape),
        };
    }
}

/** A shape's path as commands and [x, y] points. */
function tvg_test_path(Tvg_Paint $shape): array
{
    tvg_shape_get_path($shape, $cmds, $cmdCount, $points, $pointCount);

    return [$cmds ?? [], array_map(static fn (Tvg_Point $p): array => [$p->x, $p->y], $points ?? [])];
}

it('appends segments from memory as the plain calls would, on a new shape and on one ending in a close', function (string $kinds, array $numbers): void {
    foreach ([false, true] as $closed) {
        $through = tvg_shape_new();
        $plain = tvg_shape_new();
        if ($closed) {
            foreach ([$through, $plain] as $shape) {
                tvg_shape_move_to($shape, 0, 0);
                tvg_shape_line_to($shape, 1, 0);
                tvg_shape_close($shape);
            }
        }

        expect(tvg_test_append_segments($through, $kinds, $numbers))->toBe(TVG_RESULT_SUCCESS);
        tvg_test_append_plain($plain, $kinds, $numbers);

        expect(tvg_test_path($through))->toBe(tvg_test_path($plain));
    }
})->with([
    'move, line, cubic, close' => ['MLCZ', [0, 0, 4, 0, 4, 2, 2, 4, 0, 4]],
    'two closes in a row' => ['MLZZ', [0, 0, 4, 0]],
    'a close, then a new subpath' => ['MLZML', [0, 0, 4, 0, 8, 8, 9, 9]],
    'closes alone' => ['ZZ', []],
    'a close first' => ['ZML', [1, 1, 2, 2]],
]);

it('narrows each number to ThorVG\'s float as the plain calls do', function (): void {
    $shape = tvg_shape_new();
    tvg_test_append_segments($shape, 'ML', [0.1, 0.2, 1e30, -1e-30]);

    expect(tvg_test_path($shape)[1])->toBe([[(float) unpack('g', pack('g', 0.1))[1], (float) unpack('g', pack('g', 0.2))[1]], [(float) unpack('g', pack('g', 1e30))[1], (float) unpack('g', pack('g', -1e-30))[1]]]);
});

it('refuses an unknown kind, a count the kinds do not take, and a number not finite as a float, leaving the shape as it was', function (string $kinds, array $numbers, ?int $count, string $message): void {
    $shape = tvg_shape_new();
    tvg_shape_move_to($shape, 5, 5);
    $before = tvg_test_path($shape);

    expect(fn () => tvg_shape_append_segments($shape, tvg_test_address($kinds), strlen($kinds), tvg_test_address(pack('d*', ...$numbers)), $count ?? count($numbers)))
        ->toThrow(ValueError::class, $message)
        ->and(tvg_test_path($shape))->toBe($before);
})->with([
    'an unknown kind' => ['MX', [0, 0], null, 'segment 1 is byte 88'],
    'too few numbers' => ['ML', [0, 0, 1, 1], 3, 'segment 1 needs more than the 3 given'],
    'too many numbers' => ['M', [0, 0, 1, 1], null, 'they take 2, 4 given'],
    'past a float' => ['ML', [0, 0, 1e39, 1], null, 'number 2 is not'],
    'not a number' => ['ML', [0, 0, 1, NAN], null, 'number 3 is not'],
]);

it('answers not supported for a quadratic, leaving the shape as it was', function (string $kinds, array $numbers, ?int $count): void {
    $shape = tvg_shape_new();
    tvg_shape_move_to($shape, 5, 5);
    $before = tvg_test_path($shape);

    expect(tvg_shape_append_segments($shape, tvg_test_address($kinds), strlen($kinds), tvg_test_address(pack('d*', ...$numbers)), $count ?? count($numbers)))
        ->toBe(TVG_RESULT_NOT_SUPPORTED)
        ->and(tvg_test_path($shape))->toBe($before);
})->with([
    'a quadratic alone' => ['Q', [1, 1, 2, 2], null],
    'a quadratic after valid segments' => ['MLCQ', [0, 0, 1, 1, 1, 2, 3, 4, 5, 6, 7, 7, 8, 8], null],
    'a quadratic before a bad count' => ['MQL', [0, 0, 1, 1], 3],
]);

it('throws for a refused segment before a quadratic, leaving the shape as it was', function (): void {
    $shape = tvg_shape_new();
    tvg_shape_move_to($shape, 5, 5);
    $before = tvg_test_path($shape);

    expect(fn () => tvg_shape_append_segments($shape, tvg_test_address('MXQ'), 3, tvg_test_address(pack('d*', 0, 0, 1, 1, 2, 2)), 6))
        ->toThrow(ValueError::class, 'segment 1 is byte 88')
        ->and(fn () => tvg_shape_append_segments($shape, tvg_test_address('MLQ'), 3, tvg_test_address(pack('d*', 0, 0, 1, 1, 2, 2)), 3))
        ->toThrow(ValueError::class, 'segment 1 needs more than the 3 given')
        ->and(tvg_test_path($shape))->toBe($before);
});

it('changes nothing for no segments', function (): void {
    $shape = tvg_shape_new();
    tvg_shape_move_to($shape, 1, 2);

    expect(tvg_shape_append_segments($shape, 0, 0, 0, 0))->toBe(TVG_RESULT_SUCCESS)
        ->and(tvg_test_path($shape))->toBe([[TVG_PATH_COMMAND_MOVE_TO], [[1.0, 2.0]]]);
});

it('refuses an address of 0 with something to read there, and counts below 0', function (): void {
    $shape = tvg_shape_new();

    expect(fn () => tvg_shape_append_segments($shape, 0, 1, 0, 0))->toThrow(ValueError::class, 'must be the address of the kinds, not 0')
        ->and(fn () => tvg_shape_append_segments($shape, tvg_test_address('M'), 1, 0, 2))->toThrow(ValueError::class, 'must be the address of the numbers, not 0')
        ->and(fn () => tvg_shape_append_segments($shape, 0, -1, 0, 0))->toThrow(ValueError::class, 'must be from 0 to')
        ->and(fn () => tvg_shape_append_segments($shape, 0, 0, 0, -1))->toThrow(ValueError::class, 'must be from 0 to')
        ->and(fn () => tvg_shape_append_segments(tvg_scene_new(), 0, 0, 0, 0))->toThrow(TypeError::class);
});
