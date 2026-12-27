<?php

if (!function_exists('get_id_user')) {
    function get_id_user(): ?int
    {
        $usr = session('user_logged');
        return isset($usr['id']) ? (int) $usr['id'] : null;
    }
}

if (!function_exists('isSuper')) {
    function isSuper(?string $login): bool
    {
        if (!$login) {
            return false;
        }
        $arrSuper = array_filter(array_map('trim', explode(',', (string) env('USERMASTER', ''))));
        return in_array($login, $arrSuper, true);
    }
}
