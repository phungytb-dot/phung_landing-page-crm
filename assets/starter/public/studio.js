(()=>{
 const form=document.querySelector('#studio')
 const el=k=>form.elements.namedItem(k)
 const q=k=>form.querySelector(k)
 const all=k=>form.querySelectorAll(k)
 const saved=JSON.parse(form.dataset.source)
 const samples=JSON.parse(form.dataset.presets)
 let dirty=false
 function pane(key){
   all('[data-pane]').forEach(b=>b.setAttribute('aria-pressed',String(b.dataset.pane===key)))
   all('[data-panel]').forEach(p=>p.hidden=p.dataset.panel!==key)
 }
 pane('copy')
 all('[data-pane]').forEach(b=>b.onclick=()=>pane(b.dataset.pane))
 function preview(change=true){
   const card=q('.mock'), val=k=>el(k).value
   card.style.setProperty('--base',val('color'))
   card.style.setProperty('--pop',val('accent'))
   card.className='mock '+val('layout')+' '+val('font')
   for (const [target,key] of Object.entries({'.mock-brand':'brand','.mock-inner small':'intro','.mock-inner h3':'headline','.mock-inner em':'highlight','.mock-inner p':'description','.mock-form span':'cta','.mock-form b':'form_title'})) q(target).textContent=val(key)
   q('#seo-domain').textContent=val('domain')||'Chưa cho phép lập chỉ mục'
   q('#seo-title').textContent=val('title')+' · '+val('brand')
   q('#seo-text').textContent=val('meta')||val('description')
   q('#seo-check').textContent='Tiêu đề '+q('#seo-title').textContent.length+' ký tự · Mô tả '+q('#seo-text').textContent.length+' ký tự'+(val('image')?'':' · Chưa có ảnh chia sẻ')
   if(change){dirty=true;q('#draft-state').textContent='Có thay đổi chưa lưu.'}
 }
 function add(key,pair=['','']){
   const list=q('#'+key+'-list')
   if(list.children.length>=12){alert('Tối đa 12 mục.');return}
   const row=document.createElement('div')
   row.className='pair'
   row.innerHTML='<input maxlength="150"><textarea maxlength="600" rows="2"></textarea><button type="button" class="link danger">Bỏ mục</button>'
   const fields=row.querySelectorAll('input,textarea')
   fields.forEach((e,i)=>{
      const title=(key==='faq'?['Câu hỏi','Câu trả lời']:['Tiêu đề','Mô tả'])[i]
      e.setAttribute('aria-label',title)
      e.placeholder=title
      e.value=pair[i]
   })
   row.querySelector('button').onclick=()=>{row.remove();renumber(key);preview()}
   list.append(row)
   renumber(key)
 }
 function renumber(key){
   Array.from(q('#'+key+'-list').children).forEach((row,i)=>row.querySelectorAll('input,textarea').forEach((e,j)=>e.name=key+'['+i+']['+j+']'))
 }
 function fill(data){
   for(const key of ['benefits','faq']){
     q('#'+key+'-list').replaceChildren()
     data[key].forEach(pair=>add(key,pair))
   }
 }
 fill(saved)
 all('[data-add]').forEach(b=>b.onclick=()=>{add(b.dataset.add);preview()})
 const blocks={benefits:'Lợi ích',offer:'Ưu đãi',faq:'Câu hỏi'}
 const enabled=el('visible').value.split(',').filter(Boolean)
 const order=q('#block-order')
 function sync(){
   el('visible').value=[...order.querySelectorAll('input:checked')].map(x=>x.value).join(',')
   preview()
 }
 for (const key of new Set([...enabled,...Object.keys(blocks)])){
   const row=document.createElement('div')
   row.className='block-row'
   row.innerHTML='<label><input type="checkbox"></label><button type="button" class="btn">↑</button><button type="button" class="btn">↓</button>'
   const check=row.querySelector('input')
   check.value=key;check.checked=enabled.includes(key);check.onchange=sync
   row.querySelector('label').append(blocks[key])
   const [up,down]=row.querySelectorAll('button')
   up.setAttribute('aria-label','Đưa lên '+blocks[key]);down.setAttribute('aria-label','Đưa xuống '+blocks[key])
   up.onclick=()=>{if(row.previousElementSibling) order.insertBefore(row,row.previousElementSibling);sync()}
   down.onclick=()=>{if(row.nextElementSibling) order.insertBefore(row.nextElementSibling,row);sync()}
   order.append(row)
 }
 q('#use-preset').onclick=()=>{
   const sample=samples[q('#preset').value]
   if(!sample){q('#preset').focus();return}
   if(!confirm('Thay phần giới thiệu, SEO, lợi ích, ưu đãi, FAQ và bố cục trong trình chỉnh sửa? Trang đang chạy chưa thay đổi.')) return
   for (const [key,value] of Object.entries(sample)) if(typeof value==='string' && el(key)) el(key).value=value
   el('purpose').value='Tôi đồng ý để '+el('brand').value+' dùng thông tin đã cung cấp để liên hệ về yêu cầu này.'
   el('price').value=el('offer').value=''
   fill(sample)
   order.querySelectorAll('input').forEach(i=>i.checked=true)
   sync()
 }
 let uploading=0
 all('[data-upload]').forEach(input=>input.onchange=async()=>{
   if(!input.files.length)return
   const body=new FormData()
   body.append('image',input.files[0]);body.append('_csrf',el('_csrf').value)
   const err=q('[role=alert]')
   uploading++;err.textContent='Đang tải ảnh…'
   try{
     const r=await fetch('/admin/media',{method:'POST',body})
     const data=await r.json()
     if(!r.ok){err.textContent=data.message;return}
     el(input.dataset.upload).value=data.message
     err.textContent='';preview()
   }catch{err.textContent='Không tải được ảnh. Kiểm tra dung lượng và kết nối.'}
   finally{uploading--;input.value=''}
 })
 let previousBrand=el('brand').value
 form.addEventListener('input',event=>{
   if(event.target===el('brand')){
     const next=el('brand').value.trim(), purpose=el('purpose')
     const prefix='Tôi đồng ý để '+previousBrand+' '
     if(next && purpose.value.startsWith(prefix)) purpose.value='Tôi đồng ý để '+next+' '+purpose.value.slice(prefix.length)
     if(next) previousBrand=next
   }
   preview()
 })
 form.addEventListener('submit',e=>{
   if(uploading || (e.submitter?.value==='publish' && !confirm('Xuất bản nội dung này trên trang công khai?')) ||
     (e.submitter?.value==='restore' && !confirm('Tạo bản nháp từ phiên bản này và thay nháp hiện tại?'))) {
      e.preventDefault();e.stopImmediatePropagation()
   }
 },true)
 window.addEventListener('beforeunload',e=>{if(dirty){e.preventDefault();e.returnValue=''}})
 form.addEventListener('saved',()=>dirty=false)
 preview(false)
})()
