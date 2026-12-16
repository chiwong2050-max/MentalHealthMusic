<?php
// mentalhealthmusic.app near search from our own DB (t1780). Coordinates are rounded to 2 dp and never logged/saved.
header('Content-Type: application/json'); header('Cache-Control: public, max-age=3600'); header('X-Robots-Tag: noindex');
try{ $d=new PDO('sqlite:'.dirname(__DIR__).'/private/services.sqlite',null,null,[PDO::ATTR_TIMEOUT=>2]); }catch(Exception $e){ http_response_code(503); echo '{"items":[]}'; exit; }
$place=null; $cc=strtoupper(preg_replace('/[^a-z]/i','',$_GET['cc']??''));
if(isset($_GET['q'])){ $q=trim(mb_substr((string)$_GET['q'],0,80)); $q=preg_split('/,/',$q)[0];
  $sl=trim(preg_replace('/[^a-z0-9]+/','-',strtolower(iconv('UTF-8','ASCII//TRANSLIT//IGNORE',$q))),'-');
  $s=$d->prepare('select name,lat,lon,cc from places where slug=? order by (cc=?) desc, pop desc limit 1'); $s->execute([$sl,$cc]); $p=$s->fetch(PDO::FETCH_ASSOC);
  if(!$p){ $s=$d->prepare('select name,lat,lon,cc from places where slug like ? order by (cc=?) desc, pop desc limit 1'); $s->execute([$sl.'%',$cc]); $p=$s->fetch(PDO::FETCH_ASSOC); }
  if(!$p){ echo json_encode(['items'=>[],'msg'=>'not found']); exit; }
  $lat=(float)$p['lat']; $lon=(float)$p['lon']; $place=$p['name'];
} else { $lat=round((float)($_GET['lat']??0),2); $lon=round((float)($_GET['lon']??0),2); }
$out=[];
foreach([25,80,200] as $km){ $dl=$km/111; $dn=$km/(111*max(0.1,cos(deg2rad($lat))));
  $s=$d->prepare('select name,kind,addr,phone,website,lat,lon from services where hidden=0 and lat between ? and ? and lon between ? and ?'); $s->execute([$lat-$dl,$lat+$dl,$lon-$dn,$lon+$dn]);
  $out=[]; foreach($s as $x){ $k=hypot(($x['lat']-$lat)*111,($x['lon']-$lon)*111*cos(deg2rad($lat))); if($k<=$km) $out[]=['n'=>$x['name'],'k'=>ucfirst($x['kind']),'a'=>$x['addr'],'p'=>$x['phone'],'w'=>$x['website'],'la'=>round($x['lat'],5),'lo'=>round($x['lon'],5),'d'=>round($k,1)]; }
  if(count($out)>=5) break; }
usort($out,fn($a,$b)=>$a['d']<=>$b['d']);
echo json_encode(['place'=>$place,'items'=>array_slice($out,0,40)]);
