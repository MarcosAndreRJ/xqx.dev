# XQX Tech Solutions - site

Site estatico de https://xqx.com.br (slogan: "Tecnologia que vende").

- `index.html`, `produtos.html`, `contact.html`, `produtos/*.html`: paginas geradas por `tools/build_site.py`
- `assets/`: CSS e imagens (`assets/css/xqx.css`)
- `branding/`: logo, foto de perfil e modelo de post do Instagram (SVG e PNG)
- `Downloads/`: instaladores (NAO versionados; copiados de `Z:\K_dados\alcatraz\downloads\troca\Versions` por `tools/sync_downloads.py`)
- `tools/`: gerador do site, copia dos instaladores e publicacao via SFTP (`deploy.py`, usa as variaveis SSH_HOST, SSH_PORT, SSH_USER, SSH_KEY, SSH_PASSPHRASE)

Fluxo: `python tools/sync_downloads.py` -> `python tools/build_site.py` -> `python tools/deploy.py`
Servidor: HostGator, pasta `/home2/xqxcom46/public_html`. Atencao: ha outros sites na mesma conta; nunca publicar fora dessa pasta.
