<?php
function reading_minutes($html) {
    $text = html_entity_decode(strip_tags((string)$html), ENT_QUOTES | ENT_HTML5, 'UTF-8');
    return max(1, (int)ceil(preg_match_all('/[\p{L}\p{N}]+/u', $text) / 220));
}
