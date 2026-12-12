<?php
// Appotree 0.2.0 – WPCode PHP, Run Everywhere. Requires Appotree sync.
final class Lucilio_Appotree_Archives_020 {
    const PREFIX = 'appotree95_archive_';
    const EVENT = 'appotree95_daily_archive';
    static function read() {
        global $wpdb;
        $raw=$wpdb->get_var("SELECT option_value FROM {$wpdb->options} WHERE option_name='appotree_marco_shared_v1'");
        $d=json_decode((string)$raw,true);
        return is_int($d['rev']??null) && is_array($d['notes']??null) ? $d : null;
    }
    static function list_ids() {
        global $wpdb;
        $ids=$wpdb->get_col($wpdb->prepare("SELECT option_name FROM {$wpdb->options} WHERE option_name LIKE %s ORDER BY option_name DESC",$wpdb->esc_like(self::PREFIX).'%'));
        return array_map(static function($key){return substr($key,strlen(self::PREFIX));},$ids);
    }
    static function load($id) {
        if (!is_string($id) || !preg_match('/^([0-9]{10})_(daily|manual|trash|restore)_[0-9]+$/D',$id,$m) || (int)$m[1]<time()-30*DAY_IN_SECONDS) return null;
        $a=get_option(self::PREFIX.$id);
        if (!is_array($a) || !isset($a['doc'],$a['hash']) || hash('sha256',serialize($a['doc']))!==$a['hash']) return null;
        return $a['doc'];
    }
    static function store($kind,$doc) {
        if (!$doc) return false;
        $id=time().'_'.$kind.'_'.$doc['rev'];
        $key=self::PREFIX.$id;
        $hash=hash('sha256',serialize($doc));
        if (get_option($key)===false) add_option($key,['doc'=>$doc,'hash'=>$hash],'',false);
        wp_cache_delete($key,'options');
        return self::load($id)===$doc ? $id : false;
    }
    static function schedule() {
        if (wp_next_scheduled(self::EVENT)) return;
        if (!get_option("appotree95_first_copy")) { wp_schedule_single_event(time()+15,self::EVENT); return; }
        $now=new DateTimeImmutable('now',new DateTimeZone('Europe/Rome'));
        $when=$now->setTime(3,0);
        if ($when<=$now) $when=$when->modify('+1 day');
        wp_schedule_single_event($when->getTimestamp(),self::EVENT);
    }
    static function daily() {
        if (!self::store('daily',self::read())) {
            wp_schedule_single_event(time()+1800,self::EVENT);
            return;
        }
        update_option("appotree95_first_copy",1,false);
        foreach(self::list_ids() as $id) {
            if ((int)substr($id,0,10)<time()-30*DAY_IN_SECONDS) delete_option(self::PREFIX.$id);
        }
        self::schedule();
    }
    static function guard($reply,$request,$route) {
        if ($reply!==null || $route!=='/appotree/v1/marco' || $request->get_method()!=='POST') return $reply;
        $p=$request->get_json_params();
        if (!is_array($p['notes']??null) || count($p['notes'])>1500) return $reply;
        $doc=self::read();
        if (!$doc || $doc['rev']!==($p['rev']??null)) return $reply;
        $ids=array_column($p['notes'],'id');
        $gone=array_values(array_filter($doc['notes'],static function($n)use($ids){return !in_array($n['id'],$ids,true);}));
        if ($gone && !self::store('trash',['rev'=>$doc['rev'],'notes'=>$gone])) return new WP_Error('trash_failed','Cestino non disponibile',['status'=>503]);
        return $reply;
    }
    static function allowed($r) {
        $p=get_post(95);
        return $p && $p->post_status==='publish' && $p->post_password!=='' && !post_password_required($p)
            && $r->get_header('origin')==='https://lucilio.it' && $r->get_header('x_appotree')==='1' && $r->is_json_content_type();
    }
    static function api($r) {
        $p=$r->get_json_params();
        $op=$p['op']??'';
        $headers=['Cache-Control'=>'private, no-store'];
        if ($op==='list') {
            $ids=array_values(array_filter(self::list_ids(),static function($id){return (int)substr($id,0,10)>=time()-30*DAY_IN_SECONDS;}));
            return new WP_REST_Response(['ids'=>$ids,'next'=>wp_next_scheduled(self::EVENT)],200,$headers);
        }
        if ($op==='read') {
            $d=self::load($p['id']??'');
            return new WP_REST_Response($d?:[], $d?200:404,$headers);
        }
        if (in_array($op,['manual','restore'],true)) {
            $d=self::read();
            if (!$d || $d['rev']!==($p['rev']??null)) return new WP_REST_Response([],409,$headers);
            $id=self::store($op,$d);
            return new WP_REST_Response(['id'=>$id],$id?200:503,$headers);
        }
        return new WP_REST_Response([],400,$headers);
    }
}
add_action('init',['Lucilio_Appotree_Archives_020','schedule']);
add_action('appotree95_daily_archive',['Lucilio_Appotree_Archives_020','daily']);
add_filter('rest_dispatch_request',['Lucilio_Appotree_Archives_020','guard'],10,3);
add_action('rest_api_init',static function(){
    register_rest_route('appotree/v1','/marco-archives',['methods'=>'POST','permission_callback'=>['Lucilio_Appotree_Archives_020','allowed'],'callback'=>['Lucilio_Appotree_Archives_020','api']]);
});
