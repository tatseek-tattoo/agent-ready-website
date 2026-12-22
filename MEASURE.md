# Measuring people, agents and "sent by AI"

Three numbers, counted separately — mixing them makes all three useless.

| Number | How to count it | Typical size for us |
|---|---|---|
| **People** | A beacon sent by your own page script after load; drop known crawler user agents and `navigator.webdriver` | ~120–250 a day |
| **Sent by AI** | People whose referrer is an assistant (chatgpt.com, perplexity.ai, copilot.microsoft.com, gemini.google.com, claude.ai, chat.deepseek.com …) or whose landing URL carries `utm_source=chatgpt.com` | 20–90 a day |
| **AI agents and crawlers** | Server log or edge analytics, grouped by user agent / verified-bot category | tens of thousands a day |

- Analytics tags count JavaScript-running crawlers as new users from one city
  with zero engagement. Gate the tag the same way as the beacon.
- Some assistants publish no crawler name; you see them only through the people
  they send. Keep the referrer list current.
- Coverage beats volume: "how many of our pages has an agent reached at least
  once" says more than a raw request count.
- Bing Webmaster Tools has an *AI Performance* report (citations in Copilot);
  Google Search Console has a *Generative AI features* report (clicks and
  impressions from AI Overviews and AI Mode). Read both; neither shows up in
  your own logs as anything but an ordinary search click.
- Analytics totals can be mostly bots even after you gate the tag: in one week
  97 % of our GA4 sessions were "Direct" with zero engagement, scripted browsers
  on proxy networks. Read the channel rows (AI Assistant, Referral), not the total.
- Count over rolling windows (last 7 / last 30 full days), not "this week" or
  "this month": a calendar period is half-empty most of the time.
