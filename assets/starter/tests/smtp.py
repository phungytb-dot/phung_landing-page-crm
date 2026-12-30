"""End-to-end SMTP test. Python 3.9+, cryptography >= 41. No Internet or real mailbox."""
import base64,datetime,email,email.policy,ipaddress,socketserver,ssl,threading
from cryptography import x509
from cryptography.hazmat.primitives import hashes, serialization
from cryptography.hazmat.primitives.asymmetric import rsa
from cryptography.x509.oid import NameOID

def server_context(folder):
    private=rsa.generate_private_key(public_exponent=65537,key_size=2048)
    subject=x509.Name([x509.NameAttribute(NameOID.COMMON_NAME,"127.0.0.1")])
    now=datetime.datetime.now(datetime.timezone.utc)
    cert=(x509.CertificateBuilder().subject_name(subject).issuer_name(subject).public_key(private.public_key())
          .serial_number(x509.random_serial_number()).not_valid_before(now-datetime.timedelta(hours=1))
          .not_valid_after(now+datetime.timedelta(days=1))
          .add_extension(x509.SubjectAlternativeName([x509.IPAddress(ipaddress.ip_address("127.0.0.1"))]),False)
          .add_extension(x509.BasicConstraints(ca=True,path_length=None),True).sign(private,hashes.SHA256()))
    (folder/"cert.pem").write_bytes(cert.public_bytes(serialization.Encoding.PEM))
    (folder/"key.pem").write_bytes(private.private_bytes(serialization.Encoding.PEM,serialization.PrivateFormat.PKCS8,serialization.NoEncryption()))
    ctx=ssl.SSLContext(ssl.PROTOCOL_TLS_SERVER)
    ctx.load_cert_chain(folder/"cert.pem",folder/"key.pem")
    return ctx

class LocalServer(socketserver.StreamRequestHandler):
    def handle(self):
        def secure():
            self.connection=ctx.wrap_socket(self.connection,server_side=True)
            self.rfile=self.connection.makefile("rb")
        def send(line):
            self.connection.sendall(line+b"\r\n")
        tls=mode=="smtps"
        if tls: secure()
        send(b"220 localhost SMTP")
        while True:
            line=self.rfile.readline()
            if not line: break
            cmd=line.strip().split(b' ')[0].upper()
            if cmd==b'EHLO':
                send(b'250-localhost')
                send(b'250 AUTH LOGIN' if tls else b'250 STARTTLS')
            elif cmd==b'STARTTLS':
                send(b'220 OK')
                secure()
                tls=True
            elif cmd==b'AUTH':
                assert tls
                send(b'334 VXNlcm5hbWU6')
                user=base64.b64decode(self.rfile.readline())
                send(b'334 UGFzc3dvcmQ6')
                key=base64.b64decode(self.rfile.readline())
                send(b'235 OK' if user==b'sender@example.org' and key==secret.encode() else b'535 denied')
            elif cmd==b'DATA':
                send(b'354 Start')
                body=b''
                while True:
                    line=self.rfile.readline()
                    if not line or line==b'.\r\n':break
                    body+=line
                messages.append(email.message_from_bytes(body,policy=email.policy.default))
                send(b'250 accepted')
            elif cmd==b'QUIT':
                send(b'221 Bye')
                break
            else:send(b'250 OK')

if __name__=="__main__":
    import http.cookiejar,json,os,pathlib,re,shutil,socket,subprocess,tempfile,time,urllib.error,urllib.request,urllib.parse
    root=pathlib.Path(__file__).resolve().parents[1]
    php=os.environ.get('PHP_BINARY') or shutil.which('php')
    if os.name=='nt' and php.lower().endswith(('.cmd','.bat')):
        php=subprocess.check_output([php,'-r','echo PHP_BINARY;'],text=True).strip()
    secret=os.urandom(18).hex()
    messages=[]
    with tempfile.TemporaryDirectory() as tmp, socketserver.TCPServer(('127.0.0.1',0),LocalServer) as smtp:
        dest=pathlib.Path(tmp)
        ctx=server_context(dest)
        threading.Thread(target=smtp.serve_forever,daemon=True).start()
        for folder in ['src','bin','config','public','vendor','resources']:
            shutil.copytree(root/folder,dest/folder)
        subprocess.run([php,'bin/admin.php'],cwd=dest,check=True)
        with socket.socket() as s:
            s.bind(('127.0.0.1',0))
            addr='127.0.0.1:'+str(s.getsockname()[1])
        client=urllib.request.build_opener(urllib.request.ProxyHandler({}),urllib.request.HTTPCookieProcessor(http.cookiejar.CookieJar()))
        def call(path,data=None,code=200):
            try:
                res=client.open('http://'+addr+path,None if data is None else urllib.parse.urlencode(data).encode(),timeout=12)
            except urllib.error.HTTPError as exc:res=exc
            with res:
                text=res.read().decode()
                assert res.status==code,(path,res.status,code)
                assert secret not in text
                return text
        def token(page):return re.search('name="_csrf" value="([a-f0-9]+)"',page)[1]
        with (dest/'php.log').open('w') as log:
            proc=subprocess.Popen([php,'-d','openssl.cafile='+str(dest/'cert.pem'),'-S',addr,'-t','public','public/index.php'],cwd=dest,stderr=log)
            try:
                for _ in range(70):
                    try:csrf=token(call('/admin/login'));break
                    except urllib.error.URLError:time.sleep(.1)
                call('/admin/smtp',{'_csrf':csrf},403)
                csrf=token(call('/admin/login',dict(_csrf=csrf,email='admin@example.com',password=(dest/'storage/first-login.txt').read_text().strip())))
                call('/admin/smtp/test',{},403)
                config=dict(_csrf=csrf,host='127.0.0.1',port=smtp.server_address[1],username='sender@example.org',sender='sender@example.org',
                            recipient='owner@example.org',sender_name='Xưởng Số',secret=secret,enabled='1')
                call('/admin/smtp',dict(config,mode='none'),422)
                for mode in ['smtps','starttls']:
                    assert 'owner@example.org' in call('/admin/smtp',dict(config,mode=mode))
                    call('/admin/smtp/test',dict(_csrf=csrf))
                    assert messages[-1]['To']=='owner@example.org'
                call('/admin/smtp',dict(config,mode=mode,secret='',host='other.example.org'),422)
                call('/admin/smtp',dict(config,mode=mode,secret=''))
                lead=dict(_csrf=csrf,name='An',phone='0900000000',consent='1')
                call('/api/leads',lead,201)
                call('/api/leads',lead,200)
                assert len(messages)==3 and '#1' in messages[-1].get_content()
                call('/admin/smtp',dict(config,mode=mode,secret='wrong'))
                call('/admin/smtp/test',dict(_csrf=csrf),502)
                call('/api/leads',dict(lead,phone='0900000001'),201)
                assert '0900000001' in call('/admin?tab=leads')
                import sqlite3
                db=sqlite3.connect(dest/'storage/database.sqlite')
                assert db.execute('SELECT COUNT(*) FROM retries').fetchone()[0]==1
                db.execute("UPDATE retries SET next_at=datetime('now','-1 minute')")
                db.commit()
                call('/admin/smtp',dict(config,mode=mode))
                subprocess.run([php,'-d','openssl.cafile='+str(dest/'cert.pem'),'bin/maintenance.php','retry-mail'],cwd=dest,check=True)
                assert db.execute('SELECT COUNT(*) FROM retries').fetchone()[0]==0
                db.close()
                call('/admin/smtp',dict(config,mode=mode,enabled='0'))
                call('/api/leads',dict(lead,phone='0900000002'),201)
                assert len(messages)==4
                assert secret.encode() not in (dest/'storage/database.sqlite').read_bytes()
                print('PASS SMTPS, STARTTLS, auth, admin test, CSRF, duplicate, failure isolation, disabled, secret handling')
            finally:
                proc.terminate()
                proc.wait()
                smtp.shutdown()
            assert secret not in (dest/'php.log').read_text(errors='replace')
