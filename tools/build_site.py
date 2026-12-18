# -*- coding: utf-8 -*-
"""Gera o site XQX (index, produtos, contato e uma pagina por software)."""
import os, re, json, urllib.parse
from html import escape

ROOT = "K:/Trabalho/projetos/xqx"
SCR = os.path.dirname(os.path.abspath(__file__))
BASE = "https://xqx.com.br"
WA = "558179163315"
YEAR = "2026"

def wa(msg):
    return "https://wa.me/%s?text=%s" % (WA, urllib.parse.quote(msg, safe=""))

DL = json.load(open(os.path.join(SCR, "downloads.json"), encoding="utf-8"))

# slug, nome, cor, frase curta (baseada no nome; substituir pela descricao oficial)
P = [
 ("clipmanager", "ClipManager", "#1747d6", "Histórico da área de transferência: copie uma vez e reutilize sempre."),
 ("filesync", "FileSync", "#0e9f6e", "Sincronize arquivos e pastas com segurança."),
 ("installguardian", "InstallGuardian", "#7c3aed", "Mais controle sobre o que é instalado no seu computador."),
 ("mockdatastudio", "MockDataStudio", "#e0701a", "Gere dados de teste realistas para desenvolvimento."),
 ("networkingmonitor", "NetworkingMonitor", "#0891b2", "Acompanhe e monitore a sua rede."),
 ("nextsourcetree", "NextSourceTree", "#0f766e", "Navegue pelo seu código-fonte com mais clareza."),
 ("opencompare", "OpenCompare", "#c026d3", "Compare arquivos e pastas lado a lado."),
 ("openfiletreesize", "OpenFileTreeSize", "#2563eb", "Veja a árvore de pastas e o espaço que cada uma ocupa."),
 ("openprintmanager", "OpenPrintManager", "#475569", "Gerencie suas impressões com praticidade."),
 ("opentoolpartition", "OpenToolPartition", "#b45309", "Ferramenta para trabalhar com partições de disco."),
 ("photomanager", "PhotoManager", "#db2777", "Organize e gerencie a sua biblioteca de fotos."),
 ("printscrmanager", "PrintScrManager", "#059669", "Capturas de tela em sequência, organizadas."),
 ("projectatlas", "ProjectAtlas", "#4f46e5", "Organize e acompanhe seus projetos em um só lugar."),
 ("toolbar", "ToolBar", "#0369a1", "Uma barra de atalhos para abrir o que você mais usa."),
 ("transcritor", "Transcritor", "#9333ea", "Transforme áudio em texto."),
 ("videoimport", "VideoImport", "#dc2626", "Importe e organize os seus vídeos."),
]
INFO = {p[0]: p for p in P}

def size(b):
    return ("%.1f MB" % (b / 1048576.0)).replace(".", ",")

def ver(fn):
    m = re.search(r"-(\d+\.\d+(?:\.\d+)*)", fn)
    return m.group(1) if m else ""

def kind(fn):
    f = fn.lower()
    if f.endswith(".apk"): return ("Android (APK)", "Baixar para Android")
    if f.endswith(".deb"): return ("Linux (.deb)", "Baixar para Linux")
    return ("Windows 64 bits", "Baixar para Windows")

ICON = {
 "web": '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="9"/><path d="M3 12h18M12 3c3 3.2 3 14.8 0 18M12 3c-3 3.2-3 14.8 0 18"/></svg>',
 "code": '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M8 7l-5 5 5 5M16 7l5 5-5 5M14 4l-4 16"/></svg>',
 "phone": '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><rect x="6" y="2" width="12" height="20" rx="3"/><path d="M11 18h2"/></svg>',
 "server": '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="3" width="18" height="7" rx="2"/><rect x="3" y="14" width="18" height="7" rx="2"/><path d="M7 6.5h.01M7 17.5h.01"/></svg>',
 "dl": '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 3v12m0 0l-4-4m4 4l4-4M4 20h16"/></svg>',
 "wa": '<svg viewBox="0 0 24 24" fill="currentColor"><path d="M20.5 3.5A11 11 0 0 0 3.2 17.3L2 22l4.8-1.2A11 11 0 0 0 21 12a10.9 10.9 0 0 0-.5-8.5zM12 20.2a9 9 0 0 1-4.6-1.3l-.3-.2-2.8.7.8-2.7-.2-.3A9 9 0 1 1 12 20.2zm5-6.7c-.3-.1-1.6-.8-1.9-.9-.3-.1-.5-.1-.7.1l-.9 1.1c-.2.2-.3.2-.6.1a7.4 7.4 0 0 1-3.7-3.2c-.3-.5.3-.5.8-1.5.1-.2 0-.4 0-.5l-.9-2.1c-.2-.5-.4-.5-.6-.5h-.6a1.2 1.2 0 0 0-.9.4 3.6 3.6 0 0 0-1.1 2.7 6.2 6.2 0 0 0 1.3 3.3 14 14 0 0 0 5.4 4.8c2 .8 2.8.9 3.8.7a3.2 3.2 0 0 0 2.1-1.5 2.6 2.6 0 0 0 .2-1.5c-.1-.1-.3-.2-.6-.3z"/></svg>',
 "store": '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M4 9l1.5-5h13L20 9M4 9v11h16V9M4 9h16M9 20v-6h6v6"/></svg>',
 "wallet": '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="6" width="18" height="14" rx="3"/><path d="M3 10h18M16 15h2"/></svg>',
 "tools": '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M14.7 6.3a4 4 0 0 0-5.4 5.4L3 18l3 3 6.3-6.3a4 4 0 0 0 5.4-5.4l-2.6 2.6-2.4-.6-.6-2.4z"/></svg>',
}

NAV = [("Softwares", "produtos.html"), ("Serviços", "index.html#servicos"), ("Planos", "index.html#planos"), ("Dúvidas", "index.html#faq"), ("Contato", "contact.html")]

def head(title, desc, path, prefix, extra=""):
    url = BASE + "/" + path
    return ('<!doctype html>\n<html lang="pt-BR">\n<head>\n<meta charset="utf-8">\n'
        '<meta name="viewport" content="width=device-width, initial-scale=1">\n'
        '<title>%s</title>\n<meta name="description" content="%s">\n<link rel="canonical" href="%s">\n'
        '<meta name="theme-color" content="#1747d6">\n'
        '<meta property="og:type" content="website">\n<meta property="og:locale" content="pt_BR">\n'
        '<meta property="og:site_name" content="XQX Tech Solutions">\n'
        '<meta property="og:title" content="%s">\n<meta property="og:description" content="%s">\n<meta property="og:url" content="%s">\n'
        '<meta property="og:image" content="%s/assets/img/xqx-og.png">\n<meta name="twitter:card" content="summary_large_image">\n'
        '<link rel="icon" href="%sassets/img/favicon.png">\n<link rel="stylesheet" href="%sassets/css/xqx.css?v=2">\n%s</head>\n<body>\n') % (
        escape(title), escape(desc, quote=True), url, escape(title, quote=True), escape(desc, quote=True), url, BASE, prefix, prefix, extra)

def header(prefix):
    links = "".join('<a href="%s%s">%s</a>' % (prefix, h, t) for t, h in [(a, b) for b, a in [(x, y) for x, y in NAV]] ) if False else \
            "".join('<a href="%s%s">%s</a>' % (prefix, h, t) for t, h in NAV)
    return ('<header class="hdr"><div class="container">'
        '<a class="logo" href="%sindex.html" aria-label="XQX Tech Solutions"><img src="%sassets/img/logo.png" alt="XQX Tech Solutions" width="184" height="46"></a>'
        '<button class="burger" aria-label="Abrir menu" onclick="document.getElementById(\'nav\').classList.toggle(\'open\')"><span></span><span></span><span></span></button>'
        '<nav class="nav" id="nav">%s<a class="btn btn-wa" href="%s" target="_blank" rel="noopener">%s Fale no WhatsApp</a></nav>'
        '</div></header>\n') % (prefix, prefix, links, wa("Olá! Vim pelo site da XQX e gostaria de mais informações."), ICON["wa"])

def footer(prefix):
    soft = "".join('<li><a href="%sprodutos/%s.html">%s</a></li>' % (prefix, s, n) for s, n, *_ in P[:6])
    return ('<footer class="ftr"><div class="container"><div class="cols">'
        '<div><a class="logo" href="%sindex.html"><img src="%sassets/img/logo.png" alt="XQX Tech Solutions" style="background:#fff;padding:6px 12px;border-radius:10px"></a>'
        '<p><strong style="color:#fff">Tecnologia que vende.</strong><br>Sites, softwares e soluções digitais para o seu negócio crescer. Rio de Janeiro - RJ.</p></div>'
        '<div><h4>Softwares</h4><ul>%s<li><a href="%sprodutos.html">Ver todos</a></li></ul></div>'
        '<div><h4>Plataformas</h4><ul><li><a href="https://wamenu.com.br">WaMenu</a></li><li><a href="https://smartkonta.com.br">SmartKonta</a></li><li><a href="https://devhacks.xqx.com.br">DevHacks</a></li></ul></div>'
        '<div><h4>Fale conosco</h4><ul><li><a href="%s" target="_blank" rel="noopener">WhatsApp (81) 7916-3315</a></li><li><a href="%scontact.html">Página de contato</a></li><li>Rio de Janeiro - RJ</li></ul></div>'
        '</div><div class="copy"><span>© %s XQX Tech Solutions. Todos os direitos reservados.</span><span>Feito no Brasil</span></div></div></footer>\n'
        '<a class="wa-float" href="%s" target="_blank" rel="noopener" aria-label="Falar no WhatsApp">%s</a>\n</body>\n</html>\n') % (
        prefix, prefix, soft, prefix, wa("Olá! Vim pelo site da XQX e gostaria de mais informações."), prefix, YEAR,
        wa("Olá! Vim pelo site da XQX e gostaria de mais informações."), ICON["wa"])

def card_sw(slug, prefix=""):
    _, name, color, tip = INFO[slug]
    files = DL.get(slug)
    if files:
        main = files[0]
        plat = kind(main["file"])[0]
        tag = '<span class="tag ok">Disponível</span>'
        meta = "%s · v%s · %s" % (plat, ver(main["file"]), size(main["bytes"]))
        # o download passa pela pagina do produto (Laravel), que conta e controla o acesso
        acts = ('<a class="btn btn-primary" href="%sprodutos/%s.html">%s Baixar</a>'
                '<a class="btn btn-line" href="%sprodutos/%s.html">Detalhes</a>') % (
                prefix, slug, ICON["dl"], prefix, slug)
    else:
        tag = '<span class="tag soon">Em breve</span>'
        meta = "Download em breve"
        acts = ('<a class="btn btn-line" href="%sprodutos/%s.html">Detalhes</a>'
                '<a class="btn btn-wa" href="%s" target="_blank" rel="noopener">Avise-me</a>') % (
                prefix, slug, wa("Olá! Quero ser avisado quando o %s estiver disponível para download." % name))
    return ('<article class="sw"><div class="top"><div class="av" style="background:%s">%s</div>'
            '<div><h3>%s</h3><div class="meta">%s</div></div></div><p>%s</p><div style="margin-bottom:12px">%s</div>'
            '<div class="acts">%s</div></article>') % (color, name[0], name, meta, escape(tip), tag, acts)

def faq_items():
    return [
     ("Os softwares são seguros para instalar?", "Os instaladores são distribuídos diretamente por este site. Como ainda não possuem assinatura digital de editor, o Windows pode exibir o aviso do SmartScreen: clique em “Mais informações” e depois em “Executar assim mesmo”."),
     ("Quais sistemas são compatíveis?", "A maioria dos softwares é para Windows 64 bits. Alguns também têm versão para Android (APK) ou Linux (.deb) — a plataforma de cada download aparece na página do produto."),
     ("Vocês criam softwares ou sites sob medida?", "Sim. Desenvolvemos sites, sistemas, softwares desktop e aplicativos mobile conforme a necessidade do seu negócio. Envie uma mensagem no WhatsApp e receba um orçamento."),
     ("Como funciona o atendimento?", "Todo o atendimento é direto pelo WhatsApp, com resposta de uma pessoa da equipe. Você conta o que precisa e recebe uma proposta clara, sem burocracia."),
     ("Posso migrar o meu site para a XQX?", "Pode. A transferência de site está inclusa no setup da contratação dos planos de hospedagem."),
    ]

def page_index():
    out = head("XQX Tech Solutions | Tecnologia que vende",
        "Criamos sites, sistemas e aplicativos sob medida e oferecemos softwares prontos para baixar. Hospedagem, WaMenu, SmartKonta e DevHacks. Atendimento direto pelo WhatsApp.",
        "", "",
        '<script type="application/ld+json">{"@context":"https://schema.org","@type":"Organization","name":"XQX Tech Solutions","slogan":"Tecnologia que vende","url":"https://xqx.com.br","logo":"https://xqx.com.br/assets/img/logo.png","address":{"@type":"PostalAddress","addressLocality":"Rio de Janeiro","addressRegion":"RJ","addressCountry":"BR"},"contactPoint":{"@type":"ContactPoint","telephone":"+55-81-7916-3315","contactType":"sales","availableLanguage":"Portuguese"}}</script>\n')
    out += header("")
    avail = sum(1 for s, *_ in P if DL.get(s))
    out += ('<section class="hero"><div class="container"><div class="grid"><div>'
        '<span class="eyebrow">Tecnologia que vende</span>'
        '<h1>Sites e softwares que fazem o seu negócio <em>vender mais</em></h1>'
        '<p class="lead">Da ideia ao ar: criamos sites, sistemas e aplicativos profissionais e oferecemos softwares prontos para você baixar e usar hoje mesmo.</p>'
        '<div class="cta"><a class="btn btn-wa btn-lg" href="%s" target="_blank" rel="noopener">%s Pedir orçamento no WhatsApp</a>'
        '<a class="btn btn-ghost btn-lg" href="produtos.html">%s Baixar softwares</a></div>'
        '<ul class="ticks"><li>Atendimento direto, sem robô</li><li>Resposta rápida pelo WhatsApp</li><li>Orçamento sem compromisso</li></ul></div>'
        '<div class="mock" aria-hidden="true"><div class="bar"><i></i><i></i><i></i><b>xqx.com.br/produtos</b></div><div class="body">'
        '<div class="row"><div class="ic" style="background:#1747d6">C</div><div>ClipManager<small>Windows · v1.0.0</small></div><span class="go">Baixar</span></div>'
        '<div class="row"><div class="ic" style="background:#4f46e5">P</div><div>ProjectAtlas<small>Windows · v0.1.0</small></div><span class="go">Baixar</span></div>'
        '<div class="row"><div class="ic" style="background:#db2777">P</div><div>PhotoManager<small>Windows · v1.0.0</small></div><span class="go">Baixar</span></div>'
        '<div class="row"><div class="ic" style="background:#dc2626">V</div><div>VideoImport<small>Android · v1.02</small></div><span class="go">Baixar</span></div>'
        '</div></div></div></div></section>\n') % (wa("Olá! Gostaria de pedir um orçamento."), ICON["wa"], ICON["dl"])
    out += ('<section class="stats"><div class="container"><div class="box">'
        '<div class="it"><strong>%d</strong><span>softwares para baixar</span></div>'
        '<div class="it"><strong>3</strong><span>plataformas online próprias</span></div>'
        '<div class="it"><strong>3 sistemas</strong><span>Windows, Android e Linux</span></div>'
        '<div class="it"><strong>WhatsApp</strong><span>atendimento direto</span></div></div></div></section>\n') % avail
    out += ('<section class="sec" id="servicos"><div class="container"><div class="sec-head"><span class="eyebrow">O que fazemos</span>'
        '<h2>Soluções completas para colocar o seu negócio no digital</h2><p class="lead">Do primeiro contato à entrega, cuidamos de tudo para você focar no que importa: vender.</p></div><div class="cards">')
    svc = [("web", "Criação de sites", "Sites rápidos, responsivos e otimizados para aparecer no Google e converter visitas em clientes.", "Quero criar um site."),
           ("code", "Sistemas e softwares sob medida", "Automatize processos e ganhe tempo com sistemas feitos exatamente para a sua rotina.", "Quero um sistema ou software sob medida."),
           ("phone", "Aplicativos mobile", "Apps para Android que colocam o seu negócio no bolso do cliente.", "Quero desenvolver um aplicativo mobile."),
           ("server", "Hospedagem de sites", "Hospedagem web, VPS e servidor dedicado, com transferência do seu site inclusa.", "Tenho interesse em hospedagem.")]
    for ic, t, d, m in svc:
        out += ('<div class="card"><div class="ico">%s</div><h3>%s</h3><p>%s</p><a class="more" href="%s" target="_blank" rel="noopener">Solicitar orçamento →</a></div>') % (
            ICON[ic], t, d, escape(wa("Olá! " + m), quote=True))
    out += '</div></div></section>\n'
    out += ('<section class="sec alt" id="softwares"><div class="container"><div class="sec-head"><span class="eyebrow">Softwares</span>'
        '<h2>Ferramentas prontas para baixar</h2><p class="lead">Instaladores oficiais da XQX. Baixe, instale e comece a usar.</p></div><div class="soft">')
    for s, *_ in P:
        out += card_sw(s)
    out += '</div><p class="center" style="margin-top:34px"><a class="btn btn-primary" href="produtos.html">Ver todos os softwares</a></p></div></section>\n'
    out += ('<section class="sec"><div class="container"><div class="sec-head"><span class="eyebrow">Plataformas XQX</span>'
        '<h2>Produtos online prontos para usar</h2><p class="lead">Soluções que já estão no ar e podem ajudar o seu negócio agora.</p></div><div class="plat">'
        '<div class="card"><div class="ico">%s</div><h3>WaMenu</h3><p>Cardápio digital com pedidos direto no WhatsApp. Ideal para pizzarias, hamburguerias, pet shops e delivery em geral.</p><a class="more" href="https://wamenu.com.br">Conhecer o WaMenu →</a></div>'
        '<div class="card"><div class="ico">%s</div><h3>SmartKonta</h3><p>Controle financeiro: contas, cartões, faturas, metas, recorrências e previsões em um só lugar.</p><a class="more" href="https://smartkonta.com.br">Conhecer o SmartKonta →</a></div>'
        '<div class="card"><div class="ico">%s</div><h3>DevHacks</h3><p>Gestão de projetos pessoais e corporativos, com controle de tarefas e versionamento de banco de dados.</p><a class="more" href="https://devhacks.xqx.com.br">Conhecer o DevHacks →</a></div>'
        '</div></div></section>\n') % (ICON["store"], ICON["wallet"], ICON["tools"])
    out += ('<section class="sec alt"><div class="container"><div class="sec-head"><span class="eyebrow">Como funciona</span><h2>Simples, rápido e sem burocracia</h2></div><div class="steps">'
        '<div class="step"><h3>Você conta o que precisa</h3><p>Envie uma mensagem no WhatsApp explicando a sua ideia ou problema.</p></div>'
        '<div class="step"><h3>Você recebe uma proposta</h3><p>Prazo e valor claros, sem letras miúdas e sem compromisso.</p></div>'
        '<div class="step"><h3>Nós desenvolvemos</h3><p>Acompanhamento próximo durante todo o projeto, com ajustes até ficar certo.</p></div>'
        '<div class="step"><h3>Você começa a vender</h3><p>Entrega no ar, com suporte para o que você precisar depois.</p></div></div></div></section>\n')
    out += ('<section class="sec" id="planos"><div class="container"><div class="sec-head"><span class="eyebrow">Hospedagem</span>'
        '<h2>Planos de hospedagem</h2><p class="lead">Escolha o plano ideal e fale com a gente para contratar.</p></div><div class="plans">')
    plans = [("Básico", "R$ 9,99", "por mês", "O primeiro passo para começar a sua jornada digital.", False),
             ("Premium", "R$ 14,90", "por mês", "Recursos essenciais para quem está começando a sua jornada on-line.", True),
             ("Ultimate", "R$ 29,90", "por mês", "Serviço robusto para quem precisa impactar com performance.", False),
             ("Economy", "R$ 299,00", "por ano", "Plano Ultimate com pagamento anual e desconto de até 20%.", False)]
    for n, pr, per, d, hot in plans:
        out += '<div class="plan%s">%s<h3>%s</h3><div class="price">%s</div><div class="per">%s</div><p>%s</p><a class="btn %s btn-block" href="%s" target="_blank" rel="noopener">Contratar</a></div>' % (
            " hot" if hot else "", '<span class="badge">MAIS ESCOLHIDO</span>' if hot else "", n, pr, per, d,
            "btn-primary" if hot else "btn-line", escape(wa("Olá! Quero contratar o plano %s." % n), quote=True))
    out += '</div></div></section>\n<section class="sec alt" id="faq"><div class="container"><div class="sec-head"><span class="eyebrow">Dúvidas</span><h2>Perguntas frequentes</h2></div><div class="faq">'
    for q, a in faq_items():
        out += '<details><summary>%s</summary><p>%s</p></details>' % (escape(q), escape(a))
    out += '</div></div></section>\n'
    out += ('<section class="sec"><div class="container"><div class="cta-band"><h2>Vamos tirar a sua ideia do papel?</h2>'
        '<p>Conte o que você precisa e receba uma proposta personalizada. Atendimento direto pelo WhatsApp, sem compromisso.</p>'
        '<a class="btn btn-wa btn-lg" href="%s" target="_blank" rel="noopener">%s Falar agora no WhatsApp</a></div></div></section>\n') % (
        wa("Olá! Gostaria de conversar sobre um projeto."), ICON["wa"])
    out += footer("")
    return out

def page_list():
    out = head("Softwares para download | XQX Tech Solutions", "Baixe os softwares da XQX Tech Solutions para Windows, Android e Linux. Instaladores oficiais.", "produtos.html", "")
    out += header("")
    out += ('<section class="page-head"><div class="container"><div class="crumbs"><a href="index.html">Home</a> / Softwares</div>'
            '<h1>Softwares para download</h1><p>Instaladores oficiais da XQX Tech Solutions. Escolha, baixe e comece a usar.</p></div></section>\n'
            '<section class="sec"><div class="container"><div class="soft">')
    for s, *_ in P:
        out += card_sw(s)
    out += ('</div><div class="cta-band" style="margin-top:60px"><h2>Precisa de algo sob medida?</h2><p>Desenvolvemos o software ou sistema ideal para o seu negócio.</p>'
            '<a class="btn btn-wa btn-lg" href="%s" target="_blank" rel="noopener">%s Pedir orçamento</a></div></div></section>\n') % (
            wa("Olá! Gostaria de um orçamento de software sob medida."), ICON["wa"])
    return out + footer("")

def page_product(slug):
    _, name, color, tip = INFO[slug]
    files = DL.get(slug, [])
    out = head("%s - Download | XQX Tech Solutions" % name,
        "%s %s Baixe o instalador oficial da XQX Tech Solutions." % (name + ":", tip) if files else "%s: %s Download em breve." % (name, tip),
        "produtos/%s.html" % slug, "../")
    out += header("../")
    out += ('<section class="page-head"><div class="container"><div class="crumbs"><a href="../index.html">Home</a> / <a href="../produtos.html">Softwares</a> / %s</div>'
            '<div class="prod-ico" style="background:%s">%s</div><h1>%s</h1><p>%s</p></div></section>\n') % (name, color, name[0], name, escape(tip))
    if files:
        li = ""
        for f in files:
            plat, label = kind(f["file"])
            li += ('<a class="btn btn-primary btn-lg btn-block" href="../Downloads/%s" download>%s %s</a>'
                   '<ul style="margin-top:14px"><li><span>Plataforma</span>%s</li><li><span>Versão</span>%s</li><li><span>Tamanho</span>%s</li></ul>') % (
                   urllib.parse.quote(f["file"]), ICON["dl"], label, plat, ver(f["file"]), size(f["bytes"]))
        note = '<p class="note">O Windows pode exibir o aviso do SmartScreen, pois o instalador ainda não possui assinatura de editor. Clique em “Mais informações” e “Executar assim mesmo”.</p>' if any(not f["file"].lower().endswith((".apk", ".deb")) for f in files) else ""
        box = '<div class="panel dl"><h3>Download</h3>%s%s</div>' % (li, note)
    else:
        box = ('<div class="panel dl"><h3>Download</h3><p><span class="tag soon">Em breve</span></p><p>Este software ainda não está disponível para download. Deixe o seu contato e avisamos você assim que sair.</p>'
               '<a class="btn btn-wa btn-lg btn-block" href="%s" target="_blank" rel="noopener">%s Quero ser avisado</a></div>') % (
               escape(wa("Olá! Quero ser avisado quando o %s estiver disponível." % name), quote=True), ICON["wa"])
    out += ('<section class="sec"><div class="container"><div class="prod"><div>'
            '<div class="panel"><h2 style="font-size:1.5rem">Sobre o %s</h2>'
            '<!-- DESCRIÇÃO: substituir pelo texto oficial do produto -->'
            '<p class="lead">%s</p><p>Descrição completa em breve.</p>'
            '<p><a class="btn btn-wa" href="%s" target="_blank" rel="noopener">%s Tirar dúvidas no WhatsApp</a></p></div>'
            '<div class="panel" style="margin-top:22px"><h2 style="font-size:1.5rem">Telas do programa</h2>'
            '<!-- TELAS: substituir os quadros abaixo pelos prints -->'
            '<div class="shots"><div class="shot">Imagem em breve</div><div class="shot">Imagem em breve</div></div></div>'
            '</div><aside>%s</aside></div></div></section>\n') % (
            name, escape(tip), escape(wa("Olá! Tenho uma dúvida sobre o software %s." % name), quote=True), ICON["wa"], box)
    out += ('<section class="sec alt"><div class="container"><div class="sec-head"><h2>Outros softwares XQX</h2></div><div class="soft">')
    others = [s for s, *_ in P if s != slug and DL.get(s)][:4]
    for s in others:
        out += card_sw(s, "../")
    out += '</div></div></section>\n'
    return out + footer("../")

def page_contact():
    out = head("Contato | XQX Tech Solutions", "Fale com a XQX Tech Solutions pelo WhatsApp (81) 7916-3315. Rio de Janeiro - RJ.", "contact.html", "")
    out += header("")
    out += ('<section class="page-head"><div class="container"><div class="crumbs"><a href="index.html">Home</a> / Contato</div>'
            '<h1>Vamos conversar?</h1><p>Conte o que você precisa. Respondemos direto pelo WhatsApp.</p></div></section>\n'
            '<section class="sec"><div class="container"><div class="contact">'
            '<div class="panel"><h3>WhatsApp</h3><p class="lead" style="margin-bottom:18px">O jeito mais rápido de falar com a gente.</p>'
            '<a class="btn btn-wa btn-lg" href="%s" target="_blank" rel="noopener">%s (81) 7916-3315</a></div>'
            '<div class="panel"><h3>Onde estamos</h3><p>Rio de Janeiro - RJ<br>Atendimento em todo o Brasil, de forma remota.</p></div>'
            '</div></div></section>\n') % (wa("Olá! Vim pelo site da XQX e gostaria de mais informações."), ICON["wa"])
    return out + footer("")

def write(rel, text):
    p = os.path.join(ROOT, rel)
    os.makedirs(os.path.dirname(p), exist_ok=True)
    open(p, "w", encoding="utf-8", newline="\n").write(text)

def main():
    write("index.html", page_index())
    write("produtos.html", page_list())
    write("contact.html", page_contact())
    for s, *_ in P:
        write("produtos/%s.html" % s, page_product(s))
    urls = ["", "produtos.html", "contact.html"] + ["produtos/%s.html" % s for s, *_ in P]
    sm = '<?xml version="1.0" encoding="UTF-8"?>\n<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">\n' + "".join(
        "  <url>\n    <loc>%s/%s</loc>\n  </url>\n" % (BASE, u) for u in urls) + "</urlset>\n"
    write("sitemap.xml", sm)
    print("ok", len(urls), "paginas")

if __name__ == "__main__":
    main()
