"""Run with python tests/smoke.py. Only a temporary copy receives test data."""
import http.cookiejar, json, os, pathlib, re, shutil, socket, subprocess, tempfile, time
import urllib.error, urllib.request, urllib.parse
root = pathlib.Path(__file__).resolve().parents[1]
php = os.environ.get("PHP_BINARY") or shutil.which("php")
if not php:
    raise SystemExit("Set PHP_BINARY to the PHP executable")
if os.name == "nt" and php.lower().endswith((".cmd", ".bat")):
    php = subprocess.check_output([php, "-r", "echo PHP_BINARY;"], text=True).strip()
with tempfile.TemporaryDirectory(prefix="lp-check-") as folder:
    dest = pathlib.Path(folder)
    for part in ["public", "src", "resources", "vendor", "bin", "config"]:
        shutil.copytree(root / part, dest / part)
    subprocess.run([php, "bin/admin.php", "--email=Owner@example.org"], cwd=dest, check=True, stdout=subprocess.DEVNULL)
    password = (dest/"storage"/"first-login.txt").read_text().strip()
    with socket.socket() as s:
        s.bind(("127.0.0.1", 0))
        addr = "127.0.0.1:" + str(s.getsockname()[1])
    client = urllib.request.build_opener(urllib.request.ProxyHandler({}), urllib.request.HTTPCookieProcessor(http.cookiejar.CookieJar()))
    def req(path, data=None, code=200):
        try:
            response = client.open("http://"+addr+path, None if data is None else urllib.parse.urlencode(data).encode(), timeout=6)
        except urllib.error.HTTPError as e:
            response = e
        with response:
            body = response.read().decode()
            assert response.status == code, (path, response.status, body[:180])
            return body
    def token(page):
        return re.search(r'name="_csrf" value="([a-f0-9]+)"', page)[1]
    with (dest/"server.log").open("w") as log:
        proc = subprocess.Popen([php, "-S", addr, "-t", "public", "public/index.php"], cwd=dest, stdout=log, stderr=log)
        try:
            for i in range(60):
                try:
                    page = req("/")
                    break
                except urllib.error.URLError:
                    time.sleep(.1)
            else:
                raise RuntimeError("PHP startup failed")
            csrf = token(page)
            req('/admin/first-email',dict(_csrf=csrf,email="wrong@example.org",password=password),403)
            # Simulate an unused, password-only demo upgraded on localhost.
            (dest/'storage/admin.email').unlink()
            (dest/'storage/allow-first-email').touch()
            assert 'name="confirm_email"' in req('/admin/login')
            req('/admin/first-email',dict(_csrf=csrf,email="owner@example.org",confirm_email="owner@example.org",password="bad"),401)
            assert not (dest/'storage/admin.email').exists()
            req('/admin/first-email',dict(_csrf=csrf,email="owner@example.org",confirm_email="owner@example.org",password=password))
            assert not (dest/'storage/allow-first-email').exists()
            req('/admin/export',code=403)
            req('/admin/first-email',dict(_csrf=csrf,email="other@example.org",confirm_email="other@example.org",password=password),403)
            req("/app.css")
            req("/alpine.js")
            req("/app.js")
            req("/storage/database.sqlite", code=404)
            req("/storage/first-login.txt", code=404)
            req("/admin/export", code=403)
            req("/admin/preview",code=403)
            req("/admin/1", {"_csrf":csrf, "status":"won"}, 403)
            req("/api/leads", {}, 403)
            lead = dict(_csrf=csrf, name="=1+1 <b>Lan</b>", phone="invalid", email="", consent="1", utm_source="demo", utm_campaign="tháng 6")
            req("/api/leads", lead, 422)
            lead["phone"]="0901234567"
            first=json.loads(req("/api/leads", lead, 201))
            assert first["ok"] and 'vietqr' not in first
            config=dest/'storage/vietqr.json'
            config.write_text('{"enabled":true,"bank":"invalid"}',encoding='utf8')
            assert 'vietqr' not in json.loads(req("/api/leads", lead, 200))
            config.write_text('{"enabled":true,"bank":"VCB","acc":"0012345678","amount":120000}',encoding='utf8')
            qr=json.loads(req("/api/leads", dict(lead,amount='123',acc='9999',bank='MB'), 200))['vietqr']
            params=urllib.parse.parse_qs(urllib.parse.urlsplit(qr['image']).query)
            assert params['bank']==['970436'] and params['acc']==['0012345678'] and params['amount']==['120000']
            assert 'des' not in params and lead["phone"] not in qr["image"]
            req('/storage/vietqr.json',code=404)
            config.unlink()
            assert 'type="email"' in req("/admin")
            owner="owner@example.org"
            assert owner not in req("/admin/login")
            for body in (dict(password=password),dict(email=owner),dict(email="bad",password=password),
                         dict(email="admin@example.com",password=password),dict(email=owner,password="incorrect")):
                assert "Email hoặc mật khẩu không đúng" in req("/admin/login", dict(_csrf=csrf,**body),401)
                req("/admin/export",code=403)
            assert (dest/"storage"/"first-login.txt").exists()
            inbox = req("/admin/login", dict(_csrf=csrf, email=owner.upper(), password=password))
            assert '0901234567' in inbox and "&lt;b&gt;" in inbox and "<b>Lan" not in inbox
            assert not (dest/"storage"/"first-login.txt").exists()
            csrf = token(inbox)
            assert "0901234567" not in req("/admin?q=missing")
            req("/admin/1", {"status":"won"}, 403)
            assert "Đã gọi" in req("/admin/1", dict(_csrf=csrf, status="won", note="Đã gọi"))
            assert "0901234567" not in req("/admin?status=new")
            csv = req("/admin/export?status=won")
            assert csv.count("0901234567")==1 and "'=1+1" in csv and "tháng 6" in csv
            # Exercises a second cohort across the UTC+7 day boundary.
            import sqlite3
            con=sqlite3.connect(dest/'storage/database.sqlite')
            for phone,status,ts in [('0988777666','won','2025-02-01 17:00:00'),('0988777666','new','2025-02-02 16:59:59'),('0988999999','contact','2025-02-02 17:00:00')]:
                con.execute("INSERT INTO leads(name,phone,email,message,utm_source,status,created_at) VALUES('Test',?,'','','ref',?,?)",(phone,status,ts))
            con.commit()
            con.close()
            scope='from=2025-02-02&to=2025-02-02&source=ref'
            report=req('/admin?tab=reports&'+scope)
            assert 'data-total="2"' in report and 'data-unique="1"' in report and 'data-rate="50"' in report
            assert req('/admin/export?'+scope).count('0988777666')==2
            assert '0988999999' not in req('/admin/export?'+scope)
            req('/admin?tab=reports&from=2025-02-30',code=422)
            req('/admin/2',dict(_csrf=csrf,status='won',note='abc',amount='1500000'))
            assert '1.500.000' in req('/admin?tab=reports&'+scope)
            req('/admin/2/trash',dict(_csrf=csrf))
            assert 'data-total="1"' in req('/admin?tab=reports&'+scope)
            assert '0988777666' in req('/admin?tab=trash')
            req('/admin/2/restore',dict(_csrf=csrf))
            assert 'data-total="2"' in req('/admin?tab=reports&'+scope)
            req('/admin/new',dict(_csrf=csrf,name='Mai',phone='0901234444',status='later',due='2026-04-05T14:30'))
            assert '0901234444' in req('/admin?tab=tasks')
            assert '0901234444' not in req('/admin/export?source=demo')
            assert 'data-views="1"' in req('/admin?tab=reports')
            assert 'Disallow: /' in req('/robots.txt')
            assert 'noindex' in req('/admin/preview')
            req('/admin/content',{},403)
            req('/admin/spend',dict(_csrf=csrf,source='ref',campaign='',day='2025-02-02',amount='500000'))
            assert '3,00×' in req('/admin?tab=reports&'+scope)
            assert 'storage/backups' in req('/admin?tab=operations')
            subprocess.run([php,'bin/maintenance.php','backup'],cwd=dest,check=True)
            saved=next((dest/'storage'/'backups').glob('*.sqlite'))
            subprocess.run([php,'bin/maintenance.php','restore-copy',str(saved)],cwd=dest,check=True)
            assert next((dest/'storage').glob('restored*.sqlite')).read_bytes()==saved.read_bytes()
            req('/admin/password',dict(_csrf=csrf,current='bad',password='x'*20,confirm='x'*20),422)
            req('/admin/password',dict(_csrf=csrf,current=password,password='x'*20,confirm='x'*20))
            csrf=token(req('/admin'))
            assert owner in req('/admin?tab=settings')
            req('/admin/email',dict(email='another@example.org',current='x'*20),403)
            req('/admin/email',dict(_csrf=csrf,email='wrong',current='x'*20),422)
            req('/admin/email',dict(_csrf=csrf,email='another@example.org',current='wrong'),422)
            changed=req('/admin/email',dict(_csrf=csrf,email='another@example.org',current='x'*20))
            assert 'another@example.org' in changed
            csrf=token(changed)
            login=req("/admin/logout", dict(_csrf=csrf))
            csrf=token(login)
            req('/admin/login',dict(_csrf=csrf,email=owner,password='x'*20),401)
            req('/admin/login',dict(_csrf=csrf,email='another@example.org',password=password),401)
            assert '0901234567' in req('/admin/login',dict(_csrf=csrf,email='another@example.org',password='x'*20))
            req('/admin/logout',dict(_csrf=token(req('/admin'))))
            req("/admin/export", code=403)
            print("PASS email + password, identity changes, metrics, UTC+7, trash/restore, follow-up, password, form, validation, duplicates, privacy, auth, CSRF, filters, notes, CSV, logout")
        except Exception:
            log.flush()
            print((dest/"server.log").read_text(errors="replace")[-1600:])
            raise
        finally:
            proc.terminate()
            proc.wait(timeout=10)
