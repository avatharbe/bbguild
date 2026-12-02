<?php
/**
 *
 * @package bbGuild Extension
 * @copyright (c) 2026 avathar.be
 * @license GNU General Public License, version 2 (GPL-2.0)
 *
 */

namespace avathar\bbguild\profilefields;

use avathar\bbguild\model\player\main_character_resolver;
use phpbb\profilefields\type\type_base;

/**
 * Custom profile field type: the member's main game character.
 *
 * Stores the bb_players.player_id (0 = default: the first claimed
 * character). Only characters claimed by the profile's own user can be chosen.
 */
class type_main_character extends type_base
{
	/** @var \phpbb\db\driver\driver_interface */
	protected $db;

	/** @var \phpbb\controller\helper */
	protected $helper;

	/** @var \phpbb\auth\auth */
	protected $auth;

	/** @var string */
	protected $players_table;

	/** @var string */
	protected $classes_table;

	/** @var string */
	protected $races_table;

	/** @var string */
	protected $language_table;

	/** @var \phpbb\config\config */
	protected $config;

	/** @var array<int, array|false> player_id => display data (false = not found) */
	protected $display_cache = [];

	/** @var bool Whether the primed rows are all this page may show */
	protected $primed_complete = false;

	public function __construct(
		\phpbb\request\request_interface $request,
		\phpbb\template\template $template,
		\phpbb\user $user,
		\phpbb\db\driver\driver_interface $db,
		\phpbb\controller\helper $helper,
		\phpbb\auth\auth $auth,
		$players_table,
		$classes_table,
		$races_table,
		$language_table,
		\phpbb\config\config $config
	)
	{
		parent::__construct($request, $template, $user);
		$this->db = $db;
		$this->helper = $helper;
		$this->auth = $auth;
		$this->players_table = $players_table;
		$this->classes_table = $classes_table;
		$this->races_table = $races_table;
		$this->language_table = $language_table;
		$this->config = $config;
	}

	/**
	 * Hand over character rows the page already loaded (from the main
	 * character resolver), so get_profile_value() needs no query.
	 *
	 * @param array $rows     Rows with player_id, player_name, player_level,
	 *                        player_guild_id, race_name, class_name
	 * @param bool  $complete True when the rows are every character this
	 *                        page may show (viewtopic): any other stored
	 *                        value is stale, shows nothing and is not looked up
	 */
	public function prime(array $rows, $complete = false)
	{
		foreach ($rows as $row)
		{
			$this->display_cache[(int) $row['player_id']] = [
				'player_name'		=> (string) $row['player_name'],
				'player_level'		=> (int) $row['player_level'],
				'player_guild_id'	=> (int) $row['player_guild_id'],
				'race_name'			=> (string) ($row['race_name'] ?? ''),
				'class_name'		=> (string) ($row['class_name'] ?? ''),
			];
		}

		$this->primed_complete = $this->primed_complete || $complete;
	}

	public function get_name_short()
	{
		return 'main_character';
	}

	public function get_service_name()
	{
		return 'avathar.bbguild.profilefields.type.main_character';
	}

	public function get_template_filename()
	{
		return '@avathar_bbguild/profilefields/main_character.html';
	}

	public function get_database_column_type()
	{
		return 'UINT';
	}

	public function get_default_option_values()
	{
		return [
			'field_length'			=> 0,
			'field_minlen'			=> 0,
			'field_maxlen'			=> 0,
			'field_validation'		=> '',
			'field_novalue'			=> 0,
			'field_default_value'	=> 0,
		];
	}

	public function get_default_field_value($field_data)
	{
		return 0;
	}

	public function get_options($default_lang_id, $field_data)
	{
		return [];
	}

	public function get_profile_field($profile_row)
	{
		return $this->request->variable($profile_row['field_ident'], (int) $profile_row['field_default_value']);
	}

	public function validate_profile_field(&$field_value, $field_data)
	{
		$player_id = (int) $field_value;
		if ($player_id === 0)
		{
			return false;
		}

		$sql = 'SELECT phpbb_user_id FROM ' . $this->players_table . '
			WHERE player_id = ' . $player_id;
		$result = $this->db->sql_query($sql);
		$row = $this->db->sql_fetchrow($result);
		$this->db->sql_freeresult($result);

		if ($row && (int) $row['phpbb_user_id'] === $this->get_profile_user_id())
		{
			return false;
		}

		return 'BBGUILD_MAIN_CHAR_INVALID';
	}

	public function get_profile_value($field_value, $field_data)
	{
		$player_id = (int) $field_value;
		if ($player_id === 0)
		{
			return null;
		}

		$row = $this->get_display_data($player_id);
		if (!$row)
		{
			return null;
		}

		$url = $this->helper->route('avathar_bbguild_player', [
			'guild_id'	=> (int) $row['player_guild_id'],
			'player_id'	=> $player_id,
		]);

		$details = trim(implode(' ', array_filter([
			(int) $row['player_level'] > 0 ? (string) (int) $row['player_level'] : '',
			(string) $row['race_name'],
			(string) $row['class_name'],
		], 'strlen')));

		return '<a href="' . $this->esc($url) . '">' . $this->esc($row['player_name'])
			. '</a>' . ($details !== '' ? ' (' . $this->esc($details) . ')' : '');
	}

	/**
	 * Display data of one character, memoised per player_id.
	 *
	 * @return array|false
	 */
	protected function get_display_data($player_id)
	{
		if (array_key_exists($player_id, $this->display_cache))
		{
			return $this->display_cache[$player_id];
		}

		if ($this->primed_complete)
		{
			return false;
		}

		// Same language source as the main character resolver.
		$lang = $this->db->sql_escape(main_character_resolver::language($this->config));
		$sql = 'SELECT p.player_id, p.player_name, p.player_level, p.player_guild_id,
				COALESCE(rl.name, rl_en.name) AS race_name,
				COALESCE(cl.name, cl_en.name) AS class_name
			FROM ' . $this->players_table . ' p
			LEFT JOIN ' . $this->language_table . " rl ON (rl.attribute_id = p.player_race_id AND rl.game_id = p.game_id AND rl.attribute = 'race' AND rl.language = '" . $lang . "')
			LEFT JOIN " . $this->language_table . " rl_en ON (rl_en.attribute_id = p.player_race_id AND rl_en.game_id = p.game_id AND rl_en.attribute = 'race' AND rl_en.language = 'en')
			LEFT JOIN " . $this->language_table . " cl ON (cl.attribute_id = p.player_class_id AND cl.game_id = p.game_id AND cl.attribute = 'class' AND cl.language = '" . $lang . "')
			LEFT JOIN " . $this->language_table . " cl_en ON (cl_en.attribute_id = p.player_class_id AND cl_en.game_id = p.game_id AND cl_en.attribute = 'class' AND cl_en.language = 'en')
			WHERE p.player_id = " . (int) $player_id;
		$result = $this->db->sql_query($sql);
		$row = $this->db->sql_fetchrow($result);
		$this->db->sql_freeresult($result);

		if (!$row)
		{
			$this->display_cache[$player_id] = false;
			return false;
		}

		$row['player_id'] = $player_id;
		$this->prime([$row]);

		return $this->display_cache[$player_id];
	}

	/**
	 * Escape without double-encoding values phpBB already stored
	 * HTML-escaped (same as the main character listener).
	 */
	protected function esc($value)
	{
		return htmlspecialchars((string) $value, ENT_COMPAT, 'UTF-8', false);
	}

	public function get_profile_value_raw($field_value, $field_data)
	{
		return (int) $field_value;
	}

	public function generate_field($profile_row, $preview_options = false)
	{
		$profile_row['field_ident'] = (isset($profile_row['var_name'])) ? $profile_row['var_name'] : 'pf_' . $profile_row['field_ident'];
		$field_ident = $profile_row['field_ident'];

		$value = ($this->request->is_set($field_ident))
			? (int) $this->request->variable($field_ident, 0)
			: (int) ($this->user->profile_fields[$field_ident] ?? 0);
		if ($preview_options !== false)
		{
			$value = 0;
		}

		$profile_row['field_value'] = $value;
		$this->template->assign_block_vars('main_character', array_change_key_case($profile_row, CASE_UPPER));

		$this->template->assign_block_vars('main_character.options', [
			'PLAYER_ID'		=> 0,
			'NAME'			=> $this->user->lang('BBGUILD_MAIN_CHAR_NONE'),
			'S_SELECTED'	=> ($value === 0),
		]);

		$user_id = $this->get_profile_user_id();
		if ($user_id > 0)
		{
			$sql = 'SELECT player_id, player_name FROM ' . $this->players_table . '
				WHERE phpbb_user_id = ' . $user_id . '
				ORDER BY player_name';
			$result = $this->db->sql_query($sql);
			while ($row = $this->db->sql_fetchrow($result))
			{
				$this->template->assign_block_vars('main_character.options', [
					'PLAYER_ID'		=> (int) $row['player_id'],
					'NAME'			=> $row['player_name'],
					'S_SELECTED'	=> ((int) $row['player_id'] === $value),
				]);
			}
			$this->db->sql_freeresult($result);
		}
	}

	public function get_language_options($field_data)
	{
		return [];
	}

	public function get_language_options_input($field_data)
	{
		return [];
	}

	/**
	 * The user whose profile is being viewed or edited. Only an administrator
	 * with a_user editing a user in the ACP may name another user (?u=);
	 * everywhere else it is the current user, so the request cannot be used
	 * to claim someone else's character.
	 */
	protected function get_profile_user_id()
	{
		if ($this->in_acp() && $this->auth->acl_get('a_user'))
		{
			$user_id = (int) $this->request->variable('u', 0);
			if ($user_id > 0)
			{
				return $user_id;
			}
		}

		return (int) $this->user->data['user_id'];
	}

	/**
	 * Whether the request is being served by the ACP.
	 */
	protected function in_acp()
	{
		return defined('IN_ADMIN');
	}
}
