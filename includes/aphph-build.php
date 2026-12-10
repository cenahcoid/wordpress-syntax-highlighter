<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit; // Direct access not allowed.
}
require_once __DIR__ . '/aphph-prism.php';

class Aphph_Build {
	public function build_files() 
	{
		// BUILD PATH
		$upload_dir = wp_upload_dir();
		$build_path = $upload_dir['basedir'] . APHPH_DS . 'aphph';
		
		if (!wp_mkdir_p($build_path)) {
			return;
		}
		
		$options = get_option(APHPH_OPTION);
		if (!is_array($options)) {
			return;
		}
		$token = isset($options['token']) ? preg_replace('/\D/', '', (string) $options['token']) : '';
		if ($token === '') {
			$token = (string) time();
		}
		
		// Build prism with selected lang
		$path = APHPH_PLUGIN_PATH . APHPH_DS . 'includes' . APHPH_DS . 'prism' . APHPH_DS;
		// $scripts = file_get_contents($path . 'prism.js') . ';';
		
		$lang_used = array();
		foreach ((array) (isset($options['lang-used']) ? $options['lang-used'] : array()) as $lang)
		{
			// Only plain language ids, never path fragments
			if (is_string($lang) && preg_match('/^[a-z0-9\-]+$/', $lang))
				$lang_used[] = $lang;
		}
		
		// Prism core always comes first, then the languages with their dependencies in a safe order
		$scripts = '';
		$components_path = $path . 'components' . APHPH_DS;
		$load = array_merge(array('core'), Aphph_Prism::resolve($lang_used));
		foreach ($load as $lang)
		{
			$jsfile = $components_path . 'prism-' . $lang . '.min.js';
			if (file_exists($jsfile)) {
				$scripts .= file_get_contents($jsfile) . ';';
			}
		}
		
		// The plugin's own plain-text "languages" are CSS only
		$addcss = '';
		if (in_array('adddarkplain', $lang_used, true) || in_array('addlightplain', $lang_used, true))
		{
			$addcss .= "\r\n" . 
"pre.aphph-adddarkplain,
pre.aphph-addlightplain {
    padding: 10px 20px;
    display: block;
    font-family: Consolas, Monaco, 'Andale Mono', 'Ubuntu Mono', monospace;
    white-space: pre-wrap;
    white-space: -moz-pre-wrap;
    white-space: -o-pre-wrap;
    white-space: -pre-wrap;
    word-wrap: break-word;
    line-height: 25px;
    font-size: 95%;
    text-align: left
}
pre.aphph-addlightplain {
	background: #ececec;
    color: #52565d;
}
pre.aphph-adddarkplain {
	background: #131313;
	color: #CACACA;
}";
		}
		
		/**
		 * Add Plugins...
		*/
	
		$plugin_path = $path . 'plugins' . APHPH_DS;
		
		// Order matters: autolinker before show-invisibles, toolbar before show-language
		$plugin_order = array();
		if (!empty($options['gutter']))
			$plugin_order[] = 'line-numbers';
		if (!empty($options['auto-links']))
			$plugin_order[] = 'autolinker';
		if (!empty($options['show-hidden-char']))
			$plugin_order[] = 'show-invisibles';
		if (!empty($options['show-lang'])) {
			$plugin_order[] = 'toolbar';
			$plugin_order[] = 'show-language';
		}
		// Default plugins
		$plugin_order[] = 'file-highlight';
		$plugin_order[] = 'line-highlight';
		
		$plugin_used = array();
		foreach ($plugin_order as $plugin)
		{
			$jsfile = $plugin_path . $plugin . APHPH_DS . 'prism-' . $plugin . '.min.js';
			if (file_exists($jsfile)) {
				$scripts .= file_get_contents($jsfile) . ';';
				$plugin_used[] = $plugin;
			}
		}
		
		/**
			Script
		*/	
		/* Cleanup the build directory */
		$files = scandir($build_path);
		foreach ($files as $file) {
			if ($file == '.' || $file == '..' || $file == 'index.php')
				continue;
			unlink ($build_path . APHPH_DS . $file);
		}

		if (!file_exists($build_path . APHPH_DS . 'index.php')) {
			file_put_contents($build_path . APHPH_DS . 'index.php', "<?php\n// Silence is golden.\n");
		}
		
		// We build with time() to make sure the client browser use our lastest build
		file_put_contents($build_path . APHPH_DS . 'aphph-prism-' . $token . '.js', $scripts);
		
		/**
			Theme
		*/
		
		// Get theme css
		$theme = isset($options['theme']) && is_string($options['theme']) && preg_match('/^[a-z0-9\-]+$/', $options['theme']) ? $options['theme'] : 'default';
		$theme_name = $theme == 'default' ? '' : '-'.$theme;
		$prism_css = file_get_contents($path . 'themes' . APHPH_DS . 'prism' . $theme_name. '.css');
		
		// Get plugins css
		foreach ($plugin_used as $plugin)
		{
			$css_file = $path . 'plugins' . APHPH_DS . $plugin . APHPH_DS . 'prism-' . $plugin . '.css';
			if (file_exists($css_file))
			{
				$prism_css .= "\r\n" . file_get_contents($css_file);
			}
		}
		
		// ADDITIONAL CSS
		$prism_css .= $addcss;
		
		if (!empty($options['max-height'])){
			$prism_css .= "\r\n" . 
			'pre.aphph-container {
	max-height: '.$options['max-height'] .'px;	
}';
		}
		
		if (!empty($options['add-css'])) {
			$prism_css .= "\r\n" . (isset($options['add-css-value']) ? $options['add-css-value'] : '');
		}
		
		$file_path = $build_path . APHPH_DS . 'aphph-prism-' . $token . '.css';
		// $old_path = $theme_path . APHPH_DS . 'aphph-prism-' . $token . '.css';
		file_put_contents($file_path, $prism_css);
	
	}
}