# Main character in the forum profile (#231, #368) Implementation Plan

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:subagent-driven-development (recommended) or superpowers:executing-plans to implement this plan task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking.

**Goal:** A member's main character shows next to their posts and on their profile (PBWoW3 / WoW-forum layout), backed by one custom profile field that stores the `player_id`, with WoW extras and a hover card from bbguildwow.

**Architecture:** Core adds a CPF type, a resolver that picks each member's main character in one query, a listener that feeds viewtopic and the profile page, template-event blocks for prosilver and PBWoW3, and the public events `avathar.bbguild.main_character_display` / `main_character_changed`. bbguildwow listens to the display event for class colour, achievement points, item level and render, serves the hover card from its own route, and points the #369 avatar at the main character.

**Tech Stack:** PHP 8.1, phpBB 3.3 extension API (profilefields types, migrations, event dispatcher, Twig template events), PHPUnit (mock-based, `PHPUnit\Framework\TestCase`, as in `tests/ucp/bbguild_module_test.php`), GitHub Actions CI.

**Spec:** `docs/superpowers/specs/2026-11-30-issue-231-368-main-character-design.md` (mockup: `docs/superpowers/specs/assets/2026-11-30-main-character-mockup.html`).

## Global Constraints

- Repos and branches: core `avathar/bbguild` on `issue-231-368-main-character`; bbguildwow `avathar/bbguildwow` on `issue-368-main-character-extras`. Milestone `2.2.0` (due 2026-12-15).
- PHP ≥ 8.1, phpBB ≥ 3.3.0. No change to phpBB core files or to the PBWoW3 style; templates only through template events.
- CPF ident `bbguild_main_char`, database type `UINT`, value = `player_id`, 0 = none. Nothing else from the character is written to `phpbb_profile_fields_data`.
- Field defaults: active, `field_show_on_vt = 1`, `field_show_profile = 1`, `field_show_on_ml = 0`, `field_show_on_reg = 0`, `field_show_on_ucp = 1`.
- Resolution rule (everywhere): stored value if that character exists and its `phpbb_user_id` is the member; else the member's lowest claimed `player_id`; else none.
- Viewtopic: at most one extra bbguild query per page, never one per post. No Battle.net call during any page view.
- Next to posts only the rich block shows (the plain `bbguild_main_char` line is removed from `custom_fields`); the full profile page shows both.
- Viewers without `u_bbguild` see the character lines without links and without the hover card.
- New events are documented in `contrib/Events.md` with `@event`, `@var`, `@since 2.2.0`.
- bbTips is optional: detect `avathar.bbtips.linker` with `$container->has()`, as `bbguildwow/portal/player_detail_tabs/talents_tab.php:128-131` does.
- Verification: `php -l` on changed files locally; unit tests run in CI (no local phpBB test bootstrap). Each task ends with a push and a green Tests workflow on the branch.
- Every changed user-facing string goes through `language/en/*.php` (other languages fall back to English).
- Commit messages end with `Co-Authored-By: Claude Opus 5.5 <noreply@anthropic.com>`.

## Review Focus

1. Main character whose guild was deleted or whose `player_guild_id` points nowhere → block still shows, without `<guild>` (LEFT JOIN, not INNER). Test in Task 3.
2. Board with several games; poster's main character is not WoW → core block only, no WoW extras, no hover card. Test in Task 8.
3. Character with class 0 / race 0 / level 0 (sync could not map) → fallback icons via the #389 chain and no level badge for level 0. Test in Task 4.
4. Same poster with many posts on one page, and a page with 25 different posters → resolver called once per page, character data reused per poster. Test in Task 4.
5. Guest viewer on a board where Guests lack `u_bbguild` → no player link, no card trigger in the template vars. Test in Task 4.

---

### Task 1: The `main_character` profile field type (core)

**Files:**
- Create: `profilefields/type_main_character.php`
- Create: `styles/all/template/profilefields/main_character.html` (UCP/ACP edit `<select>`)
- Modify: `config/services.yml` (new service), `language/en/common.php` (+ keys)
- Test: `tests/profilefields/type_main_character_test.php`

**Interfaces:**
- Produces: service `avathar.bbguild.profilefields.type.main_character`, class `avathar\bbguild\profilefields\type_main_character extends \phpbb\profilefields\type\type_base`, tagged `profilefield.type`. Constructor `(\phpbb\request\request_interface $request, \phpbb\template\template $template, \phpbb\user $user, \phpbb\db\driver\driver_interface $db, \phpbb\controller\helper $helper, string $players_table, string $classes_table, string $races_table, string $language_table)`.
- `get_name_short(): string` → `'main_character'`; `get_database_column_type(): string` → `'UINT'`; `get_service_name(): string` → `'avathar.bbguild.profilefields.type.main_character'`; `get_template_filename(): string` → `'@avathar_bbguild/profilefields/main_character.html'`.
- `validate_profile_field(&$field_value, $field_data): false|string` → `false` when `$field_value` is 0 or a `player_id` whose `phpbb_user_id` is the profile's user; else the lang key `BBGUILD_MAIN_CHAR_INVALID`.
- `get_profile_value($field_value, $field_data): ?string` → `null` for 0; else `<a href="{player route}">Name</a> (Level Race Class)` with name escaped. Player route: `avathar_bbguild_player` with `guild_id`, `player_id`.
- `get_profile_value_raw($field_value, $field_data): int` → `(int) $field_value`.
- `generate_field($profile_row, $preview_options = false): void` → assigns a `main_character` block with the user's claimed characters (`player_id`, `NAME`, `S_SELECTED`) and a "None" option.

- [ ] **Step 1: Write the failing tests**

`test_database_column_type_is_uint` → `assertSame('UINT', $type->get_database_column_type())`.
`test_validate_accepts_zero` → `assertFalse($type->validate_profile_field($v = 0, $field))`.
`test_validate_accepts_own_character` (db mock returns `phpbb_user_id = 2` for player 7, profile user 2) → `assertFalse(...)`.
`test_validate_rejects_other_users_character` (owner 3, profile user 2) → `assertSame('BBGUILD_MAIN_CHAR_INVALID', ...)`.
`test_validate_rejects_unknown_player` (no row) → `assertSame('BBGUILD_MAIN_CHAR_INVALID', ...)`.
`test_profile_value_null_for_zero` → `assertNull($type->get_profile_value(0, $field))`.
`test_profile_value_links_to_player_page` (player 7 "Xeenia", guild 1, level 80, "Pandaren", "Monk"; helper->route stub returns `/guild/1/player/7`) → `assertStringContainsString('href="/guild/1/player/7"', $out)` and `assertStringContainsString('Xeenia', $out)` and `assertStringContainsString('80 Pandaren Monk', $out)`.
`test_profile_value_escapes_name` (name `<b>X</b>`) → `assertStringNotContainsString('<b>X</b>', $out)`.

- [ ] **Step 2:** `php -l` on the test file; push; Expected: Tests workflow FAILS on the new tests (class not found).
- [ ] **Step 3: Implement** the class and template; add the service (arguments `@request`, `@template`, `@user`, `@dbal.conn`, `@controller.helper`, and the four `%avathar.bbguild.tables.bb_*%` parameters); language keys `BBGUILD_MAIN_CHAR` ("Main character"), `BBGUILD_MAIN_CHAR_EXPLAIN`, `BBGUILD_MAIN_CHAR_NONE`, `BBGUILD_MAIN_CHAR_INVALID`, `FIELD_MAIN_CHARACTER` (type name in ACP).
- [ ] **Step 4:** `php -l` on changed PHP; push; Expected: Tests workflow green.
- [ ] **Step 5: Commit** — `Add the main character profile field type (#231)`

### Task 2: Migration that creates the field (core)

**Files:**
- Create: `migrations/v220/release_2_2_0_main_character.php`
- Test: `tests/system/main_character_migration_test.php`

**Interfaces:**
- Consumes: Task 1 service name.
- Produces: class `avathar\bbguild\migrations\v220\release_2_2_0_main_character extends \phpbb\db\migration\profilefield_base_migration`, `depends_on()` → `['\avathar\bbguild\migrations\v210\release_2_1_0']`; `$profilefield_name = 'bbguild_main_char'`, `$profilefield_database_type = ['UINT', 0]`, `$profilefield_data` = the Global Constraints defaults plus `field_type = 'avathar.bbguild.profilefields.type.main_character'`, `field_ident = 'bbguild_main_char'`, `field_length = 0`, `field_minlen = 0`, `field_maxlen = 0`, `field_validation = ''`, `field_novalue = 0`, `field_default_value = 0`, `field_required = 0`, `field_hide = 0`, `field_no_view = 0`, `field_is_contact = 0`; `$profilefield_language_data` uses lang name "Main character".

- [ ] **Step 1: Write the failing test** `test_profilefield_definition`: reflect the protected properties and assert ident `bbguild_main_char`, type `['UINT', 0]`, `field_show_on_vt === 1`, `field_show_profile === 1`, `field_show_on_ml === 0`, `field_show_on_reg === 0`, `field_show_on_ucp === 1`, `field_type` = the Task 1 service name, and `depends_on()` as above.
- [ ] **Step 2:** push; Expected: FAIL (class missing).
- [ ] **Step 3: Implement** the migration (no custom `update_data` beyond the base class).
- [ ] **Step 4:** extend `tests/functional/smoke_migration_idempotency_test.php` only if it enumerates migrations explicitly (check first); push; Expected: green, including the functional install job.
- [ ] **Step 5: Commit** — `Create the Main character profile field on install (#231)`

### Task 3: Main character resolver (core)

**Files:**
- Create: `model/player/main_character_resolver.php`
- Modify: `config/services.yml`
- Test: `tests/player/main_character_resolver_test.php`

**Interfaces:**
- Produces: service `avathar.bbguild.main_character_resolver`, class `avathar\bbguild\model\player\main_character_resolver`, constructor `(\phpbb\db\driver\driver_interface $db, string $players_table, string $guild_table, string $ranks_table, string $classes_table, string $races_table, string $factions_table, string $language_table, string $profile_fields_data_table, \phpbb\config\config $config)`; the class/race name language is `$config['bbguild_lang']`, read at call time.
- `resolve(array $user_ids): array` → `[user_id => player_row]` for members that have a main character; members without claimed characters are absent. `player_row` keys: `player_id, user_id, game_id, player_name, player_level, player_class_id, player_race_id, player_gender_id, player_spec_id, player_title, player_realm, player_region, player_armory_url, player_portrait_url, player_guild_id, guild_name (nullable), rank_name (nullable), class_name, class_image, race_name, race_image (gender-aware: image_male / image_female), faction_id, faction_name`.
- Implementation constraint: exactly **one** `sql_query()` per call: claimed characters of all `$user_ids` LEFT JOIN guild / rank / class+language / race+language / faction, plus `LEFT JOIN profile_fields_data ON user_id` for `pf_bbguild_main_char`; pick per user in PHP with the resolution rule. Empty `$user_ids` → `[]` without a query.

- [ ] **Step 1: Write the failing tests** (mock `driver_interface`, count `sql_query` calls, feed rows via `sql_fetchrow`):
`test_empty_input_runs_no_query` → `assertSame([], $r->resolve([]))`, query count 0.
`test_uses_stored_choice_when_owned` (user 2 owns 7 and 9, stored 9) → `[2]['player_id'] === 9`.
`test_falls_back_to_lowest_claimed_when_stored_not_owned` (stored 5, user owns 7, 9) → 7.
`test_falls_back_when_nothing_stored` (stored 0, owns 9, 7) → 7.
`test_user_without_characters_is_absent` → `assertArrayNotHasKey(3, $result)`.
`test_one_query_for_many_users` (users 1..25) → query count 1.
`test_missing_guild_keeps_character` (row with `guild_name = null`) → present, `guild_name` null. *(Review Focus 1)*
`test_female_race_image` (gender 1, image_female `wow_pandaren_female`) → `race_image === 'wow_pandaren_female'`.

- [ ] **Step 2:** push; Expected: FAIL.
- [ ] **Step 3: Implement** the resolver and service (`%tables.profile_fields_data%` for the CPF data table; `%avathar.bbguild.tables.bb_factions%`, `bb_ranks`, `bb_language` as named in `config/tables.yml`; `@config`).
- [ ] **Step 4:** push; Expected: green.
- [ ] **Step 5: Commit** — `Resolve each member's main character in one query (#231)`

### Task 4: Viewtopic and profile listener + display event (core)

**Files:**
- Create: `event/main_character_listener.php`
- Modify: `config/services.yml` (tag `event.listener`)
- Test: `tests/event/main_character_listener_test.php`

**Interfaces:**
- Consumes: Task 3 `resolve()`; `avathar.bbguild.asset_url_resolver` for icon URLs (#389 fallback chain).
- Produces: subscribed events `core.viewtopic_modify_post_data` → `load_page_characters($event)` (resolve all posters from `user_cache` keys once); `core.viewtopic_modify_post_row` → `assign_post_character($event)`; `core.memberlist_view_profile` → `assign_profile_character($event)`.
- Public event `avathar.bbguild.main_character_display`, vars `player_row` (array), `tpl_ary` (array), `context` (`'viewtopic'|'profile'`), fired once per character per page before the vars are assigned; listeners may add keys to `tpl_ary`. `player_row` additionally carries `page_player_ids` (int[]: every resolved main-character `player_id` on this page; on the profile page just the one), so game plugins can batch their own lookups.
- Template vars on `postrow` (and top-level `BBGUILD_PROFILE_CHAR_*` on the profile page): `S_BBGUILD_CHAR` (bool), `BBGUILD_CHAR_NAME`, `U_BBGUILD_CHAR` (empty without `u_bbguild`), `S_BBGUILD_CHAR_CARD` (false without `u_bbguild`; plugins set it true), `BBGUILD_CHAR_LEVEL` (0 → not shown), `BBGUILD_CHAR_RACE`, `BBGUILD_CHAR_CLASS`, `BBGUILD_CHAR_RACE_ICON`, `BBGUILD_CHAR_CLASS_ICON`, `BBGUILD_CHAR_GUILD`, `BBGUILD_CHAR_FACTION_ID`, `BBGUILD_CHAR_PLAYER_ID`, `BBGUILD_CHAR_GAME_ID`.
- Strip rule: in `assign_post_character`, when the poster has a character and the field is visible on viewtopic, remove the `custom_fields` entry whose `PROFILE_FIELD_IDENT === 'bbguild_main_char'` from `$cp_row['blockrow']` and unset `PROFILE_BBGUILD_MAIN_CHAR_*` from `$cp_row['row']`; write `cp_row` and `post_row` back to the event. Only show the block if the field is present in `$cp_row['row']` (= visible here).

- [ ] **Step 1: Write the failing tests:**
`test_resolver_called_once_per_page` (user_cache with users 2, 3; then 6 post rows) → resolver mock `expects($this->once())`. *(Review Focus 4)*
`test_post_row_gets_character_vars` → `S_BBGUILD_CHAR === true`, `BBGUILD_CHAR_NAME === 'Xeenia'`, `BBGUILD_CHAR_LEVEL === 80`.
`test_plain_field_line_removed` → `cp_row['blockrow']` no longer has ident `bbguild_main_char`; other fields kept.
`test_hidden_field_shows_nothing` (no `PROFILE_BBGUILD_MAIN_CHAR_VALUE` in `cp_row['row']`) → `S_BBGUILD_CHAR` false/absent.
`test_no_link_without_permission` (auth `u_bbguild` false) → `U_BBGUILD_CHAR === ''` and `S_BBGUILD_CHAR_CARD === false`. *(Review Focus 5)*
`test_unknown_class_and_level_zero` (class 0, level 0) → class icon is the fallback URL from the resolver mock, `BBGUILD_CHAR_LEVEL === 0`. *(Review Focus 3)*
`test_display_event_can_add_vars` (dispatcher listener adds `BBGUILD_CHAR_CLASS_COLOUR`) → present in `post_row`.
`test_display_event_carries_page_player_ids` (posters 2→7, 3→9) → the event's `player_row['page_player_ids']` equals `[7, 9]` in any order.
`test_profile_page_vars` (memberlist event) → `BBGUILD_PROFILE_CHAR_NAME` assigned, plain field line **kept**.

- [ ] **Step 2:** push; Expected: FAIL.
- [ ] **Step 3: Implement** the listener (constructor: auth, template, helper, dispatcher, resolver, asset resolver); document `main_character_display` in `contrib/Events.md`.
- [ ] **Step 4:** push; Expected: green.
- [ ] **Step 5: Commit** — `Show the main character next to posts and on the profile (#231, #368)`

### Task 5: Templates and CSS (core)

**Files:**
- Create: `styles/all/template/event/viewtopic_body_avatar_before.html`, `styles/all/template/event/viewtopic_body_post_author_after.html`, `styles/all/template/event/memberlist_view_content_prepend.html` (profile block), `styles/all/theme/main_character.css` (+ include via `overall_header_head_append` event if the extension has none yet)
- Create: `styles/pbwow3/template/event/viewtopic_body_avatar_before.html` (own `<div class="icons-frame">` with `game-icon-a` race, `-b` class, `-c` faction; only `{% if postrow.S_BBGUILD_CHAR %}`), `styles/pbwow3/template/event/viewtopic_body_post_author_after.html`, `styles/pbwow3/theme/bbguild_main_character.css` (level badge over the portrait frame's round area)
- Test: `tests/template/main_character_templates_test.php`

**Interfaces:**
- Consumes: Task 4 template vars. Layout from the mockup: line 1 `Name <Guild>`; line 2 `Level Race Class` with class `bbguild-char-class` (colour from `postrow.BBGUILD_CHAR_CLASS_COLOUR` when set) and achievement points when `postrow.BBGUILD_CHAR_ACHIEVEMENTS` is set; card trigger element `data-bbguild-card="{{ postrow.BBGUILD_CHAR_PLAYER_ID }}"` only `{% if postrow.S_BBGUILD_CHAR_CARD %}`.
- The PBWoW3 files must not set or test `S_PBWOW_AVATARS`.

- [ ] **Step 1: Write the failing static tests** (read template files): every template wraps output in `{% if postrow.S_BBGUILD_CHAR %}` (profile: `BBGUILD_PROFILE_CHAR`); no template contains `S_PBWOW_AVATARS`; the card trigger appears only inside `{% if postrow.S_BBGUILD_CHAR_CARD %}`; every `{{ … }}` inside a `data-` or `href` attribute uses an attribute-safe var (`U_*`, `*_ID`) or `|e('html_attr')`.
- [ ] **Step 2:** push; Expected: FAIL (files missing).
- [ ] **Step 3: Implement** the templates and CSS to match `docs/superpowers/specs/assets/2026-11-30-main-character-mockup.html`.
- [ ] **Step 4:** push; Expected: green. Manual: prosilver and PBWoW3 topic page and profile page on a test board look like the mockup; no character → no empty frame.
- [ ] **Step 5: Commit** — `Templates for the main character block on prosilver and PBWoW3 (#368)`

### Task 6: Choosing the main character in the UCP + change event (core)

**Files:**
- Modify: `ucp/bbguild_module.php` (mode `char`: "Set as main" per character row), `styles/all/template/ucp_bbguild_char*.html` (button), `language/en/ucp.php`
- Create: `event/main_character_change_listener.php` (or add to Task 4 listener if it stays small)
- Test: `tests/ucp/main_character_ucp_test.php`

**Interfaces:**
- Consumes: Task 3 resolver (to read the current effective main character).
- Produces: public event `avathar.bbguild.main_character_changed`, vars `user_id` (int), `old_player_id` (int, effective value before), `new_player_id` (int); fired from (a) the UCP "Set as main" action, which writes `pf_bbguild_main_char` for the user after checking ownership and `check_form_key`, and (b) `core.ucp_profile_info_modify_sql_ary` when `cp_data['pf_bbguild_main_char']` differs from the stored value. Documented in `contrib/Events.md`.

- [ ] **Step 1: Write the failing tests:** `test_set_as_main_writes_field_and_fires_event` (owned player 9) → UPDATE/INSERT on profile_fields_data with `pf_bbguild_main_char = 9`, event fired with old 7 / new 9; `test_set_as_main_rejects_foreign_character` → no write, `FORM_INVALID`-style error; `test_set_as_main_requires_form_key`; `test_profile_form_change_fires_event`; `test_unchanged_profile_form_fires_nothing`.
- [ ] **Step 2:** push; Expected: FAIL.
- [ ] **Step 3: Implement.** Write the CPF value through `\phpbb\profilefields\manager::update_profile_field_data()` (service `profilefields.manager`) so phpBB's own row handling is used.
- [ ] **Step 4:** push; Expected: green.
- [ ] **Step 5: Commit** — `Choose the main character in the UCP (#231)`

### Task 7: Core docs and PR

**Files:** `contrib/CHANGELOG.md` (2.2.0 section), `contrib/Events.md` (both events, if not done in Tasks 4/6), `CLAUDE.md` (roadmap status line for #231/#368).

- [ ] **Step 1:** changelog lines: `[NEW]` main character next to posts and on the profile (#231, #368); `[NEW]` events `main_character_display`, `main_character_changed`.
- [ ] **Step 2:** push; open PR `issue-231-368-main-character` → `main`, milestone 2.2.0, body "Fixes #231" + manual test list from the spec. Expected: CI green.
- [ ] **Step 3:** the human partner merges before Task 10 starts (bbguildwow's CI checks out core `main`).

### Task 8: WoW extras listener (bbguildwow)

**Files:**
- Create: `event/main_character_listener.php`, `game/class_colours.php` (constant map)
- Modify: `config/services.yml`
- Test: `tests/event/main_character_listener_test.php`

**Interfaces:**
- Consumes: core event `avathar.bbguild.main_character_display` (`player_row`, `tpl_ary`, `context`).
- Produces: adds `BBGUILD_CHAR_CLASS_COLOUR` (hex, from `class_colours::by_class_id(int): ?string`, WoW class ids 1–13 as seeded in `game/wow_installer.php`; 0 → null), `BBGUILD_CHAR_ACHIEVEMENTS` (int; sum of earned points for the player as the achievements tab computes it), `BBGUILD_CHAR_ITEM_LEVEL` (int; rounded average of `bb_player_equipment.item_level` over slots with item_level > 0, excluding `SHIRT` and `TABARD`), `BBGUILD_CHAR_RENDER` (`player_render_url`), and `S_BBGUILD_CHAR_CARD = true` only when it was not forced false by core (no `u_bbguild`).
- Only acts when `player_row['game_id'] === 'wow'`.
- Achievement points and item level: one query each per request, on the first event, for all ids in `player_row['page_player_ids']` (Task 4); results cached in the listener keyed by `player_id`.

- [ ] **Step 1: Write the failing tests:** `test_non_wow_character_untouched` *(Review Focus 2)*; `test_class_colour_for_monk` → `#00FF98`; `test_class_colour_unknown_class_is_null`; `test_item_level_average_excludes_shirt_and_tabard`; `test_achievement_points_summed`; `test_card_flag_respects_core_false`; `test_one_query_per_page_for_many_characters`.
- [ ] **Step 2:** push; Expected: FAIL.
- [ ] **Step 3: Implement.**
- [ ] **Step 4:** push; Expected: green.
- [ ] **Step 5: Commit** — `Add WoW details to the main character block (#368)`

### Task 9: Hover card route (bbguildwow)

**Files:**
- Create: `controller/character_card_controller.php`, `styles/all/template/character_card.html`, `styles/all/template/event/overall_footer_after.html` (loads `main_character_card.js` once), `styles/all/theme/main_character_card.js` / `.css`
- Modify: `config/routing.yml`, `config/services.yml`, `language/en/wow.php`
- Test: `tests/controller/character_card_controller_test.php`

**Interfaces:**
- Produces: route `avathar_bbguildwow_character_card`, path `/guild/character/{player_id}/card`, requirement `player_id: \d+`, controller `card(int $player_id): \Symfony\Component\HttpFoundation\Response` returning an HTML fragment (no page header/footer). 403 without `u_bbguild`; 404 for unknown or non-WoW players.
- Content: name, title, level race class (class colour), spec, `<guild>` + rank, realm (region) · faction, item level, achievement points, up to 6 gear items (slots `HEAD, CHEST, LEGS, MAIN_HAND, OFF_HAND, TRINKET_1`, skipping empty) as bbTips WoW item links when `avathar.bbtips.linker` exists, else plain names; links to `avathar_bbguild_player` and `player_armory_url`.
- JS: on `mouseenter` of `[data-bbguild-card]`, fetch the route once per player (cache in a JS map), show a positioned tooltip; on `mouseleave` hide. No request on page load.

- [ ] **Step 1: Write the failing tests:** `test_forbidden_without_permission` (403); `test_not_found_for_unknown_player`; `test_not_found_for_non_wow_player`; `test_card_contains_name_level_and_links`; `test_gear_plain_without_bbtips` (container `has()` false → no bbTips markup); `test_gear_linked_with_bbtips` (linker mock `wow()->build_link('item', …)` called per item).
- [ ] **Step 2:** push; Expected: FAIL.
- [ ] **Step 3: Implement.**
- [ ] **Step 4:** push; Expected: green. Manual: hover on a topic page shows the card with live Wowhead tooltips on gear (bbTips installed) and plain names without it.
- [ ] **Step 5: Commit** — `Hover card for the main character (#368)`

### Task 10: Avatar follows the main character (bbguildwow; after core PR is merged)

**Files:**
- Modify: `sync/character_sync_handler.php` (avatar step), `config/services.yml` (inject `avathar.bbguild.main_character_resolver`)
- Create/Modify: listener for `avathar.bbguild.main_character_changed` (add to `event/main_character_listener.php`)
- Test: `tests/sync/character_sync_avatar_test.php`

**Interfaces:**
- Consumes: core `main_character_resolver::resolve(array $user_ids): array`; event `avathar.bbguild.main_character_changed` (`user_id`, `old_player_id`, `new_player_id`); constant `character_sync_handler::AVATAR_DRIVER_NAME`.
- Rule: set or replace the avatar only when the user's `user_avatar_type` is empty or equals `AVATAR_DRIVER_NAME`; source = the **main** character's render (fallback portrait). On `main_character_changed`, re-apply immediately under the same rule.

- [ ] **Step 1: Write the failing tests:** `test_sync_of_non_main_character_leaves_avatar`; `test_sync_of_main_character_sets_avatar_when_empty`; `test_never_overwrites_own_avatar` (type `avatar.driver.upload`); `test_main_change_replaces_character_avatar`; `test_main_change_keeps_own_avatar`.
- [ ] **Step 2:** push; Expected: FAIL.
- [ ] **Step 3: Implement.**
- [ ] **Step 4:** push; Expected: green.
- [ ] **Step 5: Commit** — `The character avatar follows the main character (#368)`

### Task 11: bbguildwow docs and PR

- [ ] **Step 1:** `contrib/CHANGELOG.md` 2.2.0 lines for Tasks 8–10.
- [ ] **Step 2:** push; open PR `issue-368-main-character-extras` → `main`, milestone 2.2.0, body "Part of avatharbe/bbguild#368" + manual test list. Expected: CI green.
- [ ] **Step 3:** after merge, close avatharbe/bbguild#368 with a comment linking both PRs.
