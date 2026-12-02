<?php
/**
 * @package bbGuild Extension
 * @copyright (c) 2026 avathar.be
 * @license GNU General Public License, version 2 (GPL-2.0)
 *
 * Tests for choosing the main character and the change event (#231, #368).
 */

namespace avathar\bbguild\tests\ucp;

use avathar\bbguild\event\main_character_change_listener;
use avathar\bbguild\model\player\main_character_resolver;
use avathar\bbguild\model\player\main_character_service;
use PHPUnit\Framework\TestCase;

class main_character_ucp_test extends TestCase
{
	private $db;
	private $resolver;
	private $manager;
	private $dispatcher;
	private $fired;
	private $rows;
	private $calls = [];

	/**
	 * @param array $effective user_id => player_id the resolver reports
	 * @param int[] $owned     player ids the user owns (queries return a row for these)
	 * @param int   $stored    value in the profile field
	 */
	private function service(array $effective, array $owned, int $stored = 0, int $lowest = 0): main_character_service
	{
		$this->rows = [];
		$this->db = $this->createMock(\phpbb\db\driver\driver_interface::class);
		$this->db->method('sql_query')->willReturnCallback(function ($sql) use ($owned, $stored, $lowest) {
			$this->rows = [];
			if (strpos($sql, 'players') !== false && preg_match('/player_id = (\d+)/', $sql, $m) && in_array((int) $m[1], $owned, true))
			{
				$this->rows = [['player_id' => (int) $m[1]]];
			}
			elseif (strpos($sql, 'MIN(player_id)') !== false)
			{
				$this->rows = [['lowest' => $lowest]];
			}
			return 'res';
		});
		$this->db->method('sql_fetchrow')->willReturnCallback(function () {
			return array_shift($this->rows) ?: false;
		});
		$this->db->method('sql_freeresult');

		$this->resolver = $this->createMock(main_character_resolver::class);
		$this->resolver->method('resolve')->willReturnCallback(function ($ids) use ($effective) {
			$out = [];
			foreach ($ids as $id)
			{
				if (!empty($effective[$id]))
				{
					$out[$id] = ['player_id' => $effective[$id]];
				}
			}
			return $out;
		});
		$this->calls = [];
		$this->manager = $this->createMock(\phpbb\profilefields\manager::class);
		$this->manager->method('update_profile_field_data')->willReturnCallback(function () {
			$this->calls[] = 'write';
		});
		$this->fired = [];
		$this->dispatcher = $this->createMock(\phpbb\event\dispatcher_interface::class);
		$this->dispatcher->method('trigger_event')->willReturnCallback(function ($name, $vars) {
			$this->calls[] = 'event';
			$this->fired[] = [$name, $vars];
			return $vars;
		});

		return new main_character_service($this->db, $this->resolver, $this->manager, $this->dispatcher, 'phpbb_bb_players', 'phpbb_profile_fields_data');
	}

	public function test_set_as_main_writes_field_and_fires_event()
	{
		$s = $this->service([4 => 7], [7, 9]);
		$this->manager->expects($this->once())->method('update_profile_field_data')
			->with(4, ['pf_bbguild_main_char' => 9]);

		$this->assertTrue($s->set_main(4, 9));
		$this->assertCount(1, $this->fired);
		$this->assertSame('avathar.bbguild.main_character_changed', $this->fired[0][0]);
		$this->assertSame(['user_id' => 4, 'old_player_id' => 7, 'new_player_id' => 9], $this->fired[0][1]);
	}

	public function test_set_as_main_with_no_previous_character_reports_old_zero()
	{
		$s = $this->service([], [9]);
		$this->assertTrue($s->set_main(4, 9));
		$this->assertSame(0, $this->fired[0][1]['old_player_id']);
	}

	public function test_set_as_main_rejects_foreign_character()
	{
		$s = $this->service([4 => 7], [7]);
		$this->manager->expects($this->never())->method('update_profile_field_data');

		$this->assertFalse($s->set_main(4, 55));
		$this->assertSame([], $this->fired);
	}

	public function test_set_as_main_refused_when_field_was_deleted()
	{
		$this->service([4 => 7], [7, 9]);
		$field = $this->createMock(\avathar\bbguild\model\player\main_character_field::class);
		$field->method('exists')->willReturn(false);
		$s = new main_character_service($this->db, $this->resolver, $this->manager, $this->dispatcher, 'phpbb_bb_players', 'phpbb_profile_fields_data', $field);
		$this->manager->expects($this->never())->method('update_profile_field_data');

		$this->assertFalse($s->set_main(4, 9));
		$this->assertSame([], $this->fired);
	}

	public function test_set_as_main_on_current_main_fires_nothing()
	{
		$s = $this->service([4 => 7], [7]);
		$this->assertTrue($s->set_main(4, 7));
		$this->assertSame([], $this->fired);
	}

	public function test_module_template_and_handler_enforce_form_key()
	{
		$src = file_get_contents(dirname(__DIR__, 2) . '/ucp/bbguild_module.php');
		$pos = strpos($src, "is_set_post('set_main')");
		$this->assertNotFalse($pos);
		$block = substr($src, $pos, 400);
		$this->assertStringContainsString("check_form_key('avathar/bbguild')", $block);
		$this->assertStringContainsString("'FORM_INVALID'", $block);
		$tpl = file_get_contents(dirname(__DIR__, 2) . '/styles/all/template/ucp_bbguild.html');
		$this->assertStringContainsString('S_FORM_TOKEN', substr($tpl, strpos($tpl, 'name="set_main"') - 400, 450));
	}

	private function listener(main_character_service $s): main_character_change_listener
	{
		$user = $this->createMock(\phpbb\user::class);
		$user->data = ['user_id' => 4];
		return new main_character_change_listener($s, $user);
	}

	public function test_profile_form_change_fires_event()
	{
		$l = $this->listener($this->service([4 => 7], [7, 9], 7, 7));
		$this->manager->expects($this->once())->method('update_profile_field_data')->with(4, ['pf_bbguild_main_char' => 9]);
		$l->profile_saved(new \phpbb\event\data(['cp_data' => ['pf_bbguild_main_char' => 9]]));

		$this->assertCount(1, $this->fired);
		$this->assertSame(['user_id' => 4, 'old_player_id' => 7, 'new_player_id' => 9], $this->fired[0][1]);
	}

	public function test_unchanged_profile_form_fires_nothing()
	{
		$l = $this->listener($this->service([4 => 7], [7], 7));
		$l->profile_saved(new \phpbb\event\data(['cp_data' => ['pf_bbguild_main_char' => 7]]));
		$this->assertSame([], $this->fired);
	}

	public function test_profile_form_without_field_fires_nothing()
	{
		$l = $this->listener($this->service([4 => 7], [7], 7));
		$l->profile_saved(new \phpbb\event\data(['cp_data' => ['pf_other' => 1]]));
		$this->assertSame([], $this->fired);
	}

	public function test_profile_form_stored_zero_but_effective_same_fires_nothing()
	{
		// Nothing stored, lowest claimed (7) is effective; submitting 7 changes nothing visible.
		$l = $this->listener($this->service([4 => 7], [7], 0));
		$l->profile_saved(new \phpbb\event\data(['cp_data' => ['pf_bbguild_main_char' => 7]]));
		$this->assertSame([], $this->fired);
	}

	public function test_cleared_field_with_lowest_as_effective_fires_nothing()
	{
		$l = $this->listener($this->service([4 => 7], [7, 9], 7, 7));
		$l->profile_saved(new \phpbb\event\data(['cp_data' => ['pf_bbguild_main_char' => 0]]));
		$this->assertSame([], $this->fired);
	}

	public function test_cleared_field_falls_back_to_lowest_claimed()
	{
		$l = $this->listener($this->service([4 => 9], [7, 9], 9, 7));
		$l->profile_saved(new \phpbb\event\data(['cp_data' => ['pf_bbguild_main_char' => 0]]));
		$this->assertCount(1, $this->fired);
		$this->assertSame(['user_id' => 4, 'old_player_id' => 9, 'new_player_id' => 7], $this->fired[0][1]);
	}

	public function test_unowned_submitted_value_resolves_to_lowest()
	{
		$l = $this->listener($this->service([4 => 9], [7, 9], 9, 7));
		$l->profile_saved(new \phpbb\event\data(['cp_data' => ['pf_bbguild_main_char' => 55]]));
		$this->assertSame(7, $this->fired[0][1]['new_player_id']);
	}

	public function test_value_is_stored_before_the_event_is_dispatched()
	{
		$l = $this->listener($this->service([4 => 7], [7, 9], 7, 7));
		$l->profile_saved(new \phpbb\event\data(['cp_data' => ['pf_bbguild_main_char' => 9]]));
		$this->assertSame(['write', 'event'], $this->calls);
	}

	public function test_acp_user_edit_fires_for_the_edited_user()
	{
		$l = $this->listener($this->service([12 => 7], [7, 9], 7, 7));
		$this->manager->expects($this->once())->method('update_profile_field_data')->with(12, ['pf_bbguild_main_char' => 9]);
		$l->acp_profile_saved(new \phpbb\event\data(['cp_data' => ['pf_bbguild_main_char' => 9], 'user_id' => 12]));
		$this->assertSame(['user_id' => 12, 'old_player_id' => 7, 'new_player_id' => 9], $this->fired[0][1]);
	}
}
