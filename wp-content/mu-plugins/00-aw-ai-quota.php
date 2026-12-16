<?php
/* Plugin Name: Durable AI daily quota (Melbourne day, per subject). 88flirt-style MariaDB reserve.
   Undo: delete this file; optional DROP TABLE {$wpdb->prefix}ai_quota_daily. */
if (!defined('ABSPATH')) exit;

function aw_aiq_day() {
  return (new DateTimeImmutable('now', new DateTimeZone('Australia/Melbourne')))->format('Y-m-d');
}

function aw_aiq_table() {
  global $wpdb;
  return $wpdb->prefix . 'ai_quota_daily';
}

function aw_aiq_install() {
  global $wpdb;
  if (get_option('aw_aiq_table_ok')) return aw_aiq_table();
  $t = aw_aiq_table();
  $wpdb->query("CREATE TABLE IF NOT EXISTS `$t` (
    day DATE NOT NULL,
    subject VARCHAR(64) NOT NULL,
    used INT NOT NULL DEFAULT 0,
    updated_at DATETIME NOT NULL,
    PRIMARY KEY (day, subject)
  ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
  update_option('aw_aiq_table_ok', 1, true);
  return $t;
}

function aw_aiq_peek($subject) {
  global $wpdb;
  $t = aw_aiq_install();
  $v = $wpdb->get_var($wpdb->prepare("SELECT used FROM `$t` WHERE day=%s AND subject=%s", aw_aiq_day(), $subject));
  return (int) $v;
}

function aw_aiq_reserve($subject, $cap) {
  global $wpdb;
  $t = aw_aiq_install();
  $day = aw_aiq_day();
  $now = gmdate('Y-m-d H:i:s');
  $cap = (int) $cap;
  $wpdb->query($wpdb->prepare(
    "INSERT IGNORE INTO `$t` (day,subject,used,updated_at) VALUES (%s,%s,0,%s)",
    $day, $subject, $now
  ));
  $n = $wpdb->query($wpdb->prepare(
    "UPDATE `$t` SET used=used+1, updated_at=%s WHERE day=%s AND subject=%s AND used<%d",
    $now, $day, $subject, $cap
  ));
  return $n === 1;
}
