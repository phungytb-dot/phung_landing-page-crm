"""Run python tests/studio.py with Playwright and Chromium. No live data."""
from pathlib import Path
import os, socket, subprocess, tempfile, shutil, sqlite3, json
from playwright.sync_api import sync_playwright

src=Path(__file__).resolve().parents[1]
shots=os.environ.get('SCREENSHOTS')
php=os.environ.get('PHP_BINARY') or shutil.which('php')
if os.name=='nt' and php.lower().endswith(('.cmd','.bat')):
    php=subprocess.check_output([php,'-r','echo PHP_BINARY;'],text=True).strip()
with tempfile.TemporaryDirectory() as tmp, sync_playwright() as p:
    root=Path(tmp)
    for folder in ['src','public','config','bin','resources','vendor']:
        shutil.copytree(src/folder,root/folder)
    subprocess.run([php,'bin/admin.php'],cwd=root,check=True)
    with socket.socket() as sock:
        sock.bind(('127.0.0.1',0))
        addr='127.0.0.1:'+str(sock.getsockname()[1])
    url='http://'+addr
    with (root/'server.log').open('w') as log:
        server=subprocess.Popen([php,'-S',addr,'-t','public','public/index.php'],cwd=root,stderr=log)
        try:
            browser=p.chromium.launch()
            a=browser.new_context().new_page()
            visitor=browser.new_page()
            errors=[]
            for page in [a,visitor]:
                page.set_default_timeout(5500)
                page.on('pageerror',lambda e:errors.append(str(e)))
                page.on('dialog',lambda d:d.accept())
            def responsive(page,name):
                for width in [1440,1024,768,390,320]:
                    page.set_viewport_size(dict(width=width,height=970))
                    page.wait_for_timeout(80)
                    scroll=page.evaluate('document.documentElement.scrollWidth')
                    assert scroll<=width,(name,width,scroll)
                    if shots and width in (1440,390):
                        page.screenshot(path=str(Path(shots)/f'{name}-{width}.png'))
                page.set_viewport_size(dict(width=1440,height=960))
            a.goto(url+'/admin?tab=studio')
            a.fill('[name=email]','admin@example.com')
            password=(root/'storage/first-login.txt').read_text().strip()
            a.fill('[name=password]',password)
            a.locator('form button').click()
            a.wait_for_selector('#studio')
            assert a.locator('#preset option').count()==11
            responsive(a,'studio')
            for key in ['design','blocks','form','contact','seo','copy']:
                a.click('[data-pane='+key+']')
                a.set_viewport_size(dict(width=350,height=860))
                assert a.evaluate('document.documentElement.scrollWidth')<=350,key
                a.set_viewport_size(dict(width=1340,height=920))
            a.select_option('#preset','1')
            a.click('#use-preset')
            a.fill('#studio [name=brand]','Vườn An')
            a.click('[data-pane=seo]')
            a.fill('[name=domain]','https://example.org')
            a.fill('#studio [name=title]','Nơi ở mới </script><script>bad()</script>')
            a.click('[data-pane=design]')
            png=a.locator('.mock-brand').screenshot()
            with a.expect_response('**/admin/media') as upload:
                a.locator('[data-upload=logo]').set_input_files(dict(name='demo.png',mimeType='image/png',buffer=png))
            assert upload.value.status==201,upload.value.text()
            a.wait_for_function("document.querySelector('[name=logo]').value.startsWith('/media/')")
            def save(selector):
                with a.expect_response('**/admin/content') as res:
                    a.click(selector)
                assert res.value.ok,res.value.text()
                a.locator('.notice').wait_for()
                a.wait_for_load_state('load')
            save('[value=draft]')
            visitor.goto(url)
            assert 'Vườn An' not in visitor.title()
            preview=a.context.new_page()
            preview.goto(url+'/admin/preview')
            assert 'Vườn An' in preview.title()
            assert preview.locator('#dang-ky button').is_disabled()
            save('[value=publish]')
            visitor.goto(url+'/?utm_source=demo&utm_campaign=a')
            assert 'Vườn An' in visitor.title()
            assert visitor.locator('link[rel=canonical]').get_attribute('href')=='https://example.org/'
            assert json.loads(visitor.locator('script[type="application/ld+json"]').text_content())['name'].endswith('</script>')
            assert 'https://example.org/' in visitor.request.get(url+'/sitemap.xml').text()
            assert 'Disallow: /admin' in visitor.request.get(url+'/robots.txt').text()
            responsive(visitor,'site')
            visitor.locator('header a[href="#dang-ky"]').click()
            visitor.fill('[name=name]','Khách thử')
            visitor.fill('[name=phone]','0901234567')
            assert 'Vườn An' in visitor.locator('label:has([name=consent])').inner_text()
            visitor.check('[name=consent]')
            qrcfg=root/'storage/vietqr.json'
            qrcfg.write_text(json.dumps(dict(enabled=True,bank='VCB',acc='0012345678',amount=120000,des='TEST 123')),encoding='utf8')
            qr_requests=[]
            def mock_qr(route):
                qr_requests.append(route.request)
                route.fulfill(status=200,content_type='image/png',body=png)
            visitor.route('https://vietqr.app/**',mock_qr)
            visitor.locator('#dang-ky button').click()
            visitor.locator('#dang-ky [role=status]').wait_for()
            card=visitor.locator('.payment-qr')
            card.wait_for()
            assert '120.000 ₫' in card.inner_text() and not qr_requests
            card.get_by_role('button',name='Xem mã VietQR').click()
            card.locator('img').wait_for()
            assert len(qr_requests)==1 and 'referer' not in qr_requests[0].headers
            assert 'des=TEST%20123' in qr_requests[0].url and 'download=false' in qr_requests[0].url
            assert 'download=true' in card.locator('a').get_attribute('href')
            responsive(visitor,'vietqr')
            qrcfg.unlink()
            print('PASS optional VietQR on click, mocked provider, download link, 5 widths')
            db=sqlite3.connect(root/'storage/database.sqlite')
            assert db.execute("select starts,clicks,sent from funnel where source='demo'").fetchone()==(1,1,1)
            db.close()
            save('button[data-revision="1"]')
            save('[value=publish]')
            visitor.goto(url)
            assert 'Vườn An' not in visitor.title()
            for tab in ['reports','operations','home','smtp','settings','leads','tasks','trash']:
                a.goto(url+'/admin?tab='+tab)
                a.wait_for_selector('h1')
                responsive(a,tab)
            from sections import exercise_sections
            exercise_sections(a,visitor,url,root,save,responsive,shots,png)
            from setup_flow import exercise_setup
            exercise_setup(a,visitor,url,root,shots,responsive)
            a.goto(url+'/admin?tab=settings')
            secret=a.locator('#enrollment').text_content()
            def code(offset):
                script=r"require 'vendor/autoload.php';$g=new \PragmaRX\Google2FA\Google2FA();echo $g->oathTotp(trim(stream_get_contents(STDIN)),$g->getTimestamp()+"+str(offset)+");"
                return subprocess.check_output([php,'-r',script],cwd=root,input=secret,text=True).strip()
            form=a.locator('form[action="/admin/factor"]')
            form.locator('[name=current]').fill(password)
            used=code(-1)
            form.locator('[name=otp]').fill(used)
            form.locator('button').last.click()
            a.get_by_text('Đã bật xác thực hai bước',exact=True).wait_for()
            a.click('button[aria-label="Đăng xuất"]')
            def login(otp,status):
                a.fill('[name=email]','admin@example.com')
                a.fill('[name=password]',password)
                a.fill('[name=otp]',otp)
                with a.expect_response(lambda r:r.url.endswith('/admin/login') and r.request.method=='POST') as res:
                    a.locator('form button').click()
                assert res.value.status==status,res.value.status
                a.wait_for_load_state('load')
            login(used,401)
            login(code(0),303)
            a.wait_for_selector('button[aria-label="Đăng xuất"]')
            print('PASS 2FA enrollment, rejected code reuse, verified login')
            assert not errors,errors
            print('PASS browser: studio, WebP, draft, preview, publish, restore, SEO, events and 5 widths')
        except Exception:
            log.flush()
            print((root/'server.log').read_text(errors='replace')[-3600:],errors)
            if shots:a.screenshot(path=str(Path(shots)/'failure.png'))
            raise
        finally:
            server.terminate()
            server.wait()
            browser.close()
