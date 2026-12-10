<?php
// Same markup as a typical modern classic theme: html5 comment list/form (adds .comment-content etc.)
add_action( 'after_setup_theme', static function () {
	add_theme_support( 'html5', array( 'comment-list', 'comment-form', 'search-form' ) );
	add_theme_support( 'title-tag' );
} );
