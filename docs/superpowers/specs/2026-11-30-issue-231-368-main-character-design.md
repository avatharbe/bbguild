# Issues #231 + #368 Design: Main character in the forum profile

**GitHub:** [avatharbe/bbguild#231](https://github.com/avatharbe/bbguild/issues/231) (roster integration with custom profile fields & UCP) and [avatharbe/bbguild#368](https://github.com/avatharbe/bbguild/issues/368) (profile fields with character info, restores [avatharbe/pbwowext#10](https://github.com/avatharbe/pbwowext/issues/10) part 2). Both milestone `2.2.0`.

**Goal:** A member's WoW main character shows next to their posts and on their profile, the way pbwow did and the official WoW forums do: character render as avatar, level, race and class icons, name and `<guild>`, "level race class" in the class colour with achievement points, and a hover card with more detail. The data comes from bbguild's own synced player table; members never type it in.

**Why:** pbwow's game profile fields were its most-requested feature and were removed in pbwowext 3.2.0 (2017) with the promise that bbguild would take them over. #369 (2.1.0) restored the avatar half. This restores the rest, and finishes #231's 2014 intent: expose the member's character through phpBB's custom profile field (CPF) system instead of patching viewtopic, with the player table as the only data source.

**Scope:** bbguild core (generic main-character mechanism, all games) + bbguildwow (WoW extras). PBWoW3 styling ships in bbguild/bbguildwow under `styles/pbwow3/`; the PBWoW3 style itself is not changed.

## Decisions taken

- **Approach A: one custom profile field type.** One CPF, "Main character", stores the member's `player_id`. Rejected: approach B (own UCP setting + template events, no CPF), because it is the "manipulation of viewtopic" #231 wanted to leave and the admin could not control where it shows.
- **One main character per member**, chosen in the UCP from their claimed characters; default = first claimed. (pbwow also supported exactly one; PayBas, 2014: "most people have a primary character anyway".)
- **Display aligned with pbwow / PBWoW3 and the official WoW forums** (validated against the mockup in `assets/2026-11-30-main-character-mockup.html`, an HTML fragment styled for the brainstorming viewer; open it in a browser):
  - avatar: character render (#369) in PBWoW3's portrait frame, level in the frame's round slot;
  - race and class icons in PBWoW3's existing `icons-frame` slots (`game-icon-a/-b/-c`);
  - under the username: `Name <Guild>`, then `80 Pandaren Monk` in the class colour + achievement points;
  - hover card (bbTips tooltip look): title, spec, guild rank, realm/region/faction, item level, achievement points, a few gear items with their Wowhead tooltips via bbTips, links to the character page and the armory.
- **The #369 avatar follows the main character**, still only when the member has no avatar of their own (pbwow and #369 both: the member's own avatar wins).
- **Member list: nothing** (pbwow had `field_show_on_ml = 0`).
- **Next to posts the character shows once:** only the rich block; bbguild empties the field's plain line there. **On the full profile page both** the plain field line and the larger block show. (Decided 2026-11-30.)
- **Milestone 2.2.0** (due 2026-12-15). (Decided 2026-11-30.)

## Non-goals

- Diablo / WildStar fields from pbwow: those games are not supported by bbguild.
- More than one displayed character per member.
- Changing the PBWoW3 style's own templates.
- Any Battle.net API call during a page view: everything shown comes from data the character sync already stored.

## Anti-goals (a failure even if it works)

- Character data duplicated into `phpbb_profile_fields_data` (only the `player_id` is stored there; #231's 2014 comments).
- Edits to phpBB core files or hard-coded viewtopic markup outside template events.
- More than a constant number of extra queries per viewtopic page (no query per post).

## Architecture

### 1. The profile field type (core)

- New CPF type service `avathar.bbguild.profilefields.type.main_character` (class `avathar\bbguild\profilefields\type_main_character`, extends `\phpbb\profilefields\type\type_base`, tagged `profilefield.type`), database column type `UINT` (the `player_id`, 0 = none).
- `get_profile_value()` returns the linked character name plus "level race class" as plain HTML, so the field also works as an ordinary profile-field line on any style and on the full profile page; it links to `/guild/{guild_id}/player/{player_id}`.
- `generate_field()` (UCP/ACP edit form): a `<select>` of the member's claimed characters (`bb_players.phpbb_user_id = user_id`), first option "None".
- `validate_profile_field()`: the chosen `player_id` must be 0 or a character claimed by that user.
- A migration creates one field of this type, ident `bbguild_main_char`, active, `field_show_on_vt = 1`, `field_show_profile = 1`, `field_show_on_ml = 0`, `field_show_on_reg = 0` (a new member has no claimed character yet), `field_show_on_ucp = 1`. Revert removes the field and its column.

### 2. Choosing and keeping the main character (core)

- The member changes it in UCP → Profile (the CPF edit form) and, for convenience, with a "Set as main" button on each row of the existing bbGuild UCP character list (`ucp/bbguild_module.php`), which writes the same CPF value.
- **Resolution rule (used everywhere the main character is shown or used, including the #369 avatar):** take the stored `bbguild_main_char` value only if that character exists and its `phpbb_user_id` is the member; otherwise use the member's first claimed character (lowest `player_id`); none claimed → no character. *(Builder-check call: this covers members who claimed characters before this feature existed, without a migration, and characters an admin reassigns or deletes in the ACP, where no `character_*` event fires. The stored value is only ever written by the member's own choice.)*
- No default-setting listeners on `character_claim` / `unclaim` / `delete` are needed; the resolution rule handles them.
- New public event `avathar.bbguild.main_character_changed` (`user_id`, `old_player_id`, `new_player_id`), fired whenever the value changes, documented in `contrib/Events.md`.

### 3. Showing it next to posts and on the profile (core)

- Batch load per viewtopic page: take the posters' `bbguild_main_char` values from the CPF data phpBB already loads, then load **all claimed characters of the page's posters** (`WHERE phpbb_user_id IN (...)`: name, level, race, class, gender, guild name, rank, spec, realm, region, title, faction via race, armory/portrait URLs) in **one** query and apply the resolution rule (§2) per poster. Hooks: `core.viewtopic_cache_user_data` / `core.viewtopic_post_rowset_data` (collect) and `core.viewtopic_modify_post_row` (assign).
- In `core.viewtopic_modify_post_row`, remove the `bbguild_main_char` entry from the post's `custom_fields` (and its `PROFILE_BBGUILD_MAIN_CHAR_*` vars) wherever the rich block is drawn, so the character does not show twice (PBWoW3 also lists profile fields in its profile dropdown). The full profile page keeps the plain field line.
- Respect the field's visibility: the block is only shown where phpBB shows the CPF (viewtopic only if `field_show_on_vt`, profile only if `field_show_profile`, and never when the field is hidden or the viewer may not see it).
- Viewers without `u_bbguild` (e.g. guests on a board that revoked it) see the character lines without links and without the hover card. *(Builder-check call.)*
- Template vars per post (`postrow.BBGUILD_CHAR_*`): name, link, level, race/class names and icon URLs (with the #389 fallback chain), guild name, faction id, plus whatever the game plugin adds (§4).
- New public event `avathar.bbguild.main_character_display` (`player_row`, `tpl_ary`, `context` = `viewtopic` | `profile`), fired per character before assignment, so game plugins add their extras. Documented in `contrib/Events.md`.
- Templates via template events only:
  - `styles/all/template/event/viewtopic_body_avatar_before.html` + `viewtopic_body_post_author_after.html`: simple block for prosilver and other styles (icons, two text lines).
  - `styles/pbwow3/template/event/viewtopic_body_avatar_before.html`: bbguild renders its **own** `<div class="icons-frame">` with `game-icon-a` (race), `-b` (class), `-c` (faction) images, reusing PBWoW3's CSS classes, **only for posters with a character**. It does not set `S_PBWOW_AVATARS` (that is page-wide and would frame every post). PBWoW3 has no CSS for a level slot, so bbguild ships `styles/pbwow3/theme/bbguild_main_character.css` placing the level badge over the frame's round area. *(Builder-check call.)*
  - the two lines under the name in `viewtopic_body_post_author_after`.
  - `memberlist_view_*` events for the full profile page: the same block, larger.

### 4. WoW extras (bbguildwow)

- Listener on `avathar.bbguild.main_character_display` adds: class colour (WoW class colour table), achievement points (from the synced achievements), average item level (from the synced equipment), render URL.
- Hover card: loaded on hover, not with the page. A route `avathar_bbguildwow_character_card` (`/guild/character/{player_id}/card`) returns an HTML fragment: title, spec, guild rank, realm/region/faction, item level, achievement points, up to N gear items as bbTips/Wowhead item links (so bbTips' tooltip script turns them into Wowhead tooltips), links to the character page and armory. Same permission as the character page (`u_bbguild`). A small script shows it as a tooltip next to the character lines.
- Avatar follows the main character: `character_sync_handler` sets the #369 avatar from the user's **main** character instead of the first synced one; a listener on `avathar.bbguild.main_character_changed` re-applies it immediately when the member's avatar is still the bbguildwow character avatar (`user_avatar_type = avatar.driver.bbguildwow_character`), and never touches an avatar of the member's own.
- bbTips is a soft dependency: without it, the gear lines are plain links.

### 5. Other games

They get the core block (§3) without the WoW extras: name, `<guild>`, level race class, icons.

## Testing

- `type_main_character`: validation (0, own claimed character, someone else's character, unknown id), `get_profile_value()` output, database column type.
- Main-character consistency: claim sets the default only when empty; unclaim/delete move it to the next claimed character or 0; `main_character_changed` fires with the right values.
- viewtopic batch: N posters → exactly one character query; posters without a main character get no block; visibility flags respected; the plain field line is removed from `custom_fields` where the block shows.
- Resolution rule: stored value owned by the member → used; stored value of a character now owned by someone else or deleted → first claimed character; nothing claimed → none.
- bbguildwow: avatar follows the main character only when the current avatar is the character avatar; card route permission and output; extras listener adds class colour / achievement points / item level.
- Manual, on a board with PBWoW3 and prosilver: the mockup layout (2026-11-30) next to posts, the profile page, the hover card with live Wowhead tooltips, changing the main character in the UCP.

## Left to the builder

- Exact class colour values and CSS for prosilver and PBWoW3 (match the mockup).
- How many gear items the card shows, and which slots.
- Language keys and their wording.
- Whether the "Set as main" button posts to the UCP character list or to the profile form.

