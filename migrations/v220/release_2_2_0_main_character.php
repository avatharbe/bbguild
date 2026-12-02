<?php
/**
 * bbGuild Extension — 2.2.0 migration: "Main character" profile field
 *
 * Creates the custom profile field (type main_character) that stores a
 * member's main player_id (#231, #368). The column is pf_bbguild_main_char.
 *
 * @package   avathar\bbguild
 * @copyright 2026 avathar.be
 * @license   http://opensource.org/licenses/gpl-2.0.php GNU General Public License v2
 */

namespace avathar\bbguild\migrations\v220;

class release_2_2_0_main_character extends \phpbb\db\migration\profilefield_base_migration
{
	public static function depends_on()
	{
		return ['\avathar\bbguild\migrations\v210\release_2_1_0'];
	}

	protected $profilefield_name = 'bbguild_main_char';

	protected $profilefield_database_type = ['UINT', 0];

	protected $profilefield_data = [
		'field_name'			=> 'bbguild_main_char',
		'field_type'			=> 'avathar.bbguild.profilefields.type.main_character',
		'field_ident'			=> 'bbguild_main_char',
		'field_length'			=> 0,
		'field_minlen'			=> 0,
		'field_maxlen'			=> 0,
		'field_novalue'			=> 0,
		'field_default_value'	=> 0,
		'field_validation'		=> '',
		'field_required'		=> 0,
		'field_show_novalue'	=> 0,
		'field_show_on_reg'		=> 0,
		'field_show_on_pm'		=> 0,
		'field_show_on_vt'		=> 1,
		'field_show_on_ml'		=> 0,
		'field_show_profile'	=> 1,
		'field_hide'			=> 0,
		'field_no_view'			=> 0,
		'field_active'			=> 1,
		'field_is_contact'		=> 0,
		'field_contact_desc'	=> '',
		'field_contact_url'		=> '',
	];

	/** Not a dropdown: no option rows are needed. */
	protected $profilefield_language_data = [];

	/** No legacy users column to convert from. */
	protected $user_column_name = '';

	/**
	 * The base class also converts a legacy users column; there is none
	 * here, so only create the field and give it its display name.
	 */
	public function update_data()
	{
		return [
			['custom', [[$this, 'create_custom_field']]],
			['custom', [[$this, 'set_field_label']]],
		];
	}

	/**
	 * The base class stores the upper-cased field name as lang_name;
	 * use the readable label instead.
	 */
	public function set_field_label()
	{
		$sql = 'UPDATE ' . PROFILE_LANG_TABLE . "
			SET lang_name = 'Main character'
			WHERE field_id = " . (int) $this->get_custom_profile_field_id();
		$this->db->sql_query($sql);
	}
}
