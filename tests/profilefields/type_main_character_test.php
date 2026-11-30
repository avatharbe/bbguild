<?php
/**
 * @package bbGuild Extension
 * @copyright (c) 2026 avathar.be
 * @license GNU General Public License, version 2 (GPL-2.0)
 *
 * Tests for the main_character custom profile field type.
 */

namespace avathar\bbguild\tests\profilefields;

use avathar\bbguild\profilefields\type_main_character;
use PHPUnit\Framework\TestCase;

class type_main_character_test extends TestCase
{
	private function make_type(?array $row, int $profile_user_id = 2): type_main_character
	{
		$request = $this->createMock(\phpbb\request\request::class);
		$request->method('variable')->willReturn(0);
		$template = $this->createMock(\phpbb\template\template::class);

		$user = $this->createMock(\phpbb\user::class);
		$user->data = ['user_id' => $profile_user_id];
		$user->lang_name = 'en';

		$db = $this->createMock(\phpbb\db\driver\driver_interface::class);
		$db->method('sql_query')->willReturn(true);
		$db->method('sql_fetchrow')->willReturn($row ?? false);
		$db->method('sql_escape')->willReturnArgument(0);

		$helper = $this->createMock(\phpbb\controller\helper::class);
		$helper->method('route')->willReturnCallback(function ($name, $params) {
			return '/guild/' . $params['guild_id'] . '/player/' . $params['player_id'];
		});

		return new type_main_character($request, $template, $user, $db, $helper,
			'phpbb_bb_players', 'phpbb_bb_classes', 'phpbb_bb_races', 'phpbb_bb_language');
	}

	private function player_row(string $name = 'Xeenia'): array
	{
		return [
			'player_name'		=> $name,
			'player_level'		=> 80,
			'player_guild_id'	=> 1,
			'race_name'			=> 'Pandaren',
			'class_name'		=> 'Monk',
		];
	}

	public function test_database_column_type_is_uint()
	{
		$this->assertSame('UINT', $this->make_type(null)->get_database_column_type());
	}

	public function test_names()
	{
		$type = $this->make_type(null);
		$this->assertSame('main_character', $type->get_name_short());
		$this->assertSame('avathar.bbguild.profilefields.type.main_character', $type->get_service_name());
		$this->assertSame('@avathar_bbguild/profilefields/main_character.html', $type->get_template_filename());
	}

	public function test_validate_accepts_zero()
	{
		$v = 0;
		$this->assertFalse($this->make_type(null)->validate_profile_field($v, []));
	}

	public function test_validate_accepts_own_character()
	{
		$type = $this->make_type(['phpbb_user_id' => 2], 2);
		$v = 7;
		$this->assertFalse($type->validate_profile_field($v, []));
	}

	public function test_validate_rejects_other_users_character()
	{
		$type = $this->make_type(['phpbb_user_id' => 3], 2);
		$v = 7;
		$this->assertSame('BBGUILD_MAIN_CHAR_INVALID', $type->validate_profile_field($v, []));
	}

	public function test_validate_rejects_unknown_player()
	{
		$type = $this->make_type(null, 2);
		$v = 7;
		$this->assertSame('BBGUILD_MAIN_CHAR_INVALID', $type->validate_profile_field($v, []));
	}

	public function test_profile_value_null_for_zero()
	{
		$this->assertNull($this->make_type(null)->get_profile_value(0, []));
	}

	public function test_profile_value_raw_is_int()
	{
		$this->assertSame(7, $this->make_type(null)->get_profile_value_raw('7', []));
	}

	public function test_profile_value_links_to_player_page()
	{
		$out = $this->make_type($this->player_row())->get_profile_value(7, []);
		$this->assertStringContainsString('href="/guild/1/player/7"', $out);
		$this->assertStringContainsString('Xeenia', $out);
		$this->assertStringContainsString('80 Pandaren Monk', $out);
	}

	public function test_profile_value_escapes_name()
	{
		$out = $this->make_type($this->player_row('<b>X</b>'))->get_profile_value(7, []);
		$this->assertStringNotContainsString('<b>X</b>', $out);
	}
}
