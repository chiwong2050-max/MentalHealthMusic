<?php
/* Plugin Name: Mental Health Music AI Q&A (Yahoo Answers-style, t2571u). Undo: delete this file. */
if (!defined('ABSPATH')) exit;
require_once '/usr/share/aw-qa/ask-lib.php';
awqa_boot([
  'id' => 'mhm',
  'cpt' => 'mhm_qa',
  'slug' => 'mentalhealthmusic-questions',
  'ask_path' => 'ask-mentalhealthmusic',
  'shortcode' => 'mhm_ask',
  'site_name' => 'Mental Health Music',
  'render' => 'mhm',
  'archive_title' => 'Questions about music and feeling better',
  'archive_intro' => 'Ask a general question about using music for comfort. This is not therapy or medical advice. If you are in crisis, please use the help lines first. A person reviews each post before it may appear publicly.',
  'form_title' => 'Ask a question',
  'sys' => 'You answer visitor questions for Mental Health Music, a free family-friendly music app for comfort (not treatment). Rules: Music can be a comfort, but it does not diagnose, treat, cure or prevent any illness. Never give medical, psychiatric or medication advice, doses, or emergency instructions beyond “call local emergency services or a crisis line”. Never invent statistics or research findings. If someone is in crisis, tell them gently to contact emergency services or a local helpline (and the site /help/ page). Keep the tone kind, calm and non-judgemental. Suggest talking to a GP or qualified professional for health concerns.',
  'crisis_html' => '<div class="awqa-crisis"><b>You matter.</b> If you are thinking about suicide or hurting yourself, or you are in danger, talk to someone now. Call your local emergency number (000 Australia, 111 New Zealand, 999 UK, 911 US/Canada, 112 Europe) or see <a href="/help/">Need help now?</a> for crisis lines. <a href="https://findahelpline.com/" target="_blank" rel="noopener">findahelpline.com</a> lists helplines by country.</div>',
  'note_html' => '<p class="awqa-note">Answers are general information for comfort only. They are not medical, psychological or counselling advice, and this site is not a crisis service. If you are struggling, please talk to a GP, a mental health professional, or someone you trust.</p>',
]);
