<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Quick Access Manager - Task Manager Hub</title>
    
    <!-- External Fonts & Icons -->
    <link href="https://fonts.googleapis.com/css2?family=Jost:wght@300;400;500;600;700&family=Lato:wght@300;400;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    
    <!-- Styles -->
    <link rel="stylesheet" href="css/style.css">
    <style>
        .main-content {
            background: linear-gradient(135deg, rgba(255,255,255,0.1), rgba(255,255,255,0.05));
            backdrop-filter: blur(20px);
            border-radius: 20px;
            padding: 40px;
            margin-top: 20px;
            box-shadow: 0 15px 35px rgba(0,0,0,0.1);
        }

        .manager-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 30px;
            flex-wrap: wrap;
            gap: 20px;
        }

        .manager-title {
            font-size: 2rem;
            font-weight: 600;
            color: white;
            margin: 0;
        }

        .manager-controls {
            display: flex;
            gap: 15px;
            align-items: center;
            flex-wrap: wrap;
        }

        .category-filter {
            display: flex;
            gap: 10px;
            flex-wrap: wrap;
        }

        .filter-btn {
            padding: 8px 16px;
            background: rgba(255,255,255,0.1);
            border: 1px solid rgba(255,255,255,0.2);
            border-radius: 25px;
            color: white;
            cursor: pointer;
            transition: all 0.3s ease;
            font-size: 0.9rem;
        }

        .filter-btn:hover,
        .filter-btn.active {
            background: #72AEC8;
            transform: translateY(-2px);
        }

        .add-link-btn {
            background: linear-gradient(45deg, #72AEC8, #5a9ab8);
            color: white;
            border: none;
            padding: 12px 24px;
            border-radius: 25px;
            cursor: pointer;
            transition: all 0.3s ease;
            font-weight: 500;
            display: flex;
            align-items: center;
            gap: 8px;
        }

        .add-link-btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 10px 25px rgba(114, 174, 200, 0.3);
        }

        .initialize-btn {
            background: linear-gradient(45deg, #28a745, #20963d);
            color: white;
            border: none;
            padding: 12px 24px;
            border-radius: 25px;
            cursor: pointer;
            transition: all 0.3s ease;
            font-weight: 500;
            display: flex;
            align-items: center;
            gap: 8px;
        }

        .initialize-btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 10px 25px rgba(40, 167, 69, 0.3);
        }

        .links-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(320px, 1fr));
            gap: 20px;
            margin-top: 30px;
        }

        .link-card {
            background: rgba(255,255,255,0.1);
            backdrop-filter: blur(15px);
            border: 1px solid rgba(255,255,255,0.2);
            border-radius: 15px;
            padding: 20px;
            transition: all 0.3s ease;
            cursor: move;
            position: relative;
        }

        .link-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 15px 35px rgba(0,0,0,0.2);
            border-color: #72AEC8;
        }

        .link-card.dragging {
            opacity: 0.5;
            transform: rotate(5deg);
        }

        .card-header {
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
            margin-bottom: 15px;
        }

        .card-icon {
            font-size: 2rem;
            color: #72AEC8;
            margin-bottom: 10px;
        }

        .card-actions {
            display: flex;
            gap: 8px;
        }

        .action-btn {
            background: rgba(255,255,255,0.1);
            border: none;
            border-radius: 8px;
            padding: 6px 8px;
            color: white;
            cursor: pointer;
            transition: all 0.3s ease;
            font-size: 0.8rem;
        }

        .action-btn:hover {
            background: rgba(255,255,255,0.2);
        }

        .action-btn.edit {
            color: #ffc107;
        }

        .action-btn.delete {
            color: #dc3545;
        }

        .action-btn.toggle {
            color: #28a745;
        }

        .action-btn.toggle.inactive {
            color: #6c757d;
        }

        .card-title {
            font-size: 1.2rem;
            color: white;
            margin: 0 0 8px 0;
            font-weight: 600;
        }

        .card-description {
            color: rgba(255,255,255,0.8);
            font-size: 0.9rem;
            margin-bottom: 15px;
            line-height: 1.4;
        }

        .card-category {
            display: inline-block;
            background: rgba(114, 174, 200, 0.3);
            color: #72AEC8;
            padding: 4px 12px;
            border-radius: 15px;
            font-size: 0.8rem;
            font-weight: 500;
            margin-bottom: 10px;
        }

        .card-urls {
            display: flex;
            flex-wrap: wrap;
            gap: 8px;
        }

        .url-link {
            background: rgba(255,255,255,0.1);
            color: white;
            text-decoration: none;
            padding: 6px 12px;
            border-radius: 20px;
            font-size: 0.8rem;
            transition: all 0.3s ease;
            border: 1px solid rgba(255,255,255,0.2);
        }

        .url-link:hover {
            background: #72AEC8;
            color: white;
            transform: translateY(-2px);
        }

        .inactive-card {
            opacity: 0.6;
            filter: grayscale(50%);
        }

        /* Modal Styles */
        .modal {
            display: none;
            position: fixed;
            z-index: 1000;
            left: 0;
            top: 0;
            width: 100%;
            height: 100%;
            background: rgba(0,0,0,0.8);
            backdrop-filter: blur(10px);
        }

        .modal-content {
            background: linear-gradient(135deg, rgba(255,255,255,0.15), rgba(255,255,255,0.1));
            backdrop-filter: blur(20px);
            margin: 5% auto;
            padding: 30px;
            border-radius: 20px;
            width: 90%;
            max-width: 600px;
            border: 1px solid rgba(255,255,255,0.2);
            max-height: 80vh;
            overflow-y: auto;
        }

        .modal-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 25px;
        }

        .modal-title {
            color: white;
            font-size: 1.5rem;
            font-weight: 600;
            margin: 0;
        }

        .close-btn {
            background: none;
            border: none;
            color: white;
            font-size: 2rem;
            cursor: pointer;
            padding: 0;
            width: 30px;
            height: 30px;
            display: flex;
            align-items: center;
            justify-content: center;
        }

        .form-group {
            margin-bottom: 20px;
        }

        .form-label {
            display: block;
            color: white;
            margin-bottom: 8px;
            font-weight: 500;
        }

        .form-input {
            width: 100%;
            padding: 12px 16px;
            border: 1px solid rgba(255,255,255,0.3);
            border-radius: 10px;
            background: rgba(255,255,255,0.1);
            color: white;
            font-size: 1rem;
            transition: all 0.3s ease;
            box-sizing: border-box;
        }

        .form-input:focus {
            outline: none;
            border-color: #72AEC8;
            background: rgba(255,255,255,0.15);
        }

        .form-input::placeholder {
            color: rgba(255,255,255,0.6);
        }

        .urls-container {
            border: 1px solid rgba(255,255,255,0.3);
            border-radius: 10px;
            padding: 15px;
            background: rgba(255,255,255,0.05);
        }

        .url-item {
            display: flex;
            gap: 10px;
            margin-bottom: 10px;
            align-items: center;
        }

        .url-item input {
            flex: 1;
            padding: 8px 12px;
            border: 1px solid rgba(255,255,255,0.3);
            border-radius: 8px;
            background: rgba(255,255,255,0.1);
            color: white;
        }

        .remove-url-btn {
            background: #dc3545;
            color: white;
            border: none;
            border-radius: 6px;
            padding: 8px 12px;
            cursor: pointer;
            font-size: 0.8rem;
        }

        .add-url-btn {
            background: #28a745;
            color: white;
            border: none;
            border-radius: 8px;
            padding: 8px 16px;
            cursor: pointer;
            margin-top: 10px;
        }

        .form-actions {
            display: flex;
            gap: 15px;
            justify-content: flex-end;
            margin-top: 30px;
        }

        .btn-primary {
            background: linear-gradient(45deg, #72AEC8, #5a9ab8);
            color: white;
            border: none;
            padding: 12px 24px;
            border-radius: 10px;
            cursor: pointer;
            font-weight: 500;
        }

        .btn-secondary {
            background: rgba(255,255,255,0.1);
            color: white;
            border: 1px solid rgba(255,255,255,0.3);
            padding: 12px 24px;
            border-radius: 10px;
            cursor: pointer;
        }

        .loading-spinner {
            display: none;
            text-align: center;
            padding: 40px;
            color: white;
        }

        .spinner {
            border: 3px solid rgba(255,255,255,0.3);
            border-radius: 50%;
            border-top: 3px solid #72AEC8;
            width: 40px;
            height: 40px;
            animation: spin 1s linear infinite;
            margin: 0 auto 20px;
        }

        @keyframes spin {
            0% { transform: rotate(0deg); }
            100% { transform: rotate(360deg); }
        }

        .empty-state {
            text-align: center;
            padding: 60px 20px;
            color: rgba(255,255,255,0.7);
        }

        .empty-state i {
            font-size: 4rem;
            margin-bottom: 20px;
            color: rgba(255,255,255,0.3);
        }

        @media (max-width: 768px) {
            .manager-header {
                flex-direction: column;
                align-items: stretch;
            }

            .manager-controls {
                justify-content: center;
            }

            .links-grid {
                grid-template-columns: 1fr;
            }

            .modal-content {
                margin: 10% auto;
                width: 95%;
                padding: 20px;
            }
        }
    </style>
</head>
<body>
    <!-- Include Navigation -->
    <?php 
    require_once 'includes/auth.php';
    startSession();
    
    if (!isLoggedIn()) {
        header('Location: login.php');
        exit();
    }
    
    include 'includes/nav.php'; 
    ?>

    <div class="container">
        <div class="main-content">
            <div class="manager-header">
                <div>
                    <h1 class="manager-title">
                        <i class="fas fa-th-large"></i>
                        Quick Access Manager
                    </h1>
                    <p style="color: rgba(255,255,255,0.8); margin: 10px 0;">Manage your quick access links and shortcuts</p>
                </div>
                
                <div class="manager-controls">
                    <div class="category-filter" id="categoryFilter">
                        <button class="filter-btn active" data-category="all">All</button>
                    </div>
                    
                    <button class="initialize-btn" id="initializeBtn">
                        <i class="fas fa-download"></i>
                        Load Defaults
                    </button>
                    
                    <button class="add-link-btn" id="addLinkBtn">
                        <i class="fas fa-plus"></i>
                        Add Link
                    </button>
                </div>
            </div>

            <!-- Loading Spinner -->
            <div class="loading-spinner" id="loadingSpinner">
                <div class="spinner"></div>
                <p>Loading quick access links...</p>
            </div>

            <!-- Links Grid -->
            <div class="links-grid" id="linksGrid">
                <!-- Links will be loaded here -->
            </div>

            <!-- Empty State -->
            <div class="empty-state" id="emptyState" style="display: none;">
                <i class="fas fa-link"></i>
                <h3>No Quick Access Links</h3>
                <p>Get started by adding your first link or loading the default links.</p>
            </div>
        </div>
    </div>

    <!-- Add/Edit Link Modal -->
    <div id="linkModal" class="modal">
        <div class="modal-content">
            <div class="modal-header">
                <h2 class="modal-title" id="modalTitle">Add Quick Access Link</h2>
                <button class="close-btn" id="closeModal">
                    <i class="fas fa-times"></i>
                </button>
            </div>

            <form id="linkForm">
                <input type="hidden" id="linkId">
                
                <div class="form-group">
                    <label class="form-label" for="linkTitle">Title *</label>
                    <input type="text" id="linkTitle" class="form-input" placeholder="Link title" required maxlength="100">
                </div>

                <div class="form-group">
                    <label class="form-label" for="linkDescription">Description</label>
                    <textarea id="linkDescription" class="form-input" placeholder="Link description" maxlength="1000" rows="3"></textarea>
                </div>

                <div class="form-group">
                    <label class="form-label" for="linkCategory">Category *</label>
                    <input type="text" id="linkCategory" class="form-input" placeholder="e.g., productivity, development" required maxlength="50">
                </div>

                <div class="form-group">
                    <label class="form-label" for="linkIcon">Icon Class *</label>
                    <input type="text" id="linkIcon" class="form-input" placeholder="e.g., fas fa-tasks, fab fa-github" required maxlength="100">
                    <small style="color: rgba(255,255,255,0.6); font-size: 0.8rem;">Use Font Awesome icon classes</small>
                </div>

                <div class="form-group">
                    <label class="form-label">URLs *</label>
                    <div class="urls-container" id="urlsContainer">
                        <!-- URL inputs will be added here -->
                    </div>
                    <button type="button" class="add-url-btn" id="addUrlBtn">
                        <i class="fas fa-plus"></i> Add URL
                    </button>
                </div>

                <div class="form-group">
                    <label class="form-label" for="linkOrder">Display Order</label>
                    <input type="number" id="linkOrder" class="form-input" placeholder="Display order" min="0">
                </div>

                <div class="form-actions">
                    <button type="button" class="btn-secondary" id="cancelBtn">Cancel</button>
                    <button type="submit" class="btn-primary" id="saveBtn">Save Link</button>
                </div>
            </form>
        </div>
    </div>

    <script>
        class QuickAccessManager {
            constructor() {
                this.links = [];
                this.categories = new Set();
                this.currentFilter = 'all';
                this.editingLinkId = null;
                
                this.init();
            }

            init() {
                this.bindEvents();
                this.loadLinks();
            }

            bindEvents() {
                // Modal events
                document.getElementById('addLinkBtn').addEventListener('click', () => this.openModal());
                document.getElementById('closeModal').addEventListener('click', () => this.closeModal());
                document.getElementById('cancelBtn').addEventListener('click', () => this.closeModal());
                document.getElementById('linkForm').addEventListener('submit', (e) => this.handleSubmit(e));
                
                // URL management
                document.getElementById('addUrlBtn').addEventListener('click', () => this.addUrlInput());
                
                // Initialize default links
                document.getElementById('initializeBtn').addEventListener('click', () => this.initializeDefaultLinks());
                
                // Close modal on outside click
                document.getElementById('linkModal').addEventListener('click', (e) => {
                    if (e.target.id === 'linkModal') this.closeModal();
                });
                
                // Category filter delegation
                document.getElementById('categoryFilter').addEventListener('click', (e) => {
                    if (e.target.classList.contains('filter-btn')) {
                        this.filterByCategory(e.target.dataset.category);
                    }
                });
            }

            async loadLinks() {
                try {
                    this.showLoading(true);
                    
                    const response = await fetch('api/quick-access/get.php');
                    const data = await response.json();
                    
                    if (data.success) {
                        this.links = data.data;
                        this.updateCategories();
                        this.renderLinks();
                        this.renderCategoryFilters();
                    } else {
                        throw new Error(data.message);
                    }
                } catch (error) {
                    console.error('Error loading links:', error);
                    this.showError('Failed to load quick access links');
                } finally {
                    this.showLoading(false);
                }
            }

            updateCategories() {
                this.categories.clear();
                this.links.forEach(link => {
                    if (link.category) {
                        this.categories.add(link.category.toLowerCase());
                    }
                });
            }

            renderCategoryFilters() {
                const filterContainer = document.getElementById('categoryFilter');
                const allBtn = filterContainer.querySelector('[data-category="all"]');
                
                // Remove existing category buttons (keep "All")
                const existingBtns = filterContainer.querySelectorAll('[data-category]:not([data-category="all"])');
                existingBtns.forEach(btn => btn.remove());
                
                // Add category buttons
                Array.from(this.categories).sort().forEach(category => {
                    const btn = document.createElement('button');
                    btn.className = 'filter-btn';
                    btn.dataset.category = category;
                    btn.textContent = category.charAt(0).toUpperCase() + category.slice(1);
                    filterContainer.appendChild(btn);
                });
            }

            renderLinks() {
                const grid = document.getElementById('linksGrid');
                const emptyState = document.getElementById('emptyState');
                
                let filteredLinks = this.links;
                if (this.currentFilter !== 'all') {
                    filteredLinks = this.links.filter(link => 
                        link.category.toLowerCase() === this.currentFilter
                    );
                }
                
                if (filteredLinks.length === 0) {
                    grid.style.display = 'none';
                    emptyState.style.display = 'block';
                    return;
                }
                
                grid.style.display = 'grid';
                emptyState.style.display = 'none';
                
                grid.innerHTML = filteredLinks.map(link => this.createLinkCard(link)).join('');
                
                // Add event listeners to action buttons
                this.bindCardEvents();
                this.initDragAndDrop();
            }

            createLinkCard(link) {
                const urls = Array.isArray(link.urls) ? link.urls : [];
                const isActive = link.is_active;
                
                return `
                    <div class="link-card ${!isActive ? 'inactive-card' : ''}" data-id="${link.id}" draggable="true">
                        <div class="card-header">
                            <div class="card-icon">
                                <i class="${link.icon}"></i>
                            </div>
                            <div class="card-actions">
                                <button class="action-btn toggle ${!isActive ? 'inactive' : ''}" 
                                        data-id="${link.id}" 
                                        title="${isActive ? 'Deactivate' : 'Activate'} link">
                                    <i class="fas ${isActive ? 'fa-eye' : 'fa-eye-slash'}"></i>
                                </button>
                                <button class="action-btn edit" data-id="${link.id}" title="Edit link">
                                    <i class="fas fa-edit"></i>
                                </button>
                                <button class="action-btn delete" data-id="${link.id}" title="Delete link">
                                    <i class="fas fa-trash"></i>
                                </button>
                            </div>
                        </div>
                        
                        <div class="card-category">${link.category}</div>
                        <h3 class="card-title">${this.escapeHtml(link.title)}</h3>
                        <p class="card-description">${this.escapeHtml(link.description || '')}</p>
                        
                        <div class="card-urls">
                            ${urls.map(url => `
                                <a href="${url.url}" class="url-link" target="_blank" rel="noopener">
                                    ${this.escapeHtml(url.name)}
                                </a>
                            `).join('')}
                        </div>
                    </div>
                `;
            }

            bindCardEvents() {
                // Edit buttons
                document.querySelectorAll('.action-btn.edit').forEach(btn => {
                    btn.addEventListener('click', (e) => {
                        e.stopPropagation();
                        const linkId = parseInt(btn.dataset.id);
                        this.editLink(linkId);
                    });
                });

                // Delete buttons
                document.querySelectorAll('.action-btn.delete').forEach(btn => {
                    btn.addEventListener('click', (e) => {
                        e.stopPropagation();
                        const linkId = parseInt(btn.dataset.id);
                        this.deleteLink(linkId);
                    });
                });

                // Toggle buttons
                document.querySelectorAll('.action-btn.toggle').forEach(btn => {
                    btn.addEventListener('click', (e) => {
                        e.stopPropagation();
                        const linkId = parseInt(btn.dataset.id);
                        this.toggleLink(linkId);
                    });
                });
            }

            initDragAndDrop() {
                const cards = document.querySelectorAll('.link-card');
                
                cards.forEach(card => {
                    card.addEventListener('dragstart', (e) => {
                        card.classList.add('dragging');
                        e.dataTransfer.setData('text/plain', card.dataset.id);
                    });
                    
                    card.addEventListener('dragend', (e) => {
                        card.classList.remove('dragging');
                    });
                    
                    card.addEventListener('dragover', (e) => {
                        e.preventDefault();
                    });
                    
                    card.addEventListener('drop', (e) => {
                        e.preventDefault();
                        const draggedId = e.dataTransfer.getData('text/plain');
                        const targetId = card.dataset.id;
                        
                        if (draggedId !== targetId) {
                            this.reorderLinks(draggedId, targetId);
                        }
                    });
                });
            }

            filterByCategory(category) {
                this.currentFilter = category;
                
                // Update active filter button
                document.querySelectorAll('.filter-btn').forEach(btn => {
                    btn.classList.toggle('active', btn.dataset.category === category);
                });
                
                this.renderLinks();
            }

            openModal(link = null) {
                this.editingLinkId = link ? link.id : null;
                const modal = document.getElementById('linkModal');
                const title = document.getElementById('modalTitle');
                
                if (link) {
                    title.textContent = 'Edit Quick Access Link';
                    this.populateForm(link);
                } else {
                    title.textContent = 'Add Quick Access Link';
                    this.resetForm();
                }
                
                modal.style.display = 'block';
                document.body.style.overflow = 'hidden';
            }

            closeModal() {
                document.getElementById('linkModal').style.display = 'none';
                document.body.style.overflow = 'auto';
                this.resetForm();
                this.editingLinkId = null;
            }

            resetForm() {
                document.getElementById('linkForm').reset();
                document.getElementById('linkId').value = '';
                this.resetUrlInputs();
                this.addUrlInput(); // Add one default URL input
            }

            populateForm(link) {
                document.getElementById('linkId').value = link.id;
                document.getElementById('linkTitle').value = link.title;
                document.getElementById('linkDescription').value = link.description || '';
                document.getElementById('linkCategory').value = link.category;
                document.getElementById('linkIcon').value = link.icon;
                document.getElementById('linkOrder').value = link.display_order;
                
                this.resetUrlInputs();
                if (Array.isArray(link.urls)) {
                    link.urls.forEach(url => this.addUrlInput(url.name, url.url));
                } else {
                    this.addUrlInput();
                }
            }

            resetUrlInputs() {
                document.getElementById('urlsContainer').innerHTML = '';
            }

            addUrlInput(name = '', url = '') {
                const container = document.getElementById('urlsContainer');
                const urlItem = document.createElement('div');
                urlItem.className = 'url-item';
                
                urlItem.innerHTML = `
                    <input type="text" placeholder="URL name" value="${this.escapeHtml(name)}" class="url-name" required>
                    <input type="url" placeholder="URL" value="${this.escapeHtml(url)}" class="url-value" required>
                    <button type="button" class="remove-url-btn">
                        <i class="fas fa-times"></i>
                    </button>
                `;
                
                container.appendChild(urlItem);
                
                // Add remove event listener
                urlItem.querySelector('.remove-url-btn').addEventListener('click', () => {
                    if (container.children.length > 1) {
                        urlItem.remove();
                    }
                });
            }

            async handleSubmit(e) {
                e.preventDefault();
                
                try {
                    const formData = this.getFormData();
                    const isEdit = this.editingLinkId !== null;
                    
                    const url = isEdit ? 'api/quick-access/update.php' : 'api/quick-access/create.php';
                    const method = isEdit ? 'PUT' : 'POST';
                    
                    if (isEdit) {
                        formData.id = this.editingLinkId;
                    }
                    
                    const response = await fetch(url, {
                        method: method,
                        headers: {
                            'Content-Type': 'application/json'
                        },
                        body: JSON.stringify(formData)
                    });
                    
                    const data = await response.json();
                    
                    if (data.success) {
                        this.showSuccess(isEdit ? 'Link updated successfully' : 'Link created successfully');
                        this.closeModal();
                        await this.loadLinks();
                    } else {
                        throw new Error(data.message);
                    }
                } catch (error) {
                    console.error('Error saving link:', error);
                    this.showError(error.message || 'Failed to save link');
                }
            }

            getFormData() {
                const urls = [];
                const urlItems = document.querySelectorAll('.url-item');
                
                urlItems.forEach(item => {
                    const name = item.querySelector('.url-name').value.trim();
                    const url = item.querySelector('.url-value').value.trim();
                    
                    if (name && url) {
                        urls.push({ name, url });
                    }
                });
                
                return {
                    title: document.getElementById('linkTitle').value.trim(),
                    description: document.getElementById('linkDescription').value.trim(),
                    category: document.getElementById('linkCategory').value.trim(),
                    icon: document.getElementById('linkIcon').value.trim(),
                    urls: urls,
                    display_order: parseInt(document.getElementById('linkOrder').value) || 0,
                    is_active: true
                };
            }

            async editLink(linkId) {
                const link = this.links.find(l => l.id === linkId);
                if (link) {
                    this.openModal(link);
                }
            }

            async deleteLink(linkId) {
                const link = this.links.find(l => l.id === linkId);
                if (!link) return;
                
                if (!confirm(`Are you sure you want to delete "${link.title}"?`)) {
                    return;
                }
                
                try {
                    const response = await fetch(`api/quick-access/delete.php?id=${linkId}`, {
                        method: 'DELETE'
                    });
                    
                    const data = await response.json();
                    
                    if (data.success) {
                        this.showSuccess('Link deleted successfully');
                        await this.loadLinks();
                    } else {
                        throw new Error(data.message);
                    }
                } catch (error) {
                    console.error('Error deleting link:', error);
                    this.showError('Failed to delete link');
                }
            }

            async toggleLink(linkId) {
                const link = this.links.find(l => l.id === linkId);
                if (!link) return;
                
                try {
                    const response = await fetch('api/quick-access/update.php', {
                        method: 'PUT',
                        headers: {
                            'Content-Type': 'application/json'
                        },
                        body: JSON.stringify({
                            id: linkId,
                            is_active: !link.is_active
                        })
                    });
                    
                    const data = await response.json();
                    
                    if (data.success) {
                        await this.loadLinks();
                    } else {
                        throw new Error(data.message);
                    }
                } catch (error) {
                    console.error('Error toggling link:', error);
                    this.showError('Failed to update link status');
                }
            }

            async reorderLinks(draggedId, targetId) {
                // This would implement drag and drop reordering
                // For now, we'll just log the action
                console.log(`Reorder: ${draggedId} -> ${targetId}`);
            }

            async initializeDefaultLinks() {
                if (!confirm('This will add default quick access links to your account. Continue?')) {
                    return;
                }
                
                try {
                    const response = await fetch('api/quick-access/initialize.php', {
                        method: 'POST'
                    });
                    
                    const data = await response.json();
                    
                    if (data.success) {
                        this.showSuccess(`Initialized ${data.data.count} default links`);
                        await this.loadLinks();
                    } else {
                        throw new Error(data.message);
                    }
                } catch (error) {
                    console.error('Error initializing links:', error);
                    this.showError('Failed to initialize default links');
                }
            }

            showLoading(show) {
                document.getElementById('loadingSpinner').style.display = show ? 'block' : 'none';
                document.getElementById('linksGrid').style.display = show ? 'none' : 'grid';
            }

            showSuccess(message) {
                // You can implement a toast notification system here
                alert(message);
            }

            showError(message) {
                // You can implement a toast notification system here
                alert('Error: ' + message);
            }

            escapeHtml(text) {
                const div = document.createElement('div');
                div.textContent = text;
                return div.innerHTML;
            }
        }

        // Initialize the manager when DOM is loaded
        document.addEventListener('DOMContentLoaded', () => {
            new QuickAccessManager();
        });
    </script>
</body>
</html>