<section id="comments">
<?php if ( have_comments() ) : ?>
	<ol class="comment-list"><?php wp_list_comments( array( 'style' => 'ol' ) ); ?></ol>
<?php endif; ?>
<?php comment_form(); ?>
</section>
