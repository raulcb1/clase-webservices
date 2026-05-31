/* =============================================
   app.js — Lógica del cliente (vanilla JS)
   ============================================= */

document.addEventListener('DOMContentLoaded', function () {

  /* ================================================
     1. RESALTADO DE SINTAXIS en bloques editables
     Al editar el código con contenteditable, el
     resaltado se pierde. Lo restauramos al perder
     el foco (blur) en el bloque <pre>.
     ================================================ */
  document.querySelectorAll('pre[contenteditable]').forEach(function (pre) {
    var code = pre.querySelector('code');
    if (!code) return;

    // Al perder el foco, vuelve a aplicar el resaltado de sintaxis
    pre.addEventListener('blur', function () {
      // Guarda el texto plano que escribió el alumno
      var plain = pre.innerText;
      code.textContent = plain; // Resetea el HTML para que hljs procese texto limpio
      hljs.highlightElement(code); // Re-aplica el resaltado de Highlight.js
    });

    // Indicador visual al enfocar
    pre.addEventListener('focus', function () {
      pre.style.outline = '2px solid rgba(59,130,246,.5)';
      pre.style.outlineOffset = '-2px';
    });
    pre.addEventListener('blur', function () {
      pre.style.outline = '';
    });
  });

  /* ================================================
     2. BOTONES "COPIAR"
     Copia el texto actual del bloque (incluso si
     el alumno lo editó).
     ================================================ */
  document.querySelectorAll('.btn-copy').forEach(function (btn) {
    btn.addEventListener('click', function () {
      var targetId = btn.getAttribute('data-target');
      var pre = document.getElementById(targetId);
      if (!pre) return;

      // Copia el innerText actual (texto visible, con ediciones del alumno)
      navigator.clipboard.writeText(pre.innerText).then(function () {
        btn.classList.add('copied');
        btn.innerHTML = '&#10003; Copiado!';
        setTimeout(function () {
          btn.classList.remove('copied');
          btn.innerHTML = '<span>&#10064;</span> Copiar';
        }, 2000);
      });
    });
  });

  /* ================================================
     3. BOTONES "EJECUTAR"
     Lee la URL y el cuerpo desde los campos
     editables del panel (no desde atributos fijos),
     para que el alumno pueda experimentar.
     ================================================ */
  document.querySelectorAll('.btn-run').forEach(function (btn) {
    btn.addEventListener('click', function () {
      var panelId    = btn.getAttribute('data-panel');
      var via        = btn.getAttribute('data-via');
      var fmt        = btn.getAttribute('data-format');
      var method     = btn.getAttribute('data-method');
      var headers    = JSON.parse(btn.getAttribute('data-headers') || '{}');

      // Lee la URL desde el campo de texto editable del panel
      var urlFieldId = btn.getAttribute('data-url-field');
      var urlField   = urlFieldId ? document.getElementById(urlFieldId) : null;
      var url        = urlField ? urlField.value.trim() : btn.getAttribute('data-url');

      // Lee el cuerpo (body) desde el textarea editable del panel (puede ser null)
      var bodyFieldId = btn.getAttribute('data-body-field');
      var bodyField   = bodyFieldId ? document.getElementById(bodyFieldId) : null;
      var body        = bodyField ? bodyField.value.trim() || null : null;

      var panel = document.getElementById(panelId);
      if (!panel) return;

      // Muestra el estado de carga mientras espera la respuesta
      panel.innerHTML = '<div class="loading">Conectando con el servicio\u2026</div>';
      btn.disabled    = true;
      btn.textContent = 'Ejecutando\u2026';

      var start = Date.now();

      if (via === 'browser') {
        // Petición directa desde el navegador (para APIs REST con CORS habilitado)
        var opts = { method: method, headers: headers };
        if (body) opts.body = body;

        fetch(url, opts)
          .then(function (res) {
            var duration = Date.now() - start;
            return res.text().then(function (text) {
              renderResponse(panel, res.status, res.statusText, duration, text, fmt);
            });
          })
          .catch(function (err) { renderError(panel, err.message); })
          .finally(function () { resetBtn(btn); });

      } else {
        // Petición a través del proxy PHP del servidor (para SOAP o APIs sin CORS)
        fetch('proxy.php', {
          method:  'POST',
          headers: { 'Content-Type': 'application/json' },
          body:    JSON.stringify({ url: url, method: method, headers: headers, body: body }),
        })
          .then(function (res) { return res.json(); })
          .then(function (data) {
            if (data.error) {
              renderError(panel, data.error + (data.message ? ': ' + data.message : ''));
            } else {
              renderResponse(panel, data.status, data.statusText, data.duration, data.body, fmt);
            }
          })
          .catch(function (err) { renderError(panel, err.message); })
          .finally(function () { resetBtn(btn); });
      }
    });
  });

  /* ================================================
     Helpers
     ================================================ */

  function resetBtn(btn) {
    btn.disabled = false;
    btn.innerHTML = '&#9654; Ejecutar';
  }

  function formatBody(text, fmt) {
    if (fmt === 'json') {
      try { return JSON.stringify(JSON.parse(text), null, 2); } catch (e) { return text; }
    }
    // Pretty-print básico para XML
    try {
      var indent = 0, lines = [];
      text.replace(/>\s*</g, '>\n<').trim().split('\n').forEach(function (part) {
        var t = part.trim();
        if (!t) return;
        var isClose = /^<\//.test(t);
        var isSelf  = /\/>$/.test(t);
        var isOpen  = /^<[^/]/.test(t) && !isSelf;
        if (isClose) indent = Math.max(0, indent - 1);
        lines.push('  '.repeat(indent) + t);
        if (isOpen) indent++;
      });
      return lines.join('\n');
    } catch (e) { return text; }
  }

  function renderResponse(panel, status, statusText, duration, body, fmt) {
    var ok         = status >= 200 && status < 300;
    var badgeCls   = ok ? 'ok' : 'err';
    var icon       = ok ? '&#10003;' : '&#33;';
    var formatted  = formatBody(body, fmt);
    var label      = fmt === 'json' ? 'JSON' : 'XML';

    panel.innerHTML =
      '<div style="display:flex;align-items:center;gap:8px;margin-bottom:12px;">' +
        '<span class="status-badge ' + badgeCls + '">' + icon + ' ' + status + ' ' + escapeHtml(statusText) + '</span>' +
        '<span class="duration">' + duration + ' ms</span>' +
      '</div>' +
      '<div class="response-box">' +
        '<div class="response-box-header">' + label + ' &mdash; respuesta del servidor</div>' +
        '<pre class="response-pre">' + escapeHtml(formatted) + '</pre>' +
      '</div>';
  }

  function renderError(panel, msg) {
    panel.innerHTML = '<div class="error-msg">&#9888; ' + escapeHtml(msg) + '</div>';
  }

  function escapeHtml(str) {
    return String(str)
      .replace(/&/g, '&amp;').replace(/</g, '&lt;')
      .replace(/>/g, '&gt;').replace(/"/g, '&quot;');
  }

});
