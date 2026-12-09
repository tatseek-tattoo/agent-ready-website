# Measuring people, agents and "sent by AI"

Three numbers, counted separately — mixing them makes all three useless.

| Number | How to count it | Typical size for us |
|---|---|---|
| **People** | A beacon sent by your own page script after load; drop known crawler user agents and `navigator.webdriver` | ~150–250 a day |
| **Sent by AI** | People whose referrer is an assistant (chatgpt.com, perplexity.ai, copilot.microsoft.com, gemini.google.com, claude.ai, chat.deepseek.com …) | ~50 a day |
| **AI agents and crawlers** | Server log or edge analytics, grouped by user agent / verified-bot category | tens of thousands a day |

- Analytics tags count JavaScript-running crawlers as new users from one city
  with zero engagement. Gate the tag the same way as the beacon.
- Some assistants publish no crawler name; you see them only through the people
  they send. Keep the referrer list current.
- Coverage beats volume: "how many of our pages has an agent reached at least
  once" says more than a raw request count.
- Bing Webmaster Tools has an *AI Performance* report (citations in Copilot);
  Google Search Console does not separate AI Overviews. Read both.
