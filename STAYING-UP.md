# Staying up on shared hosting: edge HTML, purges, and one rebuild at a time

**[BOT-DEFENSE.md](BOT-DEFENSE.md) is about traffic you don't want. This page is about surviving the traffic you do
want, plus your own deploys, on a host with 25 database connections.**

*TatSeek, 23 December 2026. WordPress on shared hosting behind Cloudflare's free plan. The numbers are from the day we
made the changes; a week's result will be added here, good or bad.*

---

## Why a small site falls over with an idle CPU

Shared hosting has limits you don't see on the load graph: ours are **25 database connections** and a fixed number of
PHP processes for the whole account. The load average stayed under 1 while the site answered 429 and 500.
In the worst two hours or so (most of it with the host's Redis down), **24.6 %** of the requests that reached the server failed.

Upgrading the plan was the obvious answer, so we asked the host's support: the larger shared plans do not guarantee more
of either. The only thing left was to need fewer.

## 1. Let the edge answer for ordinary pages

54 % of the requests reaching our server were plain pages with no query string, all uncached at the edge: Cloudflare
does not cache HTML unless you tell it to.

| Page | First request (built by the server) | Repeat (from the edge) |
|---|---|---|
| Home | 0.78 s | 0.15 s |
| List of studios | 2.69 s | 0.16 s |
| List of artists | 0.72 s | 0.17 s |

*One measurement each, from one place. Treat it as the order of magnitude.*

**Which requests may be cached.** All of these at once: `GET`, empty query string, a known page path, no login or
comment cookie, no `Accept: text/markdown` or JSON, and not a `*-User` agent. The last one is a choice: when an
assistant opens a page for a person, we want it fresh, and we want to count it.

**Let the server set the lifetime.** The cache rule says "use the origin's header", and the origin decides:

```apache
# only for pages PHP already marked as cacheable; no-store / private pages never match
Header onsuccess set Cache-Control "public, max-age=0, must-revalidate"            "expr=..."
Header onsuccess set Cloudflare-CDN-Cache-Control "public, max-age=7200, stale-if-error=86400" "expr=..."
Header onsuccess set Cache-Tag "site-html"                                          "expr=..."
```

- `Cloudflare-CDN-Cache-Control` is read by Cloudflare only. The browser gets `max-age=0` and asks every time.
- **Check what your cache plugin tells browsers.** Ours sent `max-age=7200`. A visitor kept an old page for two hours
  after a deploy, and no purge anywhere could fix it, because the copy was in their browser.
- `stale-if-error` should show the last good copy while the origin answers 5xx. We have not seen it work in a real outage yet.
- An older rule of ours used a fixed edge lifetime. It would have kept an **error page** for two hours just as happily.

## 2. Purge automatically, and check that the purge works

A long edge lifetime is only safe if a change on the server clears the edge. A small plugin of ours listens to the page
cache's own purges and repeats them at Cloudflare, with a token that can do nothing except purge this one zone.

**The trap: purge by URL answered `success` and the old page stayed.** Our pages send `Vary: Accept`, because the same
address serves Markdown to agents; we think that is why, but have not proved it. Purge **by prefix** and **by tag**
worked at once. So test it like this, and don't trust the API's answer:

1. Request the page twice, until `cf-cache-status: HIT`.
2. Purge it.
3. Request it again. `MISS` means it worked. `HIT` with a growing `age` means it did not.

4. Repeat this for a **single page**, not only for "purge everything". Ours passed the full purge and silently skipped
   single pages: the host's cache plugin called a different address than its code suggests, and our listener ignored it.

One more trap in the same plugin: purging one page sent a request for **every image in it**. On a list with thousands of
images the purge hung. We now delete the saved file first.

Purge the pages you changed. After a change to a shared template, purge everything and then warm the ~40 most used
pages **one at a time** (27 seconds for us), so that visitors don't rebuild them all at once.

## 3. One rebuild at a time

The edge does not cover everything: agent pages with filters, the API and first visits still reach PHP. Half an
hour after the edge cache went live, we published a new studio. That reset the prepared lists (search index,
entity map, site totals), every request rebuilt them at the same moment, and all 25 connections were gone:
**23 answers of 500 in 17 seconds**.

The fix is an old idea, *serve stale while one request revalidates*, applied to WordPress transients:

- the first request that finds a heavy list missing takes a lock and rebuilds it;
- everyone else gets the **previous copy** from a file, at once. Nobody waits: a waiting request holds a connection too;
- a lock older than 45 seconds is ignored, and a copy older than two days is not used.

Test: three lists reset, eight simultaneous requests. All answered 200; one took 3.3 s, seven took 1.1 s. Later the same
day the whole cache was purged on the live site: 562 requests in the next five minutes, no errors.

It needs no change to the code that builds the lists, only two WordPress hooks per list:
**[templates/one-rebuild.php](templates/one-rebuild.php)**.

**Leave out anything that must change at once.** Our list of hidden photos is not in it: a photo that has just been
hidden must not come back for even a few seconds.

## 4. Clean up after your cache

With Redis on, WordPress keeps transients there and **stops cleaning the ones left in the database**. Every Redis outage
leaves another layer behind. We found 78,186 temporary rows (218 MB) in `wp_options`, a table every request reads; 31,349
had expired. After an hourly clean-up in small portions: 15,481 rows, 24 MB.

Also stop writing short-lived answers to the database while Redis is down. An API answer that lives five minutes is
cheaper to compute again than to store in the table that is already the bottleneck.

## 5. Make your own scripts polite

That morning's outage began with our own work, not a bot. An SSH session dropped, the import looked dead, and we
started it again. The first copy was still running, invisible in the process list, and both cleared the whole page cache
after every item they published.

- **A lock file per job.** The second copy says `BUSY` and exits.
- **Clear the cache once, at the end**, not after every item.
- **Look at the site between items.** On 429, 5xx or a slow answer, pause.
- **Keep your own audits under 3 requests a second**, or your own rate limit will block you.

## 6. Look for the plugin that multiplies your visitors

We found this one last, by reading the server log after a PageSpeed test: the test's "phone" had asked for up to
**170 pages in one second**, and most of the errors in that hour were answers to it.

Our host's WordPress plugin (Bluehost's, in its performance module) has a *link prefetch* feature. On phones ours was
set to `"mobileBehavior":"viewport"`: download every page whose link is visible on the screen. On a catalogue that is
dozens of pages per view. A real person who came from ChatGPT caused **38 page requests in 18 seconds**, close to the
rate limit we had just set for bots.

We removed the script and kept WordPress's own prefetch, which starts when a link is pressed. The same test then made 4
requests, and a full cache purge right after passed with 328 requests and no errors.

To check your own site: view the source and search for `LP_CONFIG`, `linkprefetcher`, `prefetch`. Then open one page on a
phone and count the requests that reach the server.

```php
// wp-content/mu-plugins/no-host-prefetch.php
add_action( 'wp_enqueue_scripts', function () { wp_dequeue_script( 'linkprefetcher' ); }, 9999 );
```

## 7. Watch it from outside, past the edge

Once the edge serves your home page, a monitor on the home page **stays green while the server is down**. Add a second
check that has to reach the server: a page with a query string that your cache rule skips, and an API address that skips the cache too.
A free monitor every five minutes is enough.

Then look at **real visitors**, not only the lab score. On 23 December PageSpeed gave our home page 99 on mobile, and the
same report said *Core Web Vitals: failed*: over 28 days real phones waited 1.4 s for the first byte and saw the main
content after 2.7 s (the limit is 2.5 s). The lab test had just hit the edge; the visitors of the past month had not.
The 28-day figure is the one we will compare in January.

Free checks we ran that day: [PageSpeed Insights](https://pagespeed.web.dev/), [check-host.net](https://check-host.net/)
(does it open from other countries), [MDN Observatory](https://developer.mozilla.org/en-US/observatory) (security headers),
[SSL Labs](https://www.ssllabs.com/ssltest/) (certificate and TLS).

## What we decided not to do

- **Delay the return of Redis after an outage.** The log showed each outage ending once, with no flapping. A mistake in
  `wp-config.php` takes the whole site down; the gain did not justify it.
- **Block the last crawler that walks two filters at a time.** 8,338 requests in 4.5 hours from 3,120 subnets. It would
  save a few per cent of load, and some of those networks look like clouds that assistants use too.
- **Split our longest list into pages, for now.** 3 MB of HTML is only 287 KB over the network, so we first left it
  alone. A lab test the same evening disagreed: 77 on mobile and 580 ms of blocking, because the phone still has to
  parse all of it. Measure both the compressed size and the parsing. We fixed it that night: the first 40 cards are complete, the other
  815 are one line each (name, city, styles, links, filter attributes), and their photos come from a static JSON file when
  the visitor gets near. 3.05 MB became 1.27 MB, the score 92, blocking 40 ms. Every artist is still linked in the HTML.

---

Related: [BOT-DEFENSE.md](BOT-DEFENSE.md) · [CLOUDFLARE.md](CLOUDFLARE.md) · [CHECKLIST.md](CHECKLIST.md) · [README](README.md)
