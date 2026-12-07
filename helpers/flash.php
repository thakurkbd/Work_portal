<?php
function set_flash($type, $message) {
    $_SESSION['flash'][] = ['type' => $type, 'message' => $message];
}

function get_flashes() {
    $f = $_SESSION['flash'] ?? [];
    unset($_SESSION['flash']);
    return $f;
}

function flash_success($m) { set_flash('success', $m); }
function flash_error($m)   { set_flash('danger', $m); }
function flash_warning($m) { set_flash('warning', $m); }
function flash_info($m)    { set_flash('info', $m); }