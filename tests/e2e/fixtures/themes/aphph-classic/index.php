<?php get_header(); ?>
<main>
<?php while ( have_posts() ) : the_post(); ?>
	<article>
		<h1><?php the_title(); ?></h1>
		<div class="entry-content"><?php the_content(); ?></div>
		<?php
		if ( is_singular() ) {
			comments_template();
		}
		?>
	</article>
<?php endwhile; ?>
</main>
<?php get_footer(); ?>
