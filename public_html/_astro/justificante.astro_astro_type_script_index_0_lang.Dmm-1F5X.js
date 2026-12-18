import{a as e,f as t,l as n,v as r}from"./api.Ceki3SY3.js";import{t as i}from"./iconos.4ICOlJex.js";var a=[`enero`,`febrero`,`marzo`,`abril`,`mayo`,`junio`,`julio`,`agosto`,`septiembre`,`octubre`,`noviembre`,`diciembre`],o=e=>{let[t,n,r]=e.split(`-`).map(Number);return`${r} de ${a[n-1]} de ${t}`},s=(e,t)=>e===t?o(e):`Del ${o(e)} al ${o(t)}`,c=e=>new Date(e).toLocaleString(`es-ES`,{timeZone:`Europe/Madrid`,day:`2-digit`,month:`2-digit`,year:`numeric`,hour:`2-digit`,minute:`2-digit`}),l=document.querySelector(`#doc`),u=document.querySelector(`#b-pdf`),d=new URLSearchParams(location.search),f=(d.get(`pedido`)??``).replace(/[^0-9A-Za-z]/g,``),p=(d.get(`k`)??``).replace(/[^0-9a-f]/g,``);function m(e){document.title=`Justificante ${e.numero} · Federación de Pádel de Ceuta`,l.innerHTML=`
      ${e.pruebas?`<span class="jt-prueba" aria-hidden="true">PAGO DE PRUEBA</span>`:``}
      <header class="jt-cab">
        <img class="jt-logo" src="${r(`logo.svg`)}" alt="Federación de Pádel de Ceuta" width="230" height="58" />
        <div class="jt-num"><span class="jt-et">Justificante n.º</span><strong>${t(e.numero)}</strong>
          <span class="jt-et">Emitido el ${t(c(new Date().toISOString()).split(`,`)[0])}</span></div>
      </header>
      <h1>Justificante de inscripción y pago</h1>
      <p class="jt-sello">${i(`ok`)} Pagado · Inscripción confirmada</p>
      ${e.pruebas?`<p class="mt-3 text-sm font-bold text-ko">Pago hecho en el entorno de pruebas del banco: no tiene validez.</p>`:``}
      <div class="jt-rejilla">
        <section class="jt-caja jt-caja--ancha"><h2>Torneo</h2><dl>
          <dt>Nombre</dt><dd>${t(e.torneo)}</dd>
          <dt>Fechas</dt><dd>${t(s(e.inicio,e.fin))}</dd>
          ${e.sede?`<dt>Sede</dt><dd>${t(e.sede)}</dd>`:``}
          <dt>Categoría</dt><dd>${t(e.categoria)}</dd></dl></section>
        <section class="jt-caja"><h2>Pareja inscrita</h2><dl>
          <dt>Jugador 1</dt><dd>${t(e.jugador1)}</dd>
          <dt>Jugador 2</dt><dd>${t(e.jugador2)}</dd></dl></section>
        <section class="jt-caja"><h2>Pago</h2><dl>
          <dt>Fecha</dt><dd>${t(c(e.pagado_en))}</dd>
          <dt>Pagado por</dt><dd>${t(e.pagador)}</dd>
          <dt>Pedido</dt><dd>${t(e.pedido)}</dd>
          <dt>Autorización</dt><dd>${t(e.autorizacion)}</dd>
          <dt>Medio</dt><dd>Pasarela segura CaixaBank (Redsys)</dd></dl></section>
      </div>
      <div class="jt-total"><span class="jt-et">Cuota de inscripción por pareja</span><strong>${t(n(e.importe_cent))}</strong></div>
      <footer class="jt-pie">
        <strong>Federación de Pádel de Ceuta</strong> · ${t(l.dataset.direccion??``)} · fpadelceuta.com · presidencia@fpadelceuta.com<br />
        Este documento acredita el pago de la cuota de inscripción en el torneo indicado. No es una factura.
      </footer>`,u.disabled=!1}u.addEventListener(`click`,()=>window.print()),!f||!p?l.innerHTML=`<p class="jt-error">El enlace del justificante no es correcto. Lo tienes en el correo de confirmación y en tu área de jugador.</p>`:e.get(`justificante/${f}?k=${p}`).then(m).catch(e=>{l.innerHTML=`<p class="jt-error">${t(e.message)}</p>`});