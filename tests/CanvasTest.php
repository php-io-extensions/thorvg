<?php

declare(strict_types=1);

it('draws an axis-aligned rect with exact pixels and straight alpha', function (): void {
    $canvas = tvg_test_canvas($buffer);
    tvg_canvas_add($canvas, tvg_test_rect(2, 2, 4, 4, [255, 0, 0, 255]));
    tvg_canvas_add($canvas, tvg_test_rect(0, 0, 8, 1, [0, 0, 255, 128]));
    tvg_test_draw($canvas);

    expect(tvg_test_pixel($buffer, 3, 3))->toBe('ff0000ff')
        ->and(tvg_test_pixel($buffer, 2, 2))->toBe('ff0000ff')
        ->and(tvg_test_pixel($buffer, 6, 6))->toBe('00000000')
        ->and(tvg_test_pixel($buffer, 0, 0))->toBe('0000ff80');
});

it('draws BGRA with the ARGB8888S colorspace', function (): void {
    $buffer = str_repeat("\0", 16);
    $canvas = tvg_swcanvas_create(TVG_ENGINE_OPTION_DEFAULT);
    tvg_swcanvas_set_target($canvas, $buffer, 2, 2, 2, TVG_COLORSPACE_ARGB8888S);
    tvg_canvas_add($canvas, tvg_test_rect(0, 0, 2, 2, [255, 0, 0, 255]));
    tvg_test_draw($canvas);

    expect(bin2hex(substr($buffer, 0, 4)))->toBe('0000ffff');
});

it('inserts, removes and keeps order', function (): void {
    $canvas = tvg_test_canvas($buffer);
    $red = tvg_test_rect(0, 0, 8, 8, [255, 0, 0, 255]);
    $green = tvg_test_rect(0, 0, 8, 8, [0, 255, 0, 255]);
    tvg_canvas_add($canvas, $red);
    expect(tvg_canvas_insert($canvas, $green, $red))->toBe(TVG_RESULT_SUCCESS);
    tvg_test_draw($canvas);
    expect(tvg_test_pixel($buffer, 0, 0))->toBe('ff0000ff');

    expect(tvg_canvas_remove($canvas, $red))->toBe(TVG_RESULT_SUCCESS);
    tvg_test_draw($canvas);
    expect(tvg_test_pixel($buffer, 0, 0))->toBe('00ff00ff');
});

it('keeps paints added to a canvas alive after PHP drops them', function (): void {
    $canvas = tvg_test_canvas($buffer);
    tvg_canvas_add($canvas, tvg_test_rect(0, 0, 8, 8, [1, 2, 3, 255]));
    gc_collect_cycles();
    tvg_test_draw($canvas);

    expect(tvg_test_pixel($buffer, 4, 4))->toBe('010203ff');
});

it('keeps its target string alive and reports a released canvas', function (): void {
    $canvas = (function (): Tvg_Canvas {
        $buffer = str_repeat("\0", 64);
        $canvas = tvg_swcanvas_create(TVG_ENGINE_OPTION_DEFAULT);
        tvg_swcanvas_set_target($canvas, $buffer, 4, 4, 4, TVG_COLORSPACE_ABGR8888S);

        return $canvas;
    })();
    tvg_canvas_add($canvas, tvg_test_rect(0, 0, 4, 4, [9, 9, 9, 255]));
    tvg_test_draw($canvas);

    expect(tvg_canvas_destroy($canvas))->toBe(TVG_RESULT_SUCCESS)
        ->and(fn () => tvg_canvas_draw($canvas, true))->toThrow(ValueError::class, 'released Tvg_Canvas');
});

it('refuses short, interned and oversized targets', function (): void {
    $canvas = tvg_swcanvas_create(TVG_ENGINE_OPTION_DEFAULT);

    expect(fn () => tvg_swcanvas_set_target($canvas, str_repeat("\0", 8), 4, 4, 4, TVG_COLORSPACE_ABGR8888S))->toThrow(ValueError::class, 'must hold 64 bytes')
        ->and(fn () => tvg_swcanvas_set_target($canvas, 'abcd', 1, 1, 1, TVG_COLORSPACE_ABGR8888S))->toThrow(ValueError::class, 'interned')
        ->and(fn () => tvg_swcanvas_set_target($canvas, str_repeat("\0", 4), 1, 1, 1, 99))->toThrow(ValueError::class, 'TVG_COLORSPACE_')
        ->and(fn () => tvg_swcanvas_set_target($canvas, str_repeat("\0", 4), -1, 1, 1, 2))->toThrow(ValueError::class);
});

it('reports dirty regions within their count', function (): void {
    $buffer = str_repeat("\0", 64 * 64 * 4);
    $canvas = tvg_swcanvas_create(TVG_ENGINE_OPTION_SMART_RENDER);
    tvg_swcanvas_set_target($canvas, $buffer, 64, 64, 64, TVG_COLORSPACE_ABGR8888S);
    $shape = tvg_test_rect(0, 0, 10, 10, [255, 255, 255, 255]);
    tvg_canvas_add($canvas, $shape);
    tvg_test_draw($canvas);
    tvg_paint_translate($shape, 20, 20);
    tvg_canvas_update($canvas);
    $count = tvg_canvas_get_dirty_regions_cnt($canvas);

    expect(tvg_canvas_get_dirty_regions($canvas, $regions, $count))->toBeInt()
        ->and($regions)->toHaveCount($count)
        ->and(fn () => tvg_canvas_get_dirty_regions($canvas, $regions, $count + 1))->toThrow(ValueError::class);
    tvg_canvas_sync($canvas);
});

it('has no GL or WebGPU engine in this build', function (): void {
    expect(tvg_glcanvas_create(TVG_ENGINE_OPTION_DEFAULT))->toBeNull()
        ->and(tvg_wgcanvas_create(TVG_ENGINE_OPTION_DEFAULT))->toBeNull();
});

it('reads a canvas buffer\'s alpha bytes in one call (binding addition)', function (): void {
    $buffer = str_repeat("\0", 4 * 2 * 4);   // stride 4 pixels, 3 wide, 2 high
    $canvas = tvg_swcanvas_create(TVG_ENGINE_OPTION_NONE);
    tvg_swcanvas_set_target($canvas, $buffer, 4, 3, 2, TVG_COLORSPACE_ARGB8888);
    tvg_canvas_add($canvas, tvg_test_rect(1, 0, 2, 1, [255, 255, 255, 255]));
    tvg_test_draw($canvas);

    expect(bin2hex(tvg_swcanvas_get_alpha($buffer, 4, 3, 2, TVG_COLORSPACE_ARGB8888)))->toBe('00ffff000000')
        ->and(fn () => tvg_swcanvas_get_alpha($buffer, 4, 5, 2, TVG_COLORSPACE_ARGB8888))->toThrow(ValueError::class)
        ->and(fn () => tvg_swcanvas_get_alpha($buffer, 4, 3, 3, TVG_COLORSPACE_ARGB8888))->toThrow(ValueError::class)
        ->and(fn () => tvg_swcanvas_get_alpha($buffer, 4, 3, 2, TVG_COLORSPACE_GRAYSCALE8))->toThrow(ValueError::class)
        ->and(fn () => tvg_swcanvas_get_alpha(0, 4, 3, 2, TVG_COLORSPACE_ARGB8888))->toThrow(ValueError::class);
});

it('answers the address of the string a canvas draws into', function () {
    $canvas = tvg_swcanvas_create(TVG_ENGINE_OPTION_NONE);
    expect(tvg_swcanvas_get_target_address($canvas))->toBe(0);

    $buffer = str_repeat("\0", 4 * 4 * 4);
    tvg_swcanvas_set_target($canvas, $buffer, 4, 4, 4, TVG_COLORSPACE_ABGR8888S);
    $address = tvg_swcanvas_get_target_address($canvas);
    expect($address)->toBeGreaterThan(0);

    // a second canvas drawing at that address writes into the first one's string
    $other = tvg_swcanvas_create(TVG_ENGINE_OPTION_NONE);
    tvg_swcanvas_set_target($other, $address, 4, 4, 4, TVG_COLORSPACE_ABGR8888S);
    expect(tvg_swcanvas_get_target_address($other))->toBe(0);
    $rect = tvg_shape_new();
    tvg_shape_append_rect($rect, 0.0, 0.0, 4.0, 4.0, 0.0, 0.0, true);
    tvg_shape_set_fill_color($rect, 1, 2, 3, 255);
    tvg_canvas_add($other, $rect);
    tvg_canvas_update($other);
    tvg_canvas_draw($other, false);
    tvg_canvas_sync($other);

    expect(substr($buffer, 0, 4))->toBe("\x01\x02\x03\xFF");
});

/** The pixels of an 8 × 8 premultiplied ABGR8888 target at $address, drawn by ThorVG over $under, as straight RGBA bytes. */
function tvg_test_read_target(int $address, string $under): string
{
    $buffer = str_repeat($under, 64);
    $reader = tvg_swcanvas_create(TVG_ENGINE_OPTION_DEFAULT);
    tvg_swcanvas_set_target($reader, $buffer, 8, 8, 8, TVG_COLORSPACE_ABGR8888S);
    $picture = tvg_picture_new();
    expect(tvg_picture_load_raw($picture, $address, 8, 8, TVG_COLORSPACE_ABGR8888, true))->toBe(TVG_RESULT_SUCCESS);
    tvg_canvas_add($reader, $picture);
    expect(tvg_canvas_draw($reader, false))->toBe(TVG_RESULT_SUCCESS)
        ->and(tvg_canvas_sync($reader))->toBe(TVG_RESULT_SUCCESS);

    return $buffer;
}

it('allocates a zeroed target for a canvas and answers its address (binding addition)', function (): void {
    $canvas = tvg_swcanvas_create(TVG_ENGINE_OPTION_DEFAULT);

    expect(tvg_swcanvas_alloc_target($canvas, 8, 8, 8, TVG_COLORSPACE_ABGR8888))->toBe(TVG_RESULT_SUCCESS);

    $address = tvg_swcanvas_get_target_address($canvas);
    expect($address)->toBeGreaterThan(0)
        ->and(tvg_swcanvas_get_alpha($address, 8, 8, 8, TVG_COLORSPACE_ABGR8888))->toBe(str_repeat("\0", 64))
        ->and(tvg_test_read_target($address, "\x80\x80\x80\xFF"))->toBe(str_repeat("\x80\x80\x80\xFF", 64));
});

it('draws into the target it allocated', function (): void {
    $canvas = tvg_swcanvas_create(TVG_ENGINE_OPTION_DEFAULT);
    tvg_swcanvas_alloc_target($canvas, 8, 8, 8, TVG_COLORSPACE_ABGR8888);
    tvg_canvas_add($canvas, tvg_test_rect(2, 2, 4, 4, [255, 0, 0, 255]));
    tvg_test_draw($canvas);

    $address = tvg_swcanvas_get_target_address($canvas);
    $alpha = tvg_swcanvas_get_alpha($address, 8, 8, 8, TVG_COLORSPACE_ABGR8888);
    $pixels = tvg_test_read_target($address, "\0\0\0\0");

    expect(bin2hex($alpha[3 * 8 + 3]))->toBe('ff')
        ->and(bin2hex($alpha[0]))->toBe('00')
        ->and(tvg_test_pixel($pixels, 3, 3))->toBe('ff0000ff')
        ->and(tvg_test_pixel($pixels, 7, 7))->toBe('00000000');
});

it('refuses a target it cannot allocate as asked, keeping the earlier one', function (int $stride, int $w, int $h, int $cs, string $message): void {
    $canvas = tvg_swcanvas_create(TVG_ENGINE_OPTION_DEFAULT);
    tvg_swcanvas_alloc_target($canvas, 8, 8, 8, TVG_COLORSPACE_ABGR8888);
    $address = tvg_swcanvas_get_target_address($canvas);

    expect(fn () => tvg_swcanvas_alloc_target($canvas, $stride, $w, $h, $cs))->toThrow(ValueError::class, $message)
        ->and(tvg_swcanvas_get_target_address($canvas))->toBe($address);
})->with([
    'no width' => [8, 0, 8, TVG_COLORSPACE_ABGR8888, 'between 1 and 2147483647'],
    'no height' => [8, 8, 0, TVG_COLORSPACE_ABGR8888, 'between 1 and 2147483647'],
    'a stride below the width' => [4, 8, 8, TVG_COLORSPACE_ABGR8888, 'must be from the width (8)'],
    'a width past ThorVG\'s viewport' => [2147483648, 2147483648, 1, TVG_COLORSPACE_ABGR8888, 'between 1 and 2147483647'],
    'a height past ThorVG\'s viewport' => [8, 8, 2147483648, TVG_COLORSPACE_ABGR8888, 'between 1 and 2147483647'],
    'a stride past 32 bits' => [4294967296, 8, 8, TVG_COLORSPACE_ABGR8888, 'to 4294967295'],
    'an 8-bit colorspace' => [8, 8, 8, TVG_COLORSPACE_GRAYSCALE8, '32-bit colorspaces'],
    'an unknown colorspace' => [8, 8, 8, TVG_COLORSPACE_UNKNOWN, '32-bit colorspaces'],
]);

it('lets go of the allocated target when another replaces it', function (): void {
    $canvas = tvg_swcanvas_create(TVG_ENGINE_OPTION_DEFAULT);
    tvg_swcanvas_alloc_target($canvas, 8, 8, 8, TVG_COLORSPACE_ABGR8888);
    expect(tvg_swcanvas_alloc_target($canvas, 8, 8, 8, TVG_COLORSPACE_ABGR8888))->toBe(TVG_RESULT_SUCCESS);

    tvg_canvas_add($canvas, tvg_test_rect(0, 0, 8, 8, [0, 0, 255, 255]));
    tvg_test_draw($canvas);
    expect(tvg_test_pixel(tvg_test_read_target(tvg_swcanvas_get_target_address($canvas), "\0\0\0\0"), 4, 4))->toBe('0000ffff');

    $buffer = str_repeat("\0", 8 * 8 * 4);
    tvg_swcanvas_set_target($canvas, $buffer, 8, 8, 8, TVG_COLORSPACE_ABGR8888S);
    $string = tvg_swcanvas_get_target_address($canvas);
    tvg_swcanvas_set_target($canvas, $string, 8, 8, 8, TVG_COLORSPACE_ABGR8888S);

    expect($string)->toBeGreaterThan(0)
        ->and(tvg_swcanvas_get_target_address($canvas))->toBe(0);
});

it('refuses a destroyed canvas\'s target address', function (): void {
    $canvas = tvg_swcanvas_create(TVG_ENGINE_OPTION_DEFAULT);
    tvg_swcanvas_alloc_target($canvas, 8, 8, 8, TVG_COLORSPACE_ABGR8888);
    tvg_canvas_destroy($canvas);

    expect(fn () => tvg_swcanvas_get_target_address($canvas))->toThrow(ValueError::class)
        ->and(fn () => tvg_swcanvas_alloc_target($canvas, 8, 8, 8, TVG_COLORSPACE_ABGR8888))->toThrow(ValueError::class);
});
