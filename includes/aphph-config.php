<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit; // Direct access not allowed.
}
// Config for backend and frontend
// Calendar version YYYY.MM.DD (same scheme as the release branches). Never go back to 1.x: version_compare() sorts it below 2026.x
define ('APHPH_PLUGIN_VERSION', '2026.12.10');

define ('APHPH_OPTION', 'aphph_options');
define ('APHPH_OPTION_NOTICE', 'aphph_notice');
define ('APHPH_OPTION_PHDATA', 'aphph_phdata');
define ('APHPH_OPTION_VERSION', 'aphph_plugin_version');
// Slug of the settings page (Settings > Prism Highlighter). Not tied to the plugin folder name.
define ('APHPH_PLUGIN_DIR_NAME', 'aph-prism-highlighter');
define ('APHPH_PLUGIN_FILE_NAME', 'aph-prism-highlighter.php');
define ('APHPH_DS', DIRECTORY_SEPARATOR);
define ('APHPH_PLUGIN_FILE', dirname(__DIR__) . '/' . APHPH_PLUGIN_FILE_NAME);
define ('APHPH_PLUGIN_BASENAME', plugin_basename(APHPH_PLUGIN_FILE));
define ('APHPH_PLUGIN_PATH', untrailingslashit(plugin_dir_path(APHPH_PLUGIN_FILE)));
define ('APHPH_PLUGIN_URL', untrailingslashit(plugin_dir_url(APHPH_PLUGIN_FILE)));