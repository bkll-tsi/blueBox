<?php

declare(strict_types=1);

namespace App\Support;

use DOMDocument;
use DOMElement;
use DOMNode;

/**
 * Sanitização do conteúdo rico dos comentários do negócio.
 *
 * O editor permite negrito, itálico, sublinhado, riscado, listas e links. O
 * HTML recebido é reduzido a uma whitelist antes de ser persistido ou exibido,
 * evitando scripts, eventos inline e URLs perigosas.
 */
final class CommentContent
{
    private const TAGS_PERMITIDAS = [
        'b', 'strong', 'i', 'em', 'u', 's', 'strike',
        'ul', 'ol', 'li', 'a', 'br', 'p', 'div',
    ];

    private const TAGS_REMOVIDAS = [
        'script', 'style', 'iframe', 'object', 'embed', 'img', 'svg', 'math',
        'form', 'input', 'button', 'select', 'option', 'textarea', 'video',
        'audio', 'source', 'link', 'meta',
    ];

    public static function sanitize(mixed $html): string
    {
        if (!is_string($html)) {
            return '';
        }

        $html = trim(str_replace("\0", '', $html));

        if ($html === '') {
            return '';
        }

        $doc = new DOMDocument('1.0', 'UTF-8');
        $previous = libxml_use_internal_errors(true);

        $doc->loadHTML(
            '<?xml encoding="UTF-8"><div id="bb-comment-root">' . $html . '</div>',
            LIBXML_HTML_NOIMPLIED | LIBXML_HTML_NODEFDTD
        );

        libxml_clear_errors();
        libxml_use_internal_errors($previous);

        $root = $doc->getElementById('bb-comment-root');
        $root ??= $doc->getElementsByTagName('div')->item(0);

        if (!$root instanceof DOMElement) {
            return '';
        }

        self::clean($root);

        $saida = '';
        foreach ($root->childNodes as $child) {
            $saida .= $doc->saveHTML($child) ?: '';
        }

        return trim($saida);
    }

    public static function plainText(string $html): string
    {
        $texto = preg_replace(
            '/<(br|\/p|\/div|\/li|\/ul|\/ol)[^>]*>/i',
            ' ',
            $html
        ) ?? $html;
        $texto = html_entity_decode(strip_tags($texto), ENT_QUOTES | ENT_HTML5, 'UTF-8');
        $texto = preg_replace('/\s+/u', ' ', $texto) ?? $texto;

        return trim($texto);
    }

    /**
     * IDs de usuários mencionados nos links do comentário.
     *
     * O editor grava `data-mencao-id` nos links de menção. O atributo só é
     * preservado quando contém um inteiro positivo, então a extração é segura
     * mesmo para conteúdo antigo ou manipulado.
     *
     * @return array<int, int>
     */
    public static function mentionedUserIds(string $html): array
    {
        if ($html === '' || preg_match_all('/data-mencao-id="(\d+)"/i', $html, $matches) < 1) {
            return [];
        }

        return array_values(array_unique(array_map('intval', $matches[1] ?? [])));
    }

    private static function clean(DOMNode $node): void
    {
        for ($i = $node->childNodes->length - 1; $i >= 0; $i--) {
            $child = $node->childNodes->item($i);

            if ($child === null) {
                continue;
            }

            if ($child instanceof \DOMComment) {
                $node->removeChild($child);
                continue;
            }

            if (!$child instanceof DOMElement) {
                continue;
            }

            $tag = mb_strtolower($child->tagName, 'UTF-8');

            if (in_array($tag, self::TAGS_REMOVIDAS, true)) {
                $node->removeChild($child);
                continue;
            }

            if (!in_array($tag, self::TAGS_PERMITIDAS, true)) {
                self::clean($child);

                while ($child->firstChild !== null) {
                    $node->insertBefore($child->firstChild, $child);
                }

                $node->removeChild($child);
                continue;
            }

            for ($j = $child->attributes->length - 1; $j >= 0; $j--) {
                $attribute = $child->attributes->item($j);

                if ($attribute === null) {
                    continue;
                }

                $attributeName = mb_strtolower($attribute->name, 'UTF-8');

                if ($tag === 'a' && $attributeName === 'href') {
                    $href = trim($attribute->value);

                    if (preg_match('#^(https?://|mailto:|/(?!/))#i', $href) !== 1) {
                        $child->removeAttribute('href');
                    }

                    continue;
                }

                if ($tag === 'a' && $attributeName === 'data-mencao-id') {
                    if (preg_match('/^[1-9]\d*$/', $attribute->value) !== 1) {
                        $child->removeAttribute($attribute->name);
                    }

                    continue;
                }

                $child->removeAttribute($attribute->name);
            }

            if ($tag === 'a' && $child->hasAttribute('href')) {
                $child->setAttribute('rel', 'noopener noreferrer');

                $href = $child->getAttribute('href');

                if (!str_starts_with($href, '/')) {
                    $child->setAttribute('target', '_blank');
                }
            }

            self::clean($child);
        }
    }
}
