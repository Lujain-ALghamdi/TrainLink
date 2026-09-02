<?php
/* University admin dashboard header — session + role guard unchanged; shell via includes/dash.php */
session_start();
include '../database/db.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'university_admin') {
    header("Location: ../signin.php");
    exit();
}

require_once __DIR__ . '/../../includes/dash.php';

tl_dash_head([
    'role'       => 'university_admin',
    'pdo'        => $pdo,
    'title'      => $tl_title ?? (isset($page_title)
                        ? trim(preg_replace('/\s*[-–—]\s*University Admin.*$/i', '', $page_title))
                        : null),
    'heading'    => $tl_heading    ?? null,
    'subtitle'   => $tl_subtitle   ?? null,
    'crumb'      => $tl_crumb      ?? null,
    'actions'    => $tl_actions    ?? null,
    'active'     => $tl_active     ?? null,
    'head_extra' => $tl_head_extra ?? null,
]);
