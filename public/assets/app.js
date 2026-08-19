'use strict';

(function ($) {
    var params = null;
    var currentHtml = '';
    var debounceTimer = null;
    var currentUser = null;

    var savedKey = localStorage.getItem('valoric_key');
    var savedProvider = localStorage.getItem('valoric_provider') || 'openai';

    $(function () {
        initNav();
        bindGlobalEvents();
        initCommandPalette();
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

        var cmdBtn =
            '<button id="btn-cmd-palette" class="f6 link dim br2 ba b--light-gray ph2 pv1 mr2 bg-white dark-gray flex items-center pointer" title="Open Command Palette (⌘K)">' +
            '<span class="mr1 f7 gray">Commands</span><kbd class="valoric-kbd">⌘K</kbd></button>';

        if (currentUser) {
            $nav.append(
                cmdBtn +
                    '<a href="#/recipes" class="f6 link dim br2 ph3 pv1 mr2 dark-gray">Recipes</a>' +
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
                cmdBtn +
                    '<a href="#/recipes" class="f6 link dim br2 ph3 pv1 mr2 dark-gray">Recipes</a>' +
                    '<a href="#/pricing" class="f6 link dim br2 ph3 pv1 mr2 dark-gray">Pricing</a>' +
                    '<a href="#/editor" class="f6 link dim br2 ph3 pv1 mr2 dark-gray">Editor</a>' +
                    '<a href="#/login" class="f6 link dim br2 ph3 pv1 mr2 dark-gray">Login</a>' +
                    '<a href="#/register" class="f6 link dim br2 ba bw1 ph3 pv1 mr2 bg-accent white border-accent">Start Free</a>'
            );
        }

        $('#btn-cmd-palette').on('click', openCommandPalette);
    }

    // ── Routing ──────────────────────────────────────────────────────────────

    function route() {
        var hash = window.location.hash || '#/studio';

        if (hash === '#/studio' || hash === '#/landing' || hash === '' || hash === '#') {
            renderStudio();
            return;
        }

        if (hash === '#/recipes') {
            renderCatalog();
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

    // ── Studio (generative home) ─────────────────────────────────────────────
    //
    // One screen: describe → live site → drag to refine → publish.
    // The preview is the hero. Every input re-renders within ~300ms.

    var studio = {
        recipe: null,
        document: null,
        html: '',
        content: {
            description: '',
            business: '',
            tagline: '',
            email: '',
            phone: '',
            location: ''
        },
        recipeId: '',
        dragIndex: -1,
        keyboardGrab: -1
    };

    function renderStudio() {
        var logged = currentUser !== null;
        var publishBtn = logged
            ? '<button id="btn-studio-publish" class="f6 link dim br2 ba bw1 ph4 pv2 bg-accent white border-accent pointer fw6 lh-solid">Publish to live URL</button>'
            : '<button id="btn-studio-publish" class="f6 link dim br2 ba bw1 ph4 pv2 bg-accent white border-accent pointer fw6 lh-solid">Save & publish free</button>';

        $('#app').html(
            '<div class="flex flex-column flex-auto overflow-hidden">' +
                '<div class="bb b--light-gray ph3 ph4-ns pv2 flex items-center justify-between flex-wrap">' +
                '<div class="flex items-center">' +
                '<span class="brand-icon mr2">V</span><span class="f5 fw7 dark-gray">Valoric</span>' +
                '</div>' +
                '<div class="flex items-center" id="studio-nav">' +
                (logged
                    ? '<span class="f6 gray mr2 truncate" style="max-width:140px">' +
                      escapeHtml(currentUser.email) +
                      '</span>' +
                      '<a href="#/dashboard" class="f6 link dim br2 ph2 pv1 mr2 dark-gray">Dashboard</a>' +
                      '<button id="btn-studio-logout" class="f6 link dim br2 ba bw1 ph2 pv1 bg-white dark-gray">Logout</button>'
                    : '<a href="#/login" class="f6 link dim br2 ph2 pv1 mr2 dark-gray">Login</a>' +
                      '<a href="#/register" class="f6 link dim br2 ba bw1 ph2 pv1 bg-accent white border-accent">Sign up</a>') +
                '</div></div>' +
                '<div class="flex flex-wrap flex-auto overflow-hidden">' +
                '<aside class="w-100 w-40-l bg-white br-l bb bb-0-l b--light-gray overflow-y-auto pa3 pa4-ns flex-shrink-0">' +
                '<h2 class="f4 fw6 mb1 lh-title dark-gray">Describe your business</h2>' +
                '<p class="f6 gray mb3 lh-copy">A few sentences. Valoric builds the site.</p>' +
                '<textarea id="studio-desc" class="f6 w-100 pa2 ba br2 b--light-gray lh-copy mb2" rows="3" placeholder="A cozy Italian restaurant in Brooklyn serving handmade pasta and natural wine..." aria-label="Business description"></textarea>' +
                '<div class="mb3">' +
                '<label class="f7 fw6 db mb1 lh-title gray" style="text-transform:uppercase;letter-spacing:.05em">Starting points</label>' +
                '<div id="studio-recipes" class="flex flex-wrap"><p class="f7 gray lh-copy">Loading…</p></div>' +
                '</div>' +
                '<div class="mb3">' +
                '<label class="f7 fw6 db mb1 lh-title gray" style="text-transform:uppercase;letter-spacing:.05em">Details</label>' +
                '<input id="studio-business" type="text" class="f7 w-100 pa2 ba br2 b--light-gray mb2" placeholder="Business name" aria-label="Business name">' +
                '<input id="studio-email" type="email" class="f7 w-100 pa2 ba br2 b--light-gray mb2" placeholder="Email" aria-label="Email">' +
                '<input id="studio-phone" type="tel" class="f7 w-100 pa2 ba br2 b--light-gray mb2" placeholder="Phone" aria-label="Phone">' +
                '<input id="studio-location" type="text" class="f7 w-100 pa2 ba br2 b--light-gray" placeholder="Location" aria-label="Location">' +
                '</div>' +
                '<div class="bb b--light-gray mb3"></div>' +
                '<h3 class="f6 fw6 mb2 lh-title dark-gray">Sections</h3>' +
                '<p class="f7 gray mb2 lh-copy">Drag to reorder, or use the arrow keys. Toggle to show/hide.</p>' +
                '<ul id="studio-sections" class="list pl0 ma0 mb3" aria-label="Site sections. Reorder by dragging or using arrow keys."></ul>' +
                publishBtn +
                '<p id="studio-status" class="f7 gray mt2 mb0 lh-copy"></p>' +
                '</aside>' +
                '<section class="flex-auto bg-near-white overflow-hidden flex flex-column">' +
                '<div class="viewport-bar flex items-center justify-between flex-wrap ph3">' +
                '<div class="flex items-center">' +
                '<button type="button" class="viewport-btn active mr1" data-viewport="desktop" aria-pressed="true">Desktop</button>' +
                '<button type="button" class="viewport-btn mr1" data-viewport="tablet" aria-pressed="false">Tablet</button>' +
                '<button type="button" class="viewport-btn" data-viewport="mobile" aria-pressed="false">Mobile</button>' +
                '</div>' +
                '<div class="flex items-center">' +
                '<button id="btn-studio-source" type="button" class="viewport-btn mr1" title="View HTML source">Source</button>' +
                '<span id="studio-badge" class="valoric-badge gray">Empty</span>' +
                '</div></div>' +
                '<div class="flex-auto overflow-auto flex items-center justify-center pa2 pa3-ns">' +
                '<div id="studio-preview-container" class="w-100">' +
                '<div id="studio-empty" class="flex items-center justify-center h-100 tc pa4" style="min-height:360px;">' +
                '<div class="mw6 center">' +
                '<p class="f3 fw6 dark-gray mb2 lh-title">Your site appears here</p>' +
                '<p class="f5 gray lh-copy measure center">Describe your business on the left, then press Generate. Drag sections to reorder.</p>' +
                '</div></div>' +
                '<iframe id="studio-preview" class="w-100 bn bg-white dn" style="min-height:480px;" title="Site preview"></iframe>' +
                '</div></div>' +
                '</section></div>' +
                '<div id="studio-live" class="ph3 pv2 bg-white bt b--light-gray dn">' +
                '<div class="center mw8 flex items-center justify-between flex-wrap">' +
                '<span class="f6 gray mr2">Live:</span>' +
                '<a id="studio-live-link" href="#" target="_blank" class="f6 fw6 accent-glow link dim truncate mr2"></a>' +
                '<button id="btn-studio-copy" class="f7 link dim br2 ba bw1 ph2 pv1 bg-white dark-gray pointer">Copy</button>' +
                '</div></div>' +
                '</div>'
        );

        studioBindEvents();
        loadStudioRecipes();
        // Restore content fields.
        $('#studio-business').val(studio.content.business);
        $('#studio-email').val(studio.content.email);
        $('#studio-phone').val(studio.content.phone);
        $('#studio-location').val(studio.content.location);
        $('#studio-desc').val(studio.content.description);
    }

    function studioBindEvents() {
        $('#studio-desc, #studio-business, #studio-email, #studio-phone, #studio-location')
            .off('input')
            .on('input', function () {
                var $el = $(this);
                studio.content[$el.attr('id').replace('studio-', '')] = $el.val();
                clearTimeout(debounceTimer);
                debounceTimer = setTimeout(studioRender, 350);
            });

        $('#studio-recipes')
            .off('click', '.studio-recipe')
            .on('click', '.studio-recipe', function () {
                pickStudioRecipe($(this).data('id'));
            });

        $('.viewport-btn')
            .off('click')
            .on('click', function () {
                $('.viewport-btn').removeClass('active').attr('aria-pressed', 'false');
                $(this).addClass('active').attr('aria-pressed', 'true');
                var vp = $(this).data('viewport');
                $('#studio-preview-container').removeClass('device-tablet device-mobile');
                if (vp === 'tablet') $('#studio-preview-container').addClass('device-tablet');
                if (vp === 'mobile') $('#studio-preview-container').addClass('device-mobile');
            });

        $('#btn-studio-source')
            .off('click')
            .on('click', function () {
                if (!studio.html) return;
                $('#source-code-view').text(studio.html);
                $('#modal-view-source').removeClass('dn');
            });

        $('#btn-studio-publish').off('click').on('click', studioPublish);
        $('#btn-studio-copy')
            .off('click')
            .on('click', function () {
                navigator.clipboard
                    .writeText($('#studio-live-link').attr('href') || '')
                    .then(function () {
                        showToast('Live URL copied');
                    });
            });
        $('#btn-studio-logout')
            .off('click')
            .on('click', function () {
                $.ajax({
                    url: 'api.php',
                    method: 'POST',
                    contentType: 'application/json',
                    data: JSON.stringify({ action: 'logout' }),
                    success: function () {
                        currentUser = null;
                        renderNav();
                        window.location.hash = '#/studio';
                    }
                });
            });

        // Drag-and-drop on the section list.
        var $list = $('#studio-sections');
        $list.off('dragstart').on('dragstart', 'li', function (e) {
            studio.dragIndex = $(this).data('idx');
            e.originalEvent.dataTransfer.effectAllowed = 'move';
            $(this).addClass('dragging');
        });
        $list.off('dragend').on('dragend', 'li', function () {
            $(this).removeClass('dragging');
            studio.dragIndex = -1;
        });
        $list.off('dragover').on('dragover', 'li', function (e) {
            e.preventDefault();
            e.originalEvent.dataTransfer.dropEffect = 'move';
        });
        $list.off('drop').on('drop', 'li', function (e) {
            e.preventDefault();
            var to = $(this).data('idx');
            if (studio.dragIndex >= 0 && studio.dragIndex !== to) {
                studioMoveSection(studio.dragIndex, to);
            }
        });

        // Keyboard reordering: focus handle, Alt+Arrow to move.
        $list.off('keydown').on('keydown', 'li', function (e) {
            var idx = $(this).data('idx');
            if (e.altKey && (e.key === 'ArrowUp' || e.key === 'ArrowDown')) {
                e.preventDefault();
                var to = e.key === 'ArrowUp' ? idx - 1 : idx + 1;
                if (to >= 0 && to < studio.document.modules.length) {
                    studioMoveSection(idx, to);
                }
            }
        });
    }

    function loadStudioRecipes() {
        $.ajax({
            url: 'api.php',
            method: 'POST',
            contentType: 'application/json',
            data: JSON.stringify({ action: 'recipes-list' }),
            success: function (res) {
                if (!res.recipes) {
                    $('#studio-recipes').html('<p class="f7 gray">No starting points.</p>');
                    return;
                }
                var html = '';
                res.recipes.forEach(function (r) {
                    html +=
                        '<button type="button" class="studio-recipe f7 link dim br2 ba bw1 ph2 pv1 mr1 mb1 bg-white dark-gray pointer" data-id="' +
                        escapeHtml(r.id) +
                        '">' +
                        escapeHtml(r.name) +
                        '</button>';
                });
                $('#studio-recipes').html(html);
            },
            error: function () {
                $('#studio-recipes').html('<p class="f7 gray">Failed to load.</p>');
            }
        });
    }

    function pickStudioRecipe(id) {
        studio.recipeId = id;
        studio.content.description = studio.content.description || '';
        // Mark selected recipe visually.
        $('.studio-recipe')
            .removeClass('bg-accent white border-accent')
            .addClass('bg-white dark-gray');
        $('.studio-recipe[data-id="' + id + '"]')
            .removeClass('bg-white dark-gray')
            .addClass('bg-accent white border-accent');
        studioRender();
    }

    function studioRender() {
        if (!studio.recipeId) {
            studio.setStatus('Pick a starting point or describe your business.');
            return;
        }
        studio.setStatus('Generating…');
        var payload = $.extend({}, studio.content, { recipe_id: studio.recipeId });
        // If we already have modules (reorder/toggle), send them back.
        if (studio.document && studio.document.modules) {
            payload.modules = studio.document.modules;
        }
        $.ajax({
            url: 'api.php',
            method: 'POST',
            contentType: 'application/json',
            data: JSON.stringify({
                action: 'recipe-render',
                business: payload.business,
                tagline: payload.tagline,
                description: payload.description,
                email: payload.email,
                phone: payload.phone,
                location: payload.location,
                recipe_id: payload.recipe_id,
                modules: payload.modules || undefined
            }),
            success: function (res) {
                if (res.error) {
                    studio.setStatus(res.error);
                    return;
                }
                studio.document = res.document;
                studio.html = res.html;
                studio.recipe = res.recipe;
                studioShowPreview(res.html);
                studioRenderSections();
                $('#studio-badge')
                    .text(res.recipe ? res.recipe.name : 'Custom')
                    .removeClass('gray')
                    .addClass('green');
                studio.setStatus('');
            },
            error: function () {
                studio.setStatus('Generation failed. Check your connection.');
            }
        });
    }

    function studioShowPreview(html) {
        var iframe = document.getElementById('studio-preview');
        $('#studio-empty').addClass('dn');
        iframe.classList.remove('dn');
        iframe.srcdoc = html;
        currentHtml = html;
    }

    function studioRenderSections() {
        if (!studio.document || !studio.document.modules) return;
        var html = '';
        studio.document.modules.forEach(function (m, i) {
            html +=
                '<li class="studio-section flex items-center mb1 br2" data-idx="' +
                i +
                '" draggable="true" tabindex="0" role="listitem" aria-label="' +
                escapeHtml(m.type) +
                ', position ' +
                (i + 1) +
                ' of ' +
                studio.document.modules.length +
                '. Alt plus arrow keys to move.">' +
                '<span class="studio-grip mr2" aria-hidden="true">≡</span>' +
                '<span class="f6 fw5 dark-gray flex-auto truncate">' +
                escapeHtml(studioModuleLabel(m.type)) +
                '</span>' +
                '<button type="button" class="studio-move f7 link dim br2 ba bw1 ph2 pv0 ml1 bg-white dark-gray pointer" data-dir="up" data-idx="' +
                i +
                '" ' +
                (i === 0 ? 'disabled' : '') +
                ' aria-label="Move ' +
                escapeHtml(m.type) +
                ' up">↑</button>' +
                '<button type="button" class="studio-move f7 link dim br2 ba bw1 ph2 pv0 ml1 bg-white dark-gray pointer" data-dir="down" data-idx="' +
                i +
                '" ' +
                (i === studio.document.modules.length - 1 ? 'disabled' : '') +
                ' aria-label="Move ' +
                escapeHtml(m.type) +
                ' down">↓</button>' +
                '</li>';
        });
        $('#studio-sections').html(html);
        $('#studio-sections')
            .off('click', '.studio-move')
            .on('click', '.studio-move', function () {
                var idx = $(this).data('idx');
                var to = $(this).data('dir') === 'up' ? idx - 1 : idx + 1;
                studioMoveSection(idx, to);
            });
    }

    function studioModuleLabel(type) {
        return type.charAt(0).toUpperCase() + type.slice(1);
    }

    function studioMoveSection(from, to) {
        if (!studio.document || !studio.document.modules) return;
        var mods = studio.document.modules;
        if (to < 0 || to >= mods.length) return;
        var moved = mods.splice(from, 1)[0];
        mods.splice(to, 0, moved);
        // Re-render through the authoritative pipeline with reordered modules.
        studioRender();
        setTimeout(function () {
            var $li = $('#studio-sections li[data-idx="' + to + '"]');
            $li.attr('aria-label', moved.type + ', position ' + (to + 1) + ' of ' + mods.length);
            $li.focus();
        }, 50);
        studioLiveAnnounce(
            studioModuleLabel(moved.type) +
                ' moved to position ' +
                (to + 1) +
                ' of ' +
                mods.length +
                '.'
        );
    }

    function studioLiveAnnounce(msg) {
        var $l = $('#studio-live-region');
        if (!$l.length) {
            $l = $(
                '<div id="studio-live-region" class="sr-only" aria-live="polite" role="status"></div>'
            );
            $('#app').append($l);
        }
        $l.text('');
        setTimeout(function () {
            $l.text(msg);
        }, 30);
    }

    function studioPublish() {
        if (!studio.recipeId || !studio.html) {
            studio.setStatus('Generate a site first.');
            return;
        }
        studio.setStatus('Publishing…');
        $('#btn-studio-publish').prop('disabled', true).addClass('o-60');
        $.ajax({
            url: 'api.php',
            method: 'POST',
            contentType: 'application/json',
            data: JSON.stringify({
                action: 'recipe-publish',
                recipe_id: studio.recipeId,
                business: studio.content.business,
                tagline: studio.content.tagline,
                description: studio.content.description,
                email: studio.content.email,
                phone: studio.content.phone,
                location: studio.content.location,
                modules: studio.document ? studio.document.modules : undefined
            }),
            success: function (res) {
                if (res.error) {
                    studio.setStatus(res.error);
                    if (res.error.indexOf('Upgrade') !== -1 || res.error.indexOf('limit') !== -1) {
                        window.location.hash = '#/pricing';
                    }
                    return;
                }
                $('#studio-status').text('').removeClass('red gray');
                $('#studio-live-link').attr('href', res.url).text(res.url);
                $('#studio-live').removeClass('dn');
                showToast('Site is live!');
                studioLiveAnnounce('Site published. Live at ' + res.url);
            },
            error: function (xhr) {
                if (xhr.status === 401) {
                    $('#modal-register-prompt').removeClass('dn');
                } else if (xhr.status === 402) {
                    window.location.hash = '#/pricing';
                } else {
                    studio.setStatus('Publish failed.');
                }
            },
            complete: function () {
                $('#btn-studio-publish').prop('disabled', false).removeClass('o-60');
            }
        });
    }

    function studioSetStatus(msg) {
        var cls = '';
        if (msg !== '') {
            cls = msg.indexOf('failed') !== -1 ? 'red' : 'gray';
        }
        $('#studio-status').text(msg).removeClass('green').addClass(cls);
    }
    // alias used above
    studio.setStatus = studioSetStatus;

    // ── Views ────────────────────────────────────────────────────────────────

    function renderDashboard() {
        $('#app').html(
            '<section class="flex-auto overflow-y-auto pa3 pa4-ns">' +
                '<div class="center mw8">' +
                '<div class="flex items-center justify-between mb3 flex-wrap">' +
                '<div>' +
                '<h1 class="f2 f1-ns fw7 mb1 lh-title dark-gray">Dashboard</h1>' +
                '<p class="f5 gray mb3 lh-copy">Your generated sites and workspaces</p>' +
                '</div>' +
                '<a href="#/editor" class="f6 link dim br2 ba bw1 ph3 pv2 mb3 bg-accent white border-accent pointer fw6 lh-solid">Create New Site</a>' +
                '</div>' +
                '<div id="dashboard-list">' +
                '<p class="f5 gray lh-copy">Loading sites...</p>' +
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
                        '<p class="f5 red lh-copy">' + escapeHtml(res.error) + '</p>'
                    );
                    return;
                }
                if (!res.projects || res.projects.length === 0) {
                    $('#dashboard-list').html(
                        '<div class="tc pa4 pa5-ns bg-white br3 ba b--light-gray">' +
                            '<h2 class="f3 fw6 dark-gray mb2 lh-title">No sites created yet</h2>' +
                            '<p class="f5 gray mb4 lh-copy measure center">Generate your first multi-section website with deterministic styles and live preview.</p>' +
                            '<a href="#/editor" class="f5 link dim br-pill ph4 pv2 bg-accent white border-accent fw6 lh-solid">Create your first site</a>' +
                            '</div>'
                    );
                    return;
                }
                var html = '<div class="flex flex-wrap nl2 nr2">';
                res.projects.forEach(function (p) {
                    html +=
                        '<div class="w-100 w-50-m w-33-l ph2 mb3">' +
                        '<div class="bg-white pa3 pa4-ns br3 ba b--light-gray h-100 flex flex-column justify-between shadow-hover">' +
                        '<div>' +
                        '<h3 class="f4 fw6 mb2 lh-title dark-gray truncate">' +
                        escapeHtml(p.name) +
                        '</h3>' +
                        '<p class="f6 gray mb3 lh-copy">Updated: ' +
                        escapeHtml(p.updated_at || p.created_at) +
                        '</p>' +
                        '</div>' +
                        '<div class="pt2">' +
                        '<a href="#/editor?id=' +
                        p.id +
                        '" class="f6 link dim br2 ba bw1 ph3 pv1 dark-gray bg-white dib fw6 lh-solid">Open in Editor</a>' +
                        '</div></div></div>';
                });
                html += '</div>';
                $('#dashboard-list').html(html);
            },
            error: function () {
                $('#dashboard-list').html('<p class="f5 red lh-copy">Failed to load sites.</p>');
            }
        });
    }

    // ── Recipe Catalog View (Slice 1) ──────────────────────────────────────

    var catalogRecipes = [];
    var selectedRecipe = null;

    function renderCatalog() {
        $('#app').html(
            '<section class="flex-auto overflow-y-auto pa3 pa4-ns">' +
                '<div class="center mw8">' +
                '<div class="flex items-center justify-between mb3 flex-wrap">' +
                '<div>' +
                '<p class="f7 f6-ns fw7 tracked gray mb1 lh-title">RECIPE CATALOG</p>' +
                '<h1 class="f2 f1-ns fw7 mb1 lh-title dark-gray">Browse &amp; Preview</h1>' +
                '<p class="f5 gray mb3 lh-copy">Pick a recipe, describe your business, and see a live preview instantly.</p>' +
                '</div>' +
                '<a href="#/editor" class="f6 link dim br2 ba bw1 ph3 pv2 mb3 bg-accent white border-accent pointer fw6 lh-solid">Open Editor</a>' +
                '</div>' +
                '<div id="catalog-list"><p class="f5 gray lh-copy">Loading recipes...</p></div>' +
                '</div></section>' +
                '<section id="recipe-detail" class="dn">' +
                '<div class="center mw8 pa3 pa4-ns">' +
                '<div class="flex items-center justify-between mb3">' +
                '<button id="btn-back-catalog" class="f6 link dim br2 ba bw1 ph3 pv2 bg-white dark-gray pointer">&larr; Back to Recipes</button>' +
                '<span id="recipe-detail-name" class="f4 fw6 dark-gray"></span>' +
                '</div>' +
                '<div class="flex flex-wrap nl3 nr3">' +
                '<div class="w-100 w-40-l ph3 mb4 mb0-l">' +
                '<div class="bg-white pa4 br3 ba b--light-gray sticky">' +
                '<h2 class="f4 fw6 mb3 lh-title dark-gray">Describe Your Business</h2>' +
                '<div class="mb3"><label class="f6 fw6 db mb1 lh-title dark-gray" for="catalog-business">Business Name</label>' +
                '<input type="text" id="catalog-business" class="f6 w-100 pa2 ba br2 b--light-gray lh-copy" placeholder="e.g. Bella Notte"></div>' +
                '<div class="mb3"><label class="f6 fw6 db mb1 lh-title dark-gray" for="catalog-tagline">Tagline</label>' +
                '<input type="text" id="catalog-tagline" class="f6 w-100 pa2 ba br2 b--light-gray lh-copy" placeholder="e.g. Handmade pasta in Brooklyn"></div>' +
                '<div class="mb3"><label class="f6 fw6 db mb1 lh-title dark-gray" for="catalog-description">Description</label>' +
                '<textarea id="catalog-description" class="f6 w-100 pa2 ba br2 b--light-gray lh-copy" rows="3" placeholder="A cozy Italian restaurant in Brooklyn serving handmade pasta and natural wine..."></textarea></div>' +
                '<div class="mb3"><label class="f6 fw6 db mb1 lh-title dark-gray" for="catalog-email">Email (optional)</label>' +
                '<input type="email" id="catalog-email" class="f6 w-100 pa2 ba br2 b--light-gray lh-copy" placeholder="hello@example.com"></div>' +
                '<div class="mb3"><label class="f6 fw6 db mb1 lh-title dark-gray" for="catalog-phone">Phone (optional)</label>' +
                '<input type="tel" id="catalog-phone" class="f6 w-100 pa2 ba br2 b--light-gray lh-copy" placeholder="(555) 123-4567"></div>' +
                '<div class="mb3"><label class="f6 fw6 db mb1 lh-title dark-gray" for="catalog-location">Location (optional)</label>' +
                '<input type="text" id="catalog-location" class="f6 w-100 pa2 ba br2 b--light-gray lh-copy" placeholder="Brooklyn, NY"></div>' +
                '<button id="btn-preview-recipe" class="f6 w-100 link dim br2 ba bw1 ph3 pv2 bg-accent white border-accent pointer fw6 lh-solid">Generate Preview</button>' +
                '<button id="btn-publish-recipe" class="f6 w-100 link dim br2 ba bw1 ph3 pv2 mt2 bg-dark-gray white border-dark-gray pointer fw6 lh-solid dn">Publish to live URL</button>' +
                '<p id="catalog-status" class="f6 gray mt2 mb0 lh-copy"></p>' +
                '<div id="catalog-publish-result" class="mt3 dn">' +
                '<div class="bg-near-white br2 pa3 ba b--light-gray">' +
                '<p class="f7 fw6 gray mb1 lh-title">YOUR LIVE SITE</p>' +
                '<div class="flex items-center justify-between">' +
                '<a id="catalog-live-link" href="#" target="_blank" class="f6 fw6 accent-glow link dim truncate mr2"></a>' +
                '<button id="btn-copy-live-link" class="f7 link dim br2 ba bw1 ph2 pv1 bg-white dark-gray pointer">Copy</button>' +
                '</div></div></div>' +
                '</div></div>' +
                '<div class="w-100 w-60-l ph3">' +
                '<div class="bg-white br3 ba b--light-gray overflow-hidden">' +
                '<div class="flex items-center justify-between ph3 pv2 bb b--light-gray bg-near-white">' +
                '<div class="flex items-center">' +
                '<button type="button" class="catalog-viewport-btn active mr1" data-viewport="desktop">Desktop</button>' +
                '<button type="button" class="catalog-viewport-btn mr1" data-viewport="tablet">Tablet</button>' +
                '<button type="button" class="catalog-viewport-btn" data-viewport="mobile">Mobile</button>' +
                '</div>' +
                '<span id="preview-state-badge" class="f7 fw6 gray">Empty</span>' +
                '</div>' +
                '<div class="catalog-preview-wrap">' +
                '<div id="catalog-empty" class="flex items-center justify-center h-100 tc pa4" style="min-height: 400px;">' +
                '<div class="mw6 center">' +
                '<p class="f3 fw6 dark-gray mb2 lh-title">Preview</p>' +
                '<p class="f5 gray lh-copy measure center">Fill in your business details and click Generate Preview to see your site.</p>' +
                '</div></div>' +
                '<div id="catalog-loading" class="flex items-center justify-center h-100 tc pa4 dn" style="min-height: 400px;">' +
                '<div class="mw6 center">' +
                '<p class="f5 gray lh-copy">Rendering preview...</p>' +
                '</div></div>' +
                '<div id="catalog-error" class="flex items-center justify-center h-100 tc pa4 dn" style="min-height: 400px;">' +
                '<div class="mw6 center">' +
                '<p class="f5 red lh-copy" id="catalog-error-msg">Something went wrong.</p>' +
                '</div></div>' +
                '<div id="catalog-preview-container" class="dn">' +
                '<iframe id="catalog-preview" class="w-100 bn bg-white" style="min-height: 600px;"></iframe>' +
                '</div>' +
                '</div></div>' +
                '</div></div></div></section>'
        );

        // Bind events
        $('#btn-back-catalog').on('click', function () {
            $('#recipe-detail').addClass('dn');
            $('#app > section:first').removeClass('dn');
            selectedRecipe = null;
        });

        $('#btn-preview-recipe').on('click', generateRecipePreview);
        $('#btn-publish-recipe').on('click', publishRecipe);
        $('#btn-copy-live-link').on('click', function () {
            var url = $('#catalog-live-link').attr('href');
            navigator.clipboard.writeText(url).then(function () {
                showToast('Live URL copied');
            });
        });

        $('.catalog-viewport-btn').on('click', function () {
            $('.catalog-viewport-btn').removeClass('active');
            $(this).addClass('active');
            var vp = $(this).data('viewport');
            var $container = $('#catalog-preview-container');
            $container.removeClass('device-tablet device-mobile');
            if (vp === 'tablet') $container.addClass('device-tablet');
            if (vp === 'mobile') $container.addClass('device-mobile');
        });

        // Load recipes
        $.ajax({
            url: 'api.php',
            method: 'POST',
            contentType: 'application/json',
            data: JSON.stringify({ action: 'recipes-list' }),
            success: function (res) {
                if (res.error) {
                    $('#catalog-list').html(
                        '<p class="f5 red lh-copy">' + escapeHtml(res.error) + '</p>'
                    );
                    return;
                }
                catalogRecipes = res.recipes || [];
                renderCatalogList(catalogRecipes);
            },
            error: function () {
                $('#catalog-list').html('<p class="f5 red lh-copy">Failed to load recipes.</p>');
            }
        });
    }

    function renderCatalogList(recipes) {
        if (recipes.length === 0) {
            $('#catalog-list').html('<p class="f5 gray lh-copy">No recipes available.</p>');
            return;
        }

        var html = '<div class="flex flex-wrap nl2 nr2">';
        recipes.forEach(function (r) {
            var tags = (r.tags || [])
                .slice(0, 3)
                .map(function (t) {
                    return (
                        '<span class="f7 fw6 bg-near-white dark-gray ph2 pv1 br2 mr1">' +
                        escapeHtml(t) +
                        '</span>'
                    );
                })
                .join('');

            html +=
                '<div class="w-100 w-50-m w-33-l ph2 mb3">' +
                '<div class="recipe-card bg-white pa3 pa4-ns br3 ba b--light-gray h-100 flex flex-column justify-between pointer" data-id="' +
                escapeHtml(r.id) +
                '">' +
                '<div>' +
                '<h3 class="f4 fw6 mb1 lh-title dark-gray">' +
                escapeHtml(r.name) +
                '</h3>' +
                '<p class="f6 gray mb2 lh-copy">' +
                escapeHtml(r.description) +
                '</p>' +
                '<div class="flex flex-wrap">' +
                tags +
                '</div>' +
                '</div>' +
                '<div class="mt3 pt2">' +
                '<span class="f6 fw6 accent-glow">Select &rarr;</span>' +
                '</div></div></div>';
        });
        html += '</div>';
        $('#catalog-list').html(html);

        $('.recipe-card').on('click', function () {
            var id = $(this).data('id');
            selectRecipe(id);
        });
    }

    function selectRecipe(id) {
        selectedRecipe = null;
        for (var j = 0; j < catalogRecipes.length; j += 1) {
            if (catalogRecipes[j].id === id) {
                selectedRecipe = catalogRecipes[j];
                break;
            }
        }
        if (!selectedRecipe) return;

        $('#recipe-detail-name').text(selectedRecipe.name);
        $('#app > section:first').addClass('dn');
        $('#recipe-detail').removeClass('dn');

        // Reset preview state
        setPreviewState('empty');
    }

    function generateRecipePreview() {
        if (!selectedRecipe) return;

        var business = $('#catalog-business').val().trim();
        var tagline = $('#catalog-tagline').val().trim();
        var description = $('#catalog-description').val().trim();

        if (!description && !business) {
            $('#catalog-status')
                .text('Please enter a business name or description.')
                .addClass('red');
            return;
        }

        $('#catalog-status').text('').removeClass('red');
        setPreviewState('loading');

        $.ajax({
            url: 'api.php',
            method: 'POST',
            contentType: 'application/json',
            data: JSON.stringify({
                action: 'recipe-render',
                recipe_id: selectedRecipe.id,
                business: business,
                tagline: tagline,
                description: description,
                email: $('#catalog-email').val().trim(),
                phone: $('#catalog-phone').val().trim(),
                location: $('#catalog-location').val().trim()
            }),
            success: function (res) {
                if (res.error) {
                    $('#catalog-error-msg').text(res.error);
                    setPreviewState('error');
                    return;
                }
                setPreviewState('success');
                var iframe = document.getElementById('catalog-preview');
                iframe.srcdoc = res.html;
                $('#catalog-status').text('Preview ready').addClass('green');
                $('#btn-publish-recipe').removeClass('dn');
                $('#catalog-publish-result').addClass('dn');
            },
            error: function (xhr) {
                $('#catalog-error-msg').text('Request failed: ' + xhr.status);
                setPreviewState('error');
            }
        });
    }

    function publishRecipe() {
        if (!selectedRecipe) return;

        $('#btn-publish-recipe').prop('disabled', true).addClass('o-60');
        $('#catalog-status').text('Publishing...').removeClass('red').addClass('gray');

        $.ajax({
            url: 'api.php',
            method: 'POST',
            contentType: 'application/json',
            data: JSON.stringify({
                action: 'recipe-publish',
                recipe_id: selectedRecipe.id,
                business: $('#catalog-business').val().trim(),
                tagline: $('#catalog-tagline').val().trim(),
                description: $('#catalog-description').val().trim(),
                email: $('#catalog-email').val().trim(),
                phone: $('#catalog-phone').val().trim(),
                location: $('#catalog-location').val().trim()
            }),
            success: function (res) {
                if (res.error) {
                    $('#catalog-status').text(res.error).removeClass('gray').addClass('red');
                    if (res.error.indexOf('Upgrade') !== -1 || res.error.indexOf('limit') !== -1) {
                        window.location.hash = '#/pricing';
                    }
                    return;
                }
                $('#catalog-status').text('').removeClass('red gray');
                $('#catalog-live-link').attr('href', res.url).text(res.url);
                $('#catalog-publish-result').removeClass('dn');
                showToast('Site is live!');
            },
            error: function (xhr) {
                if (xhr.status === 401) {
                    $('#modal-register-prompt').removeClass('dn');
                } else if (xhr.status === 402) {
                    window.location.hash = '#/pricing';
                } else {
                    $('#catalog-status')
                        .text('Publish failed. Try again.')
                        .removeClass('gray')
                        .addClass('red');
                }
            },
            complete: function () {
                $('#btn-publish-recipe').prop('disabled', false).removeClass('o-60');
            }
        });
    }

    function setPreviewState(state) {
        $('#catalog-empty').addClass('dn');
        $('#catalog-loading').addClass('dn');
        $('#catalog-error').addClass('dn');
        $('#catalog-preview-container').addClass('dn');

        var badge = $('#preview-state-badge');
        badge.removeClass('green red').text(state);

        if (state === 'empty') {
            $('#catalog-empty').removeClass('dn');
            badge.addClass('gray');
        } else if (state === 'loading') {
            $('#catalog-loading').removeClass('dn');
            badge.addClass('gray');
        } else if (state === 'error') {
            $('#catalog-error').removeClass('dn');
            badge.addClass('red');
        } else if (state === 'success') {
            $('#catalog-preview-container').removeClass('dn');
            badge.addClass('green');
        }
    }

    function renderProjects() {
        $('#app').html(
            '<section class="flex-auto overflow-y-auto pa3 pa4-ns">' +
                '<div class="center mw8">' +
                '<div class="flex items-center justify-between mb3 flex-wrap">' +
                '<div>' +
                '<h1 class="f2 f1-ns fw7 mb1 lh-title dark-gray">Projects</h1>' +
                '<p class="f5 gray mb3 lh-copy">Manage your generated sites</p>' +
                '</div>' +
                '<a href="#/editor" class="f6 link dim br2 ba bw1 ph3 pv2 mb3 bg-accent white border-accent pointer fw6 lh-solid">New Site</a>' +
                '</div>' +
                '<input id="project-search" type="text" class="f6 w-100 pa2 ba br2 b--light-gray mb4 lh-copy" placeholder="Search projects by name...">' +
                '<div id="projects-list"><p class="f5 gray lh-copy">Loading projects...</p></div>' +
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
                    $('#projects-list').html(
                        '<p class="f5 red lh-copy">' + escapeHtml(res.error) + '</p>'
                    );
                    return;
                }
                allProjects = res.projects || [];
                renderProjectList(allProjects, allProjects);
            },
            error: function () {
                $('#projects-list').html('<p class="f5 red lh-copy">Failed to load projects.</p>');
            }
        });

        $('#project-search').on('keyup', function () {
            var q = $(this).val().toLowerCase();
            var filtered = allProjects.filter(function (p) {
                return (p.name || '').toLowerCase().includes(q);
            });
            renderProjectList(filtered, allProjects);
        });
    }

    function renderProjectList(projects, store) {
        if (projects.length === 0) {
            $('#projects-list').html(
                '<p class="f5 gray lh-copy tc pa4 bg-white br3 ba b--light-gray">No matching projects found.</p>'
            );
            return;
        }
        var html = '<div class="flex flex-wrap nl2 nr2">';
        projects.forEach(function (p) {
            html +=
                '<div class="w-100 w-50-m w-33-l ph2 mb3">' +
                '<div class="bg-white pa3 pa4-ns br3 ba b--light-gray h-100 flex flex-column justify-between shadow-hover">' +
                '<div>' +
                '<h3 class="f4 fw6 mb2 lh-title dark-gray truncate">' +
                escapeHtml(p.name) +
                '</h3>' +
                '<p class="f6 gray mb3 lh-copy">' +
                escapeHtml(p.created_at) +
                '</p>' +
                '</div>' +
                '<div class="flex pt2">' +
                '<a href="#/editor?id=' +
                p.id +
                '" class="f6 link dim br2 ba bw1 ph3 pv1 mr2 dark-gray bg-white dib fw6 lh-solid">Edit</a>' +
                '<button class="f6 link dim br2 ba bw1 ph3 pv1 bg-white red border-red pointer fw6 lh-solid btn-delete-project" data-id="' +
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
            : '<div class="trial-banner f7 fw6 tc pa2 mb3 br2 lh-copy">Free trial: ' +
              trialLeft +
              ' generations left &middot; <a href="#/register" class="white fw7 underline">Unlock unlimited</a></div>';

        var allSections = [
            'about',
            'features',
            'gallery',
            'menu',
            'pricing',
            'faq',
            'testimonials',
            'contact',
            'team',
            'hours'
        ];

        var sectionPillsHtml = allSections
            .map(function (sec) {
                return (
                    '<button type="button" class="section-pill" data-section="' +
                    sec +
                    '">' +
                    sec.charAt(0).toUpperCase() +
                    sec.slice(1) +
                    '</button>'
                );
            })
            .join('');

        $('#app').html(
            '<aside class="w-100 w-40-m w-30-l bg-white br-ns bb bb-0-ns b--light-gray overflow-y-auto pa3 pa4-ns flex-shrink-0">' +
                trialBanner +
                '<div class="mb3">' +
                '<label class="f7 fw6 db mb1 lh-title gray" style="text-transform: uppercase; letter-spacing: 0.05em;">Curated Presets</label>' +
                '<div class="flex flex-wrap nl1 nr1">' +
                '<button type="button" class="recipe-pill" data-recipe="service-launch">Service / SaaS</button>' +
                '<button type="button" class="recipe-pill" data-recipe="studio-reel">Studio Reel</button>' +
                '<button type="button" class="recipe-pill" data-recipe="product-pulse">Product Pulse</button>' +
                '<button type="button" class="recipe-pill" data-recipe="shop-front">Shop Front</button>' +
                '<button type="button" class="recipe-pill" data-recipe="bistro-signal">Bistro Signal</button>' +
                '</div></div>' +
                '<div class="mb3">' +
                '<label class="f6 fw6 db mb1 lh-title dark-gray" for="input-archetype">Business Type</label>' +
                '<select id="input-archetype" class="f6 w-100 pa2 ba br2 b--light-gray bg-white dark-gray lh-copy">' +
                '<option value="restaurant">Restaurant / Cafe</option>' +
                '<option value="shop">Shop / Store</option>' +
                '<option value="portfolio">Portfolio / Creative</option>' +
                '<option value="service">Service / Agency</option>' +
                '<option value="landing">Landing Page / SaaS</option>' +
                '</select></div>' +
                '<div class="mb3">' +
                '<label class="f6 fw6 db mb1 lh-title dark-gray" for="input-prompt">Describe Your Business</label>' +
                '<textarea id="input-prompt" class="f6 w-100 pa2 ba br2 b--light-gray lh-copy dark-gray" rows="3" placeholder="A cozy Italian restaurant in Brooklyn...">' +
                (currentUser ? '' : 'A modern SaaS startup that helps teams collaborate') +
                '</textarea>' +
                '</div>' +
                '<button id="btn-generate" class="f6 w-100 link dim br2 ba bw1 ph3 pv2 mb3 bg-accent white border-accent pointer fw6 lh-solid flex items-center justify-center">' +
                '<span class="mr2">Generate Site</span><kbd class="valoric-kbd" style="background: rgba(255,255,255,0.25); color: #fff; border: 0;">⌘↵</kbd>' +
                '</button>' +
                '<div class="flex mb3">' +
                '<button id="btn-save-project" class="f6 w-50 link dim br2 ba bw1 ph3 pv2 mr1 bg-white dark-gray pointer fw6 lh-solid">' +
                (currentUser
                    ? 'Save <span class="f7 gray">(⌘S)</span>'
                    : 'Save <span class="f7 gray">(free)</span>') +
                '</button>' +
                '<button id="btn-export" class="f6 w-50 link dim br2 ba bw1 ph3 pv2 ml1 bg-white dark-gray pointer fw6 lh-solid">Export</button>' +
                '</div>' +
                '<div class="bb b--light-gray mb3"></div>' +
                '<div id="params-panel" class="dn">' +
                '<h3 class="f6 fw6 mb3 lh-title dark-gray">Site Parameters</h3>' +
                '<div class="mb2"><label class="f7 fw6 db mb1 lh-title dark-gray" for="param-business">Business Name</label>' +
                '<input type="text" id="param-business" class="f7 w-100 pa2 ba br2 b--light-gray lh-copy"></div>' +
                '<div class="mb2"><label class="f7 fw6 db mb1 lh-title dark-gray" for="param-tagline">Tagline</label>' +
                '<input type="text" id="param-tagline" class="f7 w-100 pa2 ba br2 b--light-gray lh-copy"></div>' +
                '<div class="mb2">' +
                '<label class="f7 fw6 db mb1 lh-title dark-gray">Active Sections (Click to Toggle)</label>' +
                '<div id="section-toggles" class="flex flex-wrap nl1 nr1 mb2">' +
                sectionPillsHtml +
                '</div></div>' +
                '<div class="mb2"><label class="f7 fw6 db mb1 lh-title dark-gray" for="param-palette">Palette</label>' +
                '<select id="param-palette" class="f7 w-100 pa2 ba br2 b--light-gray bg-white lh-copy">' +
                '<option value="ocean">Ocean</option><option value="forest">Forest</option>' +
                '<option value="sunset">Sunset</option><option value="mono">Mono (Minimal / Notion-style)</option>' +
                '<option value="earth">Earth</option></select></div>' +
                '<div class="mb2"><label class="f7 fw6 db mb1 lh-title dark-gray" for="param-tone">Tone</label>' +
                '<select id="param-tone" class="f7 w-100 pa2 ba br2 b--light-gray bg-white lh-copy">' +
                '<option value="professional">Professional</option><option value="friendly">Friendly</option>' +
                '<option value="playful">Playful</option><option value="minimal">Minimal</option></select></div>' +
                '<div class="mb2"><label class="f7 fw6 db mb1 lh-title dark-gray" for="param-hero">Hero Style</label>' +
                '<select id="param-hero" class="f7 w-100 pa2 ba br2 b--light-gray bg-white lh-copy">' +
                '<option value="gradient">Gradient</option><option value="solid">Solid</option>' +
                '<option value="image">Image</option></select></div>' +
                '<div class="mb2"><label class="f7 fw6 db mb1 lh-title dark-gray" for="param-cta">CTA Text</label>' +
                '<input type="text" id="param-cta" class="f7 w-100 pa2 ba br2 b--light-gray lh-copy"></div>' +
                '<div class="mb2"><label class="f7 fw6 db mb1 lh-title dark-gray" for="param-email">Email</label>' +
                '<input type="email" id="param-email" class="f7 w-100 pa2 ba br2 b--light-gray lh-copy"></div>' +
                '<div class="mb2"><label class="f7 fw6 db mb1 lh-title dark-gray" for="param-phone">Phone</label>' +
                '<input type="tel" id="param-phone" class="f7 w-100 pa2 ba br2 b--light-gray lh-copy"></div>' +
                '<div class="mb2"><label class="f7 fw6 db mb1 lh-title dark-gray" for="param-location">Location</label>' +
                '<input type="text" id="param-location" class="f7 w-100 pa2 ba br2 b--light-gray lh-copy"></div>' +
                '<div class="bb b--light-gray mb3 mt3"></div>' +
                '<label class="f7 fw6 db mb1 lh-title dark-gray" for="input-refine">Refine with AI</label>' +
                '<textarea id="input-refine" class="f7 w-100 pa2 ba br2 b--light-gray lh-copy" rows="2" placeholder="Make it more formal..."></textarea>' +
                '<button id="btn-refine" class="f6 w-100 link dim br2 ba bw1 ph3 pv2 mt2 bg-white dark-gray pointer fw6 lh-solid">Apply Refinement</button>' +
                '</div>' +
                '<div id="status" class="f6 gray mt3 lh-copy"></div>' +
                '</aside>' +
                '<section class="flex-auto bg-near-white editor-preview overflow-hidden flex flex-column">' +
                '<div class="viewport-bar flex items-center justify-between flex-wrap">' +
                '<div class="flex items-center">' +
                '<button type="button" class="viewport-btn active mr1" data-viewport="desktop">Desktop</button>' +
                '<button type="button" class="viewport-btn mr1" data-viewport="tablet">Tablet (768px)</button>' +
                '<button type="button" class="viewport-btn" data-viewport="mobile">Mobile (375px)</button>' +
                '</div>' +
                '<div class="flex items-center">' +
                '<button id="btn-copy-html" type="button" class="viewport-btn mr1" title="Copy rendered HTML">Copy HTML</button>' +
                '<button id="btn-view-source" type="button" class="viewport-btn mr1" title="View Source Code (⌘U)">View Code</button>' +
                '<span class="valoric-badge" style="background: rgba(34,197,94,0.12); color: #16a34a;">● Synced</span>' +
                '</div>' +
                '</div>' +
                '<div class="flex-auto overflow-auto flex items-center justify-center pa2">' +
                '<div id="editor-empty" class="flex items-center justify-center h-100 tc pa4">' +
                '<div class="mw6 center">' +
                '<p class="f3 fw6 dark-gray mb2 lh-title">Live Site Preview</p>' +
                '<p class="f5 gray lh-copy measure center">Describe your business or choose a preset to view your live multi-section website.</p>' +
                '</div></div>' +
                '<div id="preview-container" class="preview-canvas w-100 h-100 dn">' +
                '<iframe id="preview" class="w-100 h-100 bn bg-white"></iframe>' +
                '</div>' +
                '</div>' +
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
            '<section class="flex-auto flex items-center justify-center pa3 pa4-ns overflow-y-auto">' +
                '<div class="bg-white pa4 pa5-ns br3 ba b--light-gray mw6 w-100 shadow-5">' +
                '<h1 class="f2 fw7 tc mb2 lh-title dark-gray">Login</h1>' +
                '<p class="f6 gray tc mb4 lh-copy">Welcome back to Valoric Studio</p>' +
                '<div id="login-error" class="f6 red mb3 pa2 bg-washed-red ba b--red br2 dn lh-copy"></div>' +
                '<div class="mb3"><label class="f6 fw6 db mb1 lh-title dark-gray">Email</label>' +
                '<input type="email" id="login-email" class="f6 w-100 pa2 ba br2 b--light-gray lh-copy"></div>' +
                '<div class="mb3"><label class="f6 fw6 db mb1 lh-title dark-gray">Password</label>' +
                '<input type="password" id="login-password" class="f6 w-100 pa2 ba br2 b--light-gray lh-copy"></div>' +
                '<button id="btn-login" class="f6 w-100 link dim br2 ba bw1 ph3 pv2 bg-dark-gray white pointer lh-solid fw6">Login</button>' +
                '<p class="f6 tc mt4 lh-copy gray">No account? <a href="#/register" class="link dim dark-gray fw6 underline">Register free</a></p>' +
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
            '<section class="flex-auto flex items-center justify-center pa3 pa4-ns overflow-y-auto">' +
                '<div class="bg-white pa4 pa5-ns br3 ba b--light-gray mw6 w-100 shadow-5">' +
                '<h1 class="f2 fw7 tc mb2 lh-title dark-gray">Create Account</h1>' +
                '<p class="f6 gray tc mb4 lh-copy">Save your sites and unlock unlimited generations</p>' +
                '<div id="register-error" class="f6 red mb3 pa2 bg-washed-red ba b--red br2 dn lh-copy"></div>' +
                '<div class="mb3"><label class="f6 fw6 db mb1 lh-title dark-gray">Email</label>' +
                '<input type="email" id="register-email" class="f6 w-100 pa2 ba br2 b--light-gray lh-copy"></div>' +
                '<div class="mb3"><label class="f6 fw6 db mb1 lh-title dark-gray">Password</label>' +
                '<input type="password" id="register-password" class="f6 w-100 pa2 ba br2 b--light-gray lh-copy" placeholder="At least 8 characters"></div>' +
                '<button id="btn-register" class="f6 w-100 link dim br2 ba bw1 ph3 pv2 bg-accent white border-accent pointer lh-solid fw6">Create Account</button>' +
                '<p class="f6 tc mt4 lh-copy gray">Have an account? <a href="#/login" class="link dim dark-gray fw6 underline">Login</a></p>' +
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
            '<section class="flex-auto overflow-y-auto pa3 pa4-ns">' +
                '<div class="center mw8 tc">' +
                '<p class="f7 f6-ns fw7 tracked gray mb2 lh-title">TRANSPARENT PLANS</p>' +
                '<h1 class="f2 f1-ns fw7 mb2 lh-title dark-gray">Pricing Plans</h1>' +
                '<p class="f5 f4-ns gray mb4 mb5-ns lh-copy measure center">Simple tiers for every business size. Cancel anytime.</p>' +
                '</div>' +
                '<div class="center mw8 flex flex-wrap justify-center nl2 nr2">' +
                '<div class="w-100 w-50-m w-33-l ph2 mb4">' +
                '<div class="pricing-card bg-near-white pa4 br3 ba b--light-gray tc h-100 flex flex-column justify-between">' +
                '<div>' +
                '<h3 class="f3 fw6 mb2 lh-title dark-gray">Starter</h3>' +
                '<p class="f1 fw7 mb1 lh-title dark-gray">$9<span class="f5 gray">/mo</span></p>' +
                '<p class="f6 gray mb4 lh-copy">3 saved sites</p>' +
                '<ul class="list pl0 f5 lh-copy mb4 tc gray">' +
                '<li class="mb2">3 sites</li><li class="mb2">All section types</li>' +
                '<li class="mb2">Export HTML</li><li class="mb2">All palettes &amp; tones</li></ul>' +
                '</div>' +
                '<button class="f6 link dim br2 ba bw1 ph3 pv2 w-100 bg-white dark-gray pointer fw6 lh-solid btn-subscribe" data-tier="starter">Choose Starter</button>' +
                '</div></div>' +
                '<div class="w-100 w-50-m w-33-l ph2 mb4">' +
                '<div class="pricing-card bg-white pa4 br3 ba bw2 b--accent tc h-100 relative flex flex-column justify-between">' +
                '<span class="popular-badge f7 fw7">POPULAR</span>' +
                '<div>' +
                '<h3 class="f3 fw6 mb2 lh-title dark-gray">Pro</h3>' +
                '<p class="f1 fw7 mb1 lh-title dark-gray">$29<span class="f5 gray">/mo</span></p>' +
                '<p class="f6 gray mb4 lh-copy">25 saved sites</p>' +
                '<ul class="list pl0 f5 lh-copy mb4 tc gray">' +
                '<li class="mb2">25 sites</li><li class="mb2">Priority LLM generation</li>' +
                '<li class="mb2">Save &amp; manage projects</li><li class="mb2">All palettes &amp; tones</li></ul>' +
                '</div>' +
                '<button class="f6 link dim br2 ba bw1 ph3 pv2 w-100 bg-accent white border-accent pointer fw6 lh-solid btn-subscribe" data-tier="pro">Choose Pro</button>' +
                '</div></div>' +
                '<div class="w-100 w-50-m w-33-l ph2 mb4">' +
                '<div class="pricing-card bg-near-white pa4 br3 ba b--light-gray tc h-100 flex flex-column justify-between">' +
                '<div>' +
                '<h3 class="f3 fw6 mb2 lh-title dark-gray">Agency</h3>' +
                '<p class="f1 fw7 mb1 lh-title dark-gray">$79<span class="f5 gray">/mo</span></p>' +
                '<p class="f6 gray mb4 lh-copy">Unlimited saved sites</p>' +
                '<ul class="list pl0 f5 lh-copy mb4 tc gray">' +
                '<li class="mb2">Unlimited sites</li><li class="mb2">White-label export</li>' +
                '<li class="mb2">Custom branding</li><li class="mb2">Priority support</li></ul>' +
                '</div>' +
                '<button class="f6 link dim br2 ba bw1 ph3 pv2 w-100 bg-dark-gray white border-dark-gray pointer fw6 lh-solid btn-subscribe" data-tier="agency">Choose Agency</button>' +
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
        $('#btn-generate').off('click').on('click', generateSite);
        $('#btn-refine').off('click').on('click', refineSite);
        $('#btn-save-project').off('click').on('click', saveProject);
        $('#btn-export').off('click').on('click', exportSite);
        $('#btn-copy-html').off('click').on('click', copyHtmlToClipboard);
        $('#btn-view-source').off('click').on('click', openViewSource);

        $('.viewport-btn')
            .off('click')
            .on('click', function () {
                $('.viewport-btn').removeClass('active');
                $(this).addClass('active');
                var vp = $(this).data('viewport');
                setViewport(vp);
            });

        // Quick Recipe presets
        $('.recipe-pill')
            .off('click')
            .on('click', function () {
                var recipeId = $(this).data('recipe');
                applyRecipePreset(recipeId);
            });

        // Section toggle pills
        $('#section-toggles')
            .off('click', '.section-pill')
            .on('click', '.section-pill', function () {
                var $pill = $(this);
                var sec = $pill.data('section');
                if (!params) return;

                var currentSections = params.sections || [];
                var idx = currentSections.indexOf(sec);
                if (idx === -1) {
                    currentSections.push(sec);
                    $pill.addClass('active');
                } else {
                    if (currentSections.length <= 1) {
                        showToast('At least one section is required.');
                        return;
                    }
                    currentSections.splice(idx, 1);
                    $pill.removeClass('active');
                }
                params.sections = currentSections;
                collectAndRender();
            });

        $('#params-panel')
            .off('change keyup', 'input, select')
            .on('change keyup', 'input, select', function () {
                clearTimeout(debounceTimer);
                debounceTimer = setTimeout(collectAndRender, 300);
            });
    }

    function setViewport(vp) {
        var $pc = $('#preview-container');
        $pc.removeClass('device-tablet device-mobile');
        if (vp === 'tablet') {
            $pc.addClass('device-tablet');
            showToast('Viewport: Tablet (768px)');
        } else if (vp === 'mobile') {
            $pc.addClass('device-mobile');
            showToast('Viewport: Mobile (375px)');
        } else {
            showToast('Viewport: Desktop (100%)');
        }
    }

    function applyRecipePreset(recipeId) {
        var presets = {
            'service-launch': {
                archetype: 'service',
                prompt: 'A modern B2B SaaS platform that automates operational workflows for engineering teams.',
                business: 'Valoric Systems',
                tagline: 'Deterministic engineering for fast teams.',
                palette: 'ocean',
                tone: 'professional',
                hero: 'gradient',
                sections: ['about', 'features', 'pricing', 'faq', 'contact'],
                cta: 'Start Free Trial'
            },
            'studio-reel': {
                archetype: 'portfolio',
                prompt: 'An avant-garde editorial design studio crafting bespoke digital artifacts and brand identities.',
                business: 'Atelier Monochrome',
                tagline: 'Form follows purpose. Pure editorial precision.',
                palette: 'mono',
                tone: 'minimal',
                hero: 'solid',
                sections: ['about', 'gallery', 'contact'],
                cta: 'Explore Portfolio'
            },
            'product-pulse': {
                archetype: 'landing',
                prompt: 'Next-generation AI devtool for high-velocity software engineering pairs.',
                business: 'Pulse AI',
                tagline: 'Ship client-grade code at the speed of thought.',
                palette: 'sunset',
                tone: 'playful',
                hero: 'gradient',
                sections: ['about', 'features', 'testimonials', 'contact'],
                cta: 'Get Early Access'
            },
            'shop-front': {
                archetype: 'shop',
                prompt: 'Curated specialty goods and artisanal leather accessories built to last a lifetime.',
                business: 'Heritage Goods',
                tagline: 'Artisan craftsmanship and timeless essentials.',
                palette: 'earth',
                tone: 'professional',
                hero: 'gradient',
                sections: ['about', 'features', 'gallery', 'testimonials', 'contact'],
                cta: 'Shop Collection'
            },
            'bistro-signal': {
                archetype: 'restaurant',
                prompt: 'A warm wood-fired Italian trattoria and natural wine bar in Soho.',
                business: 'Trattoria Bella',
                tagline: 'Handmade pasta, wood-fired hearth, natural wine.',
                palette: 'earth',
                tone: 'friendly',
                hero: 'image',
                sections: ['about', 'menu', 'gallery', 'hours', 'contact'],
                cta: 'Reserve a Table'
            }
        };

        var p = presets[recipeId];
        if (!p) return;

        $('#input-archetype').val(p.archetype);
        $('#input-prompt').val(p.prompt);
        params = { ...p };
        populateParams(params);

        $('#params-panel').removeClass('dn').addClass('db');
        $('#editor-empty').addClass('dn');
        $('#preview-container').removeClass('dn');

        collectAndRender();
        showToast('Applied Preset: ' + p.business);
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
            $('.trial-banner').html(
                'Free trial: ' +
                    getTrialLeft() +
                    ' generations left &middot; <a href="#/register" class="white">Unlock unlimited</a>'
            );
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
                $('#preview-container').removeClass('dn');
                setStatus(
                    'Generated: ' + res.archetype + ' &middot; Live preview ready',
                    'success'
                );
                showToast('Site generated successfully!');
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
                showToast('Site refined successfully!');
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
            $('#modal-register-prompt').removeClass('dn');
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
                showToast('Project saved to workspace');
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
                $('#editor-empty').addClass('dn');
                $('#preview-container').removeClass('dn');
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
                showToast('Downloaded HTML export');
            }
        });
    }

    function copyHtmlToClipboard() {
        if (!currentHtml) {
            showToast('Generate a site first!');
            return;
        }
        if (navigator.clipboard && navigator.clipboard.writeText) {
            navigator.clipboard.writeText(currentHtml).then(function () {
                showToast('HTML copied to clipboard!');
            });
        } else {
            var ta = document.createElement('textarea');
            ta.value = currentHtml;
            document.body.appendChild(ta);
            ta.select();
            document.execCommand('copy');
            document.body.removeChild(ta);
            showToast('HTML copied to clipboard!');
        }
    }

    function openViewSource() {
        if (!currentHtml) {
            showToast('Generate a site first!');
            return;
        }
        $('#source-code-view').text(currentHtml);
        $('#modal-view-source').removeClass('dn');
    }

    // ── Global Events ────────────────────────────────────────────────────────
    function bindGlobalEvents() {
        if (savedKey) $('#setting-key').val(savedKey);
        $('#setting-provider').val(savedProvider);

        // Cookie banner handling
        if (!localStorage.getItem('valoric_cookie_consent')) {
            $('#cookie-banner').removeClass('dn');
        }

        $('#btn-accept-cookies').on('click', function () {
            localStorage.setItem('valoric_cookie_consent', 'accepted');
            $('#cookie-banner').addClass('dn');
        });

        $('#btn-save-key').on('click', function () {
            savedKey = $('#setting-key').val().trim();
            savedProvider = $('#setting-provider').val();
            localStorage.setItem('valoric_key', savedKey);
            localStorage.setItem('valoric_provider', savedProvider);
            $('#modal-settings').addClass('dn');
            setStatus('Key saved locally.', 'success');
            showToast('API Key saved locally');
        });

        $('#btn-close-modal, #btn-close-settings-x').on('click', function () {
            $('#modal-settings').addClass('dn');
        });

        $('#btn-close-source, #btn-close-source-x').on('click', function () {
            $('#modal-view-source').addClass('dn');
        });

        $('#btn-copy-source-code').on('click', function () {
            copyHtmlToClipboard();
        });

        $('#btn-dismiss-register').on('click', function () {
            $('#modal-register-prompt').addClass('dn');
        });

        // Close on backdrop click
        $('.valoric-modal-backdrop').on('click', function (e) {
            if (e.target === this) {
                $(this).addClass('dn');
            }
        });
    }

    function openSettings() {
        $('#modal-settings').removeClass('dn');
    }

    // ── Command Palette (Linear / Ivan Zhao craft standard) ──────────────────
    var commands = [
        {
            group: 'Actions',
            name: 'Generate Site',
            shortcut: '⌘↵',
            icon: '✨',
            run: function () {
                window.location.hash = '#/editor';
                setTimeout(function () {
                    $('#btn-generate').click();
                }, 100);
            }
        },
        {
            group: 'Actions',
            name: 'Save Project',
            shortcut: '⌘S',
            icon: '💾',
            run: function () {
                saveProject();
            }
        },
        {
            group: 'Actions',
            name: 'Export HTML File',
            shortcut: '',
            icon: '⬇️',
            run: function () {
                exportSite();
            }
        },
        {
            group: 'Actions',
            name: 'Copy HTML to Clipboard',
            shortcut: '',
            icon: '📋',
            run: function () {
                copyHtmlToClipboard();
            }
        },
        {
            group: 'Actions',
            name: 'View HTML Source Code',
            shortcut: '⌘U',
            icon: '👁️',
            run: function () {
                openViewSource();
            }
        },
        {
            group: 'Navigation',
            name: 'Browse Recipe Catalog',
            shortcut: 'G R',
            icon: '📐',
            run: function () {
                window.location.hash = '#/recipes';
            }
        },
        {
            group: 'Navigation',
            name: 'Go to Dashboard',
            shortcut: 'G D',
            icon: '📊',
            run: function () {
                window.location.hash = '#/dashboard';
            }
        },
        {
            group: 'Navigation',
            name: 'Go to Projects',
            shortcut: 'G P',
            icon: '📁',
            run: function () {
                window.location.hash = '#/projects';
            }
        },
        {
            group: 'Navigation',
            name: 'Go to Editor',
            shortcut: 'G E',
            icon: '✏️',
            run: function () {
                window.location.hash = '#/editor';
            }
        },
        {
            group: 'Navigation',
            name: 'Go to Pricing',
            shortcut: 'G $',
            icon: '💳',
            run: function () {
                window.location.hash = '#/pricing';
            }
        },
        {
            group: 'Viewports',
            name: 'Switch to Desktop View',
            shortcut: '100%',
            icon: '🖥️',
            run: function () {
                setViewport('desktop');
            }
        },
        {
            group: 'Viewports',
            name: 'Switch to Tablet View (768px)',
            shortcut: '768px',
            icon: '📱',
            run: function () {
                setViewport('tablet');
            }
        },
        {
            group: 'Viewports',
            name: 'Switch to Mobile View (375px)',
            shortcut: '375px',
            icon: '📱',
            run: function () {
                setViewport('mobile');
            }
        },
        {
            group: 'Presets',
            name: 'Preset: Service Launch (B2B SaaS)',
            shortcut: '',
            icon: '🚀',
            run: function () {
                window.location.hash = '#/editor';
                setTimeout(function () {
                    applyRecipePreset('service-launch');
                }, 100);
            }
        },
        {
            group: 'Presets',
            name: 'Preset: Studio Reel (Minimal Editorial)',
            shortcut: '',
            icon: '🎨',
            run: function () {
                window.location.hash = '#/editor';
                setTimeout(function () {
                    applyRecipePreset('studio-reel');
                }, 100);
            }
        },
        {
            group: 'Presets',
            name: 'Preset: Product Pulse (Modern Startup)',
            shortcut: '',
            icon: '⚡',
            run: function () {
                window.location.hash = '#/editor';
                setTimeout(function () {
                    applyRecipePreset('product-pulse');
                }, 100);
            }
        },
        {
            group: 'Settings',
            name: 'Configure AI Provider & API Key',
            shortcut: '⌘,',
            icon: '🔑',
            run: function () {
                openSettings();
            }
        }
    ];

    var selectedCmdIndex = 0;
    var filteredCommands = [];

    function initCommandPalette() {
        $('#cmd-search').on('input', function () {
            var q = $(this).val().toLowerCase().trim();
            renderCommandList(q);
        });

        $('#cmd-search').on('keydown', function (e) {
            if (e.key === 'ArrowDown') {
                e.preventDefault();
                selectedCmdIndex = Math.min(selectedCmdIndex + 1, filteredCommands.length - 1);
                highlightSelectedCmd();
            } else if (e.key === 'ArrowUp') {
                e.preventDefault();
                selectedCmdIndex = Math.max(selectedCmdIndex - 1, 0);
                highlightSelectedCmd();
            } else if (e.key === 'Enter') {
                e.preventDefault();
                if (filteredCommands[selectedCmdIndex]) {
                    executeCommand(filteredCommands[selectedCmdIndex]);
                }
            } else if (e.key === 'Escape') {
                closeCommandPalette();
            }
        });

        $('#cmd-results').on('click', '.cmd-item', function () {
            var idx = $(this).data('index');
            if (filteredCommands[idx]) {
                executeCommand(filteredCommands[idx]);
            }
        });
    }

    function openCommandPalette() {
        $('#modal-command-palette').removeClass('dn');
        $('#cmd-search').val('').focus();
        selectedCmdIndex = 0;
        renderCommandList('');
    }

    function closeCommandPalette() {
        $('#modal-command-palette').addClass('dn');
    }

    function executeCommand(cmd) {
        closeCommandPalette();
        if (typeof cmd.run === 'function') {
            cmd.run();
        }
    }

    function renderCommandList(query) {
        filteredCommands = commands.filter(function (c) {
            if (!query) return true;
            return c.name.toLowerCase().includes(query) || c.group.toLowerCase().includes(query);
        });

        selectedCmdIndex = 0;
        var $res = $('#cmd-results');
        $res.empty();

        if (filteredCommands.length === 0) {
            $res.html('<p class="f6 gray pa3 tc ma0">No matching commands found.</p>');
            return;
        }

        var currentGroup = '';
        var html = '';

        filteredCommands.forEach(function (c, idx) {
            if (c.group !== currentGroup) {
                currentGroup = c.group;
                html += '<div class="cmd-group-title">' + escapeHtml(currentGroup) + '</div>';
            }
            var isSel = idx === selectedCmdIndex ? ' selected' : '';
            html +=
                '<div class="cmd-item' +
                isSel +
                '" data-index="' +
                idx +
                '">' +
                '<div class="flex items-center">' +
                '<span class="mr2">' +
                c.icon +
                '</span>' +
                '<span class="fw5 dark-gray">' +
                escapeHtml(c.name) +
                '</span>' +
                '</div>' +
                (c.shortcut
                    ? '<kbd class="valoric-kbd">' + escapeHtml(c.shortcut) + '</kbd>'
                    : '') +
                '</div>';
        });

        $res.html(html);
    }

    function highlightSelectedCmd() {
        $('#cmd-results .cmd-item').removeClass('selected');
        $('#cmd-results .cmd-item[data-index="' + selectedCmdIndex + '"]').addClass('selected');
    }

    // ── Toast System ─────────────────────────────────────────────────────────
    var toastTimer = null;
    function showToast(msg, duration) {
        var $t = $('#valoric-toast');
        $('#toast-message').text(msg);
        $t.removeClass('dn');
        clearTimeout(toastTimer);
        toastTimer = setTimeout(function () {
            $t.addClass('dn');
        }, duration || 2200);
    }

    // ── Helpers ──────────────────────────────────────────────────────────────

    function renderPreview(html) {
        currentHtml = html || '';
        var iframe = document.getElementById('preview');
        if (!iframe) return;
        document.getElementById('editor-empty').classList.add('dn');
        var container = document.getElementById('preview-container');
        if (container) container.classList.remove('dn');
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

        var activeSections = p.sections || ['about', 'contact'];
        $('#section-toggles .section-pill').each(function () {
            var sec = $(this).data('section');
            if (activeSections.indexOf(sec) !== -1) {
                $(this).addClass('active');
            } else {
                $(this).removeClass('active');
            }
        });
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

    // Keyboard shortcuts (Linear / Notion ergonomics)
    $(document).on('keydown', function (e) {
        // ⌘K or Ctrl+K: Command Palette
        if ((e.metaKey || e.ctrlKey) && (e.key === 'k' || e.key === 'K')) {
            e.preventDefault();
            openCommandPalette();
            return;
        }
        // ⌘S or Ctrl+S: Save Project
        if ((e.metaKey || e.ctrlKey) && (e.key === 's' || e.key === 'S')) {
            e.preventDefault();
            saveProject();
            return;
        }
        // ⌘U or Ctrl+U: View HTML Source
        if ((e.metaKey || e.ctrlKey) && (e.key === 'u' || e.key === 'U')) {
            e.preventDefault();
            openViewSource();
            return;
        }
        // ⌘Enter or Ctrl+Enter: Generate Site
        if ((e.metaKey || e.ctrlKey) && e.key === 'Enter') {
            e.preventDefault();
            $('#btn-generate').click();
            return;
        }
        // Escape: Close all modals & command palette
        if (e.key === 'Escape') {
            $('.valoric-modal-backdrop').addClass('dn');
        }
    });
})(jQuery);
