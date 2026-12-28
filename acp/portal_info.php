<?php
/**
 *
 * @package bbGuild Extension
 * @copyright (c) 2026 avathar.be
 * @license GNU General Public License, version 2 (GPL-2.0)
 *
 * ACP info module for portal management
 *
 */

namespace avathar\bbguild\acp;

class portal_info
{
	public function module()
	{
		return [
			'filename' => '\avathar\bbguild\acp\portal_module',
			'title'    => 'ACP_BBGUILD_PLAYER',
			'version'  => '2.3.0-dev',
			'modes'    => [
				'portal' => [
					'title'   => 'ACP_BBGUILD_PORTAL',
					'auth'    => 'ext_avathar/bbguild && acl_a_board && acl_a_bbguild',
					'cat'     => ['ACP_BBGUILD_PLAYER'],
				],
			],
		];
	}
}
