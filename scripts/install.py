"""Install the Codex skill and its three pinned skill collections. Python 3.9+."""
import argparse
import hashlib
import io
from pathlib import Path
import shutil
import sys
from tempfile import TemporaryDirectory, mkdtemp
import time
from urllib.request import urlopen
from zipfile import ZipFile, BadZipFile

ROOT = Path(__file__).resolve().parents[1]
MAIN = 'landing-page-crm'
# Each checksum covers all sorted paths (without the archive prefix) and file bytes.
SOURCES = [
    ('nextlevelbuilder/ui-ux-pro-max-skill','c5bf3c9af7498dd38ffc0cf74b3c244208d42ea6',
     '713589f02f35eda1048e84e2b3e271bf3270a03bbf432baadbce69f1808ce47f',
     ['ui-ux-pro-max']),
    ('bmad-code-org/BMAD-METHOD','2047f07bc848a1f92fa28790237092cf3d260427',
     'e4e19259ca63ecabf18f54ab499166a2969cefcccf8c64f02c554c93dcb8a019',
     ('bmad bmad-advanced-elicitation bmad-brainstorming bmad-customize bmad-deep-recon '
      'bmad-distill bmad-facilitate bmad-forge-idea bmad-party-mode bmad-review bmad-shard-pro '
      'bmod-core-tools bmad-agent-analyst bmad-agent-architect bmad-agent-dev bmad-agent-pm '
      'bmad-agent-po bmad-agent-ux-designer bmad-build bmad-build-auto bmad-code-review '
      'bmad-project-context bmad-retrospective bmad-walkthrough bmod-method').split()),
    ('obra/superpowers','522986dabe61efd8bee711a6ffe30df679cf6195',
     '98d373e29390e9a5ed01a76817749cef16f652441e5403c074dc6e5299cabba0',
     ('brainstorming diagnosing-superpowers dispatching-parallel-agents executing-plans '
      'finishing-a-development-branch receiving-code-review requesting-code-review '
      'subagent-driven-development systematic-debugging test-driven-development using-git-worktrees '
      'using-superpowers verification-before-completion writing-plans writing-skills').split())
]
def download(repo, rev, expected, tmp):
    print('Tải', repo, rev[:10], flush=True)
    url = 'https://codeload.github.com/'+repo+'/zip/'+rev
    for attempt in range(3):
        try:
            with urlopen(url,timeout=60) as r:
                data = r.read(32*1024*1024)
            break
        except OSError:
            if attempt == 2:
                raise
            time.sleep(2)
    with ZipFile(io.BytesIO(data)) as z:
        digest = hashlib.sha256()
        for name in sorted(z.namelist()):
            if name.endswith('/'):
                continue
            key = name.split('/',1)[1]
            digest.update(key.encode()+b'\0'+hashlib.sha256(z.read(name)).digest())
        if digest.hexdigest()!=expected:
            raise ValueError('Nội dung không khớp phiên bản đã kiểm tra: '+repo)
        out=tmp/repo.split('/')[1]
        z.extractall(out)
        return next(out.iterdir())

def stage(repo,source,names,stage_dir):
    for name in names:
        dest=stage_dir/name
        if name=='ui-ux-pro-max':
            dest.mkdir()
            shutil.copy2(source/'.claude/skills/ui-ux-pro-max/SKILL.md',dest)
            for folder in ('data','scripts','templates'):
                shutil.copytree(source/'src/ui-ux-pro-max'/folder,dest/folder)
        else:
            paths=[source/'skills'/name] if repo=='obra/superpowers' else [source/'skills'/m/name for m in ['core-tools','method']]
            skill=next((p for p in paths if (p/'SKILL.md').is_file()),None)
            if not skill:
                raise ValueError('Thiếu '+name)
            shutil.copytree(skill,dest)
        shutil.copy2(source/'LICENSE',dest/'UPSTREAM-LICENSE')
        if not (dest/'SKILL.md').is_file():
            raise ValueError('Thiếu SKILL.md của '+name)

def install():
    parser=argparse.ArgumentParser(description=__doc__)
    parser.add_argument('--skills-dir',type=Path,default=Path.home()/'.agents/skills')
    parser.add_argument('--check',action='store_true',help='Check only, no download')
    parser.add_argument('--update-kit',action='store_true',help='Back up and replace only landing-page-crm')
    args=parser.parse_args()
    target=args.skills_dir.expanduser().resolve()
    def valid(name):
        p=target/name
        needed={'ui-ux-pro-max':['scripts/search.py','data/styles.csv'],'bmad':['scripts/knowledge.py'],
                MAIN:['scripts/create.php','assets/vendor.zip','scripts/install.py']}.get(name,[])
        return all((p/k).is_file() for k in ['SKILL.md']+needed)
    print('Thư mục skill:',target)
    wanted=[n for _,_,_,names in SOURCES for n in names]+[MAIN]
    missing=[n for n in wanted if not valid(n)]
    current=target/MAIN
    qr_files=['references/vietqr.md','assets/starter/src/VietQr.php','assets/starter/bin/vietqr.php',
              'assets/starter/config/vietqr-banks.json','assets/starter/config/vietqr.example.json',
              'assets/starter/resources/vietqr.twig']
    def current_kit():
        return all((current/f).is_file() for f in ['assets/starter/src/Brief.php']+qr_files)
    if args.check:
        if MAIN not in missing:
            check=current/'assets/vendor.sha256'
            if not check.is_file() or hashlib.sha256((current/'assets/vendor.zip').read_bytes()).hexdigest()!=check.read_text().strip():
                raise ValueError('Thư viện PHP bị hỏng. Kiểm tra bản cài.')
            if not current_kit():
                raise ValueError('Bản cài thiếu thành phần mới. Chạy bộ cài mới với --update-kit.')
        print('Thiếu: '+', '.join(missing) if missing else 'OK: đủ '+str(len(wanted))+' skill và thư mục mô-đun.')
        return int(bool(missing))
    for name in missing:
        if (target/name).exists() or (target/name).is_symlink():
            raise ValueError('Thư mục thiếu tệp, từ chối ghi đè: '+str(target/name))
    if not (ROOT/'assets/vendor.zip').is_file() or hashlib.sha256((ROOT/'assets/vendor.zip').read_bytes()).hexdigest()!=(ROOT/'assets/vendor.sha256').read_text().strip():
        raise ValueError('Gói thư viện PHP thiếu hoặc hỏng. Hãy giải nén lại toàn bộ.')
    upgrade=args.update_kit and MAIN not in missing
    if upgrade:
        if current.is_symlink() or current.resolve()!=current or current==ROOT or current in ROOT.parents:
            raise ValueError('Hãy chạy từ bản giải nén riêng và kiểm tra thư mục đích.')
        missing.append(MAIN)
    elif MAIN not in missing and not current_kit():
        print('Đang giữ bản cũ. Để nâng cấp, chạy lại bản giải nén mới với --update-kit.')
    target.mkdir(parents=True,exist_ok=True)
    with TemporaryDirectory(prefix='.lp-',dir=target) as temp:
        tmp=Path(temp)
        stage_dir=tmp/'ready'
        stage_dir.mkdir()
        for repo,rev,digest,names in SOURCES:
            subset=[n for n in names if n in missing]
            if not subset:
                print('Giữ bản đã có:',repo)
                continue
            source=download(repo,rev,digest,tmp)
            stage(repo,source,subset,stage_dir)
        if MAIN in missing:
            dest=stage_dir/MAIN
            dest.mkdir()
            for folder in ['agents','assets','scripts','references']:
                shutil.copytree(ROOT/folder,dest/folder,ignore=shutil.ignore_patterns('__pycache__','*.pyc'))
            shutil.copy2(ROOT/'SKILL.md',dest)
        for name in missing:
            if name==MAIN and upgrade:
                backup=Path(mkdtemp(prefix='lpcrm-backup-',dir=target.parent))/MAIN
                current.rename(backup)
                print('Bản cũ tại',backup)
                try:
                    (stage_dir/MAIN).rename(current)
                except OSError:
                    backup.rename(current)
                    raise
                continue
            if (target/name).exists():
                raise ValueError('Thư mục vừa được tạo bởi tiến trình khác: '+name)
            (stage_dir/name).rename(target/name)
    if not all(valid(name) for name in wanted):
        raise ValueError('Kiểm tra sau cài đặt thất bại. Chạy lại với --check.')
    print('Đã cài mới',len(missing),'· Giữ nguyên',len(wanted)-len(missing))
    if not shutil.which('uv'):
        print('Để chạy công cụ dự án BMAD, cần thêm uv. Mẫu PHP vẫn chạy độc lập.')
    print('Mở cuộc trò chuyện Codex mới và gọi $landing-page-crm.')
    return 0

if __name__=='__main__':
    if hasattr(sys.stdout,'reconfigure'):
        sys.stdout.reconfigure(encoding='utf-8')
    try:
        sys.exit(install())
    except (OSError,ValueError,BadZipFile) as exc:
        print('Cài đặt chưa hoàn tất.',exc)
        sys.exit(1)
