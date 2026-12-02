<?php
/**
 * @package bbGuild Extension
 * @copyright (c) 2026 avathar.be
 * @license GNU General Public License, version 2 (GPL-2.0)
 *
 * Tests for the "Main character" field definition and its visibility,
 * which must mirror phpBB's own rules (#231, #368).
 */

namespace avathar\bbguild\tests\player;

use avathar\bbguild\model\player\main_character_field;
use PHPUnit\Framework\TestCase;

class main_character_field_test extends TestCase
{
	private $queries = 0;

	public static function definition(array $extra = []): array
	{
		return array_merge([
			'field_id' => 4, 'field_type' => 'avathar.bbguild.profilefields.type.main_character',
			'field_active' => '1', 'field_show_on_vt' => '1', 'field_hide' => '0', 'field_no_view' => '0',
			'lang_name' => 'Main character', 'lang_explain' => '',
		], $extra);
	}

	/**
	 * @param array|false $row       Definition row, false = field deleted
	 * @param bool        $moderator Viewer has a_ or m_
	 */
	private function make($row, bool $moderator = false, array $config = ['load_cpf_viewtopic' => 1, 'load_cpf_viewprofile' => 1]): main_character_field
	{
		$this->queries = 0;
		$db = $this->createMock(\phpbb\db\driver\driver_interface::class);
		$db->method('sql_query')->willReturnCallback(function () {
			$this->queries++;
			return true;
		});
		$db->method('sql_escape')->willReturnArgument(0);
		$db->method('sql_fetchrow')->willReturn($row);
		$auth = $this->createMock(\phpbb\auth\auth::class);
		$auth->method('acl_gets')->willReturn($moderator);
		$auth->method('acl_getf_global')->willReturn(false);
		$user = $this->createMock(\phpbb\user::class);
		$user->method('get_iso_lang_id')->willReturn(1);
		$user->method('lang')->willReturnArgument(0);

		return new main_character_field($db, $auth, new \phpbb\config\config($config), $user, 'phpbb_profile_fields', 'phpbb_profile_lang');
	}

	public function test_definition_read_once_per_request()
	{
		$f = $this->make(self::definition());
		$f->is_visible('viewtopic');
		$f->is_visible('profile');
		$f->exists();
		$f->get_definition();
		$this->assertSame(1, $this->queries);
	}

	public function test_deleted_field_is_absent_and_invisible()
	{
		$f = $this->make(false);
		$this->assertFalse($f->exists());
		$this->assertNull($f->get_definition());
		$this->assertFalse($f->is_visible('viewtopic'));
		$this->assertFalse($f->is_visible('profile'));
		$f->exists();
		$this->assertSame(1, $this->queries);
	}

	public function test_visible_with_default_definition()
	{
		$f = $this->make(self::definition());
		$this->assertTrue($f->exists());
		$this->assertTrue($f->is_visible('viewtopic'));
		$this->assertTrue($f->is_visible('profile'));
		$this->assertSame(['Main character', ''], $f->get_labels());
	}

	public function test_inactive_field_is_invisible()
	{
		$f = $this->make(self::definition(['field_active' => '0']));
		$this->assertTrue($f->exists());
		$this->assertFalse($f->is_visible('viewtopic'));
		$this->assertFalse($f->is_visible('profile'));
	}

	public function test_not_shown_on_viewtopic()
	{
		$f = $this->make(self::definition(['field_show_on_vt' => '0']));
		$this->assertFalse($f->is_visible('viewtopic'));
		$this->assertTrue($f->is_visible('profile'));
	}

	public function test_no_view_hides_everywhere_even_for_moderators()
	{
		$f = $this->make(self::definition(['field_no_view' => '1']), true);
		$this->assertFalse($f->is_visible('viewtopic'));
		$this->assertFalse($f->is_visible('profile'));
	}

	public function test_hidden_field_only_for_admins_and_moderators()
	{
		$this->assertFalse($this->make(self::definition(['field_hide' => '1']))->is_visible('viewtopic'));
		$this->assertTrue($this->make(self::definition(['field_hide' => '1']), true)->is_visible('viewtopic'));
	}

	public function test_load_settings()
	{
		$f = $this->make(self::definition(), false, ['load_cpf_viewtopic' => 0, 'load_cpf_viewprofile' => 1]);
		$this->assertFalse($f->is_visible('viewtopic'));
		$this->assertTrue($f->is_visible('profile'));
		$f = $this->make(self::definition(), false, ['load_cpf_viewtopic' => 1, 'load_cpf_viewprofile' => 0]);
		$this->assertTrue($f->is_visible('viewtopic'));
		$this->assertFalse($f->is_visible('profile'));
	}

	public function test_no_label_in_viewer_language_is_invisible()
	{
		$f = $this->make(self::definition(['lang_name' => null, 'lang_explain' => null]));
		$this->assertFalse($f->is_visible('viewtopic'));
	}
}
