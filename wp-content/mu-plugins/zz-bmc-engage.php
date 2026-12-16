<?php /* ListenAudio engagement support prompt (undo: delete this file) */
add_action('wp_footer',function(){ if(is_admin())return; $f=__DIR__.'/la-assets/bmc-engage.js'; echo '<script src="/wp-content/mu-plugins/la-assets/bmc-engage.js?v='.@filemtime($f).'" defer></script>'; },99);
