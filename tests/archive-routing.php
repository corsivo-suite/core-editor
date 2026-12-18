<?php

namespace Corsivo\Multilingual {
    function has_language_context() { return isset($GLOBALS['language']); }
    function current_language() { return $GLOBALS['language']; }
    function is_frontend_language_request() { return $GLOBALS['frontend']; }
    function get_translations($type, $id) {
        return $type === 'post' && $id === 11 ? ['it' => 11, 'en' => 12] : [];
    }
}

namespace {
    if (PHP_SAPI !== 'cli') exit(1);
    define('ABSPATH', __DIR__ . '/');

    function add_action($name, $callback, $priority = 10) {
        if ($name === 'init') $GLOBALS['init'][$priority][] = $callback;
    }
    function add_filter(...$args) {}
    function sanitize_key($value) { return $value; }
    function corsivo_theme_get_settings() {
        return ['custom_slugs' => ['project' => ['default' => ['archive_page' => 11, 'singular' => 'project']]]];
    }
    function corsivo_theme_current_language() { return 'default'; }
    function corsivo_theme_active_languages() { return ['default' => []]; }
    function corsivo_theme_wpml_enabled() { return false; }
    function corsivo_theme_custom_slug_post_type_allowed($type) { return true; }
    function get_post($id) { return $GLOBALS['pages'][$id] ?? null; }
    function get_page_uri($page) { return $page->post_name; }
    function get_permalink($page) { return $page->url; }
    function get_page_by_path($path) { return null; }
    function get_post_types(...$args) { return $GLOBALS['types']; }
    function get_post_type_object($type) { return $GLOBALS['types'][$type] ?? null; }
    function get_option($name) { return false; }
    function add_rewrite_rule($pattern, $target, $position) { $GLOBALS['rules'][$pattern] = $target; }
    function is_feed() { return false; }
    function wp_unslash($value) { return $value; }
    function wp_parse_url($url, $component) { return parse_url($url, $component); }
    function untrailingslashit($url) { return rtrim($url, '/'); }
    function trailingslashit($url) { return untrailingslashit($url) . '/'; }
    function get_query_var($name) { return $GLOBALS['paged']; }
    function wp_safe_redirect($url, $status) { throw new RuntimeException("Unexpected redirect to $url"); }
    function check($condition, $message) {
        if (!$condition) throw new RuntimeException($message);
        echo "PASS $message\n";
    }

    require dirname(__DIR__) . '/includes/actions.php';
    $frontend = true;
    $pages = [
        11 => (object) ['ID' => 11, 'post_type' => 'page', 'post_status' => 'publish', 'post_name' => 'progetti', 'url' => 'https://example.test/progetti/'],
        12 => (object) ['ID' => 12, 'post_type' => 'page', 'post_status' => 'publish', 'post_name' => 'projects', 'url' => 'https://example.test/en/projects/'],
    ];
    $types = [];
    add_action('init', static function () {
        $GLOBALS['types']['project'] = (object) ['name' => 'project', 'query_var' => 'project', 'hierarchical' => false];
    });
    ksort($init);
    foreach ($init as $callbacks) {
        foreach ($callbacks as $callback) $callback();
    }
    check(($rules['^project/([^/]+)/?$'] ?? null) === 'index.php?project=$matches[1]', 'CPT registered after Core Editor gets its single rule');
    check(isset($rules['^progetti/?$'], $rules['^progetti/page/([0-9]+)/?$']), 'Base archive and pagination rules use the configured page');

    $wp_query = (object) ['is_archive' => true, 'query' => ['post_type' => 'project']];
    foreach (['it' => 11, 'en' => 12] as $language => $id) {
        $archive = corsivo_theme_get_archive_override('project');
        check($archive['page_id'] === $id && $archive['path'] === $pages[$id]->post_name, "Archive page and path in $language");
        check(corsivo_theme_translate_archive_link('', 'project') === $pages[$id]->url, "Archive link in $language");
        foreach ([0, 2] as $paged) {
            $_SERVER['REQUEST_URI'] = parse_url($pages[$id]->url, PHP_URL_PATH) . ($paged ? 'page/2/' : '') . '?source=test';
            corsivo_theme_handle_missing_cpt_posts();
        }
    }
    $frontend = false;
    check(corsivo_theme_get_archive_override('project')['page_id'] === 11, 'Admin keeps the configured page');
    $frontend = true;
    $pages[12]->post_status = 'draft';
    check(corsivo_theme_get_archive_override('project')['page_id'] === 11, 'Unpublished translation is ignored');
    unset($pages[12]);
    check(corsivo_theme_get_archive_override('project')['page_id'] === 11, 'Stale translation is ignored');
    $language = 'fr';
    check(corsivo_theme_get_archive_override('project')['page_id'] === 11, 'Missing translation falls back to the configured page');
}
