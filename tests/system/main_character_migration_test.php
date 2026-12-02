<?php
/**
 * @package bbGuild Extension
 * @copyright (c) 2026 avathar.be
 * @license GNU General Public License, version 2 (GPL-2.0)
 *
 * Checks the declared definition of the "Main character" profile field
 * migration (the install itself is exercised by the functional CI job).
 */

namespace avathar\bbguild\tests\system;

use avathar\bbguild\migrations\v220\release_2_2_0_main_character;
use PHPUnit\Framework\TestCase;

class main_character_migration_test extends TestCase
{
	private function prop($name)
	{
		$ref = new \ReflectionClass(release_2_2_0_main_character::class);
		$p = $ref->getProperty($name);
		$p->setAccessible(true);
		return $p->getValue($ref->newInstanceWithoutConstructor());
	}

	public function test_profilefield_definition()
	{
		$data = $this->prop('profilefield_data');

		$this->assertSame('bbguild_main_char', $this->prop('profilefield_name'));
		$this->assertSame(['UINT', 0], $this->prop('profilefield_database_type'));
		$this->assertSame('bbguild_main_char', $data['field_ident']);
		$this->assertSame('avathar.bbguild.profilefields.type.main_character', $data['field_type']);
		$this->assertSame(1, $data['field_show_on_vt']);
		$this->assertSame(1, $data['field_show_profile']);
		$this->assertSame(0, $data['field_show_on_ml']);
		$this->assertSame(0, $data['field_show_on_reg']);
		// PMs would show the stored value, not the effective main character.
		$this->assertSame(0, $data['field_show_on_pm']);
		$this->assertSame(0, $data['field_hide']);
		$this->assertSame(0, $data['field_no_view']);
		$this->assertSame(1, $data['field_active']);
		$this->assertSame(['\avathar\bbguild\migrations\v210\release_2_1_0'], release_2_2_0_main_character::depends_on());
	}

	public function test_no_legacy_user_column_conversion()
	{
		$m = (new \ReflectionClass(release_2_2_0_main_character::class))->newInstanceWithoutConstructor();
		$steps = array_map(function ($s) { return $s[1][0][1]; }, $m->update_data());
		$this->assertSame(['create_custom_field', 'set_field_label'], $steps);
	}
}
