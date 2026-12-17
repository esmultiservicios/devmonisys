(() => {
    const $ = selector => document.querySelector(selector);
    const page = $('.operations').dataset.module;
    const space = $('#workspace');
    const modal = $('#editor');
    const form = modal.querySelector('form');
    const create = $('#create');
    const types = {
        inicio: ['devices','dispositivo','server','Estado de tus dispositivos y eventos recientes.'],
        hosts: ['devices','dispositivo','server','Consulta el estado y administra los equipos de tu empresa.'],
        grupos: ['groups','grupo','layer-group','Catálogo compartido. Los conteos corresponden a tu empresa.'],
        historial: ['events','evento','clock-rotate-left','Consulta los eventos registrados por tus dispositivos.'],
        usuarios: ['users','usuario','user-group','Administra las cuentas y los permisos de tu empresa.'],
        correos: ['emails','destinatario','envelope','Administra las direcciones que recibirán avisos.']
    };
    const [collection, noun, glyph, intro] = types[page] || [];
    const device = collection === 'devices';
    const target = device ? 'hosts' : page;
    const icon = name => '<i aria-hidden="true" class="fa-solid fa-'+name+'"></i>';
    const escape = text => String(text ?? '').replaceAll('&','&amp;').replaceAll('<','&lt;')
        .replaceAll('>','&gt;').replaceAll('"','&quot;');
    const tone = status => ({'Operativo':'green','Activo':'green','Crítico':'red','Sin datos':'gray','Inactivo':'gray'})[status] || 'blue';
    const badge = text => '<span class="op-badge '+tone(text)+'">'+escape(text)+'</span>';
    const tool = (action,title,style='ms-tool') => '<button class="'+style+'" data-action="'+action+'" type="button">'+title+'</button>';
    const options = list => list.map(x=>'<option value="'+escape(x.id)+'">'+escape(x.nombre)+'</option>').join('');
    let data, rows, current, offset = 0;
    document.title = $('#page-title').textContent + ' · MoniSys';
    if (page==='alertas') return window.alertPanel({space,icon,escape,options,request,modal,form});
    if (page==='servicios') return window.servicesPanel({space,icon,escape,options,request,modal,form,tool});
    if (page==='reportes') {
        window.eventReport({space,icon,escape,options,eventBars});
        return;
    }
    $('.op-intro p').textContent = intro;
    create.innerHTML = icon('plus') + (page==='grupos' ? ' Nuevo grupo' : ' Agregar '+noun);

    async function request(module, body) {
        const response = await fetch('../backend/panel.php?module='+module, body ? {
            method:'POST', body, headers:{'X-Panel-Token': $('meta[name=panel-token]').content}
        } : {cache:'no-store'});
        if (response.status===401) location.replace('../index.php');
        const result = await response.json();
        if (!response.ok) throw Error(result.message || 'No se pudo completar la operación.');
        return result;
    }

    function eventBars(series) {
        const peak = Math.max(1,...series.map(x=>x.total));
        return '<div class="op-chart">'+series.map(x=>
            `<div><b>${x.total}</b><span style="height:${125*x.total/peak}px;--bar-size:${100*x.total/peak}%"></span><small>${escape(x.day)}</small></div>`
        ).join('')+'</div>';
    }

    function dashboard() {
        const total = rows.length;
        const count = state => rows.filter(row=>row.status===state).length;
        const stats = [
            ['Dispositivos',total,total ? 'En el inventario' : 'Sin dispositivos','server','blue'],
            ['Operativos',count('Operativo'),'Con respuesta','circle-check','green'],
            ['Requieren atención',count('Crítico'),'Sin respuesta','triangle-exclamation','amber'],
            ['Sin datos',count('Sin datos'),'Pendientes de lectura','clock','gray']
        ];
        const summary = stats.map(([title,n,label,symbol,color],i)=>`
            <article class="op-card metric ${color}"><span class="op-icon">${icon(symbol)}</span>
            <h2>${title}</h2><strong>${i && !total ? '—' : n}</strong>
            <small>${i && !total ? 'Sin mediciones todavía' : label}</small></article>`).join('');
        const step = (symbol,title,hint)=>`<div class="op-line"><span class="op-icon blue">${icon(symbol)}</span>
            <div><b>${title}</b><small>${hint}</small></div></div>`;
        const empty = `<section class="op-card welcome">
            <div><span class="op-icon green">${icon('server')}</span><h2>Agrega tu primer dispositivo</h2>
            <p>Registra un servidor o un equipo de red para empezar el seguimiento.</p>
            ${data.manage ? tool('new',icon('plus')+' Agregar primer dispositivo','ms-primary') : 'Solicita el alta al administrador.'}</div>
            <div>${step('server','Registrar el equipo','Indica su dirección y grupo.')}
            ${step('gear','Configurar un monitor','Elige el puerto del servicio si corresponde.')}
            ${step('chart-line','Consultar el estado','La primera lectura aparecerá aquí.')}</div></section>`;
        const critical = rows.filter(x=>x.status==='Crítico');
        const latest = rows.filter(x=>x.lectura).sort((a,b)=>b.lectura.localeCompare(a.lectura))[0];
        const priority = `<section class="op-card"><h2>Atención prioritaria</h2>
            ${critical.slice(0,5).map(x=>step('triangle-exclamation',escape(x.nombre),escape(x.host)+' · Sin respuesta')).join('') || '<p>Sin incidencias críticas registradas.</p>'}
            ${data.manage ? '<a href="hosts.php">Ver dispositivos</a>' : ''}</section>
            <section class="op-card"><h2>Última lectura</h2>
            <p>${latest ? escape(latest.nombre)+' · '+escape(latest.lectura) : 'Pendiente de primera lectura.'}</p>
            <small>${data.totals.readings} lecturas registradas · ${count('Inactivo')} inactivos</small></section>`;
        const history = data.history.slice().reverse();

        const chart = history.length<2 ? '' : `<section class="op-card"><h2>Eventos por fecha</h2>
${eventBars(history)}</section>`;
        space.innerHTML = (!total ? badge('Configuración inicial') : '') +
            '<div class="metrics">'+summary+'</div>'+(total ? priority : empty)+chart+
            `<section class="op-card"><h2>Actividad reciente${data.totals.events ? ' · '+data.totals.events+' eventos' : ''}</h2>
            ${data.events.map(e=>step('clock-rotate-left',escape(e.nombre)+' · '+escape(e.fecha),escape(e.mensaje))).join('') ||
            '<p>Los eventos de tus equipos aparecerán después de la primera lectura.</p>'}
            ${total && data.manage ? '<a href="historial.php">Ver eventos</a>' : ''}</section>`;
    }

    function list() {
        const statuses = device ? [
            ['', 'Todos', 'sliders'], ['Operativo','Operativos','circle-check'],
            ['Crítico','Atención','triangle-exclamation'], ['Sin datos','Sin datos','clock'],
            ['Inactivo','Pausados','pause']
        ] : page==='usuarios' ? [['','Todos','sliders'],['Activo','Activos','circle-check'],['Inactivo','Inactivos','pause']] : [];
        const controls = statuses.map(([key,label,glyph]) =>
            `<button type="button" class="ms-tool" data-state="${key}" aria-pressed="${!key}">${icon(glyph)}${label}</button>`).join('');
        space.innerHTML = `<div class="op-card filters">
            <label>${icon('magnifying-glass')}<input id="search" type="search" aria-label="Buscar" placeholder="${device?'Buscar por nombre o dirección':'Buscar '+noun}"></label>
            ${device ? '<select id="group" aria-label="Grupo"><option value="">Todos los grupos</option>'+options(data.groups)+'</select>' : ''}
            ${controls ? '<div class="state-pills" role="group" aria-label="Estado"><strong>Estado</strong>'+controls+'</div>' : ''}
            </div><p id="count"></p><div class="op-grid"></div><div class="pagination-tools"></div>`;
        if (device) $('#group').value = new URLSearchParams(location.search).get('grupo') || '';
        $('.filters').oninput = () => {offset=0;cards();};
        $('.filters').onclick = event => {
            const selected = event.target.closest('[data-state]');
            if (!selected) return;
            document.querySelectorAll('[data-state]').forEach(item=>item.setAttribute('aria-pressed',String(item===selected)));
            offset=0;
            cards();
        };
        cards();
    }

    function editable(row) {
        if (page==='usuarios') return Number(row.id)!==data.self && data.roles.some(r=>r.id==row.rols_id);
        return page!=='historial';
    }

    function cards() {
        const query = $('#search').value.toLowerCase().trim();
        const state = $('[data-state][aria-pressed=true]')?.dataset.state;
        const filtered = rows.filter(row=> Object.values(row).join(' ').toLowerCase().includes(query)
            && (!$('#group')?.value || row.tipos_id==$('#group').value)
            && (!state || row.status===state));
        const shown = filtered.slice(offset,offset+6);
        $('#count').textContent = 'Mostrando '+shown.length+' de '+filtered.length+' registros';
        $('.op-grid').innerHTML = shown.map(row=>{
            const detail = device ? row.host+(row.port ? ':'+row.port : '') : row.email && row.nombre ? row.email :
                page==='grupos' ? row.total+' dispositivos' : row.mensaje || 'Correo de notificaciones';
            const link = page==='grupos' ? '<a href="hosts.php?grupo='+Number(row.id)+'">Ver dispositivos</a>' : tool('detail',icon('eye')+' Ver detalle');
            return `<article class="op-card record" data-id="${Number(row.id)}">
                <div class="op-row"><span class="op-icon blue">${icon(glyph)}</span>${row.status ? badge(row.status):''}</div>
                <h2>${escape(row.nombre || row.email)}</h2><p>${escape(detail)}</p>
                ${row.grupo || row.rol ? badge(row.grupo || row.rol) : ''}
                ${device || row.fecha ? '<small>'+icon('clock')+' '+escape(row.fecha || (row.lectura ? 'Última lectura · '+row.lectura : 'Pendiente de primera lectura'))+'</small>' : ''}
                <footer>${link}${editable(row) ? `<details><summary class="ms-tool">${icon('gear')} Acciones</summary>
                <div>${tool('edit',icon('pen')+' Editar '+noun)}${device ? tool('toggle',Number(row.activo) ? icon('pause')+' Pausar monitoreo' : icon('play')+' Habilitar monitoreo') : ''}${tool('delete',icon('trash')+' Eliminar '+noun)}</div></details>` : ''}</footer>
                </article>`;
        }).join('') || '<section class="op-card"><h2>Sin registros</h2><p>'+ (rows.length ? 'Prueba con otros filtros.' : 'Todavía no hay registros disponibles.')+'</p></section>';
        $('.pagination-tools').innerHTML = (offset ? tool('prev','Anterior') : '')+(offset+6<filtered.length ? tool('next','Página siguiente →') : '');
    }

    async function load() {
        const selectedState = $('[data-state][aria-pressed=true]')?.dataset.state;
        const search = $('#search')?.value;
        const group = $('#group')?.value;
        data = await request(page);
        rows = data[collection];
        if (page==='usuarios') rows.forEach(r=>r.status=Number(r.estado)===1?'Activo':'Inactivo');
        create.hidden = !data.manage || page==='historial';
        offset = 0;
        if (page==='inicio') dashboard();
        else {
            list();
            if (search) $('#search').value=search;
            if (group !== undefined) $('#group').value=group;
            if (selectedState) document.querySelector('[data-state="'+selectedState+'"]').click();
            else cards();
        }
    }

    function open(row, read=false) {
        current = row;
        const title = read ? 'Detalle' : (row ? 'Editar ' : 'Agregar ')+noun;
        $('#editor-title').innerHTML = icon(glyph)+' '+title;
        const fields = $('.op-fields');
        const field = (key,label,type='text',required=true) => {
            const value = row?.[key] ?? '';
            const control = Array.isArray(type) ? '<select name="'+key+'" required>'+options(type)+'</select>' :
                '<input name="'+key+'" type="'+type+'" value="'+escape(value)+'" '+(required?'required':'')+' maxlength="100">';
            const symbols = {nombre:glyph,tipos_id:'layer-group',host:'network-wired',port:'plug',ubicacion:'location-dot',email:'envelope',password:'lock',rols_id:'user-shield'};
            const hints = {nombre:device?'Ej. Servidor de aplicaciones':'',host:'Ej. equipo.example.test',port:'Ej. 443',ubicacion:'Ej. Sede central · Rack 02'};
            return `<label class="${key==='ubicacion'?'wide':''}">${label}${required?' <em>*</em>':''}
                <span class="op-input">${icon(symbols[key])}${control.replace('<input ','<input placeholder="'+(hints[key]||'')+'" ')}</span></label>`;
        };
        const switchField = (key,on,off) => {
            const checked = Number(row?.[key] ?? 1) === 1;
            return `<label class="op-switch wide">
                <span>${icon(device?'wave-square':'circle-user')} <b data-on="${on}" data-off="${off}">${checked?on:off}</b>
                ${device?'<small>Última lectura '+badge(!row?.lectura?'Sin datos':Number(row.estado)?'Operativo':'Crítico')+'</small>':''}</span>
                <input type="checkbox" role="switch" name="${key}" value="1" ${checked?'checked':''}></label>`;
        };
        modal.classList.toggle('wide-editor',!read && (device || page==='usuarios'));
        let html = '';
        if (read) {
            const labels = {nombre:'Nombre',host:'Dirección',port:'Puerto',ubicacion:'Ubicación',grupo:'Grupo',lectura:'Última lectura',status:'Estado',email:'Correo',rol:'Rol',fecha:'Fecha',mensaje:'Evento'};
            html = Object.entries(labels).filter(([k])=>row[k]).map(([k,label])=>'<p><b>'+label+'</b><br>'+escape(row[k])+'</p>').join('');
        } else {
            if (page!=='correos') html += field('nombre','Nombre');
            if (device) {

                html += data.groups.length ? field('tipos_id','Grupo',data.groups) : '<p>Crea un grupo para registrar tu equipo. <a href="grupos.php">Ir a Grupos</a></p>';
                html += field('host','Dirección IP o nombre de host')+field('port','Puerto (opcional)','text',false)+field('ubicacion','Ubicación (opcional)','text',false);
                html += switchField('activo','Monitoreo habilitado','Monitoreo pausado');
            } else if (page==='usuarios' || page==='correos') {
                html += field('email','Correo electrónico','email');
                if (page==='usuarios') {
                    if (!row) html += field('password','Contraseña inicial','password');
                    html += field('rols_id','Rol',data.roles)+switchField('estado','Cuenta activa','Cuenta inactiva');
                }
            }
        }
        if (!read && device) html = '<strong class="wide">Identificación del dispositivo</strong>'+html;
        fields.innerHTML = html+'<p class="ms-error" role="alert" hidden></p>';
        const toggle = fields.querySelector('[role=switch]');
        if(toggle) toggle.onchange = () => {
            const label = fields.querySelector('.op-switch b');
            label.textContent = toggle.checked ? label.dataset.on : label.dataset.off;
        };
        fields.querySelectorAll('select').forEach(select=>{
            if (row) select.value=row[select.name];
        });
        form.querySelector('[type=submit]').hidden = read || (device && !data.groups.length);
        modal.showModal();
        fields.scrollTop = 0;
        fields.querySelector('input,select')?.focus();
    }

    async function save(body) {
        const notice=accessNotice('loading','Guardando cambios…');
        const button = form.querySelector('[type=submit]');
        button.disabled=true;
        try {
            await request(target,body);
            modal.close();
            notice.update('success','Cambios guardados.');
            await load().catch(() => accessNotice('warning', 'Los cambios se guardaron. Actualiza la vista para consultarlos.'));
        } catch (error) {
            notice.update('error',error.message);
            $('.op-fields .ms-error')?.removeAttribute('hidden');
            if (modal.open) {
                $('.op-fields .ms-error').textContent=error.message;
                $('.op-fields .ms-error').scrollIntoView({block:'nearest'});
            }
        } finally {button.disabled=false;}
    }
    document.addEventListener('keydown', event => {
        if (event.key !== 'Escape') return;
        document.querySelectorAll('.record details[open]').forEach(menu => {
            menu.open = false;
            menu.querySelector('summary').focus();
        });
    });
    create.onclick=()=>open(null);
    form.onsubmit=event=>{
        event.preventDefault();
        const body=new FormData(form);
        const toggle = form.querySelector('[role=switch]');
        if (toggle) body.set(toggle.name,toggle.checked?'1':'0');
        body.set('operation',current?'edit':'create');
        if(current) body.set('id',current.id);
        save(body);
    };
    modal.querySelectorAll('[data-close]').forEach(button=>button.onclick=()=>modal.close());
    document.addEventListener('click',async event=>{
        document.querySelectorAll('.record details[open]').forEach(menu=>{if(!menu.querySelector('summary').contains(event.target))menu.open=false;});
        const action=event.target.closest('[data-action]')?.dataset.action;
        if(!action)return;
        const row=rows.find(r=>r.id==event.target.closest('article')?.dataset.id);
        if(action==='new') open(null);
        if(action==='detail' || action==='edit') open(row,action==='detail');
        if(action==='next'||action==='prev'){offset+=action==='next'?6:-6;cards();}
        if(action==='toggle'){
            await save(new URLSearchParams({operation:'monitor',id:row.id,activo:Number(row.activo)?'0':'1'}));
        }
        if(action==='delete'){
            const result=await Swal.fire({title:'¿Eliminar '+noun+'?',text:row.nombre || row.email,icon:'warning',showCancelButton:true,
                confirmButtonText:'Eliminar',cancelButtonText:'Cancelar',confirmButtonColor:'#a94118',background:'var(--ms-surface)',color:'var(--ms-text)'});
            if(result.isConfirmed) await save(new URLSearchParams({operation:'delete',id:row.id}));
        }
    });
    load().catch(error=>{space.textContent=error.message;accessNotice('error',error.message);});
})();
