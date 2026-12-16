<?php
/**
 * Plugin Name: Appotree
 * Description: Quaderni Appotree su questo sito. Lo shortcode [appotree] mostra l'app a schermo intero; ogni pagina protetta da password che lo contiene ha il proprio archivio di quaderni, cifrati nel browser (AES-256-GCM).
 * Version: 1.1.0
 * Author: Marco Costanzo
 * License: GPL-3.0-only
 * Requires PHP: 7.4
 */
if (!defined('ABSPATH')) exit;
/* The app file, pinned to a reviewed commit of github.com/informaticaetica/appotree. */
const APPOTREE_APP_URL = 'https://raw.githubusercontent.com/informaticaetica/appotree/__SHA__/appotree.html';
final class Appotree_Site_Backup_110 {
    static function origin() { $u = wp_parse_url(home_url()); return $u['scheme'] . '://' . $u['host']; }
    const PREFIX = 'appotree_vault_p';
    const KEEP = 60;
    const MERGE = 600;
    const MAX = 8388608; /* 8 MB of encrypted text */
    static function page($r) {
        $id = $r->get_json_params()['page'] ?? 0;
        if (!is_int($id) || $id <= 0) return null;
        $p = get_post($id);
        if (!$p || $p->post_type !== 'page' || $p->post_status !== 'publish' || $p->post_password === '') return null;
        if ((strpos($p->post_content, 'appotree-frame') === false && !has_shortcode($p->post_content, 'appotree')) || post_password_required($p)) return null;
        return $p;
    }
    static function allowed($r) {
        return $r->get_header('origin') === self::origin() && $r->get_header('x_appotree') === '1'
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

/* [appotree]: full-screen app. Use it in a password-protected page (Visibility: Password protected). */
add_shortcode('appotree', static function () {
    $page = (int) get_the_ID();
    $config = wp_json_encode(['page' => $page, 'name' => get_post_field('post_name', $page)]);
    $url = wp_json_encode(APPOTREE_APP_URL);
    return '<div id="appotree-devel" style="position:fixed;inset:0;z-index:2147483647;background:#071940"><iframe id="appotree-frame" title="Appotree" allow="web-share; clipboard-write; fullscreen" allowfullscreen style="border:0;width:100%;height:100%;display:block"></iframe></div>'
        . '<script>(function(){window.APPOTREE_SITE=' . $config . ';var box=document.getElementById("appotree-devel"),frame=document.getElementById("appotree-frame");'
        . 'document.body.appendChild(box);box.style.cssText="position:fixed;top:0;left:0;width:100vw;height:100vh;height:100dvh;margin:0;z-index:2147483647;background:#071940";document.documentElement.style.overflow="hidden";'
        . 'fetch(' . $url . ',{cache:"no-store"}).then(function(r){if(!r.ok)throw new Error("HTTP "+r.status);return r.text();})'
        . '.then(function(h){frame.src=URL.createObjectURL(new Blob([h],{type:"text/html"}));})'
        . '.catch(function(e){frame.srcdoc="<p style=\"font:16px system-ui;padding:2em;color:#fff\">Impossibile caricare Appotree ("+e.message+").</p>";});'
        . 'setInterval(function(){try{var t=frame.contentDocument&&frame.contentDocument.title;if(t&&document.title!==t)document.title=t;}catch(e){}},1000);})();</script>';
});
