<?php
/**
 * Ocean CRM API — Me (current user)
 *
 * GET|POST /api/me.php
 * Auth: Bearer token
 */
$_GET['action'] = 'me';
require dirname(__DIR__) . '/api.php';
