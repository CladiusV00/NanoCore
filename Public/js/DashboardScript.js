/* ═══════════════════════════════════════════════
   NEO·BASE Dashboard — Script v3
   ═══════════════════════════════════════════════ */

(function () {
  'use strict';

  const storage = { get: (k) => localStorage.getItem(k), set: (k, v) => localStorage.setItem(k, v) };
  const $ = (s, c) => (c || document).querySelector(s);
  const $$ = (s, c) => [...(c || document).querySelectorAll(s)];
  const root = document.documentElement;

  /* ────────────────────────────────────────
     SETTINGS SYSTEM
     ──────────────────────────────────────── */
  const DEFAULT_SETTINGS = {
    accentColor: 'cyan',
    cardStyle: 'glass',
    borderRadius: 'medium',
    fontSize: 'normal',
    particles: true,
    particleCount: 50,
    particleSpeed: 0.35,
    glowSphere: true,
    gridBg: true,
    noiseOverlay: true,
    animations: true,
    animSpeed: 'normal',
    tilt3D: true,
    scrollReveal: true,
    counterAnim: true,
    rippleEffect: true,
    typingEffect: true,
    compactMode: false,
    spacing: 'normal',
    clockShow: true,
    clockFormat: '24h',
    particleConnections: true,
    connectionDistance: 120,
    particleSize: 1.0,
  };

  function loadSettings() {
    try {
      const saved = storage.get('neoSettings');
      return saved ? { ...DEFAULT_SETTINGS, ...JSON.parse(saved) } : { ...DEFAULT_SETTINGS };
    } catch { return { ...DEFAULT_SETTINGS }; }
  }

  function saveSettings(s) {
    storage.set('neoSettings', JSON.stringify(s));
  }

  let settings = loadSettings();

  function applySettings(s) {
    // Accent color
    root.setAttribute('data-accent', s.accentColor);
    // Card style
    root.setAttribute('data-card-style', s.cardStyle);
    // Border radius
    root.setAttribute('data-radius', s.borderRadius);
    // Font size
    root.setAttribute('data-font-size', s.fontSize);
    // Spacing
    root.setAttribute('data-spacing', s.spacing);
    // Compact mode
    root.setAttribute('data-compact', String(s.compactMode));
    // Animation speed
    root.setAttribute('data-anim-speed', s.animSpeed);
    // Animations on/off
    if (s.animations) {
      root.removeAttribute('data-animations');
    } else {
      root.setAttribute('data-animations', 'off');
    }
    // Grid
    const grid = $('.bg-grid');
    if (grid) grid.style.display = s.gridBg ? '' : 'none';
    // Noise
    const noise = $('.noise-overlay');
    if (noise) noise.style.display = s.noiseOverlay ? '' : 'none';
    // Glow sphere
    const sphere = $('#glowSphere');
    const sphere2 = $('.glow-sphere-2');
    if (sphere) sphere.style.display = s.glowSphere && s.animations ? '' : 'none';
    if (sphere2) sphere2.style.display = s.glowSphere && s.animations ? '' : 'none';
    // Particles
    if (s.particles && s.animations) { initParticles(); } else { destroyParticles(); if (canvas) canvas.style.display = 'none'; }
    // Clock
    const clockEl = $('#headerClock');
    if (clockEl) clockEl.style.display = s.clockShow ? '' : 'none';
    // Back to top button
    const btt = $('#backToTop');
    if (btt) btt.style.display = s.animations ? '' : 'none';
    // Update UI controls
    updateSettingsUI(s);
  }

  function updateSettingsUI(s) {
    // Accent color swatches
    $$('.settings-swatch').forEach(sw => {
      sw.classList.toggle('active', sw.dataset.color === s.accentColor);
    });
    // Card style
    $$('#cardStylePicker .settings-option').forEach(opt => {
      opt.classList.toggle('active', opt.dataset.value === s.cardStyle);
    });
    // Border radius
    $$('#borderRadiusPicker .settings-option').forEach(opt => {
      opt.classList.toggle('active', opt.dataset.value === s.borderRadius);
    });
    // Font size
    $$('#fontSizePicker .settings-option').forEach(opt => {
      opt.classList.toggle('active', opt.dataset.value === s.fontSize);
    });
    // Anim speed
    $$('#animSpeedPicker .settings-option').forEach(opt => {
      opt.classList.toggle('active', opt.dataset.value === s.animSpeed);
    });
    // Spacing
    $$('#spacingPicker .settings-option').forEach(opt => {
      opt.classList.toggle('active', opt.dataset.value === s.spacing);
    });
    // Clock format
    $$('#clockFormatPicker .settings-option').forEach(opt => {
      opt.classList.toggle('active', opt.dataset.value === s.clockFormat);
    });
    // Toggles
    const setToggle = (id, val) => { const el = $('#' + id); if (el) el.checked = val; };
    setToggle('particlesToggle', s.particles);
    setToggle('glowSphereToggle', s.glowSphere);
    setToggle('gridToggle', s.gridBg);
    setToggle('noiseToggle', s.noiseOverlay);
    setToggle('globalAnimToggle', s.animations);
    setToggle('tilt3DToggle', s.tilt3D);
    setToggle('scrollRevealToggle', s.scrollReveal);
    setToggle('counterAnimToggle', s.counterAnim);
    setToggle('rippleToggle', s.rippleEffect);
    setToggle('typingToggle', s.typingEffect);
    setToggle('compactToggle', s.compactMode);
    setToggle('clockToggle', s.clockShow);
    setToggle('particleConnectionsToggle', s.particleConnections);
    // Sliders
    const pcSlider = $('#particleCountSlider');
    const pcVal = $('#particleCountVal');
    if (pcSlider) pcSlider.value = s.particleCount;
    if (pcVal) pcVal.textContent = s.particleCount;
    const psSlider = $('#particleSpeedSlider');
    const psVal = $('#particleSpeedVal');
    if (psSlider) psSlider.value = Math.round(s.particleSpeed * 100);
    if (psVal) psVal.textContent = s.particleSpeed.toFixed(2);
    const cdSlider = $('#connectionDistSlider');
    const cdVal = $('#connectionDistVal');
    if (cdSlider) cdSlider.value = s.connectionDistance;
    if (cdVal) cdVal.textContent = s.connectionDistance;
    const pzsSlider = $('#particleSizeSlider');
    const pzsVal = $('#particleSizeVal');
    if (pzsSlider) pzsSlider.value = Math.round(s.particleSize * 10);
    if (pzsVal) pzsVal.textContent = s.particleSize.toFixed(1);
    // Slider row visibility
    const pcRow = $('#particleCountRow');
    const psRow = $('#particleSpeedRow');
    if (pcRow) pcRow.style.opacity = s.particles ? '1' : '0.35';
    if (pcRow) pcRow.style.pointerEvents = s.particles ? 'all' : 'none';
    if (psRow) psRow.style.opacity = s.particles ? '1' : '0.35';
    if (psRow) psRow.style.pointerEvents = s.particles ? 'all' : 'none';
    const cdRow = $('#connectionDistRow');
    if (cdRow) { cdRow.style.opacity = s.particles && s.particleConnections ? '1' : '0.35'; cdRow.style.pointerEvents = s.particles && s.particleConnections ? 'all' : 'none'; }
    const pzsRow = $('#particleSizeRow');
    if (pzsRow) { pzsRow.style.opacity = s.particles ? '1' : '0.35'; pzsRow.style.pointerEvents = s.particles ? 'all' : 'none'; }
    // Animation toggle button status
    const animToggle = $('#animToggle');
    if (animToggle) {
      animToggle.classList.toggle('disabled', !s.animations);
    }
  }

  function updateSetting(key, value) {
    settings[key] = value;
    saveSettings(settings);
    applySettings(settings);
  }

  /* ────────────────────────────────────────
     SETTINGS PANEL LOGIC
     ──────────────────────────────────────── */
  function initSettingsPanel() {
    const panel = $('#settingsPanel');
    const overlay = $('#settingsOverlay');
    const openBtn = $('#settingsOpen');
    const closeBtn = $('#settingsClose');

    function openPanel() {
      panel && panel.classList.add('open');
      overlay && overlay.classList.add('active');
      document.body.style.overflow = 'hidden';
    }
    function closePanel() {
      panel && panel.classList.remove('open');
      overlay && overlay.classList.remove('active');
      document.body.style.overflow = '';
    }

    if (openBtn) openBtn.addEventListener('click', openPanel);
    if (closeBtn) closeBtn.addEventListener('click', closePanel);
    if (overlay) overlay.addEventListener('click', closePanel);

    // Tab switching
    $$('.settings-tab').forEach(tab => {
      tab.addEventListener('click', () => {
        $$('.settings-tab').forEach(t => t.classList.remove('active'));
        $$('.settings-tab-content').forEach(c => c.classList.remove('active'));
        tab.classList.add('active');
        const content = $(`.settings-tab-content[data-content="${tab.dataset.tab}"]`);
        if (content) content.classList.add('active');
      });
    });

    // Color swatches
    const picker = $('#accentColorPicker');
    if (picker) {
      picker.addEventListener('click', e => {
        const sw = e.target.closest('.settings-swatch');
        if (!sw) return;
        updateSetting('accentColor', sw.dataset.color);
        // Rebuild charts with new colors
        setTimeout(initCharts, 200);
      });
    }

    // Option groups
    function initOptionGroup(containerId, settingKey, onChange) {
      const container = $('#' + containerId);
      if (!container) return;
      container.addEventListener('click', e => {
        const opt = e.target.closest('.settings-option');
        if (!opt) return;
        container.querySelectorAll('.settings-option').forEach(o => o.classList.remove('active'));
        opt.classList.add('active');
        updateSetting(settingKey, opt.dataset.value);
        if (onChange) onChange(opt.dataset.value);
      });
    }
    initOptionGroup('cardStylePicker', 'cardStyle');
    initOptionGroup('borderRadiusPicker', 'borderRadius');
    initOptionGroup('fontSizePicker', 'fontSize');
    initOptionGroup('animSpeedPicker', 'animSpeed', () => { destroyParticles(); if (settings.particles) initParticles(); });
    initOptionGroup('spacingPicker', 'spacing');
    initOptionGroup('clockFormatPicker', 'clockFormat', () => { updateClock(); });

    // Toggle switches
    function initToggle(toggleId, settingKey, onChange) {
      const toggle = $('#' + toggleId);
      if (!toggle) return;
      toggle.addEventListener('change', () => {
        updateSetting(settingKey, toggle.checked);
        if (onChange) onChange(toggle.checked);
      });
    }
    initToggle('particlesToggle', 'particles', (on) => {
      if (on && settings.animations) initParticles(); else destroyParticles();
    });
    initToggle('glowSphereToggle', 'glowSphere');
    initToggle('gridToggle', 'gridBg');
    initToggle('noiseToggle', 'noiseOverlay');
    initToggle('globalAnimToggle', 'animations', (on) => {
      if (on) { initParticles(); initSphere(); $$('.reveal,.reveal-stagger').forEach(e => e.classList.remove('visible')); setTimeout(initReveals, 50); }
      else { destroyParticles(); $$('.reveal,.reveal-stagger').forEach(e => e.classList.add('visible')); $$('.reveal,.reveal-stagger').forEach(e => e.querySelectorAll('[data-counter]').forEach(startCounter)); }
      showToast(on ? 'Animaciones activadas' : 'Animaciones desactivadas', on ? 'success' : 'muted');
    });
    initToggle('tilt3DToggle', 'tilt3D', () => { init3D(); });
    initToggle('scrollRevealToggle', 'scrollReveal', () => { initReveals(); });
    initToggle('counterAnimToggle', 'counterAnim');
    initToggle('rippleToggle', 'rippleEffect');
    initToggle('typingToggle', 'typingEffect', () => { if (settings.typingEffect) startTyping(); });
    initToggle('compactToggle', 'compactMode');
    initToggle('clockToggle', 'clockShow', () => { updateClock(); });

    // Sliders
    const pcSlider = $('#particleCountSlider');
    if (pcSlider) {
      pcSlider.addEventListener('input', () => {
        const val = parseInt(pcSlider.value);
        settings.particleCount = val;
        saveSettings(settings);
        const pcVal = $('#particleCountVal');
        if (pcVal) pcVal.textContent = val;
      });
      pcSlider.addEventListener('change', () => { destroyParticles(); if (settings.particles && settings.animations) initParticles(); });
    }
    const psSlider = $('#particleSpeedSlider');
    if (psSlider) {
      psSlider.addEventListener('input', () => {
        const val = parseInt(psSlider.value) / 100;
        settings.particleSpeed = val;
        saveSettings(settings);
        const psVal = $('#particleSpeedVal');
        if (psVal) psVal.textContent = val.toFixed(2);
      });
      psSlider.addEventListener('change', () => { destroyParticles(); if (settings.particles && settings.animations) initParticles(); });
    }

    // New: Particle connections toggle
    initToggle('particleConnectionsToggle', 'particleConnections', () => {
      destroyParticles(); if (settings.particles && settings.animations) initParticles();
    });

    // New: Connection distance slider
    const cdSlider = $('#connectionDistSlider');
    if (cdSlider) {
      cdSlider.addEventListener('input', () => {
        const val = parseInt(cdSlider.value);
        settings.connectionDistance = val;
        saveSettings(settings);
        const cdVal = $('#connectionDistVal');
        if (cdVal) cdVal.textContent = val;
      });
      cdSlider.addEventListener('change', () => { destroyParticles(); if (settings.particles && settings.animations) initParticles(); });
    }

    // New: Particle size slider
    const pzsSlider = $('#particleSizeSlider');
    if (pzsSlider) {
      pzsSlider.addEventListener('input', () => {
        const val = parseInt(pzsSlider.value) / 10;
        settings.particleSize = val;
        saveSettings(settings);
        const pzsVal = $('#particleSizeVal');
        if (pzsVal) pzsVal.textContent = val.toFixed(1);
      });
      pzsSlider.addEventListener('change', () => { destroyParticles(); if (settings.particles && settings.animations) initParticles(); });
    }

    // Export/Import settings
    const exportBtn = $('#settingsExportBtn');
    if (exportBtn) {
      exportBtn.addEventListener('click', () => {
        const blob = new Blob([JSON.stringify(settings, null, 2)], { type: 'application/json' });
        const url = URL.createObjectURL(blob);
        const a = document.createElement('a');
        a.href = url; a.download = 'neobase-settings.json';
        a.click(); URL.revokeObjectURL(url);
        showToast('Configuración exportada', 'success');
      });
    }
    const importBtn = $('#settingsImportBtn');
    const importInput = $('#settingsImportInput');
    if (importBtn && importInput) {
      importBtn.addEventListener('click', () => importInput.click());
      importInput.addEventListener('change', (e) => {
        const file = e.target.files[0];
        if (!file) return;
        const reader = new FileReader();
        reader.onload = (ev) => {
          try {
            const imported = JSON.parse(ev.target.result);
            settings = { ...DEFAULT_SETTINGS, ...imported };
            saveSettings(settings);
            applySettings(settings);
            setTimeout(initCharts, 200);
            showToast('Configuración importada', 'success');
          } catch {
            showToast('Error al importar archivo', 'muted');
          }
        };
        reader.readAsText(file);
        importInput.value = '';
      });
    }

    // Reset button
    const resetBtn = $('#settingsResetBtn');
    if (resetBtn) {
      resetBtn.addEventListener('click', () => {
        settings = { ...DEFAULT_SETTINGS };
        saveSettings(settings);
        // Reapply theme
        const theme = storage.get('neoTheme') || 'dark';
        root.setAttribute('data-theme', theme);
        if (themeIcon) themeIcon.className = theme === 'light' ? 'fas fa-sun' : 'fas fa-moon';
        applySettings(settings);
        setTimeout(initCharts, 200);
        showToast('Ajustes restablecidos', 'success');
      });
    }

    // Close on Escape
    document.addEventListener('keydown', e => {
      if (e.key === 'Escape') closePanel();
    });
  }

  /* ────────────────────────────────────────
     PARTICLES
     ──────────────────────────────────────── */
  const COLORS = ['#0FCEED','#5BA7F2','#8F84EC','#BB6CE9','#42BDF8'];
  let CDIST = 120;
  const canvas = $('#particleCanvas');
  const ctx = canvas ? canvas.getContext('2d') : null;
  let w, h, mouse = { x: -9999, y: -9999 }, particles = [], animId;

  function resizeCanvas() { if (!canvas) return; w = canvas.width = window.innerWidth; h = canvas.height = window.innerHeight; }
  function createParticles() {
    particles = [];
    const count = settings.particleCount || 50;
    const speed = settings.particleSpeed || 0.35;
    const sizeMul = settings.particleSize || 1.0;
    CDIST = settings.connectionDistance || 120;
    for (let i = 0; i < count; i++) particles.push({
      x: Math.random()*w, y: Math.random()*h,
      vx: (Math.random()-0.5)*speed*2, vy: (Math.random()-0.5)*speed*2,
      size: (Math.random()*1.8+0.4)*sizeMul, color: COLORS[Math.floor(Math.random()*COLORS.length)],
      alpha: Math.random()*0.35+0.1,
    });
  }
  function drawParticles() {
    if (!ctx) return;
    ctx.clearRect(0,0,w,h);
    if (settings.particleConnections) {
      for (let i = 0; i < particles.length; i++) {
        for (let j = i+1; j < particles.length; j++) {
          const dx = particles[i].x-particles[j].x, dy = particles[i].y-particles[j].y;
          const d = Math.sqrt(dx*dx+dy*dy);
          if (d < CDIST) {
            ctx.beginPath(); ctx.moveTo(particles[i].x, particles[i].y); ctx.lineTo(particles[j].x, particles[j].y);
            ctx.strokeStyle = `rgba(15,206,237,${(1-d/CDIST)*0.08})`; ctx.lineWidth = 0.5; ctx.stroke();
          }
        }
      }
    }
    const speed = settings.particleSpeed || 0.35;
    particles.forEach(p => {
      const mdx = p.x-mouse.x, mdy = p.y-mouse.y, md = Math.sqrt(mdx*mdx+mdy*mdy);
      if (md < 100) { p.vx += (mdx/md)*0.6*(100-md)/100; p.vy += (mdy/md)*0.6*(100-md)/100; }
      p.vx *= 0.98; p.vy *= 0.98;
      const maxV = speed * 2;
      p.vx = Math.max(-maxV, Math.min(maxV, p.vx));
      p.vy = Math.max(-maxV, Math.min(maxV, p.vy));
      p.x += p.vx; p.y += p.vy;
      if (p.x < -10) p.x = w+10; if (p.x > w+10) p.x = -10;
      if (p.y < -10) p.y = h+10; if (p.y > h+10) p.y = -10;
      ctx.beginPath(); ctx.arc(p.x, p.y, p.size, 0, Math.PI*2);
      ctx.fillStyle = p.color; ctx.globalAlpha = p.alpha; ctx.fill(); ctx.globalAlpha = 1;
    });
    animId = requestAnimationFrame(drawParticles);
  }
  function initParticles() {
    if (isAnimOff()) { if (canvas) canvas.style.display='none'; return; }
    if (!canvas||!ctx) return; canvas.style.display=''; resizeCanvas(); createParticles(); drawParticles();
  }
  function destroyParticles() { if (animId) cancelAnimationFrame(animId); particles=[]; animId=null; }

  /* ────────────────────────────────────────
     GLOW SPHERE
     ──────────────────────────────────────── */
  function initSphere() {
    if (isAnimOff() || !settings.glowSphere) return;
    const s = $('#glowSphere'); if (!s) return;
    let mx=0, my=0, sx=0, sy=0;
    window.addEventListener('mousemove', e => { mx=(e.clientX/window.innerWidth-0.5)*2; my=(e.clientY/window.innerHeight-0.5)*2; });
    (function tick() { sx+=(mx*30-sx)*0.02; sy+=(my*30-sy)*0.02; s.style.transform=`translate(${sx}px,${sy}px) scale(1.1)`; requestAnimationFrame(tick); })();
  }

  /* ────────────────────────────────────────
     SCROLL REVEAL
     ──────────────────────────────────────── */
  let revealObserver = null;
  function initReveals() {
    if (revealObserver) revealObserver.disconnect();
    if (!settings.scrollReveal || isAnimOff()) {
      $$('.reveal,.reveal-stagger').forEach(e => e.classList.add('visible'));
      // Counters must be triggered manually here (normally fired from IntersectionObserver)
      $$('.reveal,.reveal-stagger').forEach(e => e.querySelectorAll('[data-counter]').forEach(startCounter));
      return;
    }
    revealObserver = new IntersectionObserver(entries => {
      entries.forEach(e => { if (e.isIntersecting) { e.target.classList.add('visible'); e.target.querySelectorAll('[data-counter]').forEach(startCounter); } });
    }, { threshold: 0.1, rootMargin: '0px 0px -30px 0px' });
    $$('.reveal,.reveal-stagger').forEach(e => { e.classList.remove('visible'); revealObserver.observe(e); });
  }

  /* ────────────────────────────────────────
     ANIMATED COUNTERS
     ──────────────────────────────────────── */
  const counted = new Set();
  function startCounter(el) {
    if (counted.has(el)) return; counted.add(el);
    if (!settings.counterAnim || isAnimOff()) { el.textContent = fmtNum(parseFloat(el.dataset.counter), el.dataset.format, el.dataset.prefix, el.dataset.suffix); return; }
    const target = parseFloat(el.dataset.counter), prefix = el.dataset.prefix||'', suffix = el.dataset.suffix||'';
    const fmt = el.dataset.format||'number';
    const speedMul = settings.animSpeed === 'slow' ? 1.5 : settings.animSpeed === 'fast' ? 0.6 : 1;
    const dur = 2000 * speedMul, start = performance.now();
    function ease(t) { return 1 - Math.pow(1-t, 3); }
    function tick(now) {
      const p = Math.min((now-start)/dur, 1);
      el.textContent = fmtNum(target*ease(p), fmt, prefix, suffix);
      if (p < 1) requestAnimationFrame(tick);
    }
    requestAnimationFrame(tick);
  }
  function fmtNum(v, fmt, pre, suf) {
    switch(fmt) {
      case 'short': return pre + (v>=1000 ? (v/1000).toFixed(0)+'k' : Math.round(v)) + suf;
      case 'currency': return pre + (v/1000).toFixed(1)+'k' + suf;
      case 'decimal': return pre + v.toFixed(1) + suf;
      default: return pre + Math.round(v).toLocaleString() + suf;
    }
  }

  /* ────────────────────────────────────────
     PROGRESS RINGS
     ──────────────────────────────────────── */
  function initProgressRings() {
    $$('.progress-ring').forEach(ring => {
      const pct = parseInt(ring.dataset.progress) || 0;
      const color = ring.dataset.color || 'var(--nc-cyan)';
      const r = ring.classList.contains('small') ? 10 : 12;
      const circ = 2 * Math.PI * r;
      const offset = circ - (pct / 100) * circ;
      ring.innerHTML = `
        <svg viewBox="0 0 ${r*2+4} ${r*2+4}">
          <circle class="ring-bg" cx="${r+2}" cy="${r+2}" r="${r}"/>
          <circle class="ring-fill" cx="${r+2}" cy="${r+2}" r="${r}"
            stroke="${color}" stroke-dasharray="${circ}" stroke-dashoffset="${circ}" data-target-offset="${offset}"/>
        </svg>
        <span class="ring-val">${pct}%</span>`;
    });
    // When animations off, set rings immediately (no 400ms delay flash)
    const delay = isAnimOff() ? 0 : 400;
    setTimeout(() => {
      $$('.ring-fill[data-target-offset]').forEach(c => { c.style.strokeDashoffset = c.dataset.targetOffset; });
    }, delay);
  }

  /* ────────────────────────────────────────
     STATUS BARS (animate on reveal)
     ──────────────────────────────────────── */
  function initStatusBars() {
    // When animations are off, bars already have their correct inline width — skip the 0→width trick
    if (isAnimOff()) {
      $$('.region-bar-fill').forEach(bar => { bar.style.width = (bar.dataset.width || 0) + '%'; });
      return;
    }
    const obs = new IntersectionObserver(entries => {
      entries.forEach(e => {
        if (e.isIntersecting) {
          e.target.querySelectorAll('.status-bar-fill').forEach(bar => {
            const w = bar.style.width;
            bar.style.width = '0';
            setTimeout(() => { bar.style.width = w; }, 100);
          });
          e.target.querySelectorAll('.region-bar-fill').forEach(bar => {
            const w = bar.dataset.width + '%';
            setTimeout(() => { bar.style.width = w; }, 150);
          });
          obs.unobserve(e.target);
        }
      });
    }, { threshold: 0.3 });
    $$('.system-status, .region-list').forEach(e => obs.observe(e));
  }

  /* ────────────────────────────────────────
     THEME
     ──────────────────────────────────────── */
  const themeToggle = $('#themeToggle');
  const themeIcon = $('#themeIcon');
  function applyTheme(t) {
    root.setAttribute('data-theme', t);
    if (themeIcon) themeIcon.className = t === 'light' ? 'fas fa-sun' : 'fas fa-moon';
    if (themeToggle) themeToggle.setAttribute('aria-pressed', t === 'light');
    storage.set('neoTheme', t);
    setTimeout(initCharts, 150);
  }
  if (themeToggle) themeToggle.addEventListener('click', () => { applyTheme(root.getAttribute('data-theme') === 'dark' ? 'light' : 'dark'); });
  applyTheme(storage.get('neoTheme') || 'dark');

  /* ────────────────────────────────────────
     ANIMATION TOGGLE (header button, syncs with settings)
     ──────────────────────────────────────── */
  const animToggle = $('#animToggle');
  function isAnimOff() { return !settings.animations; }
  if (animToggle) {
    animToggle.addEventListener('click', () => {
      const newState = !settings.animations;
      updateSetting('animations', newState);
      if (newState) { initParticles(); initSphere(); $$('.reveal,.reveal-stagger').forEach(e => e.classList.remove('visible')); setTimeout(initReveals, 50); }
      else { destroyParticles(); $$('.reveal,.reveal-stagger').forEach(e => e.classList.add('visible')); $$('.reveal,.reveal-stagger').forEach(e => e.querySelectorAll('[data-counter]').forEach(startCounter)); }
      showToast(newState ? 'Animaciones activadas' : 'Animaciones desactivadas', newState ? 'success' : 'muted');
    });
  }

  /* ────────────────────────────────────────
     TOAST
     ──────────────────────────────────────── */
  function showToast(msg, type) {
    const old = $('.neo-toast'); if (old) old.remove();
    const t = document.createElement('div'); t.className = 'neo-toast';
    const isOk = type === 'success';
    t.style.cssText = `position:fixed;bottom:20px;right:20px;z-index:99999;padding:0.7rem 1.2rem;border-radius:0.6rem;font-size:0.82rem;font-family:var(--font-sans,sans-serif);backdrop-filter:blur(16px);border:1px solid;animation:slideDown 0.25s cubic-bezier(0.16,1,0.3,1);${isOk?'background:rgba(0,255,136,0.06);border-color:rgba(0,255,136,0.15);color:#00ff88;':'background:rgba(148,163,184,0.06);border-color:rgba(148,163,184,0.12);color:#94A3B8;'}`;
    t.innerHTML = `<i class="fas ${isOk?'fa-check-circle':'fa-info-circle'}" style="margin-right:0.4rem;"></i>${msg}`;
    document.body.appendChild(t);
    setTimeout(() => { t.style.opacity='0'; t.style.transform='translateY(8px)'; t.style.transition='all 0.25s'; setTimeout(()=>t.remove(),250); }, 2000);
  }

  /* ────────────────────────────────────────
     SIDEBAR
     ──────────────────────────────────────── */
  const sidebar = $('#sidebar'), collapseBtn = $('#collapseSidebar');
  const mobileMenuToggle = $('#mobileMenuToggle'), mobileOverlay = $('#mobileOverlay');

  function closeMobile() {
    sidebar && sidebar.classList.remove('mobile-visible');
    mobileOverlay && mobileOverlay.classList.remove('active');
    // Also close notification panel if open
    const notifPanel = $('#notificationsPanel');
    if (notifPanel) notifPanel.classList.remove('show');
    if (mobileMenuToggle) { mobileMenuToggle.setAttribute('aria-expanded','false'); const i = mobileMenuToggle.querySelector('i'); if(i){i.classList.remove('fa-times');i.classList.add('fa-bars');} }
  }
  if (collapseBtn && sidebar) {
    const updIcon = () => { const i = collapseBtn.querySelector('i'); if(sidebar.classList.contains('collapsed')){i.classList.remove('fa-chevron-left');i.classList.add('fa-chevron-right');}else{i.classList.remove('fa-chevron-right');i.classList.add('fa-chevron-left');} };
    collapseBtn.addEventListener('click', e => { e.stopPropagation(); if(window.innerWidth<=768) closeMobile(); else { sidebar.classList.toggle('collapsed'); updIcon(); storage.set('sidebarCollapsed',sidebar.classList.contains('collapsed')); } });
    if (storage.get('sidebarCollapsed')==='true') { sidebar.classList.add('collapsed'); updIcon(); }
  }
  if (mobileMenuToggle && mobileOverlay) {
    mobileMenuToggle.addEventListener('click', e => { e.stopPropagation(); const open = sidebar.classList.contains('mobile-visible'); closeMobile(); if(!open){sidebar.classList.add('mobile-visible');mobileOverlay.classList.add('active');mobileMenuToggle.setAttribute('aria-expanded','true');const i=mobileMenuToggle.querySelector('i');if(i){i.classList.remove('fa-bars');i.classList.add('fa-times');}} });
    mobileOverlay.addEventListener('click', closeMobile);
  }
  window.addEventListener('resize', () => { if(window.innerWidth>768) closeMobile(); if(canvas){resizeCanvas();if(settings.particles&&settings.animations)createParticles();} });
  $$('.nav-item').forEach(item => { item.addEventListener('click', e => { e.preventDefault(); $$('.nav-item').forEach(n=>n.classList.remove('active')); item.classList.add('active'); if(window.innerWidth<=768) closeMobile(); }); });

  /* ────────────────────────────────────────
     NOTIFICATIONS
     ──────────────────────────────────────── */
  const notifBtn = $('#notificationBtn'), notifPanel = $('#notificationsPanel');
  if (notifBtn && notifPanel) {
    notifBtn.addEventListener('click', e => { e.stopPropagation(); notifPanel.classList.toggle('show'); });
    document.addEventListener('click', e => { if(!notifBtn.contains(e.target) && !notifPanel.contains(e.target)) notifPanel.classList.remove('show'); });
    const markRead = $('.notif-mark-read');
    if (markRead) markRead.addEventListener('click', e => {
      e.stopPropagation();
      const badge = $('.notification-badge');
      if (badge) badge.style.display = 'none';
      // Sync mobile nav badge
      const mobileBadge = $('#mobileNotifBadge');
      if (mobileBadge) mobileBadge.style.display = 'none';
      markRead.textContent = 'Leídas';
      markRead.style.opacity = '0.5';
      showToast('Notificaciones marcadas como leídas', 'success');
    });
  }

  /* ────────────────────────────────────────
     SEARCH
     ──────────────────────────────────────── */
  const searchInput = $('#globalSearch'), searchBtn = $('#searchBtn'), searchResults = $('#searchResults');
  const items = [
    {icon:'fa-user',title:'Carlos M.',subtitle:'Super Admin',badge:'perfil'},
    {icon:'fa-chart-bar',title:'Visitas totales',subtitle:'284k este mes',badge:'stat'},
    {icon:'fa-chart-bar',title:'Ingresos',subtitle:'$47.2k este mes',badge:'stat'},
    {icon:'fa-chart-bar',title:'Usuarios activos',subtitle:'1,482 activos',badge:'stat'},
    {icon:'fa-tasks',title:'Revisar reporte Q2',subtitle:'Prioridad: Alta',badge:'tarea'},
    {icon:'fa-tasks',title:'Optimizar consultas SQL',subtitle:'Prioridad: Media',badge:'tarea'},
    {icon:'fa-receipt',title:'Transacción #TXN-4821',subtitle:'María Rodríguez — $1,240',badge:'tx'},
    {icon:'fa-receipt',title:'Transacción #TXN-4820',subtitle:'Juan López — $890.50',badge:'tx'},
    {icon:'fa-cube',title:'Módulos',subtitle:'Gestión de módulos del sistema',badge:'nav'},
    {icon:'fa-chart-line',title:'Analítica',subtitle:'Métricas y gráficos',badge:'nav'},
    {icon:'fa-sliders',title:'Ajustes',subtitle:'Configuración del sistema',badge:'nav'},
  ];
  function hl(t,q) { if(!q)return t; return t.replace(new RegExp(`(${q.replace(/[.*+?^${}()|[\]\\]/g,'\\$&')})`,'gi'),'<span class="highlight">$1</span>'); }
  function doSearch() {
    if(!searchInput||!searchResults) return;
    const q = searchInput.value.trim().toLowerCase();
    if(q.length<2){searchResults.classList.remove('show');return;}
    const res = items.filter(i => i.title.toLowerCase().includes(q)||i.subtitle.toLowerCase().includes(q));
    const hdr = `<div class="search-results-header"><span>Resultados</span><span class="results-count">${res.length}</span></div>`;
    searchResults.innerHTML = res.length === 0
      ? hdr + '<div class="no-results"><i class="fas fa-search"></i><p>Sin resultados</p></div>'
      : hdr + `<div class="search-results-list">${res.map(i=>`<div class="search-result-item"><i class="fas ${i.icon}"></i><div class="search-result-content"><div class="search-result-title">${hl(i.title,q)}</div><div class="search-result-subtitle">${hl(i.subtitle,q)}</div></div><span class="search-result-badge">${i.badge}</span></div>`).join('')}</div>`;
    searchResults.classList.add('show');
  }
  if(searchBtn) searchBtn.addEventListener('click', doSearch);
  if(searchInput) {
    searchInput.addEventListener('keypress', e => { if(e.key==='Enter'){e.preventDefault();doSearch();} });
    searchInput.addEventListener('input', () => { if(searchInput.value.length>=2) doSearch(); else searchResults.classList.remove('show'); });
  }
  document.addEventListener('keydown', e => {
    if((e.ctrlKey||e.metaKey)&&e.key==='k'){e.preventDefault();searchInput&&searchInput.focus();}
    if(e.key==='Escape'){searchResults&&searchResults.classList.remove('show');searchInput&&searchInput.blur();notifPanel&&notifPanel.classList.remove('show');closeMobile();const p=$('#settingsPanel');if(p&&p.classList.contains('open')){p.classList.remove('open');$('#settingsOverlay')&&$('#settingsOverlay').classList.remove('active');document.body.style.overflow='';}}
  });
  document.addEventListener('click', e => { if(searchInput&&searchBtn&&searchResults&&!searchInput.contains(e.target)&&!searchBtn.contains(e.target)&&!searchResults.contains(e.target)) searchResults.classList.remove('show'); });

  /* ────────────────────────────────────────
     TIME RANGE PILLS
     ──────────────────────────────────────── */
  $$('.time-range').forEach(group => {
    group.querySelectorAll('.time-pill').forEach(pill => {
      pill.addEventListener('click', () => {
        group.querySelectorAll('.time-pill').forEach(p => p.classList.remove('active'));
        pill.classList.add('active');
        setTimeout(initCharts, 100);
      });
    });
  });

  /* ────────────────────────────────────────
     3D TILT ON STAT CARDS
     ──────────────────────────────────────── */
  function init3D() {
    // Remove old listeners by cloning
    $$('.stat-card').forEach(card => {
      const clone = card.cloneNode(true);
      card.parentNode.replaceChild(clone, card);
    });
    if (!settings.tilt3D || isAnimOff()) return;
    let t = false;
    $$('.stat-card').forEach(card => {
      card.addEventListener('mousemove', e => {
        if(!t){requestAnimationFrame(()=>{const r=card.getBoundingClientRect(),x=e.clientX-r.left,y=e.clientY-r.top,cx=r.width/2,cy=r.height/2;card.style.transform=`perspective(800px) rotateX(${(y-cy)/25}deg) rotateY(${(cx-x)/25}deg) translateZ(6px)`;t=false;});t=true;}
      });
      card.addEventListener('mouseleave', () => { card.style.transform=''; });
    });
  }

  /* ────────────────────────────────────────
     WELCOME DATE
     ──────────────────────────────────────── */
  function setDate() {
    const el = $('#currentDate'); if (!el) return;
    const d = new Date();
    const opts = { weekday: 'long', year: 'numeric', month: 'long', day: 'numeric' };
    const str = d.toLocaleDateString('es-ES', opts);
    el.textContent = str.charAt(0).toUpperCase() + str.slice(1);
  }

  /* ────────────────────────────────────────
     TYPING EFFECT
     ──────────────────────────────────────── */
  let typingTimeout = null;
  function startTyping() {
    const heading = $('#typingTarget');
    const cursor = $('#typingCursor');
    if (!heading || !cursor) return;
    const text = heading.dataset.text || 'Carlos';
    if (!settings.typingEffect || isAnimOff()) {
      heading.textContent = text;
      cursor.style.display = '';
      return;
    }
    heading.textContent = '';
    cursor.style.display = 'inline-block';
    let i = 0;
    clearTimeout(typingTimeout);
    function type() {
      if (i < text.length) {
        heading.textContent += text.charAt(i);
        i++;
        const speed = settings.animSpeed === 'slow' ? 120 : settings.animSpeed === 'fast' ? 40 : 70;
        typingTimeout = setTimeout(type, speed);
      }
    }
    setTimeout(type, 500);
  }

  /* ────────────────────────────────────────
     RIPPLE EFFECT
     ──────────────────────────────────────── */
  function initRipple() {
    document.addEventListener('click', e => {
      if (!settings.rippleEffect || isAnimOff()) return;
      const btn = e.target.closest('.action-btn, .nav-item, .settings-tab, .settings-option, .settings-swatch, .time-pill');
      if (!btn) return;
      const rect = btn.getBoundingClientRect();
      const size = Math.max(rect.width, rect.height) * 2;
      const ripple = document.createElement('span');
      ripple.className = 'ripple-effect';
      ripple.style.width = ripple.style.height = size + 'px';
      ripple.style.left = (e.clientX - rect.left - size / 2) + 'px';
      ripple.style.top = (e.clientY - rect.top - size / 2) + 'px';
      btn.style.position = btn.style.position || 'relative';
      btn.style.overflow = 'hidden';
      btn.appendChild(ripple);
      setTimeout(() => ripple.remove(), 600);
    });
  }

  /* ────────────────────────────────────────
     SCROLL PROGRESS BAR
     ──────────────────────────────────────── */
  function initScrollProgress() {
    const bar = $('#scrollProgress');
    if (!bar) return;
    function update() {
      const scrollTop = window.scrollY;
      const docHeight = document.documentElement.scrollHeight - window.innerHeight;
      const progress = docHeight > 0 ? (scrollTop / docHeight) * 100 : 0;
      bar.style.width = progress + '%';
    }
    window.addEventListener('scroll', update, { passive: true });
    update();
  }

  /* ────────────────────────────────────────
     LIVE CLOCK
     ──────────────────────────────────────── */
  let clockInterval = null;
  function updateClock() {
    const el = $('#headerClock');
    if (!el || !settings.clockShow) { if (el) el.style.display = 'none'; return; }
    el.style.display = '';
    function tick() {
      const now = new Date();
      const h = now.getHours();
      const m = String(now.getMinutes()).padStart(2, '0');
      const s = String(now.getSeconds()).padStart(2, '0');
      if (settings.clockFormat === '12h') {
        const ampm = h >= 12 ? 'PM' : 'AM';
        const h12 = h % 12 || 12;
        el.innerHTML = `<i class="fas fa-clock"></i> ${h12}:${m}:${s} ${ampm}`;
      } else {
        el.innerHTML = `<i class="fas fa-clock"></i> ${String(h).padStart(2,'0')}:${m}:${s}`;
      }
    }
    tick();
    if (clockInterval) clearInterval(clockInterval);
    clockInterval = setInterval(tick, 1000);
  }

  /* ────────────────────────────────────────
     CHART.JS
     ──────────────────────────────────────── */
  let lineChart, barChart, doughnutChart, radarChart, polarChart;
  function gc() {
    const s = getComputedStyle(root);
    return { cyan:s.getPropertyValue('--nc-cyan').trim()||'#0FCEED', blue:s.getPropertyValue('--nc-blue').trim()||'#5BA7F2', purple:s.getPropertyValue('--nc-purple').trim()||'#8F84EC', violet:s.getPropertyValue('--nc-violet').trim()||'#BB6CE9', tp:s.getPropertyValue('--text-primary').trim()||'#E2E8F0', ts:s.getPropertyValue('--text-secondary').trim()||'#94A3B8', bc:s.getPropertyValue('--border-color').trim()||'rgba(15,206,237,0.1)' };
  }
  function initCharts() {
    if (typeof Chart === 'undefined') return;
    const c = gc();
    const scales = { x:{ticks:{color:c.ts,font:{family:"'Inter',sans-serif",size:10}},grid:{color:c.bc}}, y:{ticks:{color:c.ts,font:{family:"'Inter',sans-serif",size:10}},grid:{color:c.bc}} };
    const plug = { legend:{labels:{color:c.tp,font:{family:"'Inter',sans-serif"},padding:14,boxWidth:12,boxHeight:12,borderRadius:3}}, tooltip:{backgroundColor:'rgba(10,14,20,0.92)',titleFont:{family:"'Inter',sans-serif"},bodyFont:{family:"'Inter',sans-serif"},padding:10,cornerRadius:8,boxPadding:4} };
    const d = (id) => $(id);

    if (d('#lineChart')) { if(lineChart)lineChart.destroy(); lineChart=new Chart(d('#lineChart'),{type:'line',data:{labels:['Ene','Feb','Mar','Abr','May','Jun'],datasets:[{label:'Visitas',data:[120,150,180,210,260,284],borderColor:c.cyan,backgroundColor:'transparent',tension:0.4,pointBackgroundColor:c.cyan,pointRadius:3,pointHoverRadius:6,borderWidth:2},{label:'Conversiones',data:[18,22,28,32,38,45],borderColor:c.violet,backgroundColor:'transparent',tension:0.4,pointBackgroundColor:c.violet,pointRadius:3,pointHoverRadius:6,borderWidth:2}]},options:{responsive:true,maintainAspectRatio:true,plugins:plug,scales}}); }
    if (d('#barChart')) { if(barChart)barChart.destroy(); barChart=new Chart(d('#barChart'),{type:'bar',data:{labels:['Electrónica','Ropa','Hogar','Deportes','Libros'],datasets:[{label:'Ventas (k€)',data:[65,42,38,25,18],backgroundColor:[c.cyan,c.purple,c.blue,c.violet,'#42BDF8'],borderRadius:6,borderSkipped:false}]},options:{responsive:true,maintainAspectRatio:true,plugins:plug,scales}}); }
    if (d('#doughnutChart')) { if(doughnutChart)doughnutChart.destroy(); doughnutChart=new Chart(d('#doughnutChart'),{type:'doughnut',data:{labels:['Búsqueda','Directo','Redes','Email'],datasets:[{data:[45,28,18,9],backgroundColor:[c.cyan,c.purple,c.blue,c.violet],borderWidth:0,hoverOffset:6}]},options:{responsive:true,maintainAspectRatio:true,plugins:{...plug,legend:{...plug.legend,position:'bottom'}}}}); }
    if (d('#radarChart')) { if(radarChart)radarChart.destroy(); radarChart=new Chart(d('#radarChart'),{type:'radar',data:{labels:['Velocidad','Potencia','Agilidad','Resistencia','Precisión'],datasets:[{label:'A',data:[85,72,90,68,95],backgroundColor:'rgba(15,206,237,0.12)',borderColor:c.cyan,borderWidth:2,pointBackgroundColor:c.cyan,pointRadius:3},{label:'B',data:[70,88,65,92,78],backgroundColor:'rgba(187,108,233,0.12)',borderColor:c.violet,borderWidth:2,pointBackgroundColor:c.violet,pointRadius:3}]},options:{responsive:true,maintainAspectRatio:true,plugins:plug,scales:{r:{ticks:{color:c.ts,backdropColor:'transparent',font:{size:9}},grid:{color:c.bc},angleLines:{color:c.bc},pointLabels:{color:c.ts,font:{size:10}}}}}}); }
    if (d('#polarChart')) { if(polarChart)polarChart.destroy(); polarChart=new Chart(d('#polarChart'),{type:'polarArea',data:{labels:['Directo','Orgánico','Social','Email','Referido'],datasets:[{data:[28,35,18,12,7],backgroundColor:[c.cyan,c.purple,c.blue,c.violet,'#42BDF8'],borderWidth:0}]},options:{responsive:true,maintainAspectRatio:true,plugins:{...plug,legend:{...plug.legend,position:'bottom'},tooltip:{callbacks:{label:ctx=>`${ctx.label}: ${ctx.raw}%`}}},scales:{r:{ticks:{color:c.ts,backdropColor:'transparent',font:{size:9}},grid:{color:c.bc}}}}}); }
  }

  /* ────────────────────────────────────────
     BACK TO TOP
     ──────────────────────────────────────── */
  function initBackToTop() {
    const btn = $('#backToTop');
    if (!btn) return;
    function update() {
      const scrollTop = window.scrollY;
      const docHeight = document.documentElement.scrollHeight - window.innerHeight;
      const progress = docHeight > 0 ? Math.min(100, Math.max(0, (scrollTop / docHeight) * 100)) : 0;
      btn.style.setProperty('--scroll-progress', progress + '%');
      btn.classList.toggle('visible', scrollTop > 200);
    }
    window.addEventListener('scroll', update, { passive: true });
    btn.addEventListener('click', () => {
      window.scrollTo({ top: 0, behavior: 'smooth' });
    });
    update();
  }

  /* ────────────────────────────────────────
     PROFILE MENU
     ──────────────────────────────────────── */
  function initProfileMenu() {
    const toggle = $('#profileMenuToggle');
    const menu = $('#profileMenu');
    if (!toggle || !menu) return;

    const closeMenu = () => {
      menu.classList.remove('show');
      toggle.classList.remove('active');
      toggle.setAttribute('aria-expanded', 'false');
    };

    const openMenu = () => {
      menu.classList.add('show');
      toggle.classList.add('active');
      toggle.setAttribute('aria-expanded', 'true');
    };

    toggle.addEventListener('click', (event) => {
      event.stopPropagation();
      if (menu.classList.contains('show')) {
        closeMenu();
      } else {
        openMenu();
      }
    });

    menu.addEventListener('click', (event) => {
      if (event.target.closest('.profile-menu-item')) {
        closeMenu();
      }
    });

    document.addEventListener('click', (event) => {
      if (!toggle.contains(event.target) && !menu.contains(event.target)) {
        closeMenu();
      }
    });

    document.addEventListener('keydown', (event) => {
      if (event.key === 'Escape') closeMenu();
    });
  }

  /* ────────────────────────────────────────
     KEYBOARD SHORTCUTS
     ──────────────────────────────────────── */
  function initKeyboardShortcuts() {
    document.addEventListener('keydown', e => {
      // Ctrl+D: Toggle theme
      if ((e.ctrlKey || e.metaKey) && e.key === 'd') {
        e.preventDefault();
        applyTheme(root.getAttribute('data-theme') === 'dark' ? 'light' : 'dark');
        showToast(root.getAttribute('data-theme') === 'light' ? 'Tema claro activado' : 'Tema oscuro activado', 'success');
      }
      // Ctrl+,: Open settings
      if ((e.ctrlKey || e.metaKey) && e.key === ',') {
        e.preventDefault();
        const panel = $('#settingsPanel');
        if (panel && !panel.classList.contains('open')) {
          panel.classList.add('open');
          const overlay = $('#settingsOverlay');
          if (overlay) overlay.classList.add('active');
          document.body.style.overflow = 'hidden';
        }
      }
      // Ctrl+Shift+A: Toggle animations
      if ((e.ctrlKey || e.metaKey) && e.shiftKey && (e.key === 'a' || e.key === 'A')) {
        e.preventDefault();
        const newState = !settings.animations;
        updateSetting('animations', newState);
        if (newState) { initParticles(); initSphere(); $$('.reveal,.reveal-stagger').forEach(e2 => e2.classList.remove('visible')); setTimeout(initReveals, 50); }
        else { destroyParticles(); $$('.reveal,.reveal-stagger').forEach(e2 => e2.classList.add('visible')); $$('.reveal,.reveal-stagger').forEach(e2 => e2.querySelectorAll('[data-counter]').forEach(startCounter)); }
        showToast(newState ? 'Animaciones activadas' : 'Animaciones desactivadas', newState ? 'success' : 'muted');
      }
    });
  }

  /* ────────────────────────────────────────
     MOBILE BOTTOM BAR (Header Actions)
     ──────────────────────────────────────── */
  let mobileSearchOpen = false;
  function initMobileBottomNav() {
    const bottomNav = $('#mobileBottomNav');
    if (!bottomNav) return;
    const navItems = $$('.mobile-nav-item', bottomNav);

    // Mobile search overlay elements
    const mobileSearchOverlay = $('#mobileSearchOverlay');
    const mobileSearchInput = $('#mobileSearchInput');
    const mobileSearchResults = $('#mobileSearchResults');
    const mobileSearchCancel = $('#mobileSearchCancel');

    // Mobile theme icon sync
    const mobileThemeIcon = $('#mobileThemeIcon');
    function syncMobileThemeIcon() {
      if (!mobileThemeIcon) return;
      const t = root.getAttribute('data-theme');
      mobileThemeIcon.className = t === 'light' ? 'fas fa-sun' : 'fas fa-moon';
    }
    // Keep in sync whenever theme changes — observe the main themeIcon class
    new MutationObserver(syncMobileThemeIcon).observe(themeIcon || document.documentElement, {
      attributes: true, attributeFilter: ['class'], subtree: !!themeIcon
    });
    syncMobileThemeIcon();

    // (Animations indicator removed from bottom bar — replaced by Profile)

    function openMobileSearch() {
      if (!mobileSearchOverlay || !mobileSearchInput) return;
      mobileSearchOverlay.classList.add('active');
      mobileSearchOpen = true;
      setTimeout(() => mobileSearchInput.focus(), 100);
    }
    function closeMobileSearch() {
      if (!mobileSearchOverlay) return;
      mobileSearchOverlay.classList.remove('active');
      mobileSearchOpen = false;
      if (mobileSearchInput) { mobileSearchInput.value = ''; }
      if (mobileSearchResults) { mobileSearchResults.innerHTML = ''; }
    }

    // Mobile search input → reuse same search logic
    if (mobileSearchInput && mobileSearchResults) {
      mobileSearchInput.addEventListener('input', () => {
        const q = mobileSearchInput.value.trim().toLowerCase();
        if (q.length < 2) { mobileSearchResults.innerHTML = ''; return; }
        const res = items.filter(i => i.title.toLowerCase().includes(q) || i.subtitle.toLowerCase().includes(q));
        const hdr = `<div class="search-results-header"><span>Resultados</span><span class="results-count">${res.length}</span></div>`;
        mobileSearchResults.innerHTML = res.length === 0
          ? hdr + '<div class="no-results"><i class="fas fa-search"></i><p>Sin resultados</p></div>'
          : hdr + `<div class="search-results-list">${res.map(i => `<div class="search-result-item"><i class="fas ${i.icon}"></i><div class="search-result-content"><div class="search-result-title">${hl(i.title, q)}</div><div class="search-result-subtitle">${hl(i.subtitle, q)}</div></div><span class="search-result-badge">${i.badge}</span></div>`).join('')}</div>`;
      });
    }
    if (mobileSearchCancel) mobileSearchCancel.addEventListener('click', closeMobileSearch);

    // (Animation observer removed — bottom bar no longer has animations button)

    // Bottom bar click handlers — all items are action buttons (no persistent active state)
    navItems.forEach(item => {
      item.addEventListener('click', e => {
        e.preventDefault();
        const navType = item.dataset.nav;

        if (navType === 'search') {
          if (mobileSearchOpen) { closeMobileSearch(); }
          else { openMobileSearch(); }

        } else if (navType === 'notifications') {
          const notifPanel = $('#notificationsPanel');
          if (notifPanel) {
            const wasOpen = notifPanel.classList.contains('show');
            notifPanel.classList.toggle('show');
            if (!wasOpen) {
              setTimeout(() => {
                document.addEventListener('click', function closeNotif(ev) {
                  if (!notifPanel.contains(ev.target) && !item.contains(ev.target)) {
                    notifPanel.classList.remove('show');
                    document.removeEventListener('click', closeNotif);
                  }
                });
              }, 50);
            }
          }

        } else if (navType === 'dashboard' || navType === 'datahub' || navType === 'modules' || navType === 'analytics' || navType === 'users') {
          navItems.forEach(i => i.classList.toggle('active', i.dataset.nav === navType));
          closeMobile();
          if (navType === 'dashboard') {
            window.scrollTo({ top: 0, behavior: 'smooth' });
          }
          // Placeholder: aquí puedes enlazar a rutas reales o cargar secciones dinámicas.

        } else if (navType === 'theme') {
          const current = root.getAttribute('data-theme');
          applyTheme(current === 'dark' ? 'light' : 'dark');
          syncMobileThemeIcon();

        } else if (navType === 'settings') {
          const panel = $('#settingsPanel');
          const overlay = $('#settingsOverlay');
          if (panel && !panel.classList.contains('open')) {
            panel.classList.add('open');
            if (overlay) overlay.classList.add('active');
            document.body.style.overflow = 'hidden';
          } else {
            panel && panel.classList.remove('open');
            overlay && overlay.classList.remove('active');
            document.body.style.overflow = '';
          }
        }
      });
    });

    // Close mobile search on Escape
    document.addEventListener('keydown', e => {
      if (e.key === 'Escape' && mobileSearchOpen) closeMobileSearch();
    });
  }

  /* ────────────────────────────────────────
     MOUSE
     ──────────────────────────────────────── */
  window.addEventListener('mousemove', e => { mouse.x=e.clientX; mouse.y=e.clientY; });
  window.addEventListener('touchmove', e => { if(e.touches[0]){mouse.x=e.touches[0].clientX;mouse.y=e.touches[0].clientY;} });

  /* ────────────────────────────────────────
     INIT
     ──────────────────────────────────────── */
  document.addEventListener('DOMContentLoaded', () => {
    // Apply settings first
    applySettings(settings);

    setDate();
    initSphere();
    initReveals();
    init3D();
    initProgressRings();
    initStatusBars();
    initCharts();
    initSettingsPanel();
    initRipple();
    initScrollProgress();
    initBackToTop();
    initProfileMenu();
    initMobileBottomNav();
    initKeyboardShortcuts();
    startTyping();
    updateClock();
  });
  if (document.readyState==='complete'||document.readyState==='interactive') setTimeout(()=>{ applySettings(settings); setDate(); initCharts(); initProgressRings(); initStatusBars(); }, 100);
})();