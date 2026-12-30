<?php
// Aktuelles bearbeiten – Bernhard Kropf GmbH
// 1) Hier ein Passwort mit mindestens 10 Zeichen eintragen. Solange es leer ist, kann nichts gespeichert werden.
const PASSWORT = 'd4a550d1fb914a55b6';

const DIR = __DIR__ . '/data';
const FILE = DIR . '/aktuelles.json';

function antwort($code, $d) {
    http_response_code($code);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($d, JSON_UNESCAPED_UNICODE);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (strlen(PASSWORT) < 10) antwort(403, ['fehler' => 'In bearbeiten.php ist noch kein Passwort (mind. 10 Zeichen) eingetragen.']);
    if (!is_dir(DIR) && !@mkdir(DIR, 0755)) antwort(500, ['fehler' => 'Der Ordner «data» kann nicht angelegt werden.']);
    $in = json_decode(file_get_contents('php://input'), true);
    if (!is_array($in)) antwort(400, ['fehler' => 'Die Daten sind zu gross oder unvollständig.']);

    // Höchstens 10 Fehlversuche pro 15 Minuten und Adresse
    $sperre = DIR . '/.versuche-' . md5($_SERVER['REMOTE_ADDR'] ?? '');
    $v = is_file($sperre) && time() - filemtime($sperre) < 900 ? (int)file_get_contents($sperre) : 0;
    if ($v >= 10) antwort(429, ['fehler' => 'Zu viele Fehlversuche. Bitte in 15 Minuten nochmals versuchen.']);
    if (!hash_equals(PASSWORT, (string)($in['passwort'] ?? ''))) {
        file_put_contents($sperre, $v + 1);
        sleep(1);
        antwort(403, ['fehler' => 'Falsches Passwort.']);
    }
    @unlink($sperre);
    if (($in['aktion'] ?? '') === 'login') antwort(200, ['ok' => true]);
    if (!isset($in['posts']) || !is_array($in['posts']) || count($in['posts']) > 30) antwort(400, ['fehler' => 'Höchstens 30 Beiträge möglich.']);

    $posts = [];
    foreach ($in['posts'] as $p) {
        $img = (string)($p['img'] ?? '');
        if (strpos($img, 'data:image/jpeg;base64,') === 0) {
            $bin = base64_decode(substr($img, 23), true);
            $info = $bin !== false && strlen($bin) < 2000000 ? @getimagesizefromstring($bin) : false;
            if (!$info || $info[2] !== IMAGETYPE_JPEG) antwort(400, ['fehler' => 'Ein Foto konnte nicht gelesen werden.']);
            $name = 'foto-' . substr(sha1($bin), 0, 16) . '.jpg';
            if (file_put_contents(DIR . '/' . $name, $bin) === false) antwort(500, ['fehler' => 'Foto konnte nicht gespeichert werden.']);
            $img = 'data/' . $name;
        } elseif (!preg_match('~^(data/foto-[0-9a-f]{16}\.jpg|slot:news[123])?$~', $img)) {
            $img = '';
        }
        $posts[] = [
            'title' => substr(trim((string)($p['title'] ?? '')), 0, 200),
            'text'  => substr(trim((string)($p['text'] ?? '')), 0, 6000),
            'date'  => preg_match('/^\d{4}-\d\d-\d\d$/', (string)($p['date'] ?? '')) ? $p['date'] : '',
            'img'   => $img,
        ];
    }
    $json = json_encode(['posts' => $posts], JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE);
    if (file_put_contents(FILE, $json, LOCK_EX) === false) antwort(500, ['fehler' => 'Speichern fehlgeschlagen (Schreibrechte prüfen).']);
    foreach (glob(DIR . '/foto-*.jpg') as $f) if (!in_array('data/' . basename($f), array_column($posts, 'img'), true)) @unlink($f);
    antwort(200, ['ok' => true, 'posts' => $posts]);
}
header('X-Robots-Tag: noindex');
?><!doctype html>
<html lang="de-CH"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><meta name="robots" content="noindex">
<title>Aktuelles bearbeiten</title>
<style>
body{margin:0;font:16px/1.5 system-ui,sans-serif;background:#f7f3ee;color:#2b211c}
main{max-width:640px;margin:0 auto;padding:24px 16px 110px}
h1{font-size:1.5rem;color:#8d2323;margin:0 0 6px}
.card{background:#fff;border:1px solid #e5dbd0;border-radius:12px;padding:16px;margin-top:16px}
label{display:block;font-weight:600;font-size:.9rem;margin:10px 0 4px}
input,textarea{box-sizing:border-box;width:100%;font:inherit;padding:10px;border:1px solid #cfc2b4;border-radius:8px}
button{font:inherit;font-weight:600;padding:10px 16px;border-radius:8px;border:1px solid #cfc2b4;background:#fff;cursor:pointer}
button.p{background:#8d2323;border-color:#8d2323;color:#fff}
.row{display:flex;gap:8px;flex-wrap:wrap;margin-top:12px}
img{display:block;max-width:100%;border-radius:8px;margin-bottom:8px}
#bar{position:fixed;left:0;right:0;bottom:0;background:#fff;border-top:1px solid #e5dbd0;padding:12px 16px;display:flex;gap:12px;align-items:center;justify-content:center;flex-wrap:wrap}
[hidden]{display:none!important}
</style></head><body><main>
<h1>Aktuelles bearbeiten</h1>
<form id="login" class="card"><label for="pw">Passwort</label><input id="pw" type="password" autocomplete="current-password" required><div class="row"><button class="p">Anmelden</button></div><p id="lm" role="alert"></p></form>
<div id="edit" hidden><div class="row"><button class="p" id="neu">+ Neuer Beitrag</button><a href="index.html#aktuelles" target="_blank">Website ansehen</a></div><div id="list"></div></div>
</main>
<div id="bar" hidden><span id="st" role="status"></span><button class="p" id="save">Speichern und veröffentlichen</button></div>
<script>
var PW='',posts=[],alt={},dirty=false,$=function(i){return document.getElementById(i)};
var START=[{title:"Neues Projekt",text:"Hier erscheinen künftig Berichte zu aktuellen Baustellen und Referenzen.",date:"",img:"slot:news1"},{title:"Saisonhinweis",text:"Tipp: Dach vor dem Winter kontrollieren lassen – Rinnen, Kehlen, Schneefang.",date:"",img:"slot:news2"},{title:"Folgen Sie uns",text:"Aktuelle Bilder gibt es auf Instagram und Facebook.",date:"",img:"slot:news3"}];
function send(d){d.passwort=PW;return fetch('bearbeiten.php',{method:'POST',headers:{'Content-Type':'application/json'},body:JSON.stringify(d)}).then(function(r){return r.json().catch(function(){throw new Error('Der Server antwortet nicht richtig. Läuft PHP auf dem Hosting?')}).then(function(j){if(!r.ok)throw new Error(j.fehler);return j})})}
function el(tag,props,parent){var e=document.createElement(tag);Object.assign(e,props);if(parent)parent.appendChild(e);return e}
function change(){dirty=true;$('st').textContent='Noch nicht gespeichert'}
function draw(){var L=$('list');L.textContent='';posts.forEach(function(p,i){
 var c=el('div',{className:'card'},L),src=p.img.indexOf('slot:')==0?alt[p.img.slice(5)]:p.img;
 if(src)el('img',{src:src,alt:''},c);
 var f=el('label',{textContent:src?'Foto ersetzen':'Foto hinzufügen'},c);el('input',{type:'file',accept:'image/*',onchange:function(){if(this.files[0])shrink(this.files[0],p)}},f);
 [['title','Titel','input'],['date','Datum (freiwillig)','input'],['text','Text','textarea']].forEach(function(x){var l=el('label',{textContent:x[1]},c),e=el(x[2],{},l);if(x[0]=='date')e.type='date';if(x[0]=='text')e.rows=4;e.value=p[x[0]];e.oninput=function(){p[x[0]]=e.value;change()}});
 var r=el('div',{className:'row'},c),b=function(t,fn){el('button',{type:'button',textContent:t,onclick:fn},r)};
 if(i>0)b('↑ Nach oben',function(){posts.splice(i-1,0,posts.splice(i,1)[0]);change();draw()});
 if(i<posts.length-1)b('↓ Nach unten',function(){posts.splice(i+1,0,posts.splice(i,1)[0]);change();draw()});
 if(src)b('Foto entfernen',function(){p.img='';change();draw()});
 b('Beitrag löschen',function(){if(confirm('Diesen Beitrag wirklich löschen?')){posts.splice(i,1);change();draw()}});
})}
function shrink(file,p){var im=new Image(),u=URL.createObjectURL(file);im.onload=function(){var r=Math.min(1,1400/Math.max(im.width,im.height)),c=el('canvas',{width:Math.round(im.width*r),height:Math.round(im.height*r)}),g=c.getContext('2d');g.fillStyle='#fff';g.fillRect(0,0,c.width,c.height);g.drawImage(im,0,0,c.width,c.height);p.img=c.toDataURL('image/jpeg',.82);URL.revokeObjectURL(u);change();draw()};im.onerror=function(){alert('Dieses Foto kann nicht gelesen werden. Bitte ein JPG oder PNG wählen.')};im.src=u}
$('login').onsubmit=function(e){e.preventDefault();PW=$('pw').value;$('lm').textContent='';
 send({aktion:'login'}).then(function(){return Promise.all([
  fetch('data/aktuelles.json',{cache:'no-store'}).then(function(r){if(r.status==404)return{posts:START};if(!r.ok)throw new Error('Beiträge konnten nicht geladen werden.');return r.json()}),
  fetch('index.html').then(function(r){return r.text()}).then(function(t){var m=t.match(/<script type="application\/json" id="imgs">([\s\S]*?)<\/script>/);return m?JSON.parse(m[1]):{}}).catch(function(){return{}})])})
 .then(function(a){posts=a[0].posts;alt=a[1];$('login').hidden=true;$('edit').hidden=false;$('bar').hidden=false;draw()}).catch(function(x){$('lm').textContent=x.message})};
$('neu').onclick=function(){posts.unshift({title:'',text:'',date:new Date().toLocaleDateString('sv'),img:''});change();draw()};
$('save').onclick=function(){var b=this;b.disabled=true;$('st').textContent='Speichert …';send({posts:posts}).then(function(j){posts=j.posts;dirty=false;draw();$('st').textContent='Gespeichert ✓'}).catch(function(x){$('st').textContent=x.message}).then(function(){b.disabled=false})};
window.addEventListener('beforeunload',function(e){if(dirty){e.preventDefault();e.returnValue=''}});
</script></body></html>

