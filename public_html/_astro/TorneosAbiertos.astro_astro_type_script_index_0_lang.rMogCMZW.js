import{t as e}from"./iconos.BeCSOLnT.js";import{a as t,d as n,f as r,l as i,m as a,y as o}from"./api.Cj4ZN_wI.js";var s=document.querySelector(`#lista-abiertos`),c=t=>{let n=t.premios??{campeon:``,finalista:``,consolacion:``,otros:``},i=[[`Campeones`,n.campeon],[`Finalistas`,n.finalista],[`Consolación`,n.consolacion]].filter(([,e])=>e);return!i.length&&!n.otros?``:`<div class="ta-premios"><p class="ta-premios-tit">${e(`torneo`)}Premios</p>
      ${i.length?`<dl>${i.map(([e,t])=>`<div><dt>${r(e)}</dt><dd>${r(t)}</dd></div>`).join(``)}</dl>`:``}
      ${n.otros?`<p class="ta-premios-otros">${r(n.otros)}</p>`:``}</div>`},l=e=>{let t=new Date(e+`T12:00:00`);return`<span class="ta-fecha" aria-hidden="true"><b>${t.getDate()}</b><small>${t.toLocaleString(`es-ES`,{month:`short`}).replace(`.`,``)}</small></span>`},u=`<li class="ta-vacio"><span class="ta-vacio-ico">${e(`calendario`)}</span>
    <div><h3>Ahora mismo no hay inscripciones abiertas.</h3><p>Cuando la Federación abra un nuevo torneo aparecerá aquí, y podrás inscribirte con tu pareja y pagar con tarjeta en un par de minutos.</p></div>
    <a class="btn-blanco justify-self-start" href="${o(`campeonatos-torneos-padel-ceuta/`)}">Ver torneos ${e(`flecha`)}</a></li>`;t.get(`torneos`).then(t=>{let d=t.filter(e=>e.abierto).sort((e,t)=>e.inicio.localeCompare(t.inicio));s.innerHTML=d.length?d.map(t=>`<li class="ta">
      ${t.imagen?`<div class="ta-foto"><img src="${o(t.imagen)}" alt="" loading="lazy" decoding="async" /></div>`:``}
      <div class="ta-cab">${l(t.inicio)}<div><p class="ta-estado">${e(`ok`)}Inscripción abierta</p><h3 class="mt-1">${r(t.nombre)}</h3></div></div>
      <div class="ta-cuerpo">
        <p class="ta-dato">${e(`calendario`)}${r(a(t.inicio,t.fin))}</p>
        ${t.sede?`<p class="ta-dato">${e(`ubicacion`)}${r(t.sede)}</p>`:``}
        ${t.categorias?.length?`<p class="ta-dato">${e(`pareja`)}${t.categorias.map(r).join(` · `)}</p>`:``}
        ${c(t)}
        <p class="ta-dato text-sm text-gris-500">${e(`aviso`)}Inscripción hasta el ${r(n(t.cierre,!0))}</p>
        <p class="ta-precio"><b>${r(i(t.precio_cent))}</b><span>por pareja</span></p>
        <p class="mt-auto"><a class="btn-azul w-full justify-between" href="${o(`inscribirme/?torneo=`+t.id)}">Inscribirme ${e(`flecha`)}</a></p>
      </div></li>`).join(``):u}).catch(()=>{s.innerHTML=`<li class="ta-cargando">No se han podido cargar los torneos. Recarga la página en unos minutos.</li>`});