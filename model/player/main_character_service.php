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

	public function __construct(
		driver_interface $db,
		main_character_resolver $resolver,
		manager $profilefields,
		dispatcher_interface $dispatcher,
		string $players_table,
		string $profile_fields_data_table
	)
	{
		$this->db = $db;
		$this->resolver = $resolver;
		$this->profilefields = $profilefields;
		$this->dispatcher = $dispatcher;
		$this->players_table = $players_table;
		$this->profile_fields_data_table = $profile_fields_data_table;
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
	 * The value stored in the profile field (0 when never set).
	 */
	public function get_stored_main(int $user_id): int
	{
		$sql = 'SELECT ' . self::FIELD_COLUMN . ' AS stored FROM ' . $this->profile_fields_data_table . '
			WHERE user_id = ' . $user_id;
		$result = $this->db->sql_query($sql);
		$row = $this->db->sql_fetchrow($result);
		$this->db->sql_freeresult($result);

		return $row ? (int) $row['stored'] : 0;
	}

	/**
	 * Called from the profile form before the field is saved: fire the
	 * event when the submitted value differs from the stored one.
	 */
	public function profile_form_submitted(int $user_id, int $submitted): void
	{
		if ($submitted === $this->get_stored_main($user_id))
		{
			return;
		}

		$old = $this->get_effective_main($user_id);

		if ($submitted !== $old)
		{
			$this->fire($user_id, $old, $submitted);
		}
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
