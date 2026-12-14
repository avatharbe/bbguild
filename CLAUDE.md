# bbGuild - Extension Analysis

## Overview

**bbGuild** is a Guild Management System for phpBB 3.3+ designed for World of Warcraft gaming communities. It provides guild roster management, character tracking, achievements, recruitment, and integration with the Battle.net API.

- **Author:** Andreas Vandenberghe (Sajaki)
- **Version:** 2.2.0-rc1 (RC; version lives in `ext::BBGUILD_VERSION`, not `phpbb_config`)
- **License:** GPL-2.0-only
- **Repository:** https://github.com/avatharbe/bbguild

## Project Status

| Metric | Value |
|--------|-------|
| First commit | May 28, 2010 |
| Status | 2.2.0-rc1 (main character, security/quality fixes) **released 2026-12-13** — tagged `v2.2.0-rc1`, GitHub Release published (pre-release). All 16 items on the 2.2.0 milestone shipped (10 issues + 6 PRs), milestone closed with 0 open. Post-rc1 testing found two bbguildwow bugs: OOM in batch API sync (bbguildwow#59, fixed `a19e30d`) and avatar propagation on claim (bbguildwow#60, fixed `a19e30d`, **closed 2026-12-14** via rc2 — asset-controller routing + apply_avatar replace logic, `d901c7c`). Post-rc1 security hardening (EHM 1.5.0): CSRF link-hash protection on all bbguildwow sync endpoints + JS escaping (`8304136`). **bbguildwow `v2.2.0-rc2` tagged 2026-12-14** with the #60 fix. 2.2.0 stable pending further manual testing; current new-feature work is 2.3.0. |
| Tracking issue | [#303](https://github.com/avatharbe/bbguild/issues/303) |

## Roadmap (2.x) — planned 2026-07

Full plan: **`contrib/roadmap-2.x.md`** (parity matrix + release plan); also published on the docs site at https://avatharbe.github.io/bbguild/. The old standalone BBCode forum status post (`contrib/roadmap-2.x-forum-post.txt`) was removed — forum announcements are now per-release, not a standing status post.

- **North star:** feature parity vs. phpBB native / legacy bbDKP MOD / the extension family / guildsofwow.com. Releases are a **coordinated train** across core + all 9 game plugins — shipped together on the same milestone dates and **pairing-locked** (every plugin hard-requires the current core version via `ext.php::is_enableable()`). **2.1.0 tagged 2026-09-22** (core `2.1.0`; bbguildwow already one patch ahead at `2.1.1`, see its own CLAUDE.md) — milestone fully closed, 0 open issues, migration squash #383 shipped. **2.0.0 shipped stable 2026-09-12** (core `2.0.0`; bbguildwow's pairing bumped to require `>=2.0.0`) — the rc5→stable step was a version-number/pairing-lock bump only, no schema or code change (#244, the sole 2.0.0 blocker, closed 2026-09-12).
- **Milestone scheme (GitHub, milestone-driven versioning — no version labels):**
  - `2.0.0` (due 2026-08-31, shipped 2026-09-12) — stabilisation + unit tests (#244, closed); plugin test suites + icon fixes.
  - `2.1.0` (due 2026-10-15, **shipped, tagged `v2.1.0` 2026-09-22**) — **guild page overhaul**: page-level portal tabs (#360, **shipped**, closed 2026-09-13), character-sync scheduler contract (#361, **shipped**) + WoW handler (#362, **shipped**), gear tooltips via bbTips + bonus IDs (#363, **shipped** — implemented under bbguildwow's `2.1.0-b1` line, closed 2026-09-12), character page polish (#364, **shipped**, closed 2026-09-18), per-character achievements (#365, **shipped** as a tracking issue, closed 2026-09-18), guild statistics portal module (#366, **shipped**), character-based forum avatars (#369, restores pbwowext#10 pt1, **shipped**), about page popup + footer credit (#373, **shipped**, closed 2026-09-13), bbGuild event catalogue phase 1 (#370, in-process events only — **shipped**, merged via PR #378, `@since 2.1.0` since it ships this train rather than waiting for 2.3.0; see below), UCP character-add 503 fix (#377, **shipped**, closed 2026-09-13); player-detail sub-tab bar, core half (#375, **shipped**, merged via PR #376); unit test coverage follow-up (#372, split from #244, **shipped**, closed 2026-09-18); plugin spec data (#367, **closed as not planned** 2026-09-18 — scope undefined, superseded in practice by the per-plugin spec-seeding sub-issues, all 9 of which shipped independently by 2026-09-16) + **GW2 API v2 sync** (bbguildgw2#9); migration squash #383 (**shipped**, `2ec57f25`, see below).
  - `2.2.0` (due 2026-12-15, **shipped 2026-12-13**) — main character in forum profile (#231, #368, **shipped** via PR #402), player statistics (#289, **shipped**), roster image fallback (#389, **shipped** via PR #390), `<game>_unknown.png` fallback icons (#391, **shipped**), ACP security/quality fixes (#395 form-key checks, #396 JS escaping, #397 dead lookup URLs, #394 version-check from GitHub), character tab field reorder (#385, **shipped**). Guild-statistics chart visualization (#279) and guild activity feed (#388) moved to 2.3.0. Post-rc1 fixes (bbguildwow): **bbguildwow#59** OOM in batch API sync (**shipped**, `a19e30d`), **bbguildwow#60** avatar propagation on claim (**shipped**, `a19e30d`). Post-rc1 security hardening (bbguildwow, EHM 1.5.0): CSRF link-hash on sync endpoints, JS escaping + icon sanitisation (**shipped**, `8304136`).
  - `2.3.0` (due 2027-01-15) — **portal redesign** (#404, widget-based guild dashboard — CSS Grid layout, widget cards, guild header stats strip; design doc `contrib/design-portal-redesign.md`), **phpBB 4 compatibility phase 1** (#407, dual-compatible cleanup — `$user->lang[]`, `get_username_string()`, `global $`, PHP 8.2 min; design doc `contrib/design-phpbb4-compat.md`), **audit/iLvl leaderboard module** (#405, portal widget), **WoW: Forever edition support** (bbguildwow#61 — new `EDITION_INFIXES` entry, Skyborne Elves race, level 60 cap handling, API verification; launches Nov 4 2026), **bbGuild API surface, read-API half only (#370)** — the event-catalogue half already shipped in 2.1.0 (see above); this milestone now covers just the out-of-process read API (auth/versioning/rate-limiting, separate spec), Discord (new ext, open question, not decided), Gameworld port (existing repo, old phpBB 3.0 MOD → 3.3 extension, `Gameworld#16`, milestoned 2.3.0), Battle.net API modernisation, spec build analysis (#286), guild-statistics chart visualization + build list (#279, moved from 2.2.0), guild activity feed portal module (#388, moved from 2.2.0). **Teams** (#406, named raid/group rosters — MVP scope defined, unmilestoned/future).
- **Separate track (own roadmap):** DKP & Accounting — bbAccounts (~RC), bbDKP v2 (~0%), raid logging (0%), bbPoints v2.
- **Labels:** version labels removed repo-wide; versioning is milestone-only. Functional + MoSCoW (`Must/Should/Could have`) label set replicated across core + all 9 plugin repos.
- **Game-API docs** (forum f=70, refreshed): only WoW (done) and GW2 (API v2, next) have first-class APIs; FFXIV via fragile third-party parsers; other games have no API path.
- **Docs site:** `contrib/` (architecture, database, roadmap, changelog, install guide, events) now also publishes as a browsable MkDocs site at https://avatharbe.github.io/bbguild/, built via GitHub Actions on every push to `contrib/`/`mkdocs.yml`; README points there. Community health files (CODE_OF_CONDUCT, SECURITY, CONTRIBUTING, issue/PR templates) added, deferring to the existing house policy (forum topic 1854) rather than a separate process.

## Requirements

- phpBB >= 3.3.0
- PHP >= 8.1.0
- GD extension
- cURL extension

## Architecture

### Directory Structure

```
bbguild/
├── acp/                    # Admin Control Panel modules
├── controller/             # Request controllers
├── ucp/                    # User Control Panel modules
├── model/                  # Business logic
│   ├── admin/             # Utilities (curl, log, constants)
│   ├── api/               # Battle.net API client
│   ├── games/             # Game definitions + installers
│   └── player/            # Player, guild, rank management
├── portal/                # Portal block engine + guild context
│   └── modules/          # Module infrastructure + built-in modules
├── event/                 # Event listeners
├── migrations/            # Database migrations
│   ├── v200b3/           # Squashed base install (schema, data, config, permissions, modules)
│   ├── v200b4/           # Specialization system (bb_specializations, player_spec_id)
│   ├── v200rc1/          # Permission fixes, bb_language column widen
│   └── v200rc2/          # ADMINISTRATORS char-management permissions
├── config/                # Services and routing (YAML)
├── styles/                # Templates
├── language/              # Localization (en, fr, de, it, nl, es_x_tu, pl)
├── images/                # Game icons
├── contrib/               # Changelog, docs, diagrams
└── tests/                 # Unit tests
```

### Controllers

| File | Purpose |
|------|---------|
| `view_controller.php` | Frontend (portal page, delegates to guild_context + portal_renderer) |
| `admin_main.php` | ACP panel, config, logs |
| `admin_games.php` | Game management |
| `admin_guild.php` | Guild management |
| `admin_portal.php` | Portal module management |
| `ajax_controller.php` | AJAX endpoints (faction, rank, player, class/race selectors) |
| `validator.php` | Input validation |

### Database Tables (17 in core — see `contrib/database.md` for the full Mermaid ER diagram)

**Core:** bb_games, bb_guild, bb_players, bb_ranks, bb_logs, bb_news, bb_motd, bb_recruit, bb_specializations

**Portal:** bb_portal_modules, bb_portal_config, bb_portal_tabs (#360, added v210b2)

**Game Content:** bb_classes, bb_races, bb_factions, bb_gameroles, bb_language

**Not yet created (roadmap):** bb_bosstable, bb_zonetable (defined in tables.yml, schema TBD)

Achievement tables (`bb_achievement`, `bb_achievement_track`, `bb_achievement_criteria`, `bb_achievement_rewards`, `bb_relations_table`, `bb_criteria_track`) are **not** core tables — they belong to the `bbguildwow` game plugin's own migrations.

### Supported Games (via plugins)

WoW (Battle.net API), GW2, LOTRO, EQ, EQ2, FFXI, FFXIV, SWTOR, Lineage 2, Custom

Game plugins live at `ext/avathar/bbguild<game>/` (no separator — composer name, directory, PHP namespace, and GitHub repo all match; dropped in 2.0.0-b4 since phpBB's extension class loader can't handle a hyphenated directory name and EPV rejects underscores in the composer name). Each provides a provider + installer; game data is seeded on-demand from ACP (not via migrations). DB-stored config/cache keys (`bbguild_<game>_version`, `bbguild_wow_oauth_token_*`, ...) keep the original underscore form to avoid orphaning rows. Archived: AION, DAOC, Rift, TERA, Vanguard, Warhammer.

### Routes

- `/guild/{guild_id}` - Main guild portal page (primary route)
- `/guild/{page}/{guild_id}` - Legacy compat route ($page ignored)
- `/getfaction` - AJAX faction selector
- `/getguildrank/{guild_id}` - AJAX rank selector
- `/getplayerList/{game_id}` - AJAX player list
- `/getclassrace/{game_id}` - AJAX class/race selector

### Permissions

Managed in ACP > Permissions > Group/User permissions under the "bbGuild" category.

| Permission | Type | Default | Description |
|---|---|---|---|
| `a_bbguild` | Admin | ROLE_ADMIN_FULL, ROLE_ADMIN_STANDARD | Full access to bbGuild ACP (guilds, players, games, portal, logs, settings) |
| `u_bbguild` | User | ROLE_USER_STANDARD, ROLE_USER_FULL, Guests | View guild portal pages and player profiles. Granted to guests by default so guild pages are publicly visible; revoke from Guests group to make guild pages members-only |
| `u_charclaim` | User | ROLE_USER_FULL | Claim or unclaim an existing guild character as own phpBB account |
| `u_charadd` | User | ROLE_USER_FULL | Add new characters to a guild via UCP |
| `u_charupdate` | User | ROLE_USER_FULL | Edit own characters (name, class, level, etc.) via UCP |
| `u_chardelete` | User | ROLE_USER_FULL | Delete own characters via UCP |

Additionally, the config setting `bbguild_maxchars` limits how many characters each user can own.

Default grants are a mix of role-based (`ROLE_USER_STANDARD`/`ROLE_USER_FULL`, `ROLE_ADMIN_FULL`/`ROLE_ADMIN_STANDARD`) and direct per-group grants. Direct grants exist because installs that manage `u_` permissions via direct per-group checkboxes instead of the stock role templates never inherit a role-based grant at all — REGISTERED, ADMINISTRATORS, GLOBAL_MODERATORS, and GUESTS each get an explicit direct `u_bbguild` grant for this reason (`v200rc1`); ADMINISTRATORS additionally gets the full `u_char*` set so the UCP "bbGuild" tab isn't hidden for an admin who isn't also in REGISTERED (`v200rc2`). GLOBAL_MODERATORS intentionally stays view-only.

## Known Bugs

## Completed Fixes

- **#301** - "Module not accessible" after adding guild: typo `aavathar` → `avathar` in `acp/guild_module.php:85`
- **#299** - ACP achievement list error: wrong array index in `acp/achievement_module.php:265`, `$GuildAchievements[0]` → `$GuildAchievements[2]`
- **#298** - ACP region and UCP errors: added null guards in `model/api/battlenet_resource.php`
- **Permission label swap** - `u_chardelete` / `u_charupdate` labels were swapped in `event/main_listener.php`
- **phpBB 3.3 compatibility** - version gates, extension manager fallback, removed `$user->theme['template_path']`, fixed language loading
- **PHP 8.x null-safety** - added `(string)` casts in `util.php`, `battlenet_resource.php`, `ucp/bbguild_module.php`
- **DKP guard** - UCP DKP query wrapped in `defined('PLAYER_DKP_TABLE')` check
- **Migration rewrite** - Reorganized into `basics/` + `v200a10/`, fixed ROLE_USER_FULL permission bug, removed hardcoded `game_id='wow'` from seed data, removed AION columns and bb_plugins table
- **Migration seed data** - `data.php` now populates all 13 core tables with Custom game test data (factions, classes, races, roles, language, guild, ranks, players, motd, news, recruit, logs)
- **Service collection fix** - Replaced `!tagged_iterator` (unsupported by phpBB 3.3) with `phpbb\di\service_collection` for game provider injection in `config/services.yml`
- **cURL fix** - `CURLOPT_FOLLOWLOCATION, true` → `CURLOPT_FOLLOWLOCATION => true` (comma instead of `=>`) in `model/admin/curl.php:65`
- **Version check fix** - `admin_main.php` now reads `unstable` branch first (was hardcoded to `stable`) in version_check()
- **Wrong namespace** - `\bbdkp\bbguild` → `\avathar\bbguild` in `controller/view_controller.php:256`
- **Wrong column names** - `rank_id`/`guild_id` → `player_rank_id`/`player_guild_id` in `model/player/guilds.php:1151` (bb_players table)
- **Missing constructor args** - `model/player/player.php:1016` was calling `guilds()` without `$db, $user, $config, $cache, $log` arguments
- **Missing `switch_order` call** - `player.php:2063` called `$this->switch_order()` but method lives in `util` service
- **Missing properties** - `$this->ext_path` and `$this->games` not initialized in `player.php` constructor; `$this->games` not set in `viewnavigation.php`
- **Missing `ALL` lang key** - Added to all 4 language files (was removed during language cleanup)
- **#336** - Assignment instead of comparison in ranks.php condition (`$RankId = 0` → `$RankId == 0`)
- **#337** - Wrong cache invalidation in roles.php delete_role() (bb_classes_table → bb_gameroles_table)
- **#341** - faction_id cast to string instead of int in classes.php
- **#343** - bb_news bbcode columns aligned to phpBB standard types
- **#344** - Type mismatch in module_helper group_id check (strict int comparison)
- **#346** - view_controller slimmed from 29 to 4 args; guild_context moved to portal/ as DI service
- **#345** - Roster rewritten as portal module with grid/listing layout switcher and pagination
- **Missing DI args** - new game() calls in admin_main.php and admin_games.php were missing db, cache, config, user, ext_manager
- **ACP/UCP service locator** - player_module.php and bbguild_module.php no longer depend on view_controller for table names; resolve from container parameters
- **Dead code cleanup** - Removed viewwelcome.php, viewroster.php, viewnavigation.php, iviews.php, admin_player.php, model/blocks/
- **#352 SQL injection** - `game_id` interpolated unescaped into raw-concatenated queries across `game.php` and `rpg/{classes,races,roles,faction}` models (~33 sites), now `sql_escape()`'d; follow-up cast to `(int)` for `class_id`/`race_id`/`role_id`/`faction_id` at remaining raw-concatenated sites
- **9 raw `$_GET` reads** - `admin_games.php`/`acp/player_module.php` now use `$this->request->is_set(..., GET)`
- **`@unlink()` filesystem bypass** - `delete_guild()` emblem cleanup now uses the phpBB filesystem service (`exists()`/`remove()`)
- **PHP 8.2+ dynamic property deprecations** - `ext_path`/`time`/`games` declared as properties on `player` instead of ad-hoc constructor assignment
- **#353 bbguild_version refactor** - version moved out of `phpbb_config` entirely into `ext::BBGUILD_VERSION`, matching `avatharbe/recenttopics`'s `ext::RT_VERSION` pattern; fixed a fresh-install failure where `bbguild_version` was never `config.add`'d, only ever updated
- **Missing `u_bbguild`/`u_char*` grants** (rc1) - REGISTERED/ADMINISTRATORS/GLOBAL_MODERATORS defaulted to "No" on installs managing permissions via direct per-group grants instead of role templates
- **`bb_language.language` too narrow** (rc1) - `CHAR:2` widened to `VCHAR:10` for `es_x_tu`-style locale codes; previously crashed bbguildwow's install
- **UCP "bbGuild" tab hidden for admins** (rc2) - ADMINISTRATORS only had the `u_bbguild` view-only floor from rc1; UCP modes require `u_charclaim`/`u_charadd` specifically, now granted
- **Roster search form disappearing** (rc2) - form was nested inside the same conditional as the results listing, so a zero-result search hid the form itself
- **Roster class filter broken in grid view** (rc2) - `display_grid()` passed a hardcoded `0` for class id to `player::get_classes()` instead of the selected class
- **Roster combined class/armor filter** (rc2) - split the legacy single `filter` pulldown (server-side disambiguated by lookup-array match) into independent `class_filter`/`armor_filter` dropdowns
- **Roster search box CSS** (rc2) - reused phpBB's reserved `search-box` class (oversized); renamed to `roster-search-box` with its own compact sizing and box-model alignment fixes
- **#354 `getPlayerId()` fatal error** (rc3) - UCP character-add form, UCP character-edit form, and ACP roster's character-edit form all called a nonexistent `player::getPlayerId()` method when resolving the portrait URL; `player` only ever exposed `player_id` as a public property, now read directly
- **#371 dead ACP game buttons** (rc5) - three buttons on the ACP **Games → List games** page had no POST handler in `listgames()` (it only assigned template vars): "Install from game plugin" (`addgame1`, also redundant — plugins auto-register their game on enable via `migrations/basics/data.php`), "Create custom game" (`addgame2`), and "Default game" Confirm (`upddefaultgame`). Removed the redundant preconfigured-install control, renamed the fieldset "Custom game installation" with Region reordered last, and wired `addgame2` → `game::install_game()` (custom path, form-token + length + duplicate-id guards) and `upddefaultgame` → `game::update_gamedefault()`
- **#377 UCP character-add 503** - `model/player/player.php`'s constructor never initialized `$deactivate_reason`; the UCP add flow (`Makeplayer()` → `Updateplayer()`) never calls `Getplayer()` in between (the only place that otherwise sets it), so `Updateplayer()`'s `UPDATE` wrote `null` into a `NOT NULL` column on every character add. `Makeplayer()` now defaults it to `''` when null, matching the existing convention already used there for `player_status`/`player_title`. Reproduced the exact SQL error first, then confirmed the fix, via a direct exercise of the real `player` model with the same field-setting sequence the UCP add flow uses.
- **bbguildwow#53 guild-deletion portal-tab leak** - `delete_guild()` (`model/player/guilds.php`) only ever deleted from `bb_ranks`/`bb_guild`, never `bb_portal_tabs`/`bb_portal_modules`. Since guild ids are reassigned via `MAX(id)+1` (not a true auto-increment), deleting a guild and later re-adding one that lands back on the freed id — guaranteed for id=1 once the table is emptied — collided with the orphaned `portal_tabs` row on its `(guild_id, tab_slug)` unique key. Added `database_handler::delete_guild_layout($guild_id)`, called alongside `guilds::delete_guild()` from `admin_guild::DeleteGuild()`.
- **ACP dashboard guild count** - `admin_main.php`'s "number of guilds" stat did a bare `COUNT(*)` on `bb_guild`, which includes the reserved `guild_id=0` "Guildless" placeholder row — an install with zero real guilds showed "1". Now excludes `id=0`.
- **bbguildwow#59 OOM in batch API sync** - batch spec/portrait/equipment/achievement sync processed all guild characters in one PHP request; decoded JSON arrays from `consume()` accumulated across 60+ calls, climbing from 20MB to 128MB. Fixed by `unset($response, $data)` in all four `sync_one_*` methods after extracting needed fields, plus `unset($response)` after `json_decode` in `_authenticatedRequest()`. Added 2MB response size guard as safety net. Also added `.catch()` to auto-sync JS promise chains so the sync button re-enables when auto-sync fails.
- **bbguildwow#60 avatar propagation on claim** (**closed 2026-12-14**) - claiming a character did not propagate its portrait to the phpBB forum avatar. Five compounding issues: (1) claim flow fired `avathar.bbguild.character_claim` but bbguildwow had no subscriber — added `on_claim` handler in `main_character_listener` calling `apply_avatar()` with `replace_own=false`; (2) `apply_avatar()` preferred the full-body render (563×840) over the square portrait (168×168) — swapped preference; (3) `character_avatar_driver::get_config_name()` returned the full PHP class name, so phpBB's avatar manager never found it in the enabled-drivers list — overridden to return `bbguildwow_character`; (4) no `allow_avatar_bbguildwow_character` config entry existed — added via migration `v220/enable_avatar_driver`; (5) `get_data()` returned a bare relative path without the web root prefix, so the `<img src>` didn't resolve — now prepends `path_helper->get_web_root_path()`. Post-rc1 (rc2): `get_data()` additionally routes portrait/render URLs through the asset controller (`app.php/bbguildwow/portrait/{id}`) so production installs' `files/.htaccess` deny-all doesn't block the image; `apply_avatar()` now always updates an existing character avatar when the portrait URL changes (main-character change replaces any avatar, claim only fills empty).
- **bbguildwow CSRF on sync endpoints** (EHM 1.5.0) - all 7 ACP sync AJAX endpoints (`portrait_controller`: roster/specs/portraits/equipment; `achievement_sync_controller`: categories/achievements/player-achievements) lacked CSRF protection — a cross-site request could trigger Battle.net API syncs. Added session-bound link hash via `generate_link_hash()`/`check_link_hash()` keyed on `'bbguildwow_sync_' . $guild_id`, injected `@request` into both controllers via DI.
- **bbguildwow JS escaping** (EHM 1.5.0) - template variables in JavaScript contexts escaped with Twig's `|e('js')` filter (sync URLs, language strings, stats URL, achievement points). Achievement form `alert()` messages extracted from inline to a JS object. Battle.net icon names sanitised with an alphanumeric whitelist (`safeIcon()`). Numeric fields cast with `parseInt()`. `innerHTML` replaced with `textContent` where only text is needed.

## Incomplete Features (Must Have)

- #288 - Individual player page as a portal module (deferred to 2.1.0; legacy view ships in rc2)

## Compatibility Status

### phpBB 3.3 - Done
- Version gates updated
- Extension manager container fallback added
- Removed references to `$user->theme['template_path']`
- Language loading fixed (`add_lang_ext` instead of `mods/`)

### PHP 8.x - Done
- Null-safety fixes applied to key files
- Constructor and property initialization fixes in player.php, guilds.php, viewnavigation.php

### Battle.net API - Not started
- API endpoints changed since 2016-2019
- OAuth 2.0 authentication updates needed
- Data structure modifications needed

## Modernization Path

### Phase 1: Core compatibility — COMPLETE (2.0.0-a11)
1. ~~Fix critical bugs (#301, #299, #298)~~ All fixed
2. ~~Update PHP syntax for 8.x compatibility~~ Done
3. ~~Test/fix phpBB 3.3 compatibility~~ Done
4. ~~Migration rewrite~~ Done
5. ~~Game plugin extraction~~ Done
6. ~~Language cleanup~~ Done
7. ~~ACP UI modernization~~ Done

### Phase 1.5: Portal feature — COMPLETE (2.0.0-b1)
1. ~~Portal block engine (forked from Board3 design)~~ Done
2. ~~Built-in modules: MOTD, Guild News, Recruitment, Activity Feed, Custom Block~~ Done
3. ~~Welcome page rewrite to use portal renderer~~ Done
4. ~~ACP Portal Management (add/remove/reorder/toggle modules per guild)~~ Done
5. ~~Portal language files (7 languages)~~ Done

### Phase 1.6: Refactor and cleanup — COMPLETE (2.0.0-b2)
1. ~~Slim view_controller (29→4 args), guild_context as DI service~~ Done
2. ~~Roster rewritten as portal module with grid/listing switcher~~ Done
3. ~~Remove dead code (views/, blocks/, empty stubs)~~ Done
4. ~~Remove ACP/UCP dependency on view_controller as service locator~~ Done
5. ~~Fix multiple minor bugs (#336, #337, #341, #343, #344)~~ Done
6. ~~Migrations squashed to b2~~ Done

### Phase 1.7: Polish, namespace cleanup, EPV CI green — COMPLETE (2.0.0-b3)
1. ~~Game edition field (#15) — WoW Classic support flowing through plugins via template events~~ Done
2. ~~Auto-disable child plugins when bbguild core is disabled~~ Done
3. ~~Block game deletion when guilds/players reference it~~ Done
4. ~~Namespace drop-separator across the family (`bbguild_<game>` → `bbguild<game>`)~~ Done. Composer name = dir name = PHP namespace = repo name. DB-stored config/cache keys preserved with original underscore form to avoid orphaning rows.
5. ~~EPV CI green: event docblock `@since`, unique event names (`acp_addguild_*` split from `acp_editguild_*`), `unserialize` → `json_decode` in log model~~ Done
6. ~~Test workflow: dual-checkout (bbguild + bbguildwow) so plugin tests resolve core interfaces~~ Done

### Phase 1.8: Specialization system — COMPLETE (2.0.0-b4)
Issue #331. Adds a layer between class and role.
1. ~~Migration `v200b4`: `bb_specializations` table + `player_spec_id` column~~ Done
2. ~~`specialization` model with `load`/`save`/`delete`/`get_for_class`/`get_translations`~~ Done
3. ~~ACP CRUD on Edit Game page (specs panel + Add/Edit form)~~ Done
4. ~~ACP and UCP player edit dropdown filtered by class~~ Done
5. ~~Roster Spec column (listing + grid views) with i18n via bb_language~~ Done
6. ~~Optional `specialization_provider_interface` for plugins~~ Done
7. ~~`install_specs()` hook in `abstract_game_install`~~ Done
8. ~~bbguildwow Phase 4: 39 specs + icons + de/fr/it/es_x_tu translations~~ Done

### Phase 1.9: Security/standards audit, RC1 — COMPLETE (2.0.0-rc1, 2026-07-24)
1. ~~SQL injection hardening (#352): `sql_escape()`/`(int)` cast across game.php + rpg/{classes,races,roles,faction} models~~ Done
2. ~~Raw `$_GET` reads replaced with `request->is_set()`~~ Done
3. ~~`@unlink()`/`@file_exists()` replaced with phpBB filesystem service~~ Done
4. ~~PHP 8.2+ dynamic property deprecations fixed on `player`~~ Done
5. ~~`bbguild_version` moved out of `phpbb_config` into `ext::BBGUILD_VERSION` (#353)~~ Done
6. ~~Missing `u_bbguild`/`u_char*` direct-grants for REGISTERED/ADMINISTRATORS/GLOBAL_MODERATORS~~ Done
7. ~~`bb_language.language` widened `CHAR:2` → `VCHAR:10`~~ Done
8. ~~Tagged and released `v2.0.0-rc1` on GitHub~~ Done
9. ~~Forum-announced: all 9 game plugins + core published as individual posts~~ Done (2026-07-24, https://www.avathar.be/forum/viewforum.php?f=2) — first public forum announcement since `2.0.0-b1`; b2/b3/b4/rc2/rc3 were GitHub-only

### Phase 2: RC2 — bug fixes from manual testing — COMPLETE (2.0.0-rc2, tagged 2026-07-24)
1. ~~UCP "bbGuild" tab hidden for ADMINISTRATORS-only accounts — granted `u_charclaim`/`u_charadd`/`u_chardelete`/`u_charupdate`~~ Done
2. ~~Roster search form disappearing on zero-result search~~ Done
3. ~~Roster class filter broken in grid view~~ Done
4. ~~Roster class/armor filter split into independent dropdowns~~ Done
5. ~~Roster search box CSS (class collision, box-model alignment)~~ Done
6. ~~Documentation sweep: composer.json, README, CHANGELOG, architecture.md, CLAUDE.md, cleanup.sql~~ Done

### Phase 2.5: RC3 — bug fixes from manual testing (2.0.0-rc3)
1. ~~Fatal error `getPlayerId()` undefined method on UCP character-add, UCP character-edit, and ACP roster character-edit forms (#354)~~ Done

### Phase 2.6: RC4 — bug fixes + ACP restructure (2.0.0-rc4)
1. ~~ACP restructured: new **Game settings** category (`ACP_BBGUILD_GAMESETTINGS`); Game List module moved into it (migration `v200rc4`)~~ Done
2. ~~Game-settings region silently discarded on save (#357); stale 7-day guild cache; empty-MOTD header error (#28); faction dropdown snap (#29); default roster level 50 → 1~~ Done

### Phase 2.7: RC5 — dead ACP game buttons + plugin dependency gate (2.0.0-rc5)
1. ~~Wire up / clean up the ACP Games list page: remove redundant "Install from game plugin", wire custom-game Add and Default game Confirm (#371)~~ Done
2. ~~All 9 game plugins now hard-require bbGuild core ≥ 2.0.0-rc5 — `MIN_BBGUILD_VERSION` check in each plugin's `ext.php::is_enableable()` (the one enforced gate), composer `soft-require` bumped to `>=2.0.0-rc5` (advisory). Migration `depends_on` intentionally left at core `v200b4` (schema-correctness dep, not a version knob)~~ Done

### Phase 2.8: 2.0.0 stable — COMPLETE (2.0.0, tagged 2026-09-12)
1. ~~Close #244 (only remaining 2.0.0-milestone issue) — reduced scope to the essentials already shipped (specialization/roster/player CRUD unit coverage), split the remaining migration/full-CRUD coverage gap into a dedicated follow-up (#372, milestoned 2.1.0)~~ Done
2. ~~Version bump: `ext::BBGUILD_VERSION` / `composer.json` `2.0.0-rc5` → `2.0.0`~~ Done — version-number/pairing-lock step only, no schema or code change since rc5
3. ~~`bbguildwow`'s `MIN_BBGUILD_VERSION` / composer `soft-require` pairing bumped to `>=2.0.0`~~ Done

### Phase 3: 2.1.0 — COMPLETE (2.1.0, tagged 2026-09-22)
- #361 — Core character-sync scheduler contract + cron — **shipped**
- #362 — bbguildwow character-sync handler (armory equipment) — **shipped**
- #363 — Gear tooltips via bbTips + capture bonus IDs — **shipped** (implemented under bbguildwow's `2.1.0-b1` line; found fully committed but undocumented during this release pass, changelog/issue now reconciled)
- #360 — Portal: page-level guild tabs — **shipped** (merged ffeb450d, closed 2026-09-13)
- #364 — Character page polish (layout + async stats) — **shipped**, closed 2026-09-18. Async `/bbguildwow/character-stats/{player_id}` endpoint replaces 4 synchronous Battle.net calls; layout redesign (hero render in header, two-column equipment, stat cards) shipped via #375's Character tab restyle.
- #365 — Per-character achievements view — **shipped** as a tracking issue, closed 2026-09-18; concrete implementation continues in bbguildwow#44.
- #366 — Guild statistics portal module — **shipped** (5b04fe69, closed 2026-09-12; `portal.module.statistics` tagged as a built-in module in `config/portal_services.yml`). Delivered the numbers/percentage lists (class/race/level distribution) but not the chart/graph visualization or optional build-list #279 also asked for — #279 reopened 2026-09-14 and moved to 2.2.0 for that remaining scope; bbDKPMOD's `dkp/view/stats_classes.html` (jQuery Flot pie charts for % members / % loot by class) is real prior art for the chart half, though its loot/DKP data stays out of scope per bbDKP v2
- #367 — Complete plugin spec data for 8 non-WoW games — **closed as not planned**, 2026-09-18 (audited all 8 plugins against bbguildwow as reference; found the games already have real, researched data — several intentionally-empty `spec_catalog()` returns are cited/documented decisions, not gaps; the one confirmed gap is thinner translation coverage vs. WoW's 4 languages. Superseded in practice by the per-plugin spec-seeding sub-issues below, all of which shipped independently.)
- #369 — Character-based forum avatars, restores pbwowext#10 pt1 — **shipped**
- #370 — bbGuild event catalogue, phase 1 (in-process events only) — **shipped**, merged [PR #378](https://github.com/avatharbe/bbguild/pull/378) 2026-09-14; 12 new `trigger_event()` call sites (character CRUD/claim/unclaim, sync completion, roster/portal render, recruitment, MOTD) + retroactive docs for the 10 pre-existing events + new `contrib/Events.md` catalogue mirroring `avathar/recenttopics`'s convention. Tagged `@since 2.1.0` (ships this train, not 2.3.0 as originally scoped). #370 itself stays open under milestone 2.3.0 for the remaining read-API phase 2 work — not a separate not-yet-filed issue, despite this doc previously implying that.
- #372 — Unit test coverage: migrations + remaining guild/player CRUD paths, split from #244 — **shipped**, closed 2026-09-18. Migration idempotency test, guild CRUD success-path tests, and player CRUD beyond claim/unclaim all landed in `a3864af8` (102 local tests, CI matrix green as of `b1842bd2`). ACP/UCP controller-level coverage stays explicitly out of scope, tracked separately.
- #373 — About page popup + footer copyright credit — **shipped**, closed 2026-09-13. `/about` route (headerless popup via `simple_header`/`simple_footer`), footer link, credits pulled from the existing (previously unused) bbDKP/EQDkp-era language strings, current maintainer shown by handle only.
- #374 — New guilds got an empty portal (no roster/MOTD) — **shipped**. `seed_guild_layout()` copies its default layout from `guild_id=0`, but no migration had ever populated that template (only the removable `guild_id=1` demo guild from `v200b3` had one). Fixed via migration `v210b3/fix_default_portal_template`, which seeds the `guild_id=0` template directly and backfills any existing guild that still has zero tabs. Found via Bête Noire (`guild_id=2`) rendering a completely empty portal despite active roster sync.
- #375 — Player-detail sub-tab bar, core half — **shipped**, merged [PR #376](https://github.com/avatharbe/bbguild/pull/376) 2026-09-13. New `player_detail_tab_interface` + `bbguild.player_detail_tab` tagged-service collection (`player_detail_tab_registry`) let game plugins register additional player-detail tabs; `view_controller`/routing extended with an optional tab slug, Character stays core's built-in first tab. bbguildwow's restyled Character tab + new Talents/Raid Progression/PVP tabs are the first consumer (its own changelog/roadmap).
- #377 — UCP character-add 503 (`player.php` never initialized `$deactivate_reason`, `Makeplayer()`→`Updateplayer()` writes null into a `NOT NULL` column) — **shipped**, closed 2026-09-13, `3e2c1d3d`. Found during #370's manual verification pass, unrelated pre-existing bug.
- #279 — Guild statistics: chart/graph visualization + optional build list — reopened 2026-09-14, moved to milestone 2.2.0. Was closed as superseded by #366, but #366 only ever delivered the numbers/percentage list half of #279's ask; the charting and build-list parts were never built. See #366 above for prior-art notes (bbDKPMOD's Flot pie charts).
- #380 — Unify guild portal-block panes with the player-detail pane style — **shipped**, `22b9f0f9`, closed 2026-09-21. `_block_config.html`'s `C_BLOCK_*`/`LR_BLOCK_*` wrappers rewritten to emit `.player-detail-pane`/`.player-detail-pane-title` markup instead of the old Board3 `forabg`/`topiclist` wrapper, so every portal module reads as one visual system across the guild front page and character/talents/achievements/pvp pages.
- #381 — Migrate legacy free-text `player_spec` text → `player_spec_id` — split out of #331 (closed at 2.0.0-rc4, Phase 5 left as an unchecked todo there) into its own issue, **pulled into 2.1.0**, then **closed without a migration**: existing installs aren't a support concern (clean install is the path forward), so there's no real backlog to backfill in practice.
- #382 — Newly-registered/banned accounts selectable in the ACP character-link "Username" dropdown — **shipped**, closed 2026-09-21. Dropdown only excluded BOTS/GUESTS (hardcoded ids); added `NEWLY_REGISTERED` and `banned`, both resolved by group name at request time rather than hardcoded ids (only GUESTS/BOTS are guaranteed-stable ids across installs).
- #383 — Squash 2.1.0 migrations (`v210b1`/`v210b2`/`v210b3`, plus anything else that lands) into a single one before release, matching the 2.0.0 train's squash at `v200b3` — **shipped**, `2ec57f25`, closed 2026-09-22. Existing installs aren't a concern (clean install is the supported path), so no need to preserve fine-grained migration history for this train.
- ACP roster listing: split the combined Race/Class column into separate **Race** / **Class** / **Spec** columns (each with its icon where available), reusing the same spec-resolution + legacy-text-fallback pattern as the front-end roster's `resolve_spec()`. Also added the previously-missing race-name join to `guilds::list_players()` (only the race image was ever shown before). — **shipped**, `788db9d4`.
- #331 Phase 3c — Recruitment spec filter (not started, 2.2.0)
- All 9 plugin Phase 4 spec-seeding sub-issues (eq, eq2, ffxi, ffxiv, gw2, lineage2, lotro, swtor, bbguildwow#26 for WoW) — **shipped**, all closed by 2026-09-16 (gw2's shipped earlier, 2026-07-24). Supersedes this doc's previous "8 of 9 open" note.
- #278 (achievements) and #290 (claim/unclaim) confirmed shipped in b2/pre-rc1 — removed from this list

## Key Files

- `ext.php` - Extension entry point, requirement checks
- `config/services.yml` - Dependency injection
- `config/routing.yml` - URL routes
- `event/main_listener.php` - phpBB event hooks
- `composer.json` - Package metadata
