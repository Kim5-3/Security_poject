(() => {
  const appBase=document.body.dataset.appBase||'';const apiUrl=path=>appBase+'/api/'+String(path).replace(/^\/+/, '');const status=document.querySelector('#dashboard-status');let csrfPromise;
  const message=value=>{if(status)status.textContent=value||''};
  const csrf=()=>csrfPromise??=(fetch(apiUrl('csrf')).then(r=>r.json()).then(v=>v.csrf_token));
  async function api(path,method='GET',payload=null){const headers={};let body;if(payload!==null){if(payload instanceof FormData){body=payload;payload.set('csrf_token',await csrf());}else{headers['Content-Type']='application/json';payload={...payload,csrf_token:await csrf()};body=JSON.stringify(payload);}}if(method!=='GET')headers['X-CSRF-Token']=await csrf();const r=await fetch(apiUrl(path),{method,headers,body});const data=r.status===204?{}:await r.json();if(!r.ok)throw new Error(data.detail||'Request failed.');return data;}
  const node=(tag,value='',cls)=>{const e=document.createElement(tag);e.textContent=value??'';if(cls)e.className=cls;return e;};
  const bind=(id,event,handler)=>document.getElementById(id)?.addEventListener(event,handler);
  function renderRows(target,items,columns){if(!target)return;target.replaceChildren();if(!items?.length){target.append(node('p','No records found.'));return;}const table=document.createElement('table');const head=document.createElement('tr');columns.forEach(([key,label])=>head.append(node('th',label)));table.append(head);for(const row of items){const tr=document.createElement('tr');columns.forEach(([key])=>tr.append(node('td',row[key]??'')));table.append(tr);}target.append(table);}
  function drawHouses(target,items,{saved=false,owner=false,admin=false,recommendation=false}={}){if(!target)return;target.replaceChildren();if(!items?.length){target.append(node('p','No listings found.'));return;}for(const h of items){const card=node('article','','listing-card');if(recommendation){const label=document.createElement('label');label.className='compare-check';const check=document.createElement('input');check.type='checkbox';check.dataset.houseId=h.id;check.setAttribute('aria-label',`Compare ${h.name}`);label.append(check,document.createTextNode(' Compare'));card.append(label);}if(h.image_ids){for(const id of String(h.image_ids).split(',').slice(0,4)){const img=document.createElement('img');img.src=`${appBase}/api/house-images/${encodeURIComponent(id)}`;img.alt=`Photo of ${h.name}`;img.loading='lazy';img.className='house-image';card.append(img);}}card.append(node('h2',h.name),node('p',h.location),node('p',h.description),node('p',`PHP ${h.price} · ${h.available_rooms} rooms · ${h.room_type||'Not specified'} · ${h.status||'Available'}`));if(h.latitude&&h.longitude){const map=document.createElement('a');map.href=`https://www.openstreetmap.org/?mlat=${encodeURIComponent(h.latitude)}&mlon=${encodeURIComponent(h.longitude)}#map=17/${encodeURIComponent(h.latitude)}/${encodeURIComponent(h.longitude)}`;map.target='_blank';map.rel='noopener noreferrer';map.textContent='View on OpenStreetMap';card.append(map);}if(!saved&&!owner&&!admin&&h.status!=='Pending'){const fav=node('button','Save place');fav.addEventListener('click',async()=>{try{await api(`boarding-houses/${h.id}/favorite`,'POST',{});message('Saved to your places.');loadFavorites();}catch(e){message(e.message);}});const inquire=node('button','Contact owner');inquire.addEventListener('click',async()=>{const text=prompt('Message to the owner');if(!text)return;try{await api(`boarding-houses/${h.id}/inquiries`,'POST',{message:text});message('Inquiry sent to the owner.');}catch(e){message(e.message);}});card.append(fav,inquire);}if(owner){const edit=node('button','Edit listing');edit.addEventListener('click',async()=>{const name=prompt('Listing name',h.name);if(name===null)return;try{await api(`boarding-houses/${h.id}`,'PATCH',{name});message('Updated. Listing edits return to moderation.');loadOwner();}catch(e){message(e.message);}});const del=node('button','Delete');del.addEventListener('click',async()=>{if(!confirm('Delete this listing and its images?'))return;try{await api(`boarding-houses/${h.id}`,'DELETE',{});loadOwner();}catch(e){message(e.message);}});const file=document.createElement('input');file.type='file';file.accept='image/jpeg,image/png,image/webp';file.setAttribute('aria-label','Add listing photo');file.addEventListener('change',async()=>{if(!file.files?.[0])return;const data=new FormData();data.append('image',file.files[0]);try{await api(`boarding-houses/${h.id}/images`,'POST',data);message('Photo added. Listing is pending review.');loadOwner();}catch(e){message(e.message);}});card.append(edit,del,file);}if(admin&&h.status==='Pending'){for(const [label,value] of [['Approve','Approved'],['Reject','Rejected']]){const b=node('button',label);b.addEventListener('click',async()=>{const reason=value==='Rejected'?(prompt('Reason for rejection')||''):'';try{await api(`admin/listings/${h.id}/status`,'PATCH',{status:value,reason});loadAdmin();}catch(e){message(e.message);}});card.append(b);}}target.append(card);}}
  async function loadHouses(search=''){try{const r=await api(`boarding-houses?page_size=100&search=${encodeURIComponent(search)}`);drawHouses(document.querySelector('#house-list'),r.items);}catch(e){message(e.message);}}
  async function loadMap(form){const d=Object.fromEntries(new FormData(form));try{const r=await api(`map/boarding-houses?${new URLSearchParams(d)}`);drawHouses(document.querySelector('#house-list'),r.items);}catch(e){message(e.message);}}
  async function loadFavorites(){const t=document.querySelector('#favorites');if(!t)return;try{const r=await api('favorites');drawHouses(t,r.items,{saved:true});}catch(e){message(e.message);}}
  async function loadOwner(){const t=document.querySelector('#owner-listings');if(!t)return;try{const r=await api('owner/boarding-houses');drawHouses(t,r.items,{owner:true});}catch(e){message(e.message);}}
  async function loadRecommendations(form=null){const t=document.querySelector('#recommendations');if(!t)return;try{const params=form?Object.fromEntries(new FormData(form)):{};for(const k of Object.keys(params))if(params[k]==='')delete params[k];const r=await api(`recommendations?${new URLSearchParams(params)}`);let items=r.items||[];const sort=document.querySelector('#recommendation-sort')?.value;if(sort==='Price: Low to High')items.sort((a,b)=>a.price-b.price);if(sort==='Price: High to Low')items.sort((a,b)=>b.price-a.price);if(sort==='Availability')items.sort((a,b)=>b.available_rooms-a.available_rooms);drawHouses(t,items,{recommendation:true});}catch(e){message(e.message);}}
  async function loadInquiries(owner){const t=document.querySelector(owner?'#owner-inquiries':'#my-inquiries');if(!t)return;try{const r=await api(owner?'owners/me/inquiries':'users/me/inquiries');t.replaceChildren();if(!r.items?.length){t.append(node('p','No inquiries yet.'));return;}for(const i of r.items){const c=node('article','','listing-card');c.append(node('h3',`${i.house_name} · ${i.status}`),node('p',i.message),node('p',i.response||''));if(owner&&i.status!=='closed'){const b=node('button','Respond');b.addEventListener('click',async()=>{const response=prompt('Reply to renter');if(!response)return;try{await api(`inquiries/${i.id}/response`,'PATCH',{response});loadInquiries(true);}catch(e){message(e.message);}});const close=node('button','Close inquiry');close.addEventListener('click',async()=>{try{await api(`inquiries/${i.id}/close`,'PATCH',{});loadInquiries(true);}catch(e){message(e.message);}});c.append(b,close);}t.append(c);}}catch(e){message(e.message);}}
  async function loadReports(admin=false){
    const target=document.querySelector(admin?'#admin-reports':'#my-reports');if(!target)return;
    try{
      const result=await api(admin?'admin/reports':'reports/my');target.replaceChildren();
      if(!result.items?.length){target.append(node('p','No reports.'));return;}
      for(const item of result.items){
        const card=node('article','','listing-card');card.dataset.reportId=item.id;
        card.append(node('h3',`${item.reference_number} · ${item.status}`),node('p',item.subject),node('p',item.description));
        if(item.attachment_path&&!admin){const link=node('a','Download attachment');link.href=`/api/reports/${item.id}/attachment`;link.target='_blank';link.rel='noopener noreferrer';card.append(link);}
        if(admin){const select=document.createElement('select');['Pending','Under Review','Resolved','Rejected'].forEach(s=>select.add(new Option(s,s)));select.value=item.status;select.addEventListener('change',async()=>{try{await api(`admin/reports/${item.id}/status`,'PATCH',{status:select.value});loadReports(true);}catch(e){message(e.message);}});const reply=node('button','Respond');reply.addEventListener('click',async()=>{const text=prompt('Message to the reporter');if(!text)return;try{await api(`admin/reports/${item.id}/respond`,'POST',{message:text});message('Response sent.');}catch(e){message(e.message);}});const history=node('button','View status history');history.addEventListener('click',async()=>{try{const h=await api(`admin/reports/${item.id}/history`);alert((h.items||[]).map(x=>`${x.previous_status||'Created'} â†’ ${x.new_status}: ${x.remarks||''} (${x.created_at})`).join('\n')||'No history yet.');}catch(e){message(e.message);}});card.append(select,reply,history);}
        else{const conversation=node('button','Open conversation');conversation.addEventListener('click',()=>showReportMessages(item.id,card));card.append(conversation);}
        target.append(card);
      }
    }catch(e){message(e.message);}
  }
  async function showReportMessages(id,card){try{const r=await api(`reports/${id}/messages`);const box=node('section','','report-thread');box.append(node('h3','Conversation'));for(const m of r.items||[])box.append(node('p',`${m.sender_username}: ${m.message}`));const form=document.createElement('form');form.className='inline-form';const input=document.createElement('input');input.name='message';input.required=true;input.maxLength=5000;input.placeholder='Write a reply';const send=node('button','Send');form.append(input,send);form.addEventListener('submit',async e=>{e.preventDefault();try{await api(`reports/${id}/messages`,'POST',{message:input.value});showReportMessages(id,card);}catch(error){message(error.message);}});box.append(form);card.querySelector('.report-thread')?.remove();card.append(box);}catch(e){message(e.message);}}
  async function loadNotifications(){
    try{
      const data=await api('notifications/my');
      const items=data.items||[];
      const unread=items.filter(item=>!item.read_at).length;
      const badge=document.querySelector('#notification-count');
      const notify=document.querySelector('#notification-toggle');
      if(badge){badge.hidden=unread===0;badge.textContent=unread>9?'9+':String(unread);}
      if(notify)notify.setAttribute('aria-label',unread?'Open notifications, '+unread+' unread':'Open notifications');
      const target=document.querySelector('#notifications');
      if(!target)return;
      target.replaceChildren();
      if(!items.length){target.append(node('p','No notifications yet.','empty-state'));return;}
      for(const item of items){
        const card=node('article','','listing-card notification-card');
        card.append(node('strong',item.title),node('p',item.message),node('small',item.created_at));
        if(!item.read_at){
          const button=node('button','Mark read');
          button.addEventListener('click',async()=>{try{await api('notifications/'+item.id+'/read','PATCH',{});loadNotifications();}catch(error){message(error.message);}});
          card.append(button);
        }
        target.append(card);
      }
    }catch(error){message(error.message);}
  }

  async function loadAdmin(){try{const [s,l]=await Promise.all([api('admin/summary'),api('admin/listings')]);const stats=document.querySelector('#admin-summary');if(stats){stats.replaceChildren();Object.entries(s).forEach(([k,v])=>stats.append(node('div',`${k.replaceAll('_',' ')}: ${v}`,'stat-card')));}drawHouses(document.querySelector('#admin-listings'),l.items,{admin:true});}catch(e){message(e.message);}}
  async function loadAdminUsers(){try{const r=await api('admin/users');renderRows(document.querySelector('#admin-users'),r.items,[['full_name','Name'],['username','Username'],['email','Email'],['role','Role'],['email_verified_at','Email verified'],['created_at','Created']]);}catch(e){message(e.message);}}
  async function loadSecurity(){
    try{
      const [overview,events,summary]=await Promise.all([
        api('admin/security/overview'),
        api(`admin/security/events?limit=100&event_type=${encodeURIComponent(document.querySelector('#security-event-filter')?.value||'All')}`),
        api('admin/summary')
      ]);      const eventCount=type=>Number((overview.events_last_24h||[]).find(item=>item.event_type===type)?.count||0);
      const stats=[
        ['Registered accounts',summary.users??0],
        ['Successful sign-ins · 24 hours',eventCount('login_success')],
        ['Failed sign-ins · 24 hours',overview.failed_logins_24h??0],
        ['Currently locked accounts',overview.currently_locked_accounts??0],
        ['Blocked network addresses',overview.currently_blocked_ips??0],
        ['OTP failures · 24 hours',eventCount('otp_failed')]
      ];      for(const selector of ['#security-overview','#admin-security-overview']){
        const target=document.querySelector(selector);
        if(!target)continue;
        target.replaceChildren();
        for(const [label,value] of stats){
          const card=node('article','', 'admin-stat-card');
          card.append(node('small',label),node('strong',String(value)));
          target.append(card);
        }
      }
      const lock=document.querySelector('#security-lockouts');
      if(lock){
        lock.replaceChildren();
        for(const [heading,items] of [['Locked account hashes',overview.locked_accounts],['Blocked address hashes',overview.blocked_ips]]){
          const section=node('section','', 'lockout-group');
          section.append(node('h2',heading));
          if(!items?.length)section.append(node('p','No active records.'));
          for(const row of items||[])section.append(node('p',`${row.subject_hash} · ${row.failed_count} failures · until ${row.locked_until}`));
          lock.append(section);
        }
      }
      const columns=[['event_type','Event'],['details','Details'],['created_at','Time'],['subject_hash','Account hash'],['ip_hash','Network hash']];
      renderRows(document.querySelector('#admin-events'),events.items,columns);
      renderRows(document.querySelector('#admin-events-preview'),(events.items||[]).slice(0,6),columns.slice(0,3));      const ipTarget=document.querySelector('#ip-monitoring-list');
      if(ipTarget){
        ipTarget.replaceChildren();
        const blocked=overview.blocked_ips||[];
        renderRows(ipTarget,blocked,[['subject_hash','Network hash'],['failed_count','Failures'],['locked_until','Blocked until']]);
      }
      const flags=document.querySelector('#security-flags-list');
      if(flags){
        flags.replaceChildren();
        const entries=[
          ...(overview.locked_accounts||[]).map(item=>({kind:'Account lockout',record:item})),
          ...(overview.blocked_ips||[]).map(item=>({kind:'Network threshold',record:item}))
        ];
        const otpFailures=(events.items||[]).filter(item=>item.event_type==='otp_failed');
        if(!entries.length&&!otpFailures.length)flags.append(node('p','No active lockouts or OTP failures appear in the current security records.','empty-state'));
        for(const entry of entries){
          const card=node('article','','flag-card');
          card.append(node('span',entry.kind,'flag-kind'),node('strong',entry.record.failed_count+' recorded failures'),node('small','Identifier hash: '+entry.record.subject_hash),node('small','Lockout until '+entry.record.locked_until));
          flags.append(card);
        }
        for(const event of otpFailures.slice(0,20)){
          const card=node('article','','flag-card flag-observation');
          card.append(node('span','OTP failure observed','flag-kind'),node('small','Time: '+event.created_at),node('small','Account hash: '+(event.subject_hash||'not associated')));
          flags.append(card);
        }
      }

    }catch(e){message(e.message);}
  }
  async function loadSecurityInfo(){
    try{
      const [result,security]=await Promise.all([api('me'),api('users/me/security')]);
      const user=result.user||{};
      const accountFacts=document.querySelector('#account-facts');
      if(accountFacts){
        accountFacts.replaceChildren();
        for(const [label,value] of [['Account ID',user.id?String(user.id):'Unavailable'],['Username',user.username||'Unavailable'],['Registered email',user.email||'Unavailable'],['Account type',user.role==='owner'?'Owner':'Renter']]){
          const fact=node('article','', 'account-fact');
          fact.append(node('small',label),node('strong',value));
          accountFacts.append(fact);
        }
      }
      const active=Boolean(security.session?.last_activity_at);
      const verified=Boolean(security.email_verified);
      const questionCount=Number(security.security_questions_count||0);
      const rows=[
        ['Email verification',verified?'Verified':'Not verified',verified],
        ['Password protection','Enabled',true],
        ['Recovery questions',questionCount===3?'Configured':'Needs attention',questionCount===3],
        ['Current session',active?'Active':'Status unavailable',active],
        ['Last account activity',security.session?.last_activity_at||'Not available',active]
      ];
      for(const selector of ['#owner-security-status','#owner-security-status-detail']){
        const target=document.querySelector(selector);
        if(!target)continue;
        target.replaceChildren();
        for(const [label,value,good] of rows){
          const row=node('div','', 'status-row');
          row.append(node('span',label),node('strong',value,good?'status-good':'status-attention'));
          target.append(row);
        }
      }
      const badge=document.querySelector('#account-security-badge');
      if(badge){
        badge.textContent=verified&&questionCount===3?'Controls configured':'Review required';
        badge.className='status-pill '+(verified&&questionCount===3?'status-good':'status-attention');
      }
      const info=document.querySelector('#security-info');
      if(info)info.textContent=`Email verification: ${verified?'verified':'pending'} · Recovery questions: ${questionCount} of 3 · Session activity: ${security.session?.last_activity_at||'not available'}`;
    }catch(e){message(e.message);}
  }
  async function loadAdminActivity(){
    try{
      const data=await api('admin/activity?limit=100');
      renderRows(document.querySelector('#admin-activity'),data.items,[['event_type','Event'],['details','Details'],['created_at','Time'],['subject_hash','Account hash'],['ip_hash','Network hash']]);
    }catch(e){message(e.message);}
  }
  async function loadSystemStatus(){
    const labels=[['Application API','health'],['Database connection','ready']];
    const targets=['#system-status-preview','#system-status-full'].map(selector=>document.querySelector(selector)).filter(Boolean);
    for(const target of targets)target.replaceChildren();
    await Promise.all(labels.map(async([label,path])=>{
      let state='Unavailable',ok=false,detail='No readiness response.';
      try{
        const response=await fetch(apiUrl(path));
        const body=await response.json();
        ok=response.ok&&(body.status==='ok'||body.status==='ready');
        state=ok?'Available':'Unavailable';
        detail=path==='ready'?(body.database||'Database check'):'Application health endpoint';
      }catch(_){detail='The service did not return a readiness response.';}
      for(const target of targets){
        const row=node('article','', 'service-card');
        row.append(node('span',label),node('strong',state,ok?'status-good':'status-attention'),node('small',detail));
        target.append(row);
      }
    }));
    for(const target of targets){
      const email=node('article','','service-card');
      email.append(node('span','Email delivery'),node('strong','Not measured','status-neutral'),node('small','SMTP is checked when a one-time code is sent; no standalone email health endpoint is available.'));
      target.append(email);
    }
  }
  async function initSecurityQuestions(){const target=document.querySelector('#security-question-fields');if(!target)return;try{const [q,info]=await Promise.all([fetch(apiUrl('questions')).then(r=>r.json()),api('users/me/security')]);target.replaceChildren();for(let i=0;i<3;i++){const label=document.createElement('label');label.textContent=`Recovery question ${i+1}`;const select=document.createElement('select');select.name=`question_${i}`;select.required=true;select.add(new Option('Choose a question',''));Object.entries(q.questions).forEach(([key,value])=>select.add(new Option(value,key)));if(info.security_question_keys?.[i])select.value=info.security_question_keys[i];const answer=document.createElement('input');answer.name=`answer_${i}`;answer.required=true;answer.minLength=2;answer.maxLength=50;answer.autocomplete='off';answer.placeholder='Answer';label.append(select,answer);target.append(label);}}catch(e){message(e.message);}}
  const profileToggle=document.querySelector('#profile-menu-toggle');const profileMenu=document.querySelector('#profile-menu');profileToggle?.addEventListener('click',()=>{const open=profileMenu?.hidden??true;if(profileMenu)profileMenu.hidden=!open;profileToggle.setAttribute('aria-expanded',String(open));});document.addEventListener('click',event=>{if(profileMenu&&!profileMenu.hidden&&!event.target.closest('.topbar-tools')){profileMenu.hidden=true;profileToggle?.setAttribute('aria-expanded','false');}});document.addEventListener('keydown',event=>{if(event.key==='Escape'&&profileMenu){profileMenu.hidden=true;profileToggle?.setAttribute('aria-expanded','false');}});const panelButtons=[...document.querySelectorAll('[data-panel]')];const activatePanel=b=>{document.querySelectorAll('.app-panel').forEach(p=>p.hidden=true);document.querySelector(`#panel-${CSS.escape(b.dataset.panel)}`)?.removeAttribute('hidden');panelButtons.forEach(x=>{x.classList.toggle('active',x===b);if(x===b)x.setAttribute('aria-current','true');else x.removeAttribute('aria-current');});};panelButtons.forEach(b=>b.addEventListener('click',()=>{activatePanel(b);document.querySelector('#dashboard-sidebar')?.classList.remove('is-open');}));document.querySelectorAll('[data-open-panel]').forEach(b=>b.addEventListener('click',()=>{const target=panelButtons.find(x=>x.dataset.panel===b.dataset.openPanel);if(target){activatePanel(target);if(profileMenu)profileMenu.hidden=true;profileToggle?.setAttribute('aria-expanded','false');target.scrollIntoView({block:'start',behavior:'smooth'});}}));if(panelButtons.length)activatePanel(panelButtons[0]);const sidebar=document.querySelector('#dashboard-sidebar');const sidebarBreakpoint=window.matchMedia('(max-width:760px)');document.querySelector('#sidebar-toggle')?.addEventListener('click',e=>{if(sidebarBreakpoint.matches){sidebar?.classList.toggle('is-open');e.currentTarget.setAttribute('aria-expanded',String(sidebar?.classList.contains('is-open')));}else{sidebar?.classList.toggle('is-collapsed');e.currentTarget.setAttribute('aria-expanded',String(!sidebar?.classList.contains('is-collapsed')));}});sidebarBreakpoint.addEventListener?.('change',()=>{sidebar?.classList.remove('is-open','is-collapsed');});
  bind('search-form','submit',e=>{e.preventDefault();loadHouses(new FormData(e.currentTarget).get('search')||'');});bind('map-search','submit',e=>{e.preventDefault();loadMap(e.currentTarget);});
  bind('recommendation-form','submit',e=>{e.preventDefault();loadRecommendations(e.currentTarget);});bind('recommendation-sort','change',()=>loadRecommendations(document.querySelector('#recommendation-form')));bind('compare-houses','click',()=>{const selected=[...document.querySelectorAll('#recommendations input[type=checkbox]:checked')];if(!selected.length||selected.length>3){message('Select one to three listings to compare.');return;}const cards=selected.map(x=>x.closest('.listing-card'));const dialog=document.createElement('dialog');dialog.className='compare-dialog';const close=node('button','Close');close.addEventListener('click',()=>dialog.close());dialog.append(node('h2','Compare boarding houses'));const table=document.createElement('table');for(const label of ['Name','Location','Price','Rooms','Room type','Description']){const row=document.createElement('tr');row.append(node('th',label));cards.forEach(c=>{const vals=[...c.querySelectorAll('h2,p')].map(x=>x.textContent);const at={'Name':0,'Location':1,'Price':2,'Rooms':2,'Room type':2,'Description':2}[label];row.append(node('td',label==='Rooms'?vals[at]?.match(/· (\d+) rooms/)?.[1]||'':label==='Room type'?vals[at]?.split('·')[2]?.trim()||'':vals[at]||''));});table.append(row);}dialog.append(table,close);document.body.append(dialog);dialog.showModal();dialog.addEventListener('close',()=>dialog.remove(),{once:true});});
  bind('security-event-filter','change',loadSecurity);
  bind('listing-form','submit',async e=>{e.preventDefault();const form=e.currentTarget;const d=Object.fromEntries(new FormData(form));delete d.images;try{const h=await api('boarding-houses','POST',d);const files=form.elements.images.files;for(const file of files){const data=new FormData();data.append('image',file);await api(`boarding-houses/${h.id}/images`,'POST',data);}message('Listing submitted for review.');form.reset();loadOwner();}catch(err){message(err.message);}});
  bind('report-form','submit',async e=>{e.preventDefault();try{await api('reports','POST',new FormData(e.currentTarget));message('Support report submitted.');e.currentTarget.reset();loadReports();}catch(err){message(err.message);}});
  bind('profile-form','submit',async e=>{e.preventDefault();try{await api('users/me','PATCH',Object.fromEntries(new FormData(e.currentTarget)));message('Profile saved.');}catch(err){message(err.message);}});
  bind('password-form','submit',async e=>{e.preventDefault();try{await api('users/me/password','PATCH',Object.fromEntries(new FormData(e.currentTarget)));message('Password changed. Other sessions have been signed out.');e.currentTarget.reset();}catch(err){message(err.message);}});
  bind('security-questions-form','submit',async e=>{e.preventDefault();const form=e.currentTarget;const d=Object.fromEntries(new FormData(form));d.security_questions=[0,1,2].map(i=>({question_key:d[`question_${i}`],answer:d[`answer_${i}`]}));try{await api('users/me/security-questions','PATCH',d);message('Recovery questions updated.');form.reset();initSecurityQuestions();loadSecurityInfo();}catch(err){message(err.message);}});
  bind('photo-form','submit',async e=>{e.preventDefault();try{await api('users/me/photo','POST',new FormData(e.currentTarget));message('Profile photo updated.');}catch(err){message(err.message);}});bind('remove-photo','click',async()=>{try{await api('users/me/photo','DELETE',{});message('Profile photo removed.');}catch(err){message(err.message);}});
  const signOut=async()=>{try{await api('logout','POST',{});location.href=appBase+'/';}catch(e){message(e.message);}};bind('logout','click',signOut);bind('logout-menu','click',signOut);
  if(document.querySelector('#house-list'))loadHouses();if(document.querySelector('#favorites'))loadFavorites();if(document.querySelector('#recommendations'))loadRecommendations();if(document.querySelector('#owner-listings'))loadOwner();if(document.querySelector('#owner-inquiries'))loadInquiries(true);if(document.querySelector('#my-inquiries'))loadInquiries(false);if(document.querySelector('#my-reports'))loadReports();if(document.querySelector('#admin-listings'))loadAdmin();if(document.querySelector('#admin-users'))loadAdminUsers();if(document.querySelector('#admin-reports'))loadReports(true);if(document.querySelector('#security-overview'))loadSecurity();if(document.querySelector('#admin-activity'))loadAdminActivity();if(document.querySelector('#system-status-preview'))loadSystemStatus();if(document.querySelector('#account-facts'))loadSecurityInfo();if(document.querySelector('#notifications'))loadNotifications();if(document.querySelector('#security-info')){loadSecurityInfo();initSecurityQuestions();}
})();



