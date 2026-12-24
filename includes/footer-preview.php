<?php
if (!defined('ABSPATH')) exit;

function corsivo_theme_active_footer_id() {
	$settings  = corsivo_theme_get_settings();
	$footer_id = absint(get_option('corsivo_theme_footer_page_id'));
	if (empty($settings['global']['gutenberg_footer']) || !$footer_id) return 0;

	return get_post_status($footer_id) === 'private' ? $footer_id : 0;
}

function corsivo_theme_shows_footer_preview($post) {
	$footer_id = corsivo_theme_active_footer_id();
	if (!$footer_id || !$post || (int) $post->ID === $footer_id || !is_post_type_viewable($post->post_type)) return false;

	$is_enabled = (bool) get_post_meta($footer_id, '_corsivo_theme_footer_in_editor', true);
	return (bool) apply_filters('corsivo_theme_show_footer_in_editor', $is_enabled, $post);
}

function corsivo_theme_is_post_editor_with_footer() {
	$screen = is_admin() && function_exists('get_current_screen') ? get_current_screen() : null;
	return $screen && $screen->base === 'post' && corsivo_theme_shows_footer_preview(get_post());
}

function corsivo_theme_is_footer_preview_request() {
	return isset($_GET['corsivo-footer-preview']) && is_user_logged_in();
}

function corsivo_theme_footer_preview_url($post) {
	$page_url = $post->post_status === 'auto-draft' ? home_url('/') : get_permalink($post);
	return add_query_arg('corsivo-footer-preview', '1', $page_url);
}

function corsivo_theme_keep_footer_preview_on_redirect($location) {
	return $location ? add_query_arg('corsivo-footer-preview', sanitize_key($_GET['corsivo-footer-preview']), $location) : $location;
}

function corsivo_theme_match_editor_isolation() {
	if ($_GET['corsivo-footer-preview'] === 'isolated') header('Document-Isolation-Policy: isolate-and-credentialless');
}

function corsivo_theme_enqueue_footer_preview_style() {
	$path = 'assets/footer-preview.css';
	wp_enqueue_style('corsivo-theme-footer-preview', plugins_url($path, CORSIVO_CORE_EDITOR_FILE), array(), filemtime(CORSIVO_CORE_EDITOR_DIR . $path));
}

add_action('init', function () {
	register_post_meta('page', '_corsivo_theme_footer_in_editor', array(
		'show_in_rest'  => true,
		'single'        => true,
		'type'          => 'boolean',
		'default'       => true,
		'auth_callback' => function ($allowed, $meta_key, $post_id) { return current_user_can('edit_post', $post_id); },
	));
});

add_action('enqueue_block_editor_assets', function () {
	if (!corsivo_theme_is_post_editor_with_footer()) return;

	$post      = get_post();
	$footer_id = corsivo_theme_active_footer_id();
	$path      = 'assets/footer-preview.js';
	$settings  = array(
		'postId'     => $post->ID,
		'previewUrl' => corsivo_theme_footer_preview_url($post),
		'editUrl'    => current_user_can('edit_post', $footer_id) ? get_edit_post_link($footer_id, 'raw') : '',
	);

	wp_enqueue_script('corsivo-theme-footer-preview', plugins_url($path, CORSIVO_CORE_EDITOR_FILE), array('wp-plugins', 'wp-element', 'wp-data', 'wp-i18n'), filemtime(CORSIVO_CORE_EDITOR_DIR . $path), true);
	wp_add_inline_script('corsivo-theme-footer-preview', 'window.corsivoThemeFooterPreview = ' . wp_json_encode($settings) . ';', 'before');
});

add_action('enqueue_block_assets', function () {
	if (!corsivo_theme_is_post_editor_with_footer()) return;

	corsivo_theme_enqueue_footer_preview_style();
	if (!wp_theme_has_theme_json()) {
		wp_add_inline_style('corsivo-theme-footer-preview', '.editor-styles-wrapper > .corsivo-footer-preview { margin: 0 -8px -8px; }');
	}
});

add_action('template_redirect', function () {
	if (!corsivo_theme_is_footer_preview_request()) return;

	corsivo_theme_match_editor_isolation();
	show_admin_bar(false);
	add_action('wp_enqueue_scripts', 'corsivo_theme_enqueue_footer_preview_style', PHP_INT_MAX);
	add_filter('wp_redirect', 'corsivo_theme_keep_footer_preview_on_redirect');
	add_filter('template_include', function () { return CORSIVO_CORE_EDITOR_DIR . 'templates/footer-preview.php'; }, PHP_INT_MAX);
}, 0);
