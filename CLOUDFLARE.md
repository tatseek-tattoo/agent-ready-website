# Keeping an agent-friendly site up (Cloudflare free plan)

*The short list. The full case — how we found the bot, the numbers, what failed — is in [BOT-DEFENSE.md](BOT-DEFENSE.md).*

Agent-friendly sites publish many ready links. Enumeration bots love them: ours
walked facet combinations through residential proxies in many countries at up
to a million requests a day, with real browser user agents. The host ran out of
PHP processes and database connections. What fixed it, cheapest first:

1. **Make deep combinations unattractive.** Agent pages link at most two filters
   deep; deeper combinations get `rel="nofollow"` and `noindex`. Queries longer
   than a person would type get a static `400` from the web server before PHP.
2. **Cache agent answers at the edge for a few minutes.** A cache rule for
   `/api/*` and the agent pages that respects the origin's `max-age` (we use
   300 s) turns repeated requests into edge hits. Discovery files
   (`llms.txt`, `/.well-known/*`, sitemaps) can stay at the edge for hours.
   Ordinary pages can live there too, if a change on the server purges them:
   see [STAYING-UP.md](STAYING-UP.md).
3. **Block the pattern, not the agents.** One custom rule: *API or agent path*
   AND *three or more query parameters* AND *a browser user agent* AND *not a
   verified bot* AND *not a `Sec-Fetch-Mode` of `cors`, `same-origin` or `no-cors`*
   AND *not `Accept: text/markdown`* → Block. Real agents send their own user
   agents or Markdown requests; the bots pretended to be Chrome.
4. **Challenge, don't block, people-facing search.** A managed challenge on
   search and filter URLs with browser user agents stops scripts and lets people
   through. Never challenge API, MCP or agent pages: an agent cannot solve it,
   and say so in your `llms.txt`.
5. **Rate-limit per client, exempt verified bots.** 50 requests per 10 seconds on
   the whole site except images, styles and the admin (at first only API and MCP); `cf.client.bot` is excluded so search engines are not throttled.
6. **Expect the bot to step under your threshold.** Ours came back with two
   parameters instead of three, from one country we have no audience in. We
   added that country to the API rule for browser user agents only, instead of
   lowering the count for everyone.
7. **Block training-only crawlers by name** where `robots.txt` is ignored, and
   keep answer-engine fetchers (the ones that fetch a page because a person
   asked) allowed.

Five custom rules is the free-plan limit. Write each rule so it can be read
aloud as one sentence; you will be debugging it at night.

Before writing the next rule in an outage, check that traffic reaching the
origin actually grew. Ours once did not: the host's Redis had failed, and a
"graceful" object cache was recomputing everything (see "When it isn't the
bots" in [BOT-DEFENSE.md](BOT-DEFENSE.md)).

Test with a real browser *and* an automated one: an embedded automated browser
never passes a challenge, which can look like an infinite "verifying you are
human" loop although people are fine.
