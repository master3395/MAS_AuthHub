<style>
.mas-doc-tabs { margin: 20px 0 0; border-bottom: 2px solid #ddd; }
.mas-doc-tabs a { display: inline-block; padding: 10px 20px; margin-right: 5px; background: #f5f5f5; border: 1px solid #ddd; border-bottom: none; text-decoration: none; color: #333; }
.mas-doc-tabs a.active { background: #fff; border-bottom: 2px solid #fff; margin-bottom: -2px; font-weight: bold; }
.mas-doc-tabs a:hover { background: #e9e9e9; }
.mas-doc-content { padding: 20px; border: 1px solid #ddd; border-top: none; background: #fff; }
.mas-doc-section { display: none; }
.mas-doc-section.active { display: block; }
</style>

<div class="mas-doc-tabs mas-doc-tabs-{$mas_doc_kind|escape:'html'}">
{foreach from=$mas_doc_tabs item=tab}
  <a href="#{$tab.id|escape:'html'}" class="mas-doc-tab{if $tab@first} active{/if}" data-tab="{$tab.id|escape:'html'}">{$tab.label|escape:'html'}</a>
{/foreach}
</div>

<div class="mas-doc-content mas-doc-content-{$mas_doc_kind|escape:'html'}">
{foreach from=$mas_doc_tabs item=tab}
  <div id="{$tab.id|escape:'html'}" class="mas-doc-section{if $tab@first} active{/if}">
    {include file=$tab.include}
  </div>
{/foreach}
</div>

<script>
(function() {
  var root = document.querySelector('.mas-doc-tabs-{$mas_doc_kind|escape:'javascript'}');
  if (!root || !root.parentNode) { return; }
  var container = root.parentNode;
  var tabs = container.querySelectorAll('.mas-doc-tab');
  var sections = container.querySelectorAll('.mas-doc-section');
  tabs.forEach(function(tab) {
    tab.addEventListener('click', function(e) {
      e.preventDefault();
      var target = this.getAttribute('data-tab');
      tabs.forEach(function(t) { t.classList.remove('active'); });
      sections.forEach(function(s) { s.classList.remove('active'); });
      this.classList.add('active');
      var panel = document.getElementById(target);
      if (panel) { panel.classList.add('active'); }
    });
  });
})();
</script>
