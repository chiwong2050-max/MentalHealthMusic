<?php
/* Plugin Name: Still-listening pause (60 min, no interaction). Undo: delete this file and /aw-still-listen.js */
if (!defined('ABSPATH')) exit;
add_action('wp_enqueue_scripts', function () {
  $f = rtrim(ABSPATH, '/') . '/aw-still-listen.js';
  if (!is_file($f)) return;
  wp_enqueue_script('aw-still-listen', home_url('/aw-still-listen.js'), [], (string) filemtime($f), true);
}, 80);
