<?php
/**
 *
 * @package bbGuild Extension
 * @copyright (c) 2018 avathar.be
 * @license GNU General Public License, version 2 (GPL-2.0)
 *
 * ACP info module
 *
 */

namespace avathar\bbguild\acp;

/**
 * info class for acp module guild
 *
 *   @package bbguild
 */
class guild_info
{
	/**
	 * phpbb module function
	 */
	public function module()
	{
		return array(
			'filename'    => '\avathar\bbguild\acp\guild_module',
			'title'        => 'ACP_BBGUILD_PLAYER',
			'version'    => '2.2.0-rc1',
			'modes'        => array(
				'addguild'        => array(
					'title' => 'ACP_BBGUILD_GUILD_ADD',
					'auth' => 'ext_avathar/bbguild && acl_a_board && acl_a_bbguild',
					'cat' => array('ACP_BBGUILD_PLAYER'),
					'display' => false),
				'editguild'        => array(
					'title' => 'ACP_BBGUILD_GUILD_EDIT',
					'auth' => 'ext_avathar/bbguild && acl_a_board && acl_a_bbguild',
					'cat' => array('ACP_BBGUILD_PLAYER'),
					'display' => false),
				'listguilds'        => array(
					'title' => 'ACP_BBGUILD_GUILD_LIST',
					'auth' => 'ext_avathar/bbguild && acl_a_board && acl_a_bbguild',
					'cat' => array('ACP_BBGUILD_PLAYER')),
			),
		);
	}

}
