@echo off
rem Publica o site XQX no servidor via WinSCP (sessao salva "Wamenu/wamenu": host xqx.com.br, usuario xqxcom46).
rem O WinSCP pedira a senha do FTP, se ela nao estiver salva. Nada e apagado no servidor.
rem AJUSTE a pasta remota abaixo se o site principal nao estiver em /public_html.
set REMOTE=/public_html
set SCRIPT=%TEMP%\publicar-xqx.txt
(
echo option batch abort
echo option confirm off
echo open "Wamenu/wamenu"
echo cd %REMOTE%
echo lcd "%~dp0"
echo put index.html contact.html produtos.html robots.txt sitemap.xml
echo synchronize remote -filemask="*.html" produtos produtos
echo synchronize remote assets assets
echo synchronize remote Downloads Downloads
echo ls
echo exit
) > "%SCRIPT%"
"C:\Program Files (x86)\WinSCP\WinSCP.com" /script="%SCRIPT%"
pause
