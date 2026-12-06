# Pretty Search Url Wordpress Plugin

This plugin allows Wordpress `?s=wordpress+cache` query strings to be redirected to pretty url format `/search/wordpress+cache/` which is a necessary step to enable [Wordpress Cache Enabler plugin's](https://wordpress.org/plugins/cache-enabler/) advanced Nginx caching configuration with [Centmin Mod 123.09beta01 and higher's Wordpress auto installer setup](https://blog.centminmod.com/2019/07/15/122/how-to-install-wordpress-on-centmin-mod-lemp-stack-guide/) as outlined [here](https://community.centminmod.com/threads/caching-search-results-with-standard-centminmod-install.20027/#post-85037).

## What version 0.2.2 does

- **Redirect:** sends `/?s=term` searches to `/search/term/` with a 302, as 0.1 did.
- **One spelling per term:** a `/search/` URL that spells a term another way gets a 301 to the `urlencode()`
  spelling, so each term has one cached page. That covers `%20` for a space, lowercase hex, and an
  unencoded `*`.
- **Search caching, off by default and bounded:** with Cache Enabler 1.6 and newer, no patch is needed.
  It uses Cache Enabler's `cache_enabler_exclude_search` filter, and is enabled in `wp-config.php` (see
  below).
  - Only `/search/term/` pages are cached: one path segment, in the `urlencode()` spelling. A request
    that still carries `?s=` never is, and neither is a deeper path such as `/search/term/page/2/`.
  - Terms longer than 64 encoded bytes are not cached.
  - No new term is cached once 500 terms are.
- **Fresh results:** clears the cached `/search/` pages when a post is published, updated or unpublished.

Version 0.2 cached every search term by default. Anyone could then fill the disk with random terms: about
92 KB per term in the test below. 0.2.1 made search caching opt-in and bounded, but WordPress also treats
a path below a term, such as `/search/term/anything/`, as a search, and 0.2.1 cached those below an
already cached term past both limits. 0.2.2 caches only the one-segment `/search/term/` path. If search
caching is on, upgrade from 0.2 or 0.2.1.

Cache Enabler plugin has 2 methods of doing caching:

1. The default way for non-Centmin Mod LEMP stack plugin installs relies on Cache Enabler doing at PHP process level both cached file generation on requests and also doing the caching logic - determining if a request has an associated cached HTML page generated and whether to serve that cached HTML page or whether to bypass cache and grab the request from backend PHP/MySQL.


2. Cache Enabler also allows you to configure advanced caching where the second part for caching logic is offloaded from PHP to the web server i.e. Centmin Mod Nginx. This is what [Centmin Mod 123.09beta01 and higher's LEMP stack Wordpress autoinstaller](https://community.centminmod.com/threads/differences-between-wordpress-regular-install-vs-centmin-sh-menu-option-22-install.15435/) configures for Cache Enabler out of the box - advanced guest full HTML page caching for Wordpress requests where PHP only generates the cached files but offloads the caching logic itself from PHP to Nginx. This allows for much faster caching performance as Nginx can serve cached files much better than serving the cached files through PHP process. That is why Centmin Mod's auto configured Cache Enabler caching performance is better than other folks caching results when they only install Cache Enabler plugin without configuring any advanced web server level caching logic offload.

Cache Enabler in this advanced caching mode will then do guest based full HTML page caching for Wordpress search requests from pretty url format `/search/wordpress+cache/` by saving the cached full HTML page to local disk cached file via PHP process for the first request. Then subequent requests will bypass PHP completely and move caching logic to Nginx level. So if a cached version of the request exists, Nginx server itself (not PHP) will determine if it will serve the cached file or if it detects a query string request i.e. `?s=wordpress+cache`, it will bypass Wordpress Pretty Search Url plugin's PHP logic for 302 redirect and let Nginx server itself do the 302 redirect to `/search/wordpress+cache/`. Allowing Nginx to do the 302 redirect instead of Pretty Search Url plugin's PHP based 302 redirect, results in up to 44x times faster performance!

# Install

You can upload contents of this repository to `wp-content/plugins/pretty-search-url` directory you manually create and activate plugin from within Wordpress Admin.

Or for [Centmin Mod LEMP stack Nginx users](https://centminmod.com), install from SSH command line - replacing domain variable `domain.com` with your domain name:

```
domain=domain.com
cd /home/nginx/domains/$domain/public/wp-content/plugins/
mkdir -p pretty-search-url
wget -O /home/nginx/domains/$domain/public/wp-content/plugins/pretty-search-url/pretty-search-url.php https://github.com/centminmod/pretty-search-url/raw/master/pretty-search-url.php
wget -O /home/nginx/domains/$domain/public/wp-content/plugins/pretty-search-url/index.html https://github.com/centminmod/pretty-search-url/raw/master/index.html
wget -O /home/nginx/domains/$domain/public/wp-content/plugins/pretty-search-url/readme.md https://github.com/centminmod/pretty-search-url/raw/master/readme.md
#wget -O /home/nginx/domains/$domain/public/wp-content/plugins/pretty-search-url/LICENSE https://github.com/centminmod/pretty-search-url/raw/master/LICENSE
chown -R nginx:nginx /home/nginx/domains/$domain/public/wp-content/plugins/pretty-search-url
ls -lah /home/nginx/domains/$domain/public/wp-content/plugins/pretty-search-url
cd /home/nginx/domains/$domain/public
wp plugin activate pretty-search-url
wp plugin status pretty-search-url
```

Activate plugin

```
domain=domain.com
cd /home/nginx/domains/$domain/public

wp plugin activate pretty-search-url  
Plugin 'pretty-search-url' activated.
Success: Activated 1 of 1 plugins.
```

Check Status of plugin

```
domain=domain.com
cd /home/nginx/domains/$domain/public

wp plugin status pretty-search-url
Plugin pretty-search-url details:
    Name: Pretty Search Url
    Status: Active
    Version: 0.2.2
    Author: George Liu
    Description: Redirect search to pretty /search/ urls
```

Deactivate plugin

```
domain=domain.com
cd /home/nginx/domains/$domain/public

wp plugin deactivate pretty-search-url
Plugin 'pretty-search-url' deactivated.
Success: Deactivated 1 of 1 plugins.
```

# Enabling WordPress search caching with Cache Enabler

## Cache Enabler 1.6 and newer

Cache Enabler 1.6 added the `cache_enabler_exclude_search` filter that
[issue 83](https://github.com/keycdn/cache-enabler/issues/83) asked for, so no Cache Enabler patch is needed.
This plugin uses that filter to cache `/search/term/` pages, but never a request that still has `?s=`.

Search caching is off until you enable it in `wp-config.php`, above the "That's all, stop editing!" line:

```
define( 'PRETTY_SEARCH_URL_CACHE', true );
// optional limits, defaults shown
define( 'PRETTY_SEARCH_URL_CACHE_MAX_LENGTH', 64 );  // longest term cached, in URL-encoded bytes
define( 'PRETTY_SEARCH_URL_CACHE_MAX_TERMS', 500 );  // no new term is cached once this many are
```

**How the limits work:**
- The term count is the number of entries in the site's `wp-content/cache/cache-enabler/<host>/search/`
  directory.
- A term that is already cached keeps being cached, even at the limit.
- Only the one-segment `/search/term/` path is cached. Search result pages after the first
  (`/search/term/page/2/`) and any other deeper path render in PHP each time.
- Publishing a post empties the directory, and so does Centmin Mod's daily Cache Enabler cron.
- Searches beyond the limits still work; they render in PHP each time.

Rate limiting `/search/` in nginx still helps, because uncached searches cost a PHP render each.

Tested on 2026-12-06 with:
- Cache Enabler 1.8.17 and WordPress 7.1.5;
- Centmin Mod 141.00beta01, on a centmin.sh menu option 22 Cache Enabler site where nginx serves the cached
  files.

Set these two as well. Without them, a search URL that also has a tracking parameter can be cached as a
normal page, or be served one.

1. **Cache Enabler query string exclusion.** Cache Enabler 1.8.17's built-in rule only checks the first
   query parameter, so `?utm_source=x&s=hello` counts as tracking only. In **Settings → Cache Enabler →
   Exclusions → Query strings**, set:

   ```
   /(?:^|&)(?!(?:fbclid|ref|mc_(?:cid|eid)|utm_(?:source|medium|campaign|term|content|expid)|gclid|fb_(?:action_ids|action_types|source)|age-verified|usqp|cn-reloaded|_ga|_ke)(?:=|&|$))[^&]/
   ```

   It excludes any query with a parameter outside Cache Enabler's own tracking list, wherever that
   parameter appears. From SSH:

   ```
   domain=domain.com
   cd /home/nginx/domains/$domain/public
   wp option patch update cache_enabler excluded_query_strings '/(?:^|&)(?!(?:fbclid|ref|mc_(?:cid|eid)|utm_(?:source|medium|campaign|term|content|expid)|gclid|fb_(?:action_ids|action_types|source)|age-verified|usqp|cn-reloaded|_ga|_ke)(?:=|&|$))[^&]/'
   systemctl reload php-fpm
   ```

2. **Centmin Mod nginx tracking map.** `$q_ignorearg` in `/usr/local/nginx/conf/wpcacheenabler_map.conf`
   matches substrings such as `utm`, `ref` and `_ga`. So `/?s=refund` and `/?utm_source=x&s=hello` get the
   cached page for their path. Replace its entries with one anchored regex, which is 1 only when every
   parameter is a tracking parameter:

   ```
   map $args $q_ignorearg {
     default 0;
     "~^(?:(?:fbclid|ref|mc_(?:cid|eid)|utm_(?:source|medium|campaign|term|content|expid)|gclid|fb_(?:action_ids|action_types|source)|age-verified|usqp|cn-reloaded|_ga|_ke)(?:=[^&]*)?(?:&|$))+$" 1;
   }
   ```

   Then run `nginx -t && nginx -s reload`. Notes:
   - The map is shared by every Cache Enabler site on the server.
   - centmin.sh menu option 22 rewrites this file each time it sets up a WordPress site, whatever the cache
     method, so check it after each new site.
   - The test ran this regex for one site, under a different variable name.

## nginx redirect for `/?s=` searches (optional)

WordPress search forms submit to the home page, so nginx can do the `/?s=term` redirect without PHP. On
Centmin Mod, put this in a file included in the HTTPS vhost's `server {}` block, after the
`wpcacheenabler_*.conf` include:

```
set $psu_srch "$request_method $uri?$args";
if ($psu_srch ~ "^(?:GET|HEAD) /\?(?:.*&)?s=([^&]+)") {
  return 302 $scheme://$host/search/$1/;
}
```

- **It only matches `/`.** Keep the plugin active for searches on other paths.
- **Spellings:** nginx passes the term through as sent. A `%20`, lowercase-hex or `*` spelling takes one more
  301 from the plugin to reach its cached page.
- **Speed:** h2load over TLS on loopback, single runs on one test server. The nginx redirect did 151,891
  requests/s at `-c 32`; the plugin's PHP redirect did 683.68 requests/s at `-c 16`.

## Test results (2026-12-06)

All with the two settings above.

| Request | Result |
|---|---|
| `/category/uncategorized/?utm_source=x&s=hello`, plugin inactive | Renders every time and is not cached. The category page stays correct. Before the fixes, it was cached as the category page and showed "Search Results for hello" to every visitor |
| The same, plugin active | 302 to `/search/hello/`. Before: the cached category page, with no redirect |
| `/?s=refund` with `/` cached | Search results, or the nginx 302. Before: the cached home page |
| `?utm_source=x`, `?utm_source=x&utm_medium=y`, `?ref=abc` | Still served from the cache |
| `/search/hello/` | Rendered once, then served by nginx |
| `/search/hello%20world/`, `/search/caf%c3%a9/`, `/search/a*b/` | 301 to `hello+world`, `caf%C3%A9` and `a%2Ab`; one cached file per term |
| Publishing a post | The cached `/search/` pages are deleted, and the next request shows the new post |
| Cache Enabler 1.4.9 | The publish hook's clear call (`dir`) removes the `/search/` tree |

0.2.2 limits, tested on the same site:

| Request | Result |
|---|---|
| `/search/hello/` without `PRETTY_SEARCH_URL_CACHE` | Renders every time, nothing cached; the redirect and the 301 still work |
| `/search/<64 characters>/` and `/search/<65 characters>/`, caching on | The first is cached; the second renders every time |
| `/search/hello+world/` and `/search/caf%C3%A9/`, caching on | Cached |
| Four new terms with `PRETTY_SEARCH_URL_CACHE_MAX_TERMS` set to 3 | The first three are cached; the fourth renders every time |
| A cached term at the limit, its files deleted but its directory kept | Cached again on the next request |
| Publishing a post at the limit | The search cache is emptied, and new terms are cached again |
| `/search/t1/r1/`, `/search/t1/r2/` and `/search/t1/<65 characters>/`, with `t1` cached and `PRETTY_SEARCH_URL_CACHE_MAX_TERMS` set to 3 | Render every time; nothing is cached below `t1`. 0.2.1 cached all three |

## Cache Enabler 1.4.x and older (legacy, 2020)

Wordpress Cache Enabler plugin's advanced Nginx caching configuration with Centmin Mod 123.09beta01 and higher's Wordpress auto installer's Cache Enabler setup as outlined [here](https://community.centminmod.com/threads/caching-search-results-with-standard-centminmod-install.20027/#post-85037) after installing the Pretty Search Url plugin and making the following changes to KeyCDN's Cache Enabler's `cache_enabler.class.php` file to remove `is_search()` cache exclusion:

```
diff -u cache_enabler.class.php-orig cache_enabler.class.php-removesearch 
--- cache_enabler.class.php-orig        2020-07-17 05:33:33.933006105 +0000
+++ cache_enabler.class.php-removesearch        2020-07-17 05:34:17.572342714 +0000
@@ -1407,7 +1407,7 @@
         }
 
         // conditional tags
-        if ( self::_is_index() OR is_search() OR is_404() OR is_feed() OR is_trackback() OR is_robots() OR is_preview() OR post_password_required() ) {
+        if ( self::_is_index() OR is_404() OR is_feed() OR is_trackback() OR is_robots() OR is_preview() OR post_password_required() ) {
             return true;
         }
```

I've posted an issue request on Cache Enabler's Github repo at https://github.com/keycdn/cache-enabler/issues/83 to add support for toggling Wordpress search cache exclusion at the WP admin dashboard level so that we don't need to do the above modifications. Fingers crossed :) Cache Enabler 1.6 added it as the `cache_enabler_exclude_search` filter, which version 0.2 uses.

The 2020 nginx config below is kept for reference. Prefer the rule above, because this config has three
problems:
- `if ($args ~* s=(.*))` also matches other parameters that end in `s`, such as `?ids=5`.
- It copies the rest of the query string into the cached path.
- It uses `index.html` file names, while Cache Enabler 1.4.9 and later write `https-index.html`.

Then in `/usr/local/nginx/conf/wpincludes/cache-enabler.domain.com/wpcacheenabler_cache-enabler.domain.com.conf` where domain of wordpress site = `cache-enabler.domain.com` is generated by centmin.sh menu option 22, reassigning $cache_uri with `/search/wordpres+cache` by changing parts of includes above the initial `set $cache_enabler_uri` to

July 20, 2020 updated config so Nginx takes over from Wordpress redirects so PHP-FPM request is totally bypassed for query string `?s=` requests and specific `/search/` location match so that you can do more specific things in future i.e. rate limit within `/search/` if needed

In `/usr/local/nginx/conf/wpincludes/cache-enabler.domain.com/wpcacheenabler_cache-enabler.domain.com.conf`

change from

```
    # default html file
    set $cache_enabler_uri '${custom_subdir}/wp-content/cache/cache-enabler/${http_host}${cache_uri}index.html';

    # webp html file
    if ($http_accept ~* "image/webp") {
        set $cache_enabler_uri_webp '${custom_subdir}/wp-content/cache/cache-enabler/${http_host}${cache_uri}index-webp.html';
    }
```

to

```
    if ($args ~* s=(.*)) {
      set $cache_uri $request_uri;
      set $check_surl $cache_uri;
      set $cache_uri /search/$1/;
      set $cache_uri_search /search/$1/;
      set $cache_enabler_uri_search '${custom_subdir}/wp-content/cache/cache-enabler/${http_host}${cache_uri_search}index.html';
    }
    location ~ /search/(.*) {
      add_header Search 1;
      set $cache_uri $request_uri;
      set $check_surl $cache_uri;
      set $cache_uri_search $request_uri;
      set $cache_enabler_uri_search '${custom_subdir}/wp-content/cache/cache-enabler/${http_host}${check_surl}index.html';
      try_files $cache_enabler_uri_search $cache_enabler_uri_webp $cache_enabler_uri $uri $uri/ $custom_subdir/index.php?$args;
    }
    add_header Check-Uri "$check_surl";
    add_header Set-Uri "$cache_uri";

    # default html file
    set $cache_enabler_uri '${custom_subdir}/wp-content/cache/cache-enabler/${http_host}${cache_uri}index.html';

    # webp html file
    if ($http_accept ~* "image/webp") {
        set $cache_enabler_uri_webp '${custom_subdir}/wp-content/cache/cache-enabler/${http_host}${cache_uri}index-webp.html';
    }

    if (-f $document_root$cache_enabler_uri_search) {
      set $search_exists $cache_enabler_uri_search;
      return 302 https://$host$cache_uri_search;
    }
    if (!-f $document_root$cache_enabler_uri_search) {
      set $search_exists $cache_enabler_uri_search;
    }
    #add_header Check-File "$search_exists";
```
So now returned header via `Set-Uri` is = `$cache_uri`

```
curl -IL http://cache-enabler.domain.com/?s=wordpress+cache
HTTP/1.1 302 Moved Temporarily
Date: Thu, 23 Jul 2020 07:14:11 GMT
Content-Type: text/html
Content-Length: 138
Connection: keep-alive
Location: http://cache-enabler.domain.com/search/wordpress+cache/
Server: nginx centminmod
X-Powered-By: centminmod
X-Xss-Protection: 1; mode=block
X-Content-Type-Options: nosniff
Check-Uri: /?s=wordpress+cache
Set-Uri: /search/wordpress+cache/

HTTP/1.1 200 OK
Date: Thu, 23 Jul 2020 07:14:11 GMT
Content-Type: text/html; charset=utf-8
Content-Length: 25301
Last-Modified: Thu, 23 Jul 2020 07:10:12 GMT
Connection: keep-alive
Vary: Accept-Encoding
ETag: "5f1937d4-62d5"
Server: nginx centminmod
X-Powered-By: centminmod
Search: 1
Accept-Ranges: bytes

```
direct cached url access
```
curl -I http://cache-enabler.domain.com/search/wordpress+cache/
HTTP/1.1 200 OK
Date: Thu, 23 Jul 2020 07:16:17 GMT
Content-Type: text/html; charset=utf-8
Content-Length: 25301
Last-Modified: Thu, 23 Jul 2020 07:10:12 GMT
Connection: keep-alive
Vary: Accept-Encoding
ETag: "5f1937d4-62d5"
Server: nginx centminmod
X-Powered-By: centminmod
Search: 1
Accept-Ranges: bytes
```

### wrk-cmm with wordpress search cached

Before July 20, 2020 load test with my forked wrk
```
wrk-cmm -t4 -c50 -d20s --latency --breakout http://cache-enabler.domain.com/search/worldpress+cache/
Running 20s test @ http://cache-enabler.domain.com/search/worldpress+cache/
  4 threads and 50 connections
  Thread Stats   Avg      Stdev     Max   +/- Stdev
    Latency     1.01ms    4.16ms  99.65ms   97.01%
    Connect   159.21us   71.17us 288.00us   58.33%
    TTFB        1.00ms    4.16ms  99.64ms   97.01%
    TTLB       10.21us   32.01us  11.02ms   99.97%
    Req/Sec    23.94k     9.82k   45.89k    64.12%
  Latency Distribution
     50%  415.00us
     75%  603.00us
     90%    1.19ms
     99%   10.78ms
  1907359 requests in 20.04s, 35.79GB read
Requests/sec:  95189.83
Transfer/sec:      1.79GB
```
July 20, 2020 updated load test with my forked wrk
```
wrk-cmm -t4 -c50 -d20s --latency --breakout http://cache-enabler.domain.com/search/wordpress+cache/
Running 20s test @ http://cache-enabler.domain.com/search/wordpress+cache/
  4 threads and 50 connections
  Thread Stats   Avg      Stdev     Max   +/- Stdev
    Latency     1.20ms    6.12ms 124.69ms   97.87%
    Connect   179.00us   89.20us 362.00us   62.50%
    TTFB        1.19ms    6.12ms 124.68ms   97.87%
    TTLB       13.37us   59.32us  16.59ms   99.95%
    Req/Sec    26.75k     8.31k   49.59k    65.29%
  Latency Distribution
     50%  304.00us
     75%  576.00us
     90%    1.38ms
     95%    3.66ms
     99%   11.13ms
  2134184 requests in 20.11s, 50.92GB read
Requests/sec: 106140.60
Transfer/sec:      2.53GB
```
Before July 20, 2020 direct query search cached
```
wrk-cmm -t4 -c50 -d20s --latency --breakout http://cache-enabler.domain.com/?s=wordpress+cache             
Running 20s test @ http://cache-enabler.domain.com/?s=wordpress+cache
  4 threads and 50 connections
  Thread Stats   Avg      Stdev     Max   +/- Stdev
    Latency   738.15us    2.44ms 108.60ms   95.81%
    Connect   144.73us   69.16us 280.00us   60.42%
    TTFB      724.86us    2.44ms 108.58ms   95.81%
    TTLB       13.46us   58.63us  14.02ms   99.96%
    Req/Sec    26.26k     6.27k   39.64k    70.00%
  Latency Distribution
     50%  351.00us
     75%  546.00us
     90%    1.21ms
     99%    7.54ms
  2092164 requests in 20.03s, 50.16GB read
Requests/sec: 104448.19
Transfer/sec:      2.50GB
```
July 20, 2020 updated direct query search cached which totally bypasses PHP-FPM if cached file exists
```
wrk-cmm -t4 -c50 -d20s --latency --breakout http://cache-enabler.domain.com/?s=wordpress+cache
Running 20s test @ http://cache-enabler.domain.com/?s=wordpress+cache
  4 threads and 50 connections
  Thread Stats   Avg      Stdev     Max   +/- Stdev
    Latency     0.92ms    2.17ms  50.59ms   90.15%
    Connect     1.06ms  807.10us   2.76ms   58.27%
    TTFB        0.91ms    2.17ms  50.59ms   90.15%
    TTLB        2.17us   39.52us  10.77ms   99.98%
    Req/Sec    51.04k    14.08k   72.57k    64.88%
  Latency Distribution
     50%  147.00us
     75%  321.00us
     90%    3.02ms
     95%    5.94ms
     99%    9.84ms
  4065047 requests in 20.04s, 2.01GB read
Requests/sec: 202841.81
Transfer/sec:    102.72MB
```

### Checking If Wordpress Search Results Are Cached

Example of the cached request file saved on disk at `/home/nginx/domains/cache-enabler.domain.com/public/wp-content/cache/cache-enabler/cache-enabler.domain.com/search/wordpress+cache` for both `index.html` and pre-gzip compressed `index.html.gz`. Centmin Mod Nginx server out of box is configured to serve the pre-gzip compressed version if it detects it exists which can improve Nginx static file serving performance by up to >80x times compared to serving via Nginx's on the fly gzip compression.

```
ls -lh /home/nginx/domains/cache-enabler.domain.com/public/wp-content/cache/cache-enabler/cache-enabler.domain.com/search/wordpress+cache
total 36K
-rw-rw---- 1 nginx nginx  25K Jul 23 07:10 index.html
-rw-rw---- 1 nginx nginx 6.9K Jul 23 07:10 index.html.gz
```

On the Wordpress search result page at `http://cache-enabler.domain.com/search/wordpress+cache/`, the HTML source code footer will have a comment indicating it was cached and pre-gzip compressed by Cache Enabler like

```php
!-- Cache Enabler by KeyCDN @ 23.07.2020 07:10:12 (html) -->
```

### wrk-cmm with wordpress search non-cached

compared to default without wordpress search cache
```
curl -IL http://cache-enabler.domain.com/?s=wordpress+cache                                                                                
HTTP/1.1 200 OK
Date: Thu, 16 Jul 2020 15:46:04 GMT
Content-Type: text/html; charset=UTF-8
Connection: keep-alive
Vary: Accept-Encoding
Link: <http://cache-enabler.domain.com/wp-json/>; rel="https://api.w.org/"
Server: nginx centminmod
X-Powered-By: centminmod
X-Xss-Protection: 1; mode=block
X-Content-Type-Options: nosniff
Check-Uri: /?s=wordpress+cache
Set-Uri: /?s=wordpress+cache
```
Before July 20, 2020 non-cached search at 332 requests/sec
```
wrk-cmm -t4 -c50 -d20s --latency --breakout http://cache-enabler.domain.com/?s=wordpress+cache            
Running 20s test @ http://cache-enabler.domain.com/?s=wordpress+cache
  4 threads and 50 connections
  Thread Stats   Avg      Stdev     Max   +/- Stdev
    Latency   143.66ms   16.60ms 238.90ms   68.44%
    Connect   165.79us   83.37us 334.00us   56.25%
    TTFB      143.60ms   16.60ms 238.79ms   68.47%
    TTLB       63.16us   25.84us   1.19ms   85.77%
    Req/Sec    83.38     14.48   121.00     68.62%
  Latency Distribution
     50%  144.40ms
     75%  154.74ms
     90%  163.80ms
     99%  185.14ms
  6663 requests in 20.02s, 181.04MB read
Requests/sec:    332.85
Transfer/sec:      9.04MB
```
After July 20, 2020 non-cached search at 683.83 requests/sec

```
wrk-cmm -t4 -c50 -d20s --latency --breakout http://cache-enabler.domain.com/?s=wordpress+cache
Running 20s test @ http://cache-enabler.domain.com/?s=wordpress+cache
  4 threads and 50 connections
  Thread Stats   Avg      Stdev     Max   +/- Stdev
    Latency    70.02ms   11.92ms 164.77ms   71.72%
    Connect   162.48us   73.21us 303.00us   58.33%
    TTFB       70.01ms   11.92ms 164.76ms   71.71%
    TTLB        4.24us    1.27us  54.00us   95.82%
    Req/Sec   171.61     17.16   220.00     63.38%
  Latency Distribution
     50%   68.30ms
     75%   76.17ms
     90%   86.80ms
     99%  103.26ms
  13693 requests in 20.02s, 5.67MB read
Requests/sec:    683.83
Transfer/sec:    289.83KB
```

# Custom /search/ cache invalidation cronjob

Centmin Mod 123.09beta01's centmin.sh menu option 22 wordpress auto installer with Cache Enabler caching selected will also generate an optional cronjob to invalidate and remove Cache Enabler cached files from cache and look similar to:

Remove Cache Enabler's cached files every day at 11:16pm (every 24hrs).

```
16 23 * * * echo "cache-enabler.domain.com cacheenabler cron"; sleep 174s ; rm -rf /home/nginx/domains/cache-enabler.domain.com/public/wp-content/cache/cache-enabler/* > /dev/null 2>&1
```

With above `/search/` caching modifications, you could setup a separate `/search/` cache invalidation cronjob which can have a shorter or longer interval than default Cache Enabler cache time. Version 0.2 already clears `/search/` when a post is published; a cronjob still limits how many cached search terms pile up between posts.

For example delete `/search/` cached files every 5 minutes

```
*/5 * * * * echo "cache-enabler.domain.com cacheenabler search cron"; sleep 14s ; rm -rf /home/nginx/domains/cache-enabler.domain.com/public/wp-content/cache/cache-enabler/cache-enabler.domain.com/search/* > /dev/null 2>&1
```