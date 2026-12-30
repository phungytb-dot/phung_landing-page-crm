(()=>{
  const form=document.querySelector('#setup')
  const q=s=>form.querySelector(s),all=s=>Array.from(form.querySelectorAll(s))
  const examples=JSON.parse(form.dataset.samples),hints=JSON.parse(form.dataset.hints)
  const inputs=all('[data-answer]')
  const buttons=all('[data-screen]')
  const needed=all('[data-required]')
  const step=form.elements.namedItem('step')
  const error=q('#brief-warning')
  let dirty=false
  function go(i,scroll=true){
    step.value=i
    buttons.forEach((b,n)=>b.setAttribute('aria-pressed',String(n===i)))
    all('[data-screen-body]').forEach((p,n)=>p.hidden=n!==i)
    q('#guide-title').textContent=buttons[i].textContent
    q('#guide-index').textContent='BƯỚC '+(i+1)+' / '+buttons.length
    q('#prev-step').disabled=!i
    q('#next-step').hidden=i===buttons.length-1
    if(scroll) form.scrollIntoView({block:'start'})
  }
  function focus(key){
    const el=q('#ask-'+key)
    go(Number(el.closest('[data-screen-body]').dataset.screenBody))
    el.focus()
  }
  buttons.forEach((b,i)=>b.onclick=()=>go(i))
  needed.forEach(b=>b.onclick=()=>focus(b.dataset.required))
  q('#prev-step').onclick=()=>go(+step.value-1)
  q('#next-step').onclick=()=>go(+step.value+1)
  function refresh(change=true){
    const name=q('#ask-industry').value
    q('#sector-hint').textContent=hints[name]||'Chọn ngành để xem các thông tin cần xác nhận. Có thể chọn Khác và tự nhập.'
    q('#use-example').disabled=!examples[name]
    q('#sample-info').textContent=name && examples[name]?'Dữ liệu minh họa, cần sửa trước khi dùng.':''
    let count=0
    needed.forEach(b=>{
      const ok=!!q('#ask-'+b.dataset.required).value.trim()
      b.dataset.ok=String(ok)
      b.firstElementChild.textContent=ok?'✓':'○'
      if(ok)count++
    })
    q('#required-count').textContent=count+' / '+needed.length
    q('#completion').value=count
    q('#launch-count').textContent='Đã kiểm tra '+all('.check-line input:checked').length+' / '+all('.check-line input').length
    if(change){
      dirty=true
      error.textContent=''
      q('#save-note').textContent='Có thay đổi chưa lưu. Chọn Lưu phiếu để tiếp tục sau.'
    }
  }
  function load(data){
    if(!data || typeof data!=='object' || Array.isArray(data) || !Object.keys(data).length) throw Error()
    for(const [key,val] of Object.entries(data)){
      const e=inputs.find(i=>i.dataset.answer===key)
      if(!e || typeof val!=='string' || (e.tagName==='SELECT'?!Array.from(e.options).some(o=>o.value===val):val.length>e.maxLength))throw Error()
    }
    if(!confirm('Thay câu trả lời hiện tại và bỏ đánh dấu kiểm tra trên phiếu đang mở? Trang đã xuất bản và bản nháp vẫn giữ nguyên.'))return
    inputs.forEach(i=>i.value=data[i.dataset.answer]||'')
    all('.check-line input').forEach(e=>e.checked=false)
    go(0)
    refresh()
  }
  q('#use-example').onclick=()=>load(examples[q('#ask-industry').value])
  q('#ask-industry').onchange=()=>{
    if(q('#ask-industry').value==='Ebook'&&q('#ask-mode').value!=='both')q('#ask-mode').value='email'
    refresh()
  }
  form.addEventListener('input',e=>{if(e.target.type!=='file')refresh()})
  q('#export-brief').onclick=()=>{
    const data=Object.fromEntries(inputs.map(i=>[i.dataset.answer,i.value.trim()]))
    const a=document.createElement('a')
    a.href=URL.createObjectURL(new Blob([JSON.stringify(data,null,2)],{type:'application/json'}))
    a.download='landing-brief.json'
    a.click()
    setTimeout(()=>URL.revokeObjectURL(a.href),1000)
  }
  q('#import-brief').onclick=()=>q('#brief-file').click()
  q('#brief-file').onchange=async e=>{
    try{
      const file=e.target.files[0]
      if(!file||file.size>65536)throw Error()
      load(JSON.parse(await file.text()))
    }catch{error.textContent='Tệp không hợp lệ. Dùng JSON theo mẫu, tối đa 64 KB và không thêm trường lạ.'}
    e.target.value=''
  }
  form.addEventListener('submit',e=>{
    if(e.submitter?.value!=='generate')return
    const missing=needed.find(b=>b.dataset.ok==='false')
    if(missing){
      e.stopImmediatePropagation()
      e.preventDefault()
      focus(missing.dataset.required)
      error.textContent='Điền các mục còn thiếu có dấu * trước khi tạo nháp.'
    }else if(e.submitter.dataset.existing==='yes'){
      if(!confirm('Thay toàn bộ bản nháp hiện có bằng nội dung từ phiếu? Mọi chỉnh sửa riêng trong nháp sẽ mất.')){
        e.stopImmediatePropagation()
        e.preventDefault()
      }else form.elements.namedItem('replace').value='yes'
    }
  },true)
  window.addEventListener('beforeunload',e=>{if(dirty){e.preventDefault();e.returnValue=''}})
  form.addEventListener('saved',()=>dirty=false)
  go(+step.value,false)
  refresh(false)
})()
