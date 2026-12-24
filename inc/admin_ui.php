<?php
// Kerangka tampilan admin. Tidak boleh dibuka langsung.
if (!defined('MBI_APP')) { http_response_code(404); exit; }

function mbi_csrf_field() { global $csrf; return '<input type="hidden" name="csrf" value="' . h($csrf) . '">'; }
function mbi_go($url) { header('Location: ' . $url); exit; }
function mbi_flash($msg, $type = 'ok') { $_SESSION['flash'] = [$type, $msg]; }
function mbi_flash_get() { $f = isset($_SESSION['flash']) ? $_SESSION['flash'] : null; unset($_SESSION['flash']); return is_array($f) ? $f : null; }

function mbi_adm_css() {
    return ':root{--ink:#111;--mute:#5c5c6b;--violet:#7C3AED;--blue:#2F5BFF;--line:#E8E8F0;--tint:#F7F7FC;--red:#b42318;--green:#15803d;--amber:#b45309}'
    . '*{box-sizing:border-box}body{margin:0;background:var(--tint);color:var(--ink);font:15px/1.55 system-ui,-apple-system,"Segoe UI",sans-serif}'
    . '.wrap{max-width:1080px;margin:0 auto;padding:24px 20px 70px}h1{font-size:22px;margin:0}h2{font-size:16px;margin:0 0 12px}h3{font-size:14px;margin:18px 0 8px}'
    . '.top{display:flex;justify-content:space-between;align-items:center;gap:12px;margin-bottom:14px;flex-wrap:wrap}'
    . '.card{background:#fff;border:1px solid var(--line);border-radius:14px;padding:20px;margin-bottom:16px}'
    . '.stats{display:grid;grid-template-columns:repeat(4,1fr);gap:12px;margin-bottom:16px}.stats .card{margin:0}'
    . '.stat b{display:block;font-size:28px;letter-spacing:-.02em}.stat span{color:var(--mute);font-size:13px}'
    . '.bars{display:flex;align-items:flex-end;gap:6px;height:90px;margin-top:6px}.bars div{flex:1;display:flex;flex-direction:column;justify-content:flex-end;align-items:center;height:100%;font-size:11px;color:var(--mute)}'
    . '.bars i{display:block;width:100%;background:var(--violet);border-radius:4px 4px 0 0;min-height:2px}'
    . 'input[type=text],input[type=password],input[type=search],input[type=url],input[type=datetime-local],select,textarea{width:100%;padding:10px 12px;border:1px solid #cfcfdc;border-radius:10px;font:inherit;background:#fff;color:var(--ink)}'
    . 'textarea{resize:vertical;min-height:80px}label{display:block;font-weight:600;margin:14px 0 6px}label small{font-weight:400;color:var(--mute)}'
    . '.btn{display:inline-block;padding:10px 18px;border-radius:999px;border:1.5px solid var(--blue);background:var(--blue);color:#fff;font-weight:600;font-size:14px;font-family:inherit;cursor:pointer;text-decoration:none;line-height:1.3}'
    . '.btn.o{background:#fff;color:var(--ink);border-color:#cfcfdc}.btn.d{background:#fff;color:var(--red);border-color:#f1c4c0;padding:5px 12px;font-size:13px}.btn.s{padding:5px 12px;font-size:13px}.btn.g{background:var(--green);border-color:var(--green)}'
    . '.err{color:var(--red);margin:12px 0 0}.ok{background:#dcfce7;color:#14532d;border-radius:10px;padding:10px 14px;margin:0 0 14px}.bad{background:#fee2e2;color:#7f1d1d;border-radius:10px;padding:10px 14px;margin:0 0 14px}'
    . '.warn{background:#fff3c4;border-radius:10px;padding:10px 14px;margin-bottom:14px}'
    . 'table{width:100%;border-collapse:collapse}th,td{text-align:left;padding:10px 8px;border-top:1px solid var(--line);vertical-align:middle}th{font-size:12px;text-transform:uppercase;letter-spacing:.06em;color:var(--mute);border-top:0}'
    . '.row{display:flex;gap:10px;flex-wrap:wrap;align-items:center;margin-bottom:14px}.row form{flex:1;min-width:220px;display:flex;gap:8px}'
    . '.pg{display:flex;gap:6px;flex-wrap:wrap;margin-top:16px}.pg a,.pg span{padding:6px 12px;border:1px solid var(--line);border-radius:8px;text-decoration:none;color:var(--ink);background:#fff}.pg span{background:var(--violet);color:#fff;border-color:var(--violet)}'
    . '.tr{display:flex;align-items:center;gap:14px}.clock{color:var(--mute);font-size:14px;font-variant-numeric:tabular-nums;text-align:right}'
    . '.mute{color:var(--mute)}.auth{max-width:380px;margin:12vh auto 0}.right{text-align:right}.inl{display:inline}'
    . '.tabs{display:flex;gap:6px;margin:0 0 18px;border-bottom:1px solid var(--line);flex-wrap:wrap}.tabs a{padding:10px 16px;text-decoration:none;color:var(--mute);font-weight:600;border-bottom:3px solid transparent;margin-bottom:-1px}.tabs a.on{color:var(--violet);border-color:var(--violet)}.tabs a:hover{color:var(--ink)}.tabs .sp{flex:1}'
    . '.badge{display:inline-block;padding:2px 10px;border-radius:999px;font-size:12px;font-weight:700}.b-draft{background:#e5e7eb;color:#374151}.b-scheduled{background:#fef3c7;color:#92400e}.b-published{background:#dcfce7;color:#166534}'
    . '.grid2{display:grid;grid-template-columns:1fr 1fr;gap:0 18px}.edit{display:grid;grid-template-columns:minmax(0,1fr) 320px;gap:18px;align-items:start}'
    . '.hint{font-size:12.5px;color:var(--mute);margin:4px 0 0}.cnt{float:right;font-weight:400;font-size:12.5px;color:var(--mute)}.cnt.good{color:var(--green)}.cnt.warn2{color:var(--amber)}'
    . '.tb{display:flex;gap:4px;flex-wrap:wrap;padding:8px;border:1px solid #cfcfdc;border-bottom:0;border-radius:10px 10px 0 0;background:var(--tint)}.tb button{border:1px solid var(--line);background:#fff;border-radius:8px;padding:5px 10px;font:600 13px system-ui;cursor:pointer;min-width:34px}.tb button:hover{border-color:var(--violet);color:var(--violet)}'
    . '.ed{min-height:380px;padding:16px 18px;border:1px solid #cfcfdc;border-radius:0 0 10px 10px;background:#fff;font-size:16.5px;line-height:1.75;outline:0}.ed:focus{border-color:var(--violet)}'
    . '.ed h2{font-size:24px;margin:22px 0 8px}.ed h3{font-size:19px;margin:18px 0 6px}.ed img{max-width:100%;height:auto;border-radius:10px}.ed blockquote{margin:14px 0;padding-left:16px;border-left:4px solid var(--violet);color:var(--mute)}.ed a{color:var(--blue)}.ed:empty:before{content:attr(data-ph);color:#9a9aa8}'
    . '.serp{border:1px solid var(--line);border-radius:12px;padding:14px 16px;background:#fff;font-family:Arial,sans-serif}.serp .u{color:#1a6d3a;font-size:13px;word-break:break-all}.serp .t{color:#1a0dab;font-size:19px;line-height:1.3;margin:2px 0 3px}.serp .d{color:#4d5156;font-size:13.5px;line-height:1.5}'
    . '.chk{list-style:none;margin:0;padding:0}.chk li{padding:5px 0 5px 26px;position:relative;font-size:13.5px;border-top:1px solid var(--line)}.chk li:first-child{border:0}.chk li:before{content:"";position:absolute;left:2px;top:9px;width:14px;height:14px;border-radius:50%;background:#d1d5db}.chk li.ok2:before{background:var(--green)}.chk li.no:before{background:var(--red)}.chk li.mid:before{background:#f59e0b}'
    . '.score{font-size:30px;font-weight:700;letter-spacing:-.02em}.cover-prev{max-width:100%;border-radius:10px;border:1px solid var(--line);display:block;margin-top:8px}'
    . '.sticky{position:sticky;top:12px}.actions{display:flex;gap:8px;flex-wrap:wrap;margin-top:16px}code{background:var(--tint);padding:1px 6px;border-radius:6px;font-size:13px}fieldset{border:0;padding:0;margin:0}'
    . '@media(max-width:860px){.edit{grid-template-columns:1fr}.grid2{grid-template-columns:1fr}.sticky{position:static}}'
    . '@media(max-width:700px){.stats{grid-template-columns:1fr 1fr}.src{display:none}}';
}
function mbi_page_head($title) {
    echo '<!DOCTYPE html><html lang="id"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">'
       . '<meta name="robots" content="noindex,nofollow"><link rel="icon" href="/favicon.svg" type="image/svg+xml"><link rel="icon" href="/favicon.ico" sizes="48x48"><link rel="icon" href="/icon-192.png" type="image/png" sizes="192x192"><link rel="apple-touch-icon" href="/apple-touch-icon.png"><title>' . h($title) . '</title><style>'
       . mbi_adm_css() . '</style></head><body>';
}
function mbi_page_auth($setup, $err, $csrf) {
    mbi_page_head($setup ? 'Buat password admin' : 'Masuk admin');
    echo '<div class="auth card"><h1>' . ($setup ? 'Buat password admin' : 'Masuk') . '</h1>';
    echo '<p class="mute">mediabranding.id · Admin</p><form method="post" autocomplete="off">';
    echo '<input type="hidden" name="csrf" value="' . h($csrf) . '"><input type="hidden" name="action" value="' . ($setup ? 'setup' : 'login') . '">';
    echo '<label for="pw">Password' . ($setup ? ' (minimal 10 karakter)' : '') . '</label><input id="pw" type="password" name="pw" required autofocus autocomplete="' . ($setup ? 'new-password' : 'current-password') . '">';
    if ($setup) echo '<label for="pw2">Ulangi password</label><input id="pw2" type="password" name="pw2" required autocomplete="new-password">';
    if ($err !== '') echo '<p class="err" role="alert">' . h($err) . '</p>';
    echo '<p style="margin:18px 0 0"><button class="btn" type="submit">' . ($setup ? 'Simpan & masuk' : 'Masuk') . '</button></p></form></div></body></html>';
}
function mbi_shell_start($title, $active) {
    mbi_page_head($title . ' · mediabranding.id');
    $tabs = ['leads' => ['Leads', '/admin/'], 'posts' => ['Artikel', '/admin/?m=posts'], 'cats' => ['Kategori Blog', '/admin/?m=cats'], 'seo' => ['SEO', '/admin/?m=seo'], 'checkup' => ['Checkup', '/admin/?m=checkup']];
    if ($active === 'post') $active = 'posts';
    echo '<div class="wrap"><div class="top"><h1>' . h($title) . '</h1><div class="tr">'
       . '<span class="clock" id="clock" title="Waktu Indonesia Barat (WIB)">' . h(mbi_fmt(date('c'))) . ' WIB</span>'
       . '<form method="post">' . mbi_csrf_field() . '<input type="hidden" name="action" value="logout"><button class="btn o" type="submit">Keluar</button></form></div></div>';
    echo '<nav class="tabs" aria-label="Menu admin">';
    foreach ($tabs as $k => $t) echo '<a href="' . h($t[1]) . '"' . ($k === $active ? ' class="on" aria-current="page"' : '') . '>' . h($t[0]) . '</a>';
    echo '<span class="sp"></span><a href="/" target="_blank" rel="noopener">Lihat situs ↗</a></nav>';
    if (!is_writable(mbi_dir())) echo '<div class="warn">Folder data tidak bisa ditulis. Perubahan tidak akan tersimpan.</div>';
    $f = mbi_flash_get();
    if ($f) echo '<p class="' . ($f[0] === 'ok' ? 'ok' : 'bad') . '" role="status">' . h($f[1]) . '</p>';
}
function mbi_shell_end() {
    echo '</div><script>(function(){var el=document.getElementById("clock");if(!el||!window.Intl)return;'
       . 'var f=new Intl.DateTimeFormat("id-ID",{timeZone:"Asia/Jakarta",weekday:"long",day:"numeric",month:"short",year:"numeric",hour:"2-digit",minute:"2-digit",second:"2-digit",hour12:false});'
       . 'function tick(){var o={},p=f.formatToParts(new Date());for(var i=0;i<p.length;i++)o[p[i].type]=p[i].value;'
       . 'el.textContent=o.weekday+", "+o.day+" "+o.month+" "+o.year+" · "+o.hour+":"+o.minute+":"+o.second+" WIB"}'
       . 'tick();setInterval(tick,1000)})();</script></body></html>';
}
