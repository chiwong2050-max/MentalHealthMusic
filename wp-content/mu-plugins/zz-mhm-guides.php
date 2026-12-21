<?php
/* Plugin Name: mentalhealthmusic guides - "What to do" step-by-step guides. Delete this file to undo. Content summarised from public guidance; sources linked on each page. Checked 3 Nov 2026. */
function mhm_guides(){ return [
 'for-you'=>['If you are struggling','Simple steps for looking after yourself when things feel hard.',[
  'If you might act on thoughts of harming yourself, or you are in danger, call your local emergency number or a crisis line now (listed at the top of this page).',
  'Tell one person you trust how you are feeling: a friend, family member, teacher or workmate. You do not have to explain everything.',
  'Ground yourself in the moment: slow your breathing, notice what you can see, hear and feel around you.',
  'Look after the basics: sleep, regular meals, water, some movement and time outside if you can.',
  'Do small things you value, even for a few minutes: music, a walk, calling someone, a hobby.',
  'Cut back on alcohol and other drugs. They can make low or anxious feelings worse.',
  'If feelings last more than a couple of weeks or get in the way of daily life, see a GP (family doctor) or a counsellor. See the "Finding a GP or counsellor" guide.'],
  [['WHO: Doing What Matters in Times of Stress','https://www.who.int/publications/i/item/9789240003927'],['NHS Every Mind Matters','https://www.nhs.uk/every-mind-matters/'],['NHS: Mental health','https://www.nhs.uk/mental-health/']]],
 'family-friends'=>['Helping a friend or family member','How to start a conversation with someone who is struggling.',[
  'Get ready: pick a private, relaxed time and make sure you have time to listen.',
  'Ask: say what you have noticed and ask how they are, for example "You seem a bit down lately. How are you going?"',
  'Listen: let them talk without judging or rushing to fix things. Repeat back what you heard so they feel understood.',
  'Encourage action: gently suggest talking to a GP, counsellor or helpline, and offer to help them book or go along.',
  'Check in: follow up in a few days. Keep being there, even if they were not ready to talk the first time.',
  'If they talk about suicide, ask them directly if they are thinking about it. Asking does not put the idea in their head. If they are in immediate danger, stay with them (if it is safe) and call your local emergency number or a crisis line together.',
  'You do not have to do this alone. Crisis lines also help people who are worried about someone else.'],
  [['R U OK?: How to ask','https://www.ruok.org.au/how-to-ask'],['Beyond Blue: Supporting someone','https://www.beyondblue.org.au/mental-health/supporting-someone'],['988 Lifeline: Help someone else','https://988lifeline.org/help-someone-else/']]],
 'when-to-call'=>['When to call a crisis line','You do not need to be "bad enough" to call.',[
  'Call your local emergency number straight away if someone has hurt themselves, is in immediate danger, or you cannot keep them safe.',
  'Call a crisis line if you, or someone you know, are having thoughts of suicide or self-harm.',
  'Call if you feel overwhelmed, panicky or unable to cope, and need to talk to someone now.',
  'Call if you are worried about someone else and do not know what to do.',
  'Calls are free or low cost in many countries and confidential. You can also use text or chat services where available.'],
  [['988 Lifeline: Help someone else','https://988lifeline.org/help-someone-else/'],['NHS: Mental health','https://www.nhs.uk/mental-health/']]],
 'carers'=>['Self-care for carers and helpers','Supporting someone is easier when you look after yourself too.',[
  'Notice your own stress: tiredness, irritability, poor sleep or feeling alone are common signs.',
  'Keep some time for yourself each week: rest, movement, friends, things you enjoy.',
  'Set limits. It is okay to say what you can and cannot do, and to share the load with others.',
  'Talk to someone about how you are going: a friend, a support group, a GP or a carer service.',
  'Find out about carer support where you live, such as respite, advice and carer payments.',
  'If you are struggling yourself, the crisis lines on this page are for you too.'],
  [['NHS: Support for carers','https://www.nhs.uk/conditions/social-care-and-support-guide/support-and-benefits-for-carers/'],['Carer Gateway (Australia)','https://www.carergateway.gov.au/'],['WHO: Doing What Matters in Times of Stress','https://www.who.int/publications/i/item/9789240003927']]],
 'find-a-gp'=>['Finding a GP or counsellor','How to get ongoing help, step by step.',[
  'Start with a GP (family doctor) if you can. They can check your health, talk through options and refer you to a psychologist or counsellor.',
  'Book a longer appointment if possible, and say it is about your mental health.',
  'Write down a few notes first: how you have been feeling, for how long, and what you want help with.',
  'Ask about free or lower-cost options. Many countries have public mental health services, and some counsellors offer reduced fees.',
  'Use official service finders: Australia: healthdirect service finder. UK: NHS mental health services. US: NIMH "Find help". Or use "Help near me" in this app.',
  'If the first person is not a good fit, it is okay to try someone else.'],
  [['healthdirect: Find a health service (AU)','https://www.healthdirect.gov.au/australian-health-services'],['NHS: Mental health','https://www.nhs.uk/mental-health/'],['NIMH: Find help (US)','https://www.nimh.nih.gov/health/find-help']]],
]; }
function mhm_guide_html($slug,$cc){
  $G=mhm_guides(); $h='<section class="pad"><nav class="muted small" aria-label="Breadcrumb" style="margin:2px 0 8px"><a href="/">Home</a> › '.($slug===''?'<span>What to do</span>':'<a href="/guides/">What to do</a> › <span>'.esc_html($G[$slug][0]).'</span>').'</nav>'.mhm2_lines_html($cc);
  if($slug===''){ $h.='<h1>What to do</h1><p>Simple step-by-step guides based on public health guidance.</p><ul class="lines">';
    foreach($G as $k=>$g) $h.='<li><a href="/guides/'.$k.'/"><b>'.esc_html($g[0]).'</b></a><br><small>'.esc_html($g[1]).'</small></li>'; $h.='</ul>'; }
  else { $g=$G[$slug]; $h.='<h1>'.esc_html($g[0]).'</h1><p>'.esc_html($g[1]).'</p><ol class="steps">'; foreach($g[2] as $s) $h.='<li>'.esc_html($s).'</li>'; $h.='</ol><h2>Sources</h2><ul>';
    foreach($g[3] as $s) $h.='<li><a href="'.esc_url($s[1]).'" target="_blank" rel="noopener">'.esc_html($s[0]).'</a></li>'; $h.='</ul><p><small>Summarised from the sources above, checked 3 Nov 2026.</small></p><p><a href="/guides/">All guides</a></p>'; }
  return $h.'<div class="gentle"><p>This is general information, not medical advice. If you are in danger, call your local emergency number.</p></div><style>.steps li{margin:.6em 0;line-height:1.5}</style></section>'; }
