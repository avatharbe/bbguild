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
	private $queries = 0;
	private $sql = [];

	private function make_type(?array $row, int $profile_user_id = 2, int $request_u = 0, bool $acp = false, bool $a_user = false, ?array &$blocks = null, array $rows = []): type_main_character
	{
		$request = $this->createMock(\phpbb\request\request::class);
		$request->method('variable')->willReturnCallback(function ($name, $default) use ($request_u) {
			return $name === 'u' ? $request_u : $default;
		});
		$request->method('is_set')->willReturn(false);
		$blocks = [];
		$template = $this->createMock(\phpbb\template\template::class);
		$template->method('assign_block_vars')->willReturnCallback(function ($name, $vars) use (&$blocks) {
			$blocks[] = [$name, $vars];
		});
		$auth = $this->createMock(\phpbb\auth\auth::class);
		$auth->method('acl_get')->willReturn($a_user);

		$user = $this->createMock(\phpbb\user::class);
		$user->data = ['user_id' => $profile_user_id];
		$user->lang_name = 'en';
		$user->profile_fields = ['pf_main' => 8];
		$user->method('lang')->willReturnArgument(0);

		$db = $this->createMock(\phpbb\db\driver\driver_interface::class);
		$this->queries = 0;
		$this->sql = [];
		$db->method('sql_query')->willReturnCallback(function ($sql) {
			$this->queries++;
			$this->sql[] = $sql;
			return true;
		});
		if ($rows)
		{
			$db->method('sql_fetchrow')->willReturnOnConsecutiveCalls(...array_merge($rows, [false]));
		}
		else
		{
			$db->method('sql_fetchrow')->willReturn($row ?? false);
		}
		$db->method('sql_escape')->willReturnArgument(0);

		$helper = $this->createMock(\phpbb\controller\helper::class);
		$helper->method('route')->willReturnCallback(function ($name, $params) {
			return '/guild/' . $params['guild_id'] . '/player/' . $params['player_id'];
		});

		return new class($request, $template, $user, $db, $helper, $auth,
			'phpbb_bb_players', 'phpbb_bb_classes', 'phpbb_bb_races', 'phpbb_bb_language', new \phpbb\config\config(['bbguild_lang' => 'de']), $acp) extends type_main_character {
			private $acp;

			public function __construct($request, $template, $user, $db, $helper, $auth, $p, $c, $r, $l, $config, $acp)
			{
				parent::__construct($request, $template, $user, $db, $helper, $auth, $p, $c, $r, $l, $config);
				$this->acp = $acp;
			}

			protected function in_acp()
			{
				return $this->acp;
			}
		};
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

	public function test_ucp_ignores_u_parameter()
	{
		// Current user 2 names user 3 via ?u=3 outside the ACP; user 3's character must not be accepted.
		$type = $this->make_type(['phpbb_user_id' => 3], 2, 3, false, true);
		$v = 7;
		$this->assertSame('BBGUILD_MAIN_CHAR_INVALID', $type->validate_profile_field($v, []));
	}

	public function test_acp_without_a_user_ignores_u_parameter()
	{
		$type = $this->make_type(['phpbb_user_id' => 3], 2, 3, true, false);
		$v = 7;
		$this->assertSame('BBGUILD_MAIN_CHAR_INVALID', $type->validate_profile_field($v, []));
	}

	public function test_acp_admin_uses_u_parameter()
	{
		$type = $this->make_type(['phpbb_user_id' => 3], 2, 3, true, true);
		$v = 7;
		$this->assertFalse($type->validate_profile_field($v, []));
	}

	public function test_generate_field_lists_own_characters()
	{
		$blocks = [];
		$type = $this->make_type(null, 2, 0, false, false, $blocks, [
			['player_id' => '7', 'player_name' => 'Xeenia'],
			['player_id' => '8', 'player_name' => 'Zed'],
		]);
		$type->generate_field(['field_ident' => 'main', 'field_default_value' => 0]);

		$options = array_values(array_filter($blocks, function ($b) { return $b[0] === 'main_character.options'; }));
		$this->assertCount(3, $options);
		$this->assertSame(0, $options[0][1]['PLAYER_ID']);
		$this->assertSame('BBGUILD_MAIN_CHAR_NONE', $options[0][1]['NAME']);
		$lang = [];
		include dirname(__DIR__, 2) . '/language/en/common.php';
		$this->assertSame('Default (first claimed character)', $lang['BBGUILD_MAIN_CHAR_NONE']);
		$this->assertFalse($options[0][1]['S_SELECTED']);
		$this->assertSame('Xeenia', $options[1][1]['NAME']);
		$this->assertFalse($options[1][1]['S_SELECTED']);
		$this->assertSame('Zed', $options[2][1]['NAME']);
		$this->assertTrue($options[2][1]['S_SELECTED']);
	}

	private function resolver_row(int $pid, string $name = 'Xeenia'): array
	{
		return array_merge($this->player_row($name), ['player_id' => $pid, 'player_guild_id' => 3, 'game_id' => 'wow', 'class_image' => 'x']);
	}

	public function test_primed_values_need_no_query()
	{
		$type = $this->make_type($this->player_row());
		$type->prime([$this->resolver_row(7), $this->resolver_row(9, 'Zed')], true);
		for ($i = 0; $i < 20; $i++)
		{
			$this->assertStringContainsString('Xeenia', $type->get_profile_value(7, []));
			$this->assertStringContainsString('Zed', $type->get_profile_value('9', []));
		}
		$this->assertSame(0, $this->queries);
	}

	public function test_complete_priming_does_not_look_up_stale_values()
	{
		$type = $this->make_type($this->player_row());
		$type->prime([$this->resolver_row(7)], true);
		$this->assertNull($type->get_profile_value(55, []));
		$this->assertSame(0, $this->queries);
	}

	public function test_unprimed_value_is_looked_up_once()
	{
		$type = $this->make_type($this->player_row());
		$type->get_profile_value(7, []);
		$type->get_profile_value(7, []);
		$type->get_profile_value(7, []);
		$this->assertSame(1, $this->queries);
	}

	public function test_unknown_value_is_looked_up_once()
	{
		$type = $this->make_type(null);
		$this->assertNull($type->get_profile_value(7, []));
		$this->assertNull($type->get_profile_value(7, []));
		$this->assertSame(1, $this->queries);
	}

	public function test_lookup_uses_the_guild_language_like_the_resolver()
	{
		$type = $this->make_type($this->player_row());
		$type->get_profile_value(7, []);
		$this->assertStringContainsString("rl.language = 'de'", $this->sql[0]);
		$this->assertStringContainsString("rl_en.language = 'en'", $this->sql[0]);
	}

	public function test_profile_value_does_not_double_encode()
	{
		$out = $this->make_type($this->player_row('A &amp; B'))->get_profile_value(7, []);
		$this->assertStringContainsString('>A &amp; B</a>', $out);
		$this->assertStringNotContainsString('&amp;amp;', $out);
	}

	public function test_default_option_values_are_zero_defaults()
	{
		$this->assertSame([
			'field_length'			=> 0,
			'field_minlen'			=> 0,
			'field_maxlen'			=> 0,
			'field_validation'		=> '',
			'field_novalue'			=> 0,
			'field_default_value'	=> 0,
		], $this->make_type(null)->get_default_option_values());
	}
}
