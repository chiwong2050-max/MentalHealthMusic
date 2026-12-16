<?php
/* zz-catx-antispam.php - shared anti-spam (reversible: delete this file). Config: CATX_AS_KEEP_COMMENTS */
if(!defined('ABSPATH'))exit;
if(defined('XMLRPC_REQUEST')&&XMLRPC_REQUEST){status_header(403);header('Content-Type: text/plain');echo 'XML-RPC disabled';exit;}
add_filter('xmlrpc_enabled','__return_false');
function catx_as_ip(){$ip=$_SERVER['HTTP_CF_CONNECTING_IP']??($_SERVER['REMOTE_ADDR']??'0');return preg_replace('/[^0-9a-fA-F:.]/','',$ip);}
function catx_as_hit($k,$max,$win){$t='catx_as_'.md5($k.catx_as_ip());$n=(int)get_transient($t);if($n>=$max)return false;set_transient($t,$n+1,$win);return true;}
$catx_keep=defined('CATX_AS_KEEP_COMMENTS')?CATX_AS_KEEP_COMMENTS:in_array(parse_url(home_url(),PHP_URL_HOST),['meow.community','volo.social'],true);
/* 1. Comments / pings */
add_filter('pings_open','__return_false',99);
add_filter('pre_option_default_ping_status',function(){return 'closed';});
add_filter('pre_option_default_pingback_flag',function(){return '0';});
if(!$catx_keep){
 add_filter('comments_open','__return_false',99);
 add_filter('comments_array','__return_empty_array',99);
 add_filter('pre_option_default_comment_status',function(){return 'closed';});
 add_action('init',function(){foreach(get_post_types() as $pt){if(post_type_supports($pt,'comments')){remove_post_type_support($pt,'comments');remove_post_type_support($pt,'trackbacks');}}},100);
 add_action('admin_menu',function(){remove_menu_page('edit-comments.php');},99);
 add_filter('rest_endpoints',function($e){if(!is_user_logged_in()){unset($e['/wp/v2/comments']);}return $e;});
 add_action('init',function(){if(basename($_SERVER['SCRIPT_NAME']??'')==='wp-comments-post.php'){status_header(403);exit('Comments are closed');}});
}else{
 add_filter('pre_option_close_comments_for_old_posts',function(){return '1';});
 add_filter('pre_option_close_comments_days_old',function(){return '30';});
}
/* 2. User enumeration */
add_action('template_redirect',function(){if(!is_user_logged_in()&&(isset($_GET['author'])||is_author())){wp_safe_redirect(home_url('/'),301);exit;}},1);
add_filter('rest_endpoints',function($e){if(!is_user_logged_in()){foreach(array_keys($e) as $k){if(strpos($k,'/wp/v2/users')===0)unset($e[$k]);}}return $e;});
add_filter('oembed_response_data',function($d){unset($d['author_name'],$d['author_url']);return $d;});
add_filter('wp_sitemaps_add_provider',function($p,$n){return $n==='users'?false:$p;},10,2);
/* 3. Login lockout: 5 fails / 15 min per IP */
add_filter('authenticate',function($u,$name){if($name!==''&&(int)get_transient('catx_as_lf_'.md5(catx_as_ip()))>=5)return new WP_Error('locked','Too many failed logins. Please try again in 15 minutes.');return $u;},5,2);
add_action('wp_login_failed',function(){$t='catx_as_lf_'.md5(catx_as_ip());set_transient($t,(int)get_transient($t)+1,15*MINUTE_IN_SECONDS);});
add_filter('login_errors',function($e){return (strpos($e,'Too many')!==false)?$e:'Login failed. Please check your details.';});
/* 4. Disposable email list */
function catx_as_disposable($email){$d=strtolower(substr(strrchr((string)$email,'@'),1));if(!$d)return false;
 $bad=['mailinator.com','guerrillamail.com','guerrillamail.net','sharklasers.com','10minutemail.com','tempmail.com','temp-mail.org','yopmail.com','trashmail.com','getnada.com','dispostable.com','maildrop.cc','throwawaymail.com','fakeinbox.com','mintemail.com','mohmal.com','emailondeck.com','tempail.com','spamgourmet.com','mailnesia.com','tempr.email','discard.email','33mail.com','grr.la','mytemp.email','moakt.com','burnermail.io','emailfake.com','tempmailo.com','minuteinbox.com','spambox.us','mailcatch.com','inboxkitten.com','1secmail.com','tmpmail.org','getairmail.com'];
 foreach($bad as $b){if($d===$b||substr($d,-strlen($b)-1)==='.'.$b)return true;}return false;}
/* 5. Registration: honeypot + min fill time + disposable */
add_action('register_form',function(){echo '<p style="position:absolute;left:-9999px" aria-hidden="true"><label>Leave empty<input type="text" name="catx_hp" tabindex="-1" autocomplete="off"></label></p><input type="hidden" name="catx_ts" value="'.time().'">';});
add_filter('registration_errors',function($err,$login,$email){
 if(!empty($_POST['catx_hp']))$err->add('spam','Registration failed.');
 if(isset($_POST['catx_ts'])&&time()-(int)$_POST['catx_ts']<3)$err->add('spam','Please take a moment and try again.');
 if(catx_as_disposable($email))$err->add('disposable','Please use a permanent email address.');
 if(!catx_as_hit('reg',5,HOUR_IN_SECONDS))$err->add('rate','Too many sign-ups from your network. Try later.');
 return $err;},10,3);
/* 6. All front-end guest forms: JS-injected honeypot + time, checked only when marker present */
add_action('wp_footer',function(){if(is_user_logged_in())return;?>
<script>(function(){var t0=Date.now(),t=Math.floor(t0/1000);function up(){document.querySelectorAll('input[name=catx_el]').forEach(function(i){i.value=Date.now()-t0})}document.querySelectorAll('form').forEach(function(f){if((f.method||'').toLowerCase()!=='post'||f.querySelector('[name=catx_hp]'))return;var h=document.createElement('div');h.style.cssText='position:absolute;left:-9999px';h.setAttribute('aria-hidden','true');h.innerHTML='<input type="text" name="catx_hp" tabindex="-1" autocomplete="off"><input type="hidden" name="catx_ts" value="'+t+'"><input type="hidden" name="catx_el" value="0">';f.appendChild(h);});up();setInterval(up,500);['click','submit'].forEach(function(e){document.addEventListener(e,up,true)});})();</script>
<?php },99);
add_action('init',function(){
 if(($_SERVER['REQUEST_METHOD']??'')!=='POST'||is_user_logged_in()||is_admin()&&!wp_doing_ajax())return;
 $uri=$_SERVER['REQUEST_URI']??'';if(strpos($uri,'/wp-json/catx')!==false||strpos($uri,'wp-login.php')!==false||strpos($uri,'wp-cron.php')!==false)return;
 if(isset($_POST['catx_hp'])){$catx_fast=false;if(isset($_POST['catx_el'])&&is_numeric($_POST['catx_el'])&&(int)$_POST['catx_el']>0){$catx_fast=((int)$_POST['catx_el']<3000);}elseif(isset($_POST['catx_ts'])){$catx_d=time()-(int)$_POST['catx_ts'];$catx_fast=($catx_d>=0&&$catx_d<3);} /* forms-audit-20261203: time is measured in the browser (no clock mix-up); old cached pages: ignore a phone clock that is ahead */
 if($_POST['catx_hp']!==''||$catx_fast){status_header(403);exit('Sorry, that looked like spam. Please go back and try again.');}}
 $em=$_POST['email']??($_POST['user_email']??'');if($em&&catx_as_disposable($em)){status_header(403);exit('Please use a permanent email address.');}
 if(strpos($uri,'/wp-json/')===false&&!catx_as_hit('post',40,10*MINUTE_IN_SECONDS)){status_header(429);exit('Too many submissions. Please wait a few minutes.');}
},1);
