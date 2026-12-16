<?php
/* Appotree 1.1.0 – quaderni cifrati su marcocostanzo.com. WPCode PHP snippet, Run Everywhere.
   Stores only notebooks already encrypted in the browser (AES-256-GCM): the server never sees the password.
   Every installation is a published, password-protected WordPress page that hosts Appotree (its content
   contains the "appotree-frame" iframe). Each page has its own archive. The service answers only requests
   from this site that carry that page's WordPress password cookie (the page password entered by the user).
   Saves made within 10 minutes of the previous one replace it, so the 60 kept versions span hours of work. */
final class Appotree_Site_Backup_110 {
    const ORIGIN = 'https://marcocostanzo.com';
    const PREFIX = 'appotree_vault_p';
    const KEEP = 60;
    const MERGE = 600;
    const MAX = 8388608; /* 8 MB of encrypted text */
    static function page($r) {
        $id = $r->get_json_params()['page'] ?? 0;
        if (!is_int($id) || $id <= 0) return null;
        $p = get_post($id);
        if (!$p || $p->post_type !== 'page' || $p->post_status !== 'publish' || $p->post_password === '') return null;
        if (strpos($p->post_content, 'appotree-frame') === false || post_password_required($p)) return null;
        return $p;
    }
    static function allowed($r) {
        return $r->get_header('origin') === self::ORIGIN && $r->get_header('x_appotree') === '1'
            && $r->is_json_content_type() && self::page($r) !== null;
    }
    static function prefix($page) { return self::PREFIX . $page->ID . '_'; }
    static function ids($page) {
        global $wpdb;
        $prefix = self::prefix($page);
        $keys = $wpdb->get_col($wpdb->prepare(
            "SELECT option_name FROM {$wpdb->options} WHERE option_name LIKE %s ORDER BY option_name DESC",
            $wpdb->esc_like($prefix) . '%'));
        return array_map(static function ($key) use ($prefix) { return substr($key, strlen($prefix)); }, $keys);
    }
    static function valid_vault($v) {
        if (!is_array($v) || ($v['version'] ?? null) !== 2) return null;
        foreach (['salt', 'iv', 'content'] as $field) {
            if (!is_string($v[$field] ?? null) || !preg_match('#^[A-Za-z0-9+/]+={0,2}$#D', $v[$field])) return null;
        }
        if (strlen($v['content']) > self::MAX) return null;
        return ['version' => 2, 'salt' => $v['salt'], 'iv' => $v['iv'], 'content' => $v['content']];
    }
    static function read($page, $id, $headers) {
        if (!is_string($id) || !preg_match('/^[0-9]{10}_[A-Za-z0-9]{8}$/D', $id)) return null;
        return self::valid_vault(get_option(self::prefix($page) . $id));
    }
    static function api($r) {
        $page = self::page($r);
        $p = $r->get_json_params();
        $op = $p['op'] ?? '';
        $headers = ['Cache-Control' => 'private, no-store'];
        if ($op === 'save') {
            $v = self::valid_vault($p['vault'] ?? null);
            if (!$v) return new WP_REST_Response(['error' => 'invalid'], strlen(wp_json_encode($p['vault'] ?? '')) > self::MAX ? 413 : 400, $headers);
            $ids = self::ids($page);
            $id = time() . '_' . wp_generate_password(8, false);
            if (!add_option(self::prefix($page) . $id, $v, '', false)) return new WP_REST_Response([], 503, $headers);
            if ($ids && (int) substr($ids[0], 0, 10) > time() - self::MERGE) delete_option(self::prefix($page) . array_shift($ids));
            foreach (array_slice($ids, self::KEEP - 1) as $old) delete_option(self::prefix($page) . $old);
            return new WP_REST_Response(['id' => $id, 'time' => (int) substr($id, 0, 10)], 200, $headers);
        }
        if ($op === 'list') {
            $versions = array_map(static function ($id) { return ['id' => $id, 'time' => (int) substr($id, 0, 10)]; }, self::ids($page));
            return new WP_REST_Response(['versions' => $versions], 200, $headers);
        }
        if ($op === 'latest') {
            $id = self::ids($page)[0] ?? '';
            $v = $id === '' ? null : self::read($page, $id, $headers);
            return new WP_REST_Response($v ? ['id' => $id, 'time' => (int) substr($id, 0, 10), 'vault' => $v] : ['vault' => null], 200, $headers);
        }
        if ($op === 'read') {
            $id = $p['id'] ?? '';
            if ($id === '') $id = self::ids($page)[0] ?? '';
            $v = self::read($page, $id, $headers);
            return new WP_REST_Response($v ? ['vault' => $v] : [], $v ? 200 : 404, $headers);
        }
        return new WP_REST_Response([], 400, $headers);
    }
}
add_action('rest_api_init', static function () {
    register_rest_route('appotree/v1', '/vault', [
        'methods' => 'POST',
        'permission_callback' => ['Appotree_Site_Backup_110', 'allowed'],
        'callback' => ['Appotree_Site_Backup_110', 'api'],
    ]);
});
