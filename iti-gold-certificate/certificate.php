<?php
/* certificate.php – gold A4 portrait certificate template
   Expects: $cert = ['name','course','university','start_date','end_date'], $qrSrc (QR image URL / data-URI)
   and $verifyUrl (the full verify link the QR points to, e.g. http://localhost/iti-certificate-system/public/verify.php?no=ITI-GAL-2026-0001)
   Adjust $base to wherever the "assets" folder is served from. */
$base = $base ?? '';   // e.g. '/iti-certificate-system/public/'
// text shown under the QR: link without http(s):// and without ?query (so no certificate ID is printed)
$verifyLabel = preg_replace('#^https?://#i','', strtok($verifyUrl ?? '', '?'));
function e($v){ return htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8'); }
function ordinal_sup($d){ $d=(int)$d; $s=($d%100>=11&&$d%100<=13)?'th':[1=>'st',2=>'nd',3=>'rd'][$d%10]??'th'; return $d.'<sup>'.$s.'</sup>'; }
function title_case($s){
  $small=['of','and','the','for','in','at','on'];
  $w=explode(' ',mb_strtolower(trim($s)));
  foreach($w as $i=>$x){ if($i>0 && in_array($x,$small,true)) continue; $w[$i]=mb_strtoupper(mb_substr($x,0,1)).mb_substr($x,1); }
  return implode(' ',$w);
}
function date_range_html($start,$end){
  $a=new DateTime($start); $b=new DateTime($end);
  if($a==$b)                          return 'On '.ordinal_sup($a->format('j')).' '.$a->format('F Y');
  if($a->format('Ym')===$b->format('Ym')) return 'From '.ordinal_sup($a->format('j')).' to '.ordinal_sup($b->format('j')).' '.$b->format('F Y');
  return 'From '.ordinal_sup($a->format('j')).' '.$a->format('F Y').' to '.ordinal_sup($b->format('j')).' '.$b->format('F Y');
}
?>
<link rel="stylesheet" href="<?= e($base) ?>certificate.css">
<div class="cert-page">
  <img class="cert-border" src="<?= e($base) ?>assets/border-gold-a4.png" alt="">
  <img class="cert-watermark" src="<?= e($base) ?>assets/watermark.png" alt="">

  <div class="cert-content">
    <div class="cert-logos">
      <img class="logo-side"   src="<?= e($base) ?>assets/logo-irrigation.jpg" alt="Irrigation Department">
      <img class="logo-emblem" src="<?= e($base) ?>assets/emblem.jpg"          alt="Emblem of Sri Lanka">
      <img class="logo-side"   src="<?= e($base) ?>assets/logo-iti.jpg"        alt="ITI">
    </div>

    <h1 class="cert-institute">Irrigation Training Institute<span>Galgamuwa</span></h1>
    <div class="orn"></div>

    <h2 class="cert-title gold-text">Certificate</h2>
    <div class="cert-subtitle">of Completion</div>

    <div class="cert-body">
      <p class="lead">This is to certify that</p>
      <p class="name gold-text"><?= e($cert['name']) ?></p>
      <div class="name-line"></div>
      <p class="sub">Successfully completed the</p>
      <p class="course"><?= e($cert['course']) ?></p>
      <p class="text-b">Conducted at this Institute</p>
      <p class="text-i">for the students of</p>
      <p class="univ"><?= e(title_case($cert['university'])) ?></p>
      <p><span class="dates"><?= date_range_html($cert['start_date'],$cert['end_date']) ?></span></p>
    </div>
  </div>

  <div class="cert-footer">
    <div class="sign-block">
      <div class="sign-line"></div>
      <b>Eng. P. Rasikaran</b>
      <span class="role">Director</span>
      <span class="org">Irrigation Training Institute<br>Irrigation Department<br>Galgamuwa</span>
    </div>
    <div class="qr-block">
      <div class="qr-frame"><img src="<?= e($qrSrc) ?>" alt="QR"></div>
      <span class="scan">Scan to verify</span>
      <span class="verify-link"><?= str_replace('/','/<wbr>',e($verifyLabel)) ?></span>
    </div>
    <div class="seal-block"><img src="<?= e($base) ?>assets/seal.png" alt="Seal"></div>
  </div>
</div>
