document.addEventListener('alpine:init', () => {
  Alpine.data('registration', () => ({
    feedback: '', busy: false, done: false,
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
        if (this.done) form.reset()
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
