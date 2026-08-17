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
    <link rel="stylesheet" href="assets/uno.css">
    <link rel="stylesheet" href="assets/style.css">
</head>
<body class="bg-near-white dark-gray sans-serif">

<nav id="topnav" class="ph3 pv2 flex items-center justify-between flex-wrap z-30">
    <div class="flex items-center" style="cursor: pointer;" onclick="window.location.hash = '#/landing';">
        <span class="brand-icon mr2">V</span>
        <span class="f4 fw7 dark-gray">Valoric</span>
    </div>
    <div id="nav-links" class="flex items-center flex-wrap">
        <!-- Populated by app.js -->
    </div>
</nav>

<!-- Main Content Area -->
<main id="app" class="flex flex-column flex-row-ns overflow-hidden" style="height: calc(100vh - 49px);">
    <!-- Views rendered here -->
</main>

    <!-- Settings Modal -->
    <div id="modal-settings" class="valoric-modal-backdrop fixed inset-0 dn z-50">
        <div class="valoric-modal-card bg-white pa4">
            <div class="flex justify-between items-center mb3">
                <h2 class="f3 fw6 ma0">API Settings</h2>
                <button id="btn-close-settings-x" class="f4 link dim pointer bn bg-transparent gray hover-black" aria-label="Close">&times;</button>
            </div>
            <p class="f6 gray mb3">Your API key stays securely in your browser's local storage. Never stored on our server.</p>
            <div class="mb3">
                <label for="setting-provider" class="f6 fw6 db mb1">Provider</label>
                <select id="setting-provider" class="f6 w-100 pa2 ba br2 b--light-gray bg-white">
                    <option value="openai">OpenAI (GPT)</option>
                    <option value="anthropic">Anthropic (Claude)</option>
                </select>
            </div>
            <div class="mb3">
                <label for="setting-key" class="f6 fw6 db mb1">API Key</label>
                <input type="password" id="setting-key" class="f6 w-100 pa2 ba br2 b--light-gray" placeholder="sk-...">
            </div>
            <div class="flex justify-end pt2">
                <button id="btn-close-modal" class="f6 link dim br2 ba bw1 ph3 pv2 mr2 bg-white dark-gray pointer">Cancel</button>
                <button id="btn-save-key" class="f6 link dim br2 ba bw1 ph3 pv2 bg-accent white border-accent pointer">Save Key</button>
            </div>
        </div>
    </div>

    <!-- Register Prompt Modal -->
    <div id="modal-register-prompt" class="valoric-modal-backdrop fixed inset-0 dn z-50">
        <div class="valoric-modal-card bg-white pa4 tc">
            <div class="valoric-badge mb2">FREE ACCOUNT</div>
            <h2 class="f2 fw7 mb2 dark-gray">Save your site</h2>
            <p class="f5 gray mb4 lh-copy">Create a free account to save projects to your workspace and unlock unlimited generations.</p>
            <div class="flex justify-center flex-wrap">
                <a href="#/register" id="btn-modal-register" class="f5 link dim br-pill ph4 pv2 mr2 mb2 bg-accent white border-accent fw6">Sign Up Free</a>
                <button id="btn-dismiss-register" class="f5 link dim br-pill ba bw1 ph4 pv2 mb2 bg-white dark-gray pointer">Not yet</button>
            </div>
        </div>
    </div>

    <!-- Command Palette Modal (Linear / Ivan Zhao craft standard) -->
    <div id="modal-command-palette" class="valoric-modal-backdrop fixed inset-0 dn z-50">
        <div class="valoric-modal-card valoric-cmd-card bg-white pa0 overflow-hidden">
            <div class="bb b--light-gray ph3 pv3 flex items-center">
                <span class="f5 gray mr2">⌘</span>
                <input id="cmd-search" type="text" class="f5 w-100 bn outline-0 bg-transparent dark-gray" placeholder="Type a command or search actions..." autocomplete="off">
                <kbd class="valoric-kbd ml2">ESC</kbd>
            </div>
            <div id="cmd-results" class="overflow-y-auto" style="max-height: 380px;">
                <!-- Filled dynamically by app.js -->
            </div>
            <div class="bg-near-white bt b--light-gray ph3 pv2 flex justify-between items-center f7 gray">
                <span>Navigate <kbd class="valoric-kbd">↑</kbd> <kbd class="valoric-kbd">↓</kbd> &middot; Select <kbd class="valoric-kbd">↵</kbd></span>
                <span>Valoric Command Engine</span>
            </div>
        </div>
    </div>

    <!-- View Source Code Modal -->
    <div id="modal-view-source" class="valoric-modal-backdrop fixed inset-0 dn z-50">
        <div class="valoric-modal-card bg-white pa4 mw7 w-90">
            <div class="flex justify-between items-center mb3">
                <div class="flex items-center">
                    <h2 class="f3 fw6 ma0 mr2">HTML Source</h2>
                    <span class="valoric-badge">Semantic Output</span>
                </div>
                <button id="btn-close-source-x" class="f4 link dim pointer bn bg-transparent gray hover-black" aria-label="Close">&times;</button>
            </div>
            <p class="f6 gray mb3">Production-ready, deterministic HTML with inline styles and zero dependencies.</p>
            <pre class="bg-near-black white pa3 br2 f7 overflow-x-auto code mb3" style="max-height: 360px;"><code id="source-code-view"></code></pre>
            <div class="flex justify-end">
                <button id="btn-copy-source-code" class="f6 link dim br2 ba bw1 ph3 pv2 mr2 bg-accent white border-accent pointer fw6">Copy to Clipboard</button>
                <button id="btn-close-source" class="f6 link dim br2 ba bw1 ph3 pv2 bg-white dark-gray pointer fw6">Close</button>
            </div>
        </div>
    </div>

    <!-- Toast Notification Banner -->
    <div id="valoric-toast" class="valoric-toast fixed bottom-2 right-2 dn z-50 bg-dark-gray white ph3 pv2 br2 shadow-2 flex items-center">
        <span id="toast-message" class="f6 fw5"></span>
    </div>

    <!-- Cookie / Session Notice Banner -->
    <div id="cookie-banner" class="cookie-banner fixed bottom-0 left-0 right-0 bg-dark-gray white ph3 pv3 z-40 dn">
        <div class="flex items-center mw7 center w-100 justify-between flex-wrap">
            <p class="f6 ma0 mr3 mb2 mb0-ns">🍪 We use essential session cookies to keep you signed in securely. No third-party trackers.</p>
            <button id="btn-accept-cookies" class="f6 link dim br-pill ph3 pv1 bg-accent white bn pointer fw6">Got it</button>
        </div>
    </div>

<script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
<script src="assets/app.js"></script>
</body>
</html>
