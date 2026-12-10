<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit; // Direct access not allowed.
}

class Aphph_Front 
{
	private $options;
	private $regex;
	private $match_post = false;
	private $match_comment = false;
	
	public function __construct()
	{
		/**
		 * Regex to match all <pre> tag that have class value of lang:
		 * Pattern: <pre - space \s - any character [^>]* - class - space character(s) 
						 - = - space character(s) - " or ' - space character(s) - any character(s) - >
					any character until next group (.*)
					</pre>
			example: <pre class = " lang:  or <pre class="lang: or <pre 
																		class = "lang: 
		 */
		$this->options = get_option(APHPH_OPTION, array());
		$this->regex = "/(<pre\s[^>]*class\s*=\s*[\"\']lang\s*:[^>]*>)(.*)(<\s*\/pre\s*>)/isU";
		add_action( 'wp_enqueue_scripts', array($this, 'load_scripts') );
		add_filter( 'the_content', array($this, 'filter_content'), 10, 1 );		
		add_filter( 'comment_text', array($this, 'filter_comments'), 10, 1);
	}
	
	public function load_scripts()
	{
		// Posts, pages and custom post types. We cannot check this earlier than wp_enqueue_scripts
		if (!is_singular() || empty($this->options['token']))
			return;
		
		$post = get_queried_object();
		if (!($post instanceof WP_Post))
			return;
		
		/**
			Only load javascript and css file when needed,
			we check it in the post and comment content
		*/
		$this->match_post = (bool) preg_match($this->regex, $post->post_content);

		if ($post->comment_count)
		{
			$comments = get_comments( array('post_id' => $post->ID, 'status' => 'approve') );
			foreach ($comments as $comment)
			{
				if (preg_match($this->regex, $comment->comment_content))
				{
					$this->match_comment = true;
					break;
				}
			}
		}
		
		if ($this->match_post || $this->match_comment)
		{
			$token = absint($this->options['token']);
			$upload_dir = wp_upload_dir();
			$css_path = $upload_dir['basedir'] . '/aphph/aphph-prism-' . $token . '.css';
			$js_path = $upload_dir['basedir'] . '/aphph/aphph-prism-' . $token . '.js';
			
			if (!file_exists($css_path) || !file_exists($js_path))
			{
				require_once __DIR__ . '/aphph-build.php';
				$obj = new Aphph_Build;
				$obj->build_files();
			}
			
			wp_enqueue_script( 'aphph-prism-js', $upload_dir['baseurl'] . '/aphph/aphph-prism-' . $token . '.js', array(), $token, true );
			wp_enqueue_style( 'aphph-prism-css', $upload_dir['baseurl'] . '/aphph/aphph-prism-' . $token . '.css', array(), $token );
		}
	}
	
	public function filter_comments($comment)
	{
		// Match on the text we are given: block themes render comments before wp_enqueue_scripts has run
		if (is_singular() && preg_match_all($this->regex, $comment, $matches) && $matches[0])
		{
			$comment = $this->alter_content($comment, $matches);
		}
		return $comment;
	}
	
	public function filter_content($content)
	{
		// Match on the content we are given, not on the main post, so other loops on the page are handled correctly
		if (is_singular() && preg_match_all($this->regex, $content, $matches) && $matches[0])
		{
			return $this->alter_content($content, $matches);
		}
		return $content;
	}
	
	public function alter_content($content, $matches)
	{
		$default_pretag_class = array('aphph-container');
		$default_pretag_data = array();
		
		if (!empty($this->options['class']))
			$default_pretag_class['default'] = $this->options['class'];
		
		if (!empty($this->options['gutter'])) {
			$default_pretag_class['line-number'] = 'line-numbers';
			if (isset($this->options['start-number']) && $this->options['start-number'] != 1)
			{
				$default_pretag_data['start-line-number'] = 'data-start="'.$this->options['start-number'].'"';
			}
		}
			
		foreach ($matches[1] as $tag_index => $pre_tag)
		{
			$new_pre_tag = $pre_tag;
			$pretag_class = $default_pretag_class;
			$pretag_data = $default_pretag_data;
			
			// Get class value
			if (!preg_match('/class\s*=\s*[\"\']([^\"\']*)[\"\']/si', $pre_tag, $attr_class))
					continue;
				
				$codetag_class = '';
			
			/**
			 * Fix class value by removing space between : sign => lang :  php become lang:php
			 * and remove multiple whitespace
			 * this is because we'll explode it using space
			*/
			$fixed_class = preg_replace('/(\s*:\s*)/', ':', trim($attr_class[1]));
			$fixed_class = preg_replace('/\s+/', ' ', trim($fixed_class));
			
			/* Translate the css value into prism */
			$exp = explode(' ', $fixed_class);
			$language = '';
			foreach ($exp as $key => $class_item)
			{
				$split = explode(':', $class_item);
				$param = trim($split[0]);
				$value = isset($split[1]) ? trim($split[1]) : '';
				
				// Values end up in HTML attributes: keep only the characters each token legitimately needs
				if ($param == 'lang' || $param == 'class')
					$value = preg_replace('/[^A-Za-z0-9_\-]/', '', $value);
				elseif ($param == 'mark')
					$value = preg_replace('/[^0-9,\-]/', '', $value);
				elseif ($param == 'start')
					$value = (string) absint($value);
				
								
				// language
				if ($param == 'lang') {
					if (strncmp($value, 'add', 3) === 0) {
						$language = $value;
						$pretag_class['aphph-'.$value] = 'aphph-'.$value;
						$codetag_class = 'aphph-' . $value;
					} else {
						$codetag_class = 'language-' . $value;
					}
				}
				
				// highlight
				elseif ($param == 'mark') {
					$pretag_data['mark'] = 'data-line="' . $value . '"';
				}
				
				// class-name
				elseif ($param == 'class')
				{
					if ($value !== '')
						$pretag_class['add'] = $value;
				}
				
				// gutter
				elseif ($param == 'gutter')
				{
					if ($value == 'true')
					{
						$pretag_class['line-number'] = 'line-numbers';
					} else {
						unset($pretag_class['line-number']);
					}
				}
				
				// start number
				elseif ($param == 'start')
				{
					if ($value != 1)
						$pretag_data['start-line-number'] = 'data-start="'.$value.'"';
				}
			}

			/* Clean up $pretag_class
			 * Currently we can't combine line highlight with show line numbers
			 * so if the line highlight is active, we disable the show line numbers
			 * also we don't add line number form plain language
			*/
			if (strncmp($language, 'add', 3) === 0) {
				unset($pretag_class['line-number']);
			}
			
			if(array_key_exists('mark', $pretag_data))
				unset($pretag_class['line-number']);
			
			if(!array_key_exists('line-number', $pretag_class))
				unset($pretag_data['start-line-number']);
						
			
			// Add data- atttribute
			if ($pretag_data) {
				$new_pre_tag = preg_replace('/([^>]*)>/', '$1 ' . implode(' ', $pretag_data) . '>', $new_pre_tag);
			}
			
			// Add class attribute
			if ($pretag_class) {
				$new_class = esc_attr(implode(' ', $pretag_class));
				$new_pre_tag = preg_replace('/' . preg_quote($attr_class[1], '/') . '/', addcslashes($new_class, '\\$'), $new_pre_tag, 1);
			} else {
				// Remove class attribute
				$new_pre_tag = preg_replace('/\s*class\s*=\s*[\"\'][^\"\']*[\"\']\s*/i', ' ', $new_pre_tag);
			}
			
			// Clean up change <pre   > to <pre> if any
			$new_pre_tag = preg_replace('/<pre\s*>/', '<pre>', $new_pre_tag);
		
			/**
			 * Bulid Code
			*/
			$open_tag = $new_pre_tag . '<code class="' . esc_attr($codetag_class) . '">';
			$content = preg_replace_callback('/(' . preg_quote($pre_tag, '/') . ')(.*)(<\s*\/pre\s*>)/isU',
									function ($m) use ($open_tag) {
										// A browser ignores one newline right after <pre>; with <code> in between it would show as an empty first line
										return $open_tag . preg_replace('/^\r?\n/', '', $m[2], 1) . '</code></pre>';
									},
									$content);
		}
		return $content;	
	}
}