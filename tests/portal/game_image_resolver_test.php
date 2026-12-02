<?php
/**
 * @package bbGuild Extension
 * @copyright (c) 2026 avathar.be
 * @license GNU General Public License, version 2 (GPL-2.0)
 *
 * Tests for the shared game image resolver (#389 fallback chain).
 */

namespace avathar\bbguild\tests\portal;

use avathar\bbguild\model\admin\game_image_resolver;
use PHPUnit\Framework\TestCase;

class game_image_resolver_test extends TestCase
{
	private const IMAGES = './ext/avathar/bbguild/images/';

	private function make(?object $provider = null): game_image_resolver
	{
		global $phpbb_root_path;
		$phpbb_root_path = dirname(__DIR__, 5) . '/';
		$path_helper = $this->getMockBuilder(\phpbb\path_helper::class)->disableOriginalConstructor()->getMock();
		$path_helper->method('get_web_root_path')->willReturn('./');
		$registry = $this->getMockBuilder(\avathar\bbguild\model\games\game_registry::class)->disableOriginalConstructor()->getMock();
		$registry->method('get')->willReturn($provider);

		return new game_image_resolver($path_helper, $registry);
	}

	public function test_class_candidates_order_and_traversal()
	{
		$r = $this->make();
		$this->assertSame(
			['roster_classes/gw2_thief.png', 'class_images/gw2_thief.png', 'roster_classes/gw2_unknown.png', 'class_images/gw2_unknown.png'],
			$r->class_image_candidates('gw2_thief')
		);
		$this->assertSame(['roster_classes/passwd.png', 'class_images/passwd.png'], $r->class_image_candidates('../../../etc/passwd'));
		$this->assertSame([], $r->class_image_candidates(''));
	}

	public function test_character_candidates_fall_back_to_unknown_in_same_dir()
	{
		$r = $this->make();
		$this->assertSame(['race_images/ffxiv_viera.png', 'race_images/ffxiv_unknown.png'], $r->character_image_candidates('race_images', 'ffxiv_viera.png'));
		$this->assertSame([], $r->character_image_candidates('race_images', '..'));
	}

	public function test_resolve_game_image_picks_first_existing_file()
	{
		$r = $this->make();
		$this->assertSame(self::IMAGES . 'class_images/custom_unknown.png', $r->resolve_game_image(self::IMAGES, ['class_images/nope.png', 'class_images/custom_unknown.png']));
		$this->assertSame('', $r->resolve_game_image(self::IMAGES, ['class_images/nope.png']));
		$this->assertSame('', $r->resolve_game_image('/no/ext/segment/', ['x.png']));
	}

	public function test_images_path_defaults_to_core_without_provider()
	{
		$this->assertSame('./ext/avathar/bbguild/images/', $this->make()->get_game_images_path('wow'));
	}

	public function test_images_path_uses_provider_path()
	{
		$provider = $this->getMockBuilder(\avathar\bbguild\model\games\game_provider_interface::class)->getMock();
		$provider->method('get_images_path')->willReturn('/var/www/ext/avathar/bbguildwow/images/');
		$this->assertSame('./ext/avathar/bbguildwow/images/', $this->make($provider)->get_game_images_path('wow'));
	}

	public function test_resolve_character_image_falls_back_to_unknown_icon()
	{
		$this->assertSame(
			self::IMAGES . 'class_images/custom_unknown.png',
			$this->make()->resolve_character_image('custom', 'class_images', 'custom_nosuch.png')
		);
		$this->assertSame('', $this->make()->resolve_character_image('custom', 'class_images', ''));
	}
}
