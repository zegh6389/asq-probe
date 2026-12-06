<?php
$f = '/home/u408967787/domains/asksquirrel.tech/public_html/tools/prospector.html';
$src = @file_get_contents($f);
if ($src === false) { echo json_encode(['error' => 'read_failed']); exit; }
$out = ['bytes_before' => strlen($src), 'sha_before' => hash('sha256', $src)];
$out['has_geolocate'] = substr_count($src, 'function PSX_geolocate(btn,onCity){');
$out['has_usemylocation'] = substr_count($src, 'function PSX_useMyLocation(');
$out['data_location_count'] = substr_count($src, 'data.location');
if ($out['has_geolocate'] !== 1 || $out['has_usemylocation'] !== 1) {
    echo json_encode($out + ['error' => 'markers']); exit;
}
$newfn = <<<'JS'
// Fill the Location field from the visitor's geolocation on an explicit tap.
// Google's Geocoding reply carries results[].address_components (there is no
// top-level `location` field), so derive "City, ST" from the first usable result.
function PSX_cityFromRevGeo(data){
  try{
    const results=(data&&Array.isArray(data.results))?data.results:[];
    for(const r of results){
      const comps=Array.isArray(r.address_components)?r.address_components:[];
      const get=function(t){for(const c of comps){if(c&&Array.isArray(c.types)&&c.types.indexOf(t)!==-1)return c;}return null;};
      const pick=function(t){const c=get(t);return c?(c.long_name||''):'';};
      const country=pick('country');
      let city=pick('locality')||pick('postal_town')||pick('sublocality_level_1')||pick('administrative_area_level_3');
      if(!city){city=pick('administrative_area_level_2').replace(/\s+(County|Parish|Borough)$/i,'');}
      if(city){
        const a1=get('administrative_area_level_1');
        const region=a1?((a1.short_name||a1.long_name)||''):'';
        if(region&&(country==='United States'||country==='Canada'))return city+', '+region;
        return city;
      }
      if(r.formatted_address)return r.formatted_address;
    }
  }catch(e){}
  return '';
}
function PSX_geolocate(btn,onCity){
  if(!navigator.geolocation){showToast("Location isn't available on this device");return;}
  const orig=btn?btn.innerHTML:'';
  if(btn){btn.disabled=true;btn.innerHTML='<i class="ti ti-loader-2 ti-spin"></i> Locating…';}
  const restore=function(){if(btn){btn.disabled=false;btn.innerHTML=orig;}};
  navigator.geolocation.getCurrentPosition(async function(pos){
    try{
      const {latitude,longitude}=pos.coords;
      const data=await proxyGet({action:'revgeocode',latlng:latitude.toFixed(5)+','+longitude.toFixed(5)});
      const city=PSX_cityFromRevGeo(data);
      if(city){onCity(city);showToast('📍 '+city);}
      else showToast("Couldn't pin your city — type it in");
    }catch(e){showToast("Couldn't get your location");}
    restore();
  },function(err){
    restore();
    if(err&&err.code===1)showToast('Location permission denied — allow location for this site and retry');
    else if(err&&err.code===3)showToast('Location timed out — try again');
    else showToast("Couldn't get your location");
  },{enableHighAccuracy:false,timeout:10000,maximumAge:600000});
}
JS;
$start = strpos($src, 'function PSX_geolocate(btn,onCity){');
$end = strpos($src, 'function PSX_useMyLocation(', $start);
$pre = substr($src, 0, $start);
$pre = preg_replace('~// Fill the Location field[^\n]*\n$~', '', $pre);
$new = $pre . $newfn . "\n" . substr($src, $end);
$bak = $f . '.bak-' . date('Ymd-His');
file_put_contents($bak, $src); @chmod($bak, 0644);
$tmp = $f . '.tmp' . bin2hex(random_bytes(4));
$ok = (file_put_contents($tmp, $new) !== false);
if ($ok) { @chmod($tmp, 0644); $ok = rename($tmp, $f); }
if (!$ok) { @unlink($tmp); echo json_encode($out + ['error' => 'write_failed']); exit; }
$after = file_get_contents($f);
$out['bytes_after'] = strlen($after);
$out['sha_after'] = hash('sha256', $after);
$out['verify_city_fn'] = substr_count($after, 'function PSX_cityFromRevGeo(data){');
$out['verify_data_location'] = substr_count($after, 'data.location');
$out['verify_address_components'] = substr_count($after, 'address_components');
$out['backup'] = basename($bak);
$out['ok'] = ($out['verify_city_fn'] === 1 && $out['verify_data_location'] === 0);
echo json_encode($out);
