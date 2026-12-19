<?php
/**
 * Title: Photo plate
 * Slug: negatif/photo-plate
 * Inserter: no
 * Description: The details under a photograph, and the way to the next and previous frames of its series.
 *
 * @package Negatif
 */

?>
<!-- wp:group {"className":"negatif-photo-plate","layout":{"type":"default"}} -->
<div class="wp-block-group negatif-photo-plate"><!-- wp:group {"className":"negatif-photo-details","layout":{"type":"default"}} -->
<div class="wp-block-group negatif-photo-details"><!-- wp:post-title {"level":1,"className":"negatif-photo-title"} /-->

<!-- wp:paragraph {"className":"negatif-photo-sleeve","metadata":{"bindings":{"content":{"source":"negatif-photos/photo","args":{"key":"sleeve"}}}}} -->
<p class="negatif-photo-sleeve"></p>
<!-- /wp:paragraph -->

<!-- wp:paragraph {"className":"negatif-photo-camera","metadata":{"bindings":{"content":{"source":"negatif-photos/photo","args":{"key":"camera"}}}}} -->
<p class="negatif-photo-camera"></p>
<!-- /wp:paragraph --></div>
<!-- /wp:group -->

<!-- wp:group {"className":"negatif-photo-nav","layout":{"type":"default"}} -->
<div class="wp-block-group negatif-photo-nav"><!-- wp:group {"className":"negatif-photo-step-row","layout":{"type":"flex","flexWrap":"nowrap"}} -->
<div class="wp-block-group negatif-photo-step-row"><!-- wp:buttons {"className":"negatif-photo-steps negatif-photo-previous"} -->
<div class="wp-block-buttons negatif-photo-steps negatif-photo-previous"><!-- wp:button {"metadata":{"bindings":{"url":{"source":"negatif-photos/photo","args":{"key":"previous_url"}}}}} -->
<div class="wp-block-button"><a class="wp-block-button__link wp-element-button"><span class="screen-reader-text"><?php echo esc_html__( 'Previous photograph', 'negatif' ); ?></span><span aria-hidden="true">←</span></a></div>
<!-- /wp:button --></div>
<!-- /wp:buttons -->

<!-- wp:paragraph {"className":"negatif-photo-counter","metadata":{"bindings":{"content":{"source":"negatif-photos/photo","args":{"key":"counter"}}}}} -->
<p class="negatif-photo-counter"></p>
<!-- /wp:paragraph -->

<!-- wp:buttons {"className":"negatif-photo-steps negatif-photo-next"} -->
<div class="wp-block-buttons negatif-photo-steps negatif-photo-next"><!-- wp:button {"metadata":{"bindings":{"url":{"source":"negatif-photos/photo","args":{"key":"next_url"}}}}} -->
<div class="wp-block-button"><a class="wp-block-button__link wp-element-button"><span class="screen-reader-text"><?php echo esc_html__( 'Next photograph', 'negatif' ); ?></span><span aria-hidden="true">→</span></a></div>
<!-- /wp:button --></div>
<!-- /wp:buttons --></div>
<!-- /wp:group -->

<!-- wp:buttons {"className":"negatif-photo-back"} -->
<div class="wp-block-buttons negatif-photo-back"><!-- wp:button {"metadata":{"bindings":{"url":{"source":"negatif-photos/photo","args":{"key":"series_url"}}}}} -->
<div class="wp-block-button"><a class="wp-block-button__link wp-element-button"><span aria-hidden="true">↩</span><?php echo esc_html__( 'contact sheet', 'negatif' ); ?></a></div>
<!-- /wp:button --></div>
<!-- /wp:buttons -->

<!-- wp:paragraph {"className":"negatif-photo-hint"} -->
<p class="negatif-photo-hint"><?php echo esc_html__( 'click right of frame for next · left for previous', 'negatif' ); ?></p>
<!-- /wp:paragraph --></div>
<!-- /wp:group --></div>
<!-- /wp:group -->
