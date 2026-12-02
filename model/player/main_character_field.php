<?php
/**
 * @package bbGuild Extension
 * @copyright (c) 2026 avathar.be
 * @license GNU General Public License, version 2 (GPL-2.0)
 *
 * The definition of the "Main character" custom profile field and where
 * phpBB would show it (#231, #368). Read once per request.
 */

namespace avathar\bbguild\model\player;

use phpbb\auth\auth;
use phpbb\config\config;
use phpbb\db\driver\driver_interface;
use phpbb\user;

class main_character_field
{
	/** Ident of the custom profile field */
	const IDENT = 'bbguild_main_char';

	/** Column in the profile fields data table */
	const COLUMN = 'pf_bbguild_main_char';

	protected $db;
	protected $auth;
	protected $config;
	protected $user;
	protected $fields_table;
	protected $fields_lang_table;

	/** @var array|false|null null = not read yet, false = field does not exist */
	protected $definition = null;

	public function __construct(
		driver_interface $db,
		auth $auth,
		config $config,
		user $user,
		string $fields_table,
		string $fields_lang_table
	)
	{
		$this->db = $db;
		$this->auth = $auth;
		$this->config = $config;
		$this->user = $user;
		$this->fields_table = $fields_table;
		$this->fields_lang_table = $fields_lang_table;
	}

	/**
	 * The field's row (with lang_name / lang_explain in the viewer's
	 * language, null when that language has no entry), or null when an
	 * administrator deleted the field.
	 */
	public function get_definition(): ?array
	{
		if ($this->definition === null)
		{
			$sql = 'SELECT f.field_id, f.field_type, f.field_active, f.field_show_on_vt, f.field_hide, f.field_no_view,
					l.lang_name, l.lang_explain
				FROM ' . $this->fields_table . ' f
				LEFT JOIN ' . $this->fields_lang_table . ' l ON (l.field_id = f.field_id AND l.lang_id = ' . (int) $this->user->get_iso_lang_id() . ")
				WHERE f.field_ident = '" . $this->db->sql_escape(self::IDENT) . "'";
			$result = $this->db->sql_query($sql);
			$row = $this->db->sql_fetchrow($result);
			$this->db->sql_freeresult($result);

			$this->definition = $row ?: false;
		}

		return $this->definition ?: null;
	}

	/**
	 * Whether the field exists, and with it its data column.
	 */
	public function exists(): bool
	{
		return $this->get_definition() !== null;
	}

	/**
	 * Whether phpBB shows the field to the current viewer in this context.
	 * Mirrors phpbb\profilefields\manager::build_cache() and the filters
	 * in viewtopic.php / memberlist.php.
	 *
	 * @param string $context 'viewtopic' or 'profile'
	 */
	public function is_visible(string $context): bool
	{
		$def = $this->get_definition();

		if ($def === null || !(int) $def['field_active'] || (int) $def['field_no_view'] || $def['lang_name'] === null)
		{
			return false;
		}

		if ((int) $def['field_hide'] && !$this->auth->acl_gets('a_', 'm_') && !$this->auth->acl_getf_global('m_'))
		{
			return false;
		}

		if ($context === 'viewtopic')
		{
			return (bool) $this->config['load_cpf_viewtopic'] && (bool) (int) $def['field_show_on_vt'];
		}

		if ($context === 'profile')
		{
			return (bool) $this->config['load_cpf_viewprofile'];
		}

		return false;
	}

	/**
	 * The field's display name and explanation, as phpBB shows them.
	 *
	 * @return string[] [name, explain]
	 */
	public function get_labels(): array
	{
		$def = $this->get_definition();

		if ($def === null)
		{
			return ['', ''];
		}

		return [
			$this->user->lang((string) $def['lang_name']),
			$this->user->lang((string) $def['lang_explain']),
		];
	}
}
