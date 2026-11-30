<?php

declare(strict_types=1);

/** Escape para saída HTML (texto e atributos). */
function e(mixed $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE | ENT_HTML5, 'UTF-8');
}
