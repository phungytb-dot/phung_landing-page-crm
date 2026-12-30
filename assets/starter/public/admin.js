'use strict';
document.addEventListener('click',e=>{
  const trigger=e.target.closest('[data-open]');
  if(trigger) document.getElementById(trigger.dataset.open).showModal();
  if(e.target.closest('[data-close]')) e.target.closest('dialog').close();
  if(e.target instanceof HTMLDialogElement) {
    const b=e.target.getBoundingClientRect();
    if(e.clientX<b.left || e.clientX>b.right || e.clientY<b.top || e.clientY>b.bottom) e.target.close();
  }
});
document.addEventListener('keydown',e=>{
  if((e.ctrlKey||e.metaKey) && e.key.toLowerCase()==='k' && !document.querySelector('dialog[open]') && document.querySelector('#quick')) {
    e.preventDefault();document.querySelector('#quick').focus();
  }
});
document.querySelectorAll('[data-trash]').forEach(form=>form.addEventListener('submit',e=>{
  if(!confirm('Chuyển đăng ký này vào thùng rác? Bạn có thể khôi phục sau.')) e.preventDefault();
}));
document.querySelectorAll('[data-save]').forEach(form=>form.addEventListener('submit',async e=>{
  e.preventDefault();
  const btn=e.submitter || form.querySelector('button[type=submit],button:not([type])');
  const alert=form.querySelector('[role=alert]');
  btn.disabled=true;
  try {
    const data=new FormData(form)
    if(btn.name) data.set(btn.name,btn.value)
    if(btn.dataset.revision) data.set('version',btn.dataset.revision)
    const response=await fetch(form.getAttribute('action'),{method:'POST',headers:{'X-Requested-With':'fetch'},body:data});
    if(response.redirected) { location.assign(response.url); return; }
    const body=await response.json();
    if (response.ok && body.ok) { form.dispatchEvent(new Event('saved'));location.assign(body.message); return; }
    alert.textContent=body.message;
  } catch { alert.textContent='Chưa xác nhận được thay đổi. Kiểm tra lại kết nối.'; }
  finally {btn.disabled=false;}
}));
const cards=document.querySelector('[data-series]');
if(cards) {
  const series=JSON.parse(cards.dataset.series);
  function path(values,w,h,offset=0) {
    const pts=values.map((v,i)=>[offset+i*w/Math.max(values.length-1,1),h-v*h]);
    if(pts.length===1) pts.push([w+offset,pts[0][1]]);
    return pts.map(([x,y],i)=>{
      if(!i) return 'M'+x+' '+y;
      const [px,py]=pts[i-1], dx=(x-px)*.36;
      return 'C'+(px+dx)+' '+py+' '+(x-dx)+' '+y+' '+x+' '+y;
    }).join(' ');
  }
  function draw(data,color,id,w,h,left,fill=true,width=2){
    const d=path(data,w,h,left);
    return '<defs><linearGradient id="'+id+'" x2="0" y2="1"><stop stop-color="'+color+'" stop-opacity=".18"/><stop offset="1" stop-color="'+color+'" stop-opacity="0"/></linearGradient></defs>'+
      (fill?'<path d="'+d+' L'+(w+left)+' '+h+' L'+left+' '+h+' Z" fill="url(#'+id+')"/>':'')+
      '<path d="'+d+'" fill="none" stroke="'+color+'" stroke-width="'+width+'" stroke-linejoin="round" stroke-linecap="round"/>';
  }
  document.querySelectorAll('.spark').forEach(el=>{
    const k=el.dataset.key;
    const arr=series.slice(-16).map(d=>d[k]??0);
    const max=Math.max(...arr,1);
    el.innerHTML=draw(arr.map(v=>v/max),'currentColor','sp-'+k,100,35,2);
    el.style.visibility=arr.some(Boolean)?'visible':'hidden';
  });
  const plot=document.querySelector('#plot'), mode=document.querySelector('#trendmode');
  const tip=document.querySelector('#tooltip');
  let cursor=0,points=[];
  function chart() {
    const key=mode.value, one=key==='views', w=Math.max(155,plot.clientWidth), h=plot.clientHeight-30;
    const values=series.map(d=>d[key]), peak=Math.max(4,...values);
    const unit=Math.pow(10,Math.floor(Math.log10(peak/4)));
    const step=Math.ceil(peak/4/unit)*unit, max=4*step;
    const left=peak>999?47:32, width=w-left-16;
    document.querySelector('#series-label').textContent=one?'Lượt xem':'Đăng ký';
    document.querySelector('#secondary').hidden=one;
    tip.hidden=true;
    let contents='';
    for(let i=0;i<=4;i++){
      const y=h*(4-i)/4;
      contents+='<text x="'+(left-10)+'" y="'+(y+4)+'" text-anchor="end">'+(step*i)+'</text><path d="M'+left+' '+y+' h'+width+'" stroke="#e4e8ef" stroke-dasharray="4 4"/>';
    }
    points=series.map((d,i)=>left+width*(series.length===1 ? .5 : i/(series.length-1)));
    const every=Math.max(1,Math.ceil((series.length-1)/Math.max(2,Math.floor(width/64))));
    series.forEach((d,i)=>{
      if(i===series.length-1 || (i%every===0 && (series.length-1-i)>=every*.66))
        contents+='<text x="'+points[i]+'" y="'+(h+23)+'" text-anchor="middle">'+d.day+'</text>';
    });
    contents+=draw(values.map(v=>v/max),'#4d55e8','fill-series',width,h,left,true,2.7);
    if(!one) contents+=draw(series.map(v=>v.won/max),'#0ca784','fill-won',width,h,left,false,2.4);
    contents+='<g id="marker" visibility="hidden"><path stroke="#7379b7" stroke-dasharray="3 3" d="M0 0v'+h+'"/><circle r="5" fill="#4d55e8" stroke="white" stroke-width="2"/></g>';
    plot.querySelector('svg')?.remove();
    plot.insertAdjacentHTML('afterbegin','<svg width="'+w+'" height="'+(h+30)+'" aria-hidden="true">'+contents+'</svg>');
    plot.dataset.scale=h/max;
  }
  function highlight(i){
    cursor=i;
    const x=points[i],d=series[i],m=document.querySelector('#marker');
    m.setAttribute('transform','translate('+x+' 0)');
    m.setAttribute('visibility','visible');
    m.querySelector('circle').setAttribute('cy',plot.clientHeight-30-d[mode.value]*Number(plot.dataset.scale));
    tip.textContent=d.day+'  ·  '+d.views+' lượt xem / '+d.total+' đăng ký / '+d.won+' đã chốt';
    tip.hidden=false;
    tip.style.left=Math.max(0,Math.min(plot.clientWidth-tip.offsetWidth,x-tip.offsetWidth/2))+'px';
  }
  function hide(){tip.hidden=true;document.querySelector('#marker')?.setAttribute('visibility','hidden');}
  plot.onpointermove=e=>{
    const x=e.clientX-plot.getBoundingClientRect().left;
    highlight(points.reduce((best,p,i)=>Math.abs(p-x)<Math.abs(points[best]-x)?i:best,0));
  };
  plot.onpointerleave=hide;
  plot.onblur=hide;
  plot.onkeydown=e=>{
    if(['ArrowLeft','ArrowRight'].includes(e.key)) {
      e.preventDefault();highlight(Math.min(series.length-1,Math.max(0,cursor+(e.key==='ArrowLeft'?-1:1))));
    }
  };
  mode.onchange=chart;
  new ResizeObserver(chart).observe(plot);
  chart();
}
