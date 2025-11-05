<?php
/**
 * Notes Manager - Frontend
 * Task Manager Hub - PHP + MySQL Version
 */

require_once 'config/config.php';
require_once 'config/database.php';
require_once 'includes/auth.php';

startSession();

// Redirect to login if not authenticated
if (!isLoggedIn()) {
    header('Location: login.php');
    exit();
}

$userEmail = getCurrentUserEmail();
$userName = explode('@', $userEmail)[0]; // Get username from email
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Notes Manager - Task Manager Hub</title>
    <link rel="stylesheet" href="styles.css">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Jost:wght@300;400;500;600;700&family=Lato:wght@300;400;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        .notes-container {
            max-width: 1400px;
            margin: 0 auto;
            padding: 2rem;
        }

        .notes-header {
            text-align: center;
            margin-bottom: 3rem;
        }

        .notes-header h1 {
            color: #72AEC8;
            font-size: 2.5rem;
            font-weight: 600;
            margin-bottom: 0.5rem;
        }

        .notes-header p {
            color: rgba(255, 255, 255, 0.8);
            font-size: 1.1rem;
        }

        .notes-interface {
            display: grid;
            grid-template-columns: 1fr 2fr;
            gap: 2rem;
            margin-bottom: 2rem;
        }

        .notes-form-section {
            background: rgba(255, 255, 255, 0.1);
            backdrop-filter: blur(10px);
            border: 1px solid rgba(255, 255, 255, 0.2);
            border-radius: 20px;
            padding: 2rem;
            height: fit-content;
        }

        .notes-form-section h2 {
            color: #72AEC8;
            font-size: 1.3rem;
            margin-bottom: 1.5rem;
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }

        .form-group {
            margin-bottom: 1.5rem;
        }

        .form-group label {
            display: block;
            color: rgba(255, 255, 255, 0.8);
            margin-bottom: 0.5rem;
            font-weight: 500;
        }

        .form-group input, .form-group textarea, .form-group select {
            width: 100%;
            padding: 0.8rem;
            border: 1px solid rgba(255, 255, 255, 0.2);
            border-radius: 10px;
            background: rgba(255, 255, 255, 0.1);
            color: white;
            font-size: 1rem;
            font-family: inherit;
        }

        .form-group textarea {
            resize: vertical;
            min-height: 120px;
        }

        .form-group input::placeholder, .form-group textarea::placeholder {
            color: rgba(255, 255, 255, 0.5);
        }

        .char-counter {
            text-align: right;
            font-size: 0.8rem;
            color: rgba(255, 255, 255, 0.6);
            margin-top: 0.3rem;
        }

        .form-actions {
            display: flex;
            gap: 1rem;
        }

        .btn-primary {
            background: linear-gradient(135deg, #72AEC8, #5A9BD4);
            color: white;
            border: none;
            padding: 0.8rem 1.5rem;
            border-radius: 10px;
            cursor: pointer;
            font-weight: 600;
            transition: all 0.3s ease;
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }

        .btn-primary:hover:not(:disabled) {
            transform: translateY(-2px);
            box-shadow: 0 8px 20px rgba(114, 174, 200, 0.3);
        }

        .btn-primary:disabled {
            opacity: 0.5;
            cursor: not-allowed;
        }

        .btn-secondary {
            background: rgba(255, 255, 255, 0.1);
            color: rgba(255, 255, 255, 0.8);
            border: 1px solid rgba(255, 255, 255, 0.2);
            padding: 0.8rem 1.5rem;
            border-radius: 10px;
            cursor: pointer;
            font-weight: 500;
            transition: all 0.3s ease;
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }

        .btn-secondary:hover {
            background: rgba(255, 255, 255, 0.2);
        }

        .notes-list-section {
            background: rgba(255, 255, 255, 0.1);
            backdrop-filter: blur(10px);
            border: 1px solid rgba(255, 255, 255, 0.2);
            border-radius: 20px;
            padding: 2rem;
        }

        .notes-list-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 1.5rem;
            flex-wrap: wrap;
            gap: 1rem;
        }

        .notes-list-header h2 {
            color: #72AEC8;
            font-size: 1.3rem;
            margin: 0;
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }

        .notes-actions {
            display: flex;
            gap: 0.5rem;
            flex-wrap: wrap;
        }

        .action-btn {
            background: rgba(255, 255, 255, 0.1);
            color: rgba(255, 255, 255, 0.8);
            border: 1px solid rgba(255, 255, 255, 0.2);
            padding: 0.5rem 1rem;
            border-radius: 8px;
            cursor: pointer;
            font-size: 0.9rem;
            transition: all 0.3s ease;
            display: flex;
            align-items: center;
            gap: 0.3rem;
        }

        .action-btn:hover {
            background: rgba(255, 255, 255, 0.2);
            color: white;
        }

        .search-filter-bar {
            display: flex;
            gap: 1rem;
            margin-bottom: 1.5rem;
            flex-wrap: wrap;
        }

        .search-input {
            flex: 2;
            min-width: 200px;
        }

        .category-filter {
            flex: 1;
            min-width: 150px;
        }

        .sort-controls {
            display: flex;
            gap: 0.5rem;
        }

        .notes-list {
            max-height: 600px;
            overflow-y: auto;
            padding-right: 0.5rem;
        }

        .notes-list::-webkit-scrollbar {
            width: 6px;
        }

        .notes-list::-webkit-scrollbar-track {
            background: rgba(255, 255, 255, 0.1);
            border-radius: 3px;
        }

        .notes-list::-webkit-scrollbar-thumb {
            background: rgba(114, 174, 200, 0.5);
            border-radius: 3px;
        }

        .note-card {
            background: rgba(255, 255, 255, 0.05);
            border: 1px solid rgba(255, 255, 255, 0.1);
            border-radius: 15px;
            padding: 1.5rem;
            margin-bottom: 1rem;
            transition: all 0.3s ease;
            cursor: pointer;
        }

        .note-card:hover {
            background: rgba(255, 255, 255, 0.1);
            transform: translateY(-2px);
            box-shadow: 0 8px 20px rgba(0, 0, 0, 0.2);
        }

        .note-card-header {
            display: flex;
            justify-content: space-between;
            align-items: start;
            margin-bottom: 1rem;
        }

        .note-title {
            color: white;
            font-size: 1.1rem;
            font-weight: 600;
            margin: 0;
            flex: 1;
            margin-right: 1rem;
        }

        .note-category {
            background: rgba(114, 174, 200, 0.2);
            color: #72AEC8;
            padding: 0.2rem 0.8rem;
            border-radius: 12px;
            font-size: 0.8rem;
            font-weight: 500;
            white-space: nowrap;
        }

        .note-preview {
            color: rgba(255, 255, 255, 0.8);
            font-size: 0.9rem;
            line-height: 1.5;
            margin-bottom: 1rem;
        }

        .note-metadata {
            display: flex;
            justify-content: space-between;
            align-items: center;
            font-size: 0.8rem;
            color: rgba(255, 255, 255, 0.6);
        }

        .note-actions {
            display: flex;
            gap: 0.5rem;
            opacity: 0;
            transition: opacity 0.3s ease;
        }

        .note-card:hover .note-actions {
            opacity: 1;
        }

        .btn-note-action {
            background: none;
            border: none;
            color: rgba(255, 255, 255, 0.6);
            cursor: pointer;
            padding: 0.3rem;
            border-radius: 5px;
            transition: all 0.3s ease;
            font-size: 0.9rem;
        }

        .btn-note-action:hover {
            color: #72AEC8;
            background: rgba(114, 174, 200, 0.1);
        }

        .btn-delete:hover {
            color: #ff6b6b;
            background: rgba(255, 107, 107, 0.1);
        }

        .empty-state {
            text-align: center;
            color: rgba(255, 255, 255, 0.6);
            padding: 3rem;
        }

        .empty-state i {
            font-size: 3rem;
            margin-bottom: 1rem;
            opacity: 0.5;
        }

        .empty-state h3 {
            font-size: 1.2rem;
            margin-bottom: 0.5rem;
            color: rgba(255, 255, 255, 0.8);
        }

        .loading {
            text-align: center;
            color: #72AEC8;
            padding: 2rem;
        }

        .loading i {
            font-size: 2rem;
            animation: spin 1s linear infinite;
        }

        @keyframes spin {
            0% { transform: rotate(0deg); }
            100% { transform: rotate(360deg); }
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
            background-color: rgba(0, 0, 0, 0.5);
            backdrop-filter: blur(5px);
        }

        .modal-content {
            background: linear-gradient(135deg, rgba(255, 255, 255, 0.15), rgba(255, 255, 255, 0.05));
            backdrop-filter: blur(20px);
            border: 1px solid rgba(255, 255, 255, 0.2);
            margin: 5% auto;
            padding: 0;
            border-radius: 20px;
            width: 90%;
            max-width: 700px;
            max-height: 80vh;
            overflow: hidden;
            animation: modalSlideIn 0.3s ease;
        }

        @keyframes modalSlideIn {
            from { opacity: 0; transform: translateY(-50px); }
            to { opacity: 1; transform: translateY(0); }
        }

        .modal-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 1.5rem 2rem;
            border-bottom: 1px solid rgba(255, 255, 255, 0.1);
        }

        .modal-header h3 {
            color: white;
            margin: 0;
            font-size: 1.3rem;
            font-weight: 600;
        }

        .modal-actions {
            display: flex;
            gap: 0.5rem;
            align-items: center;
        }

        .modal-close {
            background: none;
            border: none;
            color: rgba(255, 255, 255, 0.6);
            font-size: 1.5rem;
            cursor: pointer;
            padding: 0.5rem;
            border-radius: 5px;
            transition: all 0.3s ease;
        }

        .modal-close:hover {
            color: white;
            background: rgba(255, 255, 255, 0.1);
        }

        .modal-body {
            padding: 2rem;
            max-height: 60vh;
            overflow-y: auto;
        }

        .note-content {
            color: rgba(255, 255, 255, 0.9);
            line-height: 1.6;
            margin-bottom: 2rem;
            white-space: pre-wrap;
        }

        .note-metadata-detailed {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 1rem;
            background: rgba(255, 255, 255, 0.05);
            padding: 1rem;
            border-radius: 10px;
        }

        .metadata-item {
            color: rgba(255, 255, 255, 0.8);
        }

        .metadata-item strong {
            color: #72AEC8;
        }

        /* Message Styles */
        .message {
            padding: 1rem;
            border-radius: 10px;
            margin-bottom: 1rem;
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }

        .message-success {
            background: rgba(40, 199, 111, 0.1);
            border: 1px solid rgba(40, 199, 111, 0.3);
            color: #28c76f;
        }

        .message-error {
            background: rgba(255, 107, 107, 0.1);
            border: 1px solid rgba(255, 107, 107, 0.3);
            color: #ff6b6b;
        }

        .message-warning {
            background: rgba(255, 193, 7, 0.1);
            border: 1px solid rgba(255, 193, 7, 0.3);
            color: #ffc107;
        }

        /* Responsive Design */
        @media (max-width: 1024px) {
            .notes-interface {
                grid-template-columns: 1fr;
            }
        }

        @media (max-width: 768px) {
            .notes-container {
                padding: 1rem;
            }
            
            .search-filter-bar {
                flex-direction: column;
            }
            
            .search-input, .category-filter {
                min-width: auto;
            }
            
            .notes-list-header {
                flex-direction: column;
                align-items: stretch;
            }
            
            .notes-actions {
                justify-content: center;
            }
            
            .modal-content {
                width: 95%;
                margin: 2% auto;
            }
            
            .note-metadata {
                flex-direction: column;
                gap: 0.5rem;
                align-items: start;
            }
        }
    </style>
</head>
<body>
    <div class="notes-container">
        <div class="notes-header">
            <h1><i class="fas fa-sticky-note"></i> Notes Manager</h1>
            <p>Create, organize, and manage your personal notes</p>
        </div>

        <div id="messageContainer"></div>

        <div class="notes-interface">
            <div class="notes-form-section">
                <h2><i class="fas fa-edit"></i> <span id="formTitle">Create Note</span></h2>
                <form id="noteForm">
                    <div class="form-group">
                        <label for="noteTitle">Title</label>
                        <input type="text" id="noteTitle" placeholder="Enter note title..." maxlength="255" required>
                        <div class="char-counter">
                            <span id="titleCounter">0</span>/255
                        </div>
                    </div>
                    
                    <div class="form-group">
                        <label for="noteCategory">Category</label>
                        <input type="text" id="noteCategory" placeholder="Enter category (optional)" maxlength="50">
                        <div class="char-counter">
                            <span id="categoryCounter">0</span>/50
                        </div>
                    </div>
                    
                    <div class="form-group">
                        <label for="noteContent">Content</label>
                        <textarea id="noteContent" placeholder="Write your note here..." maxlength="10000" rows="8"></textarea>
                        <div class="char-counter">
                            <span id="contentCounter">0</span>/10,000
                        </div>
                    </div>
                    
                    <div class="form-actions">
                        <button type="submit" id="noteSubmitBtn" class="btn-primary">
                            <i class="fas fa-save"></i> Save Note
                        </button>
                        <button type="button" id="noteClearBtn" class="btn-secondary">
                            <i class="fas fa-times"></i> Clear
                        </button>
                    </div>
                </form>
            </div>
            
            <div class="notes-list-section">
                <div class="notes-list-header">
                    <h2><i class="fas fa-sticky-note"></i> Your Notes (<span id="noteCount">0</span>)</h2>
                    <div class="notes-actions">
                        <button id="exportTxtBtn" class="action-btn">
                            <i class="fas fa-file-text"></i> Export TXT
                        </button>
                        <button id="exportCsvBtn" class="action-btn">
                            <i class="fas fa-file-csv"></i> Export CSV
                        </button>
                        <button id="exportJsonBtn" class="action-btn">
                            <i class="fas fa-download"></i> Export JSON
                        </button>
                    </div>
                </div>
                
                <div class="search-filter-bar">
                    <div class="form-group search-input">
                        <input type="text" id="searchNotes" placeholder="Search notes...">
                    </div>
                    <div class="form-group category-filter">
                        <select id="categoryFilter">
                            <option value="">All Categories</option>
                        </select>
                    </div>
                    <div class="sort-controls">
                        <select id="sortBy" class="action-btn">
                            <option value="updated_at">Last Updated</option>
                            <option value="created_at">Date Created</option>
                            <option value="title">Title</option>
                            <option value="category">Category</option>
                        </select>
                        <button id="sortOrder" class="action-btn" data-order="desc">
                            <i class="fas fa-sort-amount-down"></i>
                        </button>
                    </div>
                </div>
                
                <div id="notesList" class="notes-list">
                    <div class="loading">
                        <i class="fas fa-spinner fa-spin"></i> Loading notes...
                    </div>
                </div>
            </div>
        </div>
        
        <!-- Note Modal -->
        <div id="noteModal" class="modal">
            <div class="modal-content">
                <div class="modal-header">
                    <h3 id="modalNoteTitle">Note Title</h3>
                    <div class="modal-actions">
                        <button id="editNoteBtn" class="action-btn">
                            <i class="fas fa-edit"></i> Edit
                        </button>
                        <button class="modal-close">&times;</button>
                    </div>
                </div>
                <div class="modal-body">
                    <div id="modalNoteContent" class="note-content"></div>
                    <div class="note-metadata-detailed">
                        <div class="metadata-item">
                            <strong>Category:</strong> <span id="modalNoteCategory"></span>
                        </div>
                        <div class="metadata-item">
                            <strong>Created:</strong> <span id="modalCreatedAt"></span>
                        </div>
                        <div class="metadata-item">
                            <strong>Updated:</strong> <span id="modalUpdatedAt"></span>
                        </div>
                        <div class="metadata-item">
                            <strong>Characters:</strong> <span id="modalCharCount"></span>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script>
        // Global variables
        let notes = [];
        let categories = [];
        let editingNoteId = null;
        let currentFilters = {
            search: '',
            category: '',
            sort: 'updated_at',
            order: 'desc'
        };

        // Initialize the application
        document.addEventListener('DOMContentLoaded', function() {
            setupEventListeners();
            loadNotes();
        });

        function setupEventListeners() {
            // Form events
            document.getElementById('noteForm').addEventListener('submit', handleNoteSubmit);
            document.getElementById('noteClearBtn').addEventListener('click', clearNoteForm);
            
            // Character counters
            document.getElementById('noteTitle').addEventListener('input', updateTitleCounter);
            document.getElementById('noteCategory').addEventListener('input', updateCategoryCounter);
            document.getElementById('noteContent').addEventListener('input', updateContentCounter);
            
            // Export buttons
            document.getElementById('exportTxtBtn').addEventListener('click', () => exportNotes('txt'));
            document.getElementById('exportCsvBtn').addEventListener('click', () => exportNotes('csv'));
            document.getElementById('exportJsonBtn').addEventListener('click', () => exportNotes('json'));
            
            // Search and filter
            document.getElementById('searchNotes').addEventListener('input', debounce(handleSearch, 300));
            document.getElementById('categoryFilter').addEventListener('change', handleCategoryFilter);
            document.getElementById('sortBy').addEventListener('change', handleSortChange);
            document.getElementById('sortOrder').addEventListener('click', toggleSortOrder);
            
            // Modal events
            document.getElementById('editNoteBtn').addEventListener('click', editNoteFromModal);
            document.querySelector('.modal-close').addEventListener('click', hideNoteModal);
            document.getElementById('noteModal').addEventListener('click', (e) => {
                if (e.target.classList.contains('modal')) {
                    hideNoteModal();
                }
            });
            
            // Keyboard shortcuts
            document.addEventListener('keydown', handleKeyboardShortcuts);
        }

        // Load notes from API
        async function loadNotes() {
            try {
                const params = new URLSearchParams({
                    search: currentFilters.search,
                    category: currentFilters.category,
                    sort: currentFilters.sort,
                    order: currentFilters.order,
                    limit: 100
                });
                
                const response = await fetch(`api/notes/get.php?${params}`);
                const data = await response.json();
                
                if (data.success) {
                    notes = data.data || [];
                    categories = data.categories || [];
                    updateCategoryFilter();
                    renderNotes();
                    updateStats();
                } else {
                    showMessage('Error: ' + data.message, 'error');
                }
            } catch (error) {
                console.error('Error loading notes:', error);
                showMessage('Failed to load notes. Please try again.', 'error');
            }
        }

        // Handle note form submission
        async function handleNoteSubmit(e) {
            e.preventDefault();
            
            const title = document.getElementById('noteTitle').value.trim();
            const content = document.getElementById('noteContent').value.trim();
            const category = document.getElementById('noteCategory').value.trim();
            
            if (!title) {
                showMessage('Please enter a note title', 'error');
                return;
            }
            
            if (content.length > 10000) {
                showMessage('Note content exceeds 10,000 character limit', 'error');
                return;
            }
            
            try {
                const method = editingNoteId ? 'PUT' : 'POST';
                const endpoint = editingNoteId ? 'api/notes/update.php' : 'api/notes/create.php';
                const payload = { title, content, category };
                
                if (editingNoteId) {
                    payload.id = editingNoteId;
                }
                
                const response = await fetch(endpoint, {
                    method: method,
                    headers: {
                        'Content-Type': 'application/json',
                    },
                    body: JSON.stringify(payload)
                });
                
                const data = await response.json();
                
                if (data.success) {
                    showMessage(editingNoteId ? 'Note updated successfully!' : 'Note created successfully!', 'success');
                    clearNoteForm();
                    loadNotes();
                } else {
                    showMessage('Error: ' + data.message, 'error');
                }
            } catch (error) {
                console.error('Error saving note:', error);
                showMessage('Failed to save note. Please try again.', 'error');
            }
        }

        // Delete note
        async function deleteNote(noteId) {
            const note = notes.find(n => n.id === noteId);
            if (!note) return;
            
            if (!confirm(`Are you sure you want to delete the note "${note.title}"?`)) {
                return;
            }
            
            try {
                const response = await fetch(`api/notes/delete.php?id=${noteId}`, {
                    method: 'DELETE'
                });
                
                const data = await response.json();
                
                if (data.success) {
                    showMessage('Note deleted successfully!', 'success');
                    loadNotes();
                } else {
                    showMessage('Error: ' + data.message, 'error');
                }
            } catch (error) {
                console.error('Error deleting note:', error);
                showMessage('Failed to delete note. Please try again.', 'error');
            }
        }

        // Export notes
        function exportNotes(format) {
            if (notes.length === 0) {
                showMessage('No notes to export', 'warning');
                return;
            }
            
            const link = document.createElement('a');
            link.href = `api/notes/export.php?format=${format}`;
            link.download = `notes-export.${format}`;
            document.body.appendChild(link);
            link.click();
            document.body.removeChild(link);
            
            showMessage(`Notes exported as ${format.toUpperCase()}!`, 'success');
        }

        // Character counter functions
        function updateTitleCounter() {
            const title = document.getElementById('noteTitle').value;
            const counter = document.getElementById('titleCounter');
            counter.textContent = title.length;
            
            if (title.length >= 240) {
                counter.style.color = '#ff6b6b';
            } else if (title.length >= 200) {
                counter.style.color = '#ffc107';
            } else {
                counter.style.color = 'rgba(255, 255, 255, 0.6)';
            }
        }

        function updateCategoryCounter() {
            const category = document.getElementById('noteCategory').value;
            const counter = document.getElementById('categoryCounter');
            counter.textContent = category.length;
            
            if (category.length >= 45) {
                counter.style.color = '#ff6b6b';
            } else if (category.length >= 40) {
                counter.style.color = '#ffc107';
            } else {
                counter.style.color = 'rgba(255, 255, 255, 0.6)';
            }
        }

        function updateContentCounter() {
            const content = document.getElementById('noteContent').value;
            const counter = document.getElementById('contentCounter');
            const submitBtn = document.getElementById('noteSubmitBtn');
            
            counter.textContent = content.length;
            
            if (content.length > 10000) {
                counter.style.color = '#ff6b6b';
                submitBtn.disabled = true;
                submitBtn.innerHTML = '<i class="fas fa-exclamation-triangle"></i> Over Limit';
            } else if (content.length >= 9000) {
                counter.style.color = '#ff6b6b';
                submitBtn.disabled = false;
                submitBtn.innerHTML = `<i class="fas fa-save"></i> ${editingNoteId ? 'Update' : 'Save'} Note`;
            } else if (content.length >= 8000) {
                counter.style.color = '#ffc107';
                submitBtn.disabled = false;
                submitBtn.innerHTML = `<i class="fas fa-save"></i> ${editingNoteId ? 'Update' : 'Save'} Note`;
            } else {
                counter.style.color = 'rgba(255, 255, 255, 0.6)';
                submitBtn.disabled = false;
                submitBtn.innerHTML = `<i class="fas fa-save"></i> ${editingNoteId ? 'Update' : 'Save'} Note`;
            }
        }

        // Clear form
        function clearNoteForm() {
            document.getElementById('noteForm').reset();
            editingNoteId = null;
            document.getElementById('formTitle').textContent = 'Create Note';
            document.getElementById('noteSubmitBtn').innerHTML = '<i class="fas fa-save"></i> Save Note';
            updateTitleCounter();
            updateCategoryCounter();
            updateContentCounter();
        }

        // Render notes
        function renderNotes() {
            const notesList = document.getElementById('notesList');
            
            if (notes.length === 0) {
                notesList.innerHTML = `
                    <div class="empty-state">
                        <i class="fas fa-sticky-note"></i>
                        <h3>No Notes Found</h3>
                        <p>Create your first note or adjust your search filters.</p>
                    </div>
                `;
                return;
            }
            
            const notesHTML = notes.map(note => {
                const createdDate = new Date(note.created_at).toLocaleDateString();
                const category = note.category || 'Uncategorized';
                
                return `
                    <div class="note-card" onclick="showNoteModal(${note.id})">
                        <div class="note-card-header">
                            <h4 class="note-title">${escapeHtml(note.title)}</h4>
                            <div class="note-category">${escapeHtml(category)}</div>
                        </div>
                        <div class="note-preview">
                            ${escapeHtml(note.preview)}
                        </div>
                        <div class="note-metadata">
                            <span class="note-date">${createdDate}</span>
                            <div class="note-actions">
                                <button class="btn-note-action" onclick="event.stopPropagation(); editNote(${note.id})" title="Edit">
                                    <i class="fas fa-edit"></i>
                                </button>
                                <button class="btn-note-action btn-delete" onclick="event.stopPropagation(); deleteNote(${note.id})" title="Delete">
                                    <i class="fas fa-trash"></i>
                                </button>
                            </div>
                            <span class="note-chars">${note.character_count} chars</span>
                        </div>
                    </div>
                `;
            }).join('');
            
            notesList.innerHTML = notesHTML;
        }

        // Show note modal
        function showNoteModal(noteId) {
            const note = notes.find(n => n.id === noteId);
            if (!note) return;
            
            document.getElementById('modalNoteTitle').textContent = note.title;
            document.getElementById('modalNoteContent').textContent = note.content;
            document.getElementById('modalNoteCategory').textContent = note.category || 'Uncategorized';
            document.getElementById('modalCreatedAt').textContent = new Date(note.created_at).toLocaleString();
            document.getElementById('modalUpdatedAt').textContent = new Date(note.updated_at).toLocaleString();
            document.getElementById('modalCharCount').textContent = note.character_count;
            
            document.getElementById('editNoteBtn').dataset.noteId = noteId;
            document.getElementById('noteModal').style.display = 'block';
        }

        // Hide note modal
        function hideNoteModal() {
            document.getElementById('noteModal').style.display = 'none';
        }

        // Edit note
        function editNote(noteId) {
            const note = notes.find(n => n.id === noteId);
            if (!note) return;
            
            document.getElementById('noteTitle').value = note.title;
            document.getElementById('noteContent').value = note.content;
            document.getElementById('noteCategory').value = note.category || '';
            editingNoteId = noteId;
            document.getElementById('formTitle').textContent = 'Edit Note';
            document.getElementById('noteSubmitBtn').innerHTML = '<i class="fas fa-save"></i> Update Note';
            
            updateTitleCounter();
            updateCategoryCounter();
            updateContentCounter();
            
            document.querySelector('.notes-form-section').scrollIntoView({ behavior: 'smooth' });
        }

        // Edit note from modal
        function editNoteFromModal() {
            const noteId = parseInt(document.getElementById('editNoteBtn').dataset.noteId);
            hideNoteModal();
            editNote(noteId);
        }

        // Search and filter functions
        function handleSearch(e) {
            currentFilters.search = e.target.value.trim();
            loadNotes();
        }

        function handleCategoryFilter(e) {
            currentFilters.category = e.target.value;
            loadNotes();
        }

        function handleSortChange(e) {
            currentFilters.sort = e.target.value;
            loadNotes();
        }

        function toggleSortOrder() {
            const btn = document.getElementById('sortOrder');
            const currentOrder = btn.dataset.order;
            const newOrder = currentOrder === 'desc' ? 'asc' : 'desc';
            
            btn.dataset.order = newOrder;
            btn.innerHTML = newOrder === 'desc' 
                ? '<i class="fas fa-sort-amount-down"></i>' 
                : '<i class="fas fa-sort-amount-up"></i>';
            
            currentFilters.order = newOrder;
            loadNotes();
        }

        // Update category filter dropdown
        function updateCategoryFilter() {
            const categoryFilter = document.getElementById('categoryFilter');
            const currentValue = categoryFilter.value;
            
            categoryFilter.innerHTML = '<option value="">All Categories</option>';
            
            categories.forEach(category => {
                const option = document.createElement('option');
                option.value = category;
                option.textContent = category;
                if (category === currentValue) {
                    option.selected = true;
                }
                categoryFilter.appendChild(option);
            });
        }

        // Update statistics
        function updateStats() {
            document.getElementById('noteCount').textContent = notes.length;
        }

        // Utility functions
        function escapeHtml(text) {
            const div = document.createElement('div');
            div.textContent = text;
            return div.innerHTML;
        }

        function debounce(func, wait) {
            let timeout;
            return function executedFunction(...args) {
                const later = () => {
                    clearTimeout(timeout);
                    func(...args);
                };
                clearTimeout(timeout);
                timeout = setTimeout(later, wait);
            };
        }

        function handleKeyboardShortcuts(e) {
            if (e.ctrlKey && e.key === 's') {
                e.preventDefault();
                if (document.getElementById('noteModal').style.display === 'none') {
                    document.getElementById('noteForm').dispatchEvent(new Event('submit'));
                }
            }
            if (e.key === 'Escape') {
                hideNoteModal();
            }
        }

        // Show message to user
        function showMessage(message, type) {
            const messageContainer = document.getElementById('messageContainer');
            const messageDiv = document.createElement('div');
            messageDiv.className = `message message-${type}`;
            messageDiv.innerHTML = `
                <i class="fas fa-${type === 'success' ? 'check-circle' : type === 'error' ? 'exclamation-circle' : 'exclamation-triangle'}"></i>
                ${message}
            `;
            
            messageContainer.innerHTML = '';
            messageContainer.appendChild(messageDiv);
            
            setTimeout(() => {
                messageDiv.remove();
            }, 5000);
        }
    </script>
</body>
</html>