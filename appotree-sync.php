<?php
// Appotree v0.1.3. WPCode, PHP, Run Everywhere.
add_action('rest_api_init', static function () {
    register_rest_route('appotree/v1', '/marco', [
        'methods' => 'POST',
        'permission_callback' => static function ($request) {
            $page = get_post(95);
            return $page && $page->post_status === 'publish' && $page->post_password !== ''
                && !post_password_required($page)
                && $request->get_header('origin') === 'https://lucilio.it'
                && $request->get_header('x_appotree') === '1'
                && $request->is_json_content_type();
        },
        'callback' => static function ($request) {
            global $wpdb;
            $key = 'appotree_marco_shared_v1';
            $input = $request->get_json_params();
            $read = static function () use ($wpdb, $key) {
                return $wpdb->get_var($wpdb->prepare("SELECT option_value FROM {$wpdb->options} WHERE option_name=%s", $key));
            };
            $raw = $read();
            if ($raw === null) {
                add_option($key, '{"rev":0,"notes":[]}', '', false);
                $raw = $read();
            }
            $doc = json_decode((string)$raw, true);
            if (!isset($doc['rev'])) return new WP_Error('storage','Archivio non disponibile',['status'=>503]);
            $reply = static function ($data, $status=200) {
                return new WP_REST_Response($data, $status, ['Cache-Control'=>'private, no-store']);
            };
            if (!isset($input['notes'])) return $reply(($input['rev'] ?? null) === $doc['rev'] ? ['rev'=>$doc['rev']] : $doc);
            if (($input['rev'] ?? null) !== $doc['rev']) return $reply($doc,409);
            $notes = $input['notes'];
            if (!is_array($notes) || array_values($notes) !== $notes || count($notes)>1500 || strlen($request->get_body())>2000000) return $reply([],413);
            $parents = [];
            foreach ($notes as $n) {
                if (!is_array($n) || !is_string($n['id'] ?? null) || !preg_match('/^[a-zA-Z0-9_-]{1,100}$/D',$n['id'])
                    || array_key_exists($n['id'],$parents) || !array_key_exists('parent',$n)
                    || ($n['parent'] !== null && !is_string($n['parent']))
                    || !is_string($n['title'] ?? null) || !is_string($n['html'] ?? null) || count($n)!==4) return $reply([],400);
                $parents[$n['id']] = $n['parent'];
            }
            foreach ($parents as $p) {
                $depth=0;
                while ($p !== null) {
                    if (!array_key_exists($p,$parents) || ++$depth>200) return $reply([],400);
                    $p=$parents[$p];
                }
            }
            $next = ['rev'=>$doc['rev']+1,'notes'=>$notes];
            $json = wp_json_encode($next);
            if (!$json || strlen($json)>3000000) return $reply([],413);
            $ok=$wpdb->query($wpdb->prepare("UPDATE {$wpdb->options} SET option_value=%s WHERE option_name=%s AND BINARY option_value=%s",$json,$key,$raw));
            if ($ok===false) return $reply([],503);
            if (!$ok) return $reply(json_decode($read(),true),409);
            wp_cache_delete($key,'options');
            return $reply(['rev'=>$next['rev']]);
        }
    ]);
});
