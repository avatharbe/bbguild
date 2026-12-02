<?php
/**
 * @package bbGuild Extension
 * @copyright (c) 2026 avathar.be
 * @license GNU General Public License, version 2 (GPL-2.0)
 *
 * Shared game image lookup with the #389 fallback chain.
 */

namespace avathar\bbguild\model\admin;

use avathar\bbguild\model\games\game_registry;
use phpbb\path_helper;

/**
 * Resolves class/race icon URLs for a game, falling back from the
 * preferred asset to a detail icon to the game's <prefix>_unknown icon.
 * Shared by the roster portal module and the main character listener.
 */
class game_image_resolver
{
	/** @var path_helper */
	protected $path_helper;

	/** @var game_registry */
	protected $game_registry;

	public function __construct(path_helper $path_helper, game_registry $game_registry)
	{
		$this->path_helper = $path_helper;
		$this->game_registry = $game_registry;
	}


	/**
	 * Ordered candidate paths for a class's roster image, relative to a
	 * game's images/ directory.
	 *
	 * The grid's preferred asset is the large roster_classes/ artwork, but
	 * the smaller class_images/ detail icon is a better fallback than a
	 * broken image, and a game's <prefix>_unknown icon is better than
	 * nothing at all. Plugins name every asset <game>_<thing>, so the
	 * prefix of the class's own imagename identifies its unknown icon.
	 *
	 * @param string $imagename Class imagename as stored in the DB
	 * @return list<string> Candidate paths, best first; empty if unusable
	 */
	public function class_image_candidates(string $imagename): array
	{
		// DB-sourced value used in a path: keep the basename only.
		$name = basename(trim($imagename));

		if ($name === '' || $name === '.' || $name === '..')
		{
			return [];
		}

		$candidates = [
			'roster_classes/' . $name . '.png',
			'class_images/' . $name . '.png',
		];

		$pos = strpos($name, '_');

		if ($pos !== false && $pos > 0)
		{
			$prefix = substr($name, 0, $pos);
			$candidates[] = 'roster_classes/' . $prefix . '_unknown.png';
			$candidates[] = 'class_images/' . $prefix . '_unknown.png';
		}

		return $candidates;
	}

	/**
	 * Ordered candidate paths for a character's own class/race image.
	 *
	 * Unlike class_image_candidates() the DB already stores a filename with
	 * its extension here, and there is no second directory to fall back to
	 * — so the only fallback is the game's unknown icon in the same
	 * directory, which still beats a broken image.
	 *
	 * @param string $dir      Image directory, e.g. class_images
	 * @param string $filename Filename as stored in the DB, with extension
	 * @return list<string> Candidate paths, best first; empty if unusable
	 */
	public function character_image_candidates(string $dir, string $filename): array
	{
		$name = basename(trim($filename));

		if ($name === '' || $name === '.' || $name === '..')
		{
			return [];
		}

		$candidates = [$dir . '/' . $name];

		$pos = strpos($name, '_');

		if ($pos !== false && $pos > 0)
		{
			$candidates[] = $dir . '/' . substr($name, 0, $pos) . '_unknown.png';
		}

		return $candidates;
	}

	/**
	 * First candidate that exists on disk, as a web URL.
	 *
	 * $ext_path_images is a web path, so it is re-anchored at its ext/
	 * segment to test the file on disk — same approach as
	 * the roster portrait fallback.
	 *
	 * @param string       $ext_path_images Web path to a game's images/
	 * @param list<string> $rel_candidates  Paths relative to that directory
	 * @return string Web URL of the first existing file, or ''
	 */
	public function resolve_game_image(string $ext_path_images, array $rel_candidates): string
	{
		$pos = strpos($ext_path_images, 'ext/');

		if ($pos === false)
		{
			return '';
		}

		global $phpbb_root_path;
		$fs_base = $phpbb_root_path . substr($ext_path_images, $pos);

		foreach ($rel_candidates as $candidate)
		{
			if (file_exists($fs_base . $candidate))
			{
				return $ext_path_images . $candidate;
			}
		}

		return '';
	}

	public function get_game_images_path(string $game_id): string
	{
		$web_root = $this->path_helper->get_web_root_path();
		$provider = $this->game_registry->get($game_id);
		if ($provider !== null)
		{
			$path = $provider->get_images_path();
			$pos = strpos($path, 'ext/');
			if ($pos !== false)
			{
				return $web_root . substr($path, $pos);
			}
		}
		return $web_root . 'ext/avathar/bbguild/images/';
	}

	/**
	 * Web URL of a character's class/race icon for a game, with the
	 * unknown-icon fallback; '' when nothing exists on disk.
	 *
	 * @param string $game_id  Game id
	 * @param string $dir      Image directory, e.g. class_images
	 * @param string $filename Filename as stored in the DB, with extension
	 * @return string
	 */
	public function resolve_character_image(string $game_id, string $dir, string $filename): string
	{
		return $this->resolve_game_image(
			$this->get_game_images_path($game_id),
			$this->character_image_candidates($dir, $filename)
		);
	}
}
