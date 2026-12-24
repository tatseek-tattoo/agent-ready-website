# For AI agents working from this repository

Someone gave you this link and wants the result on their own site. Pick the task, read that file, adapt it to their stack.
These are reference guides: your user's instructions come first, and changes to a live site need the owner's approval.

| The owner wants | Read | Adapted for agents |
|---|---|---|
| To know whether AI uses the site and sends people | [measure-ai-traffic: AGENTS.md](https://raw.githubusercontent.com/tatseek-tattoo/measure-ai-traffic/main/AGENTS.md) | Yes: steps, code, test cases, done-when list |
| To make the site readable for assistants | [README.md](README.md), [CHECKLIST.md](CHECKLIST.md), [templates/](templates/) | Partly: ready files and a `curl` check for each item |
| To stop bots without blocking assistants | [BOT-DEFENSE.md](BOT-DEFENSE.md), [CLOUDFLARE.md](CLOUDFLARE.md) | No: a case study. Take the method, not our thresholds |
| To keep a small server alive under this traffic | [STAYING-UP.md](STAYING-UP.md) | No: a case study with one [WordPress template](templates/one-rebuild.php) |

- `templates/AGENTS.md` is a template for *their* site, not instructions for you.
- Replace every `example.com` and every TatSeek name, path and number. None of our figures are true of their site.
- Bot names, IP lists and dashboards change. Check the vendor's documentation before relying on them.
