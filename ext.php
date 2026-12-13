<?php
/**
 *
 * @package bbGuild Extension
 * @copyright (c) 2018 avathar.be
 * @license GNU General Public License, version 2 (GPL-2.0)
 *
 * Extension entry point
 *
 */

namespace avathar\bbguild;

use phpbb\extension\base;

/**
 * Class ext
 *
 * @package avathar\bbguild
 */
class ext extends base
{
	const BBGUILD_VERSION = '2.2.0-rc1';
	const MIN_PHP_VERSION = '8.1.0';
	const MIN_PHPBB_VERSION = '3.3.0';

	/** Profile field type service of the "Main character" field (#231, #368) */
	const MAIN_CHARACTER_FIELD_TYPE = 'avathar.bbguild.profilefields.type.main_character';

	/**
	 * Check whether or not the extension can be enabled.
	 *
	 * @return bool|array True if enableable, or an array of error messages otherwise
	 */
	public function is_enableable()
	{
		$errors = [];

		$language = $this->container->get('language');
		$language->add_lang('common', 'avathar/bbguild');

		if (version_compare(PHP_VERSION, self::MIN_PHP_VERSION, '<'))
		{
			$errors[] = $language->lang('BBGUILD_PHP_VERSION_FAIL', self::MIN_PHP_VERSION, PHP_VERSION);
		}

		if (phpbb_version_compare(PHPBB_VERSION, self::MIN_PHPBB_VERSION, '<'))
		{
			$errors[] = $language->lang('BBGUILD_PHPBB_VERSION_FAIL', self::MIN_PHPBB_VERSION, PHPBB_VERSION);
		}

		if (!extension_loaded('gd'))
		{
			$errors[] = $language->lang('BBGUILD_REQUIRES_GD');
		}

		if (!extension_loaded('curl'))
		{
			$errors[] = $language->lang('BBGUILD_REQUIRES_CURL');
		}

		return empty($errors) ? true : $errors;
	}


	/**
	 * Auto-disable child game-plugin extensions before bbGuild core is disabled.
	 *
	 * Without this, disabling core while a child (e.g. bbguildwow) is still
	 * enabled crashes the DI container because the child's services.yml
	 * references core parameters that no longer exist.
	 *
	 * @param mixed $old_state
	 * @return mixed
	 */
	public function disable_step($old_state)
	{
		if ($old_state === false)
		{
			$ext_manager = $this->container->get('ext.manager');

			$child_extensions = array(
				'avathar/bbguildwow',
				'avathar/bbguildeq2',
			);

			foreach ($child_extensions as $child)
			{
				if ($ext_manager->is_enabled($child))
				{
					while ($ext_manager->disable_step($child))
					{
						// run all disable steps
					}
				}
			}

			return 'children_disabled';
		}

		if ($old_state === 'children_disabled')
		{
			// The field type service disappears with the extension: phpBB
			// would fail on every page that loads an active field of it.
			$this->container->get('profilefields.manager')->disable_profilefields(self::MAIN_CHARACTER_FIELD_TYPE);

			return 'profilefields_disabled';
		}

		return parent::disable_step($old_state);
	}

	/**
	 * override enable step
	 * enable_step is executed on enabling an extension until it returns false.
	 *
	 * Calls to this function can be made in subsequent requests, when the
	 * function is invoked through a webserver with a too low max_execution_time.
	 *
	 * @param	mixed	$old_state	The return value of the previous call
	 *								of this method, or false on the first call
	 * @return	mixed				Returns false after last step, otherwise
	 *								temporary state which is passed as an
	 *								argument to the next step
	 */
	public function enable_step($old_state)
	{
		ini_set('max_execution_time', 300);

		if ($old_state === 'profilefields_enable')
		{
			// Re-activate the fields disable_step() deactivated.
			$this->container->get('profilefields.manager')->enable_profilefields(self::MAIN_CHARACTER_FIELD_TYPE);

			return false;
		}

		$state = parent::enable_step($old_state);

		// Migrations done: one more step for the profile fields.
		return $state === false ? 'profilefields_enable' : $state;
	}

	/**
	 * Remove the "Main character" profile fields before the migrations
	 * are reverted.
	 *
	 * @param mixed $old_state
	 * @return mixed
	 */
	public function purge_step($old_state)
	{
		if ($old_state === false)
		{
			$this->container->get('profilefields.manager')->purge_profilefields(self::MAIN_CHARACTER_FIELD_TYPE);

			return 'profilefields_purged';
		}

		return parent::purge_step($old_state);
	}
}
