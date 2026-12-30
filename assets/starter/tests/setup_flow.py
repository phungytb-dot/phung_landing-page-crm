"""Wizard regression tests, used only in studio.py's temporary project."""
import json
from pathlib import Path

def exercise_setup(a,visitor,url,root,shots,responsive):
    a.goto(url+'/admin?tab=setup')
    a.wait_for_selector('#setup')
    a.select_option('#ask-industry','Ebook')
    assert a.input_value('#ask-mode')=='email'
    a.click('#use-example')
    assert a.inner_text('#required-count')=='7 / 7'
    a.fill('#ask-brand','Nhà sách thử')
    a.locator('#ask-brand').blur()
    a.evaluate('window.scrollTo(0,0)')
    responsive(a,'setup')
    def submit(action):
        with a.expect_response('**/admin/brief') as response:
            a.locator('#setup [value="'+action+'"]').click()
        assert response.value.ok,response.value.text()
        a.locator('.notice').wait_for()
        a.wait_for_load_state('load')
    for step in range(1,6):
        a.click(f'[data-screen="{step}"]')
        a.set_viewport_size(dict(width=320,height=860))
        assert a.evaluate('document.documentElement.scrollWidth')<=320,step
        a.set_viewport_size(dict(width=1440,height=970))
    a.locator('.check-line input').first.check()
    a.click('[data-screen="4"]')
    a.fill('#ask-owner','PRIVATE-TEAM-ONLY')
    submit('save')
    assert a.input_value('#ask-owner')=='PRIVATE-TEAM-ONLY'
    assert a.locator('.check-line input').first.is_checked()
    with a.expect_download() as exported:
        a.click('#export-brief')
    path=root/'brief.json'
    exported.value.save_as(path)
    data=json.loads(path.read_text(encoding='utf8'))
    assert data['brand']=='Nhà sách thử' and 'checked' not in data
    a.set_input_files('#brief-file',dict(name='test.json',mimeType='application/json',buffer=b'{"smtp_password":"bad"}'))
    a.wait_for_selector('#brief-warning:not(:empty)')
    assert a.input_value('#ask-owner')=='PRIVATE-TEAM-ONLY'
    a.set_input_files('#brief-file',path)
    a.wait_for_selector('#ask-brand')
    assert not a.locator('.check-line input').first.is_checked()
    submit('generate')
    a.wait_for_selector('#studio')
    assert a.input_value('#studio [name=brand]')=='Nhà sách thử'
    assert a.input_value('#studio [name=contact_mode]')=='email'
    preview=a.context.new_page()
    preview.goto(url+'/admin/preview')
    assert 'Nhà sách thử' in preview.title()
    assert 'PRIVATE-TEAM-ONLY' not in preview.content()
    assert preview.locator('.answers details').count()==2
    preview.close()
    visitor.goto(url)
    assert 'Nhà sách thử' not in visitor.content() and 'PRIVATE-TEAM-ONLY' not in visitor.content()
    print('PASS six setup steps, private notes, save/resume, JSON transfer, draft isolation')
