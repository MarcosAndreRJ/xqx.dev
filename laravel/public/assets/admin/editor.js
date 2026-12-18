/*
 * Editor visual de texto formatado do admin (sem dependências).
 * Espelha a allowlist de App\Support\HtmlSanitizer: a limpeza do servidor é a que vale;
 * esta aqui só mantém a prévia e o colar coerentes com ela.
 */
(function () {
    'use strict';

    function set(list) {
        var map = Object.create(null);
        list.forEach(function (key) { map[key] = true; });
        return map;
    }

    var ALLOWED = set(['p', 'br', 'strong', 'em', 'u', 'h2', 'h3', 'h4', 'ul', 'ol', 'li', 'blockquote', 'a', 'hr', 'code', 'pre']);
    var RENAME = { b: 'strong', i: 'em', div: 'p' };
    var DROP = set(['script', 'style', 'iframe', 'object', 'embed', 'form', 'input', 'svg', 'math', 'link', 'meta',
        'noscript', 'template', 'textarea', 'select', 'button', 'title', 'head', 'base', 'frame', 'frameset', 'applet']);
    var BLOCK = set(['p', 'ul', 'ol', 'li', 'h2', 'h3', 'h4', 'blockquote', 'pre', 'hr']);
    var BLOCK_NAMES = set(['P', 'H2', 'H3', 'H4', 'BLOCKQUOTE', 'LI', 'PRE', 'DIV']);

    function isBlank(text) {
        return text.replace(/[\s ​]+/g, '') === '';
    }

    function unwrap(el) {
        var parent = el.parentNode;
        while (el.firstChild) {
            parent.insertBefore(el.firstChild, el);
        }
        parent.removeChild(el);
    }

    function replaceTag(el, tag) {
        var next = document.createElement(tag);
        while (el.firstChild) {
            next.appendChild(el.firstChild);
        }
        el.parentNode.replaceChild(next, el);
        return next;
    }

    function safeHref(href) {
        href = (href || '').trim();
        return /^(?:https?:\/\/|mailto:|tel:)[^\x00-\x20\x7f]+$/i.test(href) ? href : null;
    }

    function hasBlockChild(el) {
        for (var c = el.firstChild; c; c = c.nextSibling) {
            if (c.nodeType === 1 && BLOCK[c.nodeName.toLowerCase()]) {
                return true;
            }
        }
        return false;
    }

    function cleanChildren(parent) {
        Array.prototype.slice.call(parent.childNodes).forEach(function (child) {
            if (child.nodeType === 3) {
                return;
            }
            if (child.nodeType !== 1) {
                parent.removeChild(child);
                return;
            }

            var tag = child.nodeName.toLowerCase();
            if (DROP[tag]) {
                parent.removeChild(child);
                return;
            }

            cleanChildren(child);

            if ((tag === 'div' || tag === 'h2' || tag === 'h3' || tag === 'h4') && hasBlockChild(child)) {
                unwrap(child);
                return;
            }

            var target = RENAME[tag] || tag;
            if (!ALLOWED[target]) {
                unwrap(child);
                return;
            }
            if (target !== tag) {
                child = replaceTag(child, target);
            }

            var href = target === 'a' ? safeHref(child.getAttribute('href')) : null;
            Array.prototype.map.call(child.attributes, function (attr) { return attr.name; })
                .forEach(function (name) { child.removeAttribute(name); });

            if (href) {
                child.setAttribute('href', href);
                if (/^https?:\/\//i.test(href)) {
                    child.setAttribute('target', '_blank');
                    child.setAttribute('rel', 'noopener noreferrer');
                }
            }

            if (target === 'p' && isBlank(child.textContent)) {
                parent.removeChild(child);
            }
        });
    }

    function cleanHtml(html) {
        var doc = new DOMParser().parseFromString('<body>' + (html || '') + '</body>', 'text/html');
        cleanChildren(doc.body);
        return doc.body.innerHTML.trim();
    }

    function escapeHtml(text) {
        return text.replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;').replace(/'/g, '&#39;');
    }

    function textToHtml(text) {
        return text.replace(/\r\n?/g, '\n').split(/\n\s*\n/)
            .filter(function (p) { return p.trim() !== ''; })
            .map(function (p) { return '<p>' + escapeHtml(p).replace(/\n/g, '<br>') + '</p>'; })
            .join('');
    }

    function init(wrap) {
        var area = wrap.querySelector('[data-xe-area]');
        var source = wrap.querySelector('[data-xe-source]');
        var toolbar = wrap.querySelector('.xe-toolbar');
        var count = wrap.querySelector('[data-xe-count]');
        var sourceBtn = wrap.querySelector('[data-cmd="source"]');

        if (!area || !source || !toolbar || wrap.getAttribute('data-xe-ready') === '1') {
            return;
        }
        wrap.setAttribute('data-xe-ready', '1');

        function sync() {
            if (!wrap.classList.contains('is-code')) {
                source.value = area.innerHTML;
            }
            updateCount();
        }

        function updateCount() {
            var n = area.textContent.replace(/\s+/g, ' ').trim().length;
            count.textContent = n.toLocaleString('pt-BR') + (n === 1 ? ' caractere' : ' caracteres');
        }

        function exec(command, value) {
            area.focus();
            document.execCommand(command, false, value === undefined ? null : value);
            sync();
        }

        function currentBlock() {
            var sel = window.getSelection();
            if (!sel || !sel.rangeCount) {
                return '';
            }
            var node = sel.anchorNode;
            while (node && node !== area) {
                if (node.nodeType === 1 && BLOCK_NAMES[node.nodeName]) {
                    return node.nodeName.toLowerCase();
                }
                node = node.parentNode;
            }
            return '';
        }

        function block(tag) {
            exec('formatBlock', '<' + tag + '>');
        }

        function insertHtml(html) {
            area.focus();
            if (document.execCommand('insertHTML', false, html)) {
                sync();
                return;
            }
            var sel = window.getSelection();
            if (!sel || !sel.rangeCount) {
                return;
            }
            var range = sel.getRangeAt(0);
            range.deleteContents();
            var tpl = document.createElement('template');
            tpl.innerHTML = html;
            range.insertNode(tpl.content);
            sync();
        }

        function editLink() {
            var sel = window.getSelection();
            var saved = sel && sel.rangeCount ? sel.getRangeAt(0).cloneRange() : null;
            var anchor = null;
            if (sel && sel.anchorNode) {
                anchor = (sel.anchorNode.nodeType === 1 ? sel.anchorNode : sel.anchorNode.parentNode);
                anchor = anchor && anchor.closest ? anchor.closest('a') : null;
            }

            var url = window.prompt(
                'Endereço do link (http, https, mailto ou tel). Deixe vazio para remover o link:',
                anchor ? anchor.getAttribute('href') : 'https://'
            );

            area.focus();
            if (saved) {
                sel.removeAllRanges();
                sel.addRange(saved);
            }
            if (url === null) {
                return;
            }
            url = url.trim();
            if (url === '') {
                exec('unlink');
                return;
            }
            if (!/^(?:https?:\/\/|mailto:|tel:)[^\s]+$/i.test(url)) {
                window.alert('Endereço inválido. Use http://, https://, mailto: ou tel:.');
                return;
            }
            exec('createLink', url);
        }

        function toggleSource() {
            if (wrap.classList.contains('is-code')) {
                area.innerHTML = cleanHtml(source.value);
                wrap.classList.remove('is-code');
                sourceBtn.setAttribute('aria-pressed', 'false');
                area.focus();
            } else {
                source.value = area.innerHTML;
                wrap.classList.add('is-code');
                sourceBtn.setAttribute('aria-pressed', 'true');
                source.focus();
            }
            updateCount();
        }

        var COMMANDS = {
            bold: function () { exec('bold'); },
            italic: function () { exec('italic'); },
            underline: function () { exec('underline'); },
            h2: function () { block('h2'); },
            h3: function () { block('h3'); },
            p: function () { block('p'); },
            ul: function () { exec('insertUnorderedList'); },
            ol: function () { exec('insertOrderedList'); },
            quote: function () { block(currentBlock() === 'blockquote' ? 'p' : 'blockquote'); },
            link: editLink,
            clear: function () {
                exec('removeFormat');
                exec('unlink');
                if (['h2', 'h3', 'h4', 'blockquote', 'pre'].indexOf(currentBlock()) !== -1) {
                    block('p');
                }
            },
            undo: function () { exec('undo'); },
            redo: function () { exec('redo'); },
            source: toggleSource
        };

        var SHORTCUTS = { b: 'bold', i: 'italic', u: 'underline', k: 'link' };

        // Manter o foco e a seleção na área ao clicar na barra.
        toolbar.addEventListener('mousedown', function (e) {
            e.preventDefault();
        });

        toolbar.addEventListener('click', function (e) {
            var button = e.target.closest ? e.target.closest('button[data-cmd]') : null;
            if (!button || !toolbar.contains(button)) {
                return;
            }
            e.preventDefault();
            var run = COMMANDS[button.getAttribute('data-cmd')];
            if (run) {
                run();
            }
        });

        area.addEventListener('keydown', function (e) {
            if (!(e.ctrlKey || e.metaKey) || e.altKey) {
                return;
            }
            var name = SHORTCUTS[(e.key || '').toLowerCase()];
            if (name) {
                e.preventDefault();
                COMMANDS[name]();
            }
        });

        area.addEventListener('paste', function (e) {
            var data = e.clipboardData || window.clipboardData;
            e.preventDefault();
            if (!data) {
                return;
            }
            var html = data.getData('text/html');
            var content = html ? cleanHtml(html) : textToHtml(data.getData('text/plain'));
            if (content) {
                insertHtml(content);
            }
        });

        area.addEventListener('input', sync);
        area.addEventListener('blur', sync);

        if (wrap.closest('form')) {
            wrap.closest('form').addEventListener('submit', function () {
                if (!wrap.classList.contains('is-code')) {
                    source.value = area.innerHTML;
                }
            });
        }

        area.innerHTML = cleanHtml(source.value);
        wrap.classList.add('is-ready');
        updateCount();
    }

    function initAll() {
        Array.prototype.forEach.call(document.querySelectorAll('[data-xe]'), init);
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', initAll);
    } else {
        initAll();
    }
})();
