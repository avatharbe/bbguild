# bbGuild Family Roadmap (2.x)

*Updated 2026-12-14 (2.2.0-rc1 released, rc2 for bbguildwow). Working copy: `ext/avathar/bbguild` (+ plugins). Reconciled with GitHub milestones.*

## North star

Feature parity, measured against four benchmarks at once:

1. **phpBB native** — profiles, permissions, PMs, notifications.
2. **Legacy bbDKP MOD (1.4)** — MOD features not yet re-implemented.
3. **The extension family** — bbAccounts, bbDKP v2, bbPoints, and planned events/Gameworld/Discord.
4. **Guild-hosting sites** — guildsofwow.com as the external bar.

Releases are a **coordinated train** across bbGuild core + all 9 game plugins — shipped together and **pairing-locked** (every plugin hard-requires the current core version). **2.0.0 shipped stable 2026-09-12, publicly released 2026-09-14** (core `v2.0.0`; bbguildwow's pairing bumped to `>=2.0.0` — its own version stays at `2.1.0-b1`, already mid-feature-work; other plugins' 2.0.0 status not yet re-verified as part of this pass). GitHub Releases for [`v2.0.0-rc5`](https://github.com/avatharbe/bbguild/releases/tag/v2.0.0-rc5) and [`v2.0.0`](https://github.com/avatharbe/bbguild/releases/tag/v2.0.0) were published 2026-09-14 (tagged 2026-07-26/2026-09-12 respectively, but sat without a Release object until then).

**2.1.0 shipped and was publicly released 2026-09-22** — core [`v2.1.0`](https://github.com/avatharbe/bbguild/releases/tag/v2.1.0) plus a `v2.1.0` Release on all 8 non-WoW plugins and [`v2.1.1`](https://github.com/avatharbe/bbguildwow/releases/tag/v2.1.1) on bbguildwow (a same-day patch for equipment-sync stalls found in manual verification; its own `v2.1.0` tag has no separate Release object, 2.1.1 supersedes it). All 10 repos: milestone closed, CI green on `main`, nothing unpushed. The author published the per-release forum posts and did an SEO pass the same day, which also closes out the 2.0.0 announcement that had been left outstanding.

**2.2.0-rc1 released 2026-12-13** — core [`v2.2.0-rc1`](https://github.com/avatharbe/bbguild/releases/tag/v2.2.0-rc1). Main character in the forum profile (#231, #368), player statistics (#289), roster image fallback (#389), unknown-icon fallback (#391), ACP security/quality fixes (#394–#397), character tab field reorder (#385). Milestone 2.2.0: 16 items closed, 0 open; milestone stays open for the rc1→stable version-number bump. #279 (chart visualization) and #388 (activity feed) moved to 2.3.0. **bbguildwow `v2.2.0-rc2` tagged 2026-12-14** — fixes avatar propagation on claim (#60) and OOM in batch sync (#59), plus CSRF/JS-escaping security hardening (EHM 1.5.0). **New features are at 2.3.0.** Cadence ~6 weeks.

**Scope of this document:** the **bbGuild family** — core, game plugins, and guild-facing extensions (events/RSVP, Discord, Gameworld). The **DKP & accounting family** (bbAccounts, bbDKP, raid logging) is a **separate roadmap/topic** — summarized at the bottom for context only.

## Parity matrix

Status: ✅ have · ◑ partial · ⬜ gap. "Owner" = which repo delivers it.

| Feature area | phpBB | bbDKP 1.4 | GoW | Today | Owner | Target |
|---|---|---|---|---|---|---|
| Roster / members | ◑ | ✅ | ✅ | ✅ grid/list, filters | core+wow | shipped |
| Character page | ⬜ | ◑ | ✅ | ✅ redesigned, panes unified with guild page (#364/#380) | core+wow | shipped |
| Character auto-sync (scheduler) | ⬜ | ◑ manual | ✅ | ✅ #361/#362 shipped | core contract + wow | shipped |
| GW2 roster/character sync (API v2) | — | ⬜ | ✅ v2 | ⬜ | bbguildgw2 | 2.2.0 (gw2#9 — re-scoped to roster-only, moved out of 2.1.0) |
| Gear tooltips (bbTips + bonus IDs) | ⬜ | ⬜ | ✅ | ✅ shipped | wow + bbtips | shipped |
| Per-character achievements | ⬜ | ◑ points | ✅ | ✅ shipped (#365 tracking issue + bbguildwow#44) | wow | shipped |
| Guild achievement browser | ⬜ | ⬜ | ✅ | ✅ 3-level | wow | shipped |
| Guild statistics | ⬜ | ◑ class dist | ✅ | ✅ lists (#366 shipped) | core module | 2.1.0 (#366 shipped); 2.3.0 (#279 — chart/build-list gap, moved from 2.2.0) |
| Portal — tabbed pages | ⬜ | ⬜ | ✅ | ✅ shipped | core | shipped |
| Recruitment | ⬜ | ✅ | ✅ | ✅ | core | shipped |
| Roster ↔ profile fields | ✅ | — | ✅ | ✅ main character (#231, #368) | core | shipped (2.2.0-rc1) |
| Character-based forum avatars | ✅ | — | ✅ | ✅ shipped (#369) | wow + core hooks | shipped |
| Profile-field character info | ✅ | — | ✅ | ✅ main character (#368) | wow + core hooks | shipped (2.2.0-rc1) |
| Professions | ⬜ | ⬜ | ✅ | ⬜ | core+wow | 2.3.0 (#230) |
| Player statistics | ⬜ | ✅(DKP) | ✅ | ✅ shipped (#289) | core | shipped (2.2.0-rc1) |
| Events / RSVP calendar | ◑ | ⬜(Raidplanner) | ✅ | ⬜ | **new ext** | 2.3.0 |
| Discord integration | ⬜ | ⬜ | ✅ | ⬜ | **new ext** | 2.3.0 — open question, not decided |
| Boss / raid progress (Gameworld) | ⬜ | ◑(Gameworld MOD) | ✅ | ⬜ old phpBB 3.0 MOD | Gameworld (existing repo) | 2.3.0 (Gameworld#16 — port to 3.3 extension) |
| Battle.net API modernization | — | ◑ | — | ◑ working | wow | 2.3.0 |
| bbGuild API surface (events + read API) | — | ◑ bbDKP-api idea | ◑ | ◑ events shipped (#370 phase 1) | core | 2.1.0 (#370 phase 1, shipped); 2.3.0 (#370 phase 2 — read API, still open) |
| Spec build analysis | ⬜ | ⬜ | ◑ | ⬜ | wow | 2.3.0 (#286) |
| Widget dashboard layout | ⬜ | ⬜ | ✅ | ⬜ | core | 2.3.0 (#404 — portal redesign) |
| Audit / iLvl leaderboard | ⬜ | ⬜ | ✅ | ⬜ | core module + wow | 2.3.0 (#405) |
| Teams (named raid/group rosters) | ⬜ | ⬜ | ✅ | ⬜ | core | future (#406) |
| phpBB 4 compatibility | — | — | — | ⬜ 190+ deprecated sites | core + plugins | 2.3.0 phase 1 (#407) |
| Plugin spec data (8 non-WoW) | — | — | — | ◑ WoW only (rest have researched data already, see #367) | plugins | **parked** (#367, inactive — scope undefined) |
| DKP / points | ⬜ | ✅ | ✅ | ◑ *separate track* | bbDKP/bbAccounts/bbPoints | see below |
| Raid logging + importer | ⬜ | ◑(Raidtracker) | ◑ | ⬜ | *DKP track* | see below |

## Release plan

### 2.0.0 — stable (core + bbguildwow) · due 2026-08-31 · **shipped 2026-09-12, released 2026-09-14**
**Stabilization only — no new features.**
- Closed the rc line; bug-bash across roster / UCP / ACP / portal / multi-guild.
- **#244** unit tests (gated stable) — closed 2026-09-12, scoped to essentials already shipped; remaining migration/CRUD coverage split into #372 (2.1.0).
- GitHub Releases for `v2.0.0-rc5` and `v2.0.0` published 2026-09-14 (tags existed since 2026-07-26/2026-09-12 but had no Release object until then). Forum announcement: covered by the 2026-09-22 release-post push (see 2.1.0). Note `v2.0.0`'s Release object is still flagged **Pre-release** on GitHub while `v2.1.0` is Latest — cosmetic, worth flipping next time the releases page is touched.
- Coordinated stable release tagged for core + bbguildwow (`avathar/bbguild >=2.0.0` pairing). Other 8 plugins' 2.0.0 status not re-verified in this pass.

### 2.1.0 — guild page overhaul · due 2026-10-15 · **shipped, released 2026-09-22**
Headline: tabbed portal + character experience + stats.
- **#360** page-level guild tabs (portal foundation) — **shipped** (merged ffeb450d, closed 2026-09-13)
- **#361** core character-sync scheduler contract + cron — **shipped**
- **#362** bbguildwow sync handler (armory equipment, incremental) — **shipped**
- **#363** gear tooltips via bbTips + capture bonus IDs — **shipped** (found fully implemented/committed under bbguildwow's `2.1.0-b1` line but undocumented; reconciled 2026-09-12)
- **#364** character page polish (layout + async stats) — **shipped**, closed 2026-09-18
- **#365** per-character achievements view — **shipped** as a tracking issue, closed 2026-09-18; concrete implementation shipped in bbguildwow#44 (also closed)
- **#369** character-based forum avatars (restores pbwowext#10, part 1 — rides on the synced renders) — **shipped** (bbguildwow 8124b41, closed)
- **#366** guild statistics portal module (numbers/percentage lists incl. class distribution) — **shipped** (5b04fe69, closed 2026-09-12)
- **#279** class distribution — reopened 2026-09-14, narrowed to the chart/graph visualization + optional build-list that #366 didn't cover; moved to milestone 2.2.0
- **#370** bbGuild event catalogue, phase 1 (in-process events only) — **shipped**, merged via PR #378 2026-09-14; `@since 2.1.0` since it ships this train rather than waiting for 2.3.0. Issue itself stays open/milestoned 2.3.0, since it also tracks phase 2 (the out-of-process read API)
- **#373** about page popup + footer credit — **shipped**, closed 2026-09-13
- **#375** player-detail sub-tab bar, core half — **shipped**, merged via PR #376 2026-09-13
- **#377** UCP character-add 503 fix — **shipped**, closed 2026-09-13
- **#367** complete plugin spec data for the 8 non-WoW games — **parked** 2026-09-13, labeled `inactive` (audited all 8 plugins; found real researched data already exists, remaining gap is thinner translation coverage vs. WoW, scope undefined)
- **#372** unit test coverage: migrations + remaining guild/player CRUD paths (split from #244) — **shipped**, closed 2026-09-18
- **#379** guild nav tab on the player-detail tab bar, linking back to the guild portal page — **shipped**, closed 2026-09-21
- **#380** unify guild portal-block panes with the player-detail pane style — **shipped**, closed 2026-09-21; shipped alongside a broader visual pass (hero pane redesign, realm-format fix, per-faction backgrounds, panes inheriting the active style's `.panel` look)
- **#381** migrate legacy free-text `player_spec` → `player_spec_id` (split out of #331's Phase 5) — **closed without a migration**; existing installs aren't a support concern (clean install is the path forward), so there's no real backlog to backfill in practice
- **#382** ACP "Linked user" dropdown could select newly-registered/banned accounts — **shipped**, closed 2026-09-21
- **#383** squash all 2.1.0 migrations into one, matching the 2.0.0 train's squash — **shipped**, closed 2026-09-22; 2.0.x migrations squashed the same way in the same pass

### 2.2.0 — main character + quality · due 2026-12-15 · **rc1 released 2026-12-13**
Headline: main character in the forum profile, roster image hardening, ACP security fixes.
- **#231** roster ↔ custom profile fields / main character — **shipped** (PR #402)
- **#368** profile-field character info (restores pbwowext#10, part 2; companion to #231) — **shipped** (PR #402)
- **#289** player statistics page — **shipped**
- **#389** roster images fell back to nothing when a plugin asset was missing — **shipped** 2026-09-24 (PR #390); the root-cause fix behind the whole icon cluster, see Game plugins below
- **#391** every game plugin's `<game>_unknown.png` fallback icon authored and shipped
- **#394** version check reads `contrib/bbguild.json` from GitHub — **shipped**
- **#395** ACP game editor: form key checks on saves/deletes — **shipped**
- **#396** ACP/player page: template variables escaped in JavaScript — **shipped**
- **#397** dead bbDKP lookup URLs removed from ACP templates — **shipped**
- **#385** character tab: "Guild Join date" / "Last Update" moved to bottom of the info list — **shipped**
- Milestone stays open for the rc1→stable version-number bump (no code change expected, matching the 2.0.0 precedent)
- **Moved to 2.3.0:** #279 (chart visualization), #388 (activity feed), #230 (professions), Events/RSVP calendar

### 2.3.0 — integrations, portal redesign, phpBB 4 prep · due 2027-01-15
- **#404** portal redesign: widget-based guild dashboard — CSS Grid layout, widget card restyle, guild header stats strip. Benchmarked against guildsofwow.com. Three phases: A (template/CSS only), B (new modules), C (header enrichment). Design doc: `contrib/design-portal-redesign.md`
- **#405** audit / iLvl leaderboard portal module — compact widget showing top-N characters by equipped item level. Part of #404 Phase B
- **#407** phpBB 4 compatibility, phase 1 (dual-compatible cleanup) — replace `$user->lang[]` (18 sites), `get_username_string()` (4), eliminate `global $` (33), raise PHP min to 8.2, widen composer `soft-require` to `<4.1.0@dev`. All 3.3-safe. Design doc: `contrib/design-phpbb4-compat.md`
- **#370** expose a bbGuild API surface (phpBB events + read API) — the decoupling/integration layer for the whole family; revives the 2012 bbDKP-API idea; Discord/Gameworld are its first consumers
- **#279** guild-statistics chart visualization + optional build list (moved from 2.2.0) — slots into #404's right sidebar as the "Guild Insights" widget
- **#388** guild activity feed portal module (moved from 2.2.0) — slots into #404's center column
- **#230** professions (moved from 2.2.0)
- **Events / RSVP calendar** — new extension (moved from 2.2.0; top GoW gap; Raidplanner MOD prior art — guild-specific raid signup/roster management + bbDKP integration)
- **Discord integration** — new extension; **open question, not decided**
- **Gameworld#16** — port existing `avatharbe/Gameworld` repo from its old phpBB 3.0 MOD to a 3.3 extension (boss/zone progress); milestoned 2.3.0
- Battle.net API modernization
- **#286** spec build analysis

### Future (unmilestoned)
- **#406** teams: named raid/group rosters — team CRUD, member assignment, portal widget, dedicated teams page. MVP scope defined; auto-managed teams and event sign-ups deferred. GoW parity gap.

## Game plugins (milestone-locked)

All 9 plugins (wow, gw2, lotro, eq, eq2, ffxi, ffxiv, swtor, lineage2) release in lockstep with core and now carry the same milestones (2.0.0–2.3.0, same due dates) — locked to the milestone, not to identical RC numbers (within 2.0.0 stabilisation, core rc5 / WoW rc3 / rest rc2, each plugin hard-requiring core rc5). Per-plugin backlog is allocated as:

- **2.0.0 (stabilization)** — test suites (EPV / unit / functional / smoke / integration) in every plugin, plus roster/class/race **icon fixes** (eq #7, eq2 #7, ffxiv #4, gw2 #7, lineage2 #7/#3, lotro #3, swtor #3, wow #27) — deferred to 2.2.0 and **worked 2026-09-24**, see the icon-cluster subsection below.
- **2.1.0 (features/data)** — **seed specializations** for the 8 non-WoW games (eq #6, eq2 #6, ffxi #5, ffxiv #7, gw2 elite-spec icons #8, lineage2 #6, lotro #6, swtor #6); **LOTRO game-data** update (#7); **WoW** character features — scheduled Battle.net sync (#11, implements core #362) — **shipped**, activity feed (#10) — **shipped**, titles collection (#24) — **closed as won't-do** (compared against real Blizzard armory UI: titles never appear as a collapsible list anywhere, only as a single inline word above the character name — not worth building as originally scoped).
- **2.2.0** — WoW arena bracket ratings on the player page (#23); **GW2 API v2** roster sync (gw2 #9 — re-scoped to roster-only, name/rank/join-date; moved out of 2.1.0 since it assumed a working API this train never delivered, key-linking split off separately).

### Icon cluster — worked 2026-09-24

An audit of all 9 plugins' `class_images/`, `roster_classes/`, `race_images/` and `spec_icons/` against the `imagename`/`image_male`/`image_female` values their installers actually seed. Two findings reshaped the work:

1. **The tickets understated it.** Missing-asset counts were 1 (swtor), 3 (gw2, eq2), 9 (lotro), 12 (ffxiv, lineage2 class icons) and **110** (lineage2 roster art), plus `<game>_unknown.png` absent in 8 of 9 plugins and bbguildffxi missing its `roster_classes/` directory outright — that plugin had no icon ticket at all.
2. **Two tickets proposed the wrong fix.** eq2#7 and gw2#7 suggest copying the missing file from `class_images/`. `roster_classes/` is not an icon directory — it holds large character artwork (wow 184x184, eq 125x184, gw2 ~130x180, lineage2 ~100x100, swtor 100x100, lotro 80x80, eq2 ~80x85) — and those sources are 17-30px detail icons. Upscaling them would look wrong beside the rest of the grid.

So the root cause was fixed in core (**#389**, PR #390): every roster image now resolves against the filesystem and falls back roster art → detail icon → the game's unknown icon → omit the `<img>`. That is what makes lineage2's 110 missing portraits a quality gap rather than 110 broken images, and it is the only approach that scales.

**Shipped, merged and CI-green 2026-09-24:**

| Repo | PR | Scope | Issue |
|---|---|---|---|
| bbguild | #390 | fallback chain + template guards + 13 tests | #389 **closed** |
| bbguildgw2 | #11 | 27 elite-spec icons from the official GW2 render API, `spec_catalog()` wired | #8 **closed** |
| bbguildffxiv | #9 | 7 of 12 missing job icons, both sets | #8 partial |
| bbguildlotro | #8 | 9 unreachable filenames + sizes normalised to 48x48 | #3 partial |
| bbguildswtor | #7 | 4 race icons padded to the set's 44x44 | #3 partial |
| bbguildeq | #8 | Shadow Knight filename mismatch | #7 **closed** |
| bbguildeq2 | #8 | filename casing + a dead `eq2_Captain.png` | #7 partial |
| bbguildlineage2 | #8 | stray `.jpg` duplicate | #3 partial |

**Asset provenance, verified rather than assumed** — worth knowing before sourcing more:
- **GW2** elite-spec icons come from the official API (`/v2/specializations`), native 64x64, normalised to the 56x56 bbguildwow uses. Fully official, no licensing caveat. The API now returns **36** elite specs against the catalog's 27 (gw2#12).
- **FFXIV** icons are XIVAPI v1 (`/cj/1/<job>.png`) reduced with a **box** filter — measured mean per-pixel difference against the shipped icon at 24x24: box **11.1**, Lanczos 31.0, every raw game-icon range 41+. The `roster_classes/` plate is a horizontally uniform vertical gradient, reconstructable per row from any existing icon.
- **Undersized icons are padded onto a transparent canvas, not upscaled** — keeps the original pixels crisp and is reversible, accepting that the art still reads smaller than its neighbours.

**What remains is blocked on artwork, not effort** — no upstream source exists for any of it:
- **bbguildlineage2** #7 (110 roster portraits) and #3 (12 starter-class icons)
- **bbguildffxiv** #4 (6 race icons — the 6 wrong ones are dark full-body renders where the 10 correct ones are face crops on a light ground, so no compositing or reframing fixes them) and #8's last 4 jobs (Reaper, Sage, Viper, Pictomancer: absent from XIVAPI v1, and v2's raw range has them in a visibly darker tone that breaks the set)
- **bbguildlotro** #3 (Brawler, Mariner, River-hobbit, `lotro_unknown`, 9 classes with no roster art)
- **bbguildeq2** #7 (Beastlord, Channeler), **bbguildgw2** #7 (Revenant, Thief), **bbguildswtor** #3 (`swtor_unknown`), **bbguildffxi** #6 (whole `roster_classes/` directory + 3 class icons)
- **core #391** — `<game>_unknown.png` across all 9 plugins

This mirrors core: tests + display bugs stabilize 2.0.0; spec/data + character features land 2.1.0. WoW's scheduled-sync ticket (#11) is the plugin half of the core sync-scheduler contract (#361/#362).

## Related but separate: DKP & Accounting track
Its own roadmap/topic. bbGuild-side integration points land **2.1.0+**. Status:
- **bbAccounts** — almost **RC ready** (double-entry ledger / canonical store). Most mature.
- **bbDKP v2** — **~0%** as a real product beyond scaffolding.
- **Raid logging + importer** — **0%** (Raidtracker MOD prior art; companion bbDKP Lua mod).
- **bbPoints v2** — rebuild on bbAccounts.
Gets its own parity matrix + release plan in a separate document.

## Open decisions
- Sync trigger: phpBB cron default + documented system-cron option *(recommended)*.
- Item data depth: base ID **+ bonus IDs** minimum *(recommended)*.
- ~~How the remaining icon artwork gets sourced~~ **decided 2026-09-24: community wikis, with attribution** — see Icon artwork sourcing below.

## Icon artwork sourcing (decided 2026-09-24)

Roughly **168 assets** remain unsourced after the 2026-09-24 icon cluster: bbguildlineage2 122 (110 roster portraits + 12 starter classes), bbguildffxi 26 (a whole `roster_classes/` set + 3 class icons), bbguildffxiv 10 (6 race + 4 job), bbguildlotro 5, bbguildeq2 2, bbguildgw2 2, bbguildswtor 1, plus the 9 `<game>_unknown.png` placeholders (#391). No upstream API covers any of them — GW2's render service and XIVAPI, which supplied the 2026-09-24 work, are exhausted.

**Decision: source from the community wikis, with attribution.** Practical, free, and scriptable per plugin; the alternatives considered were commissioning an artist (~168 pieces across 9 visual styles), extracting from game clients, and simply relying on #389's fallback and closing the tickets.

**What this obliges us to get right.** The wikis are a discovery and hosting route, not a licence: a class icon on a fan wiki is almost always the **publisher's** copyrighted game asset, and a wiki's CC-BY-SA text licence does not extend to it. So per plugin, before pulling anything:

1. **Check the publisher's fan-content policy**, which is the actual basis on which a fan extension ships game art — most of the nine publish one (Blizzard's Fan Content Policy, ArenaNet's Content Terms of Use and Square Enix's Materials Usage License are the clearest; verify current terms at the time of use). This is not new ground: the plugins already ship publisher-owned icons today.
2. **Check the individual wiki's image terms**, which are often stricter or narrower than its text licence.
3. **Record the provenance.** Each plugin gets an attribution file (suggest `contrib/ATTRIBUTION.md`) naming, per asset batch: the wiki it came from, the publisher who owns it, and the policy relied on. The extensions are GPL-2.0, and third-party art that is not GPL-compatible needs to be identifiable as such rather than silently implied to be covered by the repo licence.
4. **Prefer authored placeholders where provenance is unclear** — that is the right answer for #391's `<game>_unknown.png` in any case, since no wiki has a "generic unknown class" icon to take.

**Candidate sources per game** (to be verified against 1-2 above, not assumed): LOTRO-Wiki; the EQ2, FFXI and SWTOR wikis; Gamer Escape and Garland Tools for FFXIV; the official Guild Wars 2 Wiki; the Lineage 2 community wikis. FFXIV's remaining 4 job icons are the one case with a non-wiki option already documented (the v2 raw asset range, rejected on tone — see the icon-cluster subsection).

**Sizes and naming are already pinned** by the per-plugin tests added 2026-09-24 (`*_icon_dimensions_test`, `ffxiv_icon_coverage_test`, `gw2_provider_test::test_every_elite_spec_has_an_icon_asset`), so a batch that lands in the wrong size or under the wrong filename fails CI rather than shipping crooked.

## Cross-repo notes
- New extensions (events, Discord) are **separate repos** — they need their own milestones/epics; tracked here only as roadmap line items. Discord is an **open question, not decided**.
- Gameworld is an **existing repo**, not a new one — still the old phpBB 3.0 MOD, needs porting to a 3.3 extension (`Gameworld#16`, milestoned 2.3.0).
- bbTips (`bonus=` attribute, #363) is a **separate extension** from the 9-plugin train. The `bonus=` support the 2.1.0 gear tooltips depend on ships in bbTips **2.0.0-rc3** (tagged `v2.0.0-rc3`, `BBTIPS_VERSION = '2.0.0-rc3'`) — released as an RC, not unreleased. The only gap is bookkeeping: no GitHub Release object exists for `v2.0.0-rc2`/`v2.0.0-rc3`, so the releases page still advertises `v1.0.7` (2015) as latest — the same state core's 2.0.0 tags were in until 2026-09-14. Publishing Release objects for the rc tags is the follow-up; cutting bbTips 2.0.0 stable is its own separate decision.

## Next steps
1. **2.2.0 stable pending** — rc1 tagged 2026-12-13 (core), rc2 tagged 2026-12-14 (bbguildwow — avatar propagation #60, OOM #59, CSRF/JS hardening). Manual testing pass pending before the rc→stable bump.
2. **2.3.0 planning underway** — three new design docs + issues filed 2026-12-14:
   - **#404** portal redesign (widget dashboard, `contrib/design-portal-redesign.md`)
   - **#405** audit / iLvl leaderboard module
   - **#406** teams (unmilestoned, future)
   - **#407** phpBB 4 compat phase 1 (`contrib/design-phpbb4-compat.md`)
3. **Icon cluster — code half done 2026-09-24**, 8 PRs merged across core + 7 plugins, 3 issues closed, CI green everywhere (see the icon-cluster subsection under Game plugins). Everything still open needs **artwork**: it is now a sourcing/commissioning task, not a coding one, and #389's fallback means none of it renders broken in the meantime.
4. **Execute the icon artwork sourcing** per the decision above (community wikis, with attribution) — ~168 assets. Suggested order: the 9 `<game>_unknown.png` first (#391: authored, no sourcing needed, and they complete #389's fallback chain), then the small batches that finish a set outright (swtor 1, eq2 2, gw2 2, lotro 5, ffxiv 10), then bbguildffxi's 26, then bbguildlineage2's 122 last since it is the largest and the least visible per asset. Each batch needs its plugin's `contrib/ATTRIBUTION.md` entry in the same PR.
5. Stand up epics/repos for the 2.3.0 new extensions (Events/RSVP first).
6. GW2 API v2 roster sync (gw2#9) — re-scoped to roster-only (name/rank/join date), key-linking split off separately; needs its own design pass before work starts.
7. **phpBB 4 alpha testing** — install phpBB 4.0.0-a2 in a test environment, attempt to enable bbGuild, and document every break. Feeds into #407's phase 2 planning.
