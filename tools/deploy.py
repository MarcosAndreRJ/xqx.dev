# Envia o site para /home2/xqxcom46/public_html (somente esta pasta). Pula arquivos iguais (mesmo tamanho).
import os, sys, stat, posixpath
sys.path.insert(0, os.path.dirname(os.path.abspath(__file__)))
from rsh import connect

LOCAL = r"K:\Trabalho\projetos\xqx"
REMOTE = "/home2/xqxcom46/public_html"
FILES = ["index.html", "contact.html", "produtos.html", "robots.txt", "sitemap.xml"]
DIRS = ["assets/css", "assets/img", "produtos", "Downloads"]

c = connect(); s = c.open_sftp()
assert s.normalize(REMOTE) == REMOTE

def mkd(p):
    try: s.stat(p)
    except IOError: s.mkdir(p, 0o755)

def put(rel):
    lp = os.path.join(LOCAL, rel.replace("/", os.sep)); rp = posixpath.join(REMOTE, rel)
    assert rp.startswith(REMOTE + "/")
    try:
        if s.stat(rp).st_size == os.path.getsize(lp) and rel.startswith("Downloads/"):
            print("igual:", rel, flush=True); return
    except IOError: pass
    tmp = rp + ".uploading"
    s.put(lp, tmp); s.chmod(tmp, 0o644)
    s.posix_rename(tmp, rp); print("enviado:", rel, flush=True)

for d in ["assets", "assets/css", "assets/img", "produtos", "Downloads"]:
    mkd(posixpath.join(REMOTE, d))
# Downloads primeiro (arquivos grandes), paginas por ultimo
for d in reversed(DIRS):
    for f in sorted(os.listdir(os.path.join(LOCAL, d))):
        if os.path.isfile(os.path.join(LOCAL, d, f)):
            put(d + "/" + f)
for f in FILES:
    put(f)
s.close(); c.close(); print("FIM")
