<?php

declare(strict_types=1);

namespace MagnaCms\Blog\Support;

use MagnaCms\Blog\Editor\LinkUrl;

/**
 * Renders one `buttons` block entry: an anchor whose look comes entirely from
 * validated style fields (hex colours, whitelisted sizes), never raw CSS.
 */
final class ButtonRenderer
{
    private const BUTTON_PAD = ['sm' => '0.35rem 0.75rem', 'md' => '0.55rem 1.1rem', 'lg' => '0.75rem 1.6rem'];

    private const BUTTON_FONT_SIZE = ['sm' => '0.85rem', 'md' => '0.95rem', 'lg' => '1.1rem'];

    /** @param array<string, mixed> $b */
    public function render(array $b): string
    {
        $type = in_array($b['type'] ?? '', ['filled', 'outline', 'ghost', 'link'], true) ? $b['type'] : 'filled';
        $color = $this->hex($b['color'] ?? '', '#6366f1');
        $text = $this->hex($b['textColor'] ?? '', '');
        $size = in_array($b['size'] ?? '', ['sm', 'md', 'lg'], true) ? $b['size'] : 'md';
        $radius = max(0, min(50, is_numeric($b['radius'] ?? null) ? (int) $b['radius'] : 8));

        $css = [
            'display:inline-flex', 'align-items:center', 'justify-content:center',
            'font-weight:600', 'text-decoration:none', 'line-height:1.2',
            'font-size:'.self::BUTTON_FONT_SIZE[$size],
            'border-radius:'.$radius.'px',
            'border:1.5px solid '.$color,
        ];
        if (($b['fullWidth'] ?? false)) {
            $css[] = 'width:100%';
        }
        $fontStack = is_string($b['font'] ?? null) && $b['font'] !== '' ? FontRegistry::stack($b['font']) : null;
        if ($fontStack !== null) {
            $css[] = 'font-family:'.$fontStack;
        }

        if ($type === 'filled') {
            $css[] = 'padding:'.self::BUTTON_PAD[$size];
            $css[] = 'background:'.$color;
            $css[] = 'color:'.($text !== '' ? $text : '#ffffff');
        } elseif ($type === 'outline') {
            $css[] = 'padding:'.self::BUTTON_PAD[$size];
            $css[] = 'background:transparent';
            $css[] = 'color:'.($text !== '' ? $text : $color);
        } elseif ($type === 'ghost') {
            $css[] = 'padding:'.self::BUTTON_PAD[$size];
            $css[] = 'background:transparent';
            $css[] = 'border-color:transparent';
            $css[] = 'color:'.($text !== '' ? $text : $color);
        } else { // link
            $css[] = 'background:transparent';
            $css[] = 'border:0';
            $css[] = 'text-decoration:underline';
            $css[] = 'color:'.($text !== '' ? $text : $color);
        }

        $rel = [];
        if (($b['newTab'] ?? false)) {
            $rel[] = 'noopener';
        }
        if (($b['nofollow'] ?? false)) {
            $rel[] = 'nofollow';
        }
        $attrs = ' href="'.$this->esc(LinkUrl::clean($b['url'] ?? '')).'"';
        if (($b['newTab'] ?? false)) {
            $attrs .= ' target="_blank"';
        }
        if ($rel !== []) {
            $attrs .= ' rel="'.implode(' ', $rel).'"';
        }

        return '<a'.$attrs.' style="'.$this->esc(implode(';', $css)).'">'.$this->esc($b['label'] ?? '').'</a>';
    }

    /** Hex-literal colour or the fallback (never raw CSS). */
    private function hex(mixed $value, string $default): string
    {
        return is_string($value) && preg_match('/^#[0-9a-fA-F]{3,8}$/', $value) === 1 ? $value : $default;
    }

    private function esc(mixed $value): string
    {
        return htmlspecialchars(is_string($value) ? $value : '', ENT_QUOTES | ENT_HTML5, 'UTF-8');
    }
}
