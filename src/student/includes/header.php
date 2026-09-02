<?php
/* Student dashboard header — session + role guard unchanged; shell via includes/dash.php */
session_start();
include '../database/db.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'student') {
    header("Location: ../signin.php");
    exit();
}

$user_id = $_SESSION['user_id'];
$current_page = basename($_SERVER['PHP_SELF']);

require_once __DIR__ . '/../../includes/dash.php';

tl_dash_head([
    'role'       => 'student',
    'pdo'        => $pdo,
    'title'      => $tl_title      ?? null,
    'heading'    => $tl_heading    ?? null,
    'subtitle'   => $tl_subtitle   ?? null,
    'crumb'      => $tl_crumb      ?? null,
    'actions'    => $tl_actions    ?? null,
    'active'     => $tl_active     ?? null,
    'head_extra' => $tl_head_extra ?? null,
]);
