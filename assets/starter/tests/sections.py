"""Exercised by studio.py in a disposable project, never against a real site."""
from pathlib import Path
import json, sqlite3

def exercise_sections(a,visitor,url,root,save,responsive,shots,png):
    a.goto(url+'/admin?tab=studio')
    a.click('[data-pane=blocks]')
    assert a.locator('#library .library-grid button').count()==24
    catalog=json.loads(a.locator('#studio').get_attribute('data-catalog'))
    assert len(catalog)==20
    def add(key):
        a.click('#add-block')
        a.click('[data-kind="'+key+'"]')
        return a.locator('.block-card[data-type="'+key+'"]').last
    def state():
        return json.loads(a.locator('input[name=sections]').input_value())
    if shots:
        a.click('#add-block')
        a.screenshot(path=str(Path(shots)/'library.png'))
        a.keyboard.press('Escape')
    a.set_viewport_size(dict(width=320,height=850))
    a.click('#add-block')
    a.fill('#block-search','danh gia')
    assert a.locator('#library [data-kind]:visible').count()==1
    assert a.locator('#library').evaluate('e=>e.scrollWidth<=e.clientWidth')
    a.click('#library [data-close]')
    card=add('steps')
    assert a.evaluate('document.documentElement.scrollWidth')<=320
    card.locator('[data-field=name]').fill('Mở dự án')
    card.locator('[data-field=text]').fill('Chọn mẫu rồi lưu nháp.')
    card.get_by_text('Nhân bản',exact=True).click()
    assert len([b for b in state() if b['type']=='steps'])==2
    card.locator('.block-switch').click()
    assert state()[-1]['active'] is False
    card.get_by_text('Xóa khối',exact=True).click()
    assert state()[-1]['active']
    a.set_viewport_size(dict(width=1440,height=970))
    card.locator('button[aria-label^="Đưa lên"]').click()
    assert state()[-2]['type']=='steps'
    if card.locator('.block-toggle').get_attribute('aria-expanded')=='true':
        card.locator('.block-toggle').click()
    card.locator('.grip').drag_to(a.locator('.block-head').first)
    assert state()[0]['type']=='steps',state()[0]['type']
    if shots:a.screenshot(path=str(Path(shots)/'builder.png'))
    for key,(_,_,fields) in catalog.items():
        if key in [b['type'] for b in state()]:continue
        card=add(key)
        if key=='offer':
            card.get_by_text('+ Thêm mục',exact=True).click()
        if key=='gallery':
            with a.expect_response('**/admin/media') as response:
                card.locator('input[type=file]').set_input_files(dict(name='demo.png',mimeType='image/png',buffer=png))
            assert response.value.status==201
            a.wait_for_function("document.querySelector('[data-type=gallery] [data-field=image]').value.startsWith('/media/')")
            image=card.locator('[data-field=image]').input_value()
        for field in fields:
            if field=='image' and key!='before_after':continue
            value={'image':image if key=='before_after' else '', 'after':image if key=='before_after' else '',
                   'url':'https://example.org/demo','name':'Ví dụ '+key,'text':'Dữ liệu kiểm thử'}.get(field,'Ví dụ')
            card.locator('[data-field="'+field+'"]').fill(value)
        if key=='comparison':
            card.locator('[data-field=a]').fill('Gói thử')
            card.locator('[data-field=b]').fill('Gói mở rộng')
        if key=='expert':
            card.locator('[data-field=layout]').select_option('aside')
        card.locator('.block-toggle').click()
    assert len(state())==20
    a.click('[data-pane=form]')
    a.select_option('[name=form_position]','bottom')
    a.select_option('[name=contact_mode]','email')
    a.select_option('[name=show_message]','no')
    a.fill('[name=success]','Cảm ơn bạn đã đăng ký bản tin!')
    a.click('#inspect-now')
    a.locator('#inspect[open]').wait_for()
    a.click('[data-width="390px"]')
    frame=a.frame_locator('#inspect iframe')
    frame.locator('[data-section=before_after]').wait_for()
    assert frame.locator('[data-section]').count()==24
    assert frame.locator('#dang-ky button').is_disabled()
    a.keyboard.press('Escape')
    visitor.goto(url)
    assert not visitor.locator('[data-section=gallery]').count()
    save('[value=draft]')
    a.wait_for_selector('#studio')
    assert len(state())==20
    save('[value=publish]')
    visitor.goto(url+'/?utm_source=builder')
    types=visitor.locator('[data-section]').evaluate_all('nodes=>nodes.map(e=>e.dataset.section)')
    assert len(types)==24 and set(types)==set(catalog)|{'header','footer','form','hero'},types
    assert types[0]=='announcement' and types[-2]=='form'
    assert 'Gói thử' in visitor.locator('thead').inner_text()
    responsive(visitor,'all-sections')
    visitor.click('.enlarge')
    visitor.wait_for_selector('#lightbox[open]')
    visitor.keyboard.press('Escape')
    slider=visitor.locator('.reveal + input')
    slider.press('ArrowRight')
    assert visitor.locator('.reveal').evaluate("e=>e.style.getPropertyValue('--cut')")=='51%'
    assert not visitor.locator('#dang-ky [name=message]').count()
    response=visitor.request.post(url+'/api/leads',form=dict(name='Test',consent='1',phone='0901234567',
        _csrf=visitor.locator('#dang-ky [name=_csrf]').input_value()))
    assert response.status==422
    visitor.fill('[name=name]','Bạn đọc')
    visitor.fill('[name=email]','lead@example.org')
    visitor.check('[name=consent]')
    visitor.click('#dang-ky button')
    visitor.get_by_text('Cảm ơn bạn đã đăng ký bản tin!',exact=True).wait_for()
    db=sqlite3.connect(root/'storage/database.sqlite')
    assert db.execute("select phone,email from leads where utm_source='builder'").fetchone()==('','lead@example.org')
    db.close()
    print('PASS all 24 section types, reorder/clone/remove, media, sandbox preview, publishing, email-only lead')
