# Agent-ready website: field notes with real numbers

**A 100/100 agent-readiness score takes an afternoon. Getting AI assistants to send you people takes something else. This repo shows both, measured on a live site.**

<table>
<tr>
<td width="50%" valign="top"><b>1. Cloudflare test</b><br>
Cloudflare's own checker, <a href="https://isitagentready.com/">isitagentready.com</a>, run on tatseek.com:
100/100, Level 5 "Agent-Native".</td>
<td width="50%" valign="top"><b>2. Blind comparison in ChatGPT</b><br>
GPT was asked to compare tattoo platforms for AI-agent use, blind: a fresh chat with no
memory and no context about the project: 99/100.
</td>
</tr>
<tr>
<td><img src="images/cloudflare-isitagentready-tatseek-100.png" alt="Cloudflare isitagentready.com — tatseek.com: 100/100, Level 5 Agent-Native"></td>
<td><img src="images/chatgpt-answer-tatseek-99.png" alt="ChatGPT platform analysis: TatSeek 99/100 — JSON API, OpenAPI, MCP server, WebMCP, llms.txt and AGENTS.md, Markdown pages, tattoo ontology, data provenance"></td>
</tr>
</table>

*Both December 2026, full phone screenshots.*

[TatSeek](https://tatseek.com/) is a small, independent catalogue of real tattoo work: an ordinary WordPress
site on shared hosting behind Cloudflare's free plan, no framework, no paid tools.
Other repositories show you how to reach the score. This one shows **what happened after**:
which steps brought visitors, which only moved the score, and what broke on the way.

## Who this is for

- You run a **content or catalogue site** (listings, recipes, products, places, docs) and want ChatGPT,
  Claude, Perplexity or Copilot to use it as a source and link people to it.
- You want **copy-ready files** (`robots.txt`, `llms.txt`, `AGENTS.md`, `/.well-known/*`) and a
  `curl` check for each, not a theory of "GEO".
- You are on **shared hosting or a free CDN plan** and cannot afford to be taken down by the bots
  that agent-friendly sites attract.

## Give it to your AI agent

Send your assistant the link to this repository: [AGENTS.md](AGENTS.md) tells it which file fits the task.
**Adapted for agents so far:** [measuring AI traffic](https://github.com/tatseek-tattoo/measure-ai-traffic/blob/main/AGENTS.md), with steps, code, test cases and a done-when list.
The other guides are written for people.

## What it brought, in numbers (30 days to 28 December 2026)

| Signal | Value | Where it comes from |
|---|---|---|
| Visits from AI answers | **≈ 1,560** | Referrer or `utm_source` = chatgpt.com / perplexity.ai / gemini, own counter |
| Clicks from Google search (28 days) | ≈ 300, of 50,500 impressions | Google Search Console |
| … of them from AI Overviews and AI Mode | ≈ 70, of 5,100 impressions | Search Console → Generative AI features |
| Pages opened *live* by assistants while answering someone | ≈ 4,500 | `ChatGPT-User`, `Claude-User`, `Perplexity-User`… |
| Times Copilot cited the site (3 months) | 369 | Bing Webmaster Tools → AI Performance |
| Calls to the site's MCP server (30 days) | ≈ 600 tool calls | server counter |
| Catalogue reached by AI crawlers at least once | 100 % | photos, artists, studios, guides |

Six days earlier the same table read 1,850 visits, 250 Google clicks, 3,800 live fetches and 189 Copilot citations.
Not all of it went up: people sent by AI answers fell from 312 to 213 a week. The fall began the day after a 7-hour
outage on 17 December, and the Christmas week may be part of it.
See [BOT-DEFENSE.md → After one week](BOT-DEFENSE.md#after-one-week).

Live, always-current counters: [tatseek.com/stats](https://tatseek.com/stats/).
The site is young, so treat these as one honest data point, not a law. How young:

| Date (2026) | What happened |
|---|---|
| 31 August | Domain `tatseek.com` registered (public RDAP record) |
| 28 September | Our agent counter starts logging |
| 29 September | First live fetch by `ChatGPT-User`, an assistant opening a page while answering someone |
| 2 October | First person arriving from a ChatGPT answer, **one month after the domain existed** |

No backlinks, no ads, no domain history. Google search sends about 250 clicks a month so far,
while assistants were already sending people within a month. They read structure, not age.

## What moved people vs what only moved the score

| Step | Score | Visitors | Our verdict |
|---|---|---|---|
| Plain-HTML "agent pages" where every next step is already a link | — (not checked) | **high** — most live fetches land here or on normal pages | Do first. Browsing assistants open only links they have seen. |
| Good `<title>`, JSON-LD and one clear answer per page | — | **high** — ChatGPT sends people to individual item pages | Still the core. |
| `llms.txt` that starts with "how to reach us" | small | medium — read by assistants and tools, not by search | Cheap, worth it. |
| Markdown by `Accept: text/markdown` | counts | low so far | Cheap; watch your caches (see mistakes). |
| MCP server + registry listing | counts | low traffic, **high-quality use** (developers, Claude Code) | Worth it if you have structured data. Since Dec 2026 also in the [Claude connector directory](https://claude.ai/directory/tatseek): one click to add, no config. |
| `api-catalog`, agent-skills index, MCP server card, WebMCP | counts | none measurable yet | Do them for discovery, expect nothing directly. |
| OAuth / auth discovery on a read-only site | counts | none | **We don't publish it**: nothing to authorise, it would mislead agents. |

## The basics (everyone covers these — one line each)

`robots.txt`, `sitemap.xml`, `llms.txt`, JSON-LD, Markdown by `Accept: text/markdown`, `Link` headers,
`/.well-known/api-catalog`, an MCP server card. Copy-ready versions are in [templates/](templates/) and each has a
`curl` check in [CHECKLIST.md](CHECKLIST.md). Two things we do differently:

- **`robots.txt` with one group per bot**, each repeating the full rules plus a `Content-Signal: search=yes, ai-input=yes, ai-train=no` line.
  Several checkers and some bots read only their own group and ignore `*`; a short file passes the score and still leaves those bots guessing.
  We also split each vendor's *answer* bot from its *training* bot (e.g. `ChatGPT-User` and `OAI-SearchBot` allowed, `GPTBot` disallowed). See [templates/robots.txt](templates/robots.txt).
- **`llms.txt` starts with how to reach the site, not with a list of features** (the access ladder below), followed by working example URLs.

## What is not on the surface

### 1. The access ladder: tell each assistant which kind it is

An assistant reaches your site in one of five ways, and each needs a different door:

| It can… | Example | Give it |
|---|---|---|
| call tools | Claude with MCP, Claude Code, Cursor | an MCP server with typed answers |
| fetch any URL | API clients, coding agents | a JSON API without a key, OpenAPI |
| open only links it has already seen | ChatGPT browsing, Perplexity | **plain-HTML agent pages where every next step is already a link** |
| only use a search engine | most answer engines on a cold start | normal pages that rank, with JSON-LD |
| not reach you at all | — | nothing; don't waste effort |

Say this in the first lines of `llms.txt`, `AGENTS.md` and a short hidden block at the top of every page.
Our access log showed ChatGPT never opening `/wp-json/` or any URL it had not seen in a page — that is why tier 3 matters most.

### 2. Agent pages: pre-built links instead of a query language

A browsing assistant cannot type `?style=x&city=y` unless it has seen that link. So every agent page lists the
next moves as ready links: *narrow by style*, *same thing in another city*, *next page*, *open the record*.
On our site, after the home page, the agent pages are the pages assistants open most often while answering someone. Cap the depth (see mistake 4) or
bots will walk every combination.

### 3. Two views of one fact

Keep the human view and the agent view apart instead of writing one for both: a nice map link for a person,
exact `geo` in JSON-LD; a "Book" button for a person, a `ReserveAction` in markup; an estimate shown as
"about 3 hours" to a person and as `{value, low, high, basis}` to an agent. Write in `AGENTS.md` what an
**empty field** means (unknown, not "no") and what is an **estimate**, so assistants stop inventing.

### 4. Defending a free-plan site from the bots you invited

Agent-friendly sites are a map for enumeration bots: about a million requests a day for us, mostly "browsers" walking
filter combinations through thousands of residential IPs, until the host's process limit gave Googlebot 500s.
What held: never block the named agents; find the bot by what no person can do (a forged home-page Referer on deep
filters, no CSS ever loaded), block that pattern at the edge, cache what can be cached, rate-limit by path, not by IP.
The full case with numbers and copy-ready rules — **[BOT-DEFENSE.md](BOT-DEFENSE.md)**; the short rule list — [CLOUDFLARE.md](CLOUDFLARE.md).
The other half, surviving the traffic you *do* want and your own deploys on 25 database connections (pages from the edge,
purges that really purge, one rebuild at a time) — **[STAYING-UP.md](STAYING-UP.md)**.

### 5. Measuring what matters (ready to hand to your AI agent)

Count four things separately: **training crawls**, **search indexing**, **live answer fetches** (`*-User` agents opening a page
while answering someone) and **people sent by AI answers** (referrer or `utm_source`). Ordinary analytics misses the first three and counts scripted
browsers as people. **[measure-ai-traffic](https://github.com/tatseek-tattoo/measure-ai-traffic)** explains the method, its limits and our mistakes, and comes with
a script that builds the report from an ordinary access log.
Citations themselves are visible only in the vendors' reports, such as Bing Webmaster Tools' AI Performance.

### 6. Two agent pages: a short front door and a long reference

[/for-ai-agents/](https://tatseek.com/for-ai-agents/) is the front door: the access ladder, what each field means,
ready links into every section, live counts. It grew to about 4,000 words, and assistants started skimming it.
We moved the long parts word for word to [/for-ai-agents/reference/](https://tatseek.com/for-ai-agents/reference/)
(limits, every interface, reading rules, meaning fields, composition fields), each under its own anchor, and left
a 1–4 line summary with a link on the front page (−38 % words, nothing deleted). One page answers "what can I do here",
the other "exactly how". Section pages (`/for-ai-agents/tattoos/`, `/artists/`, `/studios/`, `/guides/`,
`/vocabulary/`…) are where the pre-built links live.

### 7. DNS: DNSSEC so the agent records count

Checkers like isitagentready.com look for **DNS-AID** records, which tell an agent from DNS alone where your
catalogue and MCP server are:

```
_index._agents.example.com    HTTPS  …
_mcp._agents.example.com      SVCB   …
_catalog._agents.example.com  TXT    "url=https://example.com/.well-known/ai-catalog.json"
```

Adding them in Cloudflare takes minutes. They only pass if the zone is **DNSSEC-signed and validated**,
and that took a day. Cloudflare signs the zone, but the **DS record** has to be published at the registry by
whoever manages the domain. Ours sat at the hosting company (Bluehost, resold from Network Solutions): its panel
had no DNSSEC section and no DS record type, and the help pages listed manual DS changes as a paid service. In
the end their support chat published Cloudflare's DS **for free**. We copied it with Cloudflare's *Copy* button,
pasted it whole, and verified it before closing the chat. After that the checker reported `dnssecValidated: true`.

How to check yourself, and the one rule for later:

```sh
dig @192.5.6.30 example.com DS +norecurse +dnssec   # .com registry: is the DS there?
dig @9.9.9.9 example.com A +dnssec +adflag          # a validating resolver: look for the "ad" flag
```

If you ever leave Cloudflare, **remove the DS first**, then move DNS. Otherwise the domain stops resolving
for every validating resolver.

### 8. Your host has its own bot rules, and they hit agents first

Two surprises sat **in front of** WordPress and could not be fixed from our code:

- The host's ModSecurity answered **406** to `python-requests`, `Go-http-client`, `Python-urllib` and a bare
  `Mozilla/5.0`. Those are exactly the clients many agents and API scripts use. Check yours with the `curl` line in
  [CHECKLIST.md](CHECKLIST.md). **What fixed it:** a free Cloudflare Request Header Transform Rule. On the agent paths
  only, it replaces those library names with a neutral `User-Agent` before the request reaches the host, and keeps the
  original in `X-Original-User-Agent`. The pages for people still go through the host's filter.
- During one bot wave the host switched on a **cookie challenge (HTTP 409)** for every client without
  JavaScript, including GPTBot, ClaudeBot and PerplexityBot. The fix was to put Cloudflare in front and defend
  there, where we control the rules (section 4).

## Mistakes we made, so you don't

- **Agents' Markdown leaked into people's pages.** A host-level cache keyed only
  on the URL stored the Markdown response and served it to browsers. Add
  `Vary: Accept` *and* exclude Markdown responses from any cache you don't control.
- **An IP allowlist locked everyone out.** "Allow only Cloudflare IPs" in
  `.htaccess` failed when the host already rewrote the client IP; the whole site
  answered 403 for three days. Do origin locking at the firewall, or not at all.
- **A crawler filled analytics.** Headless crawlers that run JavaScript loaded the
  analytics tag: one "city" showed 8,500 users in a week, all bots. Skip the tag
  for known crawler user agents and `navigator.webdriver` before it loads.
- **Every combination became a URL.** Facet links on agent pages let a bot walk
  millions of combinations through residential proxies (a million requests a day).
  Limit combination depth, mark deep combinations `nofollow`/`noindex`, and stop
  them at the edge (see [BOT-DEFENSE.md](BOT-DEFENSE.md)).
- **The purge said `success`, the old page stayed.** Purge by URL did nothing for our
  pages that send `Vary: Accept`; purge by prefix and by tag worked. Check
  `cf-cache-status` after a purge, not the API's answer ([STAYING-UP.md](STAYING-UP.md)).
- **Substring matching misled.** "black sun" matched "black sunglasses". Match
  whole words in anything that triggers a warning or a label.

## Check yourself

- [Cloudflare Radar URL scanner](https://radar.cloudflare.com/scan) → *Agent Readiness*
- Ask three assistants the same real question about your field with only your
  domain as a hint, and read which of the five ways each one used.
- [CHECKLIST.md](CHECKLIST.md) — every item with a `curl` command to verify it.

## Deliberately not done

OAuth/OIDC metadata, `auth.md` registration and an A2A agent card: a public,
read-only catalogue has nothing to authorise. Publishing them would make
checkers happy and agents confused.

---

Templates are MIT-licensed — copy them, replace the example domain.
Maintained by [TatSeek](https://tatseek.com/) · [API and MCP](https://tatseek.com/developers/) ·
[How TatSeek serves agents](https://tatseek.com/for-ai-agents/)
