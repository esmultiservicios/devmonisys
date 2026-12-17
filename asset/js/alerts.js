window.alertPanel=({space,icon,escape,options,request,modal,form})=>{
    const causes={
        latency:['Latencia alta','wave-square','amber'],
        offline:['Servicio sin respuesta','circle-exclamation','red'],
        stale:['Lectura vencida','clock','violet']
    };
    const statuses=['Nuevo','En revisión','Resuelto'];
    const field=form.querySelector('.op-fields');
    const local=value=>new Date(Date.parse(value.replace(' ','T')+'Z')-21600000).toISOString().slice(0,19).replace('T',' ');
    const state=i=>i.fin?2:i.reconocimiento?1:0;
    const pill=(name,color,glyph)=>`<span class="op-badge ${color}">${icon(glyph)} ${name}</span>`;
    const badge=i=>pill(statuses[state(i)],['red','blue','green'][state(i)],['circle-exclamation','user-check','check'][state(i)]);
    const cause=i=>pill(causes[i.causa][0],causes[i.causa][2],causes[i.causa][1]);
    const post=params=>request('alertas',new URLSearchParams(params));
    let data,selected,filter='active',query='',rules=false;
    const intro=document.querySelector('.op-intro');
    intro.innerHTML='<p>Revisa qué requiere atención y cómo evoluciona cada incidente.</p><button class="ms-tool"></button>';
    intro.querySelector('button').onclick=()=>{rules=!rules;render()};
    const matches=(i,f)=>f==='active'?!i.fin:f==='all'||(state(i)===Number(f)&&(f!=='2'||local(i.fin).startsWith(data.today)));
    async function load(){
        await post({operation:'evaluate'});
        data=await request('alertas');
        render();
    }
    function render(){
        intro.querySelector('button').innerHTML=rules?icon('arrow-left')+' Incidentes':icon('sliders')+' Ver reglas';
        if(rules) return ruleList();
        space.innerHTML=`<div class="alert-counts">${['Nuevos','En revisión','Resueltos hoy'].map((name,n)=>
            `<button class="op-card op-line ${['red','blue','green'][n]}" data-status="${n}" aria-pressed="${filter===String(n)}">
            <span class="op-icon">${icon(['bell','user-check','circle-check'][n])}</span><span>${name}<strong>${data.incidents.filter(i=>matches(i,String(n))).length}</strong></span></button>`).join('')}</div>
            <div class="alert-split"><section class="op-card"><h2>Incidentes</h2>
            <div class="filters"><label>${icon('magnifying-glass')}<input type="search" aria-label="Buscar por servicio o incidente" placeholder="Buscar servicio o incidente" value="${escape(query)}"></label>
            <select aria-label="Filtrar estado">${options(['Activos','Nuevos','En revisión','Resueltos hoy','Todos'].map((nombre,n)=>({nombre,id:['active',0,1,2,'all'][n]})))}</select></div>
            <div id="cases"></div></section><section class="op-card" tabindex="-1" id="case-detail"></section></div>`;
        const select=space.querySelector('select');
        select.value=filter;
        select.onchange=()=>{filter=select.value;render();space.querySelector('select').focus()};
        space.querySelectorAll('[data-status]').forEach(b=>b.onclick=()=>{filter=b.dataset.status;render();space.querySelector('select').focus()});
        space.querySelector('input').oninput=e=>{query=e.target.value;list()};
        list();
    }
    function list(){
        const rows=data.incidents.filter(i=>matches(i,filter)&&[i.nombre,causes[i.causa][0]].join(' ').toLowerCase().includes(query.trim().toLowerCase()));
        const root=document.querySelector('#cases');
        const detail=document.querySelector('#case-detail');
        detail.hidden=!rows.length;
        if(!rows.length){
            root.textContent=query?'Sin coincidencias para la búsqueda.':!data.rules.length?'Aún no hay reglas. Abre Ver reglas para configurar una.':filter==='active'?'Sin incidentes activos.':'Sin incidentes en este estado.';
            return;
        }
        if(!rows.some(i=>i.id===selected))selected=rows[0].id;
        root.innerHTML=rows.map(i=>`<button class="op-card case" data-id="${i.id}" aria-pressed="${selected===i.id}">
            <span class="op-row"><strong>${icon(causes[i.causa][1])} ${causes[i.causa][0]}</strong>${badge(i)}</span>
            <span>${escape(i.nombre)}</span><small>${local(i.inicio)}</small></button>`).join('');
        root.querySelectorAll('button').forEach(b=>b.onclick=()=>{
            selected=rows.find(i=>String(i.id)===b.dataset.id).id;
            list();detail.focus();detail.scrollIntoView({block:'nearest'});
        });
        show(rows.find(i=>selected===i.id),detail);
    }
    function chart(i){
        const rows=i.history.slice(matchMedia('(max-width: 700px)').matches?-3:-6);
        const unit=i.tipo==='TLS'?'días':'ms';
        const max=Math.max(1,i.umbral,...rows.map(r=>+r.valor));
        const width=Math.max(288,rows.length*98);
        const y=value=>171-129*value/max;
        const x=n=>width*(n+.5)/rows.length;
        return `<div class="alert-chart" tabindex="0" aria-label="Lecturas en ${unit}">
        <svg width="${width}" height="214" viewBox="0 0 ${width} 214" role="img" aria-label="Evolución de lecturas">
        ${[42,85,128,171].map(h=>`<path d="M0 ${h}H${width}" stroke="var(--ms-line)"/>`).join('')}
        ${i.umbral?`<path d="M0 ${y(i.umbral)}H${width}" stroke="#b57a13"/>`:''}
        ${rows.map((r,n)=>`<g transform="translate(${x(n)},0)">
        ${r.valor!==null?`<circle cy="${y(r.valor)}" r="5" fill="var(--ms-focus)"/>`:''}
        <text y="${y(r.valor)-13}">${r.valor===null?'Sin valor':Number(r.valor)+' '+unit}</text>
        <text y="199">${local(r.fecha).slice(11)}</text></g>`).join('')}
        ${rows.map((r,n)=>n&&r.valor!==null&&rows[n-1].valor!==null?`<line x1="${x(n-1)}" y1="${y(rows[n-1].valor)}" x2="${x(n)}" y2="${y(r.valor)}" stroke="var(--ms-focus)" stroke-width="2"/>`:'').join('')}
        </svg></div>`;
    }
    function show(i,detail){
        const last=i.history.at(-1);
        detail.innerHTML=`<div class="op-row">${cause(i)}${badge(i)}</div>
        <h2>${i.causa==='latency'?'Latencia sobre el umbral':causes[i.causa][0]}</h2>
        <strong>${escape(i.nombre)}</strong>
        <p>${last?'Última lectura · '+local(last.fecha)+' · '+escape(last.motivo)+(last.valor!==null?' · '+Number(last.valor)+(i.tipo==='TLS'?' días':' ms'):''):'Esperando la primera lectura.'}</p>
        <div class="sv-buttons">${!state(i)?'<button class="ms-tool" id="ack">'+icon('user-check')+' Reconocer</button>':''}
        ${!i.baja?'<a class="ms-tool" href="servicios.php?id='+i.servicio_id+'">'+icon('eye')+' Ver servicio</a>':''}</div>
        <h3>Lecturas recientes</h3>${i.umbral?'<small>Umbral · '+i.umbral+' ms</small>':''}
        ${last?chart(i):'<p>Sin lecturas para graficar.</p>'}
        <h3>Línea de tiempo</h3>
        ${[['Apertura',i.inicio],['Reconocimiento',i.reconocimiento],['Recuperación',i.fin]].filter(item=>item[1]).map(([label,time])=>
        `<p>${icon('clock-rotate-left')} ${label} · ${local(time)}</p>`).join('')}`;
        const ack=detail.querySelector('#ack');
        if(ack)ack.onclick=async()=>{
            ack.disabled=true;
            try{
                await post({operation:'ack',id:i.id});
                filter='active';await load();
                accessNotice('success','Incidente en revisión.');
                document.querySelector('#case-detail').focus();
            }catch(e){ack.disabled=false;accessNotice('error',e.message)}
        };
    }
    function ruleList(){
        space.innerHTML=`<section class="op-card"><div class="op-row"><h2>Reglas por servicio</h2>
        ${data.services.length?'<button class="ms-primary" id="new-rule">'+icon('plus')+' Nueva regla</button>':''}</div>
        ${data.enabled?'':'<p>La activación está pendiente de aprobación. Puedes guardar borradores.</p>'}
        ${data.rules.length?'':data.services.length?'<p>Todavía no hay reglas guardadas.</p>':'<p>Agrega un servicio para configurar alertas.</p>'}
        ${data.rules.map((r,n)=>`<button class="rule-row" data-rule="${n}">${cause(r)} <strong>${escape(data.services.find(s=>s.id==r.servicio_id)?.nombre||'Servicio retirado')}</strong>
        ${+r.activa?'Activa':'Desactivada'} · ${r.frecuencia} min ${icon('pen')}</button>`).join('')}</section>`;
        const add=space.querySelector('#new-rule');
        if(add)add.onclick=()=>editRule();
        space.querySelectorAll('[data-rule]').forEach(b=>b.onclick=()=>editRule(data.rules[b.dataset.rule]));
    }
    function editRule(rule){
        modal.classList.add('wide-editor');
        form.querySelector('h2').innerHTML=icon('sliders')+' Regla de monitoreo';
        const number=(key,name,value,max)=>`<label>${name}<input type="number" name="${key}" min="1" max="${max}" required value="${rule?.[key]??value}"></label>`;
        field.innerHTML=`<label>Servicio<select name="servicio_id" required>${options(data.services)}</select></label>
        <label>Causa<select name="causa">${options(Object.keys(causes).map(id=>({id,nombre:causes[id][0]})))}</select></label>
        ${number('frecuencia','Frecuencia esperada (min)',5,1440)}${number('umbral','Umbral (ms)',1000,60000)}
        ${number('apertura','Lecturas consecutivas para abrir',3,100)}${number('cierre','Lecturas consecutivas para resolver',2,100)}
        <p class="wide" id="rule-help"></p>
        <label class="op-switch wide">Activar regla<input type="checkbox" role="switch" name="activa" ${+rule?.activa?'checked':''} ${data.enabled?'':'disabled'}></label>
        <p role="alert" class="wide" id="rule-error"></p>`;
        const f=form.elements;
        if(rule){
            f.servicio_id.value=rule.servicio_id;f.causa.value=rule.causa;
            f.servicio_id.disabled=f.causa.disabled=true;
        }
        f.causa.onchange=()=>{
            const type=f.causa.value;
            for(const key of ['umbral','apertura']){
                const hide=type==='stale'||(key==='umbral'&&type!=='latency');
                f[key].disabled=hide;f[key].parentElement.style.display=hide?'none':'';
            }
            field.querySelector('#rule-help').textContent={
                latency:'Solo cuentan respuestas válidas. Una lectura faltante interrumpe la racha.',
                offline:'Cuenta fallos de conexión consecutivos. Un código HTTP inesperado indica que hubo respuesta.',
                stale:'Se abre al faltar la lectura esperada durante más de 30 segundos. Se recupera al recibir lecturas.'
            }[type];
        };
        f.causa.onchange();
        form.onsubmit=async e=>{
            e.preventDefault();
            const body=new FormData(form);
            body.set('operation','save');body.set('activa',f.activa.checked?'1':'0');
            body.set('servicio_id',f.servicio_id.value);body.set('causa',f.causa.value);
            const submit=form.querySelector('[type=submit]');
            submit.disabled=true;
            try{
                if(!rule&&data.rules.some(r=>r.servicio_id==f.servicio_id.value&&r.causa===f.causa.value))throw Error('Esta regla ya existe. Selecciónala para editarla.');
                await request('alertas',body);modal.close();await load();accessNotice('success','Regla guardada.');
            }catch(err){field.querySelector('#rule-error').textContent=err.message}
            finally{submit.disabled=false}
        };
        modal.showModal();
        field.querySelector('select:enabled,input:enabled').focus();
    }
    modal.querySelectorAll('[data-close]').forEach(b=>b.onclick=()=>modal.close());
    matchMedia('(max-width: 700px)').addEventListener('change',()=>{
        const item=data?.incidents.find(i=>i.id===selected);
        const detail=document.querySelector('#case-detail');
        if(item&&detail&&!detail.hidden)show(item,detail);
    });
    load().catch(e=>space.textContent=e.message);
};
