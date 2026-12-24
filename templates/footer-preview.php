<?php
if (!defined('ABSPATH')) exit;
?>
<!doctype html>
<html class="corsivo-footer-preview-document" <?php language_attributes(); ?>>
<head>
	<meta charset="<?php bloginfo('charset'); ?>">
	<meta name="viewport" content="width=device-width, initial-scale=1">
	<?php wp_head(); ?>
</head>
<body <?php body_class(); ?>>
	<footer id="colophon" class="site-footer">
		<?php corsivo_theme_render_footer(); ?>
	</footer>
	<?php wp_footer(); ?>
</body>
</html>
