<?php
/**
 * @package bbGuild Extension
 * @copyright (c) 2026 avathar.be
 * @license GNU General Public License, version 2 (GPL-2.0)
 *
 * Fires avathar.bbguild.main_character_changed when the main character
 * is changed through the UCP profile form (#231, #368).
 */

namespace avathar\bbguild\event;

use avathar\bbguild\model\player\main_character_service;
use phpbb\user;
use Symfony\Component\EventDispatcher\EventSubscriberInterface;

class main_character_change_listener implements EventSubscriberInterface
{
	/** @var main_character_service */
	protected $service;

	/** @var user */
	protected $user;

	public function __construct(main_character_service $service, user $user)
	{
		$this->service = $service;
		$this->user = $user;
	}

	public static function getSubscribedEvents()
	{
		return [
			'core.ucp_profile_info_modify_sql_ary'	=> 'profile_saved',
			'core.acp_users_profile_modify_sql_ary'	=> 'acp_profile_saved',
		];
	}

	public function profile_saved($event)
	{
		$this->handle($event['cp_data'], (int) $this->user->data['user_id']);
	}

	public function acp_profile_saved($event)
	{
		$this->handle($event['cp_data'], (int) $event['user_id']);
	}

	protected function handle($cp_data, int $user_id)
	{
		if (!is_array($cp_data) || !array_key_exists(main_character_service::FIELD_COLUMN, $cp_data))
		{
			return;
		}

		$this->service->profile_form_submitted(
			$user_id,
			(int) $cp_data[main_character_service::FIELD_COLUMN]
		);
	}
}
