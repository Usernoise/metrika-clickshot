<!DOCTYPE html>
<html lang="ru" data-theme="neu">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<title>ClickShot Metrika</title>
<script>
(function(){
  try{
    var stored = localStorage.getItem('clickshot:admin-theme');
    if(stored === 'classic' || stored === 'neu') document.documentElement.setAttribute('data-theme', stored);
  }catch(e){}
})();
</script>
<link rel="stylesheet" href="/admin-theme-neu.css">
<style>
@import url('https://fonts.googleapis.com/css2?family=Geologica:wght@400;500;600;700&family=JetBrains+Mono:wght@400;500&family=Onest:wght@400;500;600&display=swap');
:root{--ink:#0a0a0a;--muted:#737373;--line:#e5e5e5;--soft:#f5f5f5;--lime:#c5ff1a;--lime-soft:#f1ffcc;--danger:#b42318;--font:'Onest',sans-serif;--mono:'JetBrains Mono',monospace;--display:'Geologica',sans-serif}*{box-sizing:border-box}body.fc-app{margin:0;background:#fff;color:var(--ink);font:13px/1.5 var(--font)}button,input,select{font:inherit}button{cursor:pointer}.wrap{max-width:1280px;margin:auto;padding:0 32px}.app-nav{height:66px;border-bottom:1px solid var(--line);display:flex;align-items:center;justify-content:space-between}.brand{display:flex;align-items:center;gap:10px;font:600 15px var(--display)}.logo{width:30px;height:30px;background:var(--ink);color:var(--lime);display:grid;place-items:center;border-radius:7px;font:500 10px var(--mono);letter-spacing:-.1em}.nav-tag,.eyebrow,.label{font:500 10px var(--mono);letter-spacing:.09em;text-transform:uppercase}.nav-tag{color:var(--muted)}header{padding:48px 0 26px;display:flex;align-items:flex-end;justify-content:space-between;gap:24px;background-image:radial-gradient(#e5e5e5 .75px,transparent .75px);background-size:14px 14px;background-position:0 14px}h1,h2{font-family:var(--display);letter-spacing:-.035em}h1{font-size:38px;line-height:1;margin:8px 0 10px}.eyebrow{display:flex;align-items:center;gap:8px;color:#404040}.eyebrow:before{content:'';width:6px;height:6px;border-radius:50%;background:var(--lime);box-shadow:0 0 0 3px rgba(197,255,26,.35)}.muted{color:var(--muted);font-size:13px}.controls{display:flex;align-items:center;justify-content:flex-end;gap:7px;flex-wrap:wrap}.fc-input,select,input{border:1px solid #d4d4d4;border-radius:6px;background:#fff;padding:9px 10px;outline:none;min-height:36px}.fc-input:focus,select:focus,input:focus{border-color:var(--lime);box-shadow:0 0 0 3px rgba(197,255,26,.28)}#site{min-width:190px;font-weight:600}.fc-btn{border-radius:6px;padding:9px 12px;border:1px solid transparent;font-weight:500;min-height:36px;transition:.18s ease}.fc-btn:hover{transform:translateY(-1px)}.fc-btn-primary{background:var(--lime);border-color:var(--lime);color:#181b25}.fc-btn-outline{background:#fff;border-color:var(--line);color:#404040}.btn-delete{color:var(--danger);border-color:#f0c7c3;background:#fff}.main{padding:0 0 64px}.error{display:none;margin:0 0 16px;padding:11px 13px;border:1px solid #f0c7c3;border-radius:8px;background:#fff3f2;color:var(--danger);font:12px var(--mono)}.cards{display:grid;grid-template-columns:repeat(3,1fr);border:1px solid var(--line);border-radius:12px;overflow:hidden;margin-bottom:16px}.card{padding:17px 18px;border-right:1px solid var(--line)}.card:last-child{border:0}.label{color:#737373}.value{font:600 30px/1 var(--display);margin-top:10px;letter-spacing:-.04em}.panel{border:1px solid var(--line);border-radius:12px;background:#fff;margin-bottom:16px;min-width:0}.panel-header{display:flex;justify-content:space-between;align-items:center;padding:13px 14px;border-bottom:1px solid var(--line);gap:12px}.panel-header h2,.panel h2{font-size:15px;margin:0}.panel-header .muted{font-size:11px}.chart-panel{padding-bottom:14px}.chart{margin:20px 16px 0;height:198px;display:flex;align-items:flex-end;gap:5px;border-bottom:1px solid #d4d4d4}.bar-wrap{flex:1;min-width:3px;height:100%;display:flex;align-items:flex-end;position:relative}.bar{width:100%;min-height:2px;background:#181b25;border-radius:3px 3px 0 0;transition:background .15s}.bar-wrap:hover .bar{background:var(--lime)}.bar-wrap:hover:after{content:attr(data-tip);position:absolute;left:50%;bottom:calc(100% + 7px);transform:translateX(-50%);padding:5px 7px;background:#181b25;color:#fff;border-radius:4px;white-space:nowrap;font:10px var(--mono);z-index:3}.btn-group{border:0;border-bottom:2px solid transparent;background:transparent;color:#737373;padding:7px 8px;font:10px var(--mono);text-transform:uppercase}.btn-group.active{color:#0a0a0a;border-color:var(--lime)}.grid{display:grid;grid-template-columns:1fr 1fr;gap:16px}.grid .panel{margin:0}.table-panel{overflow:hidden}.table-panel>h2{padding:14px 14px 6px}table{width:100%;border-collapse:collapse;font-size:12px}th,td{padding:9px 14px;border-bottom:1px solid #ededed;text-align:left}tbody tr:last-child td{border-bottom:0}th{font:500 10px var(--mono);letter-spacing:.06em;text-transform:uppercase;color:#737373}th.num,td.num{text-align:right}.tech-grid{display:grid;grid-template-columns:repeat(3,1fr);gap:16px;margin-top:16px}.collection-panel{padding:16px}.settings-head{padding-bottom:12px;border-bottom:1px dashed var(--line);margin-bottom:12px}.collection-grid{display:grid;grid-template-columns:repeat(5,1fr);gap:8px}.collection-item{border:1px solid var(--line);border-radius:8px;padding:10px;display:flex;gap:8px;cursor:pointer;background:#fff;transition:border-color .15s}.collection-item:hover{border-color:#a3a3a3}.collection-item input{min-height:auto;width:15px;height:15px;margin:2px 0 0;accent-color:#a7dc00}.collection-item strong{display:block;font-size:12px}.collection-item span span{display:block;margin-top:3px;color:#737373;font-size:10px;line-height:1.35}.collection-footer{display:flex;align-items:center;justify-content:space-between;gap:12px;margin-top:12px}.collection-status{font-size:11px;color:var(--muted)}.slide-grid{display:grid;grid-template-columns:1.15fr 1fr;gap:16px;padding:16px}.cookie-config{display:grid;grid-template-columns:1fr 1fr;gap:8px}.cookie-config label{display:grid;gap:4px;font:10px var(--mono);text-transform:uppercase;color:#525252}.cookie-config input{width:100%;padding:7px 8px;min-height:32px}.cookie-config .collection-item{font:12px var(--font);text-transform:none}.cookie-config[hidden]{display:none!important}.cookie-note{background:#fafafa;border-left:3px solid var(--lime);padding:10px 11px;color:#525252;font-size:11px}.site-form{display:grid;grid-template-columns:1fr 2fr auto;gap:8px;padding:14px}.snippet-wrap{padding:14px}.snippet{padding:13px;background:#181b25;color:#efffc7;border-radius:7px;font:11px/1.55 var(--mono);word-break:break-all}.snippet-actions{display:flex;justify-content:flex-end;margin-top:9px}.btn-copy{background:var(--lime);border:0;border-radius:6px;padding:8px 11px;color:#181b25;font-weight:500}.btn-copy.copied{background:#c5ff1a}.section-title{display:flex;justify-content:space-between;align-items:center;margin:32px 0 12px}.section-title h2{font-size:18px;margin:0}.section-title span{font:10px var(--mono);color:var(--muted);text-transform:uppercase}.add-panel{margin-top:32px}.add-panel h2,.snippet-panel h2{padding:14px 14px 0}#custom-range{gap:5px;align-items:center}.footnote{text-align:center;color:#737373;font:10px var(--mono);margin-top:24px}[hidden]{display:none!important}@media(max-width:980px){.collection-grid{grid-template-columns:repeat(2,1fr)}.slide-grid{grid-template-columns:1fr}.tech-grid{grid-template-columns:1fr}.wrap{padding:0 20px}}@media(max-width:680px){header{padding-top:34px;align-items:flex-start;flex-direction:column}h1{font-size:31px}.cards,.grid,.site-form{grid-template-columns:1fr}.card{border-right:0;border-bottom:1px solid var(--line)}.card:last-child{border-bottom:0}.controls{justify-content:flex-start}.collection-grid{grid-template-columns:1fr}.collection-footer{align-items:flex-start;flex-direction:column}.cookie-config{grid-template-columns:1fr}.wrap{padding:0 14px}.app-nav{height:56px}}
</style>
<link rel="stylesheet" href="/slide-cookie-admin.css?v=20261105">
<link rel="stylesheet" href="/leads-admin.css?v=8">
<style>
.sc-preview{margin-top:12px;border:1px solid var(--line);border-radius:8px;overflow:hidden;background:#f7f7f7}.sc-preview-head{display:flex;justify-content:space-between;align-items:center;padding:7px 9px;border-bottom:1px solid var(--line);font:10px var(--mono);color:var(--muted);letter-spacing:.06em;text-transform:uppercase}.sc-preview-stage{position:relative;min-height:330px;padding:20px;display:flex;align-items:center;justify-content:center;background:rgba(10,10,10,.55);backdrop-filter:blur(3px)}.sc-preview-dialog{width:min(100%,380px);padding:32px;background:#fff;border:1px solid rgba(10,10,10,.06);border-radius:22px;box-shadow:0 32px 64px rgba(10,10,10,.14)}.sc-preview-dialog h3{margin:0 0 10px;color:var(--sc-dark,#0a0a0a);font:600 22px/1.2 var(--display);letter-spacing:-.02em;text-align:center}.sc-preview-dialog p{margin:0 0 24px;color:#525252;font:14px/1.5 var(--font);text-align:center}.sc-preview-dialog a{color:#525252;text-decoration:underline;text-underline-offset:2px}.sc-preview-track{position:relative;height:60px;overflow:hidden;border-radius:999px;background:#f5f5f5;box-shadow:inset 0 0 0 1.5px #d4d4d4}.sc-preview-progress{position:absolute;top:5px;left:5px;width:50px;height:50px;border-radius:999px;background:var(--sc-accent,#c5ff1a)}.sc-preview-track-text{position:absolute;inset:0;padding-left:46px;display:flex;align-items:center;justify-content:center;color:#404040;font:500 14px var(--font);letter-spacing:-.01em}.sc-preview-knob{position:absolute;top:5px;left:5px;display:grid;place-items:center;width:50px;height:50px;border-radius:50%;background:var(--sc-dark,#0a0a0a);color:var(--sc-accent-text,#c5ff1a);box-shadow:0 6px 18px rgba(10,10,10,.18),0 1px 2px rgba(10,10,10,.12);font-size:20px}.sc-preview.is-off{opacity:.48}.sc-preview.is-off .sc-preview-stage:after{content:'Включите Slide Cookie для показа баннера';position:absolute;inset:auto 0 10px;text-align:center;font:10px var(--mono);color:#fff}
.site-modal{position:fixed;inset:0;z-index:20;display:grid;place-items:center;padding:20px;background:rgba(10,10,10,.44);backdrop-filter:blur(3px);opacity:0;transition:opacity .2s ease}.site-modal.is-open{opacity:1}.site-modal-card{width:min(100%,460px);padding:22px;border-radius:12px;background:#fff;box-shadow:0 24px 60px rgba(10,10,10,.22);transform:translateY(10px);transition:transform .22s ease}.site-modal.is-open .site-modal-card{transform:translateY(0)}.site-modal-head{display:flex;justify-content:space-between;gap:16px;align-items:flex-start}.site-modal-head h2{font-size:24px;margin:7px 0 0}.site-modal-close{width:28px;height:28px;border:1px solid var(--line);border-radius:6px;background:#fff;color:var(--muted);font-size:21px;line-height:1}.site-modal-card>.muted{margin:14px 0 18px}.modal-field{display:grid;gap:6px;margin:12px 0;font:500 10px var(--mono);letter-spacing:.06em;text-transform:uppercase;color:#404040}.modal-field span{font:400 10px var(--font);letter-spacing:0;text-transform:none;color:var(--muted)}.site-modal-actions{display:flex;justify-content:flex-end;gap:8px;margin-top:20px}
.snippet-actions{align-items:center;gap:8px}.snippet-status{margin-right:auto;font:10px var(--mono);color:var(--muted)}.snippet-status.is-ok{color:#4b6d00}.snippet-status.is-error{color:var(--danger)}
.cards{grid-template-columns:repeat(auto-fit,minmax(0,1fr))}.cards .card:last-child{border-right:0}.collection-item.is-dependent{opacity:.48;cursor:not-allowed}.collection-item.is-dependent input{pointer-events:none}.collection-status.is-warning{color:var(--danger)}
.chart-controls{display:flex;align-items:center;justify-content:flex-end;gap:8px;min-height:30px}.chart-controls>div:last-child{display:flex;align-items:center;height:30px}.metric-switch{display:inline-flex;align-items:center;gap:2px;height:30px;padding:2px;border:1px solid var(--line);border-radius:6px;background:var(--soft)}.metric-tab{display:inline-flex;align-items:center;height:24px;border:0;border-radius:4px;padding:0 8px;background:transparent;color:var(--muted);font:500 10px var(--mono);cursor:pointer}.metric-tab.active{background:#fff;color:var(--ink);box-shadow:0 1px 3px rgba(10,10,10,.08)}.chart-controls .btn-group{display:inline-flex;align-items:center;height:30px;padding:0 9px}
@media(max-width:760px){.chart-controls{flex-wrap:wrap;gap:6px}.panel-header:has(.chart-controls){align-items:flex-start}.chart-controls>div:last-child{margin-left:auto}}@media(max-width:480px){.chart-controls{justify-content:flex-start}.chart-controls>div:last-child{margin-left:0}}
.source-filter{position:relative;font:10px var(--mono);color:var(--muted)}.source-filter summary{display:flex;align-items:center;height:30px;list-style:none;cursor:pointer;border:1px solid var(--line);border-radius:6px;padding:0 9px;background:#fff;color:var(--ink);white-space:nowrap}.source-filter summary::-webkit-details-marker{display:none}.source-filter summary:after{content:'⌄';margin-left:7px;color:var(--muted)}.source-filter[open] summary{border-color:#a3a3a3}.source-options{position:absolute;right:0;top:calc(100% + 5px);z-index:5;width:250px;padding:9px;background:#fff;border:1px solid var(--line);border-radius:7px;box-shadow:0 10px 24px rgba(10,10,10,.12)}.source-options input[type="search"]{width:100%;min-height:30px;padding:5px 7px;font-size:11px}.source-option-list{max-height:190px;overflow:auto;margin:7px -2px}.source-option{display:flex;align-items:center;gap:7px;padding:6px 5px;color:#404040;cursor:pointer}.source-option:hover{background:var(--soft)}.source-option input{width:14px;height:14px;min-height:auto;accent-color:#a7dc00}.source-filter-actions{display:flex;align-items:center;gap:5px;padding-top:7px;border-top:1px solid var(--line)}.source-filter-actions button{min-height:28px;padding:4px 7px;border:1px solid var(--line);border-radius:5px;background:#fff;font:10px var(--mono);color:var(--ink)}.source-filter-actions button:last-child{margin-left:auto;background:var(--lime);border-color:var(--lime)}.source-filter[hidden]{display:none!important}
.cookie-config select{text-transform:none}.slide-key-hint{font:400 10px var(--font);letter-spacing:0;text-transform:none;color:var(--muted)}#slide-cookie-status.is-error{color:var(--danger);font-weight:600}.cookie-config input:disabled{background:var(--soft);color:var(--muted);cursor:not-allowed}
header h1{margin-top:0}
.app-tabs{display:flex;gap:4px;margin:0 0 18px;padding:5px;border:1px solid var(--line);border-radius:10px;background:#fff;box-shadow:var(--shadow)}.app-tab{flex:1;min-height:38px;padding:8px 12px;border:0;border-radius:7px;background:transparent;color:var(--muted);font:600 11px var(--mono);letter-spacing:.04em;text-transform:uppercase}.app-tab:hover{color:var(--ink);background:var(--soft)}.app-tab.active{background:var(--ink);color:var(--lime);box-shadow:0 2px 6px rgba(16,16,15,.16)}.app-tab-panel[hidden]{display:none!important}.counter-settings-layout{display:grid;grid-template-columns:minmax(0,1.55fr) minmax(360px,.85fr);gap:18px;align-items:start}.counter-settings-primary .section-title{margin-top:0}.counter-settings-primary .collection-grid{grid-template-columns:repeat(2,minmax(0,1fr))}.counter-settings-primary .collection-item{min-height:104px}.counter-settings-sidebar{display:grid;gap:18px}.counter-settings-sidebar .snippet-panel,.counter-settings-sidebar .danger-zone{margin:0}.counter-settings-sidebar .snippet{font-size:10px}.danger-zone{border-color:#f0c7c3}.danger-zone .panel-header{border-color:#f0c7c3}.danger-zone-body{display:grid;gap:14px;padding:18px}.danger-zone-body .muted{max-width:550px}.danger-zone-body .btn-delete{justify-self:start}@media(max-width:980px){.counter-settings-layout{grid-template-columns:1fr}.counter-settings-primary .collection-grid{grid-template-columns:repeat(3,minmax(0,1fr))}}@media(max-width:640px){.app-tabs{gap:2px;padding:4px}.app-tab{min-height:36px;padding:7px 5px;font-size:9px}.counter-settings-primary .collection-grid{grid-template-columns:1fr}.danger-zone-body{align-items:stretch}.danger-zone-body .btn-delete{justify-self:stretch}}
</style>
<style media="not all">
@import url('https://fonts.googleapis.com/css2?family=Geologica:wght@400;500;600;700&family=JetBrains+Mono:wght@400;500&family=Onest:wght@400;500;600&display=swap');

:root { --ink:#10100f; --ink-700:#484842; --muted:#72726b; --line:#e5e5df; --soft:#f6f6f2; --canvas:#fbfbf8; --lime:#c5ff1a; --lime-soft:#f2ffcf; --danger:#b42318; --danger-soft:#fff1ef; --font:'Onest',sans-serif; --mono:'JetBrains Mono',monospace; --display:'Geologica',sans-serif; --shadow:0 1px 2px rgba(16,16,15,.03),0 12px 30px rgba(16,16,15,.045); --radius:14px; }
* { box-sizing:border-box; } [hidden] { display:none!important; } html { background:var(--canvas); } body.fc-app { min-width:320px; background:var(--canvas); color:var(--ink); font:13px/1.5 var(--font); -webkit-font-smoothing:antialiased; }
button,input,select,textarea { font:inherit; } button { cursor:pointer; } button:disabled { cursor:wait; opacity:.58; } button:focus-visible,input:focus-visible,select:focus-visible,textarea:focus-visible,summary:focus-visible { outline:3px solid rgba(197,255,26,.58); outline-offset:2px; }
.wrap { max-width:1320px; padding:0 36px; } .app-nav { height:68px; border:0; border-bottom:1px solid var(--line); } .brand { gap:11px; font:600 15px var(--display); letter-spacing:-.025em; } .logo { width:32px; height:32px; border-radius:10px; background:var(--ink); color:var(--lime); box-shadow:inset 0 0 0 1px rgba(255,255,255,.08); } .nav-tag { padding:5px 9px; border:1px solid var(--line); border-radius:999px; color:var(--ink-700); font-size:9px; letter-spacing:.08em; }
header { position:relative; margin:0 -36px; padding:50px 36px 32px; align-items:flex-end; background:linear-gradient(90deg,rgba(197,255,26,.1),transparent 42%), radial-gradient(var(--line) .7px, transparent .7px); background-size:auto,15px 15px; background-position:0 0,0 5px; border-bottom:1px solid var(--line); } header>div { position:relative; } h1,h2 { color:var(--ink); } h1 { max-width:600px; margin:8px 0 9px; font-size:clamp(32px,4vw,46px); font-weight:600; } .eyebrow { color:var(--ink-700); } .muted { color:var(--muted); } header .muted { max-width:570px; font-size:14px; }
.controls { gap:8px; max-width:700px; } select,input { min-height:40px; padding:9px 11px; border:1px solid #d9d9d2; border-radius:8px; color:var(--ink); background:#fff; transition:border-color .16s ease,box-shadow .16s ease; } select:hover,input:hover { border-color:#aaa9a0; } select:focus,input:focus { border-color:#9ecb0e; box-shadow:0 0 0 3px rgba(197,255,26,.26); } #site { min-width:205px; } .fc-btn,.btn-copy { display:inline-flex; align-items:center; justify-content:center; min-height:40px; padding:9px 13px; border-radius:8px; font-weight:600; transition:transform .16s ease,box-shadow .16s ease,background .16s ease,border-color .16s ease; } .fc-btn:hover,.btn-copy:hover { transform:translateY(-1px); box-shadow:0 4px 10px rgba(16,16,15,.09); } .fc-btn-primary,.btn-copy { background:var(--lime); border-color:var(--lime); color:var(--ink); } .fc-btn-outline { border-color:#d9d9d2; color:var(--ink-700); } .btn-delete { border-color:#f1c5c0; color:var(--danger); background:#fff; }
.main { padding:28px 0 72px; } .error { margin-bottom:16px; padding:12px 14px; border-radius:10px; border-color:#f0c4bf; background:var(--danger-soft); }
.cards { position:relative; display:grid; grid-template-columns:repeat(3,1fr); gap:1px; margin-bottom:18px; border:1px solid var(--line); border-radius:var(--radius); background:var(--line); box-shadow:var(--shadow); } .card { min-height:124px; padding:19px 20px; border:0; background:#fff; } .card:first-child { border-radius:13px 0 0 13px; } .card:last-child { border-radius:0 13px 13px 0; } .label { color:var(--muted); } .value { margin-top:14px; font-size:34px; letter-spacing:-.05em; }
.panel { margin-bottom:18px; overflow:hidden; border:1px solid var(--line); border-radius:var(--radius); background:#fff; box-shadow:var(--shadow); transition:box-shadow .2s ease,transform .2s ease; } .panel:hover { box-shadow:0 2px 4px rgba(16,16,15,.04),0 17px 35px rgba(16,16,15,.07); } .panel-header { min-height:62px; padding:14px 18px; border-bottom:1px solid var(--line); } .panel-header h2,.panel h2 { font-size:16px; } .chart-panel { padding-bottom:18px; } .chart { height:230px; margin:22px 20px 0; gap:6px; border-bottom-color:#d9d9d2; background:repeating-linear-gradient(to bottom,transparent 0,transparent 56px,#f1f1ec 57px); } .bar { background:#21211e; border-radius:4px 4px 0 0; } .bar-wrap:hover .bar { background:#9fce00; } .bar-wrap:hover:after { padding:6px 8px; border-radius:6px; box-shadow:0 7px 16px rgba(0,0,0,.14); }
.chart-controls { gap:10px; } .metric-switch { height:32px; padding:3px; border-color:#deded8; border-radius:8px; background:var(--soft); } .metric-tab { height:24px; border-radius:5px; padding:0 9px; } .metric-tab.active { color:var(--ink); box-shadow:0 1px 3px rgba(16,16,15,.1); } .btn-group { height:32px; padding:0 10px; border-radius:7px; border-bottom:0; } .btn-group.active { color:var(--ink); background:var(--lime-soft); }
.source-filter summary { height:32px; border-color:#deded8; border-radius:8px; } .source-options { border-radius:10px; border-color:#deded8; box-shadow:0 16px 32px rgba(16,16,15,.12); } .source-option { border-radius:5px; } .source-option:hover { background:var(--lime-soft); }
.grid { gap:18px; } .grid .panel { margin:0; } .tech-grid { gap:18px; margin-top:18px; } .table-panel { min-width:0; } .table-panel>h2 { padding:17px 18px 9px; } table { font-size:12px; } th,td { padding:10px 18px; border-color:#efefea; } tbody tr { transition:background .15s ease; } tbody tr:hover { background:#fbfdf2; } th { color:var(--muted); }
.section-title { margin:44px 0 14px; } .section-title h2 { font-size:22px; } .section-title span { padding:4px 7px; border-radius:5px; background:var(--lime-soft); color:var(--ink-700); } .collection-panel { padding:20px; } .settings-head { display:flex; justify-content:space-between; align-items:baseline; gap:18px; padding-bottom:15px; margin-bottom:15px; } .collection-grid { grid-template-columns:repeat(5,1fr); gap:10px; } .collection-item { min-height:116px; padding:13px; border-radius:10px; border-color:#deded8; transition:border-color .16s ease,background .16s ease,transform .16s ease; } .collection-item:hover { border-color:#aacd35; background:#fcfff4; transform:translateY(-1px); } .collection-item strong { font-size:12px; line-height:1.35; } .collection-item span span { margin-top:5px; line-height:1.45; } .collection-footer { padding-top:3px; } .collection-status { font-size:11px; }
#slide-cookie-panel { margin-top:18px; } .slide-grid { grid-template-columns:minmax(0,1.05fr) minmax(380px,.95fr); padding:20px; gap:20px; } .slide-grid .collection-item { min-height:0; } .cookie-note { margin-top:10px; border-radius:0 8px 8px 0; background:#fbfbf8; } .cookie-config { grid-template-columns:repeat(3,1fr); padding:0 20px 2px; gap:12px; } .cookie-config label { gap:6px; } .cookie-config input,.cookie-config select { width:100%; } .cookie-config textarea { width:100%; min-height:100px; resize:vertical; box-sizing:border-box; padding:10px 12px; border:1px solid var(--line); border-radius:8px; color:var(--ink); background:#fff; } .cookie-config .collection-item { min-height:82px; } .sc-preview { margin-top:14px; border-radius:11px; } .sc-preview-stage { min-height:350px; background:rgba(16,16,15,.68); } .sc-preview-dialog { border-radius:18px; } .sc-preview-track { height:56px; } .sc-preview-progress,.sc-preview-knob { top:5px; width:46px; height:46px; } .sc-preview-track-text { padding-left:40px; font-size:13px; }
.snippet-panel { margin-top:18px; } .snippet-panel h2 { padding:17px 18px 0; } .snippet-wrap { padding:14px 18px 18px; } .snippet { padding:16px; border-radius:10px; background:#171716; color:#e7ff9a; } .snippet-actions { margin-top:12px; } .footnote { margin-top:30px; }
.site-modal { background:rgba(16,16,15,.55); } .site-modal-card { padding:26px; border-radius:16px; } .site-modal-close { width:32px; height:32px; border-radius:8px; } .modal-field { gap:7px; margin:15px 0; } .modal-field input { width:100%; } .site-modal-actions { margin-top:24px; }
@media (max-width:1100px) { .collection-grid { grid-template-columns:repeat(3,1fr); } .cookie-config { grid-template-columns:repeat(2,1fr); } .slide-grid { grid-template-columns:1fr; } }
@media (max-width:820px) { .wrap { padding:0 22px; } header { margin:0 -22px; padding:38px 22px 28px; align-items:flex-start; flex-direction:column; } .controls { justify-content:flex-start; max-width:none; } .tech-grid { grid-template-columns:1fr; } }
@media (max-width:640px) { .wrap { padding:0 14px; } .app-nav { height:60px; } .nav-tag { display:none; } header { margin:0 -14px; padding:30px 14px 24px; } h1 { font-size:34px; } header .muted { font-size:13px; } .controls { display:grid; grid-template-columns:1fr 1fr; width:100%; } #site,.controls .fc-btn { width:100%; min-width:0; } #site,.controls #days { grid-column:span 1; } #custom-range { grid-column:1 / -1; } .controls #add-site-open { grid-column:1 / -1; } .cards,.grid { grid-template-columns:1fr; } .cards { gap:1px; } .card,.card:first-child,.card:last-child { min-height:auto; border-radius:0; } .card:first-child { border-radius:13px 13px 0 0; } .card:last-child { border-radius:0 0 13px 13px; } .panel-header { align-items:flex-start; flex-direction:column; } .chart-controls { justify-content:flex-start; } .chart-controls>div:last-child { margin-left:0; } .chart { height:190px; margin:18px 14px 0; } th,td { padding:9px 12px; } th:first-child,td:first-child { max-width:150px; overflow:hidden; text-overflow:ellipsis; white-space:nowrap; } .section-title { align-items:flex-start; flex-direction:column; gap:6px; margin-top:34px; } .settings-head { display:block; } .settings-head .muted { margin-top:5px; } .collection-panel { padding:14px; } .collection-grid,.cookie-config { grid-template-columns:1fr; } .collection-item { min-height:0; } .collection-footer,.snippet-actions { align-items:stretch; flex-direction:column; } .snippet-status { margin-right:0; } .slide-grid { padding:14px; } .cookie-config { padding:0 14px; } .sc-preview-stage { min-height:300px; padding:14px; } .sc-preview-dialog { padding:22px 16px; } .sc-preview-dialog h3 { font-size:19px; } .sc-preview-dialog p { margin-bottom:16px; font-size:12px; } .site-modal { padding:14px; } .site-modal-card { padding:20px; } }
@media (prefers-reduced-motion:reduce) { *,*::before,*::after { scroll-behavior:auto!important; transition-duration:.01ms!important; animation-duration:.01ms!important; } }
</style>
<script src="/admin-theme-neu.js?v=7" defer></script>
<script src="/leads-table.js?v=8" defer></script>
<script src="/leads-admin.js?v=8" defer></script>
</head>
<body class="fc-app">
<aside class="rail" aria-label="Разделы панели">
  <div class="rail-brand"><b>ClickShot</b><span>Metrika</span></div>
  <nav class="rail-nav">
    <button class="rail-item is-active" type="button" data-neu-tab="stats"><svg class="rail-ic" viewBox="0 0 24 24" aria-hidden="true"><path d="M3.5 19.5h17"></path><path d="M5 16.5l4.5-5.5 3.5 3.5L19 6.5"></path></svg>Статистика</button>
    <button class="rail-item" type="button" data-neu-tab="leads"><svg class="rail-ic" viewBox="0 0 24 24" aria-hidden="true"><rect x="4" y="4" width="16" height="16" rx="3"></rect><path d="M8 9h8"></path><path d="M8 13h8"></path><path d="M8 17h5"></path></svg>Заявки</button>
    <button class="rail-item" type="button" data-neu-tab="settings"><svg class="rail-ic" viewBox="0 0 24 24" aria-hidden="true"><path d="M4 7h16"></path><path d="M4 12h16"></path><path d="M4 17h16"></path><circle cx="9" cy="7" r="2.1"></circle><circle cx="15" cy="12" r="2.1"></circle><circle cx="8" cy="17" r="2.1"></circle></svg>Настройки счётчика</button>
    <button class="rail-item" type="button" data-neu-tab="cookie"><svg class="rail-ic" viewBox="0 0 24 24" aria-hidden="true"><path d="M12 3.2a8.8 8.8 0 1 0 8.8 8.8 3.6 3.6 0 0 1-4.6-4.6 3.6 3.6 0 0 1-4.2-4.2Z"></path><circle cx="9.2" cy="10.4" r="1"></circle><circle cx="13.6" cy="15.2" r="1"></circle><circle cx="8" cy="15.4" r="1"></circle></svg>Slide Cookie</button>
  </nav>
  <div class="rail-foot">
    <button class="rail-theme" type="button" data-theme-toggle><svg class="rail-ic" viewBox="0 0 24 24" aria-hidden="true"><path d="M4.5 9h12l-3.2-3.2"></path><path d="M19.5 15h-12l3.2 3.2"></path></svg><span data-theme-label>Классическая тема</span></button>
  </div>
</aside>
<div class="wrap">
  <nav class="app-nav"><div class="brand"><div class="logo">CS</div>ClickShot <span class="muted">/ Metrika</span></div><div class="nav-right"><span class="nav-tag">privacy-first analytics</span><button class="theme-toggle" type="button" data-theme-toggle><span data-theme-label>Неоморфная тема</span></button></div></nav>
  <header>
    <div class="neu-head">
      <h1 id="neu-title">Статистика сайта</h1>
      <span class="neu-period" id="neu-period"></span>
      <div class="muted">Агрегированные данные о трафике — без пользовательских идентификаторов.</div>
    </div>
    <div class="controls">
    <select id="site"></select>
    <select id="days">
      <option value="1">Сегодня</option>
      <option value="7">7 дней</option>
      <option value="30" selected>30 дней</option>
      <option value="90">90 дней</option>
      <option value="365">365 дней</option>
      <option value="custom">Свой период...</option>
    </select>
    <div id="custom-range" style="display:none;align-items:center;gap:6px">
      <input type="date" id="date-from" title="С">
      <span class="muted">—</span>
      <input type="date" id="date-to" title="По">
    </div>
    <button id="add-site-open" class="fc-btn fc-btn-primary">+ Добавить сайт</button>
    <button id="reload" class="fc-btn fc-btn-outline" title="Обновить" aria-label="Обновить"><svg class="neu-ic" viewBox="0 0 24 24" aria-hidden="true"><path d="M20 12a8 8 0 1 1-2.6-5.9"></path><path d="M20 4.2V10h-5.8"></path></svg><span class="neu-btn-text">Обновить</span></button>
    <button id="export-csv" disabled class="fc-btn fc-btn-outline" title="Скачать текущий срез в CSV (топ-30 и до 50 кампаний)" aria-label="Экспорт CSV"><svg class="neu-ic" viewBox="0 0 24 24" aria-hidden="true"><path d="M12 4v11"></path><path d="M8 11.2l4 4 4-4"></path><path d="M5 19.5h14"></path></svg><span class="neu-btn-text">Экспорт CSV</span></button>
  </div>
</header>

<main class="main">
<div class="error" id="error"></div>
<nav class="app-tabs" role="tablist" aria-label="Разделы счётчика"><button class="app-tab active" type="button" role="tab" aria-selected="true" data-tab="stats">Статистика</button><button class="app-tab" type="button" role="tab" aria-selected="false" data-tab="leads">Заявки</button><button class="app-tab" type="button" role="tab" aria-selected="false" data-tab="settings">Настройки счётчика</button><button class="app-tab" type="button" role="tab" aria-selected="false" data-tab="cookie">Slide Cookie</button></nav>
<div class="app-tab-panel" data-tab-panel="stats" role="tabpanel">

<section class="cards" id="metrics-cards" aria-label="Ключевые метрики">
  <div class="card" id="pageviews-card"><div class="label">Просмотры</div><div class="value" id="pageviews">0</div><div class="neu-kpi-delta" id="pageviews-delta">—</div></div>
  <div class="card" id="visits-card"><div class="label">Приблизительные визиты</div><div class="value" id="visits">0</div><div class="neu-kpi-delta" id="visits-delta">—</div></div>
  <div class="card" id="bounce-card"><div class="label">Отказы</div><div class="value" id="bounce-rate">0%</div><div class="neu-kpi-delta" id="bounce-delta">—</div></div>
  <div class="card" id="depth-card"><div class="label">Глубина просмотра</div><div class="value" id="depth">0</div><div class="neu-kpi-delta" id="depth-delta">—</div></div>
</section>

<section class="panel chart-panel" id="chart-panel">
  <div class="panel-header"><h2>Динамика</h2><div class="chart-controls"><details class="source-filter" id="source-filter"><summary id="source-filter-label">Источники: все</summary><div class="source-options"><input id="source-filter-search" type="search" placeholder="Найти источник" aria-label="Найти источник"><div class="source-option-list" id="source-options"></div><div class="source-filter-actions"><button type="button" id="source-filter-all">Все</button><button type="button" id="source-filter-reset">Сбросить</button><button type="button" id="source-filter-apply">Применить</button></div></div></details><div class="metric-switch" role="tablist" aria-label="Метрика графика"><button class="metric-tab active" data-metric="visits" role="tab" aria-selected="true">Визиты</button><button class="metric-tab" data-metric="pageviews" role="tab" aria-selected="false">Просмотры</button></div><div><button class="btn-group active" data-group="day">Дни</button><button class="btn-group" data-group="week">Недели</button><button class="btn-group" data-group="month">Месяцы</button></div></div></div><div class="chart" id="chart"></div>
<div class="neu-chart">
  <div class="neu-chart-box">
    <svg id="neu-chart-svg" viewBox="0 0 600 220" preserveAspectRatio="none" role="img" aria-label="Динамика визитов и просмотров">
      <defs>
        <linearGradient id="neuGradA" x1="0" y1="0" x2="0" y2="1"><stop class="neu-grad-a" offset="0"></stop><stop class="neu-grad-a" offset="1"></stop></linearGradient>
        <linearGradient id="neuGradB" x1="0" y1="0" x2="0" y2="1"><stop class="neu-grad-b" offset="0"></stop><stop class="neu-grad-b" offset="1"></stop></linearGradient>
      </defs>
      <g class="neu-grid" stroke-width="1">
        <line x1="0" y1="55" x2="600" y2="55"></line><line x1="0" y1="110" x2="600" y2="110"></line><line x1="0" y1="165" x2="600" y2="165"></line><line x1="0" y1="219" x2="600" y2="219"></line>
      </g>
      <path id="neuAreaA" fill="url(#neuGradA)" d=""></path>
      <path id="neuAreaB" fill="url(#neuGradB)" d=""></path>
      <path id="neuLineA" fill="none" stroke-width="2.4" stroke-linecap="round" vector-effect="non-scaling-stroke" d=""></path>
      <path id="neuLineB" fill="none" stroke-width="2.4" stroke-linecap="round" vector-effect="non-scaling-stroke" d=""></path>
      <circle id="neuDotA" r="4.5" stroke-width="3" cx="0" cy="0"></circle>
    </svg>
    <div class="neu-axis" id="neu-axis"></div>
  </div>
  <div class="neu-legend">
    <span><b class="neu-swatch is-a"></b>Визиты</span>
    <span><b class="neu-swatch is-b"></b>Просмотры</span>
  </div>
  <div class="neu-chart-foot">
    <button class="neu-toggle is-on" type="button" id="neu-live" aria-pressed="true">
      <span class="neu-toggle-track"><i></i></span>
      <span class="neu-toggle-label">Live — обновление каждые 3 с</span>
    </button>
    <span class="neu-meta" id="neu-ago">только что</span>
  </div>
</div>
</section>

<section class="neu-card neu-donut" id="neu-donut">
  <h2>Источники трафика <small>доля визитов</small></h2>
  <div class="neu-ring-wrap">
    <svg class="neu-ring" viewBox="0 0 120 120" role="img" aria-label="Распределение визитов по источникам">
      <circle class="neu-ring-bg" cx="60" cy="60" r="46"></circle>
      <circle class="neu-ring-arc is-1" cx="60" cy="60" r="46" transform="rotate(-90 60 60)"></circle>
      <circle class="neu-ring-arc is-2" cx="60" cy="60" r="46" transform="rotate(-90 60 60)"></circle>
      <circle class="neu-ring-arc is-3" cx="60" cy="60" r="46" transform="rotate(-90 60 60)"></circle>
    </svg>
    <div class="neu-ring-ctr"><b id="neu-ring-pct">—</b><span>топ-источник</span></div>
  </div>
  <div class="neu-segments" id="neu-segments"></div>
</section>

<section class="neu-card neu-activity" id="neu-activity">
  <h2>Последняя активность <small>по дням</small></h2>
  <div class="neu-rows" id="neu-rows"></div>
</section>

<div class="grid" id="detail-panels">
<section class="panel table-panel" id="pages-panel"><h2>Популярные страницы</h2><table><thead><tr><th>Путь / шаблон</th><th class="num">Просмотры</th><th class="num" title="Визиты, начавшиеся с этой страницы">Входы</th></tr></thead><tbody id="pages"></tbody></table></section>
<section class="panel table-panel" id="referrers-panel"><h2>Источники</h2><table><thead><tr><th>Источник</th><th class="num">Просмотры</th><th class="num">Визиты</th></tr></thead><tbody id="referrers"></tbody></table></section>
</div>
<section class="panel table-panel" id="campaigns-panel" style="margin-top:16px" hidden><h2>Рекламные кампании (UTM)</h2><table><thead><tr><th>Источник (utm_source)</th><th>Канал (utm_medium)</th><th>Кампания (utm_campaign)</th><th class="num">Просмотры</th><th class="num">Визиты</th></tr></thead><tbody id="campaigns"></tbody></table></section>
<div class="tech-grid" id="tech-panels" hidden>
<section class="panel table-panel"><h2>Браузеры</h2><table><thead><tr><th>Браузер</th><th class="num">Просмотры</th></tr></thead><tbody id="browsers"></tbody></table></section>
<section class="panel table-panel"><h2>Операционные системы</h2><table><thead><tr><th>ОС</th><th class="num">Просмотры</th></tr></thead><tbody id="operating-systems"></tbody></table></section>
<section class="panel table-panel"><h2>Устройства</h2><table><thead><tr><th>Тип</th><th class="num">Просмотры</th></tr></thead><tbody id="devices"></tbody></table></section>
</div>
<section class="panel table-panel events-panel" id="events-panel" hidden><h2>События</h2><table><thead><tr><th>Событие</th><th class="num">Срабатывания</th><th class="num">Визиты</th><th class="num">Конверсия</th></tr></thead><tbody id="events"></tbody></table></section>
</div>

<div class="app-tab-panel" data-tab-panel="settings" role="tabpanel" hidden>
<div class="counter-settings-layout">
<div class="counter-settings-primary">
<div class="section-title"><h2>Настройки счётчика</h2><span>Применяются к новым событиям</span></div>
<section class="panel collection-panel" id="collection-panel">
  <div class="settings-head"><h2>Состав собираемой статистики</h2><div class="muted">Сырые IP и User-Agent не сохраняются.</div></div>
  <div class="collection-grid">
    <label class="collection-item"><input type="checkbox" id="collect-pageviews"><span><strong>Просмотры и динамика</strong><span>Общий дневной и почасовой счётчик без данных о пользователе.</span></span></label>
    <label class="collection-item"><input type="checkbox" id="collect-pages"><span><strong>Страницы</strong><span>Шаблон пути без query-параметров; распознаваемые ID маскируются.</span></span></label>
    <label class="collection-item"><input type="checkbox" id="collect-referrers"><span><strong>Источники</strong><span>Только домен перехода, без полного URL и параметров.</span></span></label>
    <label class="collection-item"><input type="checkbox" id="collect-visits"><span><strong>Приблизительные визиты</strong><span>Маркер вкладки в sessionStorage; без постоянных cookie.</span></span></label>
    <label class="collection-item"><input type="checkbox" id="collect-tech"><span><strong>Технические категории</strong><span>Только браузер, ОС и тип устройства — без полной строки User-Agent.</span></span></label>
  </div>
  <div class="collection-footer"><span class="collection-status" id="collection-status"></span><button id="save-collection" class="fc-btn fc-btn-primary">Сохранить настройки</button></div>
</section>
</div>

<aside class="counter-settings-sidebar">
<section class="panel snippet-panel">
  <h2>Код подключения для выбранного сайта</h2>
  <div class="snippet-wrap">
    <div class="snippet" id="snippet"></div>
    <div class="snippet-actions">
      <span class="snippet-status" id="check-install-status" aria-live="polite"></span>
      <button class="fc-btn fc-btn-outline" id="check-install">Проверить установку</button>
      <button class="btn-copy" id="copy-btn">Скопировать код</button>
    </div>
  </div>
</section>
<section class="panel danger-zone"><div class="panel-header"><div><h2>Опасная зона</h2><div class="muted">Удаление счётчика необратимо и сотрёт всю накопленную статистику.</div></div></div><div class="danger-zone-body"><span class="muted">Перед удалением убедитесь, что код счётчика больше не используется на сайте.</span><button id="delete-site" class="fc-btn btn-delete" title="Удалить выбранный сайт">Удалить счётчик</button></div></section>
</aside>
</div>
</div>
<div class="app-tab-panel" data-tab-panel="cookie" role="tabpanel" hidden>
<section class="panel" id="slide-cookie-panel">
  <div class="panel-header"><div><h2>Slide Cookie</h2><div class="muted">Настройте проверку посетителя, условие показа и работу с cookie.</div></div></div>
  <div class="sc-layout">
    <div class="sc-settings">
      <label class="sc-check sc-main-toggle"><input type="checkbox" id="slide-cookie-enabled" aria-controls="slide-cookie-config"><span><strong>Включить Slide Cookie</strong><span class="sc-help">Проверка подключается вместе со счётчиком ClickShot.</span></span></label>
      <div class="sc-config" id="slide-cookie-config" hidden>
        <section class="sc-group" aria-labelledby="sc-mode-title">
          <h3 id="sc-mode-title">Режим баннера</h3>
          <label class="sc-check"><input type="checkbox" id="slide-cookie-consent-enabled" checked><span><strong>Запрашивать согласие на cookie</strong><span class="sc-help">С текстом согласия, политикой и возможностью отказа. Выключите, чтобы оставить только проверку слайдером.</span></span></label>
          <label class="sc-field sc-title-field">Заголовок проверки<input id="slide-challenge-title" type="text" maxlength="120" value="Вы не робот?" placeholder="Вы не робот?" aria-describedby="slide-challenge-title-hint"><span class="sc-help" id="slide-challenge-title-hint">Для отдельной капчи и проверки после отказа от cookie. Пустое поле вернёт заголовок «Вы не робот?».</span></label>
        </section>
        <section class="sc-group" aria-labelledby="sc-trigger-title">
          <h3 id="sc-trigger-title">Когда показывать</h3>
          <div class="sc-fields">
            <label class="sc-field">Параметр условия показа<select id="slide-param"><option value="always">Всегда показывать</option><option value="utm_source">UTM: источник</option><option value="utm_medium">UTM: канал</option><option value="utm_campaign">UTM: кампания</option><option value="utm_content">UTM: содержание</option><option value="utm_term">UTM: ключевое слово</option><option value="gclid">Google Ads (gclid)</option><option value="yclid">Яндекс Директ (yclid)</option><option value="fbclid">Meta Ads (fbclid)</option></select></label>
            <label class="sc-field">Значение параметра<input id="slide-key" maxlength="128" placeholder="Например, rsya" aria-describedby="slide-key-hint"></label>
          </div>
          <p class="sc-help" id="slide-key-hint">Для «Всегда показывать» не требуется.</p>
        </section>
        <section class="sc-group" data-cookie-option aria-labelledby="sc-consent-title">
          <h3 id="sc-consent-title">Cookie и согласие</h3>
          <div class="sc-fields">
            <label class="sc-field">При отказе от cookie<select id="slide-reject-action"><option value="close">Сразу продолжить на сайт</option><option value="slider">Пройти слайдер и продолжить без cookie</option></select><span class="sc-help">Проверка слайдером не означает согласие.</span></label>
            <label class="sc-field">Срок согласия, дней<input id="slide-consent-days" type="number" min="1" max="365" step="1" value="180"><span class="sc-help">От 1 до 365 дней.</span></label>
            <label class="sc-field sc-full">Ссылка на политику<input id="slide-policy-url" type="text" inputmode="url" maxlength="2048" placeholder="/privacy или https://site.ru/privacy"></label>
          </div>
          <h4>Владелец сайта — оператор ПД</h4>
          <div class="sc-fields">
            <label class="sc-field">Организация или ФИО<input id="slide-operator-name" maxlength="300" placeholder="ООО «Компания» или ФИО ИП"></label>
            <label class="sc-field">Email для обращений<input id="slide-operator-email" type="email" maxlength="254" placeholder="privacy@site.ru"></label>
            <label class="sc-field sc-full">Адрес оператора<input id="slide-operator-address" maxlength="500" placeholder="Адрес для обращений"></label>
            <label class="sc-field sc-full"><span class="sc-field-caption">Дополнительные условия <span class="sc-optional">Необязательно</span></span><textarea id="slide-consent-text" rows="3" maxlength="3000" placeholder="Основной текст формируется автоматически. Здесь можно указать дополнительные условия и сроки обработки."></textarea></label>
          </div>
          <p class="sc-help">Реквизиты применяются только к выбранному сайту. Изменение условий потребует нового согласия.</p>
        </section>
        <section class="sc-group" aria-labelledby="sc-metrika-title">
          <h3 id="sc-metrika-title">Яндекс.Метрика</h3>
          <label class="sc-check"><input type="checkbox" id="slide-block-metrika" checked aria-describedby="slide-metrika-hint slide-metrika-warning"><span><strong>Метрика только после согласия</strong><span class="sc-help" id="slide-metrika-hint">ClickShot управляет запуском счётчика. Вебвизор и карта кликов выключены.</span></span></label>
          <p id="slide-metrika-warning" class="sc-warning">Внимание: сбор персональных данных без необходимого согласия или другого законного основания нарушает требования законодательства. Снятие галочки не заменяет согласие; за основания обработки отвечает владелец сайта.</p>
          <label class="sc-field sc-counter-field">Номер счётчика Яндекс Метрики<input id="slide-ym-counter" inputmode="numeric" maxlength="15" placeholder="12345678" aria-describedby="slide-ym-goals-hint"></label>
          <p class="sc-help" id="slide-ym-goals-hint">Цели капчи: slider_challenge_shown, slider_challenge_started, slider_challenge_passed. Укажите номер счётчика, в котором созданы эти цели. Пустое поле отключает их отправку в Метрику.</p>
          <div class="cookie-note sc-help">Укажите ID Метрики и оставьте на сайте только сниппет ClickShot. Удалите обычный код Метрики, её статические теги и пиксели: ClickShot сам загрузит счётчик после согласия.</div>
        </section>
        <section class="sc-group" aria-labelledby="sc-appearance-title">
          <h3 id="sc-appearance-title">Внешний вид</h3>
          <div class="sc-colors">
            <label class="sc-color-field"><input id="slide-accent-color" type="color" value="#C5FF1A"><span>Акцент</span></label>
            <label class="sc-color-field"><input id="slide-dark-color" type="color" value="#0A0A0A"><span>Тёмный цвет</span></label>
            <label class="sc-color-field"><input id="slide-accent-text-color" type="color" value="#C5FF1A"><span>Цвет иконки</span></label>
          </div>
        </section>
        <section class="sc-group sc-reset-group" aria-labelledby="sc-reset-title">
          <h3 id="sc-reset-title">Повторный запрос</h3>
          <label class="sc-check"><input type="checkbox" id="slide-reset-consent"><span><strong>Запросить заново</strong><span class="sc-help">После сохранения посетители снова увидят баннер или проверку слайдером.</span></span></label>
        </section>
      </div>
      <div class="collection-footer sc-actions"><span class="collection-status" id="slide-cookie-status" role="status" aria-live="polite"></span><button id="save-slide-cookie" class="fc-btn fc-btn-primary">Сохранить настройки</button></div>
    </div>
    <div class="sc-preview-side"><aside class="sc-preview" id="slide-preview" aria-label="Предпросмотр баннера Slide Cookie"><div class="sc-preview-head"><span>Предпросмотр · вид для посетителя</span><span id="slide-preview-state">выключен</span></div><div class="sc-preview-stage"><div class="sc-preview-dialog"><h3>Сайт использует cookie</h3><p>Аналитика включится с вашего согласия. Проведите слайдер вправо, чтобы разрешить её. Отказ не ограничивает доступ к сайту.<br><a href="#">Согласие на аналитику</a> · <a href="#">Политика обработки данных</a></p><div class="sc-preview-track"><span class="sc-preview-progress"></span><span class="sc-preview-track-text">Сдвиньте для согласия</span><span class="sc-preview-knob">→</span></div><div style="text-align:center;margin-top:14px;font-size:13px;line-height:1.6"><a href="#" style="color:#525252;text-decoration:underline;text-underline-offset:3px">Продолжить без аналитики</a></div></div></div></aside><p class="sc-preview-help">Предпросмотр обновляется при изменении настроек. На сайте они применятся после сохранения.</p></div>
  </div>
</section>
</div>
<div class="app-tab-panel" data-tab-panel="leads" role="tabpanel" hidden>
<section id="leads-panel" class="ld-stack">
  <div class="ld-banner-off" id="ld-banner-off" hidden>
    <div>
      <strong>Модуль сбора и оценки заявок выключен для этого сайта</strong>
      <span>Настройте формы и состав данных перед включением.</span>
    </div>
    <button type="button" class="fc-btn fc-btn-primary" id="ld-quick-enable">Включить модуль заявок</button>
  </div>

  <section class="ld-summary" aria-label="Сводка по заявкам">
    <div class="ld-stat"><div class="ld-stat-label">Всего заявок</div><div class="ld-stat-val" id="ld-sum-total">0</div><div class="ld-stat-sub">за всё время</div></div>
    <div class="ld-stat"><div class="ld-stat-label">Новые</div><div class="ld-stat-val" id="ld-sum-new">0</div><div class="ld-stat-sub">ждут оценки</div></div>
    <div class="ld-stat is-good"><div class="ld-stat-label">Качественные</div><div class="ld-stat-val" id="ld-sum-qualified">0</div><div class="ld-stat-sub" id="ld-sum-qualified-sub">пока не оценивались</div></div>
    <div class="ld-stat is-bad"><div class="ld-stat-label">Некачественные</div><div class="ld-stat-val" id="ld-sum-junk">0</div><div class="ld-stat-sub">спам / нецелевые</div></div>
    <div class="ld-stat is-info"><div class="ld-stat-label">В Яндекс.Метрике</div><div class="ld-stat-val" id="ld-sum-synced">0</div><div class="ld-stat-sub" id="ld-sum-synced-sub">очередь пуста</div></div>
  </section>

  <details class="ld-settings-details" id="ld-patterns-details" open>
    <summary class="ld-settings-summary">
      <span>Закономерности посетителей и поиск ботов</span>
      <small id="ld-patterns-meta">сравнение всех и некачественных заявок</small>
    </summary>
    <div class="ld-patterns-body">
      <div class="ld-patterns-head">
        <div class="ld-filters" role="group" aria-label="Срез закономерностей">
          <button type="button" class="ld-scope-btn is-active" data-ld-scope="all">Все заявки</button>
          <button type="button" class="ld-scope-btn is-bad" data-ld-scope="junk">Только некачественные</button>
          <button type="button" class="ld-scope-btn is-good" data-ld-scope="qualified">Только качественные</button>
          <button type="button" class="ld-scope-btn" data-ld-scope="new">Новые</button>
        </div>
        <span class="ld-help">Клик по любому IP, отпечатку, браузеру, GPU или признаку отфильтрует таблицу заявок ниже.</span>
      </div>
      <div class="ld-compare-grid" id="ld-behavior-compare"></div>
      <div class="ld-hours-wrap" id="ld-hours-wrap" hidden>
        <div class="ld-hours-head">
          <strong>Активность заявок по часам суток (00–23)</strong>
          <span class="ld-hours-legend"><span><i class="is-all"></i>все</span><span><i class="is-junk"></i>некачественные</span></span>
        </div>
        <div class="ld-hours-chart" id="ld-hours-chart"></div>
      </div>
      <div class="ld-patterns-grid" id="ld-patterns-grid"></div>
    </div>
  </details>

  <section class="ld-card">
    <div class="ld-toolbar">
      <div class="ld-toolbar-left">
        <div class="ld-segmented" role="group" aria-label="Фильтр по статусу">
          <button type="button" class="ld-filter-btn is-active" data-ld-filter="">Все</button>
          <button type="button" class="ld-filter-btn" data-ld-filter="new">Новые</button>
          <button type="button" class="ld-filter-btn" data-ld-filter="qualified">Качественные</button>
          <button type="button" class="ld-filter-btn" data-ld-filter="junk">Некачественные</button>
        </div>
        <span class="ld-active-chip" id="ld-active-pattern-filter" hidden></span>
      </div>
      <div class="ld-toolbar-right">
        <input type="search" id="ld-search" class="ld-search" placeholder="Поиск по заявке или ID формы">
        <button type="button" class="ld-tbtn ld-tbtn-primary" id="ld-sync-now">В Метрику</button>
        <div class="ld-export-group">
          <button type="button" class="ld-tbtn" id="ld-export-cid" title="Скачать CSV качественных заявок по ClientID">CSV CID</button>
          <button type="button" class="ld-tbtn" id="ld-export-yclid" title="Скачать CSV качественных заявок по yclid">CSV yclid</button>
        </div>
        <button type="button" class="ld-tbtn ld-tbtn-icon" id="ld-reload" title="Обновить список" aria-label="Обновить">↻</button>
      </div>
    </div>
    <div class="ld-sync-bar" id="ld-sync-bar" role="status" aria-live="polite" hidden></div>
    <div class="ld-table-wrap">
      <table class="ld-table">
        <thead>
          <tr>
            <th class="ld-col-meta">Дата / источник</th>
            <th class="ld-col-lead">Заявка и поля формы</th>
            <th class="ld-col-visitor">Посетитель и Метрика</th>
            <th class="ld-col-actions">Оценка и комментарий</th>
          </tr>
        </thead>
        <tbody id="ld-tbody"></tbody>
      </table>
      <div class="ld-empty" id="ld-empty" hidden>
        <strong>Заявок пока нет</strong>
        Как только на сайте отправят форму (при включённом модуле), заявка сразу появится здесь с разрешёнными полями.
      </div>
    </div>
  </section>

  <details class="ld-settings-details" id="ld-settings-details" inert open>
    <summary class="ld-settings-summary">
      <span>Настройки модуля заявок, Метрики, Telegram и инструкция</span>
      <small>раскрыть / свернуть</small>
    </summary>
    <div class="ld-settings-body">
      <div class="ld-guide">
        <h3>Краткая инструкция: как это работает и что настроить</h3>
        <div class="ld-guide-steps">
          <div class="ld-guide-step">
            <strong>1. Сбор заявок с сайта</strong>
            Включите тумблер ниже и сохраните. Код счётчика на сайте менять не нужно — <code>counter.js</code> сам подгрузит перехватчик форм (<code>&lt;form&gt;</code>, Tilda, Contact Form 7, Elementor), при включённой атрибуции сохранит <code>yclid</code> и прочитает <code>ClientID</code> Метрики. Для AJAX нужен сигнал успешной отправки. Для кастомных <code>&lt;div&gt;</code>-форм вызовите <code>ClickShotMetrika.lead({'Имя':'...', 'Телефон':'...'})</code>. Для форм в <code>iframe</code> (Marquiz, Bitrix24) отправьте webhook на URL ниже.
          </div>
          <div class="ld-guide-step">
            <strong>2. Оценка клиентом (кабинет и Telegram)</strong>
            Включите «Доступ клиента» — он получит отдельную ссылку только на заявки своего сайта без входа в админку. Дополнительно подключите Telegram-бота: заявки будут приходить в чат с кнопками «Качественная / Некачественная», а ответ (Reply) на сообщение бота автоматически сохранится как комментарий к заявке.
          </div>
          <div class="ld-guide-step">
            <strong>3. Передача в Яндекс.Метрику</strong>
            В Метрике включите <i>Настройки → Загрузка данных → Учёт офлайн-конверсий</i> и создайте JS-цель <code>qualified_lead</code>. Укажите номер счётчика и OAuth-токен (право <code>metrika:write</code>). В Метрику уходят только <code>ClientID</code>/<code>yclid</code>, цель, время и сумма — без телефонов и ФИО. Окно учёта Яндекса — 21 день с визита. Для автовыгрузки по крону: <code>php bin/leads.php sync-metrika</code>.
          </div>
        </div>
      </div>

      <label class="ld-check">
        <input type="checkbox" id="ld-enabled">
        <span>
          <strong>Включить модуль сбора заявок</strong>
          <span>Сохраняются контакты и разрешённые поля форм. Платёжные формы исключены.</span>
        </span>
      </label>

      <label class="ld-check"><input type="checkbox" id="ld-attribution"><span><strong>Атрибуция заявок</strong><span>ClientID, yclid и UTM для офлайн-конверсий. Метки хранятся в браузере до 90 дней.</span></span></label>
      <label class="ld-check"><input type="checkbox" id="ld-telemetry"><span><strong>Данные для антифрода</strong><span>IP, User-Agent, отпечаток устройства и показатели активности.</span></span></label>
      <p class="ld-help">При включённом Slide Cookie эти данные доступны только после подтверждения аналитики. Без баннера включайте их лишь при наличии оснований для сбора. Приём контактов настраивается отдельно.</p>
      <label class="ld-field">Дополнительные разрешённые подписи полей через запятую<input id="ld-allowed-fields" maxlength="1000" placeholder="Марка, Модель"></label>
      <div class="ld-settings-grid">
        <div class="ld-box">
          <h3>Яндекс.Метрика (офлайн-конверсии)</h3>
          <div class="ld-field-row2">
            <label class="ld-field">Номер счётчика Метрики<input id="ld-ym-counter" inputmode="numeric" maxlength="15" placeholder="12345678"></label>
            <label class="ld-field">OAuth-токен (<span id="ld-ym-token-badge">Не задан</span>)<input id="ld-ym-token" type="password" autocomplete="new-password" placeholder="y0_AgAAAA..."></label>
          </div>
          <div class="ld-btn-row">
            <button type="button" class="ld-tbtn" id="ld-ym-get-token">Получить OAuth-токен ↗</button>
            <button type="button" class="ld-tbtn" id="ld-ym-check-token">Проверить токен</button>
          </div>
          <p class="ld-help" id="ld-ym-check-status" role="status" aria-live="polite" hidden></p>
          <details class="ld-visitor-more" id="ld-ym-oauth-helper">
            <summary>Как получить OAuth-токен за 1 минуту (один раз на все сайты)</summary>
            <div class="ld-guide" style="margin-top:8px;display:grid;gap:10px">
              <div class="ld-help">
                <b>Шаг 1.</b> Один раз создайте приложение на <a href="https://oauth.yandex.ru/client/new" target="_blank" rel="noopener noreferrer" style="color:var(--ld-info)">oauth.yandex.ru/client/new ↗</a>: выберите платформу <b>Веб-сервисы</b>, нажмите <b>«Подставить URL для разработки»</b> (<code>https://oauth.yandex.ru/verification_code</code>), в правах выберите <b>Яндекс.Метрика → Запись (metrika:write)</b> и <b>Чтение (metrika:read)</b>. Скопируйте <b>ClientID</b> приложения ниже (он сохранится в браузере для всех ваших сайтов).
              </div>
              <div class="ld-copy-row">
                <input id="ld-ym-oauth-client-id" type="text" placeholder="Вставьте ClientID OAuth-приложения Яндекса">
                <button type="button" class="ld-tbtn ld-tbtn-primary" id="ld-ym-open-oauth">Открыть Яндекс и получить токен ↗</button>
              </div>
              <div class="ld-help">
                <b>Шаг 2.</b> Яндекс откроет страницу с готовым токеном <code>y0_...</code> — скопируйте его, вставьте в поле <b>«OAuth-токен»</b> выше и нажмите <b>«Сохранить настройки заявок»</b>.
              </div>
            </div>
          </details>
          <label class="ld-check" id="ld-ym-token-clear-wrap" hidden><input type="checkbox" id="ld-ym-token-clear"><span><strong>Очистить сохранённый OAuth-токен</strong></span></label>
          <div class="ld-field-row2">
            <label class="ld-field">Цель качественной заявки<input id="ld-ym-qualified-goal" maxlength="128" value="qualified_lead" placeholder="qualified_lead"></label>
            <label class="ld-field">Цель некачественной (опционально)<input id="ld-ym-junk-goal" maxlength="128" placeholder="Оставьте пустым для стратегий"></label>
          </div>
          <label class="ld-check"><input type="checkbox" id="ld-ym-auto-sync"><span><strong>Отправлять в Метрику сразу после оценки</strong><span>Если выключено — заявки копятся в очереди и уходят по кнопке «В Метрику» или по cron.</span></span></label>
          <p class="ld-help">Если у заявки нет <code>ClientID</code>, но есть <code>yclid</code>, выгрузка автоматически отправит её отдельным пакетом по <code>YCLID</code>.</p>
        </div>

        <div class="ld-box">
          <h3>Telegram-бот (оценка заявок в чате)</h3>
          <label class="ld-check"><input type="checkbox" id="ld-tg-enabled"><span><strong>Отправлять новые заявки в Telegram</strong><span>С кнопками «Качественная / Некачественная» и поддержкой комментариев через Reply.</span></span></label>
          <div class="ld-field-row2">
            <label class="ld-field">Bot Token (<span id="ld-tg-token-badge">Не задан</span>)<input id="ld-tg-token" type="password" autocomplete="new-password" placeholder="123456:ABC-DEF..."></label>
            <label class="ld-field">Chat ID (через запятую, отдельный бот для каждого сайта)<input id="ld-tg-chat-id" placeholder="123456789 или -100..."></label>
          </div>
          <label class="ld-check" id="ld-tg-token-clear-wrap" hidden><input type="checkbox" id="ld-tg-token-clear"><span><strong>Очистить сохранённый токен бота</strong></span></label>
          <div class="ld-btn-row">
            <button type="button" class="fc-btn fc-btn-outline" id="ld-tg-setup">Подключить webhook (для кнопок)</button>
            <button type="button" class="fc-btn fc-btn-outline" id="ld-tg-test">Отправить тест</button>
          </div>
          <p class="ld-help" id="ld-tg-status" role="status" aria-live="polite">Создайте бота в @BotFather, узнайте Chat ID (например, через @userinfobot), сохраните настройки и нажмите «Подключить webhook».</p>
        </div>

        <div class="ld-box">
          <h3>Отдельный кабинет клиента</h3>
          <label class="ld-check"><input type="checkbox" id="ld-client-enabled"><span><strong>Включить отдельный кабинет заявок для клиента</strong><span>Клиент увидит только заявки этого сайта (без админки и чужих проектов), сможет ставить «Качественная / Некачественная», сумму и комментарий.</span></span></label>
          <label class="ld-field">Пароль для входа клиента (<span id="ld-client-pwd-badge">Не задан</span>)
            <div class="ld-copy-row">
              <input id="ld-client-password" type="text" autocomplete="new-password" maxlength="128" placeholder="Введите пароль (от 4 симв.) или нажмите «Сгенерировать»">
              <button type="button" class="fc-btn fc-btn-outline" id="ld-client-gen-pwd">Сгенерировать</button>
            </div>
          </label>
          <label class="ld-check" id="ld-client-pwd-clear-wrap" hidden><input type="checkbox" id="ld-client-pwd-clear"><span><strong>Убрать пароль (оставить вход только по секретной ссылке)</strong></span></label>
          <div id="ld-client-url-wrap" hidden>
            <label class="ld-field">Ссылка для клиента
              <div class="ld-copy-row">
                <input id="ld-client-url" type="text" readonly>
                <button type="button" class="fc-btn fc-btn-outline" id="ld-client-copy">Копировать</button>
                <a class="fc-btn fc-btn-outline" id="ld-client-open" href="#" target="_blank" rel="noopener noreferrer" style="text-decoration:none">Открыть</a>
              </div>
            </label>
            <div class="ld-btn-row" style="margin-top:8px">
              <button type="button" class="ld-btn-sm" id="ld-client-copy-invite">Скопировать доступ для клиента</button>
              <button type="button" class="ld-btn-sm" id="ld-client-regen">Сбросить сессии / сменить ссылку</button>
            </div>
          </div>
          <p class="ld-help">Смена пароля или сброс ссылки мгновенно завершает все активные сессии клиента.</p>
        </div>

        <div class="ld-box">
          <h3>Webhook для iframe-форм и тонкая настройка</h3>
          <label class="ld-field">Webhook URL (POST JSON или form-data)
            <div class="ld-copy-row">
              <input id="ld-webhook-url" type="text" readonly placeholder="Появится после включения модуля">
              <button type="button" class="fc-btn fc-btn-outline" id="ld-webhook-copy">Копировать</button>
            </div>
          </label>
          <div class="ld-btn-row">
            <button type="button" class="ld-btn-sm" id="ld-webhook-regen">Сменить токен вебхука</button>
          </div>
          <div class="ld-field-row2">
            <label class="ld-field">Собирать только эти формы (CSS, пусто — контактные формы)<input id="ld-capture-selectors" placeholder=".my-lead-form, #order-form"></label>
            <label class="ld-field">Игнорировать формы<input id="ld-ignore-selectors" placeholder=".newsletter-form, #calc"></label>
          </div>
        </div>
      </div>

      <div class="ld-settings-footer">
        <span class="collection-status" id="ld-settings-status" role="status" aria-live="polite"></span>
        <button type="button" class="fc-btn fc-btn-primary" id="ld-save-settings">Сохранить настройки заявок</button>
      </div>
    </div>
  </details>
</section>
</div>
<p class="footnote">ClickShot Metrika · Агрегированная аналитика без пользовательских идентификаторов</p>
</main>
</div>
<div class="site-modal" id="site-modal" hidden role="dialog" aria-modal="true" aria-labelledby="site-modal-title">
  <form class="site-modal-card" id="site-form">
    <div class="site-modal-head"><div><div class="eyebrow">Новый проект</div><h2 id="site-modal-title">Добавить сайт</h2></div><button type="button" class="site-modal-close" id="site-modal-close" aria-label="Закрыть">×</button></div>
    <p class="muted">Создадим отдельный счётчик. После добавления вы получите готовый код подключения.</p>
    <label class="modal-field">Название сайта<input id="new-name" required placeholder="Например, Мой Блог" autocomplete="off"></label>
    <label class="modal-field">Домены<input id="new-domains" required placeholder="blog.ru, www.blog.ru" autocomplete="off"><span>Несколько доменов укажите через запятую.</span></label>
    <div class="site-modal-actions"><button type="button" class="fc-btn fc-btn-outline" id="site-modal-cancel">Отмена</button><button id="add-site" class="fc-btn fc-btn-primary">Создать сайт</button></div>
  </form>
</div>

<script>
let currentGroup = 'day';
let currentMetric = 'visits';
let selectedSources = null;
let pendingSources = null;
let sitesById = {};
let latestStatsData = null;

const THEME_STORAGE_KEY = 'clickshot:admin-theme';
const TAB_TITLES = {
  stats: 'Статистика сайта',
  leads: 'Заявки и качество',
  settings: 'Настройки счётчика',
  cookie: 'Slide Cookie'
};

function currentTheme(){
  return document.documentElement.getAttribute('data-theme') === 'classic' ? 'classic' : 'neu';
}

function applyTheme(theme, persist){
  const next = theme === 'classic' ? 'classic' : 'neu';
  document.documentElement.setAttribute('data-theme', next);
  if(persist !== false){
    try { localStorage.setItem(THEME_STORAGE_KEY, next); } catch(e) {}
  }
  const text = next === 'neu' ? 'Классическая тема' : 'Неоморфная тема';
  document.querySelectorAll('[data-theme-toggle]').forEach(button => {
    const label = button.querySelector('[data-theme-label]');
    if(label) label.textContent = text; else button.textContent = text;
    button.setAttribute('aria-label', next === 'neu' ? 'Включить классическую тему' : 'Включить неоморфическую тему');
  });
  document.dispatchEvent(new CustomEvent('clickshot:theme', {detail: {theme: next}}));
}

document.querySelectorAll('[data-theme-toggle]').forEach(button => {
  button.addEventListener('click', () => applyTheme(currentTheme() === 'neu' ? 'classic' : 'neu'));
});

applyTheme(currentTheme(), false);

function switchTab(tab){
  document.querySelectorAll('.app-tab').forEach(item => {
    const active = item.dataset.tab === tab;
    item.classList.toggle('active', active);
    item.setAttribute('aria-selected', String(active));
  });
  document.querySelectorAll('[data-tab-panel]').forEach(panel => {
    panel.hidden = panel.dataset.tabPanel !== tab;
  });
  document.querySelectorAll('[data-neu-tab]').forEach(item => {
    item.classList.toggle('is-active', item.dataset.neuTab === tab);
  });
  const title = document.querySelector('#neu-title');
  if(title) title.textContent = TAB_TITLES[tab] || TAB_TITLES.stats;
  const period = document.querySelector('#neu-period');
  if(period) period.hidden = tab !== 'stats';
  // Период имеет смысл только для статистики — в остальных разделах он лишний.
  document.querySelectorAll('#days, #custom-range').forEach(element => {
    element.hidden = tab !== 'stats';
  });
  document.dispatchEvent(new CustomEvent('clickshot:tab', {detail: {tab}}));
}

// Дельты KPI к предыдущему периоду той же длины.
function applyDeltas(totals, previous){
  const set = (selector, result) => {
    const el = document.querySelector(selector);
    if(!el) return;
    el.textContent = result[0];
    el.className = 'neu-kpi-delta' + (result[1] ? ' is-' + result[1] : '');
  };
  const num = value => (value === null || value === undefined || value === '' ? null : Number(value));
  const ratio = (current, base) => {
    if(current === null || base === null) return ['—', ''];
    if(!base) return [current ? '▲ начало периода' : '0%', current ? 'up' : ''];
    const diff = (current - base) / base * 100;
    if(Math.abs(diff) < 0.05) return ['без изменений', ''];
    return [(diff > 0 ? '▲ ' : '▼ ') + Math.abs(diff).toFixed(1) + '%', diff > 0 ? 'up' : 'down'];
  };
  const points = (current, base) => {
    if(current === null || base === null) return ['—', ''];
    const diff = current - base;
    if(Math.abs(diff) < 0.05) return ['без изменений', ''];
    return [(diff > 0 ? '▲ ' : '▼ ') + Math.abs(diff).toFixed(1) + ' п.п.', diff > 0 ? 'up' : 'down'];
  };
  if(!totals){
    set('#pageviews-delta', ['—', '']);
    set('#visits-delta', ['—', '']);
    set('#bounce-delta', ['—', '']);
    set('#depth-delta', ['—', '']);
    return;
  }
  const prev = previous || {};
  set('#pageviews-delta', ratio(num(totals.pageviews), num(prev.pageviews)));
  set('#visits-delta', ratio(num(totals.visits), num(prev.visits)));
  set('#bounce-delta', points(num(totals.bounce_rate), num(prev.bounce_rate)));
  set('#depth-delta', ratio(num(totals.depth), num(prev.depth)));
}

function fmt(v){
  return new Intl.NumberFormat("ru-RU").format(Number(v||0));
}

// null means the value is unknown for the current report (e.g. under a source filter).
function fmtPercent(v){
  return v === null || v === undefined ? '—' : String(v).replace('.', ',') + '%';
}

function esc(v){
  if(v === null || v === undefined) return '';
  return String(v)
    .replace(/&/g, "&amp;")
    .replace(/</g, "&lt;")
    .replace(/>/g, "&gt;")
    .replace(/"/g, "&quot;")
    .replace(/'/g, "&#039;");
}

function syncSourceFilter(sources, enabled){
  const filter = document.querySelector('#source-filter');
  const options = document.querySelector('#source-options');
  const names = sources || [];
  filter.hidden = !enabled || names.length === 0;
  if(!enabled || names.length === 0 || filter.open) return;
  const activeSources = selectedSources === null ? names : names.filter(name => selectedSources.has(name));
  pendingSources = new Set(activeSources);
  options.innerHTML = names.map(name => '<label class="source-option"><input type="checkbox" value="' + esc(name) + '"' + (pendingSources.has(name) ? ' checked' : '') + '>' + esc(name) + '</label>').join('');
  options.querySelectorAll('input').forEach(input => input.addEventListener('change', () => {
    pendingSources = new Set(Array.from(options.querySelectorAll('input:checked')).map(item => item.value));
  }));
  document.querySelector('#source-filter-all').onclick = () => {
    pendingSources = new Set(names);
    options.querySelectorAll('input').forEach(input => { input.checked = true; });
  };
  document.querySelector('#source-filter-reset').onclick = () => {
    pendingSources = new Set(activeSources);
    options.querySelectorAll('input').forEach(input => { input.checked = pendingSources.has(input.value); });
  };
  document.querySelector('#source-filter-apply').onclick = () => {
    if(pendingSources.size > 100 && pendingSources.size !== names.length) {
      alert('Выберите до 100 источников или все');
      return;
    }
    selectedSources = pendingSources.size === 0 || pendingSources.size === names.length ? null : new Set(pendingSources);
    document.querySelector('#source-filter-label').textContent = selectedSources === null ? 'Источники: все' : 'Источники: ' + selectedSources.size;
    filter.open = false;
    loadStats();
  };
  const search = document.querySelector('#source-filter-search');
  search.oninput = () => {
    const query = search.value.trim().toLowerCase();
    options.querySelectorAll('.source-option').forEach(option => {
      option.hidden = query !== '' && !option.textContent.toLowerCase().includes(query);
    });
  };
  document.querySelector('#source-filter-label').textContent = selectedSources === null ? 'Источники: все' : 'Источники: ' + selectedSources.size;
}

document.querySelectorAll('.app-tab').forEach(button => {
  button.addEventListener('click', () => switchTab(button.dataset.tab));
});

async function loadSites(){
  try {
    const r = await fetch('/api/sites.php', {cache: 'no-store'});
    const d = await r.json();
    const select = document.querySelector('#site');
    const previousValue = select.value;
    
    const sites = (d && d.sites) ? d.sites.filter(s => s.is_active) : [];
    sitesById = Object.fromEntries(sites.map(s => [s.id, s]));
    window.clickshotSitesById = sitesById;
    
    select.innerHTML = sites.map(s => {
      const label = s.name ? esc(s.name) : esc(s.id);
      return '<option value="' + esc(s.id) + '">' + label + '</option>';
    }).join('');
    
    if(previousValue && sites.some(s => s.id === previousValue)){
      select.value = previousValue;
    } else if(sites.length > 0) {
      select.value = sites[0].id;
    }
  } catch(e) {
    console.error('Ошибка загрузки сайтов:', e);
  }
  renderCollectionSettings();
  renderSlideCookieSettings();
  updateSnippet();
  document.dispatchEvent(new CustomEvent('clickshot:site', {detail: {site: sitesById[document.querySelector('#site').value] || null}}));
}

function renderCollectionSettings(){
  const site = sitesById[document.querySelector('#site').value];
  const collection = site && site.collection ? site.collection : {pageviews:true, pages:true, referrers:true, visits:true, tech:false};
  document.querySelector('#collect-pageviews').checked = !!collection.pageviews;
  document.querySelector('#collect-pages').checked = !!collection.pages;
  document.querySelector('#collect-referrers').checked = !!collection.referrers;
  document.querySelector('#collect-visits').checked = !!collection.visits;
  document.querySelector('#collect-tech').checked = !!collection.tech;
  document.querySelector('#collection-status').textContent = site
    ? 'Включённые категории сохраняются только в виде агрегатов.'
    : 'Сначала выберите сайт.';
}

function applyCollectionVisibility(collection){
  const enabled = collection || {pageviews:true, pages:true, referrers:true, visits:true, tech:false};
  document.querySelector('#pageviews-card').hidden = !enabled.pageviews;
  document.querySelector('#visits-card').hidden = !enabled.visits;
  document.querySelector('#bounce-card').hidden = !enabled.visits;
  document.querySelector('#depth-card').hidden = !(enabled.pageviews && enabled.visits);
  document.querySelector('#metrics-cards').hidden = !(enabled.pageviews || enabled.visits);
  document.querySelector('#chart-panel').hidden = !(enabled.pageviews || enabled.visits);
  if (!enabled[currentMetric]) currentMetric = enabled.visits ? 'visits' : 'pageviews';
  document.querySelectorAll('.metric-tab').forEach(tab => {
    tab.hidden = !enabled[tab.dataset.metric];
    tab.classList.toggle('active', tab.dataset.metric === currentMetric);
    tab.setAttribute('aria-selected', String(tab.dataset.metric === currentMetric));
  });
  document.querySelector('#pages-panel').hidden = !enabled.pages;
  document.querySelector('#referrers-panel').hidden = !enabled.referrers;
  document.querySelector('#detail-panels').hidden = !(enabled.pages || enabled.referrers);
  document.querySelector('#tech-panels').hidden = !enabled.tech;
}

function updateSnippet(){
  const select = document.querySelector('#site');
  const id = (select && select.value) ? select.value : 'SITE_ID';
  const cookieToggle = document.querySelector('#slide-cookie-enabled');
  const cookieEnabled = cookieToggle ? cookieToggle.checked : !!currentSlideCookie().enabled;
  document.querySelector('#snippet').textContent = '<script src="https://metrika.clickshot.ru/counter.js?id=' + id + '" referrerpolicy="no-referrer"' + (cookieEnabled ? '' : ' async') + '><\/script>';
}

function currentSlideCookie(){
  const site = sitesById[document.querySelector('#site').value];
  return site && site.slide_cookie ? site.slide_cookie : {enabled:false, policy_url:'', param:'always', key:'', block_metrika:true, ym_counter:'', accent_color:'#C5FF1A', dark_color:'#0A0A0A', accent_text_color:'#C5FF1A', version:1, operator_name:'', operator_address:'', operator_email:'', consent_text:'', consent_days:180, strict_preconsent:true};
}

function updateSlidePreview(){
  const preview = document.querySelector('#slide-preview');
  if(!preview) return;
  const enabled = document.querySelector('#slide-cookie-enabled').checked;
  const cookies = document.querySelector('#slide-cookie-consent-enabled').checked;
  const managed = document.querySelector('#slide-block-metrika').checked;
  document.querySelectorAll('[data-cookie-option]').forEach(el => { el.hidden = !cookies; });
  document.querySelector('#slide-metrika-warning').hidden = managed;
  document.querySelector('#slide-metrika-hint').textContent = managed ? 'ClickShot управляет запуском счётчика. Вебвизор и карта кликов выключены.' : 'Метрика подключается своим кодом на сайте. ClickShot не блокирует и не останавливает её.';
  document.querySelector('.cookie-note').textContent = managed
    ? (cookies ? 'Укажите ID Метрики и оставьте на сайте только сниппет ClickShot. Удалите обычный код Метрики, её статические теги и пиксели: ClickShot сам загрузит счётчик после согласия.' : 'В режиме только слайдера согласие не запрашивается: Метрика останется заблокированной. Снимите галочку «Метрика только после согласия», чтобы использовать отдельно установленный счётчик.')
    : 'ClickShot не подключает Метрику и не управляет её работой. Установите обычный код указанного счётчика перед кодом ClickShot, чтобы учитывать показ и прохождение капчи. Отказ в баннере не остановит этот код.';
  const dialog = preview.querySelector('.sc-preview-dialog');
  dialog.querySelector('h3').textContent = cookies ? 'Сайт использует cookie' : (document.querySelector('#slide-challenge-title').value.trim() || 'Вы не робот?');
  dialog.querySelector('p').innerHTML = cookies
    ? (managed ? 'Аналитика включится с вашего согласия. Проведите слайдер вправо, чтобы разрешить её. ' : 'Метрика на сайте работает независимо от вашего выбора в этом окне. Слайдер сохраняет согласие; отказ не остановит отдельно установленный счётчик. ') + (document.querySelector('#slide-reject-action').value === 'slider' ? (managed ? 'При отказе потребуется проверка слайдером. После проверки доступ продолжится без сбора cookie для аналитики.' : 'При отказе потребуется проверка слайдером.') : 'Отказ не ограничивает доступ к сайту.') + '<br><a href="#">Согласие на аналитику</a> · <a href="#">Политика обработки данных</a>'
    : 'Проведите слайдер вправо для продолжения.';
  dialog.querySelector('.sc-preview-track-text').textContent = cookies ? 'Сдвиньте для согласия' : 'Сдвиньте для продолжения';
  dialog.lastElementChild.hidden = !cookies;
  dialog.lastElementChild.querySelector('a').textContent = managed ? 'Продолжить без аналитики' : 'Не принимать';
  preview.classList.toggle('is-off', !enabled);
  preview.style.setProperty('--sc-accent', document.querySelector('#slide-accent-color').value || '#C5FF1A');
  preview.style.setProperty('--sc-dark', document.querySelector('#slide-dark-color').value || '#0A0A0A');
  preview.style.setProperty('--sc-accent-text', document.querySelector('#slide-accent-text-color').value || '#C5FF1A');
  document.querySelector('#slide-preview-state').textContent = enabled ? 'как на сайте' : 'выключен';
}

function syncSlideParamField(){
  const param = document.querySelector('#slide-param');
  const key = document.querySelector('#slide-key');
  const hint = document.querySelector('#slide-key-hint');
  const always = param.value === 'always';
  key.disabled = always;
  if(always) key.value = '';
  key.placeholder = always ? 'Не требуется' : 'Введите значение параметра';
  hint.textContent = always
    ? 'Для «Всегда показывать» не требуется.'
    : 'Баннер появится, когда параметр в URL равен этому значению.';
}

function renderSlideCookieSettings(){
  const c = currentSlideCookie();
  document.querySelector('#slide-cookie-enabled').checked = !!c.enabled;
  document.querySelector('#slide-cookie-consent-enabled').checked = c.cookie_enabled !== false;
  document.querySelector('#slide-reject-action').value = c.reject_action || 'close';
  document.querySelector('#slide-challenge-title').value = c.challenge_title || 'Вы не робот?';
  document.querySelector('#slide-policy-url').value = c.policy_url || '';
  for (const name of ['operator-name','operator-address','operator-email','consent-text']) document.querySelector('#slide-' + name).value = c[name.replaceAll('-', '_')] || '';
  document.querySelector('#slide-consent-days').value = c.consent_days || 180;
  document.querySelector('#slide-param').value = c.param || 'always';
  document.querySelector('#slide-key').value = c.key || '';
  document.querySelector('#slide-ym-counter').value = c.ym_counter || '';
  document.querySelector('#slide-accent-color').value = c.accent_color || '#C5FF1A';
  document.querySelector('#slide-dark-color').value = c.dark_color || '#0A0A0A';
  document.querySelector('#slide-accent-text-color').value = c.accent_text_color || '#C5FF1A';
  document.querySelector('#slide-block-metrika').checked = c.block_metrika !== false;
  document.querySelector('#slide-reset-consent').checked = false;
  document.querySelector('#slide-cookie-config').hidden = !c.enabled;
  document.querySelector('#slide-cookie-status').classList.remove('is-error');
  document.querySelector('#slide-cookie-status').textContent = c.enabled ? (c.block_metrika === false ? 'Метрика подключается отдельно и работает независимо от баннера.' : c.cookie_enabled === false ? 'Только проверка слайдером. Метрика выключена.' : (c.operator_name && c.operator_address && c.operator_email && c.ym_counter) ? 'Версия согласия: ' + (c.version || 1) : 'Заполните оператора, адрес, email и ID Метрики: до этого доступен только отказ.') : 'Slide Cookie выключен.';
  syncSlideParamField();
  updateSlidePreview();
}

function toISO(d){
  const y = d.getFullYear();
  const m = String(d.getMonth() + 1).padStart(2, '0');
  const day = String(d.getDate()).padStart(2, '0');
  return y + '-' + m + '-' + day;
}

function initCustomDatesIfNeeded(){
  const fromEl = document.querySelector('#date-from');
  const toEl = document.querySelector('#date-to');
  if(!toEl.value){
    toEl.value = toISO(new Date());
  }
  if(!fromEl.value){
    const d = new Date();
    d.setDate(d.getDate() - 29);
    fromEl.value = toISO(d);
  }
}

async function loadStats(){
  const requestId = loadStats.requestId = (loadStats.requestId || 0) + 1;
  const error = document.querySelector('#error');
  error.style.display = 'none';
  const site = document.querySelector('#site').value;
  const daysSelect = document.querySelector('#days');
  const daysVal = daysSelect.value;

  const exportButton = document.querySelector('#export-csv');
  const key = JSON.stringify([site, daysVal, currentGroup, daysVal === 'custom' && document.querySelector('#date-from').value,
    daysVal === 'custom' && document.querySelector('#date-to').value, selectedSources && Array.from(selectedSources)]);
  if(!site || loadStats.key !== key){
    loadStats.key = key;
    exportButton.disabled = true;
    document.querySelector('#source-filter').open = false;
    document.querySelector('#pageviews').textContent='0';
    document.querySelector('#visits').textContent='0';
    document.querySelector('#depth').textContent='0';
    document.querySelector('#bounce-rate').textContent='0%';
    document.querySelector('#chart').innerHTML='';
    document.querySelector('#pages').innerHTML='';
    document.querySelector('#referrers').innerHTML='';
    document.querySelector('#campaigns').innerHTML='';
    document.querySelector('#campaigns-panel').hidden=true;
    ['#events', '#browsers', '#operating-systems', '#devices'].forEach(selector => {
      document.querySelector(selector).innerHTML = '';
    });
    document.querySelector('#source-filter').hidden = true;
    latestStatsData = null;
    window.clickshotStats = null;
    applyDeltas(null, null);
    document.dispatchEvent(new CustomEvent('clickshot:stats', {detail:null}));
  }
  loadStats.busy = !!site;
  if(!site) return;

  let url = '/api/stats.php?site=' + encodeURIComponent(site) + '&group=' + currentGroup + '&t=' + Date.now();
  if(daysVal === 'custom'){
    initCustomDatesIfNeeded();
    const from = document.querySelector('#date-from').value;
    const to = document.querySelector('#date-to').value;
    if(from) url += '&from=' + encodeURIComponent(from);
    if(to) url += '&to=' + encodeURIComponent(to);
  } else {
    url += '&days=' + encodeURIComponent(daysVal);
  }
  if(selectedSources && selectedSources.size) url += '&sources=' + encodeURIComponent(Array.from(selectedSources).join(','));

  try {
    const r = await fetch(url, {cache:'no-store'});
    if(!r.ok) throw new Error('HTTP ' + r.status);
    const d = await r.json();
    if (requestId !== loadStats.requestId) return;
    if (selectedSources && d.collection.referrers === false) {
      selectedSources = pendingSources = null;
      return loadStats();
    }
    if(d.site && d.site.id !== site) throw new Error('Сайт отчёта изменился');
    latestStatsData = d;
    exportButton.disabled = false;
    window.clickshotStats = d;
    applyCollectionVisibility(d.collection);
    applyDeltas(d.totals, d.previous);
    document.dispatchEvent(new CustomEvent('clickshot:stats', {detail: d}));
    syncSourceFilter(d.available_sources, !!(d.collection && d.collection.referrers));
    document.querySelector('#pageviews').textContent = fmt(d.totals.pageviews);
    document.querySelector('#visits').textContent = fmt(d.totals.visits);
    document.querySelector('#depth').textContent = String(d.totals.depth).replace('.',',');
    document.querySelector('#bounce-rate').textContent = fmtPercent(d.totals.bounce_rate);
    
    const max = Math.max(1, ...(d.daily || []).map(x => Number(x[currentMetric] || 0)));
    
    document.querySelector('#chart').innerHTML = (d.daily || []).map(x => 
      '<div class="bar-wrap" data-tip="' + esc(x.label) + ': ' + fmt(x[currentMetric]) + '"><div class="bar" style="height:' + Math.max(1, Math.round(Number(x[currentMetric] || 0)/max*100)) + '%"></div></div>'
    ).join('');
    
    document.querySelector('#pages').innerHTML = (d.pages || []).map(x => 
      '<tr><td>' + esc(x.path) + '</td><td class="num">' + fmt(x.pageviews) + '</td><td class="num">' + fmt(x.visits) + '</td></tr>'
    ).join('');
    
    document.querySelector('#referrers').innerHTML = (d.referrers || []).map(x => 
      '<tr><td>' + esc(x.referrer) + '</td><td class="num">' + fmt(x.pageviews) + '</td><td class="num">' + fmt(x.visits) + '</td></tr>'
    ).join('');

    const campaigns = d.campaigns || [];
    document.querySelector('#campaigns-panel').hidden = campaigns.length === 0;
    document.querySelector('#campaigns').innerHTML = campaigns.map(x =>
      '<tr><td>' + esc(x.source) + '</td><td>' + esc(x.medium) + '</td><td>' + esc(x.campaign) + '</td><td class="num">' + fmt(x.pageviews) + '</td><td class="num">' + fmt(x.visits) + '</td></tr>'
    ).join('');

    const techRows = (rows) => (rows || []).map(x =>
      '<tr><td>' + esc(x.label) + '</td><td class="num">' + fmt(x.pageviews) + '</td></tr>'
    ).join('');
    document.querySelector('#browsers').innerHTML = techRows(d.tech && d.tech.browsers);
    document.querySelector('#operating-systems').innerHTML = techRows(d.tech && d.tech.os);
    document.querySelector('#devices').innerHTML = techRows(d.tech && d.tech.devices);

    const eventsPanel = document.querySelector('#events-panel');
    const eventsBody = document.querySelector('#events');
    const showEvents = true;
    eventsPanel.hidden = !showEvents;
    eventsBody.innerHTML = showEvents ? (d.events || []).map(x => {
      const events = Number(x.events || 0);
      const visits = Number(x.visits || 0);
      return '<tr><td>' + esc(x.name) + '</td><td class="num">' + fmt(events) + '</td><td class="num">' + fmt(visits) + '</td><td class="num">' + fmtPercent(x.cr) + '</td></tr>';
    }).join('') : '';
  } catch(e) {
    console.error('Ошибка загрузки статистики:', e);
    if (requestId !== loadStats.requestId) return;
    error.textContent = 'Не удалось загрузить статистику. Показанные данные могут быть устаревшими.';
    error.style.display = 'block';
    exportButton.disabled = true;
    latestStatsData = null;
  } finally {
    if(requestId === loadStats.requestId) loadStats.busy = false;
  }
}

document.querySelectorAll('.btn-group').forEach(btn => {
  btn.addEventListener('click', (e) => {
    document.querySelectorAll('.btn-group').forEach(b => b.classList.remove('active'));
    e.target.classList.add('active');
    currentGroup = e.target.dataset.group;
    loadStats();
  });
});

document.querySelectorAll('.metric-tab').forEach(btn => {
  btn.addEventListener('click', (e) => {
    document.querySelectorAll('.metric-tab').forEach(tab => {
      tab.classList.remove('active');
      tab.setAttribute('aria-selected', 'false');
    });
    e.currentTarget.classList.add('active');
    e.currentTarget.setAttribute('aria-selected', 'true');
    currentMetric = e.currentTarget.dataset.metric;
    loadStats();
  });
});

function selectSite(){
  selectedSources = null;
  renderCollectionSettings();
  renderSlideCookieSettings();
  updateSnippet();
  document.querySelector('#collection-status').textContent = '';
  document.querySelector('#slide-cookie-status').textContent = '';
  const checkStatus = document.querySelector('#check-install-status');
  checkStatus.textContent = '';
  checkStatus.className = 'snippet-status';
  document.dispatchEvent(new CustomEvent('clickshot:site', {detail: {site: sitesById[document.querySelector('#site').value] || null}}));
  loadStats();
}
document.querySelector('#site').addEventListener('change', selectSite);

document.querySelector('#slide-cookie-enabled').addEventListener('change', (e) => {
  document.querySelector('#slide-cookie-config').hidden = !e.target.checked;
  updateSlidePreview();
  updateSnippet();
});

document.querySelector('#slide-cookie-consent-enabled').addEventListener('change', updateSlidePreview);
document.querySelector('#slide-challenge-title').addEventListener('input', updateSlidePreview);
document.querySelector('#slide-block-metrika').addEventListener('change', updateSlidePreview);
document.querySelector('#slide-reject-action').addEventListener('change', updateSlidePreview);

document.querySelector('#slide-param').addEventListener('change', syncSlideParamField);

['#slide-accent-color', '#slide-dark-color', '#slide-accent-text-color'].forEach(selector => {
  document.querySelector(selector).addEventListener('input', updateSlidePreview);
});

document.querySelector('#save-slide-cookie').addEventListener('click', async () => {
  const site = document.querySelector('#site').value;
  if(!site) return;
  const button = document.querySelector('#save-slide-cookie');
  const status = document.querySelector('#slide-cookie-status');
  const slide_cookie = {
    enabled: document.querySelector('#slide-cookie-enabled').checked,
    cookie_enabled: document.querySelector('#slide-cookie-consent-enabled').checked,
    challenge_title: document.querySelector('#slide-challenge-title').value.trim(),
    reject_action: document.querySelector('#slide-reject-action').value,
    policy_url: document.querySelector('#slide-policy-url').value.trim(),
    param: document.querySelector('#slide-param').value.trim() || 'always',
    key: document.querySelector('#slide-key').value.trim(),
    ym_counter: document.querySelector('#slide-ym-counter').value.replace(/\s+/g, ''),
    block_metrika: document.querySelector('#slide-block-metrika').checked,
    operator_name: document.querySelector('#slide-operator-name').value.trim(),
    operator_address: document.querySelector('#slide-operator-address').value.trim(),
    operator_email: document.querySelector('#slide-operator-email').value.trim(),
    consent_text: document.querySelector('#slide-consent-text').value.trim(),
    consent_days: Number(document.querySelector('#slide-consent-days').value),
    strict_preconsent: true,
    accent_color: document.querySelector('#slide-accent-color').value,
    dark_color: document.querySelector('#slide-dark-color').value,
    accent_text_color: document.querySelector('#slide-accent-text-color').value,
    reset_consent: document.querySelector('#slide-reset-consent').checked
  };
  // Ignore unfinished edits in the hidden cookie section; keep its saved settings.
  if (!slide_cookie.cookie_enabled) {
    for (const key of ['policy_url', 'operator_name', 'operator_address', 'operator_email', 'consent_text', 'consent_days', 'reject_action']) delete slide_cookie[key];
  }
  button.disabled = true; status.textContent = 'Сохраняем…'; status.classList.remove('is-error');
  try {
    const r = await fetch('/api/sites.php', {method:'PUT', headers:{'Content-Type':'application/json'}, body:JSON.stringify({id:site, slide_cookie})});
    const d = await r.json().catch(() => { throw new Error('Сервер вернул HTTP ' + r.status + ', попробуйте ещё раз'); });
    if(!r.ok || !d.ok) throw new Error(d.error || 'Не удалось сохранить Slide Cookie');
    sitesById[site].slide_cookie = d.slide_cookie;
    if (document.querySelector('#site').value !== site) return;
    renderSlideCookieSettings(); updateSnippet();
    status.textContent = 'Сохранено. Скопируйте обновлённый код подключения.';
  } catch(e) { if (document.querySelector('#site').value === site) { status.textContent = e.message || 'Не удалось сохранить Slide Cookie'; status.classList.add('is-error'); } }
  finally { button.disabled = false; }
});

document.querySelector('#save-collection').addEventListener('click', async () => {
  const site = document.querySelector('#site').value;
  if(!site) return;
  const button = document.querySelector('#save-collection');
  const status = document.querySelector('#collection-status');
  const collection = {
    pageviews: document.querySelector('#collect-pageviews').checked,
    pages: document.querySelector('#collect-pages').checked,
    referrers: document.querySelector('#collect-referrers').checked,
    visits: document.querySelector('#collect-visits').checked,
    tech: document.querySelector('#collect-tech').checked
  };
  button.disabled = true;
  status.textContent = 'Сохраняем…';
  try {
    const r = await fetch('/api/sites.php', {
      method: 'PUT', headers: {'Content-Type': 'application/json'},
      body: JSON.stringify({id: site, collection})
    });
    const d = await r.json();
    if(!r.ok || !d.ok) throw new Error(d.error || 'Не удалось сохранить настройки');
    sitesById[site].collection = d.collection;
    if (document.querySelector('#site').value !== site) return;
    if (!d.collection.referrers) {
      selectedSources = pendingSources = null;
      document.querySelector('#source-filter').open = false;
    }
    status.textContent = 'Сохранено. Новые события будут собираться по этим правилам.';
    loadStats();
  } catch(e) {
    if (document.querySelector('#site').value === site) status.textContent = e.message || 'Не удалось сохранить настройки';
  } finally {
    button.disabled = false;
  }
});

const daysSelect = document.querySelector('#days');
const customRange = document.querySelector('#custom-range');

daysSelect.addEventListener('change', () => {
  if(daysSelect.value === 'custom'){
    customRange.style.display = 'inline-flex';
    initCustomDatesIfNeeded();
  } else {
    customRange.style.display = 'none';
  }
  loadStats();
});

document.querySelector('#date-from').addEventListener('change', () => {
  if(daysSelect.value === 'custom') loadStats();
});

document.querySelector('#date-to').addEventListener('change', () => {
  if(daysSelect.value === 'custom') loadStats();
});

document.querySelector('#reload').addEventListener('click', loadStats);

document.querySelector('#delete-site').addEventListener('click', async () => {
  const select = document.querySelector('#site');
  const siteId = select.value;
  const siteName = select.options[select.selectedIndex] ? select.options[select.selectedIndex].text : siteId;
  if(!siteId) return;
  
  if(!confirm('Вы действительно хотите удалить сайт "' + siteName + '" и все связанные данные, включая статистику, заявки, настройки и журнал согласий? Это действие необратимо.')) return;

  const r = await fetch('/api/sites.php', {
    method: 'DELETE',
    headers: {'Content-Type': 'application/json'},
    body: JSON.stringify({id: siteId})
  });
  const res = await r.json();
  if(r.ok && res.ok){
    await loadSites();
    selectSite();
  } else {
    alert(res.error || 'Не удалось удалить сайт');
  }
});

document.querySelector('#copy-btn').addEventListener('click', async () => {
  const code = document.querySelector('#snippet').textContent;
  if(!code) return;
  try {
    await navigator.clipboard.writeText(code);
    const btn = document.querySelector('#copy-btn');
    btn.textContent = 'Скопировано!';
    btn.classList.add('copied');
    setTimeout(() => {
      btn.textContent = 'Скопировать код';
      btn.classList.remove('copied');
    }, 2000);
  } catch(e) {
    alert('Не удалось скопировать код');
  }
});

document.querySelector('#check-install').addEventListener('click', async () => {
  const siteId = document.querySelector('#site').value;
  const button = document.querySelector('#check-install');
  const status = document.querySelector('#check-install-status');
  if (!siteId) return;
  button.disabled = true;
  status.className = 'snippet-status';
  status.textContent = 'Проверяем главную страницу…';
  try {
    const response = await fetch('/api/check-install.php?site=' + encodeURIComponent(siteId), {cache: 'no-store'});
    const result = await response.json();
    if (document.querySelector('#site').value !== siteId) return;
    if (!response.ok || !result.ok) throw new Error(result.error || 'Не удалось проверить установку');
    const found = result.checks.filter(item => item.status === 'installed').map(item => item.domain);
    if (found.length) {
      status.className = 'snippet-status is-ok';
      status.textContent = 'Код найден: ' + found.join(', ');
      if (result.checks.some(item => item.warnings && item.warnings.length)) {
        status.className = 'snippet-status is-error';
        status.textContent += currentSlideCookie().enabled && currentSlideCookie().block_metrika
          ? '. Проверьте порядок скриптов и сторонние теги. Для управляемой Метрики оставьте только синхронный код ClickShot.'
          : '. Проверьте сторонние теги и порядок подключения. Внешней Метрикой управляет сайт.';
      }
    } else {
      const unavailable = result.checks.every(item => item.status === 'unavailable');
      status.className = 'snippet-status is-error';
      status.textContent = unavailable ? 'Сайт недоступен для проверки' : 'Установка не подтверждена в HTML главной страницы. Динамическое подключение проверяется в браузере.';
    }
  } catch (error) {
    if (document.querySelector('#site').value === siteId) {
      status.className = 'snippet-status is-error';
      status.textContent = error.message || 'Не удалось проверить установку';
    }
  } finally {
    button.disabled = false;
  }
});

const siteModal = document.querySelector('#site-modal');
function openSiteModal(){
  siteModal.hidden = false;
  requestAnimationFrame(() => siteModal.classList.add('is-open'));
  document.querySelector('#new-name').focus();
}
function closeSiteModal(){
  siteModal.classList.remove('is-open');
  setTimeout(() => { siteModal.hidden = true; }, 220);
}
document.querySelector('#add-site-open').addEventListener('click', openSiteModal);
document.querySelector('#site-modal-close').addEventListener('click', closeSiteModal);
document.querySelector('#site-modal-cancel').addEventListener('click', closeSiteModal);
siteModal.addEventListener('click', (e) => { if(e.target === siteModal) closeSiteModal(); });
document.addEventListener('keydown', (e) => { if(e.key === 'Escape' && !siteModal.hidden) closeSiteModal(); });
document.querySelector('#site-form').addEventListener('submit', (e) => {
  e.preventDefault();
  document.querySelector('#add-site').click();
});

document.querySelector('#add-site').addEventListener('click', async (e) => {
  e.preventDefault();
  const nameVal = document.querySelector('#new-name').value.trim();
  const domainsVal = document.querySelector('#new-domains').value.split(',').map(x => x.trim()).filter(Boolean);
  
  if(!nameVal || !domainsVal.length){
    alert('Укажите название и хотя бы один домен');
    return;
  }
  
  const payload = { name: nameVal, domains: domainsVal };
  const r = await fetch('/api/sites.php', {
    method: 'POST',
    headers: {'Content-Type': 'application/json'},
    body: JSON.stringify(payload)
  });
  const res = await r.json();
  if(r.ok && res.ok){
    document.querySelector('#new-name').value = '';
    document.querySelector('#new-domains').value = '';
    await loadSites();
    if(res.id) document.querySelector('#site').value = res.id;
    selectSite();
    closeSiteModal();
  } else {
    alert(res.error || 'Не удалось добавить сайт');
  }
});

document.querySelector('#export-csv').addEventListener('click', () => {
  if (!latestStatsData || latestStatsData.site.id !== document.querySelector('#site').value) {
    alert('Сначала выберите сайт и дождитесь загрузки статистики');
    return;
  }
  const d = latestStatsData;
  const siteName = d.site.name || d.site.id;
  const lines = [];
  lines.push(['Отчёт ClickShot Metrika: ' + siteName]);
  lines.push(['Период', d.from + ' — ' + d.to]);
  lines.push([]);
  lines.push(['СВОДКА']);
  lines.push(['Просмотры', d.totals.pageviews]);
  lines.push(['Визиты', d.totals.visits]);
  lines.push(['Отказы', fmtPercent(d.totals.bounce_rate)]);
  lines.push(['Глубина', d.totals.depth]);
  lines.push([]);

  lines.push(['Срез экрана', 'До 30 страниц, источников и целей, до 50 кампаний']);
  if(selectedSources) lines.push(['Фильтр источников', Array.from(selectedSources).join(', ')]);
  lines.push([{day:'ДИНАМИКА ПО ДНЯМ',week:'ДИНАМИКА ПО НЕДЕЛЯМ',month:'ДИНАМИКА ПО МЕСЯЦАМ'}[d.group]]);
  lines.push(['Дата', 'Просмотры', 'Визиты']);
  (d.daily || []).forEach(x => {
    lines.push([x.label, x.pageviews, x.visits]);
  });
  lines.push([]);

  if (d.pages && d.pages.length) {
    lines.push(['ПОПУЛЯРНЫЕ СТРАНИЦЫ']);
    lines.push(['Путь / шаблон', 'Просмотры', 'Входы']);
    d.pages.forEach(x => lines.push([x.path, x.pageviews, x.visits]));
    lines.push([]);
  }

  if (d.referrers && d.referrers.length) {
    lines.push(['ИСТОЧНИКИ']);
    lines.push(['Источник', 'Просмотры', 'Визиты']);
    d.referrers.forEach(x => lines.push([x.referrer, x.pageviews, x.visits]));
    lines.push([]);
  }

  if (d.campaigns && d.campaigns.length) {
    lines.push(['РЕКЛАМНЫЕ КАМПАНИИ (UTM)']);
    lines.push(['Источник (utm_source)', 'Канал (utm_medium)', 'Кампания (utm_campaign)', 'Просмотры', 'Визиты']);
    d.campaigns.forEach(x => lines.push([x.source, x.medium, x.campaign, x.pageviews, x.visits]));
    lines.push([]);
  }

  if (d.events && d.events.length) {
    lines.push(['ЦЕЛИ И СОБЫТИЯ']);
    lines.push(['Событие', 'Срабатывания', 'Визиты', 'Конверсия (%)']);
    d.events.forEach(x => lines.push([x.name, x.events, x.visits, fmtPercent(x.cr)]));
    lines.push([]);
  }

  for (const [dimension, label] of [['browsers','Браузер'],['os','ОС'],['devices','Устройство']]) {
    const rows = d.tech?.[dimension] || [];
    if (!rows.length) continue;
    lines.push([label,'Просмотры','Визиты']);
    rows.forEach(row=>lines.push([row.label,row.pageviews,row.visits]));
    lines.push([]);
  }
  const csvCell = cell => {
    let str = String(cell === null || cell === undefined ? '' : cell);
    // Paths, sources and UTM values come from visitors: keep Excel from running them as formulas.
    if (typeof cell === 'string' && /^[=+\-@\t\r]/.test(str)) str = "'" + str;
    return /[",;\n\r]/.test(str) ? '"' + str.replace(/"/g, '""') + '"' : str;
  };
  const csvContent = '\uFEFF' + lines.map(row => row.map(csvCell).join(';')).join('\r\n');

  const blob = new Blob([csvContent], {type: 'text/csv;charset=utf-8;'});
  const link = document.createElement('a');
  link.href = URL.createObjectURL(blob);
  link.download = 'clickshot-report-' + (d.site ? d.site.id : 'export') + '-' + d.from + '-' + d.to + '.csv';
  document.body.appendChild(link);
  link.click();
  link.remove();
  setTimeout(() => URL.revokeObjectURL(link.href), 0);
});

(async () => {
  await loadSites();
  await loadStats();
})();
</script>
</body>
</html>
