<?php
/**
 * Uninstall cleanup stub. Full data purge (CPTs, options, transients) lands
 * in Fase 7 once every module that owns data has been implemented.
 *
 * @package RealStateHeadless
 */

defined( 'WP_UNINSTALL_PLUGIN' ) || exit;

delete_option( 'rsh_version' );
delete_option( 'rsh_flush_rewrites' );
