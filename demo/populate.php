<?php
/**
 * Loads the sample photos into WordPress. Playground runs it once, inside a throwaway site.
 *
 * @package Negatif
 */

defined( 'ABSPATH' ) || exit;

require_once __DIR__ . '/inc/DemoContent.php';
require_once __DIR__ . '/inc/DemoSite.php';

\ErdemBircan\Negatif\Demo\DemoSite::run( __DIR__ );
