# -*- coding: utf-8 -*-
"""Copia o instalador mais recente de cada produto (dentro da pasta do produto) para Downloads/."""
import os, re, shutil, json, glob

SRC = r"Z:\K_dados\alcatraz\downloads\troca\Versions"
DST = r"K:\Trabalho\projetos\xqx\Downloads"
# slug -> (pasta, padrao do instalador)
MAP = {
    "clipmanager": ("ClipManager", r"windows\ClipManager-Setup-*-win-x64.exe"),
    "filesync": ("FileSync", r"windows\FileSync-Setup-*-win-x64.exe"),
    "installguardian": ("InstallGuardian", r"windows\InstallGuardian-Setup-*-win-x64.exe"),
    "mockdatastudio": ("MockDataStudio", r"windows\MockDataStudio-Setup-*-win-x64.exe"),
    "networkingmonitor": ("NetworkingMonitor", r"windows\NetworkingMonitor-Setup-*-win-x64.exe"),
    "nextsourcetree": ("NextSourceTree", r"windows\NextSourceTree-Setup-*-win-x64.exe"),
    "opencompare": ("OpenCompare", r"windows\OpenCompare-Setup-*-win-x64.exe"),
    "openfiletreesize": ("OpenFileTreeSize", r"0.1.3\windows\OpenFileTreeSize-Setup-*-win-x64.exe"),
    "openprintmanager": ("OpenPrintManager", r"windows\OpenPrintManager-Setup-*-win-x64.exe"),
    "opentoolpartition": ("OpenToolPartition", r"windows\OpenToolPartition-Setup-*-win-x64.exe"),
    "photomanager": ("PHOTOMANAGER", r"windows\PhotoManager-Setup-*-win-x64.exe"),
    "projectatlas": ("ProjectAtlas", r"windows\ProjectAtlas-Setup-*-win-x64.exe"),
    "toolbar": ("ToolBar", r"windows\ToolBar-Setup-*-win-x64.exe"),
    "videoimport": ("VideoImport", r"windows\VideoImport-Setup-*-win-x64.exe"),
}
EXTRA = {  # arquivos adicionais (slug -> lista de (pasta, glob))
    "videoimport": [("VideoImport", "VideoImport-Mobile-*.apk")],
    "openfiletreesize": [("OpenFileTreeSize", r"0.1.3\linux\*.deb")],
}
os.makedirs(DST, exist_ok=True)
out = {}
def pick(folder, pat):
    c = glob.glob(os.path.join(SRC, folder, pat))
    return max(c, key=os.path.getmtime) if c else None

for slug, (folder, pat) in MAP.items():
    files = []
    src = pick(folder, pat)
    if src is None:
        print("SEM INSTALADOR:", slug); continue
    lst = [src] + [p for f, g in EXTRA.get(slug, []) for p in [pick(f, g)] if p]
    for s in lst:
        name = os.path.basename(s)
        d = os.path.join(DST, name)
        if not (os.path.exists(d) and os.path.getsize(d) == os.path.getsize(s)):
            shutil.copy2(s, d); print("copiado:", name, flush=True)
        else:
            print("ok:", name, flush=True)
        files.append({"file": name, "bytes": os.path.getsize(d)})
    out[slug] = files
with open(os.path.join(os.path.dirname(__file__), "downloads.json"), "w", encoding="utf-8") as f:
    json.dump(out, f, indent=1)
# remove arquivos antigos em Downloads que nao estao mais no mapa
keep = {x["file"] for v in out.values() for x in v}
for n in os.listdir(DST):
    if n not in keep:
        print("REMOVER (obsoleto):", n)
print("FIM")
