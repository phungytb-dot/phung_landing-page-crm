'use strict'
function buildSections(form,pane,preview,upload) {
  const q=selector=>form.querySelector(selector)
  const catalog=JSON.parse(form.dataset.catalog)
  const list=q('#block-order'), library=q('#library'), search=q('#block-search')
  const data=form.elements.namedItem('sections')
  let blocks=JSON.parse(data.value)
  const copy=value=>JSON.parse(JSON.stringify(value))
  function node(parent,tag,cls='',text=''){
    const e=document.createElement(tag)
    e.className=cls
    e.textContent=text
    parent.append(e)
    return e
  }
  function btn(parent,label,handler,cls='btn',title=label){
    const b=node(parent,'button',cls,label)
    b.type='button'
    b.title=title
    b.setAttribute('aria-label',title)
    b.onclick=handler
    return b
  }
  function sync(){
    data.value=JSON.stringify(blocks)
    q('#block-count').textContent=blocks.filter(b=>b.active).length+' / '+blocks.length+' khối đang bật'
  }
  function field(area,obj,key,label,choices=null){
    const link=['image','after','url'].includes(key)
    const wrapper=node(area,'label','',label)
    const e=node(wrapper,choices?'select':['text','body','result'].includes(key)?'textarea':'input')
    e.dataset.field=key
    if(choices) for(const [v,name] of Object.entries(choices)) e.add(new Option(name,v))
    else e.maxLength=link?500:({name:150,heading:150,body:900,button:55,a:80,b:80}[key]||600)
    if(link) e.placeholder='https://…'
    if(e.tagName==='TEXTAREA') e.rows=3
    e.value=obj[key]??(choices?Object.keys(choices)[0]:'')
    e.oninput=()=>{obj[key]=e.value;sync()}
    if(key==='image'||key==='after'){
      const file=node(area,'input')
      file.type='file'
      file.accept='image/jpeg,image/png,image/webp'
      file.setAttribute('aria-label','Tải '+label)
      file.onchange=()=>upload(file,value=>{
        obj[key]=value
        e.value=value
        sync()
      })
    }
    return e
  }
  function redraw(index,expand=true){
    render(expand?index:-1)
    preview()
    const card=list.children[index]
    if(card) {
      card.querySelector('.block-toggle').focus({preventScroll:true})
      card.scrollIntoView({block:'nearest'})
    }
  }
  function move(arr,from,to){
    arr.splice(to,0,arr.splice(from,1)[0])
  }
  function editor(area,block,index){
    const [name,,fields]=catalog[block.type]
    const group=node(area,'div','block-actions')
    btn(group,'Nhân bản',()=>{
      if(blocks.length>=40)return alert('Tối đa 40 khối.')
      blocks.splice(index+1,0,copy(block))
      redraw(index+1)
    })
    btn(group,'Xóa khối',()=>{
      if(confirm('Xóa khối '+name+' khỏi bản đang sửa?')){
        blocks.splice(index,1)
        redraw(Math.max(0,index-1),false)
      }
    },'btn danger')
    const heading=field(area,block,'heading','Tiêu đề khối')
    heading.addEventListener('input',()=>area.parentElement.querySelector('.block-caption').textContent=heading.value||name)
    field(area,block,'body','Mô tả')
    const style=node(area,'div','mail-pair')
    field(style,block,'layout','Bố cục',{grid:'Lưới',list:'Xếp dọc',aside:'Tiêu đề bên trái'})
    field(style,block,'tone','Nền',{plain:'Mặc định',tint:'Nhạt',ink:'Tối'})
    field(area,block,'button',block.type==='demo'?'Nút mở liên kết':'Nút về biểu mẫu (tùy chọn)')
    if(block.type==='comparison'){
      field(area,block,'a','Tiêu đề cột A')
      field(area,block,'b','Tiêu đề cột B')
    }
    if(!Object.keys(fields).length)return
    function updateItems(position){
      redraw(index)
      const rows=list.children[index].querySelectorAll('.block-item')
      rows[position]?.querySelector('input,textarea')?.focus()
    }
    block.items.forEach((row,j)=>{
      const box=node(area,'div','block-item')
      const head=node(box,'div','block-actions')
      node(head,'strong','','Mục '+(j+1))
      for(const d of [-1,1]) btn(head,d===-1?'↑':'↓',()=>{
        move(block.items,j,j+d)
        updateItems(j+d)
      },'sq',d===-1?'Nâng mục':'Hạ mục').disabled=!block.items[j+d]
      btn(head,'Bỏ',()=>{block.items.splice(j,1);updateItems(Math.max(0,j-1))},'btn danger')
      for(const [key,label] of Object.entries(fields)){
        const optional=(key==='image'&&!['gallery','before_after'].includes(block.type))||(block.type==='benefits'&&key==='text')
        field(box,row,key,label+(optional?' (tùy chọn)':''))
      }
    })
    btn(area,'+ Thêm mục',()=>{
      block.items.push({})
      updateItems(block.items.length-1)
    }).disabled=block.items.length>=12
  }
  function render(expanded=-1){
    list.replaceChildren()
    if(!blocks.length)node(list,'p','muted','Thêm khối từ thư viện để bắt đầu.')
    blocks.forEach((block,index)=>{
      const title=catalog[block.type][0]
      const card=node(list,'div','block-card')
      card.dataset.type=block.type
      const head=node(card,'div','block-head')
      const handle=node(head,'span','grip','⠿')
      handle.title='Kéo để sắp xếp'
      const toggle=btn(head,'',()=>{
        const open=area.hidden
        area.hidden=!open
        toggle.setAttribute('aria-expanded',String(open))
        if(open && !area.children.length)editor(area,block,index)
      },'block-toggle','Chỉnh '+title)
      node(toggle,'small','',String(index+1).padStart(2,'0')+' · '+title)
      node(toggle,'strong','block-caption',block.heading||title)
      const switcher=btn(head,'',()=>{
        block.active=!block.active
        state()
        sync()
        preview()
      },'block-switch','Hiển thị '+title)
      function state(){
        switcher.setAttribute('aria-pressed',String(block.active))
        switcher.textContent=block.active?'Bật':'Tắt'
      }
      state()
      for(const d of [-1,1])btn(head,d===-1?'↑':'↓',()=>{
        move(blocks,index,index+d)
        redraw(index+d,!area.hidden)
      },'sq',(d===-1?'Đưa lên ':'Đưa xuống ')+title).disabled=!blocks[index+d]
      const area=node(card,'div','block-editor')
      area.hidden=true
      toggle.setAttribute('aria-expanded','false')
      if(expanded===index)toggle.click()
    })
    sync()
  }
  if(window.Sortable) Sortable.create(list,{
    handle:'.grip',draggable:'.block-card',animation:120,ghostClass:'dragging',
    onEnd:({oldIndex,newIndex})=>{
      if(oldIndex===newIndex)return
      move(blocks,oldIndex,newIndex)
      redraw(newIndex,false)
    }
  })
  const normalize=s=>s.toLowerCase().normalize('NFD').replace(/[\u0300-\u036f]/g,'').replace(/đ/g,'d')
  search.oninput=()=>{
    let found=0
    for(const b of library.querySelectorAll('.library-grid button')){
      b.hidden=!normalize(b.textContent).includes(normalize(search.value.trim()))
      if(!b.hidden)found++
    }
    q('#no-match').hidden=found>0
  }
  search.onkeydown=e=>{if(e.key==='Enter')e.preventDefault()}
  q('#add-block').onclick=q('#add-bottom').onclick=()=>{
    search.value=''
    search.oninput()
    library.showModal()
    search.focus()
  }
  form.querySelectorAll('[data-jump]').forEach(b=>b.onclick=()=>{
    library.close()
    pane(b.dataset.jump)
    q('[data-pane="'+b.dataset.jump+'"]').focus()
  })
  library.querySelectorAll('[data-kind]').forEach(b=>b.onclick=()=>{
    if(blocks.length>=40)return alert('Tối đa 40 khối.')
    const type=b.dataset.kind
    const [name,,fields]=catalog[type]
    const index=type==='announcement'?0:blocks.length
    blocks.splice(index,0,{type,heading:name,body:'',active:true,layout:'grid',
      tone:['final','offer','stats'].includes(type)?'ink':type==='announcement'?'tint':'plain',
      items:Object.keys(fields).length&&type!=='offer'?[{}]:[]})
    library.close()
    redraw(index)
  })
  render()
  return sections=>{blocks=copy(sections);render()}
}
