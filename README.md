<p align="center"><img src="https://automatio.ai/icons/icon_180x180.png" width="80" alt="Automatio logo"></p>

# Automatio for Kanboard

The official [Kanboard](https://kanboard.org) plugin for [Automatio](https://automatio.ai), an AI agent for automation, coding and research. Give a Kanboard task to the agent in plain words. It searches the web, reads pages and writes the answer as a comment on the task.

![The dialog with the text of the task in it](docs/ask.png)

![The answer as a comment on the task](docs/answer.png)

## What it does

- **Ask Automatio** in the sidebar of a task opens a dialog with the title and the description of the task. Change the text and press **Start**.
- The task page shows that the agent is working, and shows the answer when it is there. A run takes from ten seconds to many minutes. You can close the page.
- The next time, tick **Continue from the last answer on this task** and the agent knows what it did before.
- `./cli automatio:collect` writes the answers of finished runs when nobody has the task open.

## Requirements

- Kanboard 1.2.40 or newer
- An Automatio account. It is free to start with 1,000 credits, without a card. Every run spends credits, and the comment says how many.

## Installation

Pick one:

- In Kanboard, open **Plugins**, then **Plugin Directory**, and install **Automatio**.
- Download the zip file from [Releases](https://github.com/automatio-co/kanboard-automatio/releases) and unpack it into `plugins/`, so that the file `plugins/Automatio/Plugin.php` exists.

## Set it up

1. On [automatio.ai/integrations](https://automatio.ai/integrations?tab=api-keys), press **Generate Key** and tick **Agent runs**. Set **Max credits per job** and a **Spend budget** if the key should stop at a limit.
2. In Kanboard, open **Settings**, then **Integrations**, paste the key under **Automatio** and save.
3. If answers should also arrive when nobody has the task open, add this to the crontab of the web server's user:

```
*/5 * * * * cd /path/to/kanboard && ./cli automatio:collect >/dev/null 2>&1
```

## Good to know

- **Who can use it.** Project members and managers can start runs. Viewers cannot. All runs are paid by the account that owns the key.
- **What is sent.** Only the text in the dialog goes to `https://automatio.ai`. Comments, files and other tasks are not sent.
- **What the agent can do** is what you ticked when you made the key.
- **Where the key is.** Kanboard keeps it in its settings table, like the keys of other plugins. Administrators can read it.
- **When the agent has a question,** the comment says so. You answer it in Automatio.

## Development

```bash
git clone https://github.com/kanboard/kanboard && cd kanboard && composer install
git clone https://github.com/automatio-co/kanboard-automatio plugins/Automatio
vendor/bin/phpunit -c tests/units.sqlite.xml plugins/Automatio/Test
```

## Links

- [Automatio documentation](https://automatio.ai/docs) and [API reference](https://automatio.ai/api-docs)
- [Privacy](https://automatio.ai/privacy)
- Questions: [issues](https://github.com/automatio-co/kanboard-automatio/issues) or support@automatio.ai

## License

[MIT](LICENSE)
