<?php
/**
 * @package bbGuild Extension
 * @copyright (c) 2026 avathar.be
 * @license GNU General Public License, version 2 (GPL-2.0)
 *
 * The "Main character" profile fields follow the extension's state:
 * deactivated on disable, re-activated on enable, removed on purge.
 */

namespace avathar\bbguild\tests\system;

use PHPUnit\Framework\TestCase;

class ext_profilefields_test extends TestCase
{
	const TYPE = 'avathar.bbguild.profilefields.type.main_character';

	private $manager;
	private $ext_manager;
	private $migrator;
	private $calls = [];

	private function ext(bool $migrations_finished = true): \avathar\bbguild\ext
	{
		$this->calls = [];
		$this->manager = $this->createMock(\phpbb\profilefields\manager::class);
		foreach (['disable_profilefields', 'enable_profilefields', 'purge_profilefields'] as $method)
		{
			$this->manager->method($method)->willReturnCallback(function ($type) use ($method) {
				$this->calls[] = [$method, $type];
			});
		}
		$this->ext_manager = $this->getMockBuilder(\phpbb\extension\manager::class)->disableOriginalConstructor()->getMock();
		$this->ext_manager->method('is_enabled')->willReturn(false);

		$container = $this->createMock(\Symfony\Component\DependencyInjection\ContainerInterface::class);
		$container->method('get')->willReturnCallback(function ($id) {
			return [
				'profilefields.manager'	=> $this->manager,
				'ext.manager'			=> $this->ext_manager,
			][$id] ?? null;
		});

		$finder = $this->getMockBuilder(\phpbb\finder::class)->disableOriginalConstructor()->getMock();
		$finder->method('extension_directory')->willReturnSelf();
		$finder->method('find_from_extension')->willReturn([]);
		$finder->method('get_classes_from_files')->willReturn([]);

		$this->migrator = $this->getMockBuilder(\phpbb\db\migrator::class)->disableOriginalConstructor()->getMock();
		$this->migrator->method('get_migrations')->willReturn([]);
		$this->migrator->method('finished')->willReturn($migrations_finished);
		$this->migrator->method('migration_state')->willReturn(false);

		return new \avathar\bbguild\ext($container, $finder, $this->migrator, 'avathar/bbguild', '');
	}

	/**
	 * Run a step method until it returns false, like the extension manager.
	 */
	private function run_steps(\avathar\bbguild\ext $ext, string $method): int
	{
		$state = false;
		$steps = 0;
		do
		{
			$state = $ext->$method($state);
			$steps++;
		}
		while ($state !== false && $steps < 20);

		return $steps;
	}

	public function test_disable_deactivates_the_fields_after_the_children()
	{
		$ext = $this->ext();
		$this->assertSame('children_disabled', $ext->disable_step(false));
		$this->assertSame([], $this->calls);
		$this->assertSame('profilefields_disabled', $ext->disable_step('children_disabled'));
		$this->assertSame([['disable_profilefields', self::TYPE]], $this->calls);
		$this->assertFalse($ext->disable_step('profilefields_disabled'));
	}

	public function test_enable_reactivates_the_fields_after_the_migrations()
	{
		$ext = $this->ext();
		$this->run_steps($ext, 'enable_step');
		$this->assertSame([['enable_profilefields', self::TYPE]], $this->calls);
	}

	public function test_enable_waits_for_unfinished_migrations()
	{
		$ext = $this->ext(false);
		$this->assertTrue($ext->enable_step(false));
		$this->assertSame([], $this->calls);
	}

	public function test_purge_removes_the_fields_first()
	{
		$ext = $this->ext();
		$this->assertSame('profilefields_purged', $ext->purge_step(false));
		$this->assertSame([['purge_profilefields', self::TYPE]], $this->calls);
		$this->assertFalse($ext->purge_step('profilefields_purged'));
		$this->assertCount(1, $this->calls);
	}
}
