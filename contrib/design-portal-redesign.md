# Portal Redesign — Widget-Based Guild Dashboard

*Design proposal for 2.3.0. Benchmarked against [guildsofwow.com](https://guildsofwow.com) (Dec 2026).*

## Problem

The current guild front page uses a Board3-derived float layout (fixed-pixel right column, center with `margin-right`). Modules stack vertically within their assigned column. The result is a long single-column scroll with a narrow sidebar — functional, but visually flat compared to modern guild dashboards.

## Reference: Guilds of WoW

GoW's guild Overview page uses a **3-column CSS grid of independent widget cards**, each self-contained with:

- Icon + title header
- Compact, dense content area
- Optional "View All" / "View Insights" action link
- Dark card background, subtle border, consistent spacing

### GoW Overview widgets (3-column flow)

| Left | Center | Right (sidebar) |
|---|---|---|
| Upcoming Events (calendar list with countdowns) | Teams (named teams + member counts) | Guild Insights: Class Breakdown (bar chart with class-colour bars, "Max Level Only" toggle) |
| Roster summary (4 big-number stats: Characters, Max Level, Active This Week, Online Now) + Leadership list with portraits & rank badges | Guild Progress (current raid tier, N/H/M progress bars with X/Y counts) | Level Brackets (histogram) |
| | Recent Guild Activity (feed: level-ups, achievements) | Professions (bar chart with profession icons) |
| | Audit: Top Item Levels (leaderboard with ilvl + M+ score) | |

### GoW guild header (above the tabs)

A rich info banner:
- Guild emblem, name, realm, region, game edition
- Tags row: Tier badge, language, play style (Casual, Raiding, Mythic+, etc.)
- Quick stats card (top-right): Roster count (+delta), Teams count, Raid progress (8/8 H, AOTC), Avg iLvl, M+ rating, PvP rating
- Events: day-of-week activity dots (M–SU)
- Recruitment: response rate + "Apply" CTA

## Current bbGuild portal architecture

The portal engine already supports the widget concept:

- **Modules** are self-contained PHP classes (`portal_module_interface`) with their own template
- **Columns** are configurable per-module in `bb_portal_modules.module_column` (top / right / center / bottom)
- **Tabs** are page-level groupings (`bb_portal_tabs`, #360)
- **Block wrapper** (`_block_config.html`) defines the card chrome — currently `.player-detail-pane.panel`
- **ACP** supports add/remove/reorder/toggle per guild

The backend is ready. The gaps are in the **CSS layout model**, the **card design**, the **guild header**, and the **missing widget modules**.

## Proposed changes

### 1. CSS Grid layout (replaces float)

Replace the float-based `portal-right` / `portal-center` with CSS Grid:

```
#bbguild-portal {
    display: grid;
    grid-template-columns: 1fr 1fr 300px;   /* 3-column default */
    grid-auto-rows: min-content;
    gap: 1rem;
}

/* Modules can span columns via a data attribute or class */
.portal-module-span-2 { grid-column: span 2; }
.portal-module-full    { grid-column: 1 / -1; }

/* Responsive: collapse to 2-col then 1-col */
@media (max-width: 1024px) {
    #bbguild-portal { grid-template-columns: 1fr 1fr; }
}
@media (max-width: 640px) {
    #bbguild-portal { grid-template-columns: 1fr; }
}
```

The column assignment in `bb_portal_modules` maps to grid placement: top → `grid-column: 1 / -1` (full row), right → column 3, center → columns 1–2. This keeps the existing ACP column picker working.

### 2. Widget card design

Restyle `_block_config.html` wrappers from the current `.player-detail-pane` to a lighter widget card:

- Subtle dark background (`rgba(255,255,255,0.03)` on dark themes, `rgba(0,0,0,0.02)` on light)
- Thin border (`1px solid` at 5% opacity)
- Border-radius `8px`
- Header: icon (FA or game icon) + title left, optional action link right
- Consistent internal padding (`1rem`)
- No nested `forabg`/`topiclist` markup

### 3. Guild header enrichment

The current header shows: emblem, name, faction, realm, member count.

Add a **quick stats strip** (populated by game plugins via the existing `bbguild_guild_header_details_after` template event):

| Stat | Source | Available today? |
|---|---|---|
| Member count | `bb_players WHERE player_status=1` | ✅ |
| Max-level count | `bb_players WHERE player_level >= game.max_level` | ✅ (query exists in statistics module) |
| Avg item level | `bb_player_equipment` aggregate | ◑ (bbguildwow syncs it, needs a header query) |
| Raid progress | Gameworld / external | ⬜ (2.3.0 — Gameworld port) |
| Recruitment status | `bb_recruit` | ✅ |

The header's faction background (`faction-bg-{{ FACTION_CSS }}`) already provides the visual foundation — the stats strip overlays it.

### 4. New widget modules needed

| Widget | Maps to | Status |
|---|---|---|
| **Guild Stats Charts** (class breakdown, level brackets) | #279 | 2.3.0, needs Chart.js or similar |
| **Activity Feed** | #388 | 2.3.0, the guild news module exists but only shows WoW API news |
| **Events / Upcoming** | new ext | 2.3.0, needs the events extension |
| **Raid Progress** | Gameworld#16 | 2.3.0, needs Gameworld port |
| **Audit / iLvl Leaderboard** | new module | not yet on roadmap — simple query on `bb_player_equipment ORDER BY ilvl DESC LIMIT 5` |
| **Teams** | new feature | not yet on roadmap |

### 5. Existing modules that benefit from the new layout

| Module | Current | With grid |
|---|---|---|
| **MOTD** | Full-width center block | Full-width top row or span-2 |
| **Roster** | Full center block with grid/list switcher | Left column widget (summary stats + "View Roster" link); full roster stays a separate page/tab |
| **Recruitment** | Side or center block | Right sidebar widget (compact) |
| **Statistics** | Center block with number lists | Right sidebar with charts (#279) |
| **Guild News** | Center block | Center column feed widget |

## Migration path

1. **Phase A (template + CSS only, no schema change):** Replace the float layout in `welcome.html` with CSS Grid. Update `_block_config.html` card wrappers. Restyle existing modules' templates. This is a visual-only change — no PHP, no migrations, no ACP changes. Existing column assignments translate directly.

2. **Phase B (new modules):** Ship new widget modules (charts #279, activity feed #388, audit leaderboard) as portal modules that plug into the grid. Each is an independent module class + template.

3. **Phase C (guild header):** Enrich the header with the stats strip. Game plugins contribute via the existing template event.

Phase A could ship in 2.3.0 alongside the new modules, or as a standalone PR if the visual refresh is wanted sooner.

## GoW parity matrix update

After completing the portal redesign + the already-planned 2.3.0 items, parity stands at:

| Feature | GoW | bbGuild post-2.3.0 |
|---|---|---|
| Widget dashboard layout | ✅ | ✅ |
| Guild stats charts | ✅ | ✅ (#279) |
| Activity feed | ✅ | ✅ (#388) |
| Events calendar | ✅ | ✅ (new ext) |
| Raid progress | ✅ | ✅ (Gameworld) |
| Professions | ✅ | ✅ (#230) |
| Audit / iLvl leaderboard | ✅ | ✅ (new module) |
| Teams | ✅ | ⬜ (2.4.0?) |
| Discord integration | ✅ | ⬜ / ◑ (open question) |
| Warcraft Logs | ✅ | ⬜ |

## Not in scope

- **Teams** — a larger feature (team CRUD, roster assignment, auto-managed). Worth a 2.4.0 milestone.
- **Warcraft Logs integration** — external API dependency, worth evaluating separately.
- **Gallery** — low priority vs the core guild-management gaps.
- **Streamers** — GoW-specific, not applicable to a forum-integrated extension.
- **AI recruitment reviews** — GoW premium feature, not applicable.
