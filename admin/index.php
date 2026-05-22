<?php
require_once __DIR__ . '/../php/config.php';
$apiKeyForJS = OPENROUTER_API_KEY;
?><!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin - ArtifexCanvas</title>
    <link rel="stylesheet" href="../css/style.css">
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif; background: #0f0f0f; color: #e0e0e0; }
        
        .admin-container { max-width: 1400px; margin: 0 auto; padding: 20px; }
        
        /* Login */
        .login-box { max-width: 400px; margin: 100px auto; background: #1a1a1a; border-radius: 12px; padding: 40px; }
        .login-box h1 { text-align: center; margin-bottom: 30px; color: #fff; }
        .login-box input { width: 100%; padding: 12px 16px; margin-bottom: 15px; background: #2a2a2a; border: 1px solid #333; border-radius: 8px; color: #fff; font-size: 16px; }
        .login-box input:focus { border-color: #8ab4f8; outline: none; }
        .login-box button { width: 100%; padding: 12px; background: #8ab4f8; color: #000; border: none; border-radius: 8px; font-size: 16px; font-weight: 600; cursor: pointer; }
        .login-box button:hover { background: #a8c7fa; }
        .login-error { color: #f28b82; text-align: center; margin-top: 10px; display: none; }
        
        /* Header */
        .admin-header { display: flex; justify-content: space-between; align-items: center; padding: 20px 0; border-bottom: 1px solid #2a2a2a; margin-bottom: 30px; }
        .admin-header h1 { font-size: 24px; color: #fff; }
        .admin-header .logout-btn { padding: 8px 20px; background: #333; color: #e0e0e0; border: none; border-radius: 8px; cursor: pointer; }
        .admin-header .logout-btn:hover { background: #444; }
        
        /* Stats */
        .stats-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(180px, 1fr)); gap: 15px; margin-bottom: 30px; }
        .stat-card { background: #1a1a1a; border-radius: 12px; padding: 20px; text-align: center; border: 1px solid #2a2a2a; }
        .stat-card .stat-value { font-size: 28px; font-weight: 700; color: #fff; }
        .stat-card .stat-label { font-size: 13px; color: #888; margin-top: 5px; text-transform: uppercase; letter-spacing: 0.5px; }
        .stat-card .stat-value.green { color: #34d399; }
        .stat-card .stat-value.red { color: #f87171; }
        .stat-card .stat-value.blue { color: #60a5fa; }
        .stat-card .stat-value.yellow { color: #fbbf24; }
        
        /* Filters */
        .filters { display: flex; gap: 10px; margin-bottom: 20px; flex-wrap: wrap; }
        .filters select, .filters input { padding: 10px 14px; background: #2a2a2a; border: 1px solid #333; border-radius: 8px; color: #e0e0e0; font-size: 14px; }
        .filters select:focus, .filters input:focus { border-color: #8ab4f8; outline: none; }
        .filters input[type="text"] { flex: 1; min-width: 200px; }
        
        /* Table */
        .logs-table { width: 100%; background: #1a1a1a; border-radius: 12px; overflow: hidden; border: 1px solid #2a2a2a; }
        .logs-table table { width: 100%; border-collapse: collapse; }
        .logs-table th { background: #222; padding: 12px 15px; text-align: left; font-size: 12px; text-transform: uppercase; letter-spacing: 0.5px; color: #888; border-bottom: 1px solid #333; }
        .logs-table td { padding: 12px 15px; border-bottom: 1px solid #2a2a2a; font-size: 14px; }
        .logs-table tr:hover td { background: #222; }
        
        .badge { display: inline-block; padding: 3px 10px; border-radius: 20px; font-size: 12px; font-weight: 500; }
        .badge-image { background: rgba(96, 165, 250, 0.15); color: #60a5fa; }
        .badge-video { background: rgba(251, 191, 36, 0.15); color: #fbbf24; }
        .badge-audio { background: rgba(167, 139, 250, 0.15); color: #a78bfa; }
        .badge-completed { background: rgba(52, 211, 153, 0.15); color: #34d399; }
        .badge-failed { background: rgba(248, 113, 113, 0.15); color: #f87171; }
        .badge-pending { background: rgba(251, 191, 36, 0.15); color: #fbbf24; }
        
        .prompt-cell { max-width: 300px; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
        .model-cell { color: #8ab4f8; }
        
        .view-link { color: #8ab4f8; text-decoration: none; }
        .view-link:hover { text-decoration: underline; }
        
        /* Pagination */
        .pagination { display: flex; justify-content: center; gap: 8px; margin-top: 20px; }
        .pagination button { padding: 8px 14px; background: #2a2a2a; border: 1px solid #333; border-radius: 6px; color: #e0e0e0; cursor: pointer; }
        .pagination button:hover { background: #333; }
        .pagination button.active { background: #8ab4f8; color: #000; border-color: #8ab4f8; }
        .pagination button:disabled { opacity: 0.4; cursor: default; }
        
        /* Modal */
        .modal-overlay { display: none; position: fixed; top: 0; left: 0; right: 0; bottom: 0; background: rgba(0,0,0,0.8); z-index: 1000; justify-content: center; align-items: center; }
        .modal-overlay.active { display: flex; }
        .modal-content { background: #1a1a1a; border-radius: 16px; padding: 30px; max-width: 800px; width: 90%; max-height: 90vh; overflow-y: auto; border: 1px solid #333; }
        .modal-content h2 { color: #fff; margin-bottom: 15px; }
        .modal-content .close-btn { float: right; background: none; border: none; color: #888; font-size: 24px; cursor: pointer; }
        .modal-content .close-btn:hover { color: #fff; }
        .modal-content .detail-row { margin-bottom: 10px; }
        .modal-content .detail-row strong { color: #888; display: inline-block; min-width: 120px; }
        .modal-content .detail-row span { color: #e0e0e0; }
        .modal-content img, .modal-content video { max-width: 100%; border-radius: 8px; margin-top: 15px; }
        .modal-content .prompt-text { background: #2a2a2a; padding: 15px; border-radius: 8px; margin: 10px 0; line-height: 1.6; white-space: pre-wrap; }
        
        .loading { text-align: center; padding: 40px; color: #888; }
        .no-data { text-align: center; padding: 40px; color: #888; }
        
        /* Admin Tabs */
        .admin-tabs { display: flex; gap: 4px; margin-bottom: 24px; background: var(--bg-tertiary); border-radius: var(--radius-sm); padding: 4px; width: fit-content; }
        .admin-tab { padding: 8px 20px; background: transparent; border: none; border-radius: 6px; color: var(--text-muted); font-size: 14px; font-weight: 500; cursor: pointer; transition: all var(--transition); font-family: var(--font); }
        .admin-tab:hover { color: var(--text-secondary); }
        .admin-tab.active { background: var(--bg-hover); color: var(--text-primary); }
        
        /* Style Refs Admin */
        .refs-header { display: flex; justify-content: space-between; align-items: center; margin-bottom: 16px; }
        .refs-header h2 { font-size: 18px; color: #fff; }
        .add-btn { padding: 8px 16px; background: #8ab4f8; color: #000; border: none; border-radius: 8px; font-size: 13px; font-weight: 600; cursor: pointer; }
        .add-btn:hover { background: #a8c7fa; }
        
        .refs-grid { display: grid; grid-template-columns: repeat(6, 1fr); gap: 8px; }
        @media (max-width: 1100px) { .refs-grid { grid-template-columns: repeat(4, 1fr); } }
        @media (max-width: 700px) { .refs-grid { grid-template-columns: repeat(2, 1fr); } }
        .ref-card { background: #1a1a1a; border: 1px solid #2a2a2a; border-radius: 10px; padding: 12px; }
        .ref-card .ref-thumb { width: 70px; height: 70px; flex-shrink: 0; border-radius: 8px; overflow: hidden; background: #2a2a2a; }
        .ref-card .ref-thumb img { width: 100%; height: 100%; object-fit: cover; }
        .ref-card h3 { font-size: 14px; color: #fff; margin-bottom: 3px; }
        .ref-card .ref-era { font-size: 11px; color: #8ab4f8; margin-bottom: 4px; }
        .ref-card .ref-desc { font-size: 12px; color: #9aa0a6; margin-bottom: 6px; line-height: 1.3; }
        .ref-card .ref-meta { font-size: 10px; color: #5f6368; margin-bottom: 8px; }
        .ref-card .ref-actions { display: flex; gap: 6px; }
        .ref-card .ref-actions button { padding: 4px 10px; border: 1px solid #333; border-radius: 6px; font-size: 11px; cursor: pointer; font-family: var(--font); }
        .ref-card .edit-btn { background: #2a2a2a; color: #e0e0e0; }
        .ref-card .edit-btn:hover { background: #333; }
        .ref-card .del-btn { background: transparent; color: #f87171; border-color: #442; }
        .ref-card .del-btn:hover { background: rgba(248,113,113,0.1); }
        
        /* Form */
        .form-group { margin-bottom: 14px; }
        .form-group label { display: block; font-size: 13px; color: #9aa0a6; margin-bottom: 4px; }
        .form-group input, .form-group textarea, .form-group select { width: 100%; padding: 10px 12px; background: #2a2a2a; border: 1px solid #333; border-radius: 8px; color: #fff; font-size: 14px; font-family: var(--font); }
        .form-group input:focus, .form-group textarea:focus, .form-group select:focus { border-color: #8ab4f8; outline: none; }
        .form-group textarea { min-height: 80px; resize: vertical; }
        .form-row { display: flex; gap: 10px; }
        .form-row .form-group { flex: 1; }
        .form-actions { display: flex; gap: 8px; justify-content: flex-end; margin-top: 16px; }
        .form-actions button { padding: 8px 20px; border-radius: 8px; font-size: 14px; font-weight: 500; cursor: pointer; font-family: var(--font); }
        .form-actions .save-btn { background: #8ab4f8; color: #000; border: none; }
        .form-actions .save-btn:hover { background: #a8c7fa; }
        .form-actions .cancel-btn { background: #2a2a2a; color: #e0e0e0; border: 1px solid #333; }
        .form-actions .cancel-btn:hover { background: #333; }
        
        .array-input { display: flex; gap: 6px; margin-bottom: 6px; }
        .array-input input { flex: 1; }
        .array-input .rm-btn { padding: 6px 10px; background: transparent; border: 1px solid #442; border-radius: 6px; color: #f87171; cursor: pointer; font-size: 16px; }
        .add-array-btn { padding: 4px 12px; background: transparent; border: 1px dashed #444; border-radius: 6px; color: #9aa0a6; cursor: pointer; font-size: 12px; }
        .add-array-btn:hover { border-color: #8ab4f8; color: #8ab4f8; }
        .ref-cat { color: #34d399; font-size: 11px; font-weight: 500; }
    </style>
</head>
<body>
    <div class="admin-container" id="app">
        <!-- Login Form -->
        <div id="loginSection" class="login-box">
            <h1>🔐 Admin Login</h1>
            <input type="text" id="loginUser" placeholder="Username" />
            <input type="password" id="loginPass" placeholder="Password" />
            <button onclick="handleLogin()">Sign In</button>
            <div id="loginError" class="login-error">Invalid credentials</div>
        </div>

        <!-- Admin Panel -->
        <div id="adminSection" style="display:none;">
            <div class="admin-header">
                <h1>📊 ArtifexCanvas Admin</h1>
                <button class="logout-btn" onclick="handleLogout()">Logout</button>
            </div>

            <!-- Tabs -->
            <div class="admin-tabs">
                <button class="admin-tab active" data-tab="logs" onclick="switchAdminTab('logs')">📋 Generation Logs</button>
                <button class="admin-tab" data-tab="refs" onclick="switchAdminTab('refs')">🎨 Style References</button>
            </div>

            <!-- Logs Section -->
            <div id="logsSection">
                <!-- Stats -->
                <div class="stats-grid" id="statsGrid"></div>

                <!-- Filters -->
                <div class="filters">
                    <select id="filterType" onchange="loadLogs()">
                        <option value="">All Types</option>
                        <option value="image">Image</option>
                        <option value="video">Video</option>
                        <option value="audio">Audio</option>
                    </select>
                    <select id="filterStatus" onchange="loadLogs()">
                        <option value="">All Status</option>
                        <option value="completed">Completed</option>
                        <option value="pending">Pending</option>
                        <option value="failed">Failed</option>
                    </select>
                    <input type="text" id="searchInput" placeholder="Search prompts, models, IPs..." onkeyup="if(event.key==='Enter')loadLogs()" />
                    <button onclick="loadLogs()" style="padding:10px 20px;background:#333;border:1px solid #444;border-radius:8px;color:#e0e0e0;cursor:pointer;">Search</button>
                </div>

                <!-- Table -->
                <div class="logs-table" id="logsTable"></div>
                
                <!-- Pagination -->
                <div class="pagination" id="pagination"></div>
            </div>

            <!-- Style Refs Section -->
            <div id="refsSection" style="display:none;">
                <div class="refs-header">
                    <h2>🎨 Style References</h2>
                    <div style="display:flex;gap:8px;">
                        <button class="add-btn" onclick="openAIGenerate()" style="background:#34d399;">🤖 AI Generate</button>
                        <button class="add-btn" onclick="openRefForm()">+ Add New</button>
                    </div>
                </div>
                <!-- Refs Filters -->
                <div class="filters" style="margin-bottom:16px;">
                    <select id="refFilterType" onchange="filterRefs()">
                        <option value="">All Types</option>
                        <option value="painter">🎨 Painter</option>
                        <option value="director">🎬 Director</option>
                        <option value="musician">🎵 Musician</option>
                    </select>
                    <select id="refFilterCategory" onchange="filterRefs()">
                        <option value="">All Categories</option>
                    </select>
                    <select id="refFilterEra" onchange="filterRefs()">
                        <option value="">All Eras</option>
                    </select>
                    <input type="text" id="refFilterSearch" placeholder="Search by name, description..." onkeyup="if(event.key==='Enter')filterRefs()" />
                    <button onclick="filterRefs()" style="padding:10px 20px;background:#333;border:1px solid #444;border-radius:8px;color:#e0e0e0;cursor:pointer;">Search</button>
                </div>
                <div class="refs-grid" id="refsGrid"></div>
            </div>
        </div>
    </div>

    <!-- Detail Modal -->
    <div class="modal-overlay" id="detailModal">
        <div class="modal-content">
            <button class="close-btn" onclick="closeModal()">&times;</button>
            <h2 id="modalTitle">Detail</h2>
            <div id="modalBody"></div>
        </div>
    </div>

    <!-- Ref Form Modal -->
    <div class="modal-overlay" id="refFormModal">
        <div class="modal-content" style="max-width:800px;">
            <button class="close-btn" onclick="closeRefForm()">&times;</button>
            <h2 id="refFormTitle">Add Style Reference</h2>
            <form id="refForm" onsubmit="saveRef(event)">
                <input type="hidden" id="refId" value="" />
                <div class="form-row">
                    <div class="form-group">
                        <label>Type</label>
                        <select id="refType" required>
                            <option value="painter">🎨 Painter</option>
                            <option value="director">🎬 Director</option>
                            <option value="musician">🎵 Musician</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label>Sort Order</label>
                        <input type="number" id="refSort" value="0" />
                    </div>
                </div>
                <div style="background:#2a2a2a;border-radius:8px;padding:12px;margin-bottom:14px;">
                    <div style="font-size:12px;color:#9aa0a6;margin-bottom:8px;">🌐 English</div>
                    <div class="form-row">
                        <div class="form-group">
                            <label>Name (EN)</label>
                            <input type="text" id="refName" required placeholder="e.g. Vincent van Gogh" />
                        </div>
                        <div class="form-group">
                            <label>Era / Period (EN)</label>
                            <input type="text" id="refEra" required placeholder="e.g. Post-Impressionism" />
                        </div>
                    </div>
                    <div class="form-row">
                        <div class="form-group">
                            <label>Category (EN)</label>
                            <input type="text" id="refCategory" placeholder="e.g. Classic, Modern, Romantic" />
                        </div>
                        <div class="form-group">
                            <label>&nbsp;</label>
                            <input type="text" disabled style="opacity:0.3;" placeholder="Leave blank if unsure" />
                        </div>
                    </div>
                    <div class="form-group">
                        <label>Description (EN)</label>
                        <textarea id="refDesc" required placeholder="Describe the visual style in English..."></textarea>
                    </div>
                </div>
                <div style="background:#1a2a1a;border-radius:8px;padding:12px;margin-bottom:14px;border:1px solid #2a3a2a;">
                    <div style="font-size:12px;color:#34d399;margin-bottom:8px;">🇹🇷 Turkish</div>
                    <div class="form-row">
                        <div class="form-group">
                            <label>Name (TR)</label>
                            <input type="text" id="refNameTr" placeholder="Turkish name (leave blank to use EN)" />
                        </div>
                        <div class="form-group">
                            <label>Era / Period (TR)</label>
                            <input type="text" id="refEraTr" placeholder="Turkish era name" />
                        </div>
                    </div>
                    <div class="form-row">
                        <div class="form-group">
                            <label>Category (TR)</label>
                            <input type="text" id="refCategoryTr" placeholder="Turkish category" />
                        </div>
                        <div class="form-group">
                            <label>&nbsp;</label>
                            <input type="text" disabled style="opacity:0.3;" placeholder="Leave blank to use EN" />
                        </div>
                    </div>
                    <div class="form-group">
                        <label>Description (TR)</label>
                        <textarea id="refDescTr" placeholder="Turkish description..."></textarea>
                    </div>
                </div>
                <div class="form-group" id="imagesGroup">
                    <label>Example Image URLs (for painters)</label>
                    <div id="imagesList"></div>
                    <button type="button" class="add-array-btn" onclick="addArrayItem('imagesList', '')">+ Add Image URL</button>
                </div>
                <div class="form-group" id="moviesGroup" style="display:none;">
                    <label>Famous Movies (for directors)</label>
                    <div id="moviesList"></div>
                    <button type="button" class="add-array-btn" onclick="addArrayItem('moviesList', '')">+ Add Movie</button>
                </div>
                <div class="form-group" id="songsGroup" style="display:none;">
                    <label>Known Songs (for musicians)</label>
                    <div id="songsList"></div>
                    <button type="button" class="add-array-btn" onclick="addArrayItem('songsList', '')">+ Add Song</button>
                </div>
                <div class="form-actions">
                    <button type="button" class="cancel-btn" onclick="closeRefForm()">Cancel</button>
                    <button type="submit" class="save-btn">Save</button>
                </div>
            </form>
        </div>
    </div>

    <!-- AI Generate Modal -->
    <div class="modal-overlay" id="aiGenModal">
        <div class="modal-content" style="max-width:600px;">
            <button class="close-btn" onclick="closeAIGenerate()">&times;</button>
            <h2>🤖 AI Generate Style Reference</h2>
            <p style="color:#9aa0a6;font-size:14px;margin-bottom:16px;">Describe a painter or director and AI will create a style reference entry using OpenRouter.</p>
            <div class="form-group">
                <label>Type</label>
                <select id="aiRefType">
                    <option value="painter">🎨 Painter</option>
                    <option value="director">🎬 Director</option>
                    <option value="musician">🎵 Musician</option>
                </select>
            </div>
            <div class="form-group">
                <label>Describe the artist/director</label>
                <textarea id="aiPrompt" rows="3" placeholder="e.g. A Japanese woodblock print artist known for The Great Wave off Kanagawa" style="width:100%;padding:10px 12px;background:#2a2a2a;border:1px solid #333;border-radius:8px;color:#fff;font-size:14px;font-family:var(--font);resize:vertical;"></textarea>
            </div>
            <div class="form-actions">
                <button type="button" class="cancel-btn" onclick="closeAIGenerate()">Cancel</button>
                <button type="button" class="save-btn" onclick="runAIGenerate()" id="aiGenBtn">✨ Generate with AI</button>
            </div>
            <div id="aiGenResult" style="display:none;margin-top:16px;padding:16px;background:#1a2a1a;border-radius:8px;border:1px solid #2a3a2a;"></div>
        </div>
    </div>

    <script>
        let currentPage = 1;
        let totalPages = 1;
        let refsData = [];

        // Check auth on load
        fetch('../php/admin/auth.php?action=check')
            .then(r => r.json())
            .then(data => {
                if (data.logged_in) {
                    showAdmin();
                }
            });

        function handleLogin() {
            const username = document.getElementById('loginUser').value;
            const password = document.getElementById('loginPass').value;
            
            fetch('../php/admin/auth.php?action=login', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ username, password })
            })
            .then(r => {
                if (r.ok) return r.json();
                throw new Error('Invalid');
            })
            .then(() => showAdmin())
            .catch(() => {
                document.getElementById('loginError').style.display = 'block';
            });
        }

        function handleLogout() {
            fetch('../php/admin/auth.php?action=logout')
                .then(() => {
                    document.getElementById('adminSection').style.display = 'none';
                    document.getElementById('loginSection').style.display = 'block';
                });
        }

        function showAdmin() {
            document.getElementById('loginSection').style.display = 'none';
            document.getElementById('adminSection').style.display = 'block';
            loadLogs();
            loadRefs();
        }

        /* --- Tab Switching --- */
        function switchAdminTab(tab) {
            document.querySelectorAll('.admin-tab').forEach(t => t.classList.toggle('active', t.dataset.tab === tab));
            document.getElementById('logsSection').style.display = tab === 'logs' ? 'block' : 'none';
            document.getElementById('refsSection').style.display = tab === 'refs' ? 'block' : 'none';
            if (tab === 'refs') {
                // Reset filters
                document.getElementById('refFilterType').value = '';
                document.getElementById('refFilterCategory').innerHTML = '<option value="">All Categories</option>';
                document.getElementById('refFilterEra').innerHTML = '<option value="">All Eras</option>';
                document.getElementById('refFilterSearch').value = '';
                loadRefs();
            }
        }

        /* --- Logs (unchanged) --- */
        function loadLogs(page = 1) {
            currentPage = page;
            const type = document.getElementById('filterType').value;
            const status = document.getElementById('filterStatus').value;
            const search = document.getElementById('searchInput').value;

            const params = new URLSearchParams({ page: currentPage, limit: 20 });
            if (type) params.append('type', type);
            if (status) params.append('status', status);
            if (search) params.append('search', search);

            fetch('../php/admin/get-logs.php?' + params.toString())
                .then(r => r.json())
                .then(data => {
                    renderStats(data.stats);
                    renderTable(data.logs);
                    renderPagination(data.pages);
                    totalPages = data.pages;
                });
        }

        function renderStats(stats) {
            if (!stats) return;
            document.getElementById('statsGrid').innerHTML = `
                <div class="stat-card"><div class="stat-value blue">${stats.total || 0}</div><div class="stat-label">Total Generations</div></div>
                <div class="stat-card"><div class="stat-value blue">${stats.total_images || 0}</div><div class="stat-label">Images</div></div>
                <div class="stat-card"><div class="stat-value yellow">${stats.total_videos || 0}</div><div class="stat-label">Videos</div></div>
                <div class="stat-card"><div class="stat-value purple">${stats.total_audio || 0}</div><div class="stat-label">Audio</div></div>
                <div class="stat-card"><div class="stat-value green">${stats.completed || 0}</div><div class="stat-label">Completed</div></div>
                <div class="stat-card"><div class="stat-value red">${stats.failed || 0}</div><div class="stat-label">Failed</div></div>
                <div class="stat-card"><div class="stat-value yellow">${stats.pending || 0}</div><div class="stat-label">Pending</div></div>
                <div class="stat-card"><div class="stat-value">${stats.total_cost ? '$' + parseFloat(stats.total_cost).toFixed(6) : '$0.00'}</div><div class="stat-label">Total Cost</div></div>
            `;
        }

        function renderTable(logs) {
            if (!logs || logs.length === 0) {
                document.getElementById('logsTable').innerHTML = '<div class="no-data">No generation logs found</div>';
                return;
            }

            let html = `<table>
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Type</th>
                        <th>Model</th>
                        <th>Style Ref</th>
                        <th>Prompt</th>
                        <th>Status</th>
                        <th>IP</th>
                        <th>User</th>
                        <th>Cost</th>
                        <th>Date</th>
                        <th>Action</th>
                    </tr>
                </thead>
                <tbody>`;

            logs.forEach(log => {
                const typeBadge = log.type === 'image' ? 'badge-image' : (log.type === 'video' ? 'badge-video' : 'badge-audio');
                const statusBadge = 'badge-' + log.status;
                const date = new Date(log.created_at).toLocaleString();
                const cost = log.cost ? '$' + parseFloat(log.cost).toFixed(6) : '-';
                const promptPreview = log.prompt.length > 80 ? log.prompt.substring(0, 80) + '...' : log.prompt;
                const styleRefDisplay = log.style_ref ? esc(log.style_ref) : '-';

                html += `<tr>
                    <td>#${log.id}</td>
                    <td><span class="badge ${typeBadge}">${log.type}</span></td>
                    <td class="model-cell">${esc(log.model)}</td>
                    <td style="color:#c084fc;font-size:13px;">${styleRefDisplay}</td>
                    <td class="prompt-cell" title="${esc(log.prompt)}">${promptPreview}</td>
                    <td><span class="badge ${statusBadge}">${log.status}</span></td>
                    <td>${esc(log.user_ip)}</td>
                    <td>${log.username ? esc(log.username) : '-'}</td>
                    <td>${cost}</td>
                    <td>${date}</td>
                    <td><a href="#" class="view-link" onclick="showDetail(${log.id})">View</a></td>
                </tr>`;
            });

            html += '</tbody></table>';
            document.getElementById('logsTable').innerHTML = html;
        }

        function renderPagination(pages) {
            if (pages <= 1) {
                document.getElementById('pagination').innerHTML = '';
                return;
            }
            let html = '';
            for (let i = 1; i <= pages; i++) {
                const active = i === currentPage ? 'active' : '';
                html += `<button class="${active}" onclick="loadLogs(${i})">${i}</button>`;
            }
            document.getElementById('pagination').innerHTML = html;
        }

        function renderParams(params) {
            const labels = {
                aspect_ratio: 'Aspect Ratio',
                image_size: 'Image Size',
                duration: 'Duration',
                resolution: 'Resolution',
                genre: 'Genre',
            };
            let html = '<div class="detail-row" style="border-top:1px solid #333;padding-top:10px;margin-top:10px;"><strong style="color:#8ab4f8;">Parameters</strong></div>';
            for (const [key, val] of Object.entries(params)) {
                if (val) {
                    const label = labels[key] || key.replace(/_/g, ' ').replace(/\b\w/g, c => c.toUpperCase());
                    const displayVal = key === 'duration' ? val + 's' : key === 'cost' ? '$' + parseFloat(val).toFixed(6) : val;
                    html += `<div class="detail-row"><strong>${esc(label)}:</strong> <span>${esc(displayVal)}</span></div>`;
                }
            }
            return html;
        }

        function showDetail(id) {
            // Fetch single log detail
            const params = new URLSearchParams({ page: 1, limit: 1 });
            fetch('../php/admin/get-logs.php?' + params.toString())
                .then(r => r.json())
                .then(data => {
                    // Reload and find the log by scanning all pages isn't ideal,
                    // so we use a simpler approach: search by ID
                    fetch('../php/admin/get-logs.php?limit=1000')
                        .then(r => r.json())
                        .then(allData => {
                            const log = (allData.logs || []).find(l => l.id == id);
                            if (!log) return;
                            
                            const modal = document.getElementById('detailModal');
                            document.getElementById('modalTitle').textContent = `Generation #${log.id} - ${log.type.toUpperCase()}`;
                            
                            let mediaHtml = '';
                            if (log.file_url && log.status === 'completed') {
                                if (log.type === 'image') {
                                    mediaHtml = `<img src="${log.file_url}" alt="Generated" />`;
                                } else if (log.type === 'video') {
                                    mediaHtml = `<video controls><source src="${log.file_url}" type="video/mp4"></video>`;
                                } else {
                                    const ext = log.file_url.split('.').pop();
                                    mediaHtml = `<audio controls style="width:100%;max-width:500px;"><source src="${log.file_url}" type="audio/${ext === 'mp3' ? 'mpeg' : 'wav'}"></audio>`;
                                }
                            }

                            document.getElementById('modalBody').innerHTML = `
                                <div class="detail-row"><strong>Type:</strong> <span class="badge ${log.type === 'image' ? 'badge-image' : (log.type === 'video' ? 'badge-video' : 'badge-audio')}">${log.type}</span></div>
                                <div class="detail-row"><strong>Model:</strong> <span>${log.model}</span></div>
                                <div class="detail-row"><strong>Status:</strong> <span class="badge badge-${log.status}">${log.status}</span></div>
                                <div class="detail-row"><strong>IP Address:</strong> <span>${log.user_ip}</span></div>
                                <div class="detail-row"><strong>Style Ref:</strong> <span>${log.style_ref ? log.style_ref : '-'}</span></div>
                                <div class="detail-row"><strong>Cost:</strong> <span>${log.cost ? '$' + parseFloat(log.cost).toFixed(6) : '-'}</span></div>
                                <div class="detail-row"><strong>Created:</strong> <span>${new Date(log.created_at).toLocaleString()}</span></div>
                                <div class="detail-row"><strong>Completed:</strong> <span>${log.completed_at ? new Date(log.completed_at).toLocaleString() : '-'}</span></div>
                                ${log.params ? renderParams(log.params) : ''}
                                <div class="detail-row"><strong>Prompt:</strong></div>
                                <div class="prompt-text">${log.prompt}</div>
                                ${log.error_message ? `<div class="detail-row"><strong>Error:</strong> <span style="color:#f87171;">${log.error_message}</span></div>` : ''}
                                ${mediaHtml}
                            `;
                            modal.classList.add('active');
                        });
                });
        }

        function closeModal() {
            document.getElementById('detailModal').classList.remove('active');
        }

        // Close modal on overlay click
        document.getElementById('detailModal').addEventListener('click', function(e) {
            if (e.target === this) closeModal();
        });
        document.getElementById('refFormModal').addEventListener('click', function(e) {
            if (e.target === this) closeRefForm();
        });

        /* --- Style References CRUD --- */
        function loadRefs() {
            fetch('../php/api/style-refs.php?action=list')
                .then(r => r.json())
                .then(data => {
                    refsData = data.data || [];
                    populateRefFilters(refsData);
                    renderRefs(refsData);
                });
        }

        function populateRefFilters(refs) {
            // Populate category dropdown
            const cats = [...new Set(refs.map(r => r.category).filter(Boolean))].sort();
            const catSelect = document.getElementById('refFilterCategory');
            catSelect.innerHTML = '<option value="">All Categories</option>' + cats.map(c => `<option value="${esc(c)}">${esc(c)}</option>`).join('');

            // Populate era dropdown
            const eras = [...new Set(refs.map(r => r.era).filter(Boolean))].sort();
            const eraSelect = document.getElementById('refFilterEra');
            eraSelect.innerHTML = '<option value="">All Eras</option>' + eras.map(e => `<option value="${esc(e)}">${esc(e)}</option>`).join('');
        }

        function filterRefs() {
            const type = document.getElementById('refFilterType').value;
            const category = document.getElementById('refFilterCategory').value;
            const era = document.getElementById('refFilterEra').value;
            const search = document.getElementById('refFilterSearch').value.toLowerCase().trim();

            let filtered = refsData;
            if (type) filtered = filtered.filter(r => r.ref_type === type);
            if (category) filtered = filtered.filter(r => r.category === category);
            if (era) filtered = filtered.filter(r => r.era === era);
            if (search) {
                filtered = filtered.filter(r =>
                    r.name.toLowerCase().includes(search) ||
                    (r.name_tr || '').toLowerCase().includes(search) ||
                    r.description.toLowerCase().includes(search) ||
                    (r.description_tr || '').toLowerCase().includes(search) ||
                    (r.era || '').toLowerCase().includes(search) ||
                    (r.category || '').toLowerCase().includes(search)
                );
            }
            renderRefs(filtered);
        }

        function renderRefs(refs) {
            const grid = document.getElementById('refsGrid');
            if (refs.length === 0) {
                grid.innerHTML = '<div class="no-data">No style references found. Add one!</div>';
                return;
            }
            let html = '';
            refs.forEach(ref => {
                const icon = ref.ref_type === 'painter' ? '🎨' : (ref.ref_type === 'director' ? '🎬' : '🎵');
                const images = ref.example_images || [];
                const movies = ref.movies || [];
                const songs = ref.known_songs || [];
                
                // Build meta string with only relevant fields
                let metaParts = [ref.ref_type];
                if (ref.ref_type === 'painter' && images.length > 0) metaParts.push(images.length + ' images');
                if (ref.ref_type === 'director' && movies.length > 0) metaParts.push(movies.length + ' movies');
                if (ref.ref_type === 'musician' && songs.length > 0) metaParts.push(songs.length + ' songs');
                metaParts.push('order: ' + (ref.sort_order || 0));
                const metaStr = metaParts.join(' · ');
                
                // Thumbnail for painters
                let thumbHtml = '';
                if (ref.ref_type === 'painter' && images.length > 0) {
                    thumbHtml = `<div class="ref-thumb"><img src="${esc(images[0])}" alt="${esc(ref.name)}" loading="lazy" onerror="this.parentElement.style.display='none'" /></div>`;
                }
                
                html += `<div class="ref-card"${thumbHtml ? ' style="display:flex;gap:12px;"' : ''}>
                    ${thumbHtml}
                    <div style="flex:1;min-width:0;">
                        <h3>${icon} ${esc(ref.name)}</h3>
                        <div class="ref-era">${esc(ref.era)}${ref.category ? ' · <span class="ref-cat">' + esc(ref.category) + '</span>' : ''}</div>
                        <div class="ref-desc">${esc(ref.description)}</div>
                        <div class="ref-meta">${metaStr}</div>
                        <div class="ref-actions">
                            <button class="edit-btn" onclick="editRef(${ref.id})">✏️ Edit</button>
                            <button class="del-btn" onclick="deleteRef(${ref.id})">🗑️ Delete</button>
                        </div>
                    </div>
                </div>`;
            });
            grid.innerHTML = html;
        }

        function openRefForm() {
            document.getElementById('refFormTitle').textContent = 'Add Style Reference';
            document.getElementById('refId').value = '';
            document.getElementById('refType').value = 'painter';
            document.getElementById('refName').value = '';
            document.getElementById('refNameTr').value = '';
            document.getElementById('refEra').value = '';
            document.getElementById('refEraTr').value = '';
            document.getElementById('refCategory').value = '';
            document.getElementById('refCategoryTr').value = '';
            document.getElementById('refDesc').value = '';
            document.getElementById('refDescTr').value = '';
            document.getElementById('refSort').value = '0';
            document.getElementById('imagesList').innerHTML = '';
            document.getElementById('moviesList').innerHTML = '';
            document.getElementById('songsList').innerHTML = '';
            toggleRefTypeFields('painter');
            document.getElementById('refFormModal').classList.add('active');
        }

        function closeRefForm() {
            document.getElementById('refFormModal').classList.remove('active');
        }

        document.getElementById('refType').addEventListener('change', function() {
            toggleRefTypeFields(this.value);
        });

        function toggleRefTypeFields(type) {
            document.getElementById('imagesGroup').style.display = type === 'painter' ? 'block' : 'none';
            document.getElementById('moviesGroup').style.display = type === 'director' ? 'block' : 'none';
            document.getElementById('songsGroup').style.display = type === 'musician' ? 'block' : 'none';
        }

        function addArrayItem(containerId, value) {
            const container = document.getElementById(containerId);
            const div = document.createElement('div');
            div.className = 'array-input';
            div.innerHTML = `<input type="text" value="${esc(value)}" placeholder="Enter value..." />
                <button type="button" class="rm-btn" onclick="this.parentElement.remove()">✕</button>`;
            container.appendChild(div);
        }

        function saveRef(e) {
            e.preventDefault();
            const id = document.getElementById('refId').value;
            const type = document.getElementById('refType').value;
            const data = {
                ref_type: type,
                name: document.getElementById('refName').value,
                name_tr: document.getElementById('refNameTr').value || document.getElementById('refName').value,
                era: document.getElementById('refEra').value,
                era_tr: document.getElementById('refEraTr').value || document.getElementById('refEra').value,
                category: document.getElementById('refCategory').value || null,
                category_tr: document.getElementById('refCategoryTr').value || document.getElementById('refCategory').value || null,
                description: document.getElementById('refDesc').value,
                description_tr: document.getElementById('refDescTr').value || document.getElementById('refDesc').value,
                sort_order: parseInt(document.getElementById('refSort').value) || 0,
                example_images: [],
                movies: [],
                known_songs: [],
            };

            document.querySelectorAll('#imagesList .array-input input').forEach(inp => {
                if (inp.value.trim()) data.example_images.push(inp.value.trim());
            });
            document.querySelectorAll('#moviesList .array-input input').forEach(inp => {
                if (inp.value.trim()) data.movies.push(inp.value.trim());
            });
            document.querySelectorAll('#songsList .array-input input').forEach(inp => {
                if (inp.value.trim()) data.known_songs.push(inp.value.trim());
            });

            const url = id 
                ? '../php/api/style-refs.php?action=update&id=' + id
                : '../php/api/style-refs.php?action=create';

            fetch(url, {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify(data),
            })
            .then(r => r.json())
            .then(result => {
                if (result.error) { alert('Error: ' + result.error); return; }
                closeRefForm();
                loadRefs();
            });
        }

        function editRef(id) {
            fetch('../php/api/style-refs.php?action=get&id=' + id)
                .then(r => r.json())
                .then(ref => {
                    document.getElementById('refFormTitle').textContent = 'Edit: ' + ref.name;
                    document.getElementById('refId').value = ref.id;
                    document.getElementById('refType').value = ref.ref_type;
                    document.getElementById('refName').value = ref.name;
                    document.getElementById('refNameTr').value = ref.name_tr || '';
                    document.getElementById('refEra').value = ref.era;
                    document.getElementById('refEraTr').value = ref.era_tr || '';
                    document.getElementById('refCategory').value = ref.category || '';
                    document.getElementById('refCategoryTr').value = ref.category_tr || '';
                    document.getElementById('refDesc').value = ref.description;
                    document.getElementById('refDescTr').value = ref.description_tr || '';
                    document.getElementById('refSort').value = ref.sort_order || 0;
                    
                    const images = ref.example_images || [];
                    const movies = ref.movies || [];
                    document.getElementById('imagesList').innerHTML = '';
                    document.getElementById('moviesList').innerHTML = '';
                    document.getElementById('songsList').innerHTML = '';
                    images.forEach(img => addArrayItem('imagesList', img));
                    movies.forEach(m => addArrayItem('moviesList', m));
                    const knownSongs = ref.known_songs || [];
                    knownSongs.forEach(s => addArrayItem('songsList', s));
                    if (images.length === 0) addArrayItem('imagesList', '');
                    if (movies.length === 0) addArrayItem('moviesList', '');
                    if (knownSongs.length === 0) addArrayItem('songsList', '');
                    
                    toggleRefTypeFields(ref.ref_type);
                    document.getElementById('refFormModal').classList.add('active');
                });
        }

        function deleteRef(id) {
            if (!confirm('Delete this style reference?')) return;
            fetch('../php/api/style-refs.php?action=delete&id=' + id)
                .then(r => r.json())
                .then(result => {
                    if (result.error) { alert('Error: ' + result.error); return; }
                    loadRefs();
                });
        }

        function esc(s) {
            const d = document.createElement('div');
            d.textContent = s || '';
            return d.innerHTML;
        }

        /* --- AI Generate Style Reference --- */
        function openAIGenerate() {
            document.getElementById('aiRefType').value = 'painter';
            document.getElementById('aiPrompt').value = '';
            document.getElementById('aiGenResult').style.display = 'none';
            document.getElementById('aiGenBtn').disabled = false;
            document.getElementById('aiGenBtn').textContent = '✨ Generate with AI';
            document.getElementById('aiGenModal').classList.add('active');
        }

        function closeAIGenerate() {
            document.getElementById('aiGenModal').classList.remove('active');
        }

        function runAIGenerate() {
            const type = document.getElementById('aiRefType').value;
            const prompt = document.getElementById('aiPrompt').value.trim();
            if (!prompt) { alert('Please describe the artist, director, or musician.'); return; }

            const btn = document.getElementById('aiGenBtn');
            btn.disabled = true;
            btn.textContent = '⏳ Generating...';
            document.getElementById('aiGenResult').style.display = 'none';

            let systemMsg;
            if (type === 'painter') {
                systemMsg = 'You are an art historian. Given a description of a painter, return ONLY valid JSON with fields: name, name_tr, era, era_tr, description, description_tr, example_images (array of 2 Wikipedia Commons URLs), sort_order. Use English for name/era/description and Turkish for _tr fields. No markdown, no code fences, just JSON.';
            } else if (type === 'director') {
                systemMsg = 'You are a film historian. Given a description of a film director, return ONLY valid JSON with fields: name, name_tr, era, era_tr, description, description_tr, movies (array of 3 famous films with years), sort_order. Use English for name/era/description and Turkish for _tr fields. No markdown, no code fences, just JSON.';
            } else {
                systemMsg = 'You are a music historian. Given a description of a musician or band, return ONLY valid JSON with fields: name, name_tr, era, era_tr, description, description_tr, known_songs (array of 4 famous songs), category (music genre), category_tr (Turkish genre name), sort_order. Use English for name/era/description/category and Turkish for _tr fields. No markdown, no code fences, just JSON.';
            }

            fetch('https://openrouter.ai/api/v1/chat/completions', {
                method: 'POST',
                headers: {
                    'Authorization': 'Bearer <?php echo $apiKeyForJS; ?>',
                    'Content-Type': 'application/json',
                },
                body: JSON.stringify({
                    model: 'google/gemini-2.5-flash-image',
                    messages: [
                        { role: 'system', content: systemMsg },
                        { role: 'user', content: prompt }
                    ],
                    max_tokens: 1024,
                })
            })
            .then(r => r.json())
            .then(data => {
                const content = data.choices?.[0]?.message?.content || '';
                // Extract JSON from response
                let jsonStr = content;
                const jsonMatch = content.match(/\{[\s\S]*\}/);
                if (jsonMatch) jsonStr = jsonMatch[0];
                
                try {
                    const result = JSON.parse(jsonStr);
                    result.ref_type = type;
                    result.sort_order = result.sort_order || 0;
                    result.example_images = result.example_images || [];
                    result.movies = result.movies || [];
                    result.known_songs = result.known_songs || [];
                    
                    // Show preview
                    const container = document.getElementById('aiGenResult');
                    const icon = type === 'painter' ? '🎨' : (type === 'director' ? '🎬' : '🎵');
                    let songsHtml = '';
                    if (result.known_songs && result.known_songs.length > 0) {
                        songsHtml = '<div style="font-size:12px;color:#a78bfa;margin-bottom:8px;">🎵 ' + result.known_songs.slice(0, 3).map(s => esc(s)).join(' · ') + '</div>';
                    }
                    container.innerHTML = `
                        <div style="color:#34d399;font-weight:600;margin-bottom:8px;">✅ Generated Successfully!</div>
                        <div style="margin-bottom:10px;"><strong>${icon} ${esc(result.name)}</strong> (${esc(result.era)})${result.category ? '<span style="margin-left:8px;font-size:12px;color:#34d399;">' + esc(result.category) + '</span>' : ''}</div>
                        <div style="font-size:13px;color:#9aa0a6;margin-bottom:10px;">${esc(result.description)}</div>
                        ${songsHtml}
                        <div style="font-size:12px;color:#5f6368;margin-bottom:10px;">🇹🇷 ${esc(result.name_tr || '')} — ${esc(result.era_tr || '')}</div>
                        <button class="save-btn" onclick="saveAIGenerated('${esc(JSON.stringify(result).replace(/'/g, "\\'"))}')" style="padding:8px 20px;border-radius:8px;font-size:14px;font-weight:500;cursor:pointer;background:#8ab4f8;color:#000;border:none;font-family:var(--font);">💾 Save to Database</button>
                    `;
                    container.style.display = 'block';
                } catch(e) {
                    document.getElementById('aiGenResult').innerHTML = `<div style="color:#f87171;">Failed to parse AI response. Raw output:<br><pre style="font-size:12px;margin-top:8px;padding:8px;background:#2a2a2a;border-radius:4px;overflow:auto;">${esc(content)}</pre></div>`;
                    document.getElementById('aiGenResult').style.display = 'block';
                }
            })
            .catch(err => {
                document.getElementById('aiGenResult').innerHTML = `<div style="color:#f87171;">Error: ${esc(err.message)}</div>`;
                document.getElementById('aiGenResult').style.display = 'block';
            })
            .finally(() => {
                btn.disabled = false;
                btn.textContent = '✨ Generate with AI';
            });
        }

        function saveAIGenerated(jsonStr) {
            try {
                const data = JSON.parse(jsonStr.replace(/&quot;/g, '"').replace(/&#39;/g, "'"));
                fetch('../php/api/style-refs.php?action=create', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify(data),
                })
                .then(r => r.json())
                .then(result => {
                    if (result.error) { alert('Error: ' + result.error); return; }
                    closeAIGenerate();
                    loadRefs();
                });
            } catch(e) {
                alert('Error saving: ' + e.message);
            }
        }
    </script>
</body>
</html>
