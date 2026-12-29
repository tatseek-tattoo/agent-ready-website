# Defending an agent-friendly site from the bots it attracts

**A small catalogue site invited AI assistants in. A million requests a day followed, most of them not from assistants.
This is how we told them apart and kept the site up on a free Cloudflare plan and shared hosting, with numbers.**

*TatSeek, December 2026. Everything below runs on an ordinary WordPress site on shared hosting (24 cores shared with
other accounts, a fixed limit of PHP processes) behind Cloudflare's free plan.*

---

## The trap

To be useful to AI assistants, a catalogue publishes **many ready links**: pages per style, city, placement,
pre-built filter URLs on agent pages, Markdown versions, a JSON API, an MCP server. Browsing assistants open only
links they have already seen, so every next step has to be a link.

Every one of those links is also a door for an enumeration bot. Filters multiply: 30 styles × 100 subjects ×
40 placements × 50 cities is already six million URLs, and none of them is in any cache. Each one costs a PHP
process and several database queries. A site that answers agents well is, by construction, a perfect map for a
combinatorial crawler.

What it looked like for us:

| | |
|---|---|
| Requests at the CDN, one week | **5.73 million**, of which 4.94 million stopped at the edge |
| Peak, one day | about **1 million** requests |
| One crawl wave | 1,295 requests in 10 minutes from **1,223 IP addresses** |
| One day of one bot | about **66,000** distinct filter combinations |
| Named AI agents and search crawlers, one day | **44,558** requests (the ones we want) |
| Anonymous "browsers" on the catalogue, one day | about **70,000** requests |
| Server load during all of this | load average **0.3** on 24 cores |

The load average is the misleading number. The machine was idle; the **account's process limit** was not.
When a burst of uncached combinations arrived, every PHP slot was taken and the host answered with its own
500 page for a minute: 256 errors in one minute, for everyone, **Googlebot included**. Search Console then
listed 142 pages as "Server error (5xx)" and failed our validation. Nothing was "down" on any monitor.

## Rule zero: never defend by blocking agents

Every fix below targets a **pattern of behaviour**, not "AI". The bots we want:

- **Answer-time fetchers** (`ChatGPT-User`, `Claude-User`, `Perplexity-User` …): a person asked, the assistant opens
  your page now. This is the traffic that turns into citations and visitors.
- **Search indexers for assistants** (`OAI-SearchBot`, `Claude-SearchBot`, `PerplexityBot`, `Applebot`, Meta's
  `meta-webindexer` …) and classic search engines.
- **Anything acting for a person that does not announce itself.** Some assistants publish no crawler name at all;
  you only see the people they send.

So: no challenge on the API, MCP or agent pages (an agent cannot solve one), no daily quotas, no "block everything
with `bot` in the user agent". Training-only crawlers are a separate decision (we disallow them in `robots.txt`).

## How to tell the impostor from a person

The bot that hurt us looked like an ordinary desktop browser: recent Chrome on Linux and Firefox on Windows,
real browser headers. It passed Cloudflare's Managed Challenge. It rotated through thousands of residential
IPs. What gave it away was **what it did**, not what it said:

1. **A Referer no person can send.** About 99 % of its requests to catalogue pages with three or more filters
   carried the Referer `https://tatseek.com/`, the bare home page. A person cannot produce that: the site sends
   `Referrer-Policy: strict-origin-when-cross-origin`, so a click inside the site reports the **full URL** of the
   page it came from, and the home page has **no link** with three or more filters. A person who pastes a URL sends
   no Referer at all. A forged Referer that is too tidy is a signature.
2. **It never loads the page's CSS or JavaScript.** 276 asset requests against ~70,000 page requests. A browser
   that renders pages loads them. (It also means it never runs your analytics tag, which is the good news.)
3. **Many IPs, few requests each.** 4,035 addresses, 21 requests per address on average. Per-IP rate limits
   never fire. Count per pattern instead.
4. **It forges search-engine Referers too.** Some of its requests carried `https://www.google.com/` and showed up
   in Google Analytics as "organic search" with 3 % engagement: 159 fake organic sessions in one day. If your
   organic traffic jumps and engagement collapses, check the server log before celebrating.
5. **It only asks for combinations nobody else asked for.** Every request misses every cache. Human traffic
   repeats; enumeration does not.

How to find your own signature: take one day of access log, keep requests with 3+ query parameters, and count
them by user agent family × Referer × whether the same IP ever fetched a `.css` file. The bot's group stands out
in minutes.

## The layers, cheapest first

### 1. Don't publish the infinite part

- Agent pages link **at most two filters deep**. Deeper combinations are `noindex` and their links `nofollow`.
- "More like this" pagination (`?pnum=2, 3, …` under every photo, thousands of photos) was a second infinite
  space: 13,000 crawler requests and 1.3 GB a day. `Disallow: /*?pnum=` for indexing crawlers and `rel="nofollow"`
  on the "next" link; people still get infinite scroll.
- Search queries longer than a person would type get a static **400 from the web server**, before PHP starts.

### 2. Tell honest crawlers where not to go

`robots.txt` traps for indexing crawlers: deep combinations, free-text search, login redirects, pagination.
Honest crawlers (Googlebot, Bingbot, assistants' search indexers) obey within a day or two, and that alone
removed tens of thousands of requests. Give each training crawler **its own group**: a `User-agent` line
followed by its own rules. Several `User-agent` lines over one block are legal, but some validators misread them.

### 3. Cache what can be cached, at the edge

- Agent answers (`/api/*`, agent pages): edge cache 5 minutes, respecting the origin's `max-age`.
- Discovery files (`llms.txt`, `/.well-known/*`, sitemaps): 2 hours.
- Article pages for people: 2 hours (the free plan's minimum for an override), only without query string, only
  without a login or comment cookie, and **never for `Accept: text/markdown` or JSON**. Our pages answer
  Markdown to agents at the same URL; a cache that ignores `Vary: Accept` will happily serve Markdown to a
  browser. We learned that the hard way once.

Before: 1.1 % of requests hit the edge cache.

### 4. Block the pattern at the edge

Cloudflare's free plan gives five custom rules. Write each so it can be read aloud as one sentence.
The ones that matter here:

- **API impostor:** API path AND 3+ query parameters AND a browser user agent AND not a verified bot AND a
  top-level navigation (`Sec-Fetch-Mode: navigate`) AND not `Accept: text/markdown` → **Block**. Real agents send
  their own user agents; scripts and WebMCP calls from your own pages send `cors` or `same-origin`.
  Our first version exempted `Sec-Fetch-Site: same-origin`, which let the bot through: it *was* a browser on our
  own pages. "From my page" does not mean "from my code".
- **Forged-Referer catalogue walker:** Referer exactly equal to the home page AND a catalogue or agent-page path AND
  three or more parameters AND not a verified bot → **Block**. Block rather than challenge, because the bot passes
  the challenge and a person cannot produce this request.
- **People-facing search and filters:** Managed Challenge for browser user agents on deep filter combinations.
  This stops scripts and lets people through. Never on API, MCP or agent pages.
- **Named crawlers that bring nothing:** block by user agent, but leave `robots.txt` reachable so they can read
  why.
- **Expect the bot to step under your threshold.** A week after the API rule went live ("3+ parameters"), the same
  kind of traffic came back with exactly **two**: `?mood=cute&q=<an artist's name>`, a browser user agent, the
  Referer of our own agent page, almost all from one country where the site has no audience (19,000 requests a
  day; 89,000 in a week). Counting parameters is a moving target. We extended the rule rather than lowering the
  count for everyone: that country AND an API or agent path AND any query AND a browser user agent AND not a
  verified bot → Block. Named agents and verified crawlers from there are still served.

Wildcard matching (`http.request.uri.query wildcard "*&*&*"`) works on the free plan and is enough to count
parameters; regular expressions need a paid plan.

### 5. Rate-limit by path, exempt verified bots

50 requests per 10 seconds on the API, MCP and the search endpoint, with `cf.client.bot` excluded so search
engines are never throttled. This catches loops, not rotating proxies; that is what layer 4 is for.

### 6. Keep a fallback at the origin

The same API impostor filter lives in `.htaccess`, so a request that reaches the server directly still gets a 403
before PHP. A small cron job reads the log every few minutes and records 5xx bursts and Cloudflare 522s with their
Ray IDs. Without it we would have learned about the 500s from Search Console, a week later.

If the site uses a persistent object cache (Redis, Memcached), put a **circuit breaker** in front of it. See the
next section for why.

## When it isn't the bots: a cache that fails softly

On 17 December the site answered 429 to everyone for seven hours, and the first suspect was, again, a bot. The
numbers said otherwise: the edge was sending the origin **2,500–5,500 requests an hour, fewer than the day before**,
when 4,000–6,000 an hour had been fine. The load average stayed at 0.2.

The cause was in the PHP error log. At 07:52 UTC the host restarted its shared Redis, the socket directory was
recreated, and our account lost permission to the socket. The WordPress object-cache drop-in is configured to fail
"gracefully": the site stays up, but nothing is cached, so every request recomputes every transient, related-photos
list and statistic. Requests got slower, held their PHP slots longer, and the account's fixed process limit filled
up. The bots that were already there finished it off.

Re-reading our logs afterwards, the incident of 9 December had started the same way, at **07:52:17 UTC**. Then the
socket came back after 40 minutes; this time it did not. We had blamed that one on the bot alone.

What we changed:

- **First question in an outage: did traffic to the origin actually grow?** Compare requests that reach the origin
  (cache status miss, dynamic, bypass) hour by hour with yesterday. Cloudflare's GraphQL Analytics API gives this on
  the free plan (`httpRequestsAdaptiveGroups` by `datetimeHour` and `cacheStatus`); query string and Referer are
  not available there, so take those from the origin's access log. If origin traffic is flat, look inside.
- **A soft-failing cache is worse than no cache.** With the cache switched off cleanly, transients go to the
  database and are reused; with a "graceful" broken cache, nothing is reused at all.
- **A circuit breaker in `wp-config.php`.** On the first cache error, write a flag file; while the flag exists,
  start WordPress with the object cache off. Once a minute one request probes the socket. When it answers, remove
  the flag and flush the cache once, because it missed every write while it was off. Nothing is checked while the
  cache is healthy:

```php
$flag = __DIR__ . '/wp-content/redis-down.flag';
$off  = false;
if ( is_file( $flag ) ) {
	$off = true;
	if ( time() - (int) @filemtime( $flag ) >= 60 ) {
		@touch( $flag );                       // only this request probes
		$s = @stream_socket_client( 'unix:///path/to/redis.sock', $en, $es, 0.3 );
		if ( $s ) {
			fclose( $s );
			@unlink( $flag );
			$off = false;
			$GLOBALS['wp_filter']['plugins_loaded'][1][] = array(
				'function' => function () { wp_cache_flush(); }, 'accepted_args' => 0 );
		}
	}
} else {
	// pre-registered before plugin.php loads; the Redis Object Cache drop-in fires this on errors
	$GLOBALS['wp_filter']['redis_object_cache_error'][10][] = array(
		'function' => function () use ( $flag ) { @touch( $flag ); }, 'accepted_args' => 0 );
}
define( 'WP_REDIS_DISABLED', $off );
```

- **Shared limits mean shared outages.** A second site on the same hosting account went down with ours. While
  overloaded, the host also switched on its own JavaScript "are you human" check for that site, which browsers pass
  silently and crawlers receive as a 409. It disappeared when the load did. Monitor neighbouring sites with a
  non-browser user agent too.

## What not to do (we tried)

- **An IP allowlist at the origin.** "Allow only Cloudflare IPs" in `.htaccess` failed because the host already
  rewrote the client IP. The whole site answered 403 for three days.
- **Daily quotas per user agent.** They punish the agents you want on the day they need you most.
- **Challenge on agent pages.** An automated browser never passes one; it looks like an endless "verifying you are
  human" loop, while people are fine. You will not notice until an assistant says it cannot open your site.
- **Assuming it is the bots.** Two of our outages began with the host's cache, not with traffic. Check origin
  traffic against yesterday before writing the next rule.
- **Trusting analytics.** JavaScript-running crawlers become "users from one city with zero engagement". Gate the
  tag for crawler user agents and `navigator.webdriver`, and keep your own server-side counters
  ([MEASURE.md](MEASURE.md)).

## Measuring whether it worked

Count before and after, from the same sources:

| Signal | Before (14–15 December 2026) |
|---|---|
| Host 500/503 answers per day | 297 – 855 |
| Anonymous "browser" requests to the catalogue per day | ~70,000 |
| Crawler requests to `?pnum=` per day | 13,085 |
| Share of requests served from the edge cache | 1.1 % |
| Median origin response | 433 ms (p95 1.9 s, p99 5.6 s) |
| People sent by AI answers, 7 days | 416 |

The last row is the one that matters: defence is only right if the number of people sent by AI answers does
not fall.

## After one week

Measured 16–22 December 2026, same sources.

| Signal | Before (14–15 Dec) | After (16–22 Dec) |
|---|---|---|
| Requests at the edge, 7 days | 5.7 million | 2.4 million, 1.45 million of them stopped at the edge |
| Share of requests served from the edge cache | 1.1 % | 8.8 % |
| Crawler requests to `?pnum=` | 13,085 a day | about half now get a 301 to the cached photo page |
| Host 500 answers | all day, 297 – 855 a day | in short bursts only, during our own imports and cache purges |
| People sent by AI answers, 7 days | 416 | **312** |

**The bot rules worked; the last row fell anyway, and not because of them.** The day after the rules went live
was the best day so far (88 people from AI answers). The fall started on 18 December, the day after the host
restarted its object cache and the site answered 429 and 500 to everyone for seven hours
([When it isn't the bots](#when-it-isnt-the-bots-a-cache-that-fails-softly)). ChatGPT opened our pages while answering people about
250 times a day before and about 90 times a day after; at the same time its search crawler (`OAI-SearchBot`)
re-read the site five to ten times more often than usual. Our reading: an assistant that gets errors for a few
hours uses the site less for days, and checks it again before it trusts it.

**A week later (22–28 December) it had not come back:** 213 people from AI answers in seven days, 47 of them on the
last day. Christmas week may be part of it, so we don't put a number on how long an outage costs.

What we changed after that week:

- **A full cache purge under bot traffic is an outage of its own.** After a purge every page is rebuilt at once
  while bots keep coming, and the host runs out of database connections. Purge only the pages you changed.
- **Imports and deploys never run at the same time.** Both of our 500 bursts that week were one of each.
- **Watch the assistant's own crawler, not only people.** About 6 % of `OAI-SearchBot` requests on 22 December
  still got 429 from the host's process limit, when it asked for dozens of uncached pages in the same second.
  Since 23 December it gets cached HTML from the edge, and so does everyone else on ordinary pages:
  [STAYING-UP.md](STAYING-UP.md).

We will add the recovery, or the lack of it, here.

---

Related: [CLOUDFLARE.md](CLOUDFLARE.md) (the short version of the rules) ·
[MEASURE.md](MEASURE.md) (counting people, agents and "sent by AI") ·
[README](README.md) (the whole story of making the site agent-ready).
