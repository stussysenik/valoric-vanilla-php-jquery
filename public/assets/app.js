'use strict';

(function ($) {
    var params = null;
    var debounceTimer = null;
    var currentUser = null;

    var savedKey = localStorage.getItem('valoric_key');
    var savedProvider = localStorage.getItem('valoric_provider') || 'openai';

    $(function () {
        initNav();
        bindGlobalEvents();
        bindEditorEvents();
        route();
    });

    // ── Navigation ──────────────────────────────────────────────────────────

    function initNav() {
        $.ajax({
            url: 'api.php',
            method: 'POST',
            contentType: 'application/json',
            data: JSON.stringify({ action: 'me' }),
            success: function (res) {
                currentUser = res.user || null;
                renderNav();
                route();
            },
            error: function () {
                currentUser = null;
                renderNav();
                route();
            }
        });
    }

    function renderNav() {
        var $nav = $('#nav-links');
        $nav.empty();

        if (currentUser) {
            $nav.append(
                '<a href="#/dashboard" class="f6 link dim br2 ph3 pv1 mr2 dark-gray">Dashboard</a>' +
                    '<a href="#/projects" class="f6 link dim br2 ph3 pv1 mr2 dark-gray">Projects</a>' +
                    '<a href="#/editor" class="f6 link dim br2 ph3 pv1 mr2 dark-gray">Editor</a>' +
                    '<button id="btn-nav-settings" class="f6 link dim br2 ba bw1 ph3 pv1 mr2 bg-white dark-gray">Key</button>' +
                    '<span class="f6 gray mr2">' +
                    escapeHtml(currentUser.email) +
                    '</span>' +
                    '<button id="btn-nav-logout" class="f6 link dim br2 ba bw1 ph3 pv1 bg-white dark-gray">Logout</button>'
            );
            $('#btn-nav-settings').on('click', openSettings);
            $('#btn-nav-logout').on('click', function () {
                $.ajax({
                    url: 'api.php',
                    method: 'POST',
                    contentType: 'application/json',
                    data: JSON.stringify({ action: 'logout' }),
                    success: function () {
                        currentUser = null;
                        renderNav();
                        window.location.hash = '#/login';
                    }
                });
            });
        } else {
            $nav.append(
                '<a href="#/pricing" class="f6 link dim br2 ph3 pv1 mr2 dark-gray">Pricing</a>' +
                    '<a href="#/editor" class="f6 link dim br2 ph3 pv1 mr2 dark-gray">Editor</a>' +
                    '<a href="#/login" class="f6 link dim br2 ph3 pv1 mr2 dark-gray">Login</a>' +
                    '<a href="#/register" class="f6 link dim br2 ba bw1 ph3 pv1 mr2 bg-accent white border-accent">Start Free</a>'
            );
        }
    }

    // ── Routing ──────────────────────────────────────────────────────────────

    function route() {
        var hash = window.location.hash || '#/landing';

        if (hash === '#/landing' || hash === '' || hash === '#') {
            renderLanding();
            return;
        }

        if (hash === '#/pricing') {
            renderPricing();
            return;
        }

        if (currentUser === null) {
            if (hash === '#/register') {
                renderRegister();
            } else if (hash === '#/editor') {
                renderEditor();
            } else {
                renderLogin();
            }
            return;
        }

        if (hash.startsWith('#/editor')) {
            renderEditor();
        } else if (hash === '#/projects') {
            renderProjects();
        } else {
            renderDashboard();
        }
    }

    $(window).on('hashchange', route);

    // ── Views ────────────────────────────────────────────────────────────────

    function renderDashboard() {
        $('#app').html(
            '<section class="flex-auto overflow-y-auto pa4">' +
                '<div class="center mw8">' +
                '<h1 class="f1 fw6 mb2">Dashboard</h1>' +
                '<p class="f4 gray mb4">Your generated sites</p>' +
                '<div id="dashboard-list">' +
                '<p class="f5 gray">Loading...</p>' +
                '</div>' +
                '</div></section>'
        );

        $.ajax({
            url: 'api.php',
            method: 'POST',
            contentType: 'application/json',
            data: JSON.stringify({ action: 'project-list' }),
            success: function (res) {
                if (res.error) {
                    $('#dashboard-list').html(
                        '<p class="f5 red">' + escapeHtml(res.error) + '</p>'
                    );
                    return;
                }
                if (!res.projects || res.projects.length === 0) {
                    $('#dashboard-list').html(
                        '<div class="tc pa5 bg-white br3">' +
                            '<p class="f4 mb3">No sites yet.</p>' +
                            '<a href="#/editor" class="f5 link dim br2 ba bw1 ph3 pv2 bg-dark-gray white">Create your first site</a>' +
                            '</div>'
                    );
                    return;
                }
                var html = '<div class="flex flex-wrap">';
                res.projects.forEach(function (p) {
                    html +=
                        '<div class="w-100 w-33-l ph2 mb3">' +
                        '<div class="bg-white pa3 br3 ba b--light-gray">' +
                        '<h3 class="f4 fw6 mb2">' +
                        escapeHtml(p.name) +
                        '</h3>' +
                        '<p class="f6 gray mb2">Updated: ' +
                        escapeHtml(p.updated_at || p.created_at) +
                        '</p>' +
                        '<a href="#/editor?id=' +
                        p.id +
                        '" class="f6 link dim br2 ba bw1 ph2 pv1 dark-gray">Edit</a>' +
                        '</div></div>';
                });
                html += '</div>';
                $('#dashboard-list').html(html);
            },
            error: function () {
                $('#dashboard-list').html('<p class="f5 red">Failed to load sites.</p>');
            }
        });
    }

    function renderLanding() {
        $('#app').html(
            '<div class="overflow-y-auto flex-auto">' +
                '<section class="hero-gradient white tc pa5 pt6-l pb6-l">' +
                '<div class="center mw8">' +
                '<p class="f6 fw6 tracked mb3 accent-glow">AI-POWERED WEB BUILDER FOR BUSINESS</p>' +
                '<h1 class="f-6 f-headline-l fw7 lh-title mb4">Build a professional website in seconds</h1>' +
                '<p class="f3 f-subheadline-l mw7 center mb5 o-90">Describe your business. Valoric generates a polished, multi-section site — no code, no designer, no friction.</p>' +
                '<div class="flex flex-wrap justify-center mb4">' +
                '<button id="btn-cta-trial" class="f4 link dim br-pill ba bw2 ph4 pv3 mr2 mb2 white bg-accent border-accent">Start Free Trial</button>' +
                '<a href="#/pricing" class="f4 link dim br-pill ba bw2 ph4 pv3 mb2 white border-white">View Pricing</a>' +
                '</div>' +
                '<p class="f6 o-70">No credit card required. 3 free generations.</p>' +
                '</div></section>' +

                '<section class="bg-near-white pa5 pa6-l tc">' +
                '<div class="center mw8">' +
                '<div class="flex flex-wrap justify-center">' +
                '<div class="w-100 w-33-l ph3 mb3"><p class="f2 fw7 black">5</p><p class="f5 gray">Business archetypes</p></div>' +
                '<div class="w-100 w-33-l ph3 mb3"><p class="f2 fw7 black">10</p><p class="f5 gray">Section types</p></div>' +
                '<div class="w-100 w-33-l ph3 mb3"><p class="f2 fw7 black">∞</p><p class="f5 gray">Possibilities</p></div>' +
                '</div></div></section>' +

                '<section class="bg-white pa5 pa6-l">' +
                '<div class="center mw8 tc mb5">' +
                '<p class="f6 fw6 tracked gray mb2">FEATURES</p>' +
                '<h2 class="f2 f1-l fw7 mb3">Everything you need to ship fast</h2>' +
                '<p class="f4 gray mw6 center">From prompt to production-ready HTML in three steps.</p>' +
                '</div>' +
                '<div class="center mw8 flex flex-wrap">' +
                '<div class="w-100 w-50-l ph3 mb4">' +
                '<div class="feature-card pa4 br3 ba b--light-gray h-100">' +
                '<div class="feature-icon mb3">AI</div>' +
                '<h3 class="f4 fw6 mb2">LLM Generation</h3>' +
                '<p class="f5 gray">Plug in your OpenAI or Anthropic key for smart, context-aware content. Deterministic fallback works without one.</p>' +
                '</div></div>' +
                '<div class="w-100 w-50-l ph3 mb4">' +
                '<div class="feature-card pa4 br3 ba b--light-gray h-100">' +
                '<div class="feature-icon mb3">DE</div>' +
                '<h3 class="f4 fw6 mb2">Design System</h3>' +
                '<p class="f5 gray">5 palettes, 4 tones, 3 hero styles — all mapped to a professional visual language. Every site looks intentional.</p>' +
                '</div></div>' +
                '<div class="w-100 w-50-l ph3 mb4">' +
                '<div class="feature-card pa4 br3 ba b--light-gray h-100">' +
                '<div class="feature-icon mb3">PR</div>' +
                '<h3 class="f4 fw6 mb2">Live Preview</h3>' +
                '<p class="f5 gray">Tweak business name, tagline, colors, and CTA — watch the preview update instantly. Export clean HTML anytime.</p>' +
                '</div></div>' +
                '<div class="w-100 w-50-l ph3 mb4">' +
                '<div class="feature-card pa4 br3 ba b--light-gray h-100">' +
                '<div class="feature-icon mb3">BL</div>' +
                '<h3 class="f4 fw6 mb2">Built-in Billing</h3>' +
                '<p class="f5 gray">Stripe-powered subscriptions with three tiers. Start free, scale to unlimited sites as you grow.</p>' +
                '</div></div>' +
                '</div></section>' +

                '<section class="bg-near-black white pa5 pa6-l">' +
                '<div class="center mw8 tc mb5">' +
                '<p class="f6 fw6 tracked gray mb2">HOW IT WORKS</p>' +
                '<h2 class="f2 f1-l fw7 mb3">Three steps. That\'s it.</h2>' +
                '</div>' +
                '<div class="center mw8 flex flex-wrap">' +
                '<div class="w-100 w-33-l ph3 mb4 tc">' +
                '<div class="step-circle f3 fw7 mb3">1</div>' +
                '<h3 class="f4 fw6 mb2">Describe</h3>' +
                '<p class="f5 gray">Pick your business type and write a short prompt — what you do, where, vibe.</p>' +
                '</div>' +
                '<div class="w-100 w-33-l ph3 mb4 tc">' +
                '<div class="step-circle f3 fw7 mb3">2</div>' +
                '<h3 class="f4 fw6 mb2">Generate</h3>' +
                '<p class="f5 gray">Valoric builds a full multi-section site with hero, features, gallery, contact — tailored to your business.</p>' +
                '</div>' +
                '<div class="w-100 w-33-l ph3 mb4 tc">' +
                '<div class="step-circle f3 fw7 mb3">3</div>' +
                '<h3 class="f4 fw6 mb2">Ship</h3>' +
                '<p class="f5 gray">Refine the details, preview live, then export production-ready HTML. Done.</p>' +
                '</div>' +
                '</div></section>' +

                '<section class="bg-white pa5 pa6-l">' +
                '<div class="center mw8 tc mb5">' +
                '<p class="f6 fw6 tracked gray mb2">PRICING</p>' +
                '<h2 class="f2 f1-l fw7 mb3">Simple, transparent pricing</h2>' +
                '<p class="f4 gray mw6 center">Start free. Upgrade when you\'re ready.</p>' +
                '</div>' +
                '<div class="center mw8 flex flex-wrap justify-center">' +
                '<div class="w-100 w-33-l ph2 mb4">' +
                '<div class="pricing-card bg-near-white pa4 br3 ba b--light-gray tc h-100">' +
                '<h3 class="f3 fw6 mb2">Starter</h3>' +
                '<p class="f1 fw7 mb1">$9<span class="f5">/mo</span></p>' +
                '<p class="f6 gray mb4">3 sites</p>' +
                '<ul class="list pl0 f5 lh-copy mb4 tc">' +
                '<li class="mb2">All section types</li>' +
                '<li class="mb2">Export HTML</li>' +
                '<li class="mb2">All palettes & tones</li>' +
                '</ul>' +
                '<a href="#/pricing" class="f6 link dim br2 ba bw1 ph3 pv2 dark-gray border-dark-gray">Choose Starter</a>' +
                '</div></div>' +
                '<div class="w-100 w-33-l ph2 mb4">' +
                '<div class="pricing-card bg-white pa4 br3 ba bw2 b--accent tc h-100 relative">' +
                '<span class="popular-badge f7 fw6">POPULAR</span>' +
                '<h3 class="f3 fw6 mb2">Pro</h3>' +
                '<p class="f1 fw7 mb1">$29<span class="f5">/mo</span></p>' +
                '<p class="f6 gray mb4">25 sites</p>' +
                '<ul class="list pl0 f5 lh-copy mb4 tc">' +
                '<li class="mb2">Priority generation</li>' +
                '<li class="mb2">All palettes & tones</li>' +
                '<li class="mb2">Save & manage projects</li>' +
                '</ul>' +
                '<button class="f6 link dim br2 ba bw1 ph3 pv2 w-100 bg-accent white border-accent btn-subscribe" data-tier="pro">Choose Pro</button>' +
                '</div></div>' +
                '<div class="w-100 w-33-l ph2 mb4">' +
                '<div class="pricing-card bg-near-white pa4 br3 ba b--light-gray tc h-100">' +
                '<h3 class="f3 fw6 mb2">Agency</h3>' +
                '<p class="f1 fw7 mb1">$79<span class="f5">/mo</span></p>' +
                '<p class="f6 gray mb4">Unlimited sites</p>' +
                '<ul class="list pl0 f5 lh-copy mb4 tc">' +
                '<li class="mb2">White-label</li>' +
                '<li class="mb2">Custom branding</li>' +
                '<li class="mb2">Priority support</li>' +
                '</ul>' +
                '<button class="f6 link dim br2 ba bw1 ph3 pv2 w-100 bg-dark-gray white border-dark-gray btn-subscribe" data-tier="agency">Choose Agency</button>' +
                '</div></div>' +
                '</div></section>' +

                '<section class="hero-gradient white pa5 pa6-l tc">' +
                '<div class="center mw6">' +
                '<h2 class="f2 f1-l fw7 mb3">Ready to build your site?</h2>' +
                '<p class="f4 o-90 mb4">No credit card. No commitment. Just results.</p>' +
                '<button id="btn-cta-bottom" class="f4 link dim br-pill ba bw2 ph4 pv3 white bg-accent border-accent">Start Free Trial</button>' +
                '</div></section>' +

                '<footer class="bg-near-black white pa4 tc">' +
                '<div class="center mw8">' +
                '<div class="flex items-center justify-center mb3">' +
                '<span class="f3 fw7">V</span>' +
                '<span class="f5 fw4 ml1 gray">Valoric Studio</span>' +
                '</div>' +
                '<p class="f6 o-60">&copy; 2026 Valoric. All rights reserved.</p>' +
                '</div></footer>' +
                '</div>'
        );

        $('#btn-cta-trial, #btn-cta-bottom').on('click', function () {
            window.location.hash = '#/editor';
        });
    }

    function renderProjects() {
        $('#app').html(
            '<section class="flex-auto overflow-y-auto pa4">' +
                '<div class="center mw8">' +
                '<div class="flex items-center justify-between mb4">' +
                '<h1 class="f2 fw6">Projects</h1>' +
                '<a href="#/editor" class="f6 link dim br2 ba bw1 ph3 pv2 bg-dark-gray white">New Site</a>' +
                '</div>' +
                '<input id="project-search" type="text" class="f6 w-100 pa2 ba br2 b--light-gray mb4" placeholder="Search projects...">' +
                '<div id="projects-list"><p class="f5 gray">Loading...</p></div>' +
                '</div></section>'
        );

        var allProjects = [];

        $.ajax({
            url: 'api.php',
            method: 'POST',
            contentType: 'application/json',
            data: JSON.stringify({ action: 'project-list' }),
            success: function (res) {
                if (res.error) {
                    $('#projects-list').html('<p class="f5 red">' + escapeHtml(res.error) + '</p>');
                    return;
                }
                allProjects = res.projects || [];
                renderProjectList(allProjects, allProjects);
            },
            error: function () {
                $('#projects-list').html('<p class="f5 red">Failed to load.</p>');
            }
        });

        $('#project-search').on('keyup', function () {
            var q = $(this).val().toLowerCase();
            var filtered = allProjects.filter(function (p) {
                return (p.name || '').toLowerCase().includes(q);
            });
            renderProjectList(filtered);
        });
    }

    function renderProjectList(projects, store) {
        if (projects.length === 0) {
            $('#projects-list').html('<p class="f5 gray">No projects found.</p>');
            return;
        }
        var html = '<div class="flex flex-wrap">';
        projects.forEach(function (p) {
            html +=
                '<div class="w-100 w-50-l w-33-xl ph2 mb3">' +
                '<div class="bg-white pa3 br3 ba b--light-gray">' +
                '<h3 class="f4 fw6 mb2">' +
                escapeHtml(p.name) +
                '</h3>' +
                '<p class="f6 gray mb2">' +
                escapeHtml(p.created_at) +
                '</p>' +
                '<div class="flex">' +
                '<a href="#/editor?id=' +
                p.id +
                '" class="f6 link dim br2 ba bw1 ph2 pv1 mr2 dark-gray">Edit</a>' +
                '<button class="f6 link dim br2 ba bw1 ph2 pv1 bg-white red btn-delete-project" data-id="' +
                p.id +
                '">Delete</button>' +
                '</div></div></div>';
        });
        html += '</div>';
        $('#projects-list').html(html);

        $('.btn-delete-project').on('click', function () {
            var id = $(this).data('id');
            if (!confirm('Delete this project?')) return;
            $.ajax({
                url: 'api.php',
                method: 'POST',
                contentType: 'application/json',
                data: JSON.stringify({ action: 'project-delete', project_id: id }),
                success: function (res) {
                    if (res.error) {
                        alert(res.error);
                        return;
                    }
                    $('#project-search').trigger('keyup');
                    var idx = store.findIndex(function (p) {
                        return p.id === id;
                    });
                    if (idx !== -1) store.splice(idx, 1);
                    renderProjectList(store, store);
                }
            });
        });
    }

    function renderEditor() {
        var trialLeft = getTrialLeft();
        var trialBanner = currentUser
            ? ''
            : '<div class="trial-banner f7 fw6 tc pa2 mb3 br2">Free trial: ' + trialLeft + ' generations left &middot; <a href="#/register" class="white">Unlock unlimited</a></div>';

        $('#app').html(
            '<aside class="w-30-l w-35-m bg-white br b--light-gray overflow-y-auto pa3">' +
                trialBanner +
                '<div class="mb3">' +
                '<label class="f6 fw6 db mb1">Business Type</label>' +
                '<select id="input-archetype" class="f6 w-100 pa2 ba br2 b--light-gray bg-white">' +
                '<option value="restaurant">Restaurant / Cafe</option>' +
                '<option value="shop">Shop / Store</option>' +
                '<option value="portfolio">Portfolio / Creative</option>' +
                '<option value="service">Service / Agency</option>' +
                '<option value="landing">Landing Page / SaaS</option>' +
                '</select></div>' +
                '<div class="mb3">' +
                '<label class="f6 fw6 db mb1">Describe Your Business</label>' +
                '<textarea id="input-prompt" class="f6 w-100 pa2 ba br2 b--light-gray" rows="4" placeholder="A cozy Italian restaurant in Brooklyn...">' + (currentUser ? '' : 'A modern SaaS startup that helps teams collaborate') + '</textarea>' +
                '</div>' +
                '<button id="btn-generate" class="f6 w-100 link dim br2 ba bw1 ph3 pv2 mb3 bg-accent white border-accent">Generate Site</button>' +
                '<div class="flex mb3">' +
                '<button id="btn-save-project" class="f6 w-50 link dim br2 ba bw1 ph3 pv2 mr1 bg-white dark-gray">' + (currentUser ? 'Save' : 'Save <span class="f7">(sign up)</span>') + '</button>' +
                '<button id="btn-export" class="f6 w-50 link dim br2 ba bw1 ph3 pv2 ml1 bg-white dark-gray">Export</button>' +
                '</div>' +
                '<div class="bb b--light-gray mb3"></div>' +
                '<div id="params-panel" class="dn">' +
                '<h3 class="f6 fw6 mb2">Parameters</h3>' +
                '<div class="mb2"><label class="f7 fw6 db mb1">Business Name</label>' +
                '<input type="text" id="param-business" class="f7 w-100 pa1 ba br2 b--light-gray"></div>' +
                '<div class="mb2"><label class="f7 fw6 db mb1">Tagline</label>' +
                '<input type="text" id="param-tagline" class="f7 w-100 pa1 ba br2 b--light-gray"></div>' +
                '<div class="mb2"><label class="f7 fw6 db mb1">Palette</label>' +
                '<select id="param-palette" class="f7 w-100 pa1 ba br2 b--light-gray bg-white">' +
                '<option value="ocean">Ocean</option><option value="forest">Forest</option>' +
                '<option value="sunset">Sunset</option><option value="mono">Mono</option>' +
                '<option value="earth">Earth</option></select></div>' +
                '<div class="mb2"><label class="f7 fw6 db mb1">Tone</label>' +
                '<select id="param-tone" class="f7 w-100 pa1 ba br2 b--light-gray bg-white">' +
                '<option value="professional">Professional</option><option value="friendly">Friendly</option>' +
                '<option value="playful">Playful</option><option value="minimal">Minimal</option></select></div>' +
                '<div class="mb2"><label class="f7 fw6 db mb1">Hero Style</label>' +
                '<select id="param-hero" class="f7 w-100 pa1 ba br2 b--light-gray bg-white">' +
                '<option value="gradient">Gradient</option><option value="solid">Solid</option>' +
                '<option value="image">Image</option></select></div>' +
                '<div class="mb2"><label class="f7 fw6 db mb1">CTA Text</label>' +
                '<input type="text" id="param-cta" class="f7 w-100 pa1 ba br2 b--light-gray"></div>' +
                '<div class="mb2"><label class="f7 fw6 db mb1">Email</label>' +
                '<input type="email" id="param-email" class="f7 w-100 pa1 ba br2 b--light-gray"></div>' +
                '<div class="mb2"><label class="f7 fw6 db mb1">Phone</label>' +
                '<input type="tel" id="param-phone" class="f7 w-100 pa1 ba br2 b--light-gray"></div>' +
                '<div class="mb2"><label class="f7 fw6 db mb1">Location</label>' +
                '<input type="text" id="param-location" class="f7 w-100 pa1 ba br2 b--light-gray"></div>' +
                '<div class="bb b--light-gray mb2 mt3"></div>' +
                '<label class="f7 fw6 db mb1">Refine</label>' +
                '<textarea id="input-refine" class="f7 w-100 pa1 ba br2 b--light-gray" rows="2" placeholder="Make it more formal..."></textarea>' +
                '<button id="btn-refine" class="f6 w-100 link dim br2 ba bw1 ph3 pv1 mt2 bg-white dark-gray">Apply</button>' +
                '</div>' +
                '<div id="status" class="f7 gray mt3"></div>' +
                '</aside>' +
                '<section class="flex-auto bg-light-gray editor-preview">' +
                '<div id="editor-empty" class="flex items-center justify-center h-100 tc">' +
                '<div>' +
                '<p class="f4 gray mb2">Your site preview appears here</p>' +
                '<p class="f6 o-60">Describe a business and hit Generate</p>' +
                '</div></div>' +
                '<iframe id="preview" class="w-100 h-100 bn bg-white dn"></iframe>' +
                '</section>'
        );

        bindEditorEvents();

        var projectId = getQueryParam('id');
        if (projectId && currentUser) {
            loadProject(projectId);
        } else if (!currentUser) {
            setTimeout(function () {
                $('#btn-generate').click();
            }, 600);
        }
    }

    function renderLogin() {
        $('#app').html(
            '<section class="flex-auto flex items-center justify-center">' +
                '<div class="bg-white pa4 br3 ba b--light-gray mw4 w-100">' +
                '<h1 class="f2 fw6 tc mb3">Login</h1>' +
                '<div id="login-error" class="f6 red mb2 dn"></div>' +
                '<div class="mb3"><label class="f6 fw6 db mb1">Email</label>' +
                '<input type="email" id="login-email" class="f6 w-100 pa2 ba br2 b--light-gray"></div>' +
                '<div class="mb3"><label class="f6 fw6 db mb1">Password</label>' +
                '<input type="password" id="login-password" class="f6 w-100 pa2 ba br2 b--light-gray"></div>' +
                '<button id="btn-login" class="f6 w-100 link dim br2 ba bw1 ph3 pv2 bg-dark-gray white">Login</button>' +
                '<p class="f6 tc mt3">No account? <a href="#/register" class="link dim dark-gray">Register</a></p>' +
                '</div></section>'
        );

        $('#btn-login').on('click', function () {
            var email = $('#login-email').val().trim();
            var password = $('#login-password').val();
            $.ajax({
                url: 'api.php',
                method: 'POST',
                contentType: 'application/json',
                data: JSON.stringify({ action: 'login', email: email, password: password }),
                success: function (res) {
                    if (res.error) {
                        $('#login-error').text(res.error).removeClass('dn');
                        return;
                    }
                    currentUser = res;
                    renderNav();
                    window.location.hash = '#/dashboard';
                },
                error: function () {
                    $('#login-error').text('Login failed.').removeClass('dn');
                }
            });
        });
    }

    function renderRegister() {
        $('#app').html(
            '<section class="flex-auto flex items-center justify-center">' +
                '<div class="bg-white pa4 br3 ba b--light-gray mw4 w-100">' +
                '<h1 class="f2 fw6 tc mb3">Register</h1>' +
                '<div id="register-error" class="f6 red mb2 dn"></div>' +
                '<div class="mb3"><label class="f6 fw6 db mb1">Email</label>' +
                '<input type="email" id="register-email" class="f6 w-100 pa2 ba br2 b--light-gray"></div>' +
                '<div class="mb3"><label class="f6 fw6 db mb1">Password</label>' +
                '<input type="password" id="register-password" class="f6 w-100 pa2 ba br2 b--light-gray"></div>' +
                '<button id="btn-register" class="f6 w-100 link dim br2 ba bw1 ph3 pv2 bg-dark-gray white">Create Account</button>' +
                '<p class="f6 tc mt3">Have an account? <a href="#/login" class="link dim dark-gray">Login</a></p>' +
                '</div></section>'
        );

        $('#btn-register').on('click', function () {
            var email = $('#register-email').val().trim();
            var password = $('#register-password').val();
            $.ajax({
                url: 'api.php',
                method: 'POST',
                contentType: 'application/json',
                data: JSON.stringify({ action: 'register', email: email, password: password }),
                success: function (res) {
                    if (res.error) {
                        $('#register-error').text(res.error).removeClass('dn');
                        return;
                    }
                    currentUser = res;
                    renderNav();
                    window.location.hash = '#/dashboard';
                },
                error: function () {
                    $('#register-error').text('Registration failed.').removeClass('dn');
                }
            });
        });
    }

    function renderPricing() {
        $('#app').html(
            '<section class="flex-auto overflow-y-auto pa4">' +
                '<div class="center mw8 tc">' +
                '<h1 class="f1 fw6 mb2">Pricing</h1>' +
                '<p class="f4 gray mb5">Simple tiers for every business size</p>' +
                '</div>' +
                '<div class="center mw8 flex flex-wrap justify-center">' +
                '<div class="w-100 w-33-l ph2 mb4">' +
                '<div class="bg-white pa4 br3 ba b--light-gray tc">' +
                '<h3 class="f3 fw6 mb2">Starter</h3>' +
                '<p class="f1 fw7 mb3">$9<span class="f5">/mo</span></p>' +
                '<ul class="list pl0 f5 lh-copy mb4">' +
                '<li class="mb2">3 sites</li><li class="mb2">All section types</li>' +
                '<li class="mb2">Export HTML</li></ul>' +
                '<button class="f6 link dim br2 ba bw1 ph3 pv2 w-100 bg-dark-gray white btn-subscribe" data-tier="starter">Choose Starter</button>' +
                '</div></div>' +
                '<div class="w-100 w-33-l ph2 mb4">' +
                '<div class="bg-white pa4 br3 ba b--light-gray tc">' +
                '<h3 class="f3 fw6 mb2">Pro</h3>' +
                '<p class="f1 fw7 mb3">$29<span class="f5">/mo</span></p>' +
                '<ul class="list pl0 f5 lh-copy mb4">' +
                '<li class="mb2">25 sites</li><li class="mb2">Priority generation</li>' +
                '<li class="mb2">All palettes & tones</li></ul>' +
                '<button class="f6 link dim br2 ba bw1 ph3 pv2 w-100 bg-dark-gray white btn-subscribe" data-tier="pro">Choose Pro</button>' +
                '</div></div>' +
                '<div class="w-100 w-33-l ph2 mb4">' +
                '<div class="bg-white pa4 br3 ba b--light-gray tc">' +
                '<h3 class="f3 fw6 mb2">Agency</h3>' +
                '<p class="f1 fw7 mb3">$79<span class="f5">/mo</span></p>' +
                '<ul class="list pl0 f5 lh-copy mb4">' +
                '<li class="mb2">Unlimited sites</li><li class="mb2">White-label</li>' +
                '<li class="mb2">Custom branding</li></ul>' +
                '<button class="f6 link dim br2 ba bw1 ph3 pv2 w-100 bg-dark-gray white btn-subscribe" data-tier="agency">Choose Agency</button>' +
                '</div></div>' +
                '</div></section>'
        );

        $('.btn-subscribe').on('click', function () {
            var tier = $(this).data('tier');
            $.ajax({
                url: 'api.php',
                method: 'POST',
                contentType: 'application/json',
                data: JSON.stringify({ action: 'subscribe', tier: tier }),
                success: function (res) {
                    if (res.error) {
                        alert(res.error);
                        return;
                    }
                    if (res.url) {
                        window.location.href = res.url;
                    }
                }
            });
        });
    }

    // ── Editor Events ────────────────────────────────────────────────────────

    function bindEditorEvents() {
        $('#btn-generate').on('click', generateSite);
        $('#btn-refine').on('click', refineSite);
        $('#btn-save-project').on('click', saveProject);
        $('#btn-export').on('click', exportSite);

        $('#params-panel').on('change keyup', 'input, select', function () {
            clearTimeout(debounceTimer);
            debounceTimer = setTimeout(collectAndRender, 300);
        });
    }

    function generateSite() {
        var prompt = $('#input-prompt').val().trim();
        if (!prompt) {
            setStatus('Describe your business first.', 'error');
            return;
        }

        if (!currentUser) {
            var left = getTrialLeft();
            if (left <= 0) {
                setStatus('Trial exhausted. Sign up for unlimited.', 'error');
                window.location.hash = '#/register';
                return;
            }
            consumeTrial();
            $('.trial-banner').html('Free trial: ' + getTrialLeft() + ' generations left &middot; <a href="#/register" class="white">Unlock unlimited</a>');
        }

        setStatus('Generating...', 'loading');
        $('#btn-generate').prop('disabled', true).addClass('o-60');

        $.ajax({
            url: 'api.php',
            method: 'POST',
            contentType: 'application/json',
            data: JSON.stringify({
                action: 'generate',
                prompt: prompt,
                key: savedKey || '',
                provider: savedProvider,
                archetype: $('#input-archetype').val()
            }),
            success: function (res) {
                if (res.error) {
                    setStatus(res.error, 'error');
                    return;
                }
                params = res.params;
                renderPreview(res.html);
                populateParams(params);
                $('#params-panel').removeClass('dn').addClass('db');
                $('#editor-empty').addClass('dn');
                $('#preview').removeClass('dn');
                setStatus('Generated: ' + res.archetype + ' &middot; Live preview ready', 'success');
            },
            error: function (xhr) {
                setStatus('Request failed: ' + xhr.status, 'error');
            },
            complete: function () {
                $('#btn-generate').prop('disabled', false).removeClass('o-60');
            }
        });
    }

    function refineSite() {
        var instruction = $('#input-refine').val().trim();
        if (!instruction || !savedKey) {
            setStatus('Add an API key first.', 'error');
            return;
        }

        setStatus('Refining...', 'loading');
        $.ajax({
            url: 'api.php',
            method: 'POST',
            contentType: 'application/json',
            data: JSON.stringify({
                action: 'refine',
                params: params,
                instruction: instruction,
                key: savedKey,
                provider: savedProvider
            }),
            success: function (res) {
                if (res.error) {
                    setStatus(res.error, 'error');
                    return;
                }
                params = res.params;
                renderPreview(res.html);
                populateParams(params);
                $('#input-refine').val('');
                setStatus('Refined.', 'success');
            },
            error: function () {
                setStatus('Refinement failed.', 'error');
            }
        });
    }

    function collectAndRender() {
        if (!params) return;

        params.business = $('#param-business').val();
        params.tagline = $('#param-tagline').val();
        params.palette = $('#param-palette').val();
        params.tone = $('#param-tone').val();
        params.hero = $('#param-hero').val();
        params.cta = $('#param-cta').val();
        params.email = $('#param-email').val();
        params.phone = $('#param-phone').val();
        params.location = $('#param-location').val();

        $.ajax({
            url: 'api.php',
            method: 'POST',
            contentType: 'application/json',
            data: JSON.stringify({ action: 'render', params: params }),
            success: function (res) {
                if (res.error) {
                    setStatus(res.error, 'error');
                    return;
                }
                renderPreview(res.html);
            }
        });
    }

    function saveProject() {
        if (!params) {
            setStatus('Generate first.', 'error');
            return;
        }

        if (!currentUser) {
            $('#modal-register-prompt').removeClass('dn').addClass('flex');
            return;
        }

        var name = (params.business || 'Untitled').trim();
        var projectId = getQueryParam('id');

        $.ajax({
            url: 'api.php',
            method: 'POST',
            contentType: 'application/json',
            data: JSON.stringify({
                action: projectId ? 'project-update' : 'project-create',
                name: name,
                params: params,
                project_id: projectId || null
            }),
            success: function (res) {
                if (res.error) {
                    setStatus(res.error, 'error');
                    return;
                }
                setStatus('Saved.', 'success');
                if (!projectId && res.id) {
                    window.location.hash = '#/editor?id=' + res.id;
                }
            },
            error: function () {
                setStatus('Save failed.', 'error');
            }
        });
    }

    function loadProject(id) {
        $.ajax({
            url: 'api.php',
            method: 'POST',
            contentType: 'application/json',
            data: JSON.stringify({ action: 'project-get', project_id: parseInt(id, 10) }),
            success: function (res) {
                if (res.error) {
                    setStatus(res.error, 'error');
                    return;
                }
                params = res.params;
                renderPreview(res.html);
                populateParams(params);
                $('#params-panel').removeClass('dn').addClass('db');
                setStatus('Loaded: ' + res.name, 'success');
            },
            error: function () {
                setStatus('Load failed.', 'error');
            }
        });
    }

    function exportSite() {
        if (!params) {
            setStatus('Generate first.', 'error');
            return;
        }
        $.ajax({
            url: 'api.php',
            method: 'POST',
            contentType: 'application/json',
            data: JSON.stringify({ action: 'render', params: params }),
            success: function (res) {
                if (!res.html) return;
                var blob = new Blob([res.html], { type: 'text/html' });
                var url = URL.createObjectURL(blob);
                var a = document.createElement('a');
                a.href = url;
                a.download =
                    (params.business || 'site').toLowerCase().replace(/\s+/g, '-') + '.html';
                a.click();
                URL.revokeObjectURL(url);
                setStatus('Exported.', 'success');
            }
        });
    }

    // ── Global Events ────────────────────────────────────────────────────────

    function bindGlobalEvents() {
        if (savedKey) $('#setting-key').val(savedKey);
        $('#setting-provider').val(savedProvider);

        $('#btn-save-key').on('click', function () {
            savedKey = $('#setting-key').val().trim();
            savedProvider = $('#setting-provider').val();
            localStorage.setItem('valoric_key', savedKey);
            localStorage.setItem('valoric_provider', savedProvider);
            $('#modal-settings').addClass('dn').removeClass('flex');
            setStatus('Key saved locally.', 'success');
        });

        $('#btn-close-modal').on('click', function () {
            $('#modal-settings').addClass('dn').removeClass('flex');
        });

        $('#btn-dismiss-register').on('click', function () {
            $('#modal-register-prompt').addClass('dn').removeClass('flex');
        });
    }

    function openSettings() {
        $('#modal-settings').removeClass('dn').addClass('flex');
    }

    // ── Helpers ──────────────────────────────────────────────────────────────

    function renderPreview(html) {
        var iframe = document.getElementById('preview');
        if (!iframe) return;
        document.getElementById('editor-empty').classList.add('dn');
        iframe.classList.remove('dn');
        iframe.classList.add('loading');
        setTimeout(function () {
            iframe.srcdoc = html;
            iframe.classList.remove('loading');
        }, 50);
    }

    function populateParams(p) {
        $('#param-business').val(p.business || '');
        $('#param-tagline').val(p.tagline || '');
        $('#param-palette').val(p.palette || 'mono');
        $('#param-tone').val(p.tone || 'professional');
        $('#param-hero').val(p.hero || 'gradient');
        $('#param-cta').val(p.cta || '');
        $('#param-email').val(p.email || '');
        $('#param-phone').val(p.phone || '');
        $('#param-location').val(p.location || '');
    }

    function setStatus(msg, type) {
        $('#status')
            .text(msg)
            .removeClass('error success loading')
            .addClass(type || '');
    }

    function getQueryParam(name) {
        var match = window.location.hash.match(new RegExp('[?&]' + name + '=([^&]*)'));
        return match ? match[1] : null;
    }

    function escapeHtml(str) {
        var div = document.createElement('div');
        div.appendChild(document.createTextNode(str || ''));
        return div.innerHTML;
    }

    // ── Trial ────────────────────────────────────────────────────────────────

    function getTrialLeft() {
        var used = parseInt(localStorage.getItem('valoric_trial_used') || '0', 10);
        return Math.max(0, 3 - used);
    }

    function consumeTrial() {
        var used = parseInt(localStorage.getItem('valoric_trial_used') || '0', 10);
        localStorage.setItem('valoric_trial_used', String(used + 1));
    }

    // Keyboard shortcut
    $(document).on('keydown', function (e) {
        if ((e.metaKey || e.ctrlKey) && e.key === 'Enter') {
            $('#btn-generate').click();
        }
    });
})(jQuery);
