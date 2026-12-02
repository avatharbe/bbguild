<?php
/**
 * @package bbGuild Extension
 * @copyright (c) 2026 avathar.be
 * @license GNU General Public License, version 2 (GPL-2.0)
 *
 * Shows a member's main character next to their posts and on their
 * profile (#231, #368).
 */

namespace avathar\bbguild\event;

use avathar\bbguild\model\admin\game_image_resolver;
use avathar\bbguild\model\player\main_character_resolver;
use phpbb\auth\auth;
use phpbb\controller\helper;
use phpbb\event\dispatcher_interface;
use phpbb\template\template;
use Symfony\Component\EventDispatcher\EventSubscriberInterface;

class main_character_listener implements EventSubscriberInterface
{
	/** Ident of the custom profile field (see Task 1/2) */
	const FIELD_IDENT = 'bbguild_main_char';

	/** Prefix of the template vars phpBB generates for that field */
	const FIELD_VAR_PREFIX = 'PROFILE_BBGUILD_MAIN_CHAR_';

	/** @var auth */
	protected $auth;

	/** @var template */
	protected $template;

	/** @var helper */
	protected $helper;

	/** @var dispatcher_interface */
	protected $dispatcher;

	/** @var main_character_resolver */
	protected $resolver;

	/** @var game_image_resolver */
	protected $image_resolver;

	/** @var array<int, array> user_id => player row, for the current page */
	protected $characters = [];

	/** @var array<int, array> user_id => template vars (event fired once each) */
	protected $tpl_cache = [];

	/** @var int[] */
	protected $page_player_ids = [];

	public function __construct(
		auth $auth,
		template $template,
		helper $helper,
		dispatcher_interface $dispatcher,
		main_character_resolver $resolver,
		game_image_resolver $image_resolver
	)
	{
		$this->auth = $auth;
		$this->template = $template;
		$this->helper = $helper;
		$this->dispatcher = $dispatcher;
		$this->resolver = $resolver;
		$this->image_resolver = $image_resolver;
	}

	public static function getSubscribedEvents()
	{
		return [
			'core.viewtopic_modify_post_data'	=> 'load_page_characters',
			'core.viewtopic_modify_post_row'	=> 'assign_post_character',
			'core.memberlist_view_profile'		=> 'assign_profile_character',
		];
	}

	/**
	 * Resolve every poster's main character with one query.
	 */
	public function load_page_characters($event)
	{
		$this->characters = $this->resolver->resolve(array_map('intval', array_keys($event['user_cache'])));
		$this->tpl_cache = [];
		$this->page_player_ids = array_values(array_map(function ($row) {
			return (int) $row['player_id'];
		}, $this->characters));
	}

	public function assign_post_character($event)
	{
		$poster_id = (int) $event['poster_id'];
		$cp_row = $event['cp_row'];

		// Field not visible in this context, or poster has no character.
		if (!isset($this->characters[$poster_id]) || !isset($cp_row['row'][self::FIELD_VAR_PREFIX . 'VALUE']))
		{
			return;
		}

		if (!isset($this->tpl_cache[$poster_id]))
		{
			$this->tpl_cache[$poster_id] = $this->build_vars($this->characters[$poster_id], $this->page_player_ids, 'viewtopic');
		}

		$post_row = array_merge($event['post_row'], $this->tpl_cache[$poster_id]);

		// The character block replaces the plain field line.
		if (!empty($cp_row['blockrow']))
		{
			$cp_row['blockrow'] = array_values(array_filter($cp_row['blockrow'], function ($field) {
				return !isset($field['PROFILE_FIELD_IDENT']) || $field['PROFILE_FIELD_IDENT'] !== self::FIELD_IDENT;
			}));
		}

		foreach (array_keys($cp_row['row']) as $key)
		{
			if (strpos($key, self::FIELD_VAR_PREFIX) === 0)
			{
				unset($cp_row['row'][$key]);
			}
		}

		$event['cp_row'] = $cp_row;
		$event['post_row'] = $post_row;
	}

	public function assign_profile_character($event)
	{
		$member = $event['member'];
		$profile_fields = $event['profile_fields'];
		$user_id = (int) ($member['user_id'] ?? 0);

		if (!$user_id || !isset($profile_fields['row'][self::FIELD_VAR_PREFIX . 'VALUE']))
		{
			return;
		}

		$characters = $this->resolver->resolve([$user_id]);

		if (!isset($characters[$user_id]))
		{
			return;
		}

		$vars = $this->build_vars($characters[$user_id], [(int) $characters[$user_id]['player_id']], 'profile');
		$out = [];

		foreach ($vars as $key => $value)
		{
			$out[str_replace('BBGUILD_CHAR', 'BBGUILD_PROFILE_CHAR', $key)] = $value;
		}

		// The plain field line stays on the profile.
		$this->template->assign_vars($out);
	}

	/**
	 * Build the template vars and let plugins extend them.
	 *
	 * @param array  $player_row       Row from the resolver
	 * @param int[]  $page_player_ids  Every main character on this page
	 * @param string $context          'viewtopic' or 'profile'
	 * @return array
	 */
	protected function build_vars(array $player_row, array $page_player_ids, $context)
	{
		$can_view = (bool) $this->auth->acl_get('u_bbguild');
		$game_id = (string) $player_row['game_id'];
		$player_id = (int) $player_row['player_id'];

		$url = '';
		if ($can_view)
		{
			$url = $this->helper->route('avathar_bbguild_player', [
				'guild_id'	=> (int) $player_row['player_guild_id'],
				'player_id'	=> $player_id,
			]);
		}

		$tpl_ary = [
			'S_BBGUILD_CHAR'			=> true,
			'BBGUILD_CHAR_NAME'			=> $this->esc($player_row['player_name']),
			'U_BBGUILD_CHAR'			=> $url,
			'S_BBGUILD_CHAR_CARD'		=> false,
			'BBGUILD_CHAR_LEVEL'		=> (int) $player_row['player_level'],
			'BBGUILD_CHAR_RACE'			=> $this->esc($player_row['race_name'] ?? ''),
			'BBGUILD_CHAR_CLASS'		=> $this->esc($player_row['class_name'] ?? ''),
			'BBGUILD_CHAR_RACE_ICON'	=> $this->icon($game_id, 'race_images', $player_row['race_image'] ?? ''),
			'BBGUILD_CHAR_CLASS_ICON'	=> $this->icon($game_id, 'class_images', $player_row['class_image'] ?? ''),
			'BBGUILD_CHAR_GUILD'		=> $this->esc($player_row['guild_name'] ?? ''),
			'BBGUILD_CHAR_FACTION_ID'	=> (int) ($player_row['faction_id'] ?? 0),
			'BBGUILD_CHAR_FACTION_ICON'	=> '',
			'BBGUILD_CHAR_PLAYER_ID'	=> $player_id,
			'BBGUILD_CHAR_GAME_ID'		=> $this->esc($game_id),
		];

		$player_row['page_player_ids'] = array_values($page_player_ids);

		/**
		 * Let game plugins enrich the main character block.
		 *
		 * @event avathar.bbguild.main_character_display
		 * @var	array	player_row	Main character row (plus page_player_ids)
		 * @var	array	tpl_ary		Template vars, writable
		 * @var	string	context		'viewtopic' or 'profile'
		 * @since 2.2.0
		 */
		$vars = ['player_row', 'tpl_ary', 'context'];
		extract($this->dispatcher->trigger_event('avathar.bbguild.main_character_display', compact($vars)));

		if (!$can_view)
		{
			// A plugin must not re-open what the permission closed.
			$tpl_ary['U_BBGUILD_CHAR'] = '';
		}

		// The card only makes sense where the viewer may follow the link.
		if (($tpl_ary['U_BBGUILD_CHAR'] ?? '') === '')
		{
			$tpl_ary['S_BBGUILD_CHAR_CARD'] = false;
		}

		return $tpl_ary;
	}

	/**
	 * Icon URL for a class/race image name as stored in the DB (no
	 * extension); an empty name falls back to the game's unknown icon.
	 */
	protected function icon($game_id, $dir, $name)
	{
		$name = trim((string) $name);

		if ($name === '')
		{
			$name = $game_id . '_unknown';
		}

		if (pathinfo($name, PATHINFO_EXTENSION) === '')
		{
			$name .= '.png';
		}

		return $this->image_resolver->resolve_character_image($game_id, $dir, $name);
	}

	/**
	 * Escape for the template without double-encoding values phpBB
	 * already stored HTML-escaped.
	 */
	protected function esc($value)
	{
		return htmlspecialchars((string) $value, ENT_COMPAT, 'UTF-8', false);
	}
}
