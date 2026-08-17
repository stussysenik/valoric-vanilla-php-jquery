<?php
// b2b/public/index.php — Single entry point. Serves the studio UI.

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

<!-- Top Bar -->
<header class="bg-white bb b--light-gray ph3 pv2 flex items-center justify-between">
    <div class="flex items-center">
        <span class="f3 fw7 black">V</span>
        <span class="f5 fw4 ml1 gray">Valoric</span>
    </div>
    <div class="flex items-center">
        <button id="btn-export" class="f6 link dim br2 ba bw1 ph3 pv1 mr2 bg-white dark-gray">Export</button>
        <button id="btn-settings" class="f6 link dim br2 ba bw1 ph3 pv1 bg-white dark-gray">Key</button>
    </div>
</header>

<!-- Main Layout -->
<main class="flex" style="height: calc(100vh - 49px);">

    <!-- Left Panel: Prompt & Controls -->
    <aside class="w-30-l w-35-m bg-white br b--light-gray overflow-y-auto pa3">

        <!-- Step 1: Business Type -->
        <div class="mb3">
            <label class="f6 fw6 db mb1">Business Type</label>
            <select id="input-archetype" class="f6 w-100 pa2 ba br2 b--light-gray bg-white">
                <option value="restaurant">Restaurant / Cafe</option>
                <option value="shop">Shop / Store</option>
                <option value="portfolio">Portfolio / Creative</option>
                <option value="service">Service / Agency</option>
                <option value="landing">Landing Page / SaaS</option>
            </select>
        </div>

        <!-- Step 2: Description -->
        <div class="mb3">
            <label class="f6 fw6 db mb1">Describe Your Business</label>
            <textarea id="input-prompt" class="f6 w-100 pa2 ba br2 b--light-gray" rows="4" placeholder="A cozy Italian restaurant in Brooklyn specializing in handmade pasta and natural wines..."></textarea>
        </div>

        <!-- Step 3: Generate -->
        <button id="btn-generate" class="f6 w-100 link dim br2 ba bw1 ph3 pv2 mb3 bg-dark-gray white">Generate</button>

        <!-- Divider -->
        <div class="bb b--light-gray mb3"></div>

        <!-- Parameters (editable after generation) -->
        <div id="params-panel" class="dn">
            <h3 class="f6 fw6 mb2">Parameters</h3>

            <div class="mb2">
                <label class="f7 fw6 db mb1">Business Name</label>
                <input type="text" id="param-business" class="f7 w-100 pa1 ba br2 b--light-gray">
            </div>

            <div class="mb2">
                <label class="f7 fw6 db mb1">Tagline</label>
                <input type="text" id="param-tagline" class="f7 w-100 pa1 ba br2 b--light-gray">
            </div>

            <div class="mb2">
                <label class="f7 fw6 db mb1">Palette</label>
                <select id="param-palette" class="f7 w-100 pa1 ba br2 b--light-gray bg-white">
                    <option value="ocean">Ocean (Blue)</option>
                    <option value="forest">Forest (Green)</option>
                    <option value="sunset">Sunset (Red/Orange)</option>
                    <option value="mono">Mono (B&W)</option>
                    <option value="earth">Earth (Brown)</option>
                </select>
            </div>

            <div class="mb2">
                <label class="f7 fw6 db mb1">Tone</label>
                <select id="param-tone" class="f7 w-100 pa1 ba br2 b--light-gray bg-white">
                    <option value="professional">Professional</option>
                    <option value="friendly">Friendly</option>
                    <option value="playful">Playful</option>
                    <option value="minimal">Minimal</option>
                </select>
            </div>

            <div class="mb2">
                <label class="f7 fw6 db mb1">Hero Style</label>
                <select id="param-hero" class="f7 w-100 pa1 ba br2 b--light-gray bg-white">
                    <option value="gradient">Gradient</option>
                    <option value="solid">Solid Color</option>
                    <option value="image">Image Placeholder</option>
                </select>
            </div>

            <div class="mb2">
                <label class="f7 fw6 db mb1">CTA Text</label>
                <input type="text" id="param-cta" class="f7 w-100 pa1 ba br2 b--light-gray">
            </div>

            <div class="mb2">
                <label class="f7 fw6 db mb1">Email</label>
                <input type="email" id="param-email" class="f7 w-100 pa1 ba br2 b--light-gray">
            </div>

            <div class="mb2">
                <label class="f7 fw6 db mb1">Phone</label>
                <input type="tel" id="param-phone" class="f7 w-100 pa1 ba br2 b--light-gray">
            </div>

            <div class="mb2">
                <label class="f7 fw6 db mb1">Location</label>
                <input type="text" id="param-location" class="f7 w-100 pa1 ba br2 b--light-gray">
            </div>

            <!-- Refinement -->
            <div class="bb b--light-gray mb2 mt3"></div>
            <label class="f7 fw6 db mb1">Refine</label>
            <textarea id="input-refine" class="f7 w-100 pa1 ba br2 b--light-gray" rows="2" placeholder="Make it more formal..."></textarea>
            <button id="btn-refine" class="f6 w-100 link dim br2 ba bw1 ph3 pv1 mt2 bg-white dark-gray">Apply</button>
        </div>

        <!-- Status -->
        <div id="status" class="f7 gray mt3"></div>
    </aside>

    <!-- Right: Preview -->
    <section class="flex-auto bg-light-gray">
        <iframe id="preview" class="w-100 h-100 bn bg-white"></iframe>
    </section>

</main>

<!-- Settings Modal -->
<div id="modal-settings" class="fixed inset-0 bg-black-50 dn flex items-center justify-center">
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
            <input type="password" id="setting-key" class="f6 w-100 pa2 ba br2 b--light-gray" placeholder="sk-... or sk-ant-...">
        </div>

        <div class="flex justify-end">
            <button id="btn-save-key" class="f6 link dim br2 ba bw1 ph3 pv2 bg-dark-gray white">Save</button>
            <button id="btn-close-modal" class="f6 link dim br2 ba bw1 ph3 pv2 ml2 bg-white dark-gray">Close</button>
        </div>
    </div>
</div>

<script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
<script src="assets/app.js"></script>
</body>
</html>
