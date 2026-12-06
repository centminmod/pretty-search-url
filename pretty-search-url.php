<?php
/*
Plugin name: Pretty Search Url
Description: Redirect search to pretty /search/ urls
Author: George Liu
Author URI: https://github.com/centminmod/pretty-search-url
Version: 0.2
Released under the GNU General Public License (GPL)
http://www.gnu.org/licenses/gpl.txt
*/

// redirect ?s= searches to /search/term/
function wpb_change_search_url() {
  if ( is_search() && ! empty( $_GET['s'] ) ) {
    wp_redirect( home_url( "/search/" ) . urlencode( get_query_var( 's' ) ) . "/");
    exit();
  }
}
add_action( 'template_redirect', 'wpb_change_search_url' );

// 301 a pretty search path to its urlencode() spelling, so one term has one cache file.
// Only when the path segment decodes to the same term, so a mismatch can never loop.
function wpb_canonical_search_url() {
  if ( ! is_search() || isset( $_GET['s'] ) ) {
    return;
  }
  $term = get_query_var( 's' );
  if ( '' === $term ) {
    return;
  }
  $path = (string) parse_url( $_SERVER['REQUEST_URI'], PHP_URL_PATH );
  $base = (string) parse_url( home_url( '/search/' ), PHP_URL_PATH );
  if ( 0 !== strpos( $path, $base ) ) {
    return;
  }
  $rest  = substr( $path, strlen( $base ) );
  $slash = strpos( $rest, '/' );
  $seg   = ( false === $slash ) ? $rest : substr( $rest, 0, $slash );
  $want  = urlencode( $term );
  if ( $seg === $want || urldecode( $seg ) !== $term ) {
    return;
  }
  $tail = ( false === $slash ) ? '/' : substr( $rest, $slash );
  $qs   = (string) parse_url( $_SERVER['REQUEST_URI'], PHP_URL_QUERY );
  wp_redirect( home_url( '/search/' . $want . $tail ) . ( '' !== $qs ? '?' . $qs : '' ), 301 );
  exit();
}
add_action( 'template_redirect', 'wpb_canonical_search_url', 9 );

// Cache Enabler 1.6+ may cache pretty search URLs, never ?s= requests
add_filter( 'cache_enabler_exclude_search', function ( $exclude ) {
  return $exclude && isset( $_GET['s'] );
} );

// clear cached search pages when a post is published, updated or unpublished.
// Cache Enabler 1.8+ clears a tree with 'subpages'; older versions with 'dir'.
add_action( 'transition_post_status', function ( $new_status, $old_status ) {
  if ( ( 'publish' === $new_status || 'publish' === $old_status ) && class_exists( 'Cache_Enabler' ) ) {
    $type = ( defined( 'CACHE_ENABLER_VERSION' ) && version_compare( CACHE_ENABLER_VERSION, '1.8.0', '>=' ) ) ? 'subpages' : 'dir';
    Cache_Enabler::clear_page_cache_by_url( home_url( '/search/' ), $type );
  }
}, 10, 2 );
