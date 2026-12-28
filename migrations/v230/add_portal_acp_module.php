<?php
/**
 * @package bbGuild Extension
 * @copyright (c) 2026 avathar.be
 * @license GNU General Public License, version 2 (GPL-2.0-only)
 *
 * Migration: register Portal as a standalone ACP module under ACP_BBGUILD_PLAYER.
 */

namespace avathar\bbguild\migrations\v230;

class add_portal_acp_module extends \phpbb\db\migration\migration
{
	public function effectively_installed()
	{
		$sql = 'SELECT module_id FROM ' . $this->table_prefix . "modules
			WHERE module_class = 'acp'
			  AND module_basename = '\\\\avathar\\\\bbguild\\\\acp\\\\portal_module'";
		$result = $this->db->sql_query($sql);
		$row = $this->db->sql_fetchrow($result);
		$this->db->sql_freeresult($result);
		return $row !== false;
	}

	public static function depends_on()
	{
		return [
			'\avathar\bbguild\migrations\v200\release_2_0_0',
		];
	}

	public function update_data()
	{
		return [
			['module.add', ['acp', 'ACP_BBGUILD_PLAYER', [
				'module_basename' => '\avathar\bbguild\acp\portal_module',
				'modes'           => ['portal'],
			]]],
		];
	}

	public function revert_data()
	{
		return [
			['module.remove', ['acp', 'ACP_BBGUILD_PLAYER', [
				'module_basename' => '\avathar\bbguild\acp\portal_module',
				'modes'           => ['portal'],
			]]],
		];
	}
}
