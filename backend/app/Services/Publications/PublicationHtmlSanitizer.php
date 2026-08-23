<?php
namespace App\Services\Publications;
class PublicationHtmlSanitizer {
    public function sanitize(?string $html): ?string {
        if (!$html) return null;
        $html = preg_replace('#<(script|style|iframe|object|embed)[^>]*>.*?</\1>#is', '', $html);
        $html = strip_tags($html, '<div><p><br><h2><h3><strong><b><em><i><u><blockquote><ul><ol><li><a>');
        $html = preg_replace('/\s(?:on\w+|style|class|id)=("[^"]*"|\'[^\']*\'|[^\s>]+)/i', '', $html);
        $html = preg_replace('/href=("|\')\s*javascript:[^"\']*\1/i', 'href="#"', $html);
        return trim($html);
    }
}
