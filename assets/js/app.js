document.addEventListener('DOMContentLoaded',()=>{
 const input=document.getElementById('medicineSearch'),box=document.getElementById('searchSuggestions');
 if(!input||!box||!window.PHARMACY_SUGGEST_URL)return;
 let timer=null,active=-1,items=[];
 const close=()=>{box.classList.remove('show');box.innerHTML='';items=[];active=-1;};
 const choose=item=>{input.value=item.medicine_name;close();input.form.requestSubmit();};
 const render=rows=>{items=rows;active=-1;box.innerHTML='';if(!rows.length){close();return;}rows.forEach(item=>{const b=document.createElement('button');b.type='button';b.className='suggestion-item';b.setAttribute('role','option');const name=document.createElement('span'),meta=document.createElement('small');name.textContent=item.medicine_name;meta.textContent=[item.salt_name,item.company_name].filter(Boolean).join(' · ');b.append(name,meta);b.addEventListener('click',()=>choose(item));box.appendChild(b);});box.classList.add('show');};
 input.addEventListener('input',()=>{clearTimeout(timer);const term=input.value.trim();if(term.length<2){close();return;}timer=setTimeout(async()=>{try{const u=new URL(window.PHARMACY_SUGGEST_URL,window.location.origin);u.searchParams.set('term',term);const r=await fetch(u.toString(),{headers:{Accept:'application/json'}});if(!r.ok)throw new Error();render(await r.json());}catch(e){close();}},220);});
 input.addEventListener('keydown',e=>{if(!box.classList.contains('show'))return;if(e.key==='ArrowDown'){e.preventDefault();active=Math.min(active+1,items.length-1);}else if(e.key==='ArrowUp'){e.preventDefault();active=Math.max(active-1,0);}else if(e.key==='Enter'&&active>=0){e.preventDefault();choose(items[active]);return;}else if(e.key==='Escape'){close();return;}[...box.children].forEach((el,i)=>el.classList.toggle('active',i===active));});
 document.addEventListener('click',e=>{if(!box.contains(e.target)&&e.target!==input)close();});
 document.querySelectorAll('#companyFilter,#saltFilter,#stockFilter,#expiryFilter').forEach(el=>el.addEventListener('change',()=>el.form.requestSubmit()));
});
