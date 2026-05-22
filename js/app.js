/* ============================================
   AI Generator - Main Application Logic
   ============================================ */

let currentMode = 'image';
let currentModels = [];
let isGenerating = false;
let generatedResult = null;
let activeStyleRefs = []; // Changed from single activeStyleRef to array
let styleRefs = { painters: [], directors: [], musicians: [] };
let catalogueFilter = 'all';
let currentUser = null;
let authMode = 'login';
let historyPage = 1;
// Navigation state for browsing generated items
let currentHistoryLogs = [];
let currentHistoryIndex = -1;
// Queue state for sequential generation
let generationQueue = [];
let isQueueRunning = false;
let queueResults = [];

// --- Feature Flags ---
const ENABLE_BACKGROUND_SHOW = true; // Set to false to disable the painter image background slideshow

// --- Language System ---
const LANG = {
    en: {
        titleImage: 'AI Image Generator', titleVideo: 'AI Video Generator', titleAudio: 'AI Music Generator',
        subImage: 'Describe what you want to see, and let AI bring it to life',
        subVideo: 'Describe the scene you want to bring to motion',
        subAudio: 'Describe the music or sound you want to create',
        placeholderImage: 'Describe the image you want to generate...',
        placeholderVideo: 'Describe the video you want to generate...',
        placeholderAudio: 'Describe the music, genre, mood, and instruments...',
        generate: 'Generate', generating: 'Generating...', lucky: "I'm Feeling Lucky",
        image: 'Image', video: 'Video', audio: 'Audio', admin: 'Admin',
        refLabel: 'Style Reference', browseCatalogue: '📖 Browse Catalogue',
        clear: '✕ Clear', activeRef: 'Active reference:',
        catalogueTitlePainter: '🎨 Painter Catalogue', catalogueTitleDirector: '🎬 Director Catalogue', catalogueTitleMusician: '🎵 Musician Catalogue',
        all: 'All', noRefs: 'No style references found.',
        download: 'Download', generateNew: 'Generate New',
        resultImage: '✨ Generated Image', resultVideo: '🎬 Generated Video', resultAudio: '🎵 Generated Audio',
        model: 'Model', type: 'Type', id: 'ID', styleRef: 'Style Ref', cost: 'Cost', status: 'Status',
        duration: 'Duration', resolution: 'Resolution', genre: 'Genre',
        loadingImage: '🧠 AI is creating your image...', loadingVideo: '🎬 AI is creating your video...', loadingAudio: '🎵 AI is composing your music...',
        tip: 'Tip: Be specific about style, colors, and composition for best results',
        errorNetwork: 'Network error: ',
        painters: 'Painters', directors: 'Directors', musicians: 'Musicians',
        era: 'Era', description: 'Description', exampleWorks: 'Example Works',
        selectRef: 'Select as Reference', close: 'Close', enhance: 'Enhance with AI',
        signIn: 'Sign In', signOut: 'Sign Out', register: 'Register',
        username: 'Username', password: 'Password', email: 'Email (optional)',
        myHistory: 'My History', noHistory: 'No generations yet.',
        loginRequired: 'Please sign in or register to generate.',
        authTitleLogin: 'Sign In', authTitleRegister: 'Register',
        authToggle: "Don't have an account? Register",
        authToggleLogin: 'Already have an account? Sign In',
        historyTitle: 'My Generation History',
    },
    tr: {
        titleImage: 'AI Görsel Oluşturucu', titleVideo: 'AI Video Oluşturucu', titleAudio: 'AI Müzik Oluşturucu',
        subImage: 'Görmek istediğinizi tarif edin, AI hayata geçirsin',
        subVideo: 'Hareketlendirmek istediğiniz sahneyi tarif edin',
        subAudio: 'Oluşturmak istediğiniz müzik veya sesi tarif edin',
        placeholderImage: 'Oluşturmak istediğiniz görseli tarif edin...',
        placeholderVideo: 'Oluşturmak istediğiniz videoyu tarif edin...',
        placeholderAudio: 'Müzik türü, ruh hali ve enstrümanları tarif edin...',
        generate: 'Oluştur', generating: 'Oluşturuluyor...', lucky: 'Şanslıyım',
        image: 'Görsel', video: 'Video', audio: 'Ses', admin: 'Yönetim',
        refLabel: 'Stil Referansı', browseCatalogue: '📖 Kataloğu Keşfet',
        clear: '✕ Temizle', activeRef: 'Aktif referans:',
        catalogueTitlePainter: '🎨 Ressam Kataloğu', catalogueTitleDirector: '🎬 Yönetmen Kataloğu', catalogueTitleMusician: '🎵 Müzisyen Kataloğu',
        all: 'Tümü', noRefs: 'Stil referansı bulunamadı.',
        download: 'İndir', generateNew: 'Yeni Oluştur',
        resultImage: '✨ Oluşturulan Görsel', resultVideo: '🎬 Oluşturulan Video', resultAudio: '🎵 Oluşturulan Ses',
        model: 'Model', type: 'Tür', id: 'ID', styleRef: 'Stil Referansı', cost: 'Maliyet',
        duration: 'Süre', resolution: 'Çözünürlük', genre: 'Tür',
        loadingImage: '🧠 AI görselinizi oluşturuyor...', loadingVideo: '🎬 AI videonuzu oluşturuyor...', loadingAudio: '🎵 AI müziğinizi besteliyor...',
        tip: 'İpucu: En iyi sonuçlar için stil, renk ve kompozisyonu detaylıca belirtin',
        errorNetwork: 'Ağ hatası: ',
        painters: 'Ressamlar', directors: 'Yönetmenler', musicians: 'Müzisyenler',
        era: 'Dönem', description: 'Açıklama', exampleWorks: 'Örnek Çalışmalar',
        selectRef: 'Referans Olarak Seç', close: 'Kapat', enhance: 'AI ile İyileştir',
        signIn: 'Giriş Yap', signOut: 'Çıkış Yap', register: 'Kayıt Ol',
        username: 'Kullanıcı Adı', password: 'Şifre', email: 'E-posta (isteğe bağlı)',
        myHistory: 'Geçmişim', noHistory: 'Henüz üretim yapılmamış.',
        loginRequired: 'Lütfen giriş yapın veya kayıt olun.',
        authTitleLogin: 'Giriş Yap', authTitleRegister: 'Kayıt Ol',
        authToggle: 'Hesabın yok mu? Kayıt Ol',
        authToggleLogin: 'Zaten hesabın var mı? Giriş Yap',
        historyTitle: 'Üretim Geçmişim',
    }
};

let lang = 'en';
function t(key) { return LANG[lang][key] || key; }
function switchLang(l) { lang = l; document.documentElement.lang = l; document.getElementById('langSelect').value = l; updateUI(); }

// DOM References
const promptInput = document.getElementById('promptInput');
const searchBox = document.getElementById('searchBox');
const generateBtn = document.getElementById('generateBtn');
const heroSection = document.getElementById('heroSection');
const loadingSection = document.getElementById('loadingSection');
const resultSection = document.getElementById('resultSection');
const loadingText = document.getElementById('loadingText');
const progressBar = document.getElementById('progressBar');
const resultMedia = document.getElementById('resultMedia');
const resultInfo = document.getElementById('resultInfo');
const resultTitle = document.getElementById('resultTitle');
const downloadBtn = document.getElementById('downloadBtn');
const modelSelect = document.getElementById('modelSelect');
const clearBtn = document.getElementById('clearBtn');
const heroIcon = document.getElementById('heroIcon');
const heroTitle = document.getElementById('heroTitle');
const heroSubtitle = document.getElementById('heroSubtitle');

// Initialize on load
document.addEventListener('DOMContentLoaded', () => {
    loadModels('image');
    loadStyleRefs();
    setupEventListeners();
    checkAuth();
    document.getElementById('authModal').addEventListener('click', function(e) { if (e.target === this) closeAuthModal(); });
    // Enter key submits auth form
    ['authUsername', 'authPassword', 'authEmail'].forEach(id => {
        const el = document.getElementById(id);
        if (el) el.addEventListener('keydown', e => { if (e.key === 'Enter') { e.preventDefault(); submitAuth(); } });
    });
    document.getElementById('settingsModal').addEventListener('click', function(e) { if (e.target === this) closeSettings(); });
    document.getElementById('subModal').addEventListener('click', function(e) { if (e.target === this) closeSubscriptionModal(); });
    
    // Escape key closes history page
    document.addEventListener('keydown', function(e) {
        if (e.key === 'Escape' && document.getElementById('historyPage').style.display === 'flex') {
            closeHistory();
        }
        // Left/Right arrows for result navigation
        if (e.key === 'ArrowLeft' && resultSection.style.display === 'block') {
            e.preventDefault();
            navigateResult(-1);
        }
        if (e.key === 'ArrowRight' && resultSection.style.display === 'block') {
            e.preventDefault();
            navigateResult(1);
        }
    });
    
    // Start background art slideshow after style refs load
    if (ENABLE_BACKGROUND_SHOW) {
        // Wait for style refs to load, then start
        const checkRefs = setInterval(() => {
            if (styleRefs.painters.length > 0) {
                clearInterval(checkRefs);
                startBackgroundShow();
            }
        }, 500);
        // Fallback: start after 5s even if no refs
        setTimeout(() => { clearInterval(checkRefs); startBackgroundShow(); }, 5000);
    }
});

function setupEventListeners() {
    promptInput.addEventListener('input', () => {
        clearBtn.style.display = promptInput.value.trim() ? 'flex' : 'none';
    });
}

function autoResize(textarea) {
    textarea.style.height = 'auto';
    textarea.style.height = Math.min(textarea.scrollHeight, 400) + 'px';
}

function handleKeyDown(e) {
    if (e.key === 'Enter' && !e.shiftKey) { e.preventDefault(); generate(); }
}

function clearPrompt() {
    promptInput.value = ''; promptInput.style.height = 'auto';
    clearBtn.style.display = 'none'; promptInput.focus();
}

/* --- AI Prompt Enhancement --- */
function enhancePrompt() {
    const prompt = promptInput.value.trim();
    if (!prompt) { shakeElement(searchBox); return; }

    const btn = document.getElementById('enhanceBtn');
    btn.classList.add('enhancing');
    btn.title = lang === 'tr' ? 'İyileştiriliyor...' : 'Enhancing...';

    fetch('php/api/enhance-prompt.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ prompt }),
    })
    .then(r => r.json())
    .then(data => {
        if (data.error) { showError(data.error); return; }
        if (data.enhanced) {
            promptInput.value = data.enhanced;
            promptInput.style.height = 'auto';
            promptInput.style.height = Math.min(promptInput.scrollHeight, 400) + 'px';
            clearBtn.style.display = 'flex';
            // Subtle flash feedback
            searchBox.style.transition = 'box-shadow 0.3s ease';
            searchBox.style.boxShadow = '0 0 20px rgba(139, 92, 246, 0.3)';
            setTimeout(() => { searchBox.style.boxShadow = ''; }, 1500);
        }
    })
    .catch(err => showError(t('errorNetwork') + err.message))
    .finally(() => {
        btn.classList.remove('enhancing');
        btn.title = lang === 'tr' ? 'AI ile İyileştir' : 'Enhance with AI';
    });
}

function updateUI() {
    if (currentMode === 'image') {
        heroTitle.textContent = t('titleImage');
        heroSubtitle.textContent = t('subImage');
        promptInput.placeholder = t('placeholderImage');
    } else if (currentMode === 'video') {
        heroTitle.textContent = t('titleVideo');
        heroSubtitle.textContent = t('subVideo');
        promptInput.placeholder = t('placeholderVideo');
    } else {
        heroTitle.textContent = t('titleAudio');
        heroSubtitle.textContent = t('subAudio');
        promptInput.placeholder = t('placeholderAudio');
    }
    document.querySelector('.btn-text').textContent = t('generate');
    document.querySelector('.lucky-btn').innerHTML = `<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" width="18" height="18"><path d="M12 2L15.09 8.26L22 9.27L17 14.14L18.18 21.02L12 17.77L5.82 21.02L7 14.14L2 9.27L8.91 8.26L12 2z"/></svg> ${t('lucky')}`;
    if (currentMode === 'image') {
        document.getElementById('refLabel').textContent = '🎨 ' + t('painters');
    } else if (currentMode === 'video') {
        document.getElementById('refLabel').textContent = '🎬 ' + t('directors');
    } else {
        document.getElementById('refLabel').textContent = '🎵 ' + t('musicians');
    }
    document.querySelector('.ref-catalogue-btn').textContent = t('browseCatalogue');
    const enhanceBtn = document.getElementById('enhanceBtn');
    if (enhanceBtn) enhanceBtn.title = t('enhance');
    document.querySelectorAll('.mode-btn').forEach(btn => {
        if (btn.dataset.mode === 'image') {
            btn.innerHTML = `<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" width="18" height="18"><rect x="3" y="3" width="18" height="18" rx="2" ry="2"/><circle cx="8.5" cy="8.5" r="1.5"/><path d="m21 15-5-5L5 21"/></svg> ${t('image')}`;
        } else if (btn.dataset.mode === 'video') {
            btn.innerHTML = `<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" width="18" height="18"><polygon points="23 7 16 12 23 17 23 7"/><rect x="1" y="5" width="15" height="14" rx="2" ry="2"/></svg> ${t('video')}`;
        } else if (btn.dataset.mode === 'audio') {
            btn.innerHTML = `<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" width="18" height="18"><path d="M9 18V5l12-2v13"/><circle cx="6" cy="18" r="3"/><circle cx="18" cy="16" r="3"/></svg> ${t('audio')}`;
        }
    });
}

/* --- Mode Switching --- */
function switchMode(mode) {
    currentMode = mode;
    if (mode === 'image') {
        heroIcon.textContent = '🖼️';
        document.getElementById('imageOptions').style.display = 'flex';
        document.getElementById('videoOptions').style.display = 'none';
        document.getElementById('audioOptions').style.display = 'none';
    } else if (mode === 'video') {
        heroIcon.textContent = '🎬';
        document.getElementById('imageOptions').style.display = 'none';
        document.getElementById('videoOptions').style.display = 'flex';
        document.getElementById('audioOptions').style.display = 'none';
    } else {
        heroIcon.textContent = '🎵';
        document.getElementById('imageOptions').style.display = 'none';
        document.getElementById('videoOptions').style.display = 'none';
        document.getElementById('audioOptions').style.display = 'flex';
    }
    document.querySelectorAll('.mode-btn').forEach(b => b.classList.toggle('active', b.dataset.mode === mode));
    loadModels(mode);
    clearStyleRef();
    clearRefImage();
    renderRefChips();
    updateUI();
    showHero();
}

/* --- Model Loading --- */
function loadModels(type) {
    const cacheKey = 'models_' + type;
    const cached = sessionStorage.getItem(cacheKey);
    if (cached) { try { renderModels(JSON.parse(cached)); return; } catch(e) {} }
    fetch('php/api/get-models.php?type=' + type).then(r => r.json()).then(data => {
        const models = data.data || [];
        if (models.length > 0) { sessionStorage.setItem(cacheKey, JSON.stringify(models)); renderModels(models); }
    }).catch(() => {});
}

function renderModels(models) {
    currentModels = models; modelSelect.innerHTML = '';
    // Sort models by provider (comfyui first), then alphabetically by name
    models.sort((a, b) => {
        const provA = (a.provider || 'openrouter').toLowerCase();
        const provB = (b.provider || 'openrouter').toLowerCase();
        if (provA !== provB) return provA === 'comfyui' ? -1 : 1;
        return (a.name || a.id).localeCompare(b.name || b.id);
    });
    models.forEach(m => { 
        const o = document.createElement('option'); 
        o.value = m.id; 
        const provider = m.provider || 'openrouter';
        const badge = provider === 'comfyui' ? '⚡ ComfyUI ' : '☁️ OpenRouter ';
        o.textContent = badge + (m.name || m.id); 
        modelSelect.appendChild(o); 
    });
    // Update ref image model compatibility hint
    onModelChange();
}
function onModelChange() {}

/* --- Style References (API-driven) --- */
function loadStyleRefs() {
    fetch('php/api/style-refs.php?action=list').then(r => r.json()).then(data => {
        const refs = data.data || [];
        styleRefs.painters = refs.filter(r => r.ref_type === 'painter');
        styleRefs.directors = refs.filter(r => r.ref_type === 'director');
        styleRefs.musicians = refs.filter(r => r.ref_type === 'musician');
        renderRefChips();
    }).catch(() => {});
}

function getCurrentRefs() {
    if (currentMode === 'image') return styleRefs.painters;
    if (currentMode === 'video') return styleRefs.directors;
    return styleRefs.musicians;
}

function renderRefChips() {
    const container = document.getElementById('refChips');
    const refs = getCurrentRefs();
    container.innerHTML = '';
    if (refs.length === 0) { container.innerHTML = '<div class="no-refs">' + t('noRefs') + '</div>'; return; }
    
    // Top 3 quick-select chips
    const top3 = refs.slice(0, 3);
    const quickContainer = document.createElement('div');
    quickContainer.className = 'ref-quick-row';
    top3.forEach(ref => {
        const chip = document.createElement('button');
        chip.className = 'ref-chip ref-chip-quick';
        chip.dataset.name = ref.name;
        const displayName = (lang === 'tr' && ref.name_tr) ? ref.name_tr : ref.name;
        const displayEra = (lang === 'tr' && ref.era_tr) ? ref.era_tr : ref.era;
        chip.innerHTML = `<span class="chip-name">${escapeHtml(displayName)}</span><span class="chip-era">${escapeHtml(displayEra)}</span>`;
        chip.title = (lang === 'tr' && ref.description_tr) ? ref.description_tr : ref.description;
        chip.onclick = () => selectStyleRef(ref);
        quickContainer.appendChild(chip);
    });
    container.appendChild(quickContainer);
    
    // "Show all" toggle
    const allContainer = document.createElement('div');
    allContainer.className = 'ref-all-row';
    allContainer.style.display = 'none';
    refs.forEach(ref => {
        const chip = document.createElement('button');
        chip.className = 'ref-chip';
        chip.dataset.name = ref.name;
        const displayName = (lang === 'tr' && ref.name_tr) ? ref.name_tr : ref.name;
        const displayEra = (lang === 'tr' && ref.era_tr) ? ref.era_tr : ref.era;
        chip.innerHTML = `<span class="chip-name">${escapeHtml(displayName)}</span><span class="chip-era">${escapeHtml(displayEra)}</span>`;
        chip.title = (lang === 'tr' && ref.description_tr) ? ref.description_tr : ref.description;
        chip.onclick = () => selectStyleRef(ref);
        allContainer.appendChild(chip);
    });
    container.appendChild(allContainer);
    
    // Toggle button
    if (refs.length > 3) {
        const toggleBtn = document.createElement('button');
        toggleBtn.className = 'ref-toggle-btn';
        toggleBtn.textContent = lang === 'tr' ? `+${refs.length - 3} daha göster` : `+${refs.length - 3} more`;
        toggleBtn.onclick = () => {
            const isHidden = allContainer.style.display === 'none';
            allContainer.style.display = isHidden ? 'flex' : 'none';
            toggleBtn.textContent = isHidden 
                ? (lang === 'tr' ? 'Daha az göster' : 'Show less')
                : (lang === 'tr' ? `+${refs.length - 3} daha göster` : `+${refs.length - 3} more`);
        };
        container.appendChild(toggleBtn);
    }
    
    document.getElementById('refLabel').textContent = currentMode === 'image' ? '🎨 ' + t('painters') : (currentMode === 'video' ? '🎬 ' + t('directors') : '🎵 ' + t('musicians'));
}

function selectStyleRef(ref) {
    // Toggle selection: if already selected, remove it
    const existingIdx = activeStyleRefs.findIndex(r => r.name === ref.name);
    if (existingIdx >= 0) {
        activeStyleRefs.splice(existingIdx, 1);
        document.querySelectorAll('.ref-chip').forEach(c => {
            if (c.dataset.name === ref.name) c.classList.remove('selected');
        });
    } else {
        const displayDesc = (lang === 'tr' && ref.description_tr) ? ref.description_tr : ref.description;
        const icon = ref.ref_type === 'painter' ? '🎨' : (ref.ref_type === 'director' ? '🎬' : '🎵');
        activeStyleRefs.push({
            type: ref.ref_type,
            name: ref.name,
            era: ref.era,
            desc: displayDesc,
            icon: icon,
            example_images: ref.example_images || [],
            movies: ref.movies || [],
            known_songs: ref.known_songs || []
        });
        document.querySelectorAll('.ref-chip').forEach(c => {
            if (c.dataset.name === ref.name) c.classList.add('selected');
        });
    }
    updateRefPreview();
}

function updateRefPreview() {
    const preview = document.getElementById('refPreview');
    const previewValue = document.getElementById('refPreviewValue');
    const clearBtn = document.getElementById('refClearBtn');
    
    if (activeStyleRefs.length === 0) {
        preview.style.display = 'none';
        clearBtn.style.display = 'none';
        return;
    }
    
    clearBtn.style.display = 'inline-block';
    preview.style.display = 'block';
    
    if (activeStyleRefs.length === 1) {
        const r = activeStyleRefs[0];
        previewValue.textContent = `${r.icon} ${r.name} — ${r.desc}`;
    } else {
        previewValue.textContent = `${activeStyleRefs.length} references selected (${activeStyleRefs.map(r => r.name).join(', ')})`;
    }
}

function clearStyleRef() {
    activeStyleRefs = [];
    document.querySelectorAll('.ref-chip').forEach(c => c.classList.remove('selected'));
    document.getElementById('refPreview').style.display = 'none';
    document.getElementById('refClearBtn').style.display = 'none';
}

/* --- Reference Image Upload --- */
let uploadedRefImage = null;

function handleRefImageUpload(event) {
    const file = event.target.files?.[0];
    if (!file) return;
    
    // Validate file type
    const validTypes = ['image/png', 'image/jpeg', 'image/webp', 'image/gif'];
    if (!validTypes.includes(file.type)) {
        showError('Please upload a valid image file (PNG, JPEG, WebP, or GIF).');
        event.target.value = '';
        return;
    }
    
    // Validate file size (max 10MB)
    if (file.size > 10 * 1024 * 1024) {
        showError('Image file is too large. Maximum size is 10MB.');
        event.target.value = '';
        return;
    }
    
    uploadedRefImage = file;
    showRefImagePreview(file);
}

function showRefImagePreview(file) {
    const preview = document.getElementById('refImagePreview');
    const dropzone = document.getElementById('refImageDropzone');
    const img = document.getElementById('refImagePreviewImg');
    
    const reader = new FileReader();
    reader.onload = (e) => {
        img.src = e.target.result;
        dropzone.style.display = 'none';
        preview.style.display = 'block';
    };
    reader.readAsDataURL(file);
}

function clearRefImage() {
    uploadedRefImage = null;
    const input = document.getElementById('refImageUpload');
    if (input) input.value = '';
    document.getElementById('refImagePreview').style.display = 'none';
    document.getElementById('refImageDropzone').style.display = 'flex';
}

// Update model compatibility hint when model changes
function onModelChange() {
    const modelId = document.getElementById('modelSelect')?.value || '';
    const hint = document.getElementById('refImageHint');
    if (hint) {
        hint.textContent = modelSupportsRefImage(modelId)
            ? '(✅ compatible with this model)'
            : '(check model compatibility)';
    }
    
    // Enable/disable ref image upload based on model
    const dropzone = document.getElementById('refImageDropzone');
    const uploadArea = document.getElementById('refImageUploadArea');
    if (dropzone && uploadArea) {
        if (modelSupportsRefImage(modelId)) {
            uploadArea.style.opacity = '1';
            uploadArea.style.pointerEvents = 'auto';
        } else if (!uploadedRefImage) {
            uploadArea.style.opacity = '0.5';
            uploadArea.style.pointerEvents = 'auto'; // Still allow click to show hint
        }
    }
}

/* --- Catalogue Modal --- */
function openCatalogue() {
    const refs = getCurrentRefs();
    const isPainter = currentMode === 'image';
    const isDirector = currentMode === 'video';
    const isMusician = currentMode === 'audio';
    if (isPainter) {
        document.getElementById('catalogueTitle').textContent = t('catalogueTitlePainter');
    } else if (isDirector) {
        document.getElementById('catalogueTitle').textContent = t('catalogueTitleDirector');
    } else {
        document.getElementById('catalogueTitle').textContent = t('catalogueTitleMusician');
    }
    const categories = [...new Set(refs.map(r => r.category || r.era))];
    let tagsHtml = `<button class="cat-tag active" data-cat="all" onclick="filterCatalogue('all')">${t('all')}</button>`;
    categories.forEach(cat => { tagsHtml += `<button class="cat-tag" data-cat="${escapeHtml(cat)}" onclick="filterCatalogue('${escapeHtml(cat)}')">${escapeHtml(cat)}</button>`; });
    document.getElementById('catalogueTags').innerHTML = tagsHtml;
    document.getElementById('catSearch').value = '';
    catalogueFilter = 'all';
    renderCatalogueGrid(refs, 'all');
    document.getElementById('catalogueModal').classList.add('active');
    setTimeout(() => document.getElementById('catSearch').focus(), 200);
}

function closeCatalogue() { document.getElementById('catalogueModal').classList.remove('active'); }

function filterCatalogue(cat) {
    catalogueFilter = cat;
    document.querySelectorAll('.cat-tag').forEach(t => t.classList.toggle('active', t.dataset.cat === cat));
    renderCatalogueGrid(getCurrentRefs(), cat);
}

function renderCatalogueGrid(refs, cat) {
    const container = document.getElementById('catalogueGrid');
    const searchTerm = (document.getElementById('catSearch').value || '').toLowerCase().trim();
    let filtered = cat === 'all' ? refs : refs.filter(r => (r.category || r.era) === cat);
    if (searchTerm) {
        filtered = filtered.filter(r =>
            r.name.toLowerCase().includes(searchTerm) ||
            (r.name_tr || '').toLowerCase().includes(searchTerm) ||
            r.era.toLowerCase().includes(searchTerm) ||
            (r.era_tr || '').toLowerCase().includes(searchTerm) ||
            r.description.toLowerCase().includes(searchTerm) ||
            (r.category || '').toLowerCase().includes(searchTerm)
        );
    }
    if (filtered.length === 0) { container.innerHTML = '<div class="no-data">' + t('noRefs') + '</div>'; return; }
    let html = '';
    filtered.forEach(ref => {
        const isPainter = ref.ref_type === 'painter';
        const isDirector = ref.ref_type === 'director';
        const isMusician = ref.ref_type === 'musician';
        const images = ref.example_images || [];
        const movies = ref.movies || [];
        const knownSongs = ref.known_songs || [];
        const catName = (lang === 'tr' && ref.category_tr) ? ref.category_tr : (ref.category || '');
        html += `<div class="cat-card"><div class="cat-card-header"><h3>${escapeHtml(ref.name)}${catName ? `<br/><span class="cat-category">${escapeHtml(catName)}</span>` : ''}<span class="cat-era">${escapeHtml(ref.era)}</span></h3></div><p class="cat-desc">${escapeHtml(ref.description)}</p>`;
        if (isPainter && images.length > 0) {
            html += `<div class="cat-images">`;
            images.forEach(img => { html += `<div class="cat-img-wrap" onclick="openImagePreview('${escapeHtml(img)}', '${escapeHtml(ref.name)}')" style="cursor:pointer;"><img src="${escapeHtml(img)}" alt="${escapeHtml(ref.name)}" loading="lazy" onerror="this.parentElement.style.display='none'"/></div>`; });
            html += `</div>`;
        }
        if (isDirector && movies.length > 0) {
            html += `<div class="cat-movies"><strong>${t('exampleWorks')}:</strong><ul>`;
            movies.slice(0, 2).forEach(m => { html += `<li>🎬 <a href="https://www.imdb.com/find/?q=${encodeURIComponent(m.replace(/\s*\(\d{4}\)\s*$/, '').trim())}" target="_blank" rel="noopener noreferrer" style="color:#8ab4f8;text-decoration:none;">${escapeHtml(m)}</a></li>`; });
            if (movies.length > 2) html += `<li style="color:var(--text-muted);font-size:11px;"><a href="https://www.imdb.com/find/?q=${encodeURIComponent(ref.name)}" target="_blank" rel="noopener noreferrer" style="color:var(--text-muted);">+${movies.length - 2} more on IMDb</a></li>`;
            html += `</ul></div>`;
        }
        if (isMusician && knownSongs.length > 0) {
            html += `<div class="cat-movies"><strong>${t('exampleWorks')}:</strong><ul>`;
            knownSongs.slice(0, 3).forEach(s => { html += `<li>🎵 <a href="https://music.youtube.com/search?q=${encodeURIComponent(s)}" target="_blank" rel="noopener noreferrer" style="color:#a78bfa;text-decoration:none;">${escapeHtml(s)}</a></li>`; });
            if (knownSongs.length > 3) html += `<li style="color:var(--text-muted);font-size:11px;"><a href="https://music.youtube.com/search?q=${encodeURIComponent(ref.name)}" target="_blank" rel="noopener noreferrer" style="color:var(--text-muted);">+${knownSongs.length - 3} more on YouTube Music</a></li>`;
            html += `</ul></div>`;
        }
        html += `<button class="cat-select-btn" onclick="selectFromCatalogue('${escapeHtml(ref.name)}')">${t('selectRef')}</button></div>`;
    });
    container.innerHTML = html;
}

function selectFromCatalogue(name) {
    const refs = getCurrentRefs();
    const ref = refs.find(r => r.name === name);
    if (ref) { selectStyleRef(ref); closeCatalogue(); }
}

/* --- Image Preview --- */
function openImagePreview(url, painterName) {
    const img = document.getElementById('imagePreviewImg');
    const caption = document.getElementById('imagePreviewCaption');
    img.src = url;
    caption.textContent = `🎨 ${painterName}`;
    document.getElementById('imagePreviewModal').classList.add('active');
}

function closeImagePreview() {
    document.getElementById('imagePreviewModal').classList.remove('active');
}

/* --- Background Art Slideshow --- */
let bgShowInterval = null;

function startBackgroundShow() {
    const painters = styleRefs.painters || [];
    // Collect all image URLs from painters
    let allImages = [];
    painters.forEach(p => {
        (p.example_images || []).forEach(img => allImages.push({ url: img, name: p.name }));
    });
    if (allImages.length === 0) return;

    const container = document.getElementById('bgArtShow');
    if (!container) return;

    // Shuffle images
    allImages = allImages.sort(() => Math.random() - 0.5);

    // Create slide elements
    allImages.forEach((img, i) => {
        const slide = document.createElement('div');
        slide.className = 'bg-slide';
        slide.dataset.index = i;
        slide.style.backgroundImage = `url('${escapeHtml(img.url)}')`;
        container.appendChild(slide);
    });

    let currentIndex = 0;
    let isTransitioning = false;

    function showNext() {
        if (isTransitioning) return;
        isTransitioning = true;

        const prevIndex = currentIndex;
        // Advance to next
        currentIndex = (currentIndex + 1) % allImages.length;
        
        const prevSlide = container.querySelector(`.bg-slide[data-index="${prevIndex}"]`);
        const nextSlide = container.querySelector(`.bg-slide[data-index="${currentIndex}"]`);
        if (!nextSlide) { isTransitioning = false; return; }

        // Reset the new slide to initial state
        nextSlide.classList.remove('active', 'zoom-in', 'hold', 'fade-out');
        // Force reflow to ensure clean state before starting animation
        void nextSlide.offsetWidth;

        // Crossfade: start fading in new slide while old slide fades out
        // This prevents the black flash that happens when ALL slides lose their classes
        nextSlide.classList.add('active', 'zoom-in');
        nextSlide.style.zIndex = '1';

        // Simultaneously fade out the old slide (crossfade)
        // Keep 'active' on old slide and put it on top so it's visible during fade
        if (prevSlide && prevSlide !== nextSlide) {
            prevSlide.style.zIndex = '2';
            prevSlide.classList.remove('zoom-in', 'hold');
            prevSlide.classList.add('active', 'fade-out');
        }

        // Phase 2: After zoom-in completes (4s), switch to hold
        setTimeout(() => {
            nextSlide.classList.remove('zoom-in');
            nextSlide.classList.add('hold');

            // Clean up old slide after it has fully faded out
            if (prevSlide && prevSlide !== nextSlide) {
                prevSlide.style.zIndex = '';
                prevSlide.classList.remove('active', 'fade-out');
            }

            // Phase 3: After hold (6s), start fade-out
            setTimeout(() => {
                nextSlide.classList.remove('hold');
                nextSlide.classList.add('fade-out');

                // Phase 4: Wait for fade-out (2s) + pause (3s), then allow next
                setTimeout(() => {
                    nextSlide.classList.remove('active', 'fade-out');
                    isTransitioning = false;
                }, 5000);
            }, 6000);
        }, 4000);
    }

    // Initial black delay: 5-10 seconds random
    const initialDelay = 5000 + Math.random() * 5000;

    // Start after initial black delay
    setTimeout(() => {
        showNext();
        // Cycle: 4s zoom-in + 6s hold + 2s fade-out + 3s pause = 15s total
        bgShowInterval = setInterval(showNext, 15000);
    }, initialDelay);
}

// Close on overlay click - image preview
const previewModal = document.getElementById('imagePreviewModal');
if (previewModal) {
    previewModal.addEventListener('click', function(e) {
        if (e.target === this) closeImagePreview();
    });
}

/* --- Generation --- */
function generate() {
    if (!currentUser) { openAuthModal(); return; }
    const prompt = promptInput.value.trim();
    if (!prompt) { shakeElement(searchBox); return; }
    if (isGenerating) return;
    if (currentMode === 'video' && currentUser?.plan !== 'monthly') {
        showError('Video generation is only available for subscribed users.');
        return;
    }
    if (currentMode === 'audio' && currentUser?.plan !== 'monthly') {
        showError('Audio generation is only available for subscribed users.');
        return;
    }
    
    // Build queue items
    const model = modelSelect.value;
    const numImages = currentMode === 'image' ? parseInt(document.getElementById('numImages')?.value || '1') : 1;
    
    // Get reference image
    const refImageFile = uploadedRefImage || null;
    
    // Check if model supports reference image
    const supportsRefImage = modelSupportsRefImage(model);
    
    if (refImageFile && !supportsRefImage) {
        showError('The selected model does not support reference image upload. Please select a compatible model or remove the reference image.');
        return;
    }
    
    // Build queue: for each style ref (or no ref), for each image count
    const refsToProcess = activeStyleRefs.length > 0 ? activeStyleRefs : [null];
    
    generationQueue = [];
    queueResults = [];
    
    refsToProcess.forEach(ref => {
        for (let i = 0; i < numImages; i++) {
            let enhancedPrompt = prompt;
            if (ref) {
                if (ref.type === 'painter') {
                    enhancedPrompt = `${prompt}\n\nStyle Reference - Painter: ${ref.name} (${ref.era})\nArtistic characteristics: ${ref.desc}\nCreate this image in the style of ${ref.name}, capturing their signature techniques and artistic vision.`;
                } else if (ref.type === 'director') {
                    enhancedPrompt = `${prompt}\n\nStyle Reference - Director: ${ref.name} (${ref.era})\nVisual characteristics: ${ref.desc}\nCreate this scene in the cinematic style of ${ref.name}, capturing their signature visual storytelling approach.`;
                } else if (ref.type === 'musician') {
                    enhancedPrompt = `${prompt}\n\nStyle Reference - Musician: ${ref.name} (${ref.era})\nMusical style: ${ref.desc}\nCreate this piece in the musical style of ${ref.name}, capturing their signature sound and artistic approach.`;
                }
            }
            generationQueue.push({
                prompt: enhancedPrompt,
                model: model,
                styleRef: ref,
                refImage: refImageFile,
            });
        }
    });
    
    isGenerating = true;
    currentHistoryLogs = [];
    currentHistoryIndex = -1;
    
    if (generationQueue.length > 1) {
        showQueueProgress();
        runQueue();
    } else {
        showLoading();
        const item = generationQueue[0];
        if (currentMode === 'image') generateImage(item.prompt, item.model, item.styleRef, item.refImage);
        else if (currentMode === 'video') generateVideo(item.prompt, item.model, item.styleRef, item.refImage);
        else generateAudio(item.prompt, item.model, item.styleRef, item.refImage);
    }
}

/* --- Queue System for Sequential Generation --- */
function showQueueProgress() {
    heroSection.style.display = 'none';
    loadingSection.style.display = 'none';
    resultSection.style.display = 'none';
    
    // Show queue progress UI
    let queueEl = document.getElementById('queueProgress');
    if (!queueEl) {
        queueEl = document.createElement('div');
        queueEl.id = 'queueProgress';
        queueEl.className = 'queue-progress';
        queueEl.innerHTML = `
            <div class="queue-progress-header">
                <h2>⏳ Generating...</h2>
                <span class="queue-count" id="queueCount"></span>
            </div>
            <div class="queue-progress-bar-track">
                <div class="queue-progress-bar-fill" id="queueProgressFill"></div>
            </div>
            <div class="queue-progress-items" id="queueProgressItems"></div>
            <div class="queue-current-item" id="queueCurrentItem"></div>
        `;
        document.querySelector('.main-content').appendChild(queueEl);
    }
    queueEl.style.display = 'block';
    
    const total = generationQueue.length;
    document.getElementById('queueCount').textContent = `0 / ${total}`;
    document.getElementById('queueProgressFill').style.width = '0%';
    
    // Render queue items
    const itemsContainer = document.getElementById('queueProgressItems');
    itemsContainer.innerHTML = generationQueue.map((item, i) => {
        const label = item.styleRef ? `${item.styleRef.icon} ${item.styleRef.name}` : 'No reference';
        return `<div class="queue-item" data-queue-index="${i}">
            <span class="queue-item-status">⏳</span>
            <span class="queue-item-label">#${i + 1}: ${label}</span>
        </div>`;
    }).join('');
    
    document.getElementById('queueCurrentItem').textContent = 'Starting...';
    window.scrollTo({ top: 0, behavior: 'smooth' });
}

function updateQueueProgress(currentIndex, total) {
    const queueEl = document.getElementById('queueProgress');
    if (!queueEl) return;
    
    document.getElementById('queueCount').textContent = `${currentIndex + 1} / ${total}`;
    const pct = ((currentIndex + 1) / total) * 100;
    document.getElementById('queueProgressFill').style.width = `${pct}%`;
    
    // Update item statuses
    document.querySelectorAll('.queue-item').forEach(el => {
        const idx = parseInt(el.dataset.queueIndex);
        if (idx < currentIndex) {
            el.querySelector('.queue-item-status').textContent = '✅';
            el.classList.add('completed');
        } else if (idx === currentIndex) {
            el.querySelector('.queue-item-status').textContent = '🔄';
            el.classList.add('active');
        } else {
            el.querySelector('.queue-item-status').textContent = '⏳';
        }
    });
    
    document.getElementById('queueCurrentItem').textContent = `Generating item ${currentIndex + 1} of ${total}...`;
}

function completeQueueProgress() {
    const queueEl = document.getElementById('queueProgress');
    if (queueEl) queueEl.style.display = 'none';
    isQueueRunning = false;
    isGenerating = false;
}

function runQueue() {
    if (generationQueue.length === 0) {
        completeQueueProgress();
        return;
    }
    isQueueRunning = true;
    processQueueItem(0);
}

function processQueueItem(index) {
    if (index >= generationQueue.length || !isQueueRunning) {
        // All done — show results
        completeQueueProgress();
        if (queueResults.length > 0) {
            // Show the last result
            const lastResult = queueResults[queueResults.length - 1];
            if (lastResult.type === 'image') showImageResult(lastResult.data);
            else if (lastResult.type === 'video') showVideoResult(lastResult.data);
            else showAudioResult(lastResult.data);
        }
        showError(`✅ Generated ${queueResults.length} item${queueResults.length !== 1 ? 's' : ''} successfully!`);
        return;
    }
    
    updateQueueProgress(index, generationQueue.length);
    
    const item = generationQueue[index];
    
    const doGenerate = () => {
        if (currentMode === 'image') {
            generateImage(item.prompt, item.model, item.styleRef, item.refImage, (data) => {
                queueResults.push({ type: 'image', data });
                processQueueItem(index + 1);
            });
        } else if (currentMode === 'video') {
            generateVideo(item.prompt, item.model, item.styleRef, item.refImage, (data) => {
                queueResults.push({ type: 'video', data });
                processQueueItem(index + 1);
            });
        } else {
            generateAudio(item.prompt, item.model, item.styleRef, item.refImage, (data) => {
                queueResults.push({ type: 'audio', data });
                processQueueItem(index + 1);
            });
        }
    };
    
    // Small delay between items for UX
    setTimeout(doGenerate, 500);
}

function modelSupportsRefImage(modelId) {
    // Models known to support image input as reference
    const refImageModels = [
        'google/gemini-2.5-flash-image',
        'google/gemini-3.1-flash-image-preview',
        'google/gemini-3-pro-image-preview',
        'black-forest-labs/flux.',
        'bytedance-seed/seedream-',
        'sourceful/riverflow-',
    ];
    return refImageModels.some(prefix => modelId.startsWith(prefix));
}

function getRefImageBase64(file) {
    return new Promise((resolve, reject) => {
        if (!file) { resolve(null); return; }
        const reader = new FileReader();
        reader.onload = () => resolve(reader.result);
        reader.onerror = reject;
        reader.readAsDataURL(file);
    });
}

function generateImage(prompt, model, styleRef, refImageFile, queueCallback) {
    loadingText.textContent = t('loadingImage');
    const aspectRatio = document.getElementById('aspectRatio').value;
    const imageSize = document.getElementById('imageSize').value;
    const quality = document.getElementById('imageQuality').value;
    const outputFormat = document.getElementById('imageFormat').value;
    const background = document.getElementById('imageBackground').value;
    const compression = document.getElementById('imageCompression').value;
    const styleRefNames = activeStyleRefs.map(r => r.name).join(',');
    
    const body = {
        prompt, model,
        aspect_ratio: aspectRatio,
        image_size: imageSize,
        quality,
        output_format: outputFormat,
        background,
        compression: compression ? parseInt(compression) : null,
        style_ref: styleRefNames,
    };
    
    // If a specific style ref is passed for this queue item, use it
    if (styleRef && styleRef.name) {
        body.style_ref = styleRef.name;
    }
    
    const doFetch = (finalBody) => {
        fetch('php/api/generate-image.php', {
            method: 'POST', headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify(finalBody),
        }).then(r => r.json().then(data => ({ status: r.status, data })))
        .then(({ status, data }) => {
            if (data.error === 'usage_limit') { showError(data.message || 'Limit reached'); openSubscriptionModal(); if (queueCallback) queueCallback(data); else { isGenerating = false; } return; }
            if (data.error) { showError(data.error); if (queueCallback) queueCallback(data); else { isGenerating = false; } return; }
            if (queueCallback) {
                queueCallback(data);
            } else {
                showImageResult(data);
                isGenerating = false;
            }
        }).catch(err => { showError(t('errorNetwork') + err.message); isGenerating = false; if (queueCallback) queueCallback(null); });
    };
    
    if (refImageFile) {
        getRefImageBase64(refImageFile).then(b64 => {
            if (b64) body.ref_image_data = b64;
            doFetch(body);
        });
    } else {
        doFetch(body);
    }
}

function generateVideo(prompt, model, styleRef, refImageFile, queueCallback) {
    loadingText.textContent = t('loadingVideo') + ' ⏳ Please wait, this may take a few minutes...';
    const duration = document.getElementById('videoDuration').value;
    const resolution = document.getElementById('videoResolution').value;
    const aspectRatio = document.getElementById('videoAspectRatio').value;
    const styleRefNames = activeStyleRefs.map(r => r.name).join(',');
    
    const body = {
        prompt, model,
        duration: parseInt(duration),
        resolution,
        aspect_ratio: aspectRatio,
        style_ref: styleRefNames,
    };
    
    // If a specific style ref is passed for this queue item, use it
    if (styleRef && styleRef.name) {
        body.style_ref = styleRef.name;
    }
    
    const doFetch = (finalBody) => {
        fetch('php/api/generate-video.php', {
            method: 'POST', headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify(finalBody),
        }).then(r => r.json().then(data => ({ status: r.status, data })))
        .then(({ status, data }) => {
            if (data.error === 'usage_limit') { showError(data.message || 'Limit reached'); openSubscriptionModal(); if (queueCallback) queueCallback(data); else { isGenerating = false; } return; }
            if (data.error) { showError(data.error); if (queueCallback) queueCallback(data); else { isGenerating = false; } return; }
            
            if (data.async) {
                // For queue mode with async, we wait for completion
                if (queueCallback) {
                    // Poll until done then callback
                    const pollInterval = setInterval(() => {
                        fetch('php/api/video-status.php?action=status&id=' + data.id)
                            .then(r => r.json())
                            .then(statusData => {
                                if (statusData.status === 'completed') {
                                    clearInterval(pollInterval);
                                    queueCallback(statusData);
                                } else if (statusData.status === 'failed') {
                                    clearInterval(pollInterval);
                                    queueCallback(statusData);
                                }
                            }).catch(() => {});
                    }, 5000);
                } else {
                    startVideoPolling(data.id, data);
                }
            } else {
                if (queueCallback) {
                    queueCallback(data);
                } else {
                    showVideoResult(data);
                }
            }
        }).catch(err => { showError(t('errorNetwork') + err.message); isGenerating = false; if (queueCallback) queueCallback(null); });
    };
    
    if (refImageFile) {
        getRefImageBase64(refImageFile).then(b64 => {
            if (b64) body.ref_image_data = b64;
            doFetch(body);
        });
    } else {
        doFetch(body);
    }
}

function generateAudio(prompt, model, styleRef, refImageFile, queueCallback) {
    loadingText.textContent = t('loadingAudio');
    const duration = document.getElementById('audioDuration').value;
    const genre = document.getElementById('audioGenre').value;
    const audioFormat = document.getElementById('audioFormat').value;
    const styleRefNames = activeStyleRefs.map(r => r.name).join(',');
    
    const body = {
        prompt, model,
        duration: parseInt(duration),
        genre,
        audio_format: audioFormat,
        style_ref: styleRefNames,
    };
    
    if (styleRef && styleRef.name) {
        body.style_ref = styleRef.name;
    }
    
    fetch('php/api/generate-audio.php', {
        method: 'POST', headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify(body),
    }).then(r => r.json().then(data => ({ status: r.status, data })))
    .then(({ status, data }) => {
        if (data.error === 'usage_limit') { showError(data.message || 'Limit reached'); openSubscriptionModal(); if (queueCallback) queueCallback(data); else { isGenerating = false; } return; }
        if (data.error) { showError(data.error); if (queueCallback) queueCallback(data); else { isGenerating = false; } return; }
        if (queueCallback) {
            queueCallback(data);
        } else {
            showAudioResult(data);
            isGenerating = false;
        }
    }).catch(err => { showError(t('errorNetwork') + err.message); isGenerating = false; if (queueCallback) queueCallback(null); });
}

// Video polling state
let videoPollInterval = null;

function startVideoPolling(logId, initialData) {
    // Show a "processing" state in the result area
    loadingSection.style.display = 'none';
    resultSection.style.display = 'block';
    heroSection.style.display = 'none';
    
    resultTitle.textContent = t('resultVideo') + ' ⏳';
    resultMedia.innerHTML = `
        <div class="video-polling">
            <div class="video-polling-spinner">
                <div class="spinner-ring"></div>
            </div>
            <div class="video-polling-text">🎬 AI is generating your video...</div>
            <div class="video-polling-sub">Job ID: ${escapeHtml(initialData.job_id || '...')}</div>
            <div class="progress-bar video-polling-bar" style="animation: progress 600s ease-in-out forwards;"></div>
        </div>
    `;
    
    const modelName = modelSelect.selectedOptions[0]?.textContent || initialData.model;
    resultInfo.innerHTML = `
        <div class="info-row"><span class="label">${t('model')}</span><span class="value">${escapeHtml(modelName)}</span></div>
        <div class="info-row"><span class="label">Provider</span><span class="value">${initialData.provider === 'comfyui' ? '⚡ ComfyUI' : '☁️ OpenRouter'}</span></div>
        <div class="info-row"><span class="label">${t('type')}</span><span class="value">Video</span></div>
        <div class="info-row"><span class="label">${t('id')}</span><span class="value">#${logId}</span></div>
        <div class="info-row"><span class="label">Job ID</span><span class="value" style="font-size:12px;word-break:break-all;">${escapeHtml(initialData.job_id || '-')}</span></div>
        <div class="info-row"><span class="label">${t('status')}</span><span class="value processing-status">⏳ Processing...</span></div>
        ${initialData.duration ? `<div class="info-row"><span class="label">${t('duration')}</span><span class="value">${initialData.duration}s</span></div>` : ''}
        ${initialData.resolution ? `<div class="info-row"><span class="label">${t('resolution')}</span><span class="value">${initialData.resolution}</span></div>` : ''}
    `;
    
    document.getElementById('resultPromptInput').value = promptInput.value;
    autoResize(document.getElementById('resultPromptInput'));
    downloadBtn.onclick = () => {};
    downloadBtn.style.opacity = '0.5';
    downloadBtn.style.pointerEvents = 'none';
    window.scrollTo({ top: 0, behavior: 'smooth' });
    promptInput.disabled = false;
    generateBtn.disabled = false;
    generateBtn.querySelector('.btn-text').textContent = t('generate');
    
    // Clear any existing polling interval
    if (videoPollInterval) {
        clearInterval(videoPollInterval);
    }
    
    // Poll every 10 seconds
    videoPollInterval = setInterval(() => pollVideoStatus(logId), 10000);
    // Also poll immediately
    pollVideoStatus(logId);
}

function pollVideoStatus(logId) {
    fetch('php/api/video-status.php?action=status&id=' + logId)
        .then(r => r.json())
        .then(data => {
            if (data.status === 'completed') {
                clearInterval(videoPollInterval);
                videoPollInterval = null;
                downloadBtn.style.opacity = '1';
                downloadBtn.style.pointerEvents = 'auto';
                showVideoResult(data);
            } else if (data.status === 'failed') {
                clearInterval(videoPollInterval);
                videoPollInterval = null;
                showError('Video generation failed: ' + (data.error_message || 'Unknown error'));
                showHero();
                resultSection.style.display = 'none';
            } else {
                // Update progress text
                const statusEl = resultInfo.querySelector('.processing-status');
                if (statusEl) {
                    statusEl.textContent = '⏳ ' + data.status + '...';
                }
            }
        })
        .catch(err => {
            // Silently retry on next poll
        });
}

function stopVideoPolling() {
    if (videoPollInterval) {
        clearInterval(videoPollInterval);
        videoPollInterval = null;
    }
}

/* --- UI State Management --- */
function showHero() {
    heroSection.style.display = 'block'; loadingSection.style.display = 'none'; resultSection.style.display = 'none';
    promptInput.disabled = false; generateBtn.disabled = false;
    generateBtn.querySelector('.btn-text').textContent = t('generate');
}

function showLoading() {
    heroSection.style.display = 'none'; loadingSection.style.display = 'block'; resultSection.style.display = 'none';
    promptInput.disabled = true; generateBtn.disabled = true;
    generateBtn.querySelector('.btn-text').textContent = t('generating');
    progressBar.style.animation = 'none'; void progressBar.offsetWidth;
    // Video can take up to 10 minutes, use longer progress bar
    const duration = currentMode === 'video' ? '600s' : '30s';
    progressBar.style.animation = 'progress ' + duration + ' ease-in-out forwards';
    // Update tip based on mode
    const tip = document.getElementById('loadingTip');
    if (currentMode === 'video') {
        tip.textContent = '⏳ Video generation can take up to 10 minutes. Please do not close or refresh this page.';
    } else if (currentMode === 'audio') {
        tip.textContent = '⏳ Audio generation may take a moment. Please wait while AI composes your music.';
    } else {
        tip.textContent = '💡 Tip: Be specific about style, colors, and composition for best results';
    }
}

function showError(message) {
    isGenerating = false; showHero();
    const d = document.createElement('div');
    d.innerHTML = `<span style="color:var(--accent-red);font-size:20px;">⚠️</span><span>${escapeHtml(message)}</span>`;
    d.style.cssText = 'position:fixed;top:80px;left:50%;transform:translateX(-50%);background:var(--bg-secondary);border:1px solid var(--accent-red);border-radius:var(--radius-md);padding:16px 24px;display:flex;align-items:center;gap:12px;box-shadow:var(--shadow-lg);z-index:1000;max-width:500px;font-size:14px;animation:fadeInUp 0.3s ease;';
    document.body.appendChild(d);
    setTimeout(() => { d.style.opacity = '0'; d.style.transition = 'opacity 0.3s'; setTimeout(() => d.remove(), 300); }, 5000);
}

function showImageResult(data) {
    loadingSection.style.display = 'none'; resultSection.style.display = 'block'; heroSection.style.display = 'none';
    resultTitle.textContent = t('resultImage'); generatedResult = data;
    resultMedia.innerHTML = `<img src="${data.image_url}" alt="Generated image" />`;
    const modelName = modelSelect.selectedOptions[0]?.textContent || data.model;
    const cost = data.cost ? '$' + parseFloat(data.cost).toFixed(6) : '-';
    resultInfo.innerHTML = `
        <div class="info-row"><span class="label">${t('model')}</span><span class="value">${escapeHtml(modelName)}</span></div>
        <div class="info-row"><span class="label">Provider</span><span class="value">${data.provider === 'comfyui' ? '⚡ ComfyUI' : '☁️ OpenRouter'}</span></div>
        <div class="info-row"><span class="label">${t('type')}</span><span class="value">Image</span></div>
        <div class="info-row"><span class="label">${t('id')}</span><span class="value">#${data.id}</span></div>
        ${activeStyleRefs.length > 0 ? `<div class="info-row"><span class="label">${t('styleRef')}</span><span class="value">${activeStyleRefs.map(r => r.icon + ' ' + escapeHtml(r.name)).join(', ')}</span></div>` : ''}
        <div class="info-row"><span class="label">${t('cost')}</span><span class="value">${cost}</span></div>
        ${data.text ? `<div class="result-text">${escapeHtml(data.text)}</div>` : ''}
    `;
    // Populate the editable prompt with the original user prompt
    document.getElementById('resultPromptInput').value = promptInput.value;
    autoResize(document.getElementById('resultPromptInput'));
    downloadBtn.onclick = () => downloadResult();
    updateNavButtons();
    window.scrollTo({ top: 0, behavior: 'smooth' });
    promptInput.disabled = false; generateBtn.disabled = false;
    generateBtn.querySelector('.btn-text').textContent = t('generate');
}

function showVideoResult(data) {
    // Stop polling if active
    stopVideoPolling();
    
    loadingSection.style.display = 'none'; resultSection.style.display = 'block'; heroSection.style.display = 'none';
    resultTitle.textContent = t('resultVideo'); generatedResult = data;
    
    const videoUrl = data.video_url || data.file_url || '';
    if (videoUrl) {
        resultMedia.innerHTML = `<video controls autoplay muted><source src="${videoUrl}" type="video/mp4"></video>`;
        downloadBtn.style.opacity = '1';
        downloadBtn.style.pointerEvents = 'auto';
    } else {
        resultMedia.innerHTML = `<div class="video-polling"><div class="video-polling-text">⚠️ Video file not available yet</div></div>`;
    }
    
    const modelName = modelSelect.selectedOptions[0]?.textContent || data.model || '-';
    const cost = data.cost ? '$' + parseFloat(data.cost).toFixed(6) : '-';
    resultInfo.innerHTML = `
        <div class="info-row"><span class="label">${t('model')}</span><span class="value">${escapeHtml(modelName)}</span></div>
        <div class="info-row"><span class="label">Provider</span><span class="value">${data.provider === 'comfyui' ? '⚡ ComfyUI' : '☁️ OpenRouter'}</span></div>
        <div class="info-row"><span class="label">${t('type')}</span><span class="value">Video</span></div>
        <div class="info-row"><span class="label">${t('id')}</span><span class="value">#${data.id}</span></div>
        ${data.job_id ? `<div class="info-row"><span class="label">Job ID</span><span class="value" style="font-size:12px;word-break:break-all;">${escapeHtml(data.job_id)}</span></div>` : ''}
        ${activeStyleRefs.length > 0 ? `<div class="info-row"><span class="label">${t('styleRef')}</span><span class="value">${activeStyleRefs.map(r => r.icon + ' ' + escapeHtml(r.name)).join(', ')}</span></div>` : ''}
        <div class="info-row"><span class="label">${t('duration')}</span><span class="value">${data.duration || data.params?.duration || '-'}s</span></div>
        <div class="info-row"><span class="label">${t('resolution')}</span><span class="value">${data.resolution || data.params?.resolution || '-'}</span></div>
        <div class="info-row"><span class="label">${t('cost')}</span><span class="value">${cost}</span></div>
    `;
    // Populate the editable prompt with the original user prompt
    document.getElementById('resultPromptInput').value = promptInput.value;
    autoResize(document.getElementById('resultPromptInput'));
    downloadBtn.onclick = () => downloadResult();
    updateNavButtons();
    window.scrollTo({ top: 0, behavior: 'smooth' });
    promptInput.disabled = false; generateBtn.disabled = false;
    generateBtn.querySelector('.btn-text').textContent = t('generate');
}

function showAudioResult(data) {
    loadingSection.style.display = 'none'; resultSection.style.display = 'block'; heroSection.style.display = 'none';
    resultTitle.textContent = t('resultAudio'); generatedResult = data;
    const fmt = data.format || 'wav';
    const mimeMap = { wav: 'wav', mp3: 'mpeg', flac: 'flac', opus: 'ogg', pcm16: 'wav' };
    const mime = mimeMap[fmt] || 'wav';
    resultMedia.innerHTML = `<audio controls autoplay style="width:100%;max-width:500px;"><source src="${data.audio_url}" type="audio/${mime}"></audio>`;
    const modelName = modelSelect.selectedOptions[0]?.textContent || data.model;
    const cost = data.cost ? '$' + parseFloat(data.cost).toFixed(6) : '-';
    resultInfo.innerHTML = `
        <div class="info-row"><span class="label">${t('model')}</span><span class="value">${escapeHtml(modelName)}</span></div>
        <div class="info-row"><span class="label">Provider</span><span class="value">${data.provider === 'comfyui' ? '⚡ ComfyUI' : '☁️ OpenRouter'}</span></div>
        <div class="info-row"><span class="label">${t('type')}</span><span class="value">Audio</span></div>
        <div class="info-row"><span class="label">${t('id')}</span><span class="value">#${data.id}</span></div>
        ${activeStyleRefs.length > 0 ? `<div class="info-row"><span class="label">${t('styleRef')}</span><span class="value">${activeStyleRefs.map(r => r.icon + ' ' + escapeHtml(r.name)).join(', ')}</span></div>` : ''}
        <div class="info-row"><span class="label">${t('duration')}</span><span class="value">${data.duration || '-'}s</span></div>
        ${data.genre ? `<div class="info-row"><span class="label">${t('genre')}</span><span class="value">${escapeHtml(data.genre)}</span></div>` : ''}
        <div class="info-row"><span class="label">Format</span><span class="value">${fmt.toUpperCase()}</span></div>
        <div class="info-row"><span class="label">${t('cost')}</span><span class="value">${cost}</span></div>
        ${data.text ? `<div class="result-text">${escapeHtml(data.text)}</div>` : ''}
    `;
    document.getElementById('resultPromptInput').value = promptInput.value;
    autoResize(document.getElementById('resultPromptInput'));
    downloadBtn.onclick = () => downloadResult();
    updateNavButtons();
    window.scrollTo({ top: 0, behavior: 'smooth' });
    promptInput.disabled = false; generateBtn.disabled = false;
    generateBtn.querySelector('.btn-text').textContent = t('generate');
}

/* --- Download --- */
function downloadResult() {
    if (!generatedResult) return;
    const url = generatedResult.image_url || generatedResult.video_url || generatedResult.audio_url || generatedResult.file_url;
    if (!url) { showError('No file URL available for download'); return; }
    const isVideo = !!(generatedResult.video_url || (generatedResult.type === 'video' && generatedResult.file_url));
    const isAudio = !!(generatedResult.audio_url || (generatedResult.type === 'audio' && generatedResult.file_url));
    const extMap = { wav: 'wav', mp3: 'mp3', flac: 'flac', opus: 'opus', pcm16: 'wav' };
    const ext = isVideo ? 'mp4' : (isAudio ? (extMap[generatedResult.format] || 'wav') : 'png');
    fetch(url).then(r => r.blob()).then(blob => {
        const a = document.createElement('a');
        a.href = URL.createObjectURL(blob);
        a.download = `ai_generated_${Date.now()}.${ext}`;
        document.body.appendChild(a); a.click(); document.body.removeChild(a);
        URL.revokeObjectURL(a.href);
    }).catch(() => window.open(url, '_blank'));
}

/* --- Generate New --- */
function generateNew() {
    generatedResult = null; promptInput.value = ''; promptInput.style.height = 'auto';
    clearBtn.style.display = 'none'; clearStyleRef(); showHero();
    promptInput.focus(); window.scrollTo({ top: 0, behavior: 'smooth' });
}

function copyPrompt() {
    const textarea = document.getElementById('resultPromptInput');
    const btn = document.getElementById('copyPromptBtn');
    // Select the text and copy
    textarea.select();
    textarea.setSelectionRange(0, 999999);
    navigator.clipboard.writeText(textarea.value).then(() => {
        btn.classList.add('copied');
        const span = btn.querySelector('span');
        const origText = span.textContent;
        span.textContent = '✓ Copied!';
        setTimeout(() => {
            btn.classList.remove('copied');
            span.textContent = origText;
        }, 2000);
    }).catch(() => {
        // Fallback: execCommand
        document.execCommand('copy');
        btn.classList.add('copied');
        const span = btn.querySelector('span');
        const origText = span.textContent;
        span.textContent = '✓ Copied!';
        setTimeout(() => {
            btn.classList.remove('copied');
            span.textContent = origText;
        }, 2000);
    });
}

function regenerateFromResult() {
    const newPrompt = document.getElementById('resultPromptInput').value.trim();
    if (!newPrompt) { shakeElement(document.getElementById('resultPromptInput').parentElement); return; }
    promptInput.value = newPrompt;
    promptInput.style.height = 'auto';
    promptInput.style.height = Math.min(promptInput.scrollHeight, 400) + 'px';
    clearBtn.style.display = 'flex';
    showHero();
    resultSection.style.display = 'none';
    promptInput.focus();
    setTimeout(() => generate(), 300);
}

function closeResult() {
    stopVideoPolling();
    generatedResult = null;
    currentHistoryLogs = [];
    currentHistoryIndex = -1;
    showHero();
    resultSection.style.display = 'none';
    // Show history modal if user is logged in
    if (currentUser) {
        showHistory();
    }
}

/* --- I'm Feeling Lucky --- */
const luckyPrompts = {
    image: ["A serene mountain lake at sunset with vibrant purple and orange skies, photorealistic","A cyberpunk city street at night with neon lights reflecting on wet pavement","A majestic dragon flying over a medieval castle, fantasy art style","An astronaut planting a flag on Mars with Earth visible in the sky","A cozy cabin in a snowy forest with warm light coming from windows","A futuristic city with flying cars and holographic billboards","A beautiful Japanese garden with cherry blossoms in full bloom","A steampunk airship floating above clouds at golden hour"],
    video: ["A drone shot flying over a misty mountain range at sunrise","A busy city street timelapse from day to night with traffic light trails","A gentle stream flowing through a lush green forest with sunlight filtering through trees","A hummingbird hovering near vibrant red flowers, slow motion","Waves crashing on a rocky coastline during a dramatic sunset","A campfire crackling under a star-filled night sky"],
    audio: ["A serene ambient piece with soft piano, gentle strings, and nature sounds like birds chirping and water flowing","An upbeat electronic dance track with a driving beat, synth leads, and a build-up drop","A soulful jazz piece with saxophone, walking bass, and brushed drums in a smoky club atmosphere","A cinematic orchestral score with sweeping strings, brass fanfares, and dramatic percussion","A lo-fi hip hop beat with warm vinyl crackle, mellow piano chords, and a smooth bassline"]
};
function feelingLucky() {
    if (!currentUser) { openAuthModal(); return; }
    const prompts = luckyPrompts[currentMode] || luckyPrompts.image;
    const r = prompts[Math.floor(Math.random() * prompts.length)];
    promptInput.value = r; promptInput.style.height = 'auto';
    promptInput.style.height = Math.min(promptInput.scrollHeight, 400) + 'px';
    clearBtn.style.display = 'flex';
    setTimeout(() => generate(), 300);
}

/* --- Auth --- */
function checkAuth() {
    fetch('php/api/user-auth.php?action=check')
        .then(r => r.json())
        .then(data => {
            if (data.logged_in) {
                currentUser = data.user;
                updateUserUI();
                return;
            }
            // Not logged in via session — try remember token
            const token = localStorage.getItem('remember_token');
            if (token) {
                return fetch('php/api/user-auth.php?action=login', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({ remember_token: token }),
                })
                .then(r => r.json())
                .then(data => {
                    if (data.success && data.user) {
                        currentUser = data.user;
                        updateUserUI();
                        // Refresh token if a new one was issued
                        if (data.remember_token) {
                            localStorage.setItem('remember_token', data.remember_token);
                        }
                    } else {
                        // Token invalid/expired
                        localStorage.removeItem('remember_token');
                    }
                });
            }
        }).catch(() => {});
}

function updateUserUI() {
    if (currentUser) {
        document.getElementById('loginBtn').style.display = 'none';
        document.getElementById('userAvatar').style.display = 'inline-flex';
        document.getElementById('userAvatarName').textContent = currentUser.username;
        document.getElementById('userDropdown').style.display = 'none';
        loadUserPlan();
    } else {
        document.getElementById('loginBtn').style.display = 'inline-flex';
        document.getElementById('userAvatar').style.display = 'none';
        document.getElementById('userDropdown').style.display = 'none';
    }
}

function toggleDropdown() {
    const dd = document.getElementById('userDropdown');
    dd.style.display = dd.style.display === 'flex' ? 'none' : 'flex';
}

// Close dropdown when clicking outside
document.addEventListener('click', function(e) {
    const menu = document.getElementById('userMenu');
    const dd = document.getElementById('userDropdown');
    if (menu && dd && !menu.contains(e.target)) {
        dd.style.display = 'none';
    }
});

function loadUserPlan() {
    fetch('php/api/subscription.php?action=status')
        .then(r => r.json())
        .then(data => {
            currentUser.plan = data.plan;
            currentUser.credits = data.credits;
            currentUser.usage_count = data.usage_count;
            currentUser.can_generate = data.can_generate;
            currentUser.limit_reason = data.limit_reason;
            const badge = document.getElementById('userPlanBadge');
            if (data.plan === 'monthly') {
                badge.textContent = `💎 $${parseFloat(data.credits).toFixed(2)} credit`;
                badge.className = 'user-plan-badge monthly';
            } else {
                badge.textContent = `🆓 ${data.usage_count}/${data.free_limit} used`;
                badge.className = 'user-plan-badge free';
            }
        }).catch(() => {});
}

function openAuthModal(mode) {
    authMode = mode || 'login';
    document.getElementById('authModalTitle').textContent = authMode === 'login' ? t('authTitleLogin') : t('authTitleRegister');
    document.getElementById('authSubmitBtn').textContent = authMode === 'login' ? t('signIn') : t('register');
    document.getElementById('authToggleBtn').textContent = authMode === 'login' ? t('authToggle') : t('authToggleLogin');
    document.getElementById('authEmailGroup').style.display = authMode === 'register' ? 'block' : 'none';
    document.getElementById('authRememberGroup').style.display = authMode === 'login' ? 'block' : 'none';
    document.getElementById('authUsername').value = '';
    document.getElementById('authPassword').value = '';
    document.getElementById('authEmail').value = '';
    document.getElementById('authError').style.display = 'none';
    document.getElementById('authModal').classList.add('active');
}

function closeAuthModal() {
    document.getElementById('authModal').classList.remove('active');
}

function toggleAuthMode() {
    authMode = authMode === 'login' ? 'register' : 'login';
    document.getElementById('authModalTitle').textContent = authMode === 'login' ? t('authTitleLogin') : t('authTitleRegister');
    document.getElementById('authSubmitBtn').textContent = authMode === 'login' ? t('signIn') : t('register');
    document.getElementById('authToggleBtn').textContent = authMode === 'login' ? t('authToggle') : t('authToggleLogin');
    document.getElementById('authEmailGroup').style.display = authMode === 'register' ? 'block' : 'none';
    document.getElementById('authRememberGroup').style.display = authMode === 'login' ? 'block' : 'none';
    document.getElementById('authError').style.display = 'none';
}

function submitAuth() {
    const username = document.getElementById('authUsername').value.trim();
    const password = document.getElementById('authPassword').value;
    const email = document.getElementById('authEmail').value.trim();
    const action = authMode;

    if (!username || !password) {
        document.getElementById('authError').textContent = 'Please fill in all fields.';
        document.getElementById('authError').style.display = 'block';
        return;
    }

    const body = { username, password };
    if (action === 'register') body.email = email;
    // Remember me — only for login
    if (action === 'login') {
        body.remember_me = document.getElementById('authRemember')?.checked || false;
    }

    fetch('php/api/user-auth.php?action=' + action, {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify(body),
    })
    .then(r => r.json())
    .then(data => {
        if (data.error) {
            document.getElementById('authError').textContent = data.error;
            document.getElementById('authError').style.display = 'block';
            return;
        }
        currentUser = data.user;
        updateUserUI();
        closeAuthModal();
        // Save remember token if provided
        if (data.remember_token) {
            localStorage.setItem('remember_token', data.remember_token);
        } else if (action === 'login' && !document.getElementById('authRemember')?.checked) {
            // If remember me was unchecked, clear any existing token
            localStorage.removeItem('remember_token');
        }
    })
    .catch(err => {
        document.getElementById('authError').textContent = 'Network error: ' + err.message;
        document.getElementById('authError').style.display = 'block';
    });
}

function logoutUser() {
    localStorage.removeItem('remember_token');
    fetch('php/api/user-auth.php?action=logout')
        .then(() => {
            currentUser = null;
            updateUserUI();
        });
}

/* --- About Page (full-screen advertial) --- */
function openHelp() {
    document.getElementById('helpModal').classList.add('active');
    document.body.style.overflow = 'hidden';
}

function closeHelp() {
    document.getElementById('helpModal').classList.remove('active');
    document.body.style.overflow = '';
}

document.addEventListener('DOMContentLoaded', function() {
    const helpModal = document.getElementById('helpModal');
    if (helpModal) {
        helpModal.addEventListener('click', function(e) {
            if (e.target === this) closeHelp();
        });
    }
});

/* --- History Full-Screen Page --- */

let historySearchTimeout = null;

function debouncedHistorySearch() {
    clearTimeout(historySearchTimeout);
    historySearchTimeout = setTimeout(() => {
        const searchInput = document.getElementById('historySearch');
        const clearBtn = document.getElementById('historySearchClear');
        if (searchInput) {
            clearBtn.style.display = searchInput.value.trim() ? 'flex' : 'none';
        }
        historyPage = 1;
        loadHistory();
    }, 400);
}

function clearHistorySearch() {
    const searchInput = document.getElementById('historySearch');
    if (searchInput) {
        searchInput.value = '';
        document.getElementById('historySearchClear').style.display = 'none';
    }
    historyPage = 1;
    loadHistory();
}

// Poll a single video job from the history view
function pollVideoStatusFromHistory(logId) {
    fetch('php/api/video-status.php?action=status&id=' + logId)
        .then(r => r.json())
        .then(data => {
            if (data.status === 'completed' && data.file_url) {
                // Reload history to show the completed video
                loadHistory(historyPage);
                // Show success toast
                showError('✅ Video generation completed!');
            } else if (data.status === 'failed') {
                loadHistory(historyPage);
                showError('❌ Video generation failed: ' + (data.error_message || 'Unknown error'));
            } else {
                // Still pending — show brief toast
                const card = document.querySelector(`.history-card[data-log-id="${logId}"]`);
                if (card) {
                    const statusEl = card.querySelector('.video-pending span');
                    if (statusEl) statusEl.textContent = '⏳ ' + data.status + '...';
                }
            }
        })
        .catch(err => {
            showError('Status check failed: ' + err.message);
        });
}

function showHistory() {
    if (!currentUser) return;
    historyPage = 1;
    document.getElementById('historyTitle').textContent = t('historyTitle');
    // Clear search
    const searchInput = document.getElementById('historySearch');
    if (searchInput) searchInput.value = '';
    document.getElementById('historySearchClear').style.display = 'none';
    document.getElementById('historyFilter').value = '';
    // Reset archive toggle
    const archiveToggle = document.getElementById('showArchivedToggle');
    if (archiveToggle) archiveToggle.checked = false;
    const archiveLabel = document.getElementById('showArchivedLabel');
    if (archiveLabel) archiveLabel.textContent = lang === 'tr' ? '📦 Arşivi göster' : '📦 Show archived';
    // Show full-screen page
    document.getElementById('historyPage').style.display = 'flex';
    document.body.style.overflow = 'hidden';
    loadHistory();
}

function closeHistory() {
    document.getElementById('historyPage').style.display = 'none';
    document.body.style.overflow = '';
}

function loadHistory(page) {
    if (page) historyPage = page;
    const type = document.getElementById('historyFilter').value;
    const search = document.getElementById('historySearch')?.value.trim() || '';
    const showArchived = document.getElementById('showArchivedToggle')?.checked || false;
    const params = new URLSearchParams({ page: historyPage, limit: 12 });
    if (type) params.append('type', type);
    if (search) params.append('search', search);
    if (showArchived) params.append('show_archived', '1');

    const toggleLabel = document.getElementById('showArchivedLabel');
    if (toggleLabel) toggleLabel.textContent = showArchived
        ? (lang === 'tr' ? '📦 Arşivdekiler gösteriliyor' : '📦 Showing archived')
        : (lang === 'tr' ? '📦 Arşivi göster' : '📦 Show archived');

    fetch('php/api/user-auth.php?action=history&' + params.toString())
        .then(r => r.json())
        .then(data => {
            const logs = data.logs || [];
            const total = data.total || 0;
            
            // Update stats
            const statsEl = document.getElementById('historyStats');
            if (total > 0) {
                const typeLabel = type ? type.charAt(0).toUpperCase() + type.slice(1) + ' ' : '';
                const searchLabel = search ? ` matching "${escapeHtml(search)}"` : '';
                statsEl.textContent = `${total} ${typeLabel}generation${total !== 1 ? 's' : ''}${searchLabel}`;
                statsEl.style.display = 'block';
            } else {
                statsEl.style.display = 'none';
            }
            
            renderHistory(logs);
            renderHistoryPagination(data.pages || 1);
            
            // Show/hide empty state
            const emptyEl = document.getElementById('historyEmpty');
            const gridEl = document.getElementById('historyGrid');
            if (logs.length === 0) {
                gridEl.innerHTML = '';
                emptyEl.style.display = 'block';
                document.getElementById('historyEmptyTitle').textContent = search 
                    ? (lang === 'tr' ? 'Sonuç bulunamadı' : 'No results found')
                    : (lang === 'tr' ? 'Henüz üretim yapılmamış' : 'No generations yet');
                document.getElementById('historyEmptyDesc').textContent = search
                    ? (lang === 'tr' ? 'Farklı bir arama terimi deneyin.' : 'Try a different search term.')
                    : (lang === 'tr' ? 'Görsel, video veya ses oluşturarak geçmişinizi burada görebilirsiniz.' : 'Start creating images, videos, or audio to see your history here.');
            } else {
                emptyEl.style.display = 'none';
            }
            
            // Auto-poll pending video jobs
            const pendingVideos = logs.filter(l => l.type === 'video' && l.status === 'pending' && l.job_id);
            pendingVideos.forEach(log => {
                setTimeout(() => pollVideoStatusFromHistory(log.id), 1000);
            });
        });
}

function renderHistory(logs) {
    const grid = document.getElementById('historyGrid');
    if (logs.length === 0) {
        grid.innerHTML = '<div class="no-data">' + t('noHistory') + '</div>';
        return;
    }
    let html = '';
    logs.forEach(log => {
        const isImage = log.type === 'image';
        const isVideo = log.type === 'video';
        const isAudio = log.type === 'audio';
        const date = new Date(log.created_at).toLocaleString();
        const promptPreview = log.prompt.length > 60 ? log.prompt.substring(0, 60) + '...' : log.prompt;
        html += `<div class="history-card${log.archived ? ' history-card-archived' : ''}" data-log-id="${log.id}" data-log-type="${log.type}" data-log-status="${log.status}">
            <div class="history-media">`;
        if (log.file_url && log.status === 'completed') {
            if (isImage) {
                html += `<img src="${log.file_url}" alt="Generated" loading="lazy" />`;
            } else if (isVideo) {
                html += `<video muted><source src="${log.file_url}" type="video/mp4"></video><div class="play-icon">▶</div>`;
            } else {
                html += `<div class="history-audio-preview"><audio controls style="width:100%;"><source src="${log.file_url}"></audio></div>`;
            }
        } else if (isVideo && log.status === 'pending' && log.job_id) {
            html += `<div class="history-pending video-pending">
                <div class="history-pending-spinner"></div>
                <span>⏳ Processing...</span>
                <button class="check-status-btn" onclick="event.stopPropagation(); pollVideoStatusFromHistory(${log.id})">🔄 Check Status</button>
            </div>`;
        } else if (log.status === 'failed') {
            html += `<div class="history-failed">❌ Failed</div>`;
        } else {
            html += `<div class="history-pending">⏳ Pending</div>`;
        }
        const styleLabel = log.style_ref
            ? `<span class="history-style-ref">${isImage ? '🎨' : (isVideo ? '🎬' : '🎵')} ${escapeHtml(log.style_ref)}</span>`
            : '';
        const paramsStr = log.params ? renderHistoryParams(log.params) : '';
        html += `</div>
            <div class="history-info">
                <div class="history-prompt">${escapeHtml(promptPreview)}</div>
                <div class="history-meta">${isImage ? '🖼️' : (isVideo ? '🎬' : '🎵')} ${escapeHtml(log.model)} · ${date}${styleLabel ? ' · ' + styleLabel : ''}</div>
                <div class="history-provider">${log.provider === 'comfyui' ? '⚡ ComfyUI' : '☁️ OpenRouter'}</div>
                ${paramsStr ? `<div class="history-params">${paramsStr}</div>` : ''}
                <div class="history-actions">
                    <button class="history-archive-btn${log.archived ? ' archived' : ''}" onclick="event.stopPropagation(); archiveHistoryItem(${log.id}, ${!!log.archived})" title="${lang === 'tr' ? (log.archived ? 'Geri yükle' : 'Arşivle') : (log.archived ? 'Restore' : 'Archive')}">${log.archived ? '📂' : '📦'}</button>
                    <button class="history-delete-btn" onclick="event.stopPropagation(); deleteHistoryItem(${log.id})" title="${lang === 'tr' ? 'Sil' : 'Delete'}">🗑️</button>
                </div>
            </div>
        </div>`;
    });
    grid.innerHTML = html;

    // Add click to view full
    currentHistoryLogs = logs;
    grid.querySelectorAll('.history-card').forEach((card, i) => {
        card.onclick = () => {
            const log = logs[i];
            if (log.file_url && log.status === 'completed') {
                currentHistoryIndex = i;
                renderResultFromLog(log);
                updateNavButtons();
                closeHistory();
            }
        };
    });
}

function renderResultFromLog(log) {
    const isImage = log.type === 'image';
    const isVideo = log.type === 'video';
    const isAudio = log.type === 'audio';
    // Switch to the correct mode
    if (isVideo) switchMode('video');
    else if (isAudio) switchMode('audio');
    else switchMode('image');
    // Set the prompt in the main input and result prompt box
    promptInput.value = log.prompt;
    promptInput.style.height = 'auto';
    promptInput.style.height = Math.min(promptInput.scrollHeight, 400) + 'px';
    clearBtn.style.display = 'flex';
    document.getElementById('resultPromptInput').value = log.prompt;
    autoResize(document.getElementById('resultPromptInput'));
    // Restore the style reference if one was used
    if (log.style_ref) {
        const allRefs = [...(styleRefs.painters || []), ...(styleRefs.directors || []), ...(styleRefs.musicians || [])];
        const ref = allRefs.find(r => r.name === log.style_ref);
        if (ref) selectStyleRef(ref);
        else clearStyleRef();
    } else {
        clearStyleRef();
    }
    // Show result section
    resultTitle.textContent = isImage ? t('resultImage') : (isVideo ? t('resultVideo') : t('resultAudio'));
    if (isAudio) {
        const ext = log.file_url.split('.').pop();
        resultMedia.innerHTML = `<audio controls autoplay style="width:100%;max-width:500px;"><source src="${log.file_url}" type="audio/${ext === 'mp3' ? 'mpeg' : 'wav'}"></audio>`;
    } else if (isVideo) {
        resultMedia.innerHTML = `<video controls autoplay muted><source src="${log.file_url}" type="video/mp4"></video>`;
    } else {
        resultMedia.innerHTML = `<img src="${log.file_url}" alt="Generated" />`;
    }
    const p = log.params || {};
    const styleRefHtml = log.style_ref
        ? `<div class="info-row"><span class="label">${t('styleRef')}</span><span class="value">${isImage ? '🎨' : (isVideo ? '🎬' : '🎵')} ${escapeHtml(log.style_ref)}</span></div>`
        : '';
    const aspectRatioHtml = p.aspect_ratio
        ? `<div class="info-row"><span class="label">${t('type') === 'Tür' ? 'En/Boy' : 'Aspect Ratio'}</span><span class="value">${escapeHtml(p.aspect_ratio)}</span></div>`
        : '';
    const imageSizeHtml = p.image_size
        ? `<div class="info-row"><span class="label">${t('resolution') === 'Çözünürlük' ? 'Boyut' : 'Size'}</span><span class="value">${escapeHtml(p.image_size)}</span></div>`
        : '';
    const durationHtml = p.duration
        ? `<div class="info-row"><span class="label">${t('duration')}</span><span class="value">${p.duration}s</span></div>`
        : '';
    const resolutionHtml = p.resolution
        ? `<div class="info-row"><span class="label">${t('resolution')}</span><span class="value">${escapeHtml(p.resolution)}</span></div>`
        : '';
    const genreHtml = p.genre
        ? `<div class="info-row"><span class="label">${t('genre')}</span><span class="value">${escapeHtml(p.genre)}</span></div>`
        : '';
    resultInfo.innerHTML = `
        <div class="info-row"><span class="label">${t('model')}</span><span class="value">${escapeHtml(log.model)}</span></div>
        <div class="info-row"><span class="label">Provider</span><span class="value">${log.provider === 'comfyui' ? '⚡ ComfyUI' : '☁️ OpenRouter'}</span></div>
        <div class="info-row"><span class="label">${t('type')}</span><span class="value">${isImage ? 'Image' : (isVideo ? 'Video' : 'Audio')}</span></div>
        <div class="info-row"><span class="label">${t('id')}</span><span class="value">#${log.id}</span></div>
        ${styleRefHtml}
        ${aspectRatioHtml}
        ${imageSizeHtml}
        ${durationHtml}
        ${resolutionHtml}
        ${genreHtml}
        <div class="info-row"><span class="label">${t('cost')}</span><span class="value">${log.cost ? '$' + parseFloat(log.cost).toFixed(6) : '-'}</span></div>
    `;
    generatedResult = log;
    downloadBtn.onclick = () => downloadResult();
    updateNavButtons();
    heroSection.style.display = 'none';
    loadingSection.style.display = 'none';
    resultSection.style.display = 'block';
    window.scrollTo({ top: 0, behavior: 'smooth' });
}

function navigateResult(direction) {
    const newIndex = currentHistoryIndex + direction;
    if (newIndex < 0 || newIndex >= currentHistoryLogs.length) return;
    const log = currentHistoryLogs[newIndex];
    if (!log.file_url || log.status !== 'completed') return;
    currentHistoryIndex = newIndex;
    renderResultFromLog(log);
    updateNavButtons();
}

function updateNavButtons() {
    const prevBtn = document.getElementById('resultNavPrev');
    const nextBtn = document.getElementById('resultNavNext');
    if (!prevBtn || !nextBtn) return;
    
    // Only show navigation when browsing from history with multiple items
    if (currentHistoryLogs.length > 1 && currentHistoryIndex >= 0) {
        // Show prev if not at first item
        const hasPrev = currentHistoryIndex > 0;
        const prevLog = hasPrev ? currentHistoryLogs[currentHistoryIndex - 1] : null;
        prevBtn.style.display = hasPrev && prevLog && prevLog.file_url && prevLog.status === 'completed' ? 'flex' : 'none';
        
        // Show next if not at last item
        const hasNext = currentHistoryIndex < currentHistoryLogs.length - 1;
        const nextLog = hasNext ? currentHistoryLogs[currentHistoryIndex + 1] : null;
        nextBtn.style.display = hasNext && nextLog && nextLog.file_url && nextLog.status === 'completed' ? 'flex' : 'none';
    } else {
        prevBtn.style.display = 'none';
        nextBtn.style.display = 'none';
    }
}

function renderHistoryPagination(pages) {
    const container = document.getElementById('historyPagination');
    if (pages <= 1) { container.innerHTML = ''; return; }
    let html = '';
    for (let i = 1; i <= pages; i++) {
        html += `<button class="${i === historyPage ? 'active' : ''}" onclick="loadHistory(${i})">${i}</button>`;
    }
    container.innerHTML = html;
}

function deleteHistoryItem(id) {
    if (!confirm(lang === 'tr' ? 'Bu kaydı silmek istediğinize emin misiniz?' : 'Are you sure you want to delete this record?')) return;
    
    fetch('php/api/user-auth.php?action=delete_history', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ id }),
    })
    .then(r => r.json())
    .then(data => {
        if (data.error) {
            showError(data.error);
            return;
        }
        loadHistory();
    })
    .catch(err => showError(t('errorNetwork') + err.message));
}

function archiveHistoryItem(id, isArchived) {
    const action = isArchived ? 'unarchive_history' : 'archive_history';
    fetch('php/api/user-auth.php?action=' + action, {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ id }),
    })
    .then(r => r.json())
    .then(data => {
        if (data.error) {
            showError(data.error);
            return;
        }
        loadHistory();
    })
    .catch(err => showError(t('errorNetwork') + err.message));
}

function adjustDuration(id, delta) {
    const input = document.getElementById(id);
    if (!input) return;
    let val = parseInt(input.value) || 0;
    val += delta;
    const min = parseInt(input.min) || 0;
    const max = parseInt(input.max) || 9999;
    const step = parseInt(input.step) || 1;
    if (val < min) val = min;
    if (val > max) val = max;
    input.value = val;
    // Trigger input event for any listeners
    input.dispatchEvent(new Event('input', { bubbles: true }));
}

function renderHistoryParams(params) {
    const labels = {
        aspect_ratio: 'AR',
        image_size: 'Size',
        duration: 'Dur',
        resolution: 'Res',
        genre: 'Genre',
    };
    return Object.entries(params)
        .filter(([,v]) => v)
        .map(([k, v]) => {
            const label = labels[k] || k;
            const val = k === 'duration' ? v + 's' : v;
            return `<span class="history-param-tag">${escapeHtml(label)}: ${escapeHtml(val)}</span>`;
        })
        .join(' ');
}

/* --- Subscription --- */
function openSubscriptionModal() {
    loadUserPlan();
    // Show which plan is current
    document.getElementById('currentFreeBadge').style.display = currentUser?.plan === 'free' ? 'block' : 'none';
    document.getElementById('currentMonthlyBadge').style.display = currentUser?.plan === 'monthly' ? 'block' : 'none';
    document.getElementById('subError').style.display = 'none';
    document.getElementById('subModal').classList.add('active');
}

function closeSubscriptionModal() {
    document.getElementById('subModal').classList.remove('active');
}

function subscribeMonthly() {
    document.getElementById('subError').textContent = 'Subscription is currently unavailable.';
    document.getElementById('subError').style.display = 'block';
}

/* --- API Keys --- */
function openSettings() {
    document.getElementById('newKeyDisplay').style.display = 'none';
    loadApiKeys();
    document.getElementById('settingsModal').classList.add('active');
}

function closeSettings() {
    document.getElementById('settingsModal').classList.remove('active');
}

function loadApiKeys() {
    fetch('php/api/api-keys.php?action=list')
        .then(r => r.json())
        .then(data => {
            const keys = data.data || [];
            const container = document.getElementById('apiKeysList');
            if (keys.length === 0) {
                container.innerHTML = '<div style="color:var(--text-muted);font-size:14px;padding:20px 0;text-align:center;">No API keys yet.</div>';
                return;
            }
            let html = '';
            keys.forEach(k => {
                html += `<div style="display:flex;align-items:center;justify-content:space-between;padding:10px 12px;background:var(--bg-tertiary);border-radius:8px;margin-bottom:8px;">
                    <div>
                        <div style="font-size:13px;font-weight:600;color:var(--text-primary);">${escapeHtml(k.name)}</div>
                        <code style="font-size:12px;color:var(--text-muted);">${escapeHtml(k.key_masked)}</code>
                        <div style="font-size:11px;color:var(--text-muted);margin-top:2px;">${k.active ? '✅ Active' : '❌ Revoked'} · Created ${new Date(k.created_at).toLocaleDateString()}</div>
                    </div>
                    ${k.active ? `<button class="del-btn" onclick="revokeApiKey(${k.id})" style="padding:5px 12px;border:1px solid #442;border-radius:6px;background:transparent;color:#f87171;font-size:12px;cursor:pointer;">Revoke</button>` : ''}
                </div>`;
            });
            container.innerHTML = html;
        });
}

function createApiKey() {
    const name = prompt('Name for this API key:', 'My Key');
    if (!name) return;
    fetch('php/api/api-keys.php?action=create', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ name }),
    })
    .then(r => r.json())
    .then(data => {
        if (data.error) { alert(data.error); return; }
        document.getElementById('newKeyValue').textContent = data.key;
        document.getElementById('newKeyDisplay').style.display = 'block';
        loadApiKeys();
    });
}

function revokeApiKey(id) {
    if (!confirm('Revoke this API key? This cannot be undone.')) return;
    fetch('php/api/api-keys.php?action=revoke', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ id }),
    })
    .then(r => r.json())
    .then(data => {
        if (data.error) { alert(data.error); return; }
        loadApiKeys();
    });
}

/* --- Utility --- */
function shakeElement(el) {
    el.style.animation = 'shake 0.4s ease'; el.style.borderColor = 'var(--accent-red)';
    setTimeout(() => { el.style.animation = ''; el.style.borderColor = ''; }, 500);
}
function escapeHtml(text) { const d = document.createElement('div'); d.textContent = text; return d.innerHTML; }

const style = document.createElement('style');
style.textContent = `@keyframes shake { 0%,100%{transform:translateX(0)} 10%,50%,90%{transform:translateX(-4px)} 30%,70%{transform:translateX(4px)} }`;
document.head.appendChild(style);
