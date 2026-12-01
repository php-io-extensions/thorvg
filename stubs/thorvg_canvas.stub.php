<?php

/** @generate-class-entries */

function tvg_engine_init(int $threads): int {}

function tvg_engine_term(): int {}

function tvg_swcanvas_create(int $op): ?Tvg_Canvas {}

/** $buffer: a string of at least $stride × $h × 4 bytes, kept alive by the canvas (ThorVG draws into it), or an address, trusted. */
function tvg_swcanvas_set_target(Tvg_Canvas $canvas, string|int $buffer, int $stride, int $w, int $h, int $cs): int {}

/**
 * Binding addition: a target the extension allocates for a software canvas, zeroed: $h rows of $stride
 * 32-bit pixels, $w of them drawn, in colorspace $cs, one of the four 32-bit ones; ThorVG draws into it
 * as into memory given to tvg_swcanvas_set_target(). tvg_swcanvas_get_target_address() answers its
 * address, valid until the target is replaced or the canvas is freed or destroyed. Not charged to
 * memory_limit. A failed allocation answers TVG_RESULT_FAILED_ALLOCATION; ThorVG's refusal frees the new
 * memory. Either way, as with a ValueError, the canvas keeps its target.
 */
function tvg_swcanvas_alloc_target(Tvg_Canvas $canvas, int $stride, int $w, int $h, int $cs): int {}

/**
 * Binding addition: the alpha byte of every pixel of a software canvas's buffer, described as
 * tvg_swcanvas_set_target() takes it: $h rows of $w bytes, top row first. $cs is one of the four
 * 32-bit colorspaces (alpha is the high byte of each pixel word in all of them). Call it after
 * tvg_canvas_sync(). A shape drawn in opaque white on a cleared buffer leaves its coverage there.
 */
function tvg_swcanvas_get_alpha(string|int $buffer, int $stride, int $w, int $h, int $cs): string {}

/**
 * Binding addition: the address of the string a software canvas draws into, as kept by
 * tvg_swcanvas_set_target(), or of the target tvg_swcanvas_alloc_target() made; 0 when its target
 * was given as an address, or none is set. Valid until the target is replaced or the canvas is freed.
 */
function tvg_swcanvas_get_target_address(Tvg_Canvas $canvas): int {}

function tvg_glcanvas_create(int $op): ?Tvg_Canvas {}

function tvg_glcanvas_set_target(Tvg_Canvas $canvas, int $display, int $surface, int $context, int $id, int $w, int $h, int $cs): int {}

function tvg_wgcanvas_create(int $op): ?Tvg_Canvas {}

function tvg_wgcanvas_set_target(Tvg_Canvas $canvas, int $device, int $instance, int $target, int $w, int $h, int $cs, int $type): int {}

function tvg_wgcanvas_set_target_with_context(Tvg_Canvas $canvas, Tvg_WgContext $context, int $target, int $w, int $h, int $cs, int $type): int {}

function tvg_canvas_destroy(Tvg_Canvas $canvas): int {}

function tvg_canvas_add(Tvg_Canvas $canvas, Tvg_Paint $paint): int {}

function tvg_canvas_insert(Tvg_Canvas $canvas, Tvg_Paint $target, ?Tvg_Paint $at): int {}

function tvg_canvas_remove(Tvg_Canvas $canvas, Tvg_Paint $paint): int {}

function tvg_canvas_update(Tvg_Canvas $canvas): int {}

function tvg_canvas_draw(Tvg_Canvas $canvas, bool $clear): int {}

function tvg_canvas_sync(Tvg_Canvas $canvas): int {}

function tvg_canvas_get_dirty_regions_cnt(Tvg_Canvas $canvas): int {}

/** $regions: by reference, a list of $cnt Tvg_Region. */
function tvg_canvas_get_dirty_regions(Tvg_Canvas $canvas, ?array &$regions, int $cnt): int {}

function tvg_canvas_set_viewport(Tvg_Canvas $canvas, int $x, int $y, int $w, int $h): int {}
