<?php
/**
 * Title: Home title
 * Slug: negatif/home-title
 * Inserter: no
 * Description: The split-plate title at the top of the front page.
 *
 * @package Negatif
 */

?>
<!-- wp:group {"className":"negatif-home-head","layout":{"type":"default"}} -->
<div class="wp-block-group negatif-home-head"><!-- wp:heading {"level":1,"className":"negatif-title-plate"} -->
<h1 class="wp-block-heading negatif-title-plate"><?php echo esc_html_x( 'Negatif', 'front page title', 'negatif' ); ?></h1>
<!-- /wp:heading --></div>
<!-- /wp:group -->
