<?php
/**
 * @package bbGuild Extension
 * @copyright (c) 2026 avathar.be
 * @license GNU General Public License, version 2 (GPL-2.0)
 *
 * Resolves the main character of forum members (#231, #368).
 */

namespace avathar\bbguild\model\player;

class main_character_resolver
{
	protected $db;
	protected $players_table;
	protected $guild_table;
	protected $ranks_table;
	protected $classes_table;
	protected $races_table;
	protected $factions_table;
	protected $language_table;
	protected $profile_fields_data_table;
	protected $config;
	protected $field;

	public function __construct(
		\phpbb\db\driver\driver_interface $db,
		string $players_table,
		string $guild_table,
		string $ranks_table,
		string $classes_table,
		string $races_table,
		string $factions_table,
		string $language_table,
		string $profile_fields_data_table,
		\phpbb\config\config $config,
		main_character_field $field
	)
	{
		$this->db = $db;
		$this->players_table = $players_table;
		$this->guild_table = $guild_table;
		$this->ranks_table = $ranks_table;
		$this->classes_table = $classes_table;
		$this->races_table = $races_table;
		$this->factions_table = $factions_table;
		$this->language_table = $language_table;
		$this->profile_fields_data_table = $profile_fields_data_table;
		$this->config = $config;
		$this->field = $field;
	}

	/**
	 * Language of the race and class names: the guild language, 'en' when unset.
	 * The profile field type uses the same source.
	 */
	public static function language(\phpbb\config\config $config): string
	{
		return (string) ($config['bbguild_lang'] ?? '') ?: 'en';
	}

	/**
	 * @param int[] $user_ids
	 * @return array user_id => player row (members without a main character are absent)
	 */
	public function resolve(array $user_ids): array
	{
		$user_ids = array_values(array_unique(array_filter(array_map('intval', $user_ids), function ($id) {
			return $id > 0;
		})));
		if (!$user_ids)
		{
			return [];
		}

		$lang = $this->db->sql_escape(self::language($this->config));

		// An administrator may delete the profile field, which drops its
		// column: then only the claimed characters count (first claimed).
		$has_field = $this->field->exists();
		$stored_select = $has_field ? 'pf.' . main_character_field::COLUMN . ' AS stored_main' : '0 AS stored_main';
		$stored_join = $has_field ? ' LEFT JOIN ' . $this->profile_fields_data_table . ' pf ON (pf.user_id = p.phpbb_user_id)' : '';

		$sql = 'SELECT p.player_id, p.phpbb_user_id AS user_id, p.game_id, p.player_name, p.player_level,
				p.player_class_id, p.player_race_id, p.player_gender_id, p.player_spec_id, p.player_title,
				p.player_realm, p.player_region, p.player_armory_url, p.player_portrait_url, p.player_guild_id,
				g.name AS guild_name, rk.rank_name,
				COALESCE(cl.name, cl_en.name) AS class_name, c.imagename AS class_image,
				COALESCE(rl.name, rl_en.name) AS race_name,
				r.image_male AS race_image_male, r.image_female AS race_image_female,
				r.race_faction_id AS faction_id, f.faction_name,
				' . $stored_select . '
			FROM ' . $this->players_table . ' p
			LEFT JOIN ' . $this->guild_table . ' g ON (g.id = p.player_guild_id)
			LEFT JOIN ' . $this->ranks_table . ' rk ON (rk.guild_id = p.player_guild_id AND rk.rank_id = p.player_rank_id)
			LEFT JOIN ' . $this->classes_table . ' c ON (c.game_id = p.game_id AND c.class_id = p.player_class_id)
			LEFT JOIN ' . $this->races_table . ' r ON (r.game_id = p.game_id AND r.race_id = p.player_race_id)
			LEFT JOIN ' . $this->factions_table . ' f ON (f.game_id = r.game_id AND f.faction_id = r.race_faction_id)
			LEFT JOIN ' . $this->language_table . " cl ON (cl.attribute_id = p.player_class_id AND cl.game_id = p.game_id AND cl.attribute = 'class' AND cl.language = '" . $lang . "')
			LEFT JOIN " . $this->language_table . " cl_en ON (cl_en.attribute_id = p.player_class_id AND cl_en.game_id = p.game_id AND cl_en.attribute = 'class' AND cl_en.language = 'en')
			LEFT JOIN " . $this->language_table . " rl ON (rl.attribute_id = p.player_race_id AND rl.game_id = p.game_id AND rl.attribute = 'race' AND rl.language = '" . $lang . "')
			LEFT JOIN " . $this->language_table . " rl_en ON (rl_en.attribute_id = p.player_race_id AND rl_en.game_id = p.game_id AND rl_en.attribute = 'race' AND rl_en.language = 'en')"
			. $stored_join . '
			WHERE ' . $this->db->sql_in_set('p.phpbb_user_id', $user_ids) . '
			ORDER BY p.phpbb_user_id, p.player_id';
		$result = $this->db->sql_query($sql);

		$by_user = [];
		while ($row = $this->db->sql_fetchrow($result))
		{
			$by_user[(int) $row['user_id']][] = $row;
		}
		$this->db->sql_freeresult($result);

		$out = [];
		foreach ($by_user as $uid => $rows)
		{
			usort($rows, function ($a, $b) {
				return (int) $a['player_id'] <=> (int) $b['player_id'];
			});
			$stored = (int) ($rows[0]['stored_main'] ?? 0);
			// Rows are ordered by player_id: default to the lowest claimed,
			// unless the stored choice is still owned by this member.
			$chosen = $rows[0];
			foreach ($rows as $row)
			{
				if ($stored > 0 && (int) $row['player_id'] === $stored)
				{
					$chosen = $row;
					break;
				}
			}
			$female = (int) ($chosen['player_gender_id'] ?? 0) === 1;
			$chosen['race_image'] = $female ? ($chosen['race_image_female'] ?? '') : ($chosen['race_image_male'] ?? '');
			unset($chosen['race_image_male'], $chosen['race_image_female'], $chosen['stored_main']);
			$chosen['player_id'] = (int) $chosen['player_id'];
			$chosen['user_id'] = (int) $uid;
			$out[(int) $uid] = $chosen;
		}

		return $out;
	}
}
