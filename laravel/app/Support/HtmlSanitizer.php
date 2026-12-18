<?php

namespace App\Support;

use DOMDocument;
use DOMElement;
use DOMNode;
use DOMText;

/**
 * Sanitizador de HTML por allowlist, usado na descrição dos produtos.
 *
 * Mantém apenas a estrutura de texto formatado (títulos, negrito, listas, links...).
 * Tudo o que não estiver na allowlist é removido ou desembrulhado, e todos os
 * atributos são descartados, exceto o href de links http(s), mailto e tel.
 */
final class HtmlSanitizer
{
    /** Tags que permanecem no HTML final (já normalizadas). */
    private const ALLOWED = [
        'p', 'br', 'strong', 'em', 'u', 'h2', 'h3', 'h4', 'ul', 'ol', 'li',
        'blockquote', 'a', 'hr', 'code', 'pre',
    ];

    /** Tags trocadas por outra antes da verificação. */
    private const RENAME = [
        'b' => 'strong',
        'i' => 'em',
        'div' => 'p',
    ];

    /** Tags removidas junto com todo o conteúdo. */
    private const DROP = [
        'script', 'style', 'iframe', 'object', 'embed', 'form', 'input', 'svg', 'math', 'link', 'meta',
        'noscript', 'template', 'textarea', 'select', 'button', 'title', 'head', 'base',
        'frame', 'frameset', 'applet',
    ];

    /** Tags de bloco: um <div> que contém alguma delas é apenas desembrulhado. */
    private const BLOCK = ['p', 'ul', 'ol', 'li', 'h2', 'h3', 'h4', 'blockquote', 'pre', 'hr'];

    public static function clean(?string $html): string
    {
        if ($html === null || trim($html) === '') {
            return '';
        }

        $doc = new DOMDocument('1.0', 'UTF-8');
        $previous = libxml_use_internal_errors(true);
        $doc->loadHTML(
            '<?xml encoding="utf-8" ?><html><body>'.$html.'</body></html>',
            LIBXML_HTML_NOIMPLIED | LIBXML_HTML_NODEFDTD
        );
        libxml_clear_errors();
        libxml_use_internal_errors($previous);

        $body = $doc->getElementsByTagName('body')->item(0);
        if (! $body instanceof DOMElement) {
            return '';
        }

        self::walk($body);

        $out = '';
        foreach ($body->childNodes as $node) {
            $out .= $doc->saveHTML($node);
        }
        $out = trim($out);

        // Sem texto nenhum (só espaços, nbsp ou tags vazias) não há descrição.
        if (self::isBlankText($body->textContent)) {
            return '';
        }

        return $out;
    }

    private static function walk(DOMNode $parent): void
    {
        $children = [];
        foreach ($parent->childNodes as $child) {
            $children[] = $child;
        }

        foreach ($children as $child) {
            if ($child instanceof DOMText) {
                continue;
            }

            // Comentários, instruções de processamento etc.
            if (! $child instanceof DOMElement) {
                $parent->removeChild($child);

                continue;
            }

            $tag = strtolower($child->nodeName);

            if (in_array($tag, self::DROP, true)) {
                $parent->removeChild($child);

                continue;
            }

            self::walk($child);

            // <div> ou título que envolve blocos (ex.: lista) vira só o conteúdo, sem o contêiner.
            if (in_array($tag, ['div', 'h2', 'h3', 'h4'], true) && self::hasBlockChild($child)) {
                self::unwrap($child);

                continue;
            }

            $target = self::RENAME[$tag] ?? $tag;

            if (! in_array($target, self::ALLOWED, true)) {
                self::unwrap($child);

                continue;
            }

            if ($target !== $tag) {
                $child = self::replaceTag($child, $target);
            }

            self::sanitizeAttributes($child, $target);

            if ($target === 'p' && self::isBlankText($child->textContent)) {
                $parent->removeChild($child);
            }
        }
    }

    /** Remove o elemento mas mantém os filhos no lugar dele. */
    private static function unwrap(DOMElement $element): void
    {
        $parent = $element->parentNode;
        while ($element->firstChild !== null) {
            $parent->insertBefore($element->firstChild, $element);
        }
        $parent->removeChild($element);
    }

    /** Troca o nome da tag mantendo os filhos. */
    private static function replaceTag(DOMElement $element, string $tag): DOMElement
    {
        $new = $element->ownerDocument->createElement($tag);
        while ($element->firstChild !== null) {
            $new->appendChild($element->firstChild);
        }
        $element->parentNode->replaceChild($new, $element);

        return $new;
    }

    private static function sanitizeAttributes(DOMElement $element, string $tag): void
    {
        $href = $tag === 'a' ? self::safeHref($element->getAttribute('href')) : null;

        $names = [];
        foreach ($element->attributes as $attribute) {
            $names[] = $attribute->nodeName;
        }
        foreach ($names as $name) {
            $element->removeAttribute($name);
        }

        if ($tag !== 'a' || $href === null) {
            return;
        }

        $element->setAttribute('href', $href);

        if (preg_match('#^https?://#i', $href) === 1) {
            $element->setAttribute('target', '_blank');
            $element->setAttribute('rel', 'noopener noreferrer');
        }
    }

    /**
     * Aceita somente http(s), mailto e tel, sem espaços nem caracteres de controle.
     * Qualquer outra coisa (javascript:, data:, vbscript:, "JaVa\nScript:") é recusada.
     */
    private static function safeHref(string $href): ?string
    {
        $href = trim($href);

        if (preg_match('#^(?:https?://|mailto:|tel:)[^\x00-\x20\x7F]+$#i', $href) !== 1) {
            return null;
        }

        return $href;
    }

    private static function hasBlockChild(DOMElement $element): bool
    {
        foreach ($element->childNodes as $child) {
            if ($child instanceof DOMElement && in_array(strtolower($child->nodeName), self::BLOCK, true)) {
                return true;
            }
        }

        return false;
    }

    private static function isBlankText(string $text): bool
    {
        $text = strtr($text, ["\u{00A0}" => ' ', "\u{200B}" => '']);

        return trim($text, " \t\n\r\0\x0B") === '';
    }
}
