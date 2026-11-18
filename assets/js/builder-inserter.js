(function () {
  'use strict';

  window.HMDIA_Registration_Builder_Inserter = function (list, menu, options) {
    var gaps = new Map();
    var trigger = null;
    var steps = null;
    var frame = 0;
    var choices = Array.from(menu.querySelectorAll('[data-hmdia-insert-choice]'));
    var stepChoice = menu.querySelector('[data-hmdia-insert-choice="step"]');
    var stepHint = menu.querySelector('[data-hmdia-insert-step-hint]');
    var observer = new ResizeObserver(schedule);
    observer.observe(list);

    list.hmdiaBuilderInserter = { setSteps: function (editor) { steps = editor; schedule(); } };
    list.setAttribute('data-hmdia-builder-inserter', '');
    document.body.appendChild(menu);

    function makeGap(row) {
      var gap = document.createElement('div');
      gap.className = 'hmdia-builder-insert-gap' + (row ? '' : ' is-end');
      var control = document.createElement('button');
      control.type = 'button';
      control.className = 'hmdia-builder-insert-button';
      control.setAttribute('data-hmdia-builder-insert', row ? 'between' : 'end');
      control.setAttribute('aria-label', row ? menu.dataset.addBetween : menu.dataset.addEnd);
      control.setAttribute('aria-controls', menu.id);
      control.setAttribute('aria-expanded', 'false');
      var icon = document.createElement('span');
      icon.className = 'dashicons dashicons-plus-alt2';
      icon.setAttribute('aria-hidden', 'true');
      control.appendChild(icon);
      gap.appendChild(control);
      control.addEventListener('click', function () {
        if (trigger === control) { close(true); return; }
        close(false);
        trigger = control;
        updateChoices();
        menu.hidden = false;
        control.setAttribute('aria-expanded', 'true');
        positionMenu();
        var first = choices.find(function (choice) { return !choice.disabled; });
        (first || menu).focus({ preventScroll: true });
      });
      return { root: gap, control: control, after: null, before: null };
    }

    function renderedRows() {
      return Array.from(list.children).filter(function (row) {
        return row.matches(options.rows) && window.getComputedStyle(row).display !== 'none';
      });
    }

    function render() {
      frame = 0;
      var rows = renderedRows();
      var anchors = rows.slice(0, -1);
      var retained = new Set(anchors.concat(null));
      gaps.forEach(function (gap, row) {
        if (retained.has(row)) return;
        if (trigger === gap.control) close(false);
        gap.root.remove();
        observer.unobserve(row);
        gaps.delete(row);
      });

      anchors.concat(null).forEach(function (row, index) {
        var gap = gaps.get(row);
        if (!gap) {
          gap = makeGap(row);
          gaps.set(row, gap);
          if (row) observer.observe(row, { box: 'border-box' });
        }
        gap.after = row || rows[rows.length - 1] || null;
        gap.before = row ? rows[index + 1] : null;
        if (row && row.nextElementSibling !== gap.root) row.after(gap.root);
        if (!row && list.lastElementChild !== gap.root) list.appendChild(gap.root);
      });

      var bounds = list.getBoundingClientRect();
      var centers = anchors.map(function (row) {
        var gap = gaps.get(row);
        var next = gap.root.nextElementSibling;
        while (next && (next.matches('.hmdia-builder-insert-gap,.is-add-overlay') || !next.getClientRects().length)) {
          next = next.nextElementSibling;
        }
        var bottom = row.getBoundingClientRect().bottom;
        return ((bottom + (next ? next.getBoundingClientRect().top : bottom)) / 2) - bounds.top - list.clientTop + list.scrollTop;
      });
      anchors.forEach(function (row, index) { gaps.get(row).root.style.top = centers[index] + 'px'; });
      if (trigger) {
        updateChoices();
        positionMenu();
      }
    }

    function schedule() {
      if (!frame) frame = window.requestAnimationFrame(render);
    }

    function activeGap() {
      return Array.from(gaps.values()).find(function (gap) { return gap.control === trigger; });
    }

    function updateChoices() {
      var gap = activeGap();
      choices.forEach(function (choice) {
        var type = choice.dataset.hmdiaInsertChoice;
        if (type === 'step') return;
        var reason = choice.dataset.unavailable || (type === 'layout' ? options.layoutLimit() : options.fieldLimit());
        choice.disabled = !!reason;
        choice.title = reason || '';
      });
      var stepAvailable = menu.dataset.stepAvailable !== '0';
      var reason = stepAvailable
        ? (steps && gap ? steps.unavailable(gap.after, gap.before) : menu.dataset.stepUnavailable)
        : stepChoice.dataset.requiresPro;
      stepChoice.disabled = !!reason;
      stepChoice.title = reason;
      stepHint.textContent = reason;
      stepHint.hidden = !reason || !stepAvailable;
    }

    function owns(target) {
      return !!target && (menu.contains(target) || target === trigger);
    }

    function positionMenu() {
      if (!trigger || !trigger.getClientRects().length || list.closest('[hidden],[inert]')) { close(false); return; }
      var padding = 12;
      var spacing = 6;
      var anchor = trigger.getBoundingClientRect();
      var width = document.documentElement.clientWidth;
      var height = document.documentElement.clientHeight;
      if (anchor.bottom <= 0 || anchor.top >= height) { close(false); return; }
      var popup = menu.getBoundingClientRect();
      var left = Math.min(Math.max(padding, anchor.left), width - popup.width - padding);
      var top = anchor.bottom + spacing;
      if (top + popup.height > height - padding) top = anchor.top - popup.height - spacing;
      menu.style.left = Math.max(padding, left) + 'px';
      menu.style.top = Math.max(padding, top) + 'px';
    }

    function close(returnFocus) {
      if (!trigger) return;
      var previous = trigger;
      trigger = null;
      menu.hidden = true;
      previous.setAttribute('aria-expanded', 'false');
      if (returnFocus && previous.isConnected) previous.focus({ preventScroll: true });
    }

    menu.addEventListener('click', function (event) {
      var choice = event.target.closest('[data-hmdia-insert-choice]');
      var gap = activeGap();
      if (!choice || choice.disabled || !gap) return;
      var type = choice.dataset.hmdiaInsertChoice;
      close(false);
      if (type === 'step') {
        steps.insert(gap.after, gap.before);
      } else if (type === 'layout') {
        options.addLayout(gap.before);
      } else {
        var step = steps ? steps.stepFor(gap.after, gap.before) : null;
        var row = type !== 'field' && options.addContent ? options.addContent(type, gap.before) : options.addField(gap.before);
        if (row && steps && step) steps.assign(row, step);
      }
    });
    document.addEventListener('pointerdown', function (event) {
      if (trigger && !owns(event.target)) close(false);
    });
    document.addEventListener('focusin', function (event) {
      if (trigger && !owns(event.target)) close(false);
    });
    document.addEventListener('keydown', function (event) {
      if (event.key !== 'Escape' || !trigger || event.defaultPrevented) return;
      event.preventDefault();
      close(true);
    });
    window.addEventListener('resize', schedule);
    window.addEventListener('scroll', positionMenu, true);
    new MutationObserver(function (records) {
      if (records.some(function (record) {
        if (record.type === 'attributes') return record.target.parentElement === list && record.target.matches(options.rows);
        return record.target === list && Array.from(record.addedNodes).concat(Array.from(record.removedNodes)).some(function (node) {
          return node.nodeType === 1 && !node.classList.contains('hmdia-builder-insert-gap');
        });
      })) schedule();
    }).observe(list, { childList: true, subtree: true, attributes: true, attributeFilter: ['class', 'hidden', 'aria-hidden'] });
    render();
  };
})();
