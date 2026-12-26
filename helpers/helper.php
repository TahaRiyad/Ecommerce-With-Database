<?php

function oldValue($field): string
{
    if (isset($_SESSION[$field])) {
        $value = $_SESSION[$field];
        unset($_SESSION[$field]);
        return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
    }
    return '';
}
