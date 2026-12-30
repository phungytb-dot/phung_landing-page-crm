(()=>{
 const form=document.querySelector('#studio')
 const el=k=>form.elements.namedItem(k)
 const q=k=>form.querySelector(k)
 const all=k=>form.querySelectorAll(k)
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
   card.className='mock '+val('layout')+' '+val('font')+' form-'+val('form_position')
   for (const [target,key] of Object.entries({'.mock-brand':'brand','.mock-inner small':'intro','.mock-inner h3':'headline','.mock-inner em':'highlight','.mock-inner p':'description','.mock-form span':'cta','.mock-form b':'form_title'})) q(target).textContent=val(key)
   q('#seo-domain').textContent=val('domain')||'Chưa cho phép lập chỉ mục'
   q('#seo-title').textContent=val('title')+' · '+val('brand')
   q('#seo-text').textContent=val('meta')||val('description')
   q('#seo-check').textContent='Tiêu đề '+q('#seo-title').textContent.length+' ký tự · Mô tả '+q('#seo-text').textContent.length+' ký tự'+(val('image')?'':' · Chưa có ảnh chia sẻ')
   if(change){dirty=true;q('#draft-state').textContent='Có thay đổi chưa lưu.'}
 }
 let uploading=0
 const replaceSections=buildSections(form,pane,preview,upload)
 q('#use-preset').onclick=()=>{
   const sample=samples[q('#preset').value]
   if(!sample){q('#preset').focus();return}
   if(!confirm('Thay phần giới thiệu, SEO, các khối nội dung, kênh liên hệ và bố cục trong trình chỉnh sửa? Trang đang chạy chưa thay đổi.')) return
   for (const [key,value] of Object.entries(sample)) if(typeof value==='string' && el(key)) el(key).value=value
   el('purpose').value='Tôi đồng ý để '+el('brand').value+' dùng thông tin đã cung cấp để liên hệ về yêu cầu này.'
   replaceSections(sample.sections)
   preview()
 }
 all('[data-upload]').forEach(input=>input.onchange=()=>upload(input,value=>{el(input.dataset.upload).value=value}))
 async function upload(input,done){
   if(!input.files.length)return
   const body=new FormData()
   body.append('image',input.files[0]);body.append('_csrf',el('_csrf').value)
   const err=q('[role=alert]')
   uploading++;err.textContent='Đang tải ảnh…'
   try{
     const r=await fetch('/admin/media',{method:'POST',body})
     const data=await r.json()
     if(!r.ok){err.textContent=data.message;return}
     done(data.message)
     err.textContent='';preview()
   }catch{err.textContent='Không tải được ảnh. Kiểm tra dung lượng và kết nối.'}
   finally{uploading--;input.value=''}
 }
 const inspect=q('#inspect')
 const frame=inspect.querySelector('iframe')
 const inspectBtn=q('#inspect-now')
 function size(button){
   frame.style.width=button.dataset.width
   all('[data-width]').forEach(b=>b.setAttribute('aria-pressed',String(button===b)))
 }
 all('[data-width]').forEach(b=>b.onclick=()=>size(b))
 inspectBtn.onclick=async()=>{
   if(uploading)return
   const error=q('[role=alert]')
   inspectBtn.disabled=true
   try{
     const r=await fetch(form.dataset.inspect,{method:'POST',body:new FormData(form)})
     if(!r.ok){error.textContent=(await r.json()).message;return}
     error.textContent=''
     frame.srcdoc=await r.text()
     size(q('[data-width]'))
     inspect.showModal()
   }catch{error.textContent='Không mở được bản xem thử. Hãy tải lại trang.'}
   finally{inspectBtn.disabled=false}
 }
 inspect.onclose=()=>frame.removeAttribute('srcdoc')
 let previousBrand=el('brand').value
 form.addEventListener('input',event=>{
   if(event.target.id==='block-search')return
   if(event.target===el('brand')){
     const next=el('brand').value.trim(), purpose=el('purpose')
     const prefix='Tôi đồng ý để '+previousBrand+' '
     if(next && purpose.value.startsWith(prefix)) purpose.value='Tôi đồng ý để '+next+' '+purpose.value.slice(prefix.length)
     if(next) previousBrand=next
   }
   preview()
 })
 form.addEventListener('submit',e=>{
   if(!e.submitter || uploading || (e.submitter?.value==='publish' && !confirm('Xuất bản nội dung này trên trang công khai?')) ||
     (e.submitter?.value==='restore' && !confirm('Tạo bản nháp từ phiên bản này và thay nháp hiện tại?'))) {
      e.preventDefault();e.stopImmediatePropagation()
   }
 },true)
 window.addEventListener('beforeunload',e=>{if(dirty){e.preventDefault();e.returnValue=''}})
 form.addEventListener('saved',()=>dirty=false)
 preview(false)
})()
