<?php
/*
 * Snippet "Clase: audios y material descargable" (Code Snippets #34, front-end).
 * Estilos del bloque .aei-contenido-clase de cada clase del curso: el audio de la clase
 * (episodio de Spotify o MP3 propio), la lista de PDF para descargar y la nota de pendiente.
 * El snippet "Clase con contenido propio" (#26) pone el bloque dentro del diseño de clase.
 *
 * Reproductor de MP3: la clase trae <div class="aei-mp3" data-titulo="..."><audio controls src="..."></audio></div>.
 * Sin JavaScript se ve el reproductor del navegador; con JavaScript se cambia por uno de la marca
 * (reproducir/pausa, barra, ±15 s, velocidad y descarga). Solo suena un audio a la vez.
 * Los eventos se escuchan en fase de captura: el diseño de clase corta la propagación de los clics.
 */
add_action( 'wp_footer', function () {
	if ( ! is_singular( 'lesson' ) ) {
		return;
	}
	?>
	<style id="aei-clase-recursos-css">
	  .aei-contenido-clase .aei-rec-titulo{margin:0 0 10px;font-family:'Montserrat',sans-serif;font-size:12px;font-weight:600;letter-spacing:.14em;text-transform:uppercase;color:#AE1565}
	  .aei-contenido-clase .aei-audio{margin:0 0 22px}
	  .aei-contenido-clase .aei-audio iframe{display:block;width:100%;height:152px;border:0;border-radius:14px}
	  .aei-contenido-clase .aei-recursos{display:grid;gap:10px;margin:0 0 18px}
	  .aei-rec-item{display:flex;align-items:center;gap:14px;padding:12px 14px;border-radius:14px;background:#fff;border:1px solid #F3D3E3;text-decoration:none !important;color:#2A1622;transition:border-color .2s,box-shadow .2s}
	  .aei-rec-item:hover{border-color:#E7A3C4;box-shadow:0 14px 30px -18px rgba(214,32,126,.45)}
	  .aei-rec-item:focus-visible{outline:2px solid #D6207E;outline-offset:3px}
	  .aei-rec-ico{flex:none;display:inline-flex;align-items:center;justify-content:center;width:40px;height:40px;border-radius:10px;background:#FDE7F1;color:#AE1565;font-family:'Montserrat',sans-serif;font-size:11px;font-weight:700;letter-spacing:.04em}
	  .aei-rec-nombre{flex:1;min-width:0;font-family:'Montserrat',sans-serif;font-size:14px;font-weight:600;line-height:1.35}
	  .aei-rec-btn{flex:none;font-family:'Montserrat',sans-serif;font-size:13px;font-weight:600;color:#D6207E}
	  .aei-contenido-clase .aei-pendiente{margin:0 0 18px;padding:12px 14px;border-left:3px solid #E7A3C4;background:#FFF6FA;border-radius:0 12px 12px 0;font-size:14px;line-height:1.55;color:#5C4150}
	  .aei-audios{display:grid;gap:10px}
	  .aei-mp3 audio{display:block;width:100%}
	  .aei-mp3.is-listo audio{display:none}
	  .aei-mp3-ui{display:flex;align-items:center;gap:16px;padding:16px 18px;border-radius:14px;background:#fff;border:1px solid #F3D3E3;font-family:'Montserrat',sans-serif;transition:border-color .2s,box-shadow .2s}
	  .aei-mp3.is-sonando .aei-mp3-ui{border-color:#E7A3C4;box-shadow:0 16px 36px -24px rgba(214,32,126,.55)}
	  .aei-mp3-ui .aei-mp3-play{flex:none;margin:0;min-width:0;line-height:1;text-transform:none;display:inline-flex;align-items:center;justify-content:center;width:52px;height:52px;padding:0;border:0;border-radius:50%;background:#D6207E;color:#fff;cursor:pointer;box-shadow:0 12px 26px -12px rgba(214,32,126,.75);transition:background-color .2s}
	  .aei-mp3-ui .aei-mp3-play:hover,.aei-mp3-ui .aei-mp3-play:focus{background:#AE1565;color:#fff}
	  .aei-mp3-ui .aei-mp3-play:focus-visible,.aei-mp3-ui .aei-mp3-ctrl button:focus-visible,.aei-mp3-ui .aei-mp3-bajar:focus-visible{outline:2px solid #D6207E;outline-offset:3px}
	  .aei-mp3-play svg{display:block;width:22px;height:22px;fill:currentColor}
	  .aei-mp3-cuerpo{flex:1;min-width:0}
	  .aei-mp3-titulo{margin:0 0 8px !important;font-size:15px;font-weight:600;line-height:1.3;color:#2A1622}
	  .aei-mp3-linea{display:flex;align-items:center;gap:10px}
	  .aei-mp3-t{flex:none;min-width:36px;font-size:12px;font-weight:500;color:#8A7280;font-variant-numeric:tabular-nums}
	  .aei-mp3-dur{text-align:right}
	  .aei-mp3-ui input.aei-mp3-barra{-webkit-appearance:none;appearance:none;flex:1;width:auto;min-width:0;height:6px;margin:0;padding:0;border:0;border-radius:999px;outline:0;box-shadow:none;background:linear-gradient(to right,#D6207E var(--p,0%),#F6DCE8 var(--p,0%));cursor:pointer}
	  .aei-mp3-ui input.aei-mp3-barra:focus{border:0;box-shadow:none}
	  .aei-mp3-ui input.aei-mp3-barra:focus-visible{outline:2px solid #D6207E;outline-offset:4px}
	  .aei-mp3-ui input.aei-mp3-barra::-webkit-slider-thumb{-webkit-appearance:none;appearance:none;width:14px;height:14px;border-radius:50%;background:#D6207E;border:2px solid #fff;box-shadow:0 1px 4px rgba(42,22,34,.35)}
	  .aei-mp3-ui input.aei-mp3-barra::-moz-range-thumb{width:12px;height:12px;border-radius:50%;background:#D6207E;border:2px solid #fff;box-shadow:0 1px 4px rgba(42,22,34,.35)}
	  .aei-mp3-ui input.aei-mp3-barra::-moz-range-track{background:transparent}
	  .aei-mp3-ctrl{display:flex;align-items:center;gap:18px;margin-top:8px}
	  .aei-mp3-ui .aei-mp3-ctrl button{min-height:28px;min-width:0;margin:0;padding:0;border:0;border-radius:0;background:none;box-shadow:none;text-transform:none;line-height:1.2;font-family:inherit;font-size:12px;font-weight:600;letter-spacing:.03em;color:#AE1565;cursor:pointer}
	  .aei-mp3-ui .aei-mp3-ctrl button:hover,.aei-mp3-ui .aei-mp3-ctrl button:focus{background:none;color:#D6207E;box-shadow:none}
	  .aei-mp3-bajar{margin-left:auto;font-size:12px;font-weight:600;color:#D6207E !important;text-decoration:none !important}
	  .aei-mp3-bajar:hover{color:#AE1565 !important}
	  @media (max-width:480px){
	    .aei-rec-btn{display:none}
	    .aei-mp3-ui{gap:12px;padding:14px}
	    .aei-mp3-ui .aei-mp3-play{width:46px;height:46px}
	    .aei-mp3-ctrl{gap:14px}
	  }
	  @media (prefers-reduced-motion:reduce){ .aei-rec-item,.aei-mp3-ui,.aei-mp3-play{transition:none} }
	</style>
	<script>
	(function(){
	  var PLAY='<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M8 5.6v12.8a1 1 0 0 0 1.52.85l10.2-6.4a1 1 0 0 0 0-1.7L9.52 4.75A1 1 0 0 0 8 5.6z"/></svg>';
	  var PAUSA='<svg viewBox="0 0 24 24" aria-hidden="true"><rect x="6.5" y="5" width="4" height="14" rx="1.2"/><rect x="13.5" y="5" width="4" height="14" rx="1.2"/></svg>';
	  var VEL=[1,1.25,1.5,0.75];
	  function hora(s){ if(!isFinite(s)||s<0){ s=0; } s=Math.floor(s); var m=Math.floor(s/60), r=s%60; return m+':'+(r<10?'0':'')+r; }
	  function caja(el){ return el && el.closest ? el.closest('.aei-mp3') : null; }
	  function pintar(box){
	    var a=box.querySelector('audio'), ui=box.querySelector('.aei-mp3-ui'); if(!a||!ui){ return; }
	    var d=a.duration, t=a.currentTime, barra=ui.querySelector('.aei-mp3-barra');
	    ui.querySelector('.aei-mp3-act').textContent=hora(t);
	    ui.querySelector('.aei-mp3-dur').textContent=isFinite(d)&&d>0?hora(d):'--:--';
	    if(!box.arrastrando){ var p=isFinite(d)&&d>0?t/d*100:0; barra.value=Math.round(p*10); barra.style.setProperty('--p',p+'%'); barra.setAttribute('aria-valuetext',hora(t)+' de '+(isFinite(d)?hora(d):'')); }
	    var btn=ui.querySelector('.aei-mp3-play'), sonando=!a.paused&&!a.ended;
	    btn.innerHTML=sonando?PAUSA:PLAY; btn.setAttribute('aria-label',sonando?'Pausar':'Reproducir');
	    box.classList.toggle('is-sonando',sonando);
	  }
	  function montar(box){
	    if(box.querySelector('.aei-mp3-ui')){ return; }
	    var a=box.querySelector('audio'); if(!a){ return; }
	    var src=a.getAttribute('src')||(a.querySelector('source')||{}).src||'';
	    a.removeAttribute('controls'); a.preload='metadata';
	    var ui=document.createElement('div'); ui.className='aei-mp3-ui';
	    ui.innerHTML='<button type="button" class="aei-mp3-play" aria-label="Reproducir">'+PLAY+'</button>'
	      +'<div class="aei-mp3-cuerpo"><p class="aei-mp3-titulo"></p>'
	      +'<div class="aei-mp3-linea"><span class="aei-mp3-t aei-mp3-act">0:00</span><input class="aei-mp3-barra" type="range" min="0" max="1000" step="1" value="0" aria-label="Posición del audio"><span class="aei-mp3-t aei-mp3-dur">--:--</span></div>'
	      +'<div class="aei-mp3-ctrl"><button type="button" data-salto="-15" aria-label="Retroceder 15 segundos">−15 s</button><button type="button" data-salto="15" aria-label="Adelantar 15 segundos">+15 s</button><button type="button" class="aei-mp3-vel" aria-label="Velocidad: 1×">1×</button><a class="aei-mp3-bajar" download>Descargar</a></div></div>';
	    ui.querySelector('.aei-mp3-titulo').textContent=box.getAttribute('data-titulo')||'Audio de la clase';
	    ui.querySelector('.aei-mp3-bajar').href=src;
	    box.appendChild(ui); box.classList.add('is-listo'); pintar(box);
	  }
	  function todos(){ var l=document.querySelectorAll('.aei-mp3'); for(var i=0;i<l.length;i++){ montar(l[i]); } }
	  document.addEventListener('click',function(e){
	    var box=caja(e.target); if(!box){ return; }
	    var a=box.querySelector('audio'); if(!a){ return; }
	    if(e.target.closest('.aei-mp3-play')){
	      if(a.paused||a.ended){
	        var otros=document.querySelectorAll('.aei-mp3 audio'); for(var i=0;i<otros.length;i++){ if(otros[i]!==a){ otros[i].pause(); } }
	        var pr=a.play(); if(pr&&pr.catch){ pr.catch(function(){}); }
	      } else { a.pause(); }
	      return;
	    }
	    var s=e.target.closest('[data-salto]');
	    if(s){ var d=isFinite(a.duration)?a.duration:Infinity; a.currentTime=Math.max(0,Math.min(d,a.currentTime+parseFloat(s.getAttribute('data-salto')))); pintar(box); return; }
	    var v=e.target.closest('.aei-mp3-vel');
	    if(v){ var k=(VEL.indexOf(a.playbackRate)+1)%VEL.length; a.playbackRate=VEL[k]; v.textContent=String(VEL[k]).replace('.',',')+'×'; v.setAttribute('aria-label','Velocidad: '+v.textContent); }
	  },true);
	  document.addEventListener('input',function(e){
	    if(!e.target.classList||!e.target.classList.contains('aei-mp3-barra')){ return; }
	    var box=caja(e.target), a=box&&box.querySelector('audio'); if(!a){ return; }
	    var p=e.target.value/10; e.target.style.setProperty('--p',p+'%');
	    if(isFinite(a.duration)&&a.duration>0){ a.currentTime=a.duration*p/100; }
	  },true);
	  document.addEventListener('pointerdown',function(e){ if(e.target.classList&&e.target.classList.contains('aei-mp3-barra')){ var b=caja(e.target); if(b){ b.arrastrando=true; } } },true);
	  document.addEventListener('pointerup',function(){ var l=document.querySelectorAll('.aei-mp3'); for(var i=0;i<l.length;i++){ if(l[i].arrastrando){ l[i].arrastrando=false; pintar(l[i]); } } },true);
	  ['timeupdate','loadedmetadata','durationchange','play','pause','ended'].forEach(function(ev){
	    document.addEventListener(ev,function(e){ var box=caja(e.target); if(box){ pintar(box); } },true);
	  });
	  if(document.readyState==='loading'){ document.addEventListener('DOMContentLoaded',todos); } else { todos(); }
	  setTimeout(todos,1500);
	})();
	</script>
	<?php
}, 119 );
