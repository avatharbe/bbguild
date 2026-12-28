<img width="400" height="146" alt="bbguild-small" src="https://github.com/user-attachments/assets/a236eb81-e02d-4aaa-babb-5ec4e7b71eeb" />


# bbGuild

**Version:** [![Latest Stable Version](https://img.shields.io/github/v/release/avatharbe/bbguild)](https://github.com/avatharbe/bbguild/releases)

[![Tests](https://github.com/avatharbe/bbguild/actions/workflows/tests.yml/badge.svg)](https://github.com/avatharbe/bbguild/actions/workflows/tests.yml)

**Documentation:** [avatharbe.github.io/bbguild](https://avatharbe.github.io/bbguild/)
- Support forum: [https://www.avathar.be/forum](https://www.avathar.be/forum/viewforum.php?f=106)
- phpBB topic: [Extension development](https://www.phpbb.com/community/viewtopic.php?t=2673556)

A Guild Management System for [phpBB 3.3](https://www.phpbb.com/). Manage your gaming guild's roster, recruitment, and news directly from your forum.

Originally forked as bbDKP from EQDKP to phpBB 3.0 in 2008, the 2.0 version has been renamed bbGuild and rebuilt for phpBB 3.3 and PHP 8.x.

**Current version:** 2.3.0-dev (2.2.0-rc1 shipped 2026-12-13)

## Features

Features added to bbGuild core after 2.0.0 are marked with the version that introduced them.

### Guild Portal
- **Tabbed portal pages** *(since 2.1.0)* — a guild's portal can have multiple pages (e.g. "Overview", "Roster", "Rules"), each with its own independently organized layout
- **Block-based layout** — configurable per tab, with a 4-column layout (top, center, right, bottom)
- **Built-in modules** — Message of the Day, Roster, Recruitment, Guild Statistics
- **Guild-scoped** — each guild gets its own portal layout, independently configured
- **Module plugin system** — extensible via tagged services; add custom portal modules from other extensions
- **ACP management** — add, remove, reorder tabs and modules, move between columns, and enable/disable modules per guild (tabs since 2.1.0)
- **Default layout template** — new guilds inherit a default module configuration

### Guild Management
- **Multi-guild support** — manage multiple guilds from a single phpBB installation
- **Guild profiles** — name, realm, region, faction, game, emblem, and description
- **Guild news** — message of the day and news feed

### Roster
- **Full guild roster** — sortable player list with class, race, rank, spec, and level
- **Player profiles** — detailed character view with gear, stats, and guild history, organized into a tab bar (Character plus any tabs game plugins register, e.g. Talents/Achievements) with a Guild tab linking back to the guild's own portal page (tab bar since 2.1.0)
- **Character management** — add, edit, delete, and claim characters via ACP and UCP
- **Rank management** — define custom guild ranks with display preferences

### Specializations
- **Subclass layer between class and role** — e.g. a Frost Mage and a Fire Mage are both Mages, but distinct specs
- **ACP management** — add, edit, and reorder specializations per class on the Edit Game page
- **ACP/UCP character assignment** — spec dropdown filtered by the character's class
- **Roster display** — optional Spec column (listing and grid views), localized per language
- **Opt-in per game plugin** — games without specialization data simply don't show the column

### Recruitment
- **Recruitment board** — post open positions by role and class
- **Status tracking** — open/closed status, number of positions, applicant count
- **Role-based filtering** — recruit by game role (tank, healer, DPS, etc.)

### Multi-Game Support
- **Plugin architecture** — game support provided via separate `bbguild<game>` extensions
- **Available plugins:** World of Warcraft (with Battle.net API), Guild Wars 2, LOTRO, EverQuest, EverQuest 2, FFXI, FFXIV, SWTOR, Lineage 2
- **Custom game support** — define your own game with custom classes, races, factions, and roles
- **Per-game data** — classes, races, factions, and roles are fully configurable per game

### Administration (ACP)
- **Portal management** — configure portal tabs and modules per guild (add, remove, reorder, toggle; tabs since 2.1.0)
- **Game management** — install, configure, and remove game definitions
- **Guild management** — create and edit guilds, assign games and realms
- **Player management** — full CRUD for characters, batch operations, rank sorting
- **Recruitment management** — create and manage recruitment postings
- **Activity logs** — track all administrative actions

### User Control Panel (UCP)
- **Character claiming** — users can link forum accounts to guild characters
- **Character editing** — update your own character details
- **Main character** *(since 2.2.0)* — choose a main character from your UCP character list or profile settings; it is shown next to your forum posts and on your profile
- **Permission-based access** — granular permissions for claim, add, edit, and delete

### Localization
- English, German, French, Italian, Dutch, Spanish, Polish

## Requirements

- phpBB >= 3.3.0
- PHP >= 8.1
- PHP GD extension (`php_gd2`)
- PHP cURL extension (`php_curl`)

## Installation

1. Download the [latest release](https://github.com/avatharbe/bbguild/releases).
2. Create the directory `ext/avathar/` in your phpBB installation (if it doesn't exist).
3. Extract `bbguild` into `ext/avathar/bbguild/`.
4. In the ACP, go to **Customise > Manage extensions**.
5. Find **bbGuild** under Disabled Extensions and click **Enable**.

For permission setup, creating your first guild, portal/tab configuration, and troubleshooting, see the full [Installation Guide](https://avatharbe.github.io/bbguild/INSTALL/).

### Game Plugins

Game support is provided by separate extensions. Install them the same way:

| Plugin | Directory | Notes |
|--------|-----------|-------|
| [bbguildwow](https://github.com/avatharbe/bbguildwow) | `ext/avathar/bbguildwow/` | Includes Battle.net API integration |
| bbguildgw2 | `ext/avathar/bbguildgw2/` | Guild Wars 2 |
| bbguildeq | `ext/avathar/bbguildeq/` | EverQuest |
| bbguildeq2 | `ext/avathar/bbguildeq2/` | EverQuest 2 |
| bbguildffxi | `ext/avathar/bbguildffxi/` | Final Fantasy XI |
| bbguildffxiv | `ext/avathar/bbguildffxiv/` | Final Fantasy XIV |
| bbguildlotro | `ext/avathar/bbguildlotro/` | Lord of the Rings Online |
| bbguildswtor | `ext/avathar/bbguildswtor/` | Star Wars: The Old Republic |
| bbguildlineage2 | `ext/avathar/bbguildlineage2/` | Lineage 2 |

## Uninstall

1. In the ACP, go to **Customise > Manage extensions**.
2. Find **bbGuild** under Enabled Extensions and click **Disable**.
3. To permanently remove, click **Delete Data** and then delete `ext/avathar/bbguild/`.

## Contributing

See the [contributors](https://github.com/avatharbe/bbguild/graphs/contributors) who have helped build this project.

1. [Create an issue](https://github.com/avatharbe/bbguild/issues) (unless one already exists).
2. Submit a pull request.

See the [Changelog](https://avatharbe.github.io/bbguild/CHANGELOG/) for version history, and the [Architecture](https://avatharbe.github.io/bbguild/architecture/) and [Database Schema](https://avatharbe.github.io/bbguild/database/) pages for how it's built.

For extension developers: custom PHP events and integration details are documented in the [Events API](https://avatharbe.github.io/bbguild/Events/) page.

## Support

- [Support Avathar on Patreon](https://www.patreon.com/cw/avathar/membership) — help fund hosting and ongoing development

[![Donate with PayPal](https://www.paypalobjects.com/en_US/i/btn/btn_donateCC_LG.gif)](https://www.paypal.com/donate/?hosted_button_id=FH8YHQN5UVUVW)


## License

[GNU General Public License v2](http://opensource.org/licenses/gpl-2.0.php)
