<?php
/**
 * @package bbGuild Extension
 * @copyright (c) 2026 avathar.be
 * @license GNU General Public License, version 2 (GPL-2.0)
 *
 * Static checks of the main character templates (#231, #368).
 */

namespace avathar\bbguild\tests\template;

use PHPUnit\Framework\TestCase;

class main_character_templates_test extends TestCase
{
	private function root(): string
	{
		return dirname(__DIR__, 2) . '/styles/';
	}

	/** @return string[] relative paths of the templates under test */
	private function templates(): array
	{
		return [
			'all/template/event/viewtopic_body_avatar_before.html',
			'all/template/event/viewtopic_body_post_author_after.html',
			'all/template/event/memberlist_view_content_prepend.html',
			'all/template/event/viewtopic_body_avatar_after.html',
			'pbwow3/template/event/viewtopic_body_avatar_after.html',
			'pbwow3/template/event/viewtopic_body_avatar_before.html',
			'pbwow3/template/event/viewtopic_body_post_author_after.html',
		];
	}

	private function read(string $rel): string
	{
		$this->assertFileExists($this->root() . $rel);
		return file_get_contents($this->root() . $rel);
	}

	public function test_stylesheets_exist_and_are_included(): void
	{
		$this->assertFileExists($this->root() . 'all/theme/main_character.css');
		$this->assertFileExists($this->root() . 'pbwow3/theme/bbguild_main_character.css');
		$this->assertStringContainsString('main_character.css', $this->read('all/template/event/overall_header_head_append.html'));
		$this->assertStringContainsString('bbguild_main_character.css', $this->read('pbwow3/template/event/overall_header_head_append.html'));
		$this->assertStringContainsString('bbguild.css', $this->read('pbwow3/template/event/overall_header_head_append.html'));
	}

	public function test_every_template_is_wrapped_in_the_character_flag(): void
	{
		foreach ($this->templates() as $rel)
		{
			$src = trim($this->read($rel));
			$flag = strpos($rel, 'memberlist') !== false ? 'S_BBGUILD_PROFILE_CHAR' : 'postrow.S_BBGUILD_CHAR';
			$this->assertMatchesRegularExpression('/^\{% if ' . preg_quote($flag, '/') . '\b/', $src, $rel);
			$this->assertMatchesRegularExpression('/\{% endif %\}$/', $src, $rel);
			$this->assertStringNotContainsString('bbguild-faction-', $src, $rel);
		}
	}

	public function test_no_template_touches_pbwow_avatars(): void
	{
		foreach ($this->templates() as $rel)
		{
			$this->assertStringNotContainsString('S_PBWOW_AVATARS', $this->read($rel), $rel);
		}
	}

	public function test_card_trigger_only_inside_card_flag(): void
	{
		foreach ($this->templates() as $rel)
		{
			$src = $this->read($rel);
			$n = preg_match_all('/data-bbguild-card/', $src);
			$guarded = preg_match_all('/\{% if (?:postrow\.)?S_BBGUILD_(?:PROFILE_)?CHAR_CARD %\} data-bbguild-card="/', $src);
			$this->assertSame($n, $guarded, $rel);
		}
	}

	public function test_attribute_values_are_safe(): void
	{
		foreach ($this->templates() as $rel)
		{
			$src = $this->read($rel);
			preg_match_all('/\s[\w-]+="([^"]*\{\{[^"]*)"/', $src, $m);
			foreach ($m[1] as $value)
			{
				preg_match_all('/\{\{\s*([^}]*?)\s*\}\}/', $value, $vars);
				foreach ($vars[1] as $expr)
				{
					$safe = strpos($expr, "|e('html_attr')") !== false
						|| preg_match('/(^|\.)U_[A-Z_]+$/', $expr)
						|| preg_match('/_ID$/', $expr);
					$this->assertTrue((bool) $safe, "$rel: unsafe attribute value {{ $expr }}");
				}
			}
		}
	}

	public function test_links_only_when_url_is_set(): void
	{
		foreach (['all/template/event/viewtopic_body_post_author_after.html', 'all/template/event/memberlist_view_content_prepend.html', 'pbwow3/template/event/viewtopic_body_post_author_after.html'] as $rel)
		{
			$src = $this->read($rel);
			$this->assertMatchesRegularExpression('/\{% if (?:postrow\.)?U_BBGUILD_(?:PROFILE_)?CHAR %\}<a href=/', $src, $rel);
		}
	}

	public function test_pbwow3_icons_frame_only_for_characters(): void
	{
		$src = $this->read('pbwow3/template/event/viewtopic_body_avatar_before.html');
		foreach (['icons-frame', 'game-icon-a', 'game-icon-b', 'game-icon-c'] as $cls)
		{
			$this->assertStringContainsString($cls, $src);
		}
		$this->assertLessThan(strpos($src, 'icons-frame'), strpos($src, '{% if postrow.S_BBGUILD_CHAR %}'));
	}

	public function test_faction_icon_slot_only_when_url_is_set(): void
	{
		$src = $this->read('pbwow3/template/event/viewtopic_body_avatar_before.html');
		$this->assertMatchesRegularExpression('/\{% if postrow\.BBGUILD_CHAR_FACTION_ICON %\}<div class="game-icon-c">.*?<\/div>\{% endif %\}/s', $src);
		$this->assertSame(1, substr_count($src, 'game-icon-c'));
	}

	public function test_css_has_no_unscoped_postprofile_dt_rule(): void
	{
		foreach (['all/theme/main_character.css', 'pbwow3/theme/bbguild_main_character.css'] as $rel)
		{
			$this->assertDoesNotMatchRegularExpression('/\.postprofile\s+dt\s*\{/', file_get_contents($this->root() . $rel), $rel);
		}
	}

	public function test_avatar_wrapper_is_opened_and_closed_under_the_same_flag(): void
	{
		foreach (['all', 'pbwow3'] as $style)
		{
			$before = $this->read($style . '/template/event/viewtopic_body_avatar_before.html');
			$after = trim($this->read($style . '/template/event/viewtopic_body_avatar_after.html'));
			$this->assertStringContainsString('<span class="bbguild-avatar-wrap">', $before);
			$this->assertSame('{% if postrow.S_BBGUILD_CHAR %}</span>{% endif %}', $after);
		}
	}
}
