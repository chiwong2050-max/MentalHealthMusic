<?php
/* Plugin Name: mentalhealthmusic config - brand, moods, keywords, helplines, ad slots (edit here). */
if (!defined('ABSPATH')) exit;
define('MHM_BRAND', 'Mental Health Music');
define('MHM_TAGLINE', 'Songs and gentle words for how you feel. Support, not a cure.');
define('MHM_COLOR', '#5b4bb7');
define('MHM_SHOW_PLACEHOLDER_QUOTES', true);   // set false once real quote images are added
define('MHM_ADS_ENABLED', false);              // AdSense not switched on yet
define('MHM_ADSENSE_CLIENT', '');              // e.g. ca-pub-XXXX when approved
function mhm_ad_slots(){ return ['home_below_moods'=>'', 'mood_below_songs'=>'', 'songs_list_mid'=>'']; } // slot IDs, empty = off

/* Moods: slug => [label, emoji, short gentle line, keywords for the check-in box] */
function mhm_moods(){ return [
 'anxious'      =>['Anxious','😟','Slow down. One breath, one song at a time.',['anxious','anxiety','worried','worry','scared','afraid','fear','on edge','overthinking','uneasy']],
 'panicking'    =>['Panicking','🫁','You are safe right now. Breathe slowly with the music.',['panic','panicking','panicky','panic attack','cant breathe','can\'t breathe','heart racing','shaking','freaking out','losing it']],
 'sad'          =>['Sad','😢','It is okay to feel sad. You do not have to feel it alone.',['sad','down','crying','cry','heartbroken','hurt','unhappy','low','blue','depressed']],
 'grieving'     =>['Grieving','🕯️','Grief is love with nowhere to go. Be gentle with yourself.',['grief','grieving','lost someone','passed away','died','funeral','miss her','miss him','miss them','mourning','loss']],
 'stressed'     =>['Stressed','😣','Put the load down for a few minutes.',['stress','stressed','overwhelmed','pressure','busy','tense','work','deadline']],
 'angry'        =>['Angry','😤','It is okay to feel angry. Let the music take some of the heat.',['angry','anger','mad','furious','rage','pissed','annoyed','frustrated','irritated','fed up']],
 'burnt-out'    =>['Burnt out','🪫','You have been carrying a lot. Rest is allowed.',['burnt out','burned out','burnout','exhausted','drained','no energy','worn out','running on empty','done with everything']],
 'cant-sleep'   =>['Can\'t sleep','🌙','Soft sounds for a restless night.',['sleep','insomnia','awake','cant sleep','can\'t sleep','restless','night','3am']],
 'lonely'       =>['Lonely','🫂','You matter, and someone out there gets it.',['lonely','alone','isolated','no friends','nobody','no one','left out','ignored','miss people']],
 'low-self-worth'=>['Low self-worth','🌱','You are enough, just as you are today.',['worthless','not good enough','hate myself','ugly','failure','useless','not enough','self esteem','self-esteem','insecure','nobody likes me']],
 'nervous'      =>['Nervous before something','🎤','Steady breath, steady steps. You can do this.',['nervous','exam','test','interview','presentation','first day','big day','speech','performance','butterflies','date tonight']],
 'cant-focus'   =>['Can\'t focus','🎯','Clear the noise and find your flow.',['cant focus','can\'t focus','distracted','concentrate','study','studying','focus','scattered','brain fog','adhd']],
 'need-motivation'=>['Need motivation','💪','One small step is still a step.',['motivation','unmotivated','lazy','procrastinating','cant start','can\'t start','no drive','get going','push me']],
 'need-a-lift'  =>['Need a lift','🌤️','A little push to get going again.',['stuck','bored','meh','flat','need a lift','pick me up','cheer','hopeless']],
 'hopeful'      =>['Hopeful / recovering','🌅','Every small step forward counts.',['hopeful','hope','recovering','recovery','getting better','healing','better today','new start','fresh start','sober','clean']],
 'calm-grateful'=>['Calm / grateful','🌿','Hold on to this good moment.',['calm','grateful','thankful','happy','good','peaceful','relaxed','okay','fine','great','blessed']],
]; }
/* Crisis words: any match skips everything and shows the helplines panel straight away. */
function mhm_crisis_words(){ return ['suicide','suicidal','kill myself','killing myself','end my life','end it all','want to die','wanna die','self harm','self-harm','selfharm','hurt myself','cut myself','cutting myself','overdose','no reason to live','better off dead','dont want to live','don\'t want to live','not want to be here','take my life']; }
/* Helplines (verified on official sites 30 Oct 2026). */
function mhm_helplines(){ return [
 ['Emergency (Australia)','000','tel:000','Police, ambulance, fire - if life is in danger',''],
 ['Lifeline Australia','13 11 14','tel:131114','24/7 crisis support','https://www.lifeline.org.au/'],
 ['Beyond Blue (Australia)','1300 22 4636','tel:1300224636','24/7 counselling support','https://www.beyondblue.org.au/'],
 ['Kids Helpline (Australia, ages 5-25)','1800 55 1800','tel:1800551800','24/7 for young people','https://kidshelpline.com.au/'],
 ['988 Suicide & Crisis Lifeline (USA)','988','tel:988','Call or text 988, 24/7','https://988lifeline.org/'],
 ['Samaritans (UK & Ireland)','116 123','tel:116123','Free, 24/7','https://www.samaritans.org/'],
 ['1737 Need to talk? (New Zealand)','1737','tel:1737','Call or text 1737, 24/7','https://1737.org.nz/'],
]; }
/* Text-only placeholder cards: original simple wording, NOT quotes from anyone. Shown with a "Placeholder" label. */
function mhm_placeholder_quotes(){ return [
 ['This feeling is real, and it will not last forever.',['anxious','sad','stressed']],
 ['Small steps still count as moving forward.',['need-a-lift','stressed']],
 ['Rest is not giving up. It is getting ready.',['cant-sleep','stressed']],
 ['Reaching out is a strong thing to do.',['lonely','sad']],
 ['Notice one good thing today, however small.',['calm-grateful','need-a-lift']],
]; }

/* Song counts per mood, written by /root/songs/mhm_build.py. Under 5 = soft label + noindex, 0 = hidden. */
function mhm_mood_count($s){ static $c=null; if($c===null){ $f=dirname(ABSPATH).'/private/mood_counts.json'; $c=is_readable($f)?(json_decode(file_get_contents($f),true)?:[]):false; } return $c===false?99:(int)($c[$s]??0); }
