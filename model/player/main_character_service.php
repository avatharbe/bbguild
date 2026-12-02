<?php
/**
 * @package bbGuild Extension
 * @copyright (c) 2026 avathar.be
 * @license GNU General Public License, version 2 (GPL-2.0)
 *
 * Changes a member's main character and announces it (#231, #368).
 */

namespace avathar\bbguild\model\player;

use phpbb\db\driver\driver_interface;
use phpbb\event\dispatcher_interface;
use phpbb\profilefields\manager;

class main_character_service
{
	const FIELD_COLUMN = 'pf_bbguild_main_char';

	protected $db;
	protected $resolver;
	protected $profilefields;
	protected $dispatcher;
	protected $players_table;
	protected $profile_fields_data_table;
	protected $field;

	public function __construct(
		driver_interface $db,
		main_character_resolver $resolver,
		manager $profilefields,
		dispatcher_interface $dispatcher,
		string $players_table,
		string $profile_fields_data_table,
		?main_character_field $field = null
	)
	{
		$this->db = $db;
		$this->resolver = $resolver;
		$this->profilefields = $profilefields;
		$this->dispatcher = $dispatcher;
		$this->players_table = $players_table;
		$this->profile_fields_data_table = $profile_fields_data_table;
		$this->field = $field;
	}

	/**
	 * The player_id that is the member's effective main character, 0 if none.
	 */
	public function get_effective_main(int $user_id): int
	{
		$resolved = $this->resolver->resolve([$user_id]);

		return isset($resolved[$user_id]) ? (int) $resolved[$user_id]['player_id'] : 0;
	}

	/**
	 * Whether the character is claimed by this forum user.
	 */
	public function owns(int $user_id, int $player_id): bool
	{
		if ($user_id <= 0 || $player_id <= 0)
		{
			return false;
		}

		$sql = 'SELECT player_id FROM ' . $this->players_table . '
			WHERE player_id = ' . $player_id . '
				AND phpbb_user_id = ' . $user_id;
		$result = $this->db->sql_query($sql);
		$row = $this->db->sql_fetchrow($result);
		$this->db->sql_freeresult($result);

		return (bool) $row;
	}

	/**
	 * Make a claimed character the member's main character.
	 *
	 * @return bool false when the character does not belong to the member
	 */
	public function set_main(int $user_id, int $player_id): bool
	{
		// The administrator deleted the profile field: there is nowhere to store it.
		if ($this->field !== null && !$this->field->exists())
		{
			return false;
		}

		if (!$this->owns($user_id, $player_id))
		{
			return false;
		}

		$old = $this->get_effective_main($user_id);

		$this->profilefields->update_profile_field_data($user_id, [self::FIELD_COLUMN => $player_id]);

		$this->fire($user_id, $old, $player_id);

		return true;
	}

	/**
	 * The member's lowest claimed player_id, 0 if none.
	 */
	public function get_lowest_claimed(int $user_id): int
	{
		$sql = 'SELECT MIN(player_id) AS lowest FROM ' . $this->players_table . '
			WHERE phpbb_user_id = ' . $user_id;
		$result = $this->db->sql_query($sql);
		$row = $this->db->sql_fetchrow($result);
		$this->db->sql_freeresult($result);

		return $row ? (int) $row['lowest'] : 0;
	}

	/**
	 * Called from the profile forms (UCP, ACP) before phpBB saves the
	 * field. When the effective main character changes, store the value
	 * first (phpBB writes the same value right after) and then fire the
	 * event, so listeners always see the stored value.
	 */
	public function profile_form_submitted(int $user_id, int $submitted): void
	{
		$old = $this->get_effective_main($user_id);

		// Same rule as the resolver: an owned choice wins, otherwise the lowest claimed.
		$new = ($submitted > 0 && $this->owns($user_id, $submitted))
			? $submitted
			: $this->get_lowest_claimed($user_id);

		if ($old === $new)
		{
			return;
		}

		$this->profilefields->update_profile_field_data($user_id, [self::FIELD_COLUMN => $submitted]);

		$this->fire($user_id, $old, $new);
	}

	protected function fire(int $user_id, int $old_player_id, int $new_player_id): void
	{
		if ($old_player_id === $new_player_id)
		{
			return;
		}

		/**
		 * Fired when a member's main character changes.
		 *
		 * @event avathar.bbguild.main_character_changed
		 * @var int user_id        The forum user
		 * @var int old_player_id  The effective main character before (0 if none)
		 * @var int new_player_id  The new main character
		 * @since 2.2.0
		 */
		$this->dispatcher->trigger_event('avathar.bbguild.main_character_changed', [
			'user_id'		=> $user_id,
			'old_player_id'	=> $old_player_id,
			'new_player_id'	=> $new_player_id,
		]);
	}
}
