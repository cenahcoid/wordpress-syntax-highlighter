<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit; // Direct access not allowed.
}

/**
 * Knowledge about the bundled Prism (includes/prism): languages, titles,
 * dependencies and the order in which the language files must be concatenated.
 * Source of truth is includes/prism/components.json, refreshed by tools/update-prism.sh.
 */
class Aphph_Prism
{
	/** Plugin-own "languages" without a Prism file: plain text blocks styled by our CSS. Id => title. */
	private static $custom = array(
		'adddarkplain'  => 'Dark Plain',
		'addlightplain' => 'Light Plain',
	);
	
	/** Themes shipped in includes/prism/themes (file is prism.css or prism-<id>.css). */
	private static $themes = array(
		'default'        => 'Default',
		'coy'            => 'Coy',
		'dark'           => 'Dark',
		'funky'          => 'Funky',
		'okaidia'        => 'Okaidia',
		'solarizedlight' => 'Solarizedlight',
		'tomorrow'       => 'Tomorrow',
		'twilight'       => 'Twilight',
	);
	
	/** Language ids that existed in older bundled Prism versions and were renamed. */
	private static $renamed = array(
		'jade' => 'pug',
	);
	
	private static $languages = null;
	
	public static function dir()
	{
		return APHPH_PLUGIN_PATH . '/includes/prism/';
	}
	
	public static function version()
	{
		$file = self::dir() . 'VERSION';
		return file_exists($file) ? trim(file_get_contents($file)) : '';
	}
	
	/**
	 * Language definitions from components.json, keyed by id (the "meta" entry is dropped).
	 * @return array id => array(title, require, optional, modify, ...)
	 */
	private static function definitions()
	{
		if (self::$languages === null) {
			self::$languages = array();
			$file = self::dir() . 'components.json';
			$data = file_exists($file) ? json_decode(file_get_contents($file), true) : null;
			if (is_array($data) && isset($data['languages']) && is_array($data['languages'])) {
				foreach ($data['languages'] as $id => $def) {
					if ($id === 'meta')
						continue;
					self::$languages[$id] = is_array($def) ? $def : array('title' => (string) $def);
				}
			}
		}
		return self::$languages;
	}
	
	private static function as_list($def, $key)
	{
		if (!isset($def[$key]))
			return array();
		return (array) $def[$key];
	}
	
	/** Is this a language id with its own Prism file? (excludes 'core' and the plugin's own plain ids) */
	public static function is_builtin($id)
	{
		return is_string($id) && array_key_exists($id, self::definitions());
	}
	
	public static function is_custom($id)
	{
		return is_string($id) && array_key_exists($id, self::$custom);
	}
	
	/**
	 * Everything the settings page can offer, 'core' first, Prism languages by id, custom ones last.
	 * @return array id => title
	 */
	public static function languages()
	{
		$list = array();
		foreach (self::definitions() as $id => $def) {
			$list[$id] = isset($def['title']) ? $def['title'] : $id;
		}
		ksort($list, SORT_NATURAL);
		return array('core' => 'Core') + $list + self::$custom;
	}
	
	public static function title($id)
	{
		$all = self::languages();
		return isset($all[$id]) ? $all[$id] : (string) $id;
	}
	
	public static function themes()
	{
		return self::$themes;
	}
	
	/**
	 * Direct "require" list per language, for the settings page (auto-select dependencies).
	 * @return array id => array(required ids)
	 */
	public static function requirements()
	{
		$out = array();
		foreach (self::definitions() as $id => $def) {
			$out[$id] = array('require' => self::as_list($def, 'require'));
		}
		return $out;
	}
	
	/**
	 * Map ids saved by older versions to current ones and drop unknown ids.
	 * 'core' is always first.
	 */
	public static function migrate($ids)
	{
		$out = array('core');
		foreach ((array) $ids as $id) {
			if (!is_string($id))
				continue;
			if (isset(self::$renamed[$id]))
				$id = self::$renamed[$id];
			if ((self::is_builtin($id) || self::is_custom($id)) && !in_array($id, $out, true))
				$out[] = $id;
		}
		return $out;
	}
	
	/**
	 * Ids of the Prism language files to load, dependencies included, in a safe order:
	 *  - "require": loaded before (and added even if the user did not pick it)
	 *  - "optional" / "modify": loaded before, but only if present anyway
	 * 'core' and plugin-own ids are not part of the result.
	 *
	 * @param array $ids Language ids as saved in the options
	 * @return array Ordered ids
	 */
	public static function resolve($ids)
	{
		$defs = self::definitions();
		
		// 1. Everything that will be present: the selection plus all required languages
		$present = array();
		$add = function ($id) use (&$add, &$present, $defs) {
			if (isset($present[$id]) || !isset($defs[$id]))
				return;
			$present[$id] = true;
			foreach (self::as_list($defs[$id], 'require') as $dep)
				$add($dep);
		};
		foreach ((array) $ids as $id) {
			if (is_string($id))
				$add($id);
		}
		
		// 2. Order them
		$ordered = array();
		$done = array();
		$visit = function ($id) use (&$visit, &$ordered, &$done, $defs, $present) {
			if (isset($done[$id]))
				return;
			$done[$id] = true; // set first: protects against cycles
			foreach (self::as_list($defs[$id], 'require') as $dep) {
				if (isset($present[$dep]))
					$visit($dep);
			}
			foreach (array_merge(self::as_list($defs[$id], 'optional'), self::as_list($defs[$id], 'modify')) as $dep) {
				if (isset($present[$dep]))
					$visit($dep);
			}
			$ordered[] = $id;
		};
		foreach (array_keys($present) as $id) {
			$visit($id);
		}
		return $ordered;
	}
}
