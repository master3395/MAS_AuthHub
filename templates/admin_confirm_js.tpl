<script type="text/javascript">
{literal}
(function () {
  function go(form, btn) {
    var flag = form.querySelector('input.mas-ah-confirm-flag');
    if (flag) {
      flag.value = '1';
    }
    var field = btn.getAttribute('data-field');
    var value = btn.getAttribute('data-value');
    var actionid = btn.getAttribute('data-actionid') || '';
    if (field && value != null) {
      var named = form.querySelector('[name="' + actionid + field + '"]');
      if (named) {
        named.value = value;
      }
    }
    form.submit();
  }
  function onClick(ev) {
    var t = ev.target;
    if (!t || !t.closest) {
      return;
    }
    var btn = t.closest('button.mas-ah-js-confirm');
    if (!btn) {
      return;
    }
    ev.preventDefault();
    ev.stopPropagation();
    var form = null;
    var formId = btn.getAttribute('data-form');
    if (formId) {
      form = document.getElementById(formId);
    }
    if (!form && btn.closest) {
      form = btn.closest('form');
    }
    if (!form) {
      return;
    }
    var msg = btn.getAttribute('data-confirm-msg') || '';
    var yes = btn.getAttribute('data-confirm-yes') || 'Confirm';
    var no = btn.getAttribute('data-confirm-no') || 'Cancel';
    if (typeof cms_confirm === 'function') {
      var ret = cms_confirm(msg, yes, yes, no);
      if (ret && typeof ret.done === 'function') {
        ret.done(function () { go(form, btn); });
        return;
      }
      if (ret === true) {
        go(form, btn);
      }
      return;
    }
    if (window.confirm(msg)) {
      go(form, btn);
    }
  }
  if (window.jQuery) {
    jQuery(document).on('click', 'button.mas-ah-js-confirm', onClick);
  } else {
    document.addEventListener('click', onClick, true);
  }
})();
{/literal}
</script>
