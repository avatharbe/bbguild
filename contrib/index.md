# bbGuild

A Guild Management System for [phpBB 3.3](https://www.phpbb.com/). Manage
your gaming guild's roster, recruitment, and news directly from your forum.

Originally forked as bbDKP from EQDKP to phpBB 3.0 in 2008, the 2.0 version
was renamed bbGuild and rebuilt for phpBB 3.3 and PHP 8.x.

**Current version:** 2.3.0-dev — see the [Changelog](CHANGELOG.md) for what's
new.

[Get it on GitHub](https://github.com/avatharbe/bbguild){ .md-button }
[Support forum](https://www.avathar.be/forum/viewforum.php?f=106){ .md-button }

## Features

- **Tabbed guild portal** — multiple pages per guild, each with its own
  block layout (Message of the Day, Roster, Recruitment, Guild Statistics)
- **Full guild roster** — sortable, filterable, with class/race/spec icons
- **Player profiles** — a tabbed detail page (Character, plus whatever
  tabs game plugins add — Talents, Achievements, PvP, etc.)
- **Specializations** — a subclass layer between class and role (e.g. Frost
  Mage vs. Fire Mage)
- **Recruitment board** — open positions by role and class
- **Multi-game support** — 9 game plugins (WoW, GW2, LOTRO, EQ, EQ2, FFXI,
  FFXIV, SWTOR, Lineage 2), plus a built-in Custom game
- **Character-sync scheduler** — a core cron task that keeps character
  data current via each game plugin's own sync handler
- **phpBB event catalogue** — sibling extensions can hook into guild
  lifecycle events without patching core files

See the full list in the [project README](https://github.com/avatharbe/bbguild#features).

## Where to start

- New to bbGuild? Start with **[Installation](INSTALL.md)**.
- Looking for a specific game? See **[Game Plugins](plugins.md)**.
- Want to know how it's built? Read **[Architecture](architecture.md)**.
- Building an integration or a game plugin? See **[Events API](Events.md)**
  and the architecture doc's game-plugin contract section.
- Curious what's coming? Check the **[Roadmap](roadmap-2.x.md)**.
- Need the full schema? See **[Database Schema](database.md)**.

## Game Plugins

Game-specific support is provided by separate extensions — see the
**[Game Plugins](plugins.md)** page for each plugin's features, versions,
and links.

| Plugin | Game | Version |
|--------|------|---------|
| [bbguildwow](plugins.md#bbguildwow-world-of-warcraft) | World of Warcraft (Battle.net API) | 2.3.0-dev |
| [bbguildgw2](plugins.md#bbguildgw2-guild-wars-2) | Guild Wars 2 | 2.2.0-rc1 |
| [bbguildlotro](plugins.md#bbguildlotro-lord-of-the-rings-online) | Lord of the Rings Online | 2.2.0-rc1 |
| [bbguildeq](plugins.md#bbguildeq-everquest) | EverQuest | 2.2.0-rc1 |
| [bbguildeq2](plugins.md#bbguildeq2-everquest-2) | EverQuest 2 | 2.2.0-rc1 |
| [bbguildffxi](plugins.md#bbguildffxi-final-fantasy-xi) | Final Fantasy XI | 2.2.0-rc1 |
| [bbguildffxiv](plugins.md#bbguildffxiv-final-fantasy-xiv) | Final Fantasy XIV | 2.2.0-rc1 |
| [bbguildswtor](plugins.md#bbguildswtor-star-wars-the-old-republic) | Star Wars: The Old Republic | 2.2.0-rc1 |
| [bbguildlineage2](plugins.md#bbguildlineage2-lineage-2) | Lineage 2 | 2.2.0-rc1 |

## Contributing

See [`CONTRIBUTING.md`](https://github.com/avatharbe/bbguild/blob/main/CONTRIBUTING.md)
for the full contribution policy, and
[`SECURITY.md`](https://github.com/avatharbe/bbguild/blob/main/SECURITY.md)
for reporting vulnerabilities.

## License

[GNU General Public License v2](http://opensource.org/licenses/gpl-2.0.php)
