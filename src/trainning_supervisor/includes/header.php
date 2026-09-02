<?php
/* Training supervisor (training entity) dashboard shell (Phase 2).
   The including page has ALREADY run session_start(), the role check and any
   POST handlers / redirects before reaching this point — nothing here changes
   that logic. This only renders the visual shell. */
require_once __DIR__ . '/../../includes/dash.php';

tl_dash_head([
    'role'       => 'training_supervisor',
    'pdo'        => $pdo ?? null,
    'title'      => $tl_title      ?? null,
    'heading'    => $tl_heading    ?? null,
    'subtitle'   => $tl_subtitle   ?? null,
    'crumb'      => $tl_crumb      ?? null,
    'actions'    => $tl_actions    ?? null,
    'active'     => $tl_active     ?? null,
    'head_extra' => $tl_head_extra ?? null,
]);
