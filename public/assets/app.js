// b2b/public/assets/app.js — jQuery frontend. BYOK, deterministic, levelsio-style.

$(function () {
  var params = null;
  var debounceTimer = null;

  // Load saved key
  var savedKey = localStorage.getItem('valoric_key');
  var savedProvider = localStorage.getItem('valoric_provider') || 'openai';
  if (savedKey) $('#setting-key').val(savedKey);
  $('#setting-provider').val(savedProvider);

  // Generate
  $('#btn-generate').on('click', function () {
    var prompt = $('#input-prompt').val().trim();
    if (!prompt) {
      setStatus('Describe your business first.', 'error');
      return;
    }

    var key = savedKey || '';
    var provider = savedProvider;
    var archetype = $('#input-archetype').val();

    setStatus('Generating...', 'loading');
    $('#btn-generate').prop('disabled', true).addClass('o-60');

    $.ajax({
      url: 'api.php',
      method: 'POST',
      contentType: 'application/json',
      data: JSON.stringify({
        action: 'generate',
        prompt: prompt,
        key: key,
        provider: provider,
        archetype: archetype
      }),
      success: function (res) {
        if (res.error) {
          setStatus(res.error, 'error');
          $('#btn-generate').prop('disabled', false).removeClass('o-60');
          return;
        }
        params = res.params;
        renderPreview(res.html);
        populateParams(params);
        $('#params-panel').removeClass('dn').addClass('db');
        setStatus('Generated: ' + res.archetype, 'success');
      },
      error: function (xhr) {
        setStatus('Request failed: ' + xhr.status, 'error');
      },
      complete: function () {
        $('#btn-generate').prop('disabled', false).removeClass('o-60');
      }
    });
  });

  // Refine
  $('#btn-refine').on('click', function () {
    var instruction = $('#input-refine').val().trim();
    if (!instruction) return;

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
  });

  // Param change → re-render (debounced)
  $('#params-panel').on('change keyup', 'input, select', function () {
    clearTimeout(debounceTimer);
    debounceTimer = setTimeout(function () {
      collectAndRender();
    }, 300);
  });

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
      },
      error: function () {
        setStatus('Render failed.', 'error');
      }
    });
  }

  function renderPreview(html) {
    var iframe = document.getElementById('preview');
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

  // Settings modal
  $('#btn-settings').on('click', function () {
    $('#modal-settings').removeClass('dn').addClass('flex');
  });
  $('#btn-close-modal').on('click', function () {
    $('#modal-settings').addClass('dn').removeClass('flex');
  });
  $('#btn-save-key').on('click', function () {
    savedKey = $('#setting-key').val().trim();
    savedProvider = $('#setting-provider').val();
    localStorage.setItem('valoric_key', savedKey);
    localStorage.setItem('valoric_provider', savedProvider);
    $('#modal-settings').addClass('dn').removeClass('flex');
    setStatus('Key saved locally.', 'success');
  });

  // Export
  $('#btn-export').on('click', function () {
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
        a.download = (params.business || 'site').toLowerCase().replace(/\s+/g, '-') + '.html';
        a.click();
        URL.revokeObjectURL(url);
        setStatus('Exported.', 'success');
      }
    });
  });

  function setStatus(msg, type) {
    $('#status').text(msg).removeClass('error success loading').addClass(type || '');
  }

  // Keyboard shortcut: Cmd+Enter to generate
  $(document).on('keydown', function (e) {
    if ((e.metaKey || e.ctrlKey) && e.key === 'Enter') {
      $('#btn-generate').click();
    }
  });
});
