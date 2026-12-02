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

	private function char(int $uid, int $pid, array $extra = []): array
	{
		return array_merge([
			'player_id' => $pid, 'user_id' => $uid, 'game_id' => 'wow', 'player_name' => 'Xeenia',
			'player_level' => 80, 'player_guild_id' => 5, 'guild_name' => 'G', 'class_name' => 'Mage',
			'class_image' => 'wow_mage.png', 'race_name' => 'Elf', 'race_image' => 'wow_elf.png', 'faction_id' => 2,
		], $extra);
	}

	private function make(array $resolved, bool $can_view = true): main_character_listener
	{
		$this->resolver = $this->createMock(\avathar\bbguild\model\player\main_character_resolver::class);
		$this->resolver->method('resolve')->willReturn($resolved);
		$this->auth = $this->createMock(\phpbb\auth\auth::class);
		$this->auth->method('acl_get')->willReturn($can_view);
		$this->template = $this->createMock(\phpbb\template\template::class);
		$helper = $this->createMock(\phpbb\controller\helper::class);
		$helper->method('route')->willReturn('/guild/5/player/7');
		$this->fired = [];
		$this->dispatcher = $this->createMock(\phpbb\event\dispatcher_interface::class);
		$this->dispatcher->method('trigger_event')->willReturnCallback(function ($name, $vars) {
			$this->fired[] = [$name, $vars];
			$vars['tpl_ary'] = array_merge($vars['tpl_ary'], $this->extra);
			return $vars;
		});
		$this->image = $this->createMock(\avathar\bbguild\model\admin\game_image_resolver::class);
		$this->image->method('resolve_character_image')->willReturnCallback(function ($g, $dir, $file) {
			return $file === '' ? '/fallback_' . $dir . '.png' : '/img/' . $dir . '/' . $file;
		});

		return new main_character_listener($this->auth, $this->template, $helper, $this->dispatcher, $this->resolver, $this->image);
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

	public function test_hidden_field_shows_nothing()
	{
		$l = $this->make([2 => $this->char(2, 7)]);
		$this->load($l);
		$e = $this->post($l, 2, false);
		$this->assertArrayNotHasKey('S_BBGUILD_CHAR', $e['post_row']);
		$this->assertCount(2, $e['cp_row']['blockrow']);
	}

	public function test_poster_without_character_untouched()
	{
		$l = $this->make([2 => $this->char(2, 7)]);
		$this->load($l);
		$e = $this->post($l, 3);
		$this->assertSame(['A' => 1], $e['post_row']);
		$this->assertCount(2, $e['cp_row']['blockrow']);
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

	public function test_unknown_class_and_level_zero()
	{
		$l = $this->make([2 => $this->char(2, 7, ['player_class_id' => 0, 'player_level' => 0, 'class_image' => null])]);
		$this->load($l);
		$pr = $this->post($l, 2)['post_row'];
		$this->assertSame('/fallback_class_images.png', $pr['BBGUILD_CHAR_CLASS_ICON']);
		$this->assertSame(0, $pr['BBGUILD_CHAR_LEVEL']);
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
			return $v['BBGUILD_PROFILE_CHAR_NAME'] === 'Xeenia' && $v['S_BBGUILD_PROFILE_CHAR'] === true;
		}));
		$fields = $this->cp_row();
		$e = new \phpbb\event\data(['member' => ['user_id' => 2], 'profile_fields' => $fields]);
		$l->assign_profile_character($e);
		$this->assertSame($fields, $e['profile_fields']);
		$this->assertSame('profile', $this->fired[0][1]['context']);
		$this->assertSame([7], $this->fired[0][1]['player_row']['page_player_ids']);
	}
}
