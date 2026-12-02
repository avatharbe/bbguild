<?php
/**
 * @package bbGuild Extension
 * @copyright (c) 2026 avathar.be
 * @license GNU General Public License, version 2 (GPL-2.0)
 *
 * Tests for the main character resolver (#231, #368).
 */

namespace avathar\bbguild\tests\player;

use avathar\bbguild\model\player\main_character_resolver;
use PHPUnit\Framework\TestCase;

class main_character_resolver_test extends TestCase
{
	private $queries = 0;

	private function row(int $uid, int $pid, int $stored = 0, array $extra = []): array
	{
		return array_merge([
			'player_id' => $pid, 'user_id' => $uid, 'game_id' => 'wow', 'player_name' => 'P' . $pid,
			'player_level' => 80, 'player_class_id' => 1, 'player_race_id' => 1, 'player_gender_id' => 0,
			'player_spec_id' => 0, 'player_title' => '', 'player_realm' => 'r', 'player_region' => 'eu',
			'player_armory_url' => '', 'player_portrait_url' => '', 'player_guild_id' => 1,
			'guild_name' => 'G', 'rank_name' => 'Raider', 'class_name' => 'Warrior', 'class_image' => 'w',
			'race_image_male' => 'm', 'race_image_female' => 'f', 'race_name' => 'Human',
			'faction_id' => 1, 'faction_name' => 'Alliance', 'stored_main' => $stored,
		], $extra);
	}

	private function make(array $rows): main_character_resolver
	{
		$this->queries = 0;
		$db = $this->createMock(\phpbb\db\driver\driver_interface::class);
		$db->method('sql_query')->willReturnCallback(function () {
			$this->queries++;
			return true;
		});
		$db->method('sql_in_set')->willReturn('1=1');
		$db->method('sql_escape')->willReturnArgument(0);
		$db->method('sql_fetchrow')->willReturnOnConsecutiveCalls(...array_merge($rows, [false]));
		$config = new \phpbb\config\config(['bbguild_lang' => 'en']);

		return new main_character_resolver($db, 'p', 'g', 'rk', 'c', 'r', 'f', 'l', 'pf', $config);
	}

	public function test_empty_input_runs_no_query()
	{
		$r = $this->make([]);
		$this->assertSame([], $r->resolve([]));
		$this->assertSame(0, $this->queries);
	}

	public function test_uses_stored_choice_when_owned()
	{
		$r = $this->make([$this->row(2, 7, 9), $this->row(2, 9, 9)]);
		$this->assertSame(9, $r->resolve([2])[2]['player_id']);
	}

	public function test_falls_back_to_lowest_claimed_when_stored_not_owned()
	{
		$r = $this->make([$this->row(2, 7, 5), $this->row(2, 9, 5)]);
		$this->assertSame(7, $r->resolve([2])[2]['player_id']);
	}

	public function test_falls_back_when_nothing_stored()
	{
		$r = $this->make([$this->row(2, 9, 0), $this->row(2, 7, 0)]);
		$this->assertSame(7, $r->resolve([2])[2]['player_id']);
	}

	public function test_user_without_characters_is_absent()
	{
		$r = $this->make([$this->row(2, 7)]);
		$this->assertArrayNotHasKey(3, $r->resolve([2, 3]));
	}

	public function test_one_query_for_many_users()
	{
		$r = $this->make([$this->row(1, 1)]);
		$r->resolve(range(1, 25));
		$this->assertSame(1, $this->queries);
	}

	public function test_missing_guild_keeps_character()
	{
		$r = $this->make([$this->row(2, 7, 0, ['guild_name' => null, 'rank_name' => null])]);
		$res = $r->resolve([2]);
		$this->assertArrayHasKey(2, $res);
		$this->assertNull($res[2]['guild_name']);
	}

	public function test_female_race_image()
	{
		$r = $this->make([$this->row(2, 7, 0, ['player_gender_id' => 1, 'race_image_female' => 'wow_pandaren_female'])]);
		$this->assertSame('wow_pandaren_female', $r->resolve([2])[2]['race_image']);
	}
}
