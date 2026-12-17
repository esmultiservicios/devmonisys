window.servicesPanel = ({space,icon,escape,options,request,modal,form,tool}) => {
    const templates = {
        HTTP:['globe','HTTP / HTTPS','Verifica una URL de tu aplicación.','URL y respuesta esperada','Estado y tiempo de respuesta','green'],
        TCP:['plug','Puerto TCP','Comprueba el acceso a un puerto del equipo.','Equipo y puerto','Resultado de conexión','blue'],
        ICMP:['network-wired','Conectividad ICMP','Comprueba si un equipo responde.','Equipo o dirección','Respuesta y tiempo de comprobación','green'],
        TLS:['shield-halved','Certificado TLS','Revisa la vigencia del certificado del servicio.','Dominio y aviso de vencimiento','Días restantes de vigencia','amber']
    };
    const styles = {
        'Operativo':['green','circle-check'],'Degradado':['amber','wave-square'],'Caído':['red','circle-exclamation'],
        'Sin datos':['gray','circle-question'],'Lectura vencida':['violet','clock'],'Pausado':['blue','pause']
    };
    const badge = state => '<span class="op-badge '+styles[state][0]+'">'+icon(styles[state][1])+' '+state+'</span>';
    const title = document.querySelector('#page-title');
    const intro = document.querySelector('.op-intro');
    const fields = form.querySelector('.op-fields');
    const submit = form.querySelector('[type=submit]');
    let data, editing, search='', group='', state='', page=0, saving=false;
    const tile = (glyph,tone='blue')=>'<span class="op-icon '+tone+'">'+icon(glyph)+'</span>';
    const templateFor = type=>type==='HTTPS'?'HTTP':type;
    const reading = row=>`<div class="sv-result"><strong>${escape(row.reason)}</strong> · ${escape(row.measurement)}</div>
        <small>${icon('clock')} Última lectura · ${escape(row.fecha)}</small>`;
    function templatesPage() {
        title.textContent='Plantillas de monitoreo';
        intro.innerHTML='<p>Elige qué quieres comprobar. Después indica el equipo y completa la configuración.</p>'+tool('back',icon('arrow-left')+' Servicios');
        space.innerHTML=`<section class="op-card op-row"><strong>${icon('layer-group')} Paso 1 de 2 · Elegir plantilla</strong><small>Paso 2 · Configurar servicio</small></section>
        <div class="sv-templates">${Object.entries(templates).map(([key,[glyph,label,desc,config,result,color]])=>`
        <article class="op-card"><div class="op-line">${tile(glyph,color)}<div><h2>${label}</h2><p>${desc}</p></div></div>
        <dl><dt>${icon('sliders')} Configura</dt><dd>${config}</dd><dt>${icon('wave-square')} Muestra</dt><dd>${result}</dd></dl>
        ${tool(key,icon('arrow-right')+' Usar plantilla')}</article>`).join('')}</div>
        <div class="op-card op-line">${tile('circle-info')}<div><strong>El estado aparece al recibir una lectura.</strong><p>Hasta entonces, el servicio se identifica como «Sin datos».</p></div></div>`;
    }
    function listing() {
        title.textContent='Servicios monitoreados';
        intro.innerHTML='<p>Identifica qué está operativo, qué necesita atención y cuándo se comprobó.</p><div class="sv-buttons">'+
            tool('templates',icon('layer-group')+' Plantillas')+tool('add',icon('plus')+' Agregar servicio','ms-primary')+'</div>';
        const groups = [...new Map(data.services.map(r=>[r.tipos_id,{id:r.tipos_id,nombre:r.grupo}])).values()];
        if (!groups.some(g=>String(g.id)===group)) group='';
        space.innerHTML=`<section class="op-card filters">
            <label>${icon('magnifying-glass')}<input id="search" aria-label="Buscar servicio o equipo" placeholder="Buscar por servicio o equipo" value="${escape(search)}"></label>
            <select aria-label="Grupo" id="group"><option value="">Grupos</option>${options(groups)}</select>
            <div class="state-pills"><strong>Estado</strong>${[['','Todos','sliders'],['Operativo','Operativos','circle-check'],['attention','Atención','triangle-exclamation'],['Sin datos','Sin datos','circle-question']].map(([id,name,glyph])=>
                `<button class="ms-tool" data-filter="${id}">${icon(glyph)} ${name}</button>`).join('')}
                <select id="more" aria-label="Más estados"><option value="">Más estados</option>${Object.keys(styles).filter(s=>!['Operativo','Sin datos'].includes(s)).map(s=>'<option>'+s+'</option>').join('')}</select>
            </div></section>
            <div class="op-row sv-stamp"><small id="count"></small><small>Corte · ${data.reference} (UTC−6) <button class="ms-tool" data-action="refresh" aria-label="Actualizar lecturas">${icon('rotate')}</button></small></div>
            <section class="op-grid" id="services"></section><div class="pagination-tools"></div>`;
        const select=space.querySelector('#group');
        select.value=group;
        select.onchange=()=>{group=select.value;page=0;cards();};
        space.querySelector('#search').oninput=e=>{search=e.target.value;page=0;cards();};
        space.querySelector('#more').onchange=e=>filter(e.target.value);
        space.querySelectorAll('[data-filter]').forEach(b=>b.onclick=()=>filter(b.dataset.filter));
        cards();
    }
    function filter(value){state=value;page=0;cards();}
    function cards(){
        const more=space.querySelector('#more');
        more.value=state;
        if (!more.value) more.value='';
        space.querySelectorAll('[data-filter]').forEach(b=>b.setAttribute('aria-pressed',String(b.dataset.filter===state)));
        const rows=data.services.filter(r=>(!group || String(r.tipos_id)===group) &&
            (!state || (state==='attention'?['Caído','Degradado','Lectura vencida'].includes(r.status):r.status===state)) &&
            [r.nombre,r.host,r.dispositivo,r.tipo].join(' ').toLowerCase().includes(search.trim().toLowerCase()));
        page=Math.min(page,Math.max(0,Math.ceil(rows.length/6)-1));
        const slice=rows.slice(page*6,page*6+6);
        space.querySelector('#count').textContent='Mostrando '+slice.length+' de '+rows.length+' servicios';
        space.querySelector('#services').innerHTML=slice.map(r=>`
            <article class="op-card record" data-id="${r.id}">
            <div class="op-row">${tile(templates[templateFor(r.tipo)][0])}${badge(r.status)}</div>
            <h2>${escape(r.nombre)}</h2><p>${r.tipo} · ${escape(r.host)}${r.puerto?':'+r.puerto:''}</p>
            ${reading(r)}
            <footer>${tool('detail',icon('eye')+' Ver detalle')}<details><summary class="ms-tool">${icon('gear')} Acciones</summary>
            <div>${tool('edit',icon('pen')+' Editar servicio')}${tool('toggle',+r.activo?icon('pause')+' Pausar monitoreo':icon('play')+' Reactivar monitoreo')}
            ${tool('delete',icon('trash')+' Eliminar servicio')}</div></details></footer></article>`).join('') ||
            '<p class="op-card">'+(data.services.length?'Sin coincidencias.':'Todavía no hay servicios. Elige una plantilla para comenzar.')+'</p>';
        space.querySelector('.pagination-tools').innerHTML=(page?tool('prev','Anterior'):'')+(rows.length>(page+1)*6?tool('next','Siguiente'):'');
    }
    function editor(type,row=null,read=false){
        if(!data.hosts.length) return accessNotice('info','Agrega un dispositivo antes de configurar sus servicios.');
        editing=row;
        const web=type==='HTTP', tls=type==='TLS', t=templates[type];
        modal.classList.add('wide-editor');
        form.querySelector('h2').innerHTML=icon(t[0])+' '+(read?'Detalle':row?'Editar servicio':'Configurar servicio')+' · '+t[1];
        submit.hidden=read;
        submit.style.display=read?'none':'';
        const input=(key,label,value,min,max)=>`<label>${label} *<input required name="${key}" value="${escape(row?.[key]??value)}" ${min?'type="number" min="'+min+'" max="'+max+'"':'maxlength="'+(key==='ruta'?512:100)+'"'}></label>`;
        fields.innerHTML=`<p class="wide">${t[2]} ${read || row?'':'Solo se comprueban destinos autorizados.'}</p>
            ${input('nombre','Nombre del servicio','')}
            <label>Dispositivo *<select name="hosts_id" required>${options(data.hosts.map(h=>({...h,nombre:h.nombre+' · '+h.host})))}</select></label>
            ${web?'<label>Protocolo<select name="tipo"><option>HTTPS</option><option>HTTP</option></select></label>':'<input type="hidden" name="tipo" value="'+type+'">'}
            ${type==='ICMP'?'':input('puerto','Puerto',tls||web?443:80,1,65535)}
            ${web?input('ruta','Ruta URL','/')+input('esperado','Código HTTP esperado',200,100,599):''}
            ${input('umbral',tls?'Avisar al quedar (días)':'Umbral (ms)',tls?30:1000,1,tls?3650:60000)}
            ${input('vigencia','Vigencia de lectura (min)',15,1,10080)}
            <label class="op-switch wide"><b></b><input role="switch" type="checkbox" name="activo" ${!row||+row.activo?'checked':''}></label>
            ${row?'<div class="wide">'+badge(row.status)+reading(row)+'</div>':''}`;
        if(row){form.elements.hosts_id.value=row.hosts_id;form.elements.tipo.value=row.tipo;}
        if(web) form.elements.tipo.onchange=e=>form.elements.puerto.value=e.target.value==='HTTPS'?443:80;
        const toggle=form.elements.activo;
        toggle.onchange=()=>fields.querySelector('b').textContent=toggle.checked?'Monitoreo habilitado':'Monitoreo pausado';
        toggle.onchange();
        if(read) fields.querySelectorAll('input,select').forEach(x=>x.disabled=true);
        modal.showModal();
        fields.scrollTop=0;
        if(!read) form.elements.nombre.focus();
    }
    async function load(refresh=false){
        data=await request('servicios'+(refresh?'&refresh=1':''));
        listing();
    }
    async function save(body){
        if(saving)return;
        saving=submit.disabled=true;
        try {
            await request('servicios',body);
            modal.close();
            if(body.get('operation')==='create'){search=group=state='';page=0;}
            await load();
            accessNotice('success','Cambios guardados.');
        } catch(e){
            if(modal.open){
                fields.querySelector('.ms-error')?.remove();
                fields.insertAdjacentHTML('beforeend','<p role="alert" class="ms-error">'+escape(e.message)+'</p>');
                fields.lastChild.scrollIntoView({block:'nearest'});
            }else accessNotice('error',e.message);
        } finally {saving=submit.disabled=false;}
    }
    form.onsubmit=e=>{
        e.preventDefault();
        const body=new FormData(form);
        body.set('activo',form.elements.activo.checked?'1':'0');
        body.set('operation',editing?'edit':'create');
        if(editing) body.set('id',editing.id);
        save(body);
    };
    modal.querySelectorAll('[data-close]').forEach(b=>b.onclick=()=>modal.close());
    document.addEventListener('keydown',e=>{
        if(e.key==='Escape' && !modal.open) space.querySelectorAll('details[open]').forEach(menu=>{
            menu.open=false;
            menu.querySelector('summary').focus();
        });
    });
    document.addEventListener('click',async e=>{
        document.querySelectorAll('.record details[open]').forEach(d=>{if(!d.querySelector('summary').contains(e.target))d.open=false;});
        const a=e.target.closest('[data-action]')?.dataset.action;
        if(!a || !data)return;
        const row=data.services.find(r=>r.id==e.target.closest('article')?.dataset.id);
        if(a==='add'||a==='templates') templatesPage();
        if(a==='back') listing();
        if(a==='refresh') load(true).catch(e=>accessNotice('error',e.message));
        if(a==='prev'||a==='next'){page+=a==='prev'?-1:1;cards();}
        if(Object.hasOwn(templates,a)) editor(a);
        if(a==='edit'||a==='detail') editor(templateFor(row.tipo),row,a==='detail');
        if(a==='toggle') save(new URLSearchParams({id:row.id,operation:'monitor',activo:+row.activo?'0':'1'}));
        if(a==='delete' && (await Swal.fire({title:'¿Eliminar servicio?',text:row.nombre+' · Se conservarán las lecturas.',showCancelButton:true,
            confirmButtonText:'Eliminar',cancelButtonText:'Cancelar',confirmButtonColor:'#a94118',background:'var(--ms-surface)',color:'var(--ms-text)'})).isConfirmed)
            save(new URLSearchParams({id:row.id,operation:'delete'}));
        if(['add','templates','back','prev','next'].includes(a)) window.scrollTo(0,0);
    });
    load().then(()=>{
        const id=new URLSearchParams(location.search).get('id');
        if(!id) return;
        const service=data.services.find(row=>String(row.id)===id);
        if(service) editor(templateFor(service.tipo),service,true);
        else accessNotice('info','Servicio no disponible.');
    }).catch(e=>space.textContent=e.message);
};
