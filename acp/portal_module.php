<?php
/**
 *
 * @package bbGuild Extension
 * @copyright (c) 2026 avathar.be
 * @license GNU General Public License, version 2 (GPL-2.0)
 *
 * Portal ACP module — thin dispatcher (delegates to admin_portal controller)
 *
 */

namespace avathar\bbguild\acp;

class portal_module
{
	public $page_title;
	public $tpl_name;
	public $u_action;

	public function main($id, $mode)
	{
		global $phpbb_container;

		/** @var \avathar\bbguild\controller\admin_portal $admin_portal */
		$admin_portal = $phpbb_container->get('avathar.bbguild.admin.portal');

		/** @var \phpbb\auth\auth $auth */
		$auth = $phpbb_container->get('auth');
		/** @var \phpbb\user $user */
		$user = $phpbb_container->get('user');
		/** @var \phpbb\language\language $language */
		$language = $phpbb_container->get('language');
		/** @var \phpbb\template\template $template */
		$template = $phpbb_container->get('template');

		$language->add_lang('info_acp_portal', 'avathar/bbguild');
		$language->add_lang('portal', 'avathar/bbguild');

		if (!$auth->acl_get('a_bbguild'))
		{
			trigger_error('NO_AUTH_OPERATION', E_USER_WARNING);
		}

		$template->assign_vars([
			'S_BBGUILD' => true,
		]);

		$admin_portal->set_u_action($this->u_action);

		$this->page_title = 'ACP_BBGUILD_PORTAL';
		$this->tpl_name = $admin_portal->display();
	}
}
