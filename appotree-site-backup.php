<?php
// Appotree 1.0.0 – backup cifrato su marcocostanzo.com. WPCode PHP snippet, Run Everywhere.
// Stores only notebooks already encrypted in the browser (AES-256-GCM): the server never sees the password.
// Access: the page that hosts Appotree (PAGE) must be published and password protected; the service
// answers only requests from that origin that carry the page's WordPress password cookie.
final class Appotree_Site_Backup_100 {
    const PAGE = 843;
    const ORIGIN = 'https://marcocostanzo.com';
    const PREFIX = 'appotree_vault_';
    const KEEP = 60;
    const MAX = 8388608; // 8 MB of encrypted text
    static function allowed($r) {
        $p = get_post(self::PAGE);
        return $p && $p->post_status === 'publish' && $p->post_password !== '' && !post_password_required($p)
            && $r->get_header('origin') === self::ORIGIN && $r->get_header('x_appotree') === '1' && $r->is_json_content_type();
    }
    static function ids() {
        global $wpdb;
        $keys = $wpdb->get_col($wpdb->prepare(
            "SELECT option_name FROM {$wpdb->options} WHERE option_name LIKE %s ORDER BY option_name DESC",
            $wpdb->esc_like(self::PREFIX) . '%'));
        return array_map(static function ($key) { return substr($key, strlen(self::PREFIX)); }, $keys);
    }
    static function valid_vault($v) {
        if (!is_array($v) || ($v['version'] ?? null) !== 2) return null;
        foreach (['salt', 'iv', 'content'] as $field) {
            if (!is_string($v[$field] ?? null) || !preg_match('#^[A-Za-z0-9+/]+={0,2}$#D', $v[$field])) return null;
        }
        if (strlen($v['content']) > self::MAX) return null;
        return ['version' => 2, 'salt' => $v['salt'], 'iv' => $v['iv'], 'content' => $v['content']];
    }
    static function api($r) {
        $p = $r->get_json_params();
        $op = $p['op'] ?? '';
        $headers = ['Cache-Control' => 'private, no-store'];
        if ($op === 'save') {
            $v = self::valid_vault($p['vault'] ?? null);
            if (!$v) return new WP_REST_Response(['error' => 'invalid'], strlen(wp_json_encode($p['vault'] ?? '')) > self::MAX ? 413 : 400, $headers);
            $id = time() . '_' . wp_generate_password(8, false);
            if (!add_option(self::PREFIX . $id, $v, '', false)) return new WP_REST_Response([], 503, $headers);
            foreach (array_slice(self::ids(), self::KEEP) as $old) delete_option(self::PREFIX . $old);
            return new WP_REST_Response(['id' => $id], 200, $headers);
        }
        if ($op === 'list') {
            $versions = array_map(static function ($id) { return ['id' => $id, 'time' => (int) substr($id, 0, 10)]; }, self::ids());
            return new WP_REST_Response(['versions' => $versions], 200, $headers);
        }
        if ($op === 'read') {
            $id = $p['id'] ?? '';
            if ($id === '') $id = self::ids()[0] ?? '';
            if (!is_string($id) || !preg_match('/^[0-9]{10}_[A-Za-z0-9]{8}$/D', $id)) return new WP_REST_Response([], 404, $headers);
            $v = self::valid_vault(get_option(self::PREFIX . $id));
            return new WP_REST_Response($v ? ['vault' => $v] : [], $v ? 200 : 404, $headers);
        }
        return new WP_REST_Response([], 400, $headers);
    }
}
add_action('rest_api_init', static function () {
    register_rest_route('appotree/v1', '/vault', [
        'methods' => 'POST',
        'permission_callback' => ['Appotree_Site_Backup_100', 'allowed'],
        'callback' => ['Appotree_Site_Backup_100', 'api'],
    ]);
});
