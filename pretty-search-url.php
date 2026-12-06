<?php
/*
Plugin name: Pretty Search Url
Description: Redirect search to pretty /search/ urls
Author: George Liu
Author URI: https://github.com/centminmod/pretty-search-url
Version: 0.2.2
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

// Search page caching (Cache Enabler 1.6+) is off unless wp-config.php has
//   define( 'PRETTY_SEARCH_URL_CACHE', true );
// It is bounded so random search terms cannot fill the disk: only /search/term/ pages (one path
// segment, canonical spelling, no search result pagination), never ?s= requests; terms up to
// PRETTY_SEARCH_URL_CACHE_MAX_LENGTH encoded bytes (default 64); and no new term once
// PRETTY_SEARCH_URL_CACHE_MAX_TERMS terms are cached (default 500).
function wpb_search_cache_allowed() {
  if ( ! defined( 'PRETTY_SEARCH_URL_CACHE' ) || ! PRETTY_SEARCH_URL_CACHE || isset( $_GET['s'] ) || ! defined( 'CACHE_ENABLER_CACHE_DIR' ) ) {
    return false;
  }
  $max_length = defined( 'PRETTY_SEARCH_URL_CACHE_MAX_LENGTH' ) ? (int) PRETTY_SEARCH_URL_CACHE_MAX_LENGTH : 64;
  $max_terms  = defined( 'PRETTY_SEARCH_URL_CACHE_MAX_TERMS' ) ? (int) PRETTY_SEARCH_URL_CACHE_MAX_TERMS : 500;
  $path = (string) parse_url( $_SERVER['REQUEST_URI'], PHP_URL_PATH );
  $base = (string) parse_url( home_url( '/search/' ), PHP_URL_PATH );
  $term = get_query_var( 's' );
  if ( $max_terms < 1 || ! is_string( $term ) || 0 !== strpos( $path, $base ) ) {
    return false;
  }
  // exactly /search/<term>/ with the term in its urlencode() spelling: one path segment, so
  // /search/<cached term>/<anything>/ (also a search page) can't add pages under a cached term
  if ( ! preg_match( '#^([^/]+)/?$#', substr( $path, strlen( $base ) ), $m ) ) {
    return false;
  }
  $seg = $m[1];
  if ( '.' === $seg || '..' === $seg || strlen( $seg ) > $max_length || $seg !== urlencode( $term ) ) {
    return false;
  }
  // the directory Cache Enabler writes search pages to: the request host as Cache Enabler sees it, then the path
  $host = ( class_exists( 'Cache_Enabler_Engine' ) && ! empty( Cache_Enabler_Engine::$request_headers['Host'] ) ) ? Cache_Enabler_Engine::$request_headers['Host'] : ( isset( $_SERVER['HTTP_HOST'] ) ? $_SERVER['HTTP_HOST'] : '' );
  $host = strtolower( (string) parse_url( 'http://' . $host, PHP_URL_HOST ) );
  if ( '' === $host ) {
    return false;
  }
  $dir = CACHE_ENABLER_CACHE_DIR . '/' . $host . rtrim( $base, '/' );
  if ( ! is_dir( $dir ) || is_dir( $dir . '/' . $seg ) ) {
    return true;
  }
  $count = 0;
  try {
    foreach ( new FilesystemIterator( $dir, FilesystemIterator::SKIP_DOTS ) as $entry ) {
      if ( ++$count >= $max_terms ) {
        return false;
      }
    }
  } catch ( Exception $e ) {
    return false;
  }
  return true;
}
add_filter( 'cache_enabler_exclude_search', function ( $exclude ) {
  return $exclude && ! wpb_search_cache_allowed();
} );

// clear cached search pages when a post is published, updated or unpublished.
// Cache Enabler 1.8+ clears a tree with 'subpages'; older versions with 'dir'.
add_action( 'transition_post_status', function ( $new_status, $old_status ) {
  if ( ( 'publish' === $new_status || 'publish' === $old_status ) && class_exists( 'Cache_Enabler' ) ) {
    $type = ( defined( 'CACHE_ENABLER_VERSION' ) && version_compare( CACHE_ENABLER_VERSION, '1.8.0', '>=' ) ) ? 'subpages' : 'dir';
    Cache_Enabler::clear_page_cache_by_url( home_url( '/search/' ), $type );
  }
}, 10, 2 );
