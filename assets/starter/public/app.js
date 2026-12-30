document.addEventListener('alpine:init', () => {
  Alpine.data('registration', () => ({
    feedback: '', busy: false, done: false, vietqr: null,
    async send(event) {
      if (this.busy || this.done) return
      const form = event.target
      this.feedback = ''
      this.busy = true
      try {
        const data = new FormData(form)
        const params = new URLSearchParams(location.search)
        for (const key of ['utm_source','utm_medium','utm_campaign','utm_content']) {
          data.set(key, params.get(key) || '')
        }
        const response = await fetch(form.action, {method:'POST', body:data})
        const body = await response.json()
        this.done = response.ok && body.ok
        this.feedback = body.message
        if (this.done) {
          form.reset()
          this.vietqr = body.vietqr ?? null
        }
      } catch {
        this.feedback = 'Chưa xác nhận được đăng ký. Hãy kiểm tra kết nối và thử lại.'
      } finally { this.busy = false }
    }
  }))
})

const leadForm = document.querySelector('#dang-ky')
if(leadForm?.elements.page_id?.value){
  const record = event => {
    const payload = new URLSearchParams({event, page_id: leadForm.elements.page_id.value, _csrf: leadForm.elements._csrf.value})
    fetch('/api/event',{method:'POST',body:payload,keepalive:true}).catch(()=>{})
  }
  leadForm.addEventListener('input',()=>record('start'),{once:true})
  for(const link of document.querySelectorAll('a[href="#dang-ky"]')) link.addEventListener('click',()=>record('click'),{once:true})
}

const lightbox=document.getElementById('lightbox')
if(lightbox){
  document.querySelectorAll('.enlarge').forEach(trigger=>trigger.onclick=()=>{
    const thumb=trigger.querySelector('img')
    const large=lightbox.querySelector('img')
    large.src=thumb.src
    large.alt=thumb.alt
    lightbox.querySelector('p').textContent=thumb.alt
    lightbox.showModal()
  })
  lightbox.querySelector('button').onclick=()=>lightbox.close()
  lightbox.addEventListener('click',e=>{if(e.target===lightbox)lightbox.close()})
}
document.querySelectorAll('.reveal + input[type=range]').forEach(slider=>{
  slider.oninput=()=>slider.previousElementSibling.style.setProperty('--cut',slider.value+'%')
})
