(function () {
  'use strict';

  var shell = document.querySelector('.cyber-shell');
  var labGrid = document.querySelector('.lab-grid');
  var dashboard = document.querySelector('.dashboard-grid');
  var noisePanel = document.querySelector('.noise-panel');
  var projectPanel = document.querySelector('.project-panel');
  var fingerprintPanel = document.querySelector('.fingerprint-panel');
  var controlsPanel = document.querySelector('.controls-panel');
  var currentlyPanel = document.querySelector('.currently-panel');

  if (!shell || !labGrid || !dashboard || !noisePanel || !projectPanel || !fingerprintPanel) return;

  function marker(name, node) {
    var m = document.createComment(name);
    node.parentNode.insertBefore(m, node);
    return m;
  }

  var noiseHome = marker('noise-home', noisePanel);
  var projectHome = marker('project-home', projectPanel);
  var mobile = false;

  function restoreAfter(markerNode, node) {
    if (!markerNode || !markerNode.parentNode || !node) return;
    markerNode.parentNode.insertBefore(node, markerNode.nextSibling);
  }

  function makeMobile() {
    if (mobile) return;
    mobile = true;
    document.body.classList.add('cyberlab-mobile-organized');

    // Put the two strongest live/interactive sections immediately after the top card.
    shell.insertBefore(noisePanel, fingerprintPanel);

    // Move featured build below security controls on mobile instead of interrupting the live demo flow.
    if (currentlyPanel) shell.insertBefore(projectPanel, currentlyPanel);
    else if (controlsPanel) controlsPanel.insertAdjacentElement('afterend', projectPanel);

  }

  function makeDesktop() {
    if (!mobile) return;
    mobile = false;
    document.body.classList.remove('cyberlab-mobile-organized');

    restoreAfter(noiseHome, noisePanel);
    restoreAfter(projectHome, projectPanel);

  }

  var mq = window.matchMedia('(max-width: 820px)');
  function applyLayout() {
    if (mq.matches) makeMobile();
    else makeDesktop();
  }
  applyLayout();
  if (mq.addEventListener) mq.addEventListener('change', applyLayout);
  else if (mq.addListener) mq.addListener(applyLayout);

  // Give XML-RPC its own explanation instead of the generic WordPress-discovery wording.
  function patchXmlRpcDetail(row) {
    if (!row) return;
    var code = row.querySelector('code');
    var path = code ? (code.textContent || '').trim() : '';
    if (!/^\/xmlrpc\.php(?:[/?]|$)/i.test(path)) return;

    window.setTimeout(function () {
      var detail = document.getElementById('probe-detail');
      if (!detail || detail.hidden) return;
      var shownPath = detail.querySelector('#probe-detail-path');
      if (!shownPath || !/^\/xmlrpc\.php(?:[/?]|$)/i.test((shownPath.textContent || '').trim())) return;

      var title = detail.querySelector('#probe-detail-title');
      var summary = detail.querySelector('#probe-detail-summary');
      var why = detail.querySelector('#probe-detail-why');
      var classification = detail.querySelector('#probe-detail-class');
      if (title) title.textContent = 'WordPress XML-RPC probe';
      if (summary) summary.textContent = "This scanner was checking for WordPress's XML-RPC endpoint. hmax.space does not run WordPress.";
      if (why) why.textContent = 'WordPress exposes /xmlrpc.php for remote publishing and pingbacks. Automated scanners probe it to identify WordPress sites and sometimes test for brute-force or pingback-abuse opportunities.';
      if (classification) classification.textContent = 'WORDPRESS XML-RPC DISCOVERY';
    }, 0);
  }

  document.addEventListener('click', function (event) {
    patchXmlRpcDetail(event.target.closest && event.target.closest('.probe-row'));
  });
  document.addEventListener('keydown', function (event) {
    if (event.key !== 'Enter' && event.key !== ' ') return;
    patchXmlRpcDetail(event.target.closest && event.target.closest('.probe-row'));
  });
})();
