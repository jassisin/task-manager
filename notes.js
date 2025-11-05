// Notes Manager JavaScript
// Handles personal notes with CRUD operations and popup viewing

let notes = [];
let editingNoteId = null;

// Initialize notes manager on DOM load
document.addEventListener('DOMContentLoaded', function() {
    initializeNotesManager();
    loadNotes();
    renderNotes();
});

// Initialize notes manager interface
function initializeNotesManager() {
    const main = document.querySelector('.notes-main');
    main.innerHTML = `
        <div class="notes-interface">
            <div class="notes-form-section">
                <h2><i class="fas fa-edit"></i> Create Note</h2>
                <form id="noteForm" class="note-form">
                    <div class="form-group">
                        <input type="text" id="noteTitle" placeholder="Note title..." maxlength="100" required>
                        <div class="char-counter">
                            <span id="titleCounter">0</span>/100
                        </div>
                    </div>
                    
                    <div class="form-group">
                        <textarea id="noteContent" placeholder="Write your note here..." maxlength="1000" rows="8"></textarea>
                        <div class="char-counter">
                            <span id="contentCounter">0</span>/1000
                        </div>
                    </div>
                    
                    <div class="form-actions">
                        <button type="submit" id="noteSubmitBtn">
                            <i class="fas fa-save"></i> Save Note
                        </button>
                        <button type="button" id="noteClearBtn" class="clear-btn">
                            <i class="fas fa-times"></i> Clear
                        </button>
                    </div>
                </form>
            </div>
            
            <div class="notes-list-section">
                <div class="notes-header">
                    <h2><i class="fas fa-sticky-note"></i> Your Notes (<span id="noteCount">0</span>)</h2>
                    <div class="notes-actions">
                        <button id="exportNotes" class="action-btn">
                            <i class="fas fa-download"></i> Export
                        </button>
                        <button id="importNotes" class="action-btn">
                            <i class="fas fa-upload"></i> Import
                        </button>
                        <input type="file" id="importNoteFile" accept=".json" style="display: none;">
                    </div>
                </div>
                
                <div id="notesList" class="notes-list">
                    <!-- Note cards will be rendered here -->
                </div>
            </div>
        </div>
        
        <!-- Note Popup Modal -->
        <div id="noteModal" class="modal" style="display: none;">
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
                    <div class="note-metadata">
                        <p><strong>Created:</strong> <span id="modalCreatedAt"></span></p>
                        <p><strong>Updated:</strong> <span id="modalUpdatedAt"></span></p>
                        <p><strong>Characters:</strong> <span id="modalCharCount"></span></p>
                    </div>
                </div>
            </div>
        </div>
    `;
    
    // Add event listeners
    document.getElementById('noteForm').addEventListener('submit', handleNoteSubmit);
    document.getElementById('noteClearBtn').addEventListener('click', clearNoteForm);
    document.getElementById('noteTitle').addEventListener('input', updateTitleCounter);
    document.getElementById('noteContent').addEventListener('input', updateContentCounter);
    document.getElementById('exportNotes').addEventListener('click', exportNotes);
    document.getElementById('importNotes').addEventListener('click', () => document.getElementById('importNoteFile').click());
    document.getElementById('importNoteFile').addEventListener('change', importNotes);
    document.getElementById('editNoteBtn').addEventListener('click', editNoteFromModal);
    document.querySelector('.modal-close').addEventListener('click', hideNoteModal);
    
    // Modal click outside to close
    document.getElementById('noteModal').addEventListener('click', (e) => {
        if (e.target.classList.contains('modal')) {
            hideNoteModal();
        }
    });
    
    // Keyboard shortcuts
    document.addEventListener('keydown', (e) => {
        if (e.ctrlKey && e.key === 's') {
            e.preventDefault();
            if (document.getElementById('noteModal').style.display === 'none') {
                document.getElementById('noteForm').dispatchEvent(new Event('submit'));
            }
        }
        if (e.key === 'Escape') {
            hideNoteModal();
        }
    });
    
    // Double-click modal content to edit
    document.getElementById('modalNoteContent').addEventListener('dblclick', editNoteFromModal);
}

// Update title character counter
function updateTitleCounter() {
    const title = document.getElementById('noteTitle').value;
    const counter = document.getElementById('titleCounter');
    counter.textContent = title.length;
    
    // Color coding
    if (title.length >= 90) {
        counter.style.color = '#dc3545'; // Red
    } else if (title.length >= 80) {
        counter.style.color = '#fd7e14'; // Orange
    } else {
        counter.style.color = '#6c757d'; // Gray
    }
}

// Update content character counter
function updateContentCounter() {
    const content = document.getElementById('noteContent').value;
    const counter = document.getElementById('contentCounter');
    const submitBtn = document.getElementById('noteSubmitBtn');
    
    counter.textContent = content.length;
    
    // Color coding and button state
    if (content.length > 1000) {
        counter.style.color = '#dc3545'; // Red
        submitBtn.disabled = true;
        submitBtn.innerHTML = '<i class="fas fa-exclamation-triangle"></i> Over Limit';
    } else if (content.length >= 900) {
        counter.style.color = '#dc3545'; // Red
        submitBtn.disabled = false;
        submitBtn.innerHTML = '<i class="fas fa-save"></i> Save Note';
    } else if (content.length >= 800) {
        counter.style.color = '#fd7e14'; // Orange
        submitBtn.disabled = false;
        submitBtn.innerHTML = '<i class="fas fa-save"></i> Save Note';
    } else {
        counter.style.color = '#6c757d'; // Gray
        submitBtn.disabled = false;
        submitBtn.innerHTML = '<i class="fas fa-save"></i> Save Note';
    }
}

// Load notes from localStorage
function loadNotes() {
    const savedNotes = localStorage.getItem('notesManager');
    notes = savedNotes ? JSON.parse(savedNotes) : [];
}

// Save notes to localStorage
function saveNotesToStorage() {
    localStorage.setItem('notesManager', JSON.stringify(notes));
    saveNotesToFile();
}

// Render notes list
function renderNotes() {
    const notesList = document.getElementById('notesList');
    const noteCount = document.getElementById('noteCount');
    
    noteCount.textContent = notes.length;
    
    if (notes.length === 0) {
        notesList.innerHTML = `
            <div class="empty-state">
                <i class="fas fa-sticky-note"></i>
                <h3>No Notes Yet</h3>
                <p>Create your first note to get started.</p>
            </div>
        `;
        return;
    }
    
    const notesHTML = notes.map(note => {
        const preview = note.content.length > 150 ? note.content.substring(0, 150) + '...' : note.content;
        const createdDate = new Date(note.createdAt).toLocaleDateString();
        
        return `
            <div class="note-card" data-note-id="${note.id}">
                <div class="note-card-header">
                    <h4 class="note-title">${escapeHtml(note.title)}</h4>
                    <div class="note-actions">
                        <button class="delete-note-btn" data-note-id="${note.id}">
                            <i class="fas fa-trash"></i>
                        </button>
                    </div>
                </div>
                <div class="note-preview" onclick="showNoteModal('${note.id}')">
                    ${escapeHtml(preview)}
                </div>
                <div class="note-metadata">
                    <span class="note-date">${createdDate}</span>
                    <span class="note-chars">${note.content.length} chars</span>
                </div>
            </div>
        `;
    }).join('');
    
    notesList.innerHTML = notesHTML;
    
    // Add delete event listeners
    document.querySelectorAll('.delete-note-btn').forEach(btn => {
        btn.addEventListener('click', (e) => {
            e.stopPropagation();
            deleteNote(e.target.closest('.delete-note-btn').dataset.noteId);
        });
    });
}

// Handle note form submission
function handleNoteSubmit(e) {
    e.preventDefault();
    
    const title = document.getElementById('noteTitle').value.trim();
    const content = document.getElementById('noteContent').value.trim();
    
    if (!title) {
        showNotification('Please enter a note title', 'error');
        return;
    }
    
    if (content.length > 1000) {
        showNotification('Note content exceeds 1000 character limit', 'error');
        return;
    }
    
    const now = new Date().toISOString();
    
    if (editingNoteId) {
        // Update existing note
        const noteIndex = notes.findIndex(note => note.id === editingNoteId);
        if (noteIndex !== -1) {
            notes[noteIndex] = {
                ...notes[noteIndex],
                title,
                content,
                updatedAt: now
            };
            showNotification('Note updated successfully', 'success');
        }
    } else {
        // Create new note
        const newNote = {
            id: generateId(),
            title,
            content,
            createdAt: now,
            updatedAt: now
        };
        notes.unshift(newNote);
        showNotification('Note created successfully', 'success');
    }
    
    saveNotesToStorage();
    renderNotes();
    clearNoteForm();
}

// Clear note form
function clearNoteForm() {
    document.getElementById('noteForm').reset();
    editingNoteId = null;
    document.getElementById('noteSubmitBtn').innerHTML = '<i class="fas fa-save"></i> Save Note';
    updateTitleCounter();
    updateContentCounter();
}

// Show note in modal popup
function showNoteModal(noteId) {
    const note = notes.find(n => n.id === noteId);
    if (!note) return;
    
    document.getElementById('modalNoteTitle').textContent = note.title;
    document.getElementById('modalNoteContent').innerHTML = escapeHtml(note.content).replace(/\n/g, '<br>');
    document.getElementById('modalCreatedAt').textContent = new Date(note.createdAt).toLocaleString();
    document.getElementById('modalUpdatedAt').textContent = new Date(note.updatedAt).toLocaleString();
    document.getElementById('modalCharCount').textContent = note.content.length;
    
    document.getElementById('editNoteBtn').dataset.noteId = noteId;
    document.getElementById('noteModal').style.display = 'flex';
}

// Hide note modal
function hideNoteModal() {
    document.getElementById('noteModal').style.display = 'none';
}

// Edit note from modal
function editNoteFromModal() {
    const noteId = document.getElementById('editNoteBtn').dataset.noteId;
    const note = notes.find(n => n.id === noteId);
    if (!note) return;
    
    document.getElementById('noteTitle').value = note.title;
    document.getElementById('noteContent').value = note.content;
    editingNoteId = noteId;
    document.getElementById('noteSubmitBtn').innerHTML = '<i class="fas fa-save"></i> Update Note';
    
    updateTitleCounter();
    updateContentCounter();
    hideNoteModal();
    
    // Scroll to form
    document.querySelector('.notes-form-section').scrollIntoView({ behavior: 'smooth' });
}

// Delete note
function deleteNote(noteId) {
    const note = notes.find(n => n.id === noteId);
    if (!note) return;
    
    if (confirm(`Are you sure you want to delete the note "${note.title}"?`)) {
        notes = notes.filter(n => n.id !== noteId);
        saveNotesToStorage();
        renderNotes();
        showNotification('Note deleted successfully', 'success');
    }
}

// Export notes
function exportNotes() {
    if (notes.length === 0) {
        showNotification('No notes to export', 'warning');
        return;
    }
    
    const timestamp = new Date().toISOString().slice(0, 19).replace(/:/g, '-');
    
    // Export formatted text file
    const textContent = notes.map(note => {
        return `TITLE: ${note.title}\nCREATED: ${new Date(note.createdAt).toLocaleString()}\nUPDATED: ${new Date(note.updatedAt).toLocaleString()}\nCHARACTERS: ${note.content.length}\n\nCONTENT:\n${note.content}\n\n${'='.repeat(50)}\n\n`;
    }).join('');
    
    downloadFile(`notes-export-${timestamp}.txt`, textContent, 'text/plain');
    
    // Export JSON backup
    const jsonContent = JSON.stringify(notes, null, 2);
    downloadFile(`notes-backup-${timestamp}.json`, jsonContent, 'application/json');
    
    showNotification('Notes exported successfully', 'success');
}

// Import notes
function importNotes(e) {
    const file = e.target.files[0];
    if (!file) return;
    
    const reader = new FileReader();
    reader.onload = function(event) {
        try {
            const importedNotes = JSON.parse(event.target.result);
            
            if (!Array.isArray(importedNotes)) {
                throw new Error('Invalid file format');
            }
            
            // Validate note structure
            const validNotes = importedNotes.filter(note => 
                note.id && note.title && note.content !== undefined && note.createdAt && note.updatedAt
            );
            
            if (validNotes.length === 0) {
                throw new Error('No valid notes found in file');
            }
            
            if (confirm(`Import ${validNotes.length} notes? This will replace all existing notes.`)) {
                notes = validNotes;
                saveNotesToStorage();
                renderNotes();
                showNotification(`${validNotes.length} notes imported successfully`, 'success');
            }
        } catch (error) {
            showNotification('Error importing notes: Invalid file format', 'error');
        }
    };
    
    reader.readAsText(file);
    e.target.value = ''; // Reset file input
}

// Generate unique ID
function generateId() {
    return Date.now().toString(36) + Math.random().toString(36).substr(2);
}

// Escape HTML to prevent XSS
function escapeHtml(text) {
    const div = document.createElement('div');
    div.textContent = text;
    return div.innerHTML;
}

// Download file helper
function downloadFile(filename, content, mimeType) {
    const blob = new Blob([content], { type: mimeType });
    const url = URL.createObjectURL(blob);
    const a = document.createElement('a');
    a.href = url;
    a.download = filename;
    document.body.appendChild(a);
    a.click();
    document.body.removeChild(a);
    URL.revokeObjectURL(url);
}

// Save notes to file (for data persistence)
function saveNotesToFile() {
    // This function can be called automatically to maintain data consistency
    // Implementation depends on requirements
}

// Show notification
function showNotification(message, type = 'info') {
    // TODO: Implement notification system
    console.log(`${type.toUpperCase()}: ${message}`);
}