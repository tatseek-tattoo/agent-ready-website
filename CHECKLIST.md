# Checklist with commands

Replace `example.com`. Each line is one check; run it after every deploy that
touches templates, caching or the firewall.

## Discovery

```sh
curl -sI https://example.com/robots.txt | head -1                 # 200
curl -s  https://example.com/robots.txt | grep -i content-signal  # search=yes, ai-input=yes, ai-train=no
curl -sI https://example.com/llms.txt | grep -i content-type      # text/plain or text/markdown
curl -sI https://example.com/AGENTS.md | head -1                  # 200
curl -sI https://example.com/ | grep -i '^link'                   # api-catalog, service-desc, describedby
curl -s  https://example.com/.well-known/api-catalog | head -c 300
curl -s  https://example.com/sitemap.xml | head -c 300            # 200, not a redirect loop
```

## Markdown

```sh
curl -s -H 'Accept: text/markdown' https://example.com/ | head -5     # starts with "# "
curl -sI -H 'Accept: text/markdown' https://example.com/ | grep -i vary   # Vary: Accept
curl -s https://example.com/ | head -c 200                            # still HTML for browsers
```

The last line matters most: run it right after the Markdown request, from the
same network. If it returns Markdown, a cache is serving agents' answers to people.

## API

```sh
curl -s 'https://example.com/api/v1/search?q=test&limit=1' | head -c 300
curl -s 'https://example.com/api/v1/search?q=' -o /dev/null -w '%{http_code} %{content_type}\n'  # 400 application/problem+json
curl -sI 'https://example.com/api/v1/search?q=test' | grep -i ratelimit
curl -s -A 'python-requests/2.32' 'https://example.com/api/v1/search?q=test' -o /dev/null -w '%{http_code}\n'  # not 406
```

Shared hosts often run ModSecurity rules that answer 406 to `python-requests`
and `Go-http-client`. Your API is then invisible to half of the agent frameworks.

## MCP

```sh
curl -s https://example.com/mcp -H 'Content-Type: application/json' \
  -H 'Accept: application/json, text/event-stream' \
  --data '{"jsonrpc":"2.0","id":1,"method":"initialize","params":{"protocolVersion":"2025-06-18","capabilities":{},"clientInfo":{"name":"check","version":"1"}}}' | head -c 300
curl -s https://example.com/.well-known/mcp/server-card.json | head -c 300
```

An empty object must be `{}`, not `[]`: one MCP directory rejected `tools/list`
because a tool's `properties` was serialised by PHP as an empty array.

## Crawl storms

```sh
# a deep facet combination should be refused at the edge, a normal page not
curl -s -o /dev/null -w '%{http_code}\n' 'https://example.com/catalog/?a=1&b=2&c=3' -A 'Mozilla/5.0 Chrome/131'
curl -s -o /dev/null -w '%{http_code}\n' 'https://example.com/catalog/'

# during an outage: is it traffic, or the origin itself?
# requests that reached the origin, per hour, compare with yesterday (Cloudflare GraphQL, free plan)
#   httpRequestsAdaptiveGroups(filter:{cacheStatus_in:["miss","dynamic","bypass","expired"], ...})
#     { count dimensions { datetimeHour } }
# does a purge really purge? run twice until HIT, purge the page, run again: MISS = yes
curl -s -o /dev/null -D - https://example.com/about/ | grep -iE '^(cf-cache-status|age|cache-control)'

grep -c 'RedisException\|Connection refused' /path/to/php/error_log   # a soft-failing object cache
```
