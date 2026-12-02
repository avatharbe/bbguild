<?php
/**
 * @package bbGuild Extension
 * @copyright (c) 2026 avathar.be
 * @license GNU General Public License, version 2 (GPL-2.0)
 *
 * Tests for the main character listener (#231, #368).
 */

namespace avathar\bbguild\tests\event;

use avathar\bbguild\event\main_character_listener;
use avathar\bbguild\model\player\main_character_field;
use avathar\bbguild\model\player\main_character_resolver;
use avathar\bbguild\profilefields\type_main_character;
use PHPUnit\Framework\TestCase;

class main_character_listener_test extends TestCase
{
	private $resolver;
	private $auth;
	private $template;
	private $dispatcher;
	private $image;
	private $fired = [];
	private $extra = [];
	private $field;
	private $type;
	private $helper;

	private function char(int $uid, int $pid, array $extra = []): array
	{
		return array_merge([
			'player_id' => $pid, 'user_id' => $uid, 'game_id' => 'wow', 'player_name' => 'Xeenia',
			'player_level' => 80, 'player_guild_id' => 5, 'guild_name' => 'G', 'class_name' => 'Mage',
			'class_image' => 'wow_mage', 'race_name' => 'Elf', 'race_image' => 'wow_elf', 'faction_id' => 2,
		], $extra);
	}

	private function make(array $resolved, bool $can_view = true, bool $visible = true): main_character_listener
	{
		$this->field = $this->createMock(main_character_field::class);
		$this->field->method('is_visible')->willReturn($visible);
		$this->field->method('get_definition')->willReturn(['field_type' => 'avathar.bbguild.profilefields.type.main_character']);
		$this->field->method('get_labels')->willReturn(['Main character', '']);
		$this->type = $this->createMock(type_main_character::class);
		$this->type->method('get_profile_value')->willReturnCallback(function ($v) {
			return 'LINE' . (int) $v;
		});
		$this->resolver = $this->createMock(\avathar\bbguild\model\player\main_character_resolver::class);
		$this->resolver->method('resolve')->willReturn($resolved);
		$this->auth = $this->createMock(\phpbb\auth\auth::class);
		$this->auth->method('acl_get')->willReturn($can_view);
		$this->template = $this->createMock(\phpbb\template\template::class);
		$helper = $this->createMock(\phpbb\controller\helper::class);
		$helper->method('route')->willReturn('/guild/5/player/7');
		$this->helper = $helper;
		$this->fired = [];
		$this->dispatcher = $this->createMock(\phpbb\event\dispatcher_interface::class);
		$this->dispatcher->method('trigger_event')->willReturnCallback(function ($name, $vars) {
			$this->fired[] = [$name, $vars];
			$vars['tpl_ary'] = array_merge($vars['tpl_ary'], $this->extra);
			return $vars;
		});
		$this->image = $this->createMock(\avathar\bbguild\model\admin\game_image_resolver::class);
		$this->image->method('resolve_character_image')->willReturnCallback(function ($g, $dir, $file) {
			return '/img/' . $dir . '/' . $file;
		});

		return new main_character_listener($this->auth, $this->template, $helper, $this->dispatcher, $this->resolver, $this->image, $this->field, $this->type);
	}

	private function load(main_character_listener $l, array $uids = [2, 3]): void
	{
		$l->load_page_characters(new \phpbb\event\data(['user_cache' => array_fill_keys($uids, [])]));
	}

	private function cp_row(bool $visible = true): array
	{
		return [
			'row' => $visible ? ['PROFILE_BBGUILD_MAIN_CHAR_VALUE' => 'Xeenia', 'PROFILE_BBGUILD_MAIN_CHAR_NAME' => 'x', 'PROFILE_OTHER_VALUE' => 'o'] : ['PROFILE_OTHER_VALUE' => 'o'],
			'blockrow' => [
				['PROFILE_FIELD_IDENT' => 'bbguild_main_char'],
				['PROFILE_FIELD_IDENT' => 'other'],
			],
		];
	}

	private function post(main_character_listener $l, int $poster, bool $visible = true): \phpbb\event\data
	{
		$e = new \phpbb\event\data(['poster_id' => $poster, 'cp_row' => $this->cp_row($visible), 'post_row' => ['A' => 1]]);
		$l->assign_post_character($e);
		return $e;
	}

	public function test_resolver_called_once_per_page()
	{
		$l = $this->make([2 => $this->char(2, 7), 3 => $this->char(3, 9)]);
		$this->resolver->expects($this->once())->method('resolve')->with([2, 3]);
		$this->load($l);
		for ($i = 0; $i < 6; $i++)
		{
			$this->post($l, $i % 2 ? 3 : 2);
		}
	}

	public function test_post_row_gets_character_vars()
	{
		$l = $this->make([2 => $this->char(2, 7)]);
		$this->load($l);
		$pr = $this->post($l, 2)['post_row'];
		$this->assertTrue($pr['S_BBGUILD_CHAR']);
		$this->assertSame('Xeenia', $pr['BBGUILD_CHAR_NAME']);
		$this->assertSame(80, $pr['BBGUILD_CHAR_LEVEL']);
		$this->assertSame('/guild/5/player/7', $pr['U_BBGUILD_CHAR']);
		$this->assertSame(1, $pr['A']);
		$this->assertSame('', $pr['BBGUILD_CHAR_FACTION_ICON']);
	}

	public function test_names_are_escaped()
	{
		$l = $this->make([2 => $this->char(2, 7, ['player_name' => '<b>"x"</b>'])]);
		$this->load($l);
		$this->assertSame('&lt;b&gt;&quot;x&quot;&lt;/b&gt;', $this->post($l, 2)['post_row']['BBGUILD_CHAR_NAME']);
	}

	public function test_plain_field_line_removed()
	{
		$l = $this->make([2 => $this->char(2, 7)]);
		$this->load($l);
		$cp = $this->post($l, 2)['cp_row'];
		$this->assertSame([['PROFILE_FIELD_IDENT' => 'other']], $cp['blockrow']);
		$this->assertSame(['PROFILE_OTHER_VALUE' => 'o'], $cp['row']);
	}

	public function test_invisible_field_skips_resolve_and_leaves_posts_alone()
	{
		$l = $this->make([2 => $this->char(2, 7)], true, false);
		$this->resolver->expects($this->never())->method('resolve');
		$this->type->expects($this->never())->method('prime');
		$this->load($l);
		$e = $this->post($l, 2);
		$this->assertSame(['A' => 1], $e['post_row']);
		$this->assertCount(2, $e['cp_row']['blockrow']);
	}

	public function test_poster_without_character_gets_no_block_and_no_plain_line()
	{
		$l = $this->make([2 => $this->char(2, 7)]);
		$this->load($l);
		$e = $this->post($l, 3);
		$this->assertArrayNotHasKey('S_BBGUILD_CHAR', $e['post_row']);
		$this->assertSame([['PROFILE_FIELD_IDENT' => 'other']], $e['cp_row']['blockrow']);
		$this->assertSame(['PROFILE_OTHER_VALUE' => 'o'], $e['cp_row']['row']);
		$this->assertTrue($e['post_row']['S_CUSTOM_FIELDS']);
	}

	public function test_block_shows_without_a_plain_line()
	{
		// phpBB leaves the plain line out when the stored value is 0.
		$l = $this->make([2 => $this->char(2, 7)]);
		$this->load($l);
		$e = $this->post($l, 2, false);
		$this->assertTrue($e['post_row']['S_BBGUILD_CHAR']);
		$this->assertSame([['PROFILE_FIELD_IDENT' => 'other']], $e['cp_row']['blockrow']);
	}

	public function test_custom_fields_flag_cleared_when_only_our_field_was_there()
	{
		$l = $this->make([2 => $this->char(2, 7)]);
		$this->load($l);
		$e = new \phpbb\event\data(['poster_id' => 2, 'cp_row' => [
			'row' => ['PROFILE_BBGUILD_MAIN_CHAR_VALUE' => 'x', 'S_PROFILE_BBGUILD_MAIN_CHAR' => true, 'S_PROFILE_BBGUILD_MAIN_CHAR_CONTACT' => false],
			'blockrow' => [['PROFILE_FIELD_IDENT' => 'bbguild_main_char']],
		], 'post_row' => ['S_CUSTOM_FIELDS' => true]]);
		$l->assign_post_character($e);
		$this->assertSame([], $e['cp_row']['row']);
		$this->assertSame([], $e['cp_row']['blockrow']);
		$this->assertFalse($e['post_row']['S_CUSTOM_FIELDS']);
	}

	public function test_type_is_primed_with_the_page_rows()
	{
		$rows = [2 => $this->char(2, 7), 3 => $this->char(3, 9)];
		$l = $this->make($rows);
		$this->type->expects($this->once())->method('prime')->with(array_values($rows), true);
		$this->load($l);
	}

	public function test_guildless_character_shows_no_guild()
	{
		$l = $this->make([2 => $this->char(2, 7, ['player_guild_id' => 0, 'guild_name' => 'Guildless'])]);
		$this->load($l);
		$this->assertSame('', $this->post($l, 2)['post_row']['BBGUILD_CHAR_GUILD']);
	}

	public function test_no_link_without_permission()
	{
		$this->extra = ['U_BBGUILD_CHAR' => '/leak', 'S_BBGUILD_CHAR_CARD' => true];
		$l = $this->make([2 => $this->char(2, 7)], false);
		$this->load($l);
		$pr = $this->post($l, 2)['post_row'];
		$this->extra = [];
		$this->assertSame('', $pr['U_BBGUILD_CHAR']);
		$this->assertFalse($pr['S_BBGUILD_CHAR_CARD']);
		$this->assertTrue($pr['S_BBGUILD_CHAR']);
	}

	private function real_images(): \avathar\bbguild\model\admin\game_image_resolver
	{
		global $phpbb_root_path;
		$phpbb_root_path = dirname(__DIR__, 5) . '/';
		$path_helper = $this->getMockBuilder(\phpbb\path_helper::class)->disableOriginalConstructor()->getMock();
		$path_helper->method('get_web_root_path')->willReturn('./');
		$registry = $this->getMockBuilder(\avathar\bbguild\model\games\game_registry::class)->disableOriginalConstructor()->getMock();

		return new \avathar\bbguild\model\admin\game_image_resolver($path_helper, $registry);
	}

	private function make_real(array $resolved): main_character_listener
	{
		$this->make($resolved);
		$helper = $this->createMock(\phpbb\controller\helper::class);

		return new main_character_listener($this->auth, $this->template, $helper, $this->dispatcher, $this->resolver, $this->real_images(), $this->field, $this->type);
	}

	public function test_icons_without_extension_resolve_to_existing_files()
	{
		$l = $this->make_real([2 => $this->char(2, 7, ['game_id' => 'custom', 'class_image' => 'custom_mage', 'race_image' => 'custom_elf_female'])]);
		$this->load($l);
		$pr = $this->post($l, 2)['post_row'];
		$this->assertSame('./ext/avathar/bbguild/images/class_images/custom_mage.png', $pr['BBGUILD_CHAR_CLASS_ICON']);
		$this->assertSame('./ext/avathar/bbguild/images/race_images/custom_elf_female.png', $pr['BBGUILD_CHAR_RACE_ICON']);
	}

	public function test_unknown_class_and_level_zero()
	{
		$l = $this->make_real([2 => $this->char(2, 7, ['game_id' => 'custom', 'player_class_id' => 0, 'player_level' => 0, 'class_image' => null, 'race_image' => ''])]);
		$this->load($l);
		$pr = $this->post($l, 2)['post_row'];
		$this->assertSame('./ext/avathar/bbguild/images/class_images/custom_unknown.png', $pr['BBGUILD_CHAR_CLASS_ICON']);
		$this->assertSame(0, $pr['BBGUILD_CHAR_LEVEL']);
	}

	public function test_card_forced_off_when_plugin_blanks_the_link()
	{
		$this->extra = ['U_BBGUILD_CHAR' => '', 'S_BBGUILD_CHAR_CARD' => true];
		$l = $this->make([2 => $this->char(2, 7)]);
		$this->load($l);
		$pr = $this->post($l, 2)['post_row'];
		$this->extra = [];
		$this->assertFalse($pr['S_BBGUILD_CHAR_CARD']);
	}

	public function test_already_escaped_names_are_not_double_encoded()
	{
		$l = $this->make([2 => $this->char(2, 7, ['player_name' => 'A &amp; B']), 3 => $this->char(3, 8, ['player_name' => 'A & B'])]);
		$this->load($l);
		$this->assertSame('A &amp; B', $this->post($l, 2)['post_row']['BBGUILD_CHAR_NAME']);
		$this->assertSame('A &amp; B', $this->post($l, 3)['post_row']['BBGUILD_CHAR_NAME']);
	}

	public function test_display_event_can_add_vars()
	{
		$this->extra = ['BBGUILD_CHAR_CLASS_COLOUR' => '#fff'];
		$l = $this->make([2 => $this->char(2, 7)]);
		$this->load($l);
		$pr = $this->post($l, 2)['post_row'];
		$this->extra = [];
		$this->assertSame('#fff', $pr['BBGUILD_CHAR_CLASS_COLOUR']);
		$this->assertSame('avathar.bbguild.main_character_display', $this->fired[0][0]);
		$this->assertSame('viewtopic', $this->fired[0][1]['context']);
	}

	public function test_display_event_fires_once_per_character()
	{
		$l = $this->make([2 => $this->char(2, 7)]);
		$this->load($l);
		$this->post($l, 2);
		$this->post($l, 2);
		$this->assertCount(1, $this->fired);
	}

	public function test_display_event_carries_page_player_ids()
	{
		$l = $this->make([2 => $this->char(2, 7), 3 => $this->char(3, 9)]);
		$this->load($l);
		$this->post($l, 2);
		$ids = $this->fired[0][1]['player_row']['page_player_ids'];
		sort($ids);
		$this->assertSame([7, 9], $ids);
	}

	public function test_profile_page_vars()
	{
		$l = $this->make([2 => $this->char(2, 7)]);
		$this->template->expects($this->once())->method('assign_vars')->with($this->callback(function ($v) {
			return $v['BBGUILD_PROFILE_CHAR_NAME'] === 'Xeenia' && $v['BBGUILD_PROFILE_CHAR_FACTION_ICON'] === '' && $v['S_BBGUILD_PROFILE_CHAR'] === true;
		}));
		$fields = $this->cp_row();
		$e = new \phpbb\event\data(['member' => ['user_id' => 2], 'profile_fields' => $fields]);
		$l->assign_profile_character($e);
		// The plain line stays, rewritten to the effective main.
		$this->assertSame('LINE7', $e['profile_fields']['row']['PROFILE_BBGUILD_MAIN_CHAR_VALUE']);
		$this->assertSame(7, $e['profile_fields']['row']['PROFILE_BBGUILD_MAIN_CHAR_VALUE_RAW']);
		$this->assertSame('Main character', $e['profile_fields']['row']['PROFILE_BBGUILD_MAIN_CHAR_NAME']);
		$this->assertSame('o', $e['profile_fields']['row']['PROFILE_OTHER_VALUE']);
		$this->assertSame('bbguild_main_char', $e['profile_fields']['blockrow'][0]['PROFILE_FIELD_IDENT']);
		$this->assertSame('LINE7', $e['profile_fields']['blockrow'][0]['PROFILE_FIELD_VALUE']);
		$this->assertSame('other', $e['profile_fields']['blockrow'][1]['PROFILE_FIELD_IDENT']);
		$this->assertSame('profile', $this->fired[0][1]['context']);
		$this->assertSame([7], $this->fired[0][1]['player_row']['page_player_ids']);
	}

	public function test_profile_line_added_when_phpbb_left_it_out()
	{
		$l = $this->make([2 => $this->char(2, 7)]);
		$e = new \phpbb\event\data(['member' => ['user_id' => 2], 'profile_fields' => [
			'row' => ['PROFILE_OTHER_VALUE' => 'o'],
			'blockrow' => [['PROFILE_FIELD_IDENT' => 'other']],
		]]);
		$l->assign_profile_character($e);
		$this->assertSame('LINE7', $e['profile_fields']['row']['PROFILE_BBGUILD_MAIN_CHAR_VALUE']);
		$this->assertTrue($e['profile_fields']['row']['S_PROFILE_BBGUILD_MAIN_CHAR']);
		$this->assertCount(2, $e['profile_fields']['blockrow']);
		$this->assertSame('bbguild_main_char', $e['profile_fields']['blockrow'][1]['PROFILE_FIELD_IDENT']);
	}

	public function test_profile_line_added_when_phpbb_had_no_fields()
	{
		$l = $this->make([2 => $this->char(2, 7)]);
		$e = new \phpbb\event\data(['member' => ['user_id' => 2], 'profile_fields' => []]);
		$l->assign_profile_character($e);
		$this->assertSame('LINE7', $e['profile_fields']['row']['PROFILE_BBGUILD_MAIN_CHAR_VALUE']);
		$this->assertCount(1, $e['profile_fields']['blockrow']);
	}

	public function test_profile_line_removed_without_a_character()
	{
		$l = $this->make([]);
		$this->template->expects($this->never())->method('assign_vars');
		$e = new \phpbb\event\data(['member' => ['user_id' => 2], 'profile_fields' => $this->cp_row()]);
		$l->assign_profile_character($e);
		$this->assertSame(['PROFILE_OTHER_VALUE' => 'o'], $e['profile_fields']['row']);
		$this->assertSame([['PROFILE_FIELD_IDENT' => 'other']], $e['profile_fields']['blockrow']);
	}

	public function test_profile_untouched_when_field_invisible()
	{
		$l = $this->make([2 => $this->char(2, 7)], true, false);
		$this->resolver->expects($this->never())->method('resolve');
		$this->template->expects($this->never())->method('assign_vars');
		$fields = $this->cp_row();
		$e = new \phpbb\event\data(['member' => ['user_id' => 2], 'profile_fields' => $fields]);
		$l->assign_profile_character($e);
		$this->assertSame($fields, $e['profile_fields']);
	}

	/*
	 * phpBB-realistic: real resolver, field definition and field type on
	 * a database that answers like phpBB's, and custom field rows built
	 * the way phpbb\profilefields\manager builds them.
	 */

	private function definition(array $extra = []): array
	{
		return array_merge([
			'field_id' => '4', 'field_type' => 'avathar.bbguild.profilefields.type.main_character',
			'field_active' => '1', 'field_show_on_vt' => '1', 'field_hide' => '0', 'field_no_view' => '0',
			'lang_name' => 'Main character', 'lang_explain' => '',
		], $extra);
	}

	/** @var array<string, array[]> pending result rows per query handle */
	private $results = [];
	private $queries = [];

	private function player(int $uid, int $pid, $stored, string $name): array
	{
		return [
			'player_id' => (string) $pid, 'user_id' => (string) $uid, 'game_id' => 'wow', 'player_name' => $name,
			'player_level' => '80', 'player_class_id' => '1', 'player_race_id' => '1', 'player_gender_id' => '0',
			'player_spec_id' => '0', 'player_title' => '', 'player_realm' => 'r', 'player_region' => 'eu',
			'player_armory_url' => '', 'player_portrait_url' => '', 'player_guild_id' => '5',
			'guild_name' => 'G', 'rank_name' => 'Raider', 'class_name' => 'Mage', 'class_image' => 'wow_mage',
			'race_image_male' => 'm', 'race_image_female' => 'f', 'race_name' => 'Elf',
			'faction_id' => '1', 'faction_name' => 'Alliance', 'stored_main' => $stored,
		];
	}

	/**
	 * @param array|false $definition Field definition row, false = field deleted
	 * @param array[]     $players    Rows the resolver query returns
	 * @param array[]     $lookups    player_id => row for single character lookups
	 */
	private function make_world($definition, array $players, array $lookups = []): main_character_listener
	{
		$this->results = [];
		$this->queries = [];
		$db = $this->createMock(\phpbb\db\driver\driver_interface::class);
		$db->method('sql_escape')->willReturnArgument(0);
		$db->method('sql_in_set')->willReturn('1=1');
		$db->method('sql_query')->willReturnCallback(function ($sql) use ($definition, $players, $lookups) {
			$handle = 'q' . count($this->queries);
			$this->queries[] = $sql;
			if (strpos($sql, 'phpbb_profile_fields f') !== false)
			{
				$this->results[$handle] = $definition ? [$definition] : [];
			}
			elseif (strpos($sql, 'stored_main') !== false)
			{
				$this->results[$handle] = $players;
			}
			elseif (preg_match('/WHERE p\.player_id = (\d+)/', $sql, $m))
			{
				$this->results[$handle] = isset($lookups[(int) $m[1]]) ? [$lookups[(int) $m[1]]] : [];
			}
			else
			{
				$this->results[$handle] = [];
			}
			return $handle;
		});
		$db->method('sql_fetchrow')->willReturnCallback(function ($handle) {
			return array_shift($this->results[$handle]) ?: false;
		});

		$config = new \phpbb\config\config(['load_cpf_viewtopic' => 1, 'load_cpf_viewprofile' => 1, 'bbguild_lang' => 'en']);
		$this->auth = $this->createMock(\phpbb\auth\auth::class);
		$this->auth->method('acl_get')->willReturn(true);
		$this->auth->method('acl_gets')->willReturn(false);
		$this->auth->method('acl_getf_global')->willReturn(false);
		$user = $this->createMock(\phpbb\user::class);
		$user->method('get_iso_lang_id')->willReturn(1);
		$user->method('lang')->willReturnArgument(0);
		$user->data = ['user_id' => 1];
		$this->template = $this->createMock(\phpbb\template\template::class);
		$helper = $this->createMock(\phpbb\controller\helper::class);
		$helper->method('route')->willReturnCallback(function ($name, $params) {
			return '/guild/' . $params['guild_id'] . '/player/' . $params['player_id'];
		});
		$this->fired = [];
		$this->dispatcher = $this->createMock(\phpbb\event\dispatcher_interface::class);
		$this->dispatcher->method('trigger_event')->willReturnCallback(function ($name, $vars) {
			$this->fired[] = [$name, $vars];
			return $vars;
		});
		$image = $this->createMock(\avathar\bbguild\model\admin\game_image_resolver::class);
		$image->method('resolve_character_image')->willReturn('/img.png');

		$field = new main_character_field($db, $this->auth, $config, $user, 'phpbb_profile_fields', 'phpbb_profile_lang');
		$resolver = new main_character_resolver($db, 'phpbb_bb_players', 'g', 'rk', 'c', 'r', 'f', 'l', 'phpbb_profile_fields_data', $config, $field);
		$request = $this->createMock(\phpbb\request\request::class);
		$this->type = new type_main_character($request, $this->template, $user, $db, $helper, $this->auth, 'phpbb_bb_players', 'c', 'r', 'l', $config);

		return new main_character_listener($this->auth, $this->template, $helper, $this->dispatcher, $resolver, $image, $field, $this->type);
	}

	/**
	 * What phpbb\profilefields\manager::generate_profile_fields_template_data()
	 * returns for a poster: our field (stored value, '' without a data row)
	 * and one other field.
	 */
	private function phpbb_cp_row($stored): array
	{
		$tpl = ['row' => [], 'blockrow' => []];
		foreach (['bbguild_main_char' => $stored, 'other' => 'o'] as $ident => $raw)
		{
			$value = $ident === 'other' ? 'o' : $this->type->get_profile_value($raw, []);
			if ($value === null)
			{
				continue;
			}
			$up = strtoupper($ident);
			$tpl['row'] += ["PROFILE_{$up}_IDENT" => $ident, "PROFILE_{$up}_VALUE" => $value, "S_PROFILE_{$up}_CONTACT" => false, "S_PROFILE_{$up}" => true];
			$tpl['blockrow'][] = ['PROFILE_FIELD_IDENT' => $ident, 'PROFILE_FIELD_VALUE' => $value, 'S_PROFILE_CONTACT' => false, "S_PROFILE_{$up}" => true];
		}

		return $tpl;
	}

	private function world_post(main_character_listener $l, int $poster, $stored): \phpbb\event\data
	{
		$e = new \phpbb\event\data(['poster_id' => $poster, 'cp_row' => $this->phpbb_cp_row($stored), 'post_row' => ['S_CUSTOM_FIELDS' => true]]);
		$l->assign_post_character($e);

		return $e;
	}

	private function assert_no_plain_line(\phpbb\event\data $e): void
	{
		$this->assertSame(['other'], array_column($e['cp_row']['blockrow'], 'PROFILE_FIELD_IDENT'));
		foreach (array_keys($e['cp_row']['row']) as $key)
		{
			$this->assertStringNotContainsString('BBGUILD_MAIN_CHAR', $key);
		}
	}

	public function test_world_stored_zero_shows_first_claimed()
	{
		$l = $this->make_world($this->definition(), [
			$this->player(2, 9, '0', 'Second'), $this->player(2, 7, '0', 'First'),
		]);
		$l->load_page_characters(new \phpbb\event\data(['user_cache' => [2 => []]]));
		$e = $this->world_post($l, 2, '0');
		$this->assertTrue($e['post_row']['S_BBGUILD_CHAR']);
		$this->assertSame('First', $e['post_row']['BBGUILD_CHAR_NAME']);
		$this->assert_no_plain_line($e);
	}

	public function test_world_foreign_stored_value_shows_own_first_claimed()
	{
		// Poster 3 stored 20, which an admin reassigned to user 4 (not on the page).
		$foreign = $this->player(4, 20, '0', 'Foreign');
		$l = $this->make_world($this->definition(), [
			$this->player(3, 11, '20', 'Own'), $this->player(3, 12, '20', 'OwnToo'),
		], [20 => $foreign]);
		$l->load_page_characters(new \phpbb\event\data(['user_cache' => [3 => []]]));
		$e = $this->world_post($l, 3, '20');
		$this->assertSame('Own', $e['post_row']['BBGUILD_CHAR_NAME']);
		$this->assertSame(11, $e['post_row']['BBGUILD_CHAR_PLAYER_ID']);
		$this->assertStringNotContainsString('Foreign', serialize([$e['post_row'], $e['cp_row']]));
		$this->assert_no_plain_line($e);
	}

	public function test_world_without_profile_data_row_shows_block()
	{
		$l = $this->make_world($this->definition(), [
			$this->player(5, 30, null, 'NoRow'),
		]);
		$l->load_page_characters(new \phpbb\event\data(['user_cache' => [5 => []]]));
		$e = $this->world_post($l, 5, '');
		$this->assertSame('NoRow', $e['post_row']['BBGUILD_CHAR_NAME']);
		$this->assert_no_plain_line($e);
	}

	public function test_world_page_runs_two_queries_whatever_the_post_count()
	{
		$l = $this->make_world($this->definition(), [
			$this->player(2, 7, '7', 'A'), $this->player(3, 11, '20', 'B'),
		], [20 => $this->player(4, 20, '0', 'Foreign')]);
		$l->load_page_characters(new \phpbb\event\data(['user_cache' => [2 => [], 3 => []]]));
		for ($i = 0; $i < 10; $i++)
		{
			$this->world_post($l, 2, '7');
			$this->world_post($l, 3, '20');
		}
		// Field definition + resolver; the field type answers from the primed rows.
		$this->assertCount(2, $this->queries);
	}

	public function test_world_inactive_field_shows_no_block()
	{
		$l = $this->make_world($this->definition(['field_active' => '0']), [
			$this->player(2, 7, '7', 'A'),
		]);
		$l->load_page_characters(new \phpbb\event\data(['user_cache' => [2 => []]]));
		$e = new \phpbb\event\data(['poster_id' => 2, 'cp_row' => [], 'post_row' => ['X' => 1]]);
		$l->assign_post_character($e);
		$this->assertSame(['X' => 1], $e['post_row']);
		$this->assertCount(1, $this->queries);
	}

	public function test_world_field_not_shown_on_viewtopic_shows_no_block()
	{
		$l = $this->make_world($this->definition(['field_show_on_vt' => '0']), [
			$this->player(2, 7, '7', 'A'),
		]);
		$l->load_page_characters(new \phpbb\event\data(['user_cache' => [2 => []]]));
		$e = new \phpbb\event\data(['poster_id' => 2, 'cp_row' => [], 'post_row' => ['X' => 1]]);
		$l->assign_post_character($e);
		$this->assertSame(['X' => 1], $e['post_row']);
		$this->assertCount(1, $this->queries);
	}

	public function test_world_deleted_field_shows_no_block_and_runs_no_resolver_query()
	{
		$l = $this->make_world(false, [$this->player(2, 7, '7', 'A')]);
		$l->load_page_characters(new \phpbb\event\data(['user_cache' => [2 => []]]));
		$e = new \phpbb\event\data(['poster_id' => 2, 'cp_row' => [], 'post_row' => ['X' => 1]]);
		$l->assign_post_character($e);
		$this->assertSame(['X' => 1], $e['post_row']);
		$this->assertCount(1, $this->queries);
	}

	public function test_world_profile_rewrites_foreign_stored_line()
	{
		$l = $this->make_world($this->definition(), [
			$this->player(3, 11, '20', 'Own'),
		], [20 => $this->player(4, 20, '0', 'Foreign')]);
		// On the profile page phpBB builds the fields before the event, unprimed.
		$fields = $this->phpbb_cp_row('20');
		$this->assertStringContainsString('Foreign', $fields['row']['PROFILE_BBGUILD_MAIN_CHAR_VALUE']);
		$e = new \phpbb\event\data(['member' => ['user_id' => 3], 'profile_fields' => $fields]);
		$l->assign_profile_character($e);
		$this->assertStringContainsString('Own', $e['profile_fields']['row']['PROFILE_BBGUILD_MAIN_CHAR_VALUE']);
		$this->assertStringNotContainsString('Foreign', serialize($e['profile_fields']));
		$this->assertSame('Main character', $e['profile_fields']['row']['PROFILE_BBGUILD_MAIN_CHAR_NAME']);
	}
}
