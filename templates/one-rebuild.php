<?php
/**
 * Plugin Name: One rebuild at a time
 * Description: After a cache reset the first request rebuilds a heavy transient; the others get the previous copy for those seconds,
 *   instead of all rebuilding it at once and using up the database connections.
 *
 * Put it in wp-content/mu-plugins/ and list your own heavy transients in one_rebuild_names().
 * Leave out anything that must change at once: hidden or removed content, prices at checkout, counters, locks, rate limits.
 * Off switch: an empty file named OFF in the copies folder.
 */
if ( ! defined( 'ABSPATH' ) ) { exit; }

function one_rebuild_names() {
	return array( 'my_search_index', 'my_related_items', 'my_site_stats' ); // <- yours
}

// Copies live OUTSIDE the web root. Adjust if ABSPATH is not two levels below your home folder.
function one_rebuild_dir() {
	static $d = null;
	if ( $d === null ) {
		$d = dirname( ABSPATH, 2 ) . '/transient-copies';
		if ( ! is_dir( $d ) ) { @mkdir( $d, 0700 ); }
		if ( ! is_dir( $d ) || ! is_writable( $d ) || is_file( $d . '/OFF' ) ) { $d = ''; }
	}
	return $d;
}

// A fresh value was stored: keep a copy, release the lock.
function one_rebuild_store( $value, $expiration, $name ) {
	$d = one_rebuild_dir();
	if ( $d === '' ) { return; }
	if ( $value !== false && $value !== null ) {
		$tmp  = $d . '/' . $name . '.' . getmypid() . '.tmp';
		$body = serialize( $value );
		if ( @file_put_contents( $tmp, $body ) === strlen( $body ) ) { @rename( $tmp, $d . '/' . $name . '.dat' ); } else { @unlink( $tmp ); }
	}
	@unlink( $d . '/' . $name . '.lock' );
}

// Nothing in the cache: the first request rebuilds, the rest get the previous copy. Nobody waits.
function one_rebuild_read( $value, $name ) {
	static $mine = array();
	if ( $value !== false || isset( $mine[ $name ] ) ) { return $value; }
	if ( ( defined( 'WP_CLI' ) && WP_CLI ) || wp_doing_cron() ) { return $value; } // these always rebuild
	$d = one_rebuild_dir();
	if ( $d === '' ) { return $value; }
	$dat  = $d . '/' . $name . '.dat';
	$lock = $d . '/' . $name . '.lock';
	$age  = @filemtime( $dat );
	if ( ! $age || time() - $age > 2 * DAY_IN_SECONDS ) { return $value; }
	$lt = @filemtime( $lock );
	if ( $lt && time() - $lt > 45 ) { @unlink( $lock ); } // the builder died
	$h = @fopen( $lock, 'x' );                            // atomic: only one request creates it
	if ( $h ) { fclose( $h ); $mine[ $name ] = 1; return $value; }
	if ( ! is_file( $lock ) ) { return $value; }
	$old = @unserialize( (string) @file_get_contents( $dat ), array( 'allowed_classes' => false ) ); // arrays and scalars only
	return ( $old === false || $old === null ) ? $value : $old;
}

foreach ( one_rebuild_names() as $one_rebuild_n ) {
	add_action( 'set_transient_' . $one_rebuild_n, 'one_rebuild_store', 10, 3 );
	add_filter( 'transient_' . $one_rebuild_n, 'one_rebuild_read', 10, 2 );
}
unset( $one_rebuild_n );
