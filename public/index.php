<?php

declare(strict_types=1);

require_once __DIR__ . '/../vendor/autoload.php';

use Valoric\Auth;

$auth = new Auth();
$userId = $auth->currentUserId();
$currentUser = $userId ? $auth->getUser($userId) : null;

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Valoric — B2B Web Builder</title>
    <link rel="stylesheet" href="https://unpkg.com/tachyons@4.12.0/css/tachyons.min.css">
    <link rel="stylesheet" href="assets/style.css">
</head>
<body class="bg-near-white dark-gray sans-serif">

<!-- Navigation -->
<nav id="topnav" class="bg-white bb b--light-gray ph3 pv2 flex items-center justify-between">
    <div class="flex items-center">
        <span class="f3 fw7 black">V</span>
        <span class="f5 fw4 ml1 gray">Valoric</span>
    </div>
    <div id="nav-links" class="flex items-center">
        <!-- Populated by app.js -->
    </div>
</nav>

<!-- Main Content Area -->
<main id="app" class="flex" style="height: calc(100vh - 49px);">
    <!-- Views rendered here -->
</main>

<!-- Nav branding link -->
<script>
    document.querySelector('#topnav > div > span:first-child').closest('div').style.cursor = 'pointer';
    document.querySelector('#topnav > div > span:first-child').closest('div').addEventListener('click', function () {
        window.location.hash = '#/landing';
    });
</script>

    <!-- Settings Modal -->
    <div id="modal-settings" class="fixed inset-0 bg-black-50 dn flex items-center justify-center z-50">
        <div class="bg-white pa4 br3 mw5 w-100">
            <h2 class="f3 fw6 mb3">API Key</h2>
            <p class="f6 gray mb3">Your key stays in your browser. Never stored on server.</p>
            <div class="mb3">
                <label class="f6 fw6 db mb1">Provider</label>
                <select id="setting-provider" class="f6 w-100 pa2 ba br2 b--light-gray bg-white">
                    <option value="openai">OpenAI (GPT)</option>
                    <option value="anthropic">Anthropic (Claude)</option>
                </select>
            </div>
            <div class="mb3">
                <label class="f6 fw6 db mb1">API Key</label>
                <input type="password" id="setting-key" class="f6 w-100 pa2 ba br2 b--light-gray" placeholder="sk-...">
            </div>
            <div class="flex justify-end">
                <button id="btn-save-key" class="f6 link dim br2 ba bw1 ph3 pv2 bg-dark-gray white">Save</button>
                <button id="btn-close-modal" class="f6 link dim br2 ba bw1 ph3 pv2 ml2 bg-white dark-gray">Close</button>
            </div>
        </div>
    </div>

    <!-- Register Prompt Modal -->
    <div id="modal-register-prompt" class="fixed inset-0 bg-black-50 dn flex items-center justify-center z-50">
        <div class="bg-white pa4 br3 mw4 w-100 tc">
            <h2 class="f3 fw6 mb2">Save your site</h2>
            <p class="f5 gray mb4">Create a free account to save projects and unlock unlimited generations.</p>
            <a href="#/register" class="f5 link dim br2 ba bw1 ph3 pv2 mr2 bg-accent white border-accent">Sign Up Free</a>
            <button id="btn-dismiss-register" class="f5 link dim br2 ba bw1 ph3 pv2 bg-white dark-gray">Not yet</button>
        </div>
    </div>

<script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
<script src="assets/app.js"></script>
</body>
</html>
