window.eventReport = ({space,icon,escape,options,eventBars}) => {
    const eventHeaders = ['Fecha','Dispositivo','Grupo','Severidad','Evento'];
    const summaryTitle = 'Resumen de operatividad';
    const eventTitle = 'Eventos por período';
    const summaryHeaders = ['Última lectura','Servicio','Equipo','Estado','Motivo y valor'];
    function describe(data) {
        if (!data.services) return {...data,title:eventTitle,headers:eventHeaders,axis:'Eventos por mes',file:'eventos'};
        const series = Object.entries(data.totals).map(([day,total])=>({day,total}));
        const rows = data.services.map(r=>[r.fecha,r.nombre,r.dispositivo+' · '+r.tipo,r.status,r.reason+' · '+r.measurement]);
        const critical = data.totals['Caído'] + data.totals['Degradado'] + data.totals['Lectura vencida'];
        return {rows,series,critical,title:summaryTitle,headers:summaryHeaders,axis:'Servicios por estado',file:'operatividad'};
    }
    const intro = document.querySelector('.op-intro p');
    intro.textContent = 'Consulta y exporta los eventos y la operatividad de tu empresa.';
    let form, version = 0;

    function filters(data) {
        space.innerHTML = `<section class="op-card report">
            <form class="op-fields">
                <label class="wide">Tipo de reporte<span class="op-input">${icon('chart-column')}<select name="type"><option value="events">Eventos por período</option><option value="summary">Resumen de operatividad</option></select></span></label>
                <label>Fecha inicial<span class="op-input">${icon('calendar-days')}<input type="date" name="start" value="${data.start}" required></span></label>
                <label>Fecha final<span class="op-input">${icon('calendar-days')}<input type="date" name="end" value="${data.end}" required></span></label>
                <label>Grupo<span class="op-input">${icon('layer-group')}<select name="group"><option value="">Todos los grupos</option>${options(data.groups)}</select></span></label>
                <label>Severidad<span class="op-input">${icon('filter')}<select name="severity"><option value="">Todas las severidades</option>${options(data.levels.map(nombre=>({nombre,id:nombre})))}</select></span></label>
            </form>
            <div id="results"></div>
        </section>`;
        form = space.querySelector('form');
        form.onchange = () => {
            const summary=form.elements.type.value==='summary';
            for (const key of ['start','end','group','severity']) {
                const field=form.elements[key];
                field.disabled=summary;
                field.closest('label').style.display=summary?'none':'';
            }
            refresh();
        };
        form.onsubmit = event=>{event.preventDefault();refresh();};
    }

    async function refresh() {
        const request = ++version;
        const area = document.querySelector('#results') || space;
        area.textContent = 'Consultando eventos…';
        try {
            const params = new URLSearchParams(form ? new FormData(form) : undefined);
            if (form && !form.checkValidity()) {
                area.textContent='Completa ambas fechas.';
                return;
            }
            const response = await fetch('../backend/panel.php?module=reportes&'+params,{cache:'no-store'});
            const data = await response.json();
            if (request !== version) return;
            if (!response.ok) throw Error(data.message);
            if (!form) filters(data);
            render(data);
        } catch (e) {
            if (request === version) area.textContent=e.message || 'No se pudo consultar el reporte.';
        }
    }

    function render(data) {
        const report=describe(data);
        const {rows,series,critical,start,end,axis} = report;
        const summary=!!data.services;
        const area = document.querySelector('#results');
        const period = summary ? 'Corte · '+data.reference+' (UTC−6)' : start+' — '+end;
        const scope = summary ? [period] : [period,form.elements.group.selectedOptions[0].text,form.elements.severity.selectedOptions[0].text];
        const metric = (label,value,color,glyph)=>`<div class="op-card op-line ${color}"><span class="op-icon">${icon(glyph)}</span>
            <div><small>${label}</small><strong>${value}</strong></div></div>`;
        area.innerHTML = `<h2>${axis}</h2>
            <div class="report-stats">${metric(summary?'Servicios':'Eventos registrados',rows.length,'green','clock-rotate-left')}
            ${metric(summary?'Requieren atención':'Eventos críticos',critical,'red','circle-exclamation')}</div>`;
        if (!rows.length) {
            area.insertAdjacentHTML('beforeend',summary?'<p class="no-events">Todavía no hay servicios registrados.</p>':'<p class="no-events">Sin eventos para este período y estos filtros.</p>');
            return;
        }
        area.insertAdjacentHTML('beforeend', eventBars(series)+`
            <footer><small>${period}</small>
              <button class="ms-tool" id="preview" aria-expanded="false">${icon('eye')} Vista previa</button>
              <button class="ms-tool" id="excel">${icon('file-excel')} Excel</button>
              <button class="ms-tool" id="pdf">${icon('file-pdf')} PDF</button>
            </footer><section hidden id="event-list"></section>`);
        const list = area.querySelector('#event-list');
        area.querySelector('#preview').onclick = event=>{
            list.hidden=!list.hidden;
            event.currentTarget.setAttribute('aria-expanded',String(!list.hidden));
            if (!list.childElementCount) list.innerHTML=rows.map(row=>
                '<article><strong>'+escape(row[1])+'</strong><small>'+[row[0],row[2],row[3]].map(escape).join(' · ')+'</small><p>'+escape(row[4])+'</p></article>').join('');
            if (!list.hidden) list.scrollIntoView({block:'nearest'});
        };
        for (const format of ['excel','pdf']) {
            const button = area.querySelector('#'+format);
            button.onclick = async () => {
                button.disabled = true;
                try {
                    // Revalidate the session, permissions and snapshot before creating the file.
                    const params = new URLSearchParams(new FormData(form));
                    const response = await fetch('../backend/panel.php?module=reportes&'+params,{cache:'no-store'});
                    if (!response.ok || !button.isConnected) throw Error('Actualiza el reporte y verifica tu sesión.');
                    const current = await response.json();
                    if (JSON.stringify(current)!==JSON.stringify(data)) {
                        await refresh();
                        throw Error('El reporte cambió. Revisa los totales actualizados y vuelve a exportar.');
                    }
                    if (format==='excel') await spreadsheet(report,scope);
                    else pdf(report,scope);
                } catch (e) { accessNotice('error', e.message || 'No se pudo exportar el reporte.'); }
                finally { button.disabled=false; }
            };
        }
    }

    async function spreadsheet({rows,series,critical,title,headers,file,axis},scope) {
        const zip = new JSZip();
        const main = 'http://schemas.openxmlformats.org/spreadsheetml/2006/main';
        const rel = 'http://schemas.openxmlformats.org/officeDocument/2006/relationships';
        const types = 'application/vnd.openxmlformats-officedocument.spreadsheetml.';
        const relationships = entries=>'<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'+
            entries.map(([kind,path],i)=>`<Relationship Id="rId${i+1}" Type="${rel}/${kind}" Target="${path}"/>`).join('')+'</Relationships>';
        zip.file('[Content_Types].xml',`<Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types">
            <Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/>
            <Default Extension="xml" ContentType="application/xml"/>
            <Override PartName="/xl/workbook.xml" ContentType="${types}sheet.main+xml"/>
            <Override PartName="/xl/worksheets/sheet1.xml" ContentType="${types}worksheet+xml"/>
            <Override PartName="/xl/worksheets/sheet2.xml" ContentType="${types}worksheet+xml"/></Types>`);
        zip.file('_rels/.rels',relationships([['officeDocument','xl/workbook.xml']]));
        zip.file('xl/workbook.xml',`<workbook xmlns="${main}" xmlns:r="${rel}"><sheets>
            <sheet name="Resumen" sheetId="1" r:id="rId1"/><sheet name="${file==='operatividad'?'Servicios':'Eventos'}" sheetId="2" r:id="rId2"/></sheets></workbook>`);
        zip.file('xl/_rels/workbook.xml.rels',relationships([['worksheet','worksheets/sheet1.xml'],['worksheet','worksheets/sheet2.xml']]));
        const sheet = (index,values,widths)=>{
            const columns = widths.map((width,i)=>`<col min="${i+1}" max="${i+1}" width="${width}" customWidth="1"/>`).join('');
            const body = values.map(row=>'<row>'+row.map(value=>typeof value==='number' ?
                '<c><v>'+value+'</v></c>' : '<c t="inlineStr"><is><t xml:space="preserve">'+escape(value).replace(/[\x00-\x08\x0b\x0c\x0e-\x1f]/g,'')+'</t></is></c>').join('')+'</row>').join('');
            zip.file('xl/worksheets/sheet'+index+'.xml',`<worksheet xmlns="${main}"><cols>${columns}</cols><sheetData>${body}</sheetData></worksheet>`);
        };
        sheet(1,file==='operatividad'?[[title],['Referencia',scope[0]],['Servicios',rows.length],['Requieren atención',critical],
            ['Estado','Servicios'],...series.map(x=>[x.day,x.total])] : [[title],['Período',scope[0]],['Grupo',scope[1]],['Severidad',scope[2]],['Eventos registrados',rows.length],
            ['Eventos críticos',critical],['Mes','Eventos'],...series.map(x=>[x.day,x.total])],[30,45]);
        sheet(2,[headers,...rows],[23,33,30,20,90]);
        const blob = zip.generate({type:'blob',compression:'DEFLATE',mimeType:types+'sheet'});
        const link=document.createElement('a');
        link.href=URL.createObjectURL(blob);
        link.download='MoniSys-'+file+'.xlsx';
        link.click();
        setTimeout(()=>URL.revokeObjectURL(link.href),30000);
    }

    function pdf({rows,series,critical,title,headers,file,axis},scope) {
        const green='#056d5b';
        const content = [
            {text:'MoniSys   /   '+title,fontSize:19,bold:true,color:'#102733'},
            {text:scope.join('    ·    '),margin:[0,9,0,14]},
            {text:file==='operatividad'?'Servicios   '+rows.length+'          Requieren atención   '+critical:'Eventos registrados   '+rows.length+'          Eventos críticos   '+critical,bold:true,color:green,fontSize:13},
            {text:axis,bold:true,margin:[0,18,0,8]}
        ];
        const max = Math.max(...series.map(x=>x.total));
        for (let i=0;i<series.length;i+=6) {
            const columns = series.slice(i,i+6).map(({day,total})=>{
                const height = 90*total/max;
                return {width:84,alignment:'center',stack:[
                    {text:String(total),bold:true,margin:[0,90-height,0,4]},
                    {canvas:[{type:'rect',x:18,y:0,w:48,h:height,color:green}]},
                    {text:day,margin:[0,5,0,12]}
                ]};
            });
            content.push({unbreakable:true,columns});
        }
        content.push({layout:'lightHorizontalLines',table:{headerRows:1,widths:[75,85,70,65,'*'],
            body:[headers.map(text=>({text,bold:true,color:green})),...rows.map(row=>row.map(text=>({text:String(text)})))]}});
        pdfMake.createPdf({content,defaultStyle:{fontSize:9,color:'#193340'}}).download('MoniSys-'+file+'.pdf');
    }
    refresh();
};
