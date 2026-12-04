/* HERA — persisted desktop navigation state and chart theme. No dependencies or network. */
(() => {
  'use strict';
  const html = document.documentElement;
  const desktop = window.matchMedia('(min-width: 941px)');
  const allowed = new Set(['expanded', 'collapsed', 'hidden']);
  const fa = html.lang.toLowerCase().startsWith('fa');
  const words = fa ? {collapse:'جمع کردن منو',expand:'باز کردن کامل منو',hide:'مخفی کردن منو',show:'نمایش منو'} : {collapse:'Collapse sidebar',expand:'Expand sidebar',hide:'Hide sidebar',show:'Show sidebar'};
  let state = allowed.has(html.dataset.heraSidebar) ? html.dataset.heraSidebar : 'expanded';
  const buttons = Array.from(document.querySelectorAll('[data-hera-sidebar-action]'));
  function update(next, persist=true) {
    state = allowed.has(next) ? next : 'expanded';
    html.dataset.heraSidebar = state;
    if(persist) try {localStorage.setItem('hera.sidebar',state);} catch (_) {}
    buttons.forEach(btn => {
      const hide=btn.dataset.heraSidebarAction==='hide';
      const active=state===(hide?'hidden':'collapsed');
      const label=hide?(active?words.show:words.hide):(active?words.expand:words.collapse);
      btn.setAttribute('aria-pressed',String(active));btn.setAttribute('aria-label',label);btn.title=label;
    });
    // Resize existing charts when layout width changes.
    requestAnimationFrame(() => {window.dispatchEvent(new Event('resize'));});
  }
  buttons.forEach(btn => btn.addEventListener('click',()=>{
    const target=btn.dataset.heraSidebarAction==='hide'?'hidden':'collapsed';
    update(state===target?'expanded':target);
  }));
  const icons={
    home: '<path d="M3 9 12 3l9 6v11H3Z M9 20v-6h6v6"/>',
    invoices: '<rect x="5" y="3" width="14" height="18" rx="2"/><path d="M8 7h8M8 11h8M8 15h5"/>',
    accounting: '<path d="M3 7h18v13H3Z M3 7l4-4h10l4 4M8 12h8"/>',
    customers: '<circle cx="12" cy="8" r="4"/><path d="M4 21v-2a8 8 0 0 1 16 0v2"/>',
    reports: '<path d="M4 19V9m5 10V5m5 14v-7m5 7V3"/>',
    settings: '<circle cx="12" cy="12" r="4"/><path d="M12 2v3m0 14v3M2 12h3m14 0h3M5 5l2 2m10 10 2 2M5 19l2-2M17 7l2-2"/>'
,
    warehouse: '<path d="M3 9 12 3l9 6v12H3Z M7 21V12h10v9M7 16h10"/>',
    gold: '<path d="m3 9 4-5h10l4 5-9 12L3 9Z M3 9h18M7 4l5 17 5-17"/>'
  };
  const menu = document.querySelector('[data-hera-accounting-menu]');
  if(menu) {
    Array.from(menu.children).forEach(li=>{
      const element=li.querySelector(':scope > a, :scope > details > summary');if(!element) return;
      const label=element.textContent.trim();if(!label) return;
      const span=document.createElement('span');span.className='hera-menu-label';
      while(element.firstChild) span.appendChild(element.firstChild);
      const icon=document.createElement('span');icon.className='hera-menu-symbol';icon.setAttribute('aria-hidden','true');
      icon.innerHTML='<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round">'+(icons[li.dataset.heraMenuIcon] || icons.settings)+'</svg>';
      element.append(icon,span);element.title=label;element.setAttribute('aria-label',label);
      if(element.tagName==='SUMMARY') element.addEventListener('click',()=>{if(desktop.matches && state==='collapsed') update('expanded');});
    });
    // Preserve query parameters when highlighting invoice lists, reports, etc.
    const current=new URL(location.href);
    const candidates=Array.from(menu.querySelectorAll('a[href]')).filter(a=>{
      const url=new URL(a.href,location.href);return url.origin===current.origin && url.pathname===current.pathname && Array.from(url.searchParams).every(([k,v])=>current.searchParams.get(k)===v);
    }).sort((a,b)=>new URL(b.href).search.length-new URL(a.href).search.length);
    if(candidates[0]) {const a=candidates[0];a.classList.add('hera-active-link');a.setAttribute('aria-current','page');for(let p=a.parentElement;p&&p!==menu;p=p.parentElement) if(p.tagName==='DETAILS') p.open=true;}
  }
  document.querySelectorAll('.hera-nav-item').forEach(a=>{const label=a.querySelector('.hera-nav-label')?.textContent.trim();if(label){a.title=label;a.setAttribute('aria-label',label);}});
  // Native drawer handles mobile overlay. Clear stale drawer state at desktop width.
  function resetDrawer(){if(desktop.matches) document.querySelectorAll('#management-drawer,#workspace-drawer,#hera-nav-toggle').forEach(x=>x.checked=false);update(state,false);}
  desktop.addEventListener('change',resetDrawer);resetDrawer();
  document.addEventListener('keydown',e=>{if(e.key==='Escape') document.querySelectorAll('#management-drawer,#workspace-drawer,#hera-nav-toggle').forEach(x=>x.checked=false);});
  window.addEventListener('storage',e=>{if(e.key==='hera.sidebar'&&allowed.has(e.newValue))update(e.newValue,false);});
  // Chart.js is supplied by the existing application module. Install before chart listeners run.
  function chartTheme(){const dark=html.dataset.theme==='dark';return {isDark:dark,textColor:dark?'#f0e7d8':'#514c44',mutedTextColor:dark?'#bdb4a6':'#746d63',gridColor:dark?'rgba(181,174,162,.15)':'rgba(130,117,96,.18)',axisColor:dark?'rgba(181,174,162,.35)':'rgba(130,117,96,.30)',tooltipBackgroundColor:'#191817',tooltipTextColor:'#f8f5ef',canvasBackgroundColor:dark?'#1c1b19':'#ffffff'};}
  function applyChart(){if(!window.Chart)return;window.Chart.defaults.font.family='Vazirmatn, Tahoma, sans-serif';window.Chart.defaults.color=chartTheme().textColor;window.Chart.defaults.borderColor=chartTheme().gridColor;}
  const palette={'#16a394':'#b08a43','#19a394':'#b08a43','#118579':'#8b672b','#3b82f6':'#b08a43','#2563eb':'#987034','#60a5fa':'#d6b878','#38bdf8':'#d6b878','#0ea5e9':'#a47b3c','#93c5fd':'#e5c98f','#33455b':'#56514a','#15263b':'#191817'};
  const mapColor=value=>Array.isArray(value)?value.map(mapColor):typeof value==='string'?(palette[value.toLowerCase()]||value.replace(/rgba\(22,\s*163,\s*148,/g,'rgba(176, 138, 67,')):value;
  function initChart(){
    if(!window.Chart)return;window.getFreeAmirChartTheme=chartTheme;window.applyFreeAmirChartTheme=applyChart;applyChart();
    window.Chart.register({id:'heraBrandPalette',beforeUpdate(chart){for(const ds of chart.data.datasets||[])for(const key of ['backgroundColor','borderColor','pointBackgroundColor','pointBorderColor','hoverBackgroundColor','hoverBorderColor'])if(ds[key]!==undefined&&typeof ds[key]!=='function')ds[key]=mapColor(ds[key]);}});
    window.addEventListener('theme:changed',()=>{applyChart();requestAnimationFrame(()=>Object.values(window.Chart.instances||{}).forEach(chart=>chart.update('none')));});
  }
  if(document.readyState==='complete') initChart();else document.addEventListener('DOMContentLoaded',initChart,{capture:true,once:true});
})();
