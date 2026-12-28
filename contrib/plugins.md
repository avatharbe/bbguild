# Game Plugins

bbGuild's multi-game support is provided by separate phpBB extensions, one per game.
Each plugin registers its game's classes, races, factions, and roles with bbGuild core
on install. All plugins share the same requirements and installation procedure; only
bbguildwow adds API integration.

## bbguildwow — World of Warcraft

**Version:** 2.3.0-dev |
**Repository:** [avatharbe/bbguildwow](https://github.com/avatharbe/bbguildwow)

The WoW plugin is the most feature-rich of the family. Beyond static game data it
integrates with Blizzard's Battle.net API for live guild and character sync.

- 14 playable classes with colour codes, 15 races across Alliance and Horde
- Edition support: Retail, Forever, Classic Era, Classic Progression, Classic Anniversary — each registered as its own game with edition-appropriate classes, races, and level caps
- **Battle.net API** — OAuth 2.0 guild roster sync, character profiles, specializations, armory links, portrait images
- **Character forum avatars** — claimed characters automatically set the linked forum user's avatar to their Battle.net portrait
- **Character hover card** — AJAX tooltip with class, spec, item level, achievements, equipped gear (with bbTips tooltips)
- **Main character display** — class colour, faction icon, level, achievement points, item level in the post sidebar
- **Player detail tabs** — Talents, Raid Progression, and PVP alongside the core Character tab
- **Achievement browser** — 3-level drill-down with SVG progress rings, achievement lists, and detail modals
- **Gear tooltips** — equipped items rendered through bbTips with enchant/gem/bonus IDs
- **Per-character cron sync** — implements bbGuild core's character-sync scheduler for background refresh
- **Guild news** — activity feed portal module from the Battle.net Guild Activity API
- Localization: English, French, German, Italian, Spanish, Dutch, Polish

---

## bbguildgw2 — Guild Wars 2

**Version:** 2.2.0-rc1 |
**Repository:** [avatharbe/bbguildgw2](https://github.com/avatharbe/bbguildgw2)

- 10 professions (Warrior, Guardian, Engineer, Ranger, Thief, Elementalist, Mesmer, Necromancer, Revenant) with colour codes
- 5 races (Sylvari, Norn, Charr, Asura, Human)
- Factions: Tyria, Zhaitan
- Custom roles: Damage / Support / Control (instead of the standard Tank/Healer/DPS trinity)
- Guild emblems: includes GW2 API emblem assets (1 459 images)
- Localization: English, French, German, Italian

---

## bbguildlotro — Lord of the Rings Online

**Version:** 2.2.0-rc1 |
**Repository:** [avatharbe/bbguildlotro](https://github.com/avatharbe/bbguildlotro)

- 18 classes — 12 Free Peoples (Burglar, Captain, Champion, Guardian, Hunter, Lore-master, Minstrel, Rune-keeper, Warden, Beorning, Brawler, Mariner) and 6 Monster Play (Reaver, Defiler, Weaver, BlackArrow, Warleader, Stalker)
- 25 race variants across Man, Hobbit, Elf, Dwarf, Beorning, and Monster factions with sub-race specializations
- Factions: Free Peoples, Servants of the Eye
- Allakhazam links for bosses and zones
- Localization: English, German, French, Italian

---

## bbguildeq — EverQuest

**Version:** 2.2.0-rc1 |
**Repository:** [avatharbe/bbguildeq](https://github.com/avatharbe/bbguildeq)

- 16 classes (Bard, Beastlord, Berserker, Cleric, Druid, Enchanter, Magician, Monk, Necromancer, Paladin, Ranger, Rogue, Shadowknight, Shaman, Warrior, Wizard) with colour codes
- 16 races (Barbarian, Dark Elf, Drakkin, Dwarf, Erudite, Froglok, Gnome, Half Elf, Halfling, High Elf, Human, Iksar, Ogre, Troll, Vah Shir, Wood Elf)
- Factions: Good, Evil, Neutral
- Allakhazam links for bosses and zones

---

## bbguildeq2 — EverQuest 2

**Version:** 2.2.0-rc1 |
**Repository:** [avatharbe/bbguildeq2](https://github.com/avatharbe/bbguildeq2)

- 26 classes (Assassin, Berserker, Bruiser, Brigand, Coercer, Conjuror, Defiler, Dirge, Fury, Guardian, Illusionist, Inquisitor, Monk, Mystic, Necromancer, Paladin, Ranger, Shadowknight, Swashbuckler, Templar, Troubador, Warlock, Warden, Wizard, Beastlord, Channeler)
- 21 races including Freeblood and Aerakyn
- Factions: Good, Evil, Neutral
- ZAM links for bosses and zones
- Localization: English, French, German, Italian

---

## bbguildffxi — Final Fantasy XI

**Version:** 2.2.0-rc1 |
**Repository:** [avatharbe/bbguildffxi](https://github.com/avatharbe/bbguildffxi)

- 22 jobs (Warrior, Monk, White Mage, Black Mage, Red Mage, Thief, Paladin, Dark Knight, Beastmaster, Bard, Ranger, Samurai, Ninja, Dragoon, Summoner, Blue Mage, Corsair, Puppetmaster, Dancer, Scholar, Geomancer, Rune Fencer)
- 5 races (Hume, Elvaan, Tarutaru, Mithra, Galka)
- Nations: Bastok, San d'Oria, Windurst, Jeuno
- Regions: US, EU, JP
- Allakhazam links for bosses and zones
- Localization: English, French, German

---

## bbguildffxiv — Final Fantasy XIV

**Version:** 2.2.0-rc1 |
**Repository:** [avatharbe/bbguildffxiv](https://github.com/avatharbe/bbguildffxiv)

- 27 classes and jobs spanning A Realm Reborn through Dawntrail (base ARR classes and their jobs, plus Dark Knight, Astrologian, Machinist, Red Mage, Samurai, Gunbreaker, Dancer, Sage, Reaper, Viper, Pictomancer)
- 8 races (Hyur, Elezen, Lalafell, Miqo'te, Roegadyn, Au Ra, Hrothgar, Viera)
- Grand Companies: The Maelstrom, The Order of the Twin Adder, The Immortal Flames
- Lodestone links for bosses and zones
- Localization: English, French, German

---

## bbguildswtor — Star Wars: The Old Republic

**Version:** 2.2.0-rc1 |
**Repository:** [avatharbe/bbguildswtor](https://github.com/avatharbe/bbguildswtor)

- 8 classes (Trooper, Smuggler, Jedi Knight, Jedi Consular, Bounty Hunter, Sith Warrior, Imperial Agent, Sith Inquisitor) with colour codes
- 12 races (Miraluka, Twi'lek, Zabrak, Mirialan, Human, Chiss, Rattataki, Sith Pureblood, Cathar, Cyborg, Togruta, Nautolan) with gender-specific images
- Factions: Galactic Republic, Jedi Order, Sith Empire, Sith Lords
- SWTOR Spy links for bosses and zones
- Localization: English, German, French

---

## bbguildlineage2 — Lineage 2

**Version:** 2.2.0-rc1 |
**Repository:** [avatharbe/bbguildlineage2](https://github.com/avatharbe/bbguildlineage2)

- 110 classes covering all progressions from base to awakened (Human, Elf, Dark Elf, Orc, Dwarf, Kamael, Awakened)
- 6 races (Human, Elf, Dark Elf, Orc, Dwarf, Kamael) with gender-specific images
- Lineage 2 Online database links for bosses and zones

---

## Requirements (all plugins)

- phpBB >= 3.3.0
- PHP >= 8.1.0
- bbGuild core (`avathar/bbguild`) installed and enabled

## Installation

1. Download the plugin from its GitHub releases page.
2. Extract it into `ext/avathar/<pluginname>/` in your phpBB installation.
3. In the ACP, go to **Customise > Manage extensions** and enable it.

The plugin's game data is seeded automatically on enable. For bbguildwow, configure
your Battle.net API credentials on the ACP **Game Settings > BattleNet API** page
after enabling.
