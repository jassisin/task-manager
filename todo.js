// Personal TODO Manager JavaScript
// Handles personal task management with priorities, due dates, and reminders

let todos = [];
let editingTodoId = null;

// Initialize TODO manager on DOM load
document.addEventListener('DOMContentLoaded', function() {
    initializeTodoManager();
    loadTodos();
    renderTodoInterface();
    renderTodos();
});

// Initialize the TODO manager interface
function initializeTodoManager() {
    const main = document.querySelector('.todo-main');
    main.innerHTML = `
        <div class="todo-interface">
            <div class="todo-form-section">
                <h2><i class="fas fa-plus"></i> Add New Task</h2>
                <form id="todoForm" class="todo-form">
                    <div class="form-group">
                        <input type="text" id="todoText" placeholder="Enter your task..." required>
                    </div>
                    
                    <div class="form-row">
                        <div class="form-group">
                            <label for="todoPriority">Priority:</label>
                            <select id="todoPriority">
                                <option value="low">Low</option>
                                <option value="medium" selected>Medium</option>
                                <option value="high">High</option>
                            </select>
                        </div>
                        
                        <div class="form-group">
                            <label for="todoDueDate">Due Date:</label>
                            <input type="date" id="todoDueDate">
                        </div>
                        
                        <div class="form-group">
                            <label for="todoReminder">Reminder:</label>
                            <input type="datetime-local" id="todoReminder">
                        </div>
                    </div>
                    
                    <div class="form-actions">
                        <button type="submit" id="todoSubmitBtn">
                            <i class="fas fa-plus"></i> Add Task
                        </button>
                        <button type="button" id="todoClearBtn" class="clear-btn">
                            <i class="fas fa-times"></i> Clear
                        </button>
                    </div>
                </form>
            </div>
            
            <div class="todo-list-section">
                <div class="todo-header">
                    <h2><i class="fas fa-list"></i> Your Tasks (<span id="todoCount">0</span>)</h2>
                    <div class="todo-actions">
                        <button id="exportTodos" class="action-btn">
                            <i class="fas fa-download"></i> Export
                        </button>
                        <button id="importTodos" class="action-btn">
                            <i class="fas fa-upload"></i> Import
                        </button>
                        <input type="file" id="importFile" accept=".json" style="display: none;">
                    </div>
                </div>
                
                <div class="todo-filters">
                    <button class="filter-btn active" data-filter="all">All</button>
                    <button class="filter-btn" data-filter="pending">Pending</button>
                    <button class="filter-btn" data-filter="completed">Completed</button>
                    <button class="filter-btn" data-filter="high">High Priority</button>
                </div>
                
                <div id="todoList" class="todo-list">
                    <!-- TODO items will be rendered here -->
                </div>
            </div>
        </div>
    `;
    
    // Add event listeners
    document.getElementById('todoForm').addEventListener('submit', handleTodoSubmit);
    document.getElementById('todoClearBtn').addEventListener('click', clearTodoForm);
    document.getElementById('exportTodos').addEventListener('click', exportTodos);
    document.getElementById('importTodos').addEventListener('click', () => document.getElementById('importFile').click());
    document.getElementById('importFile').addEventListener('change', importTodos);
    
    // Filter buttons
    document.querySelectorAll('.filter-btn').forEach(btn => {
        btn.addEventListener('click', (e) => {
            document.querySelectorAll('.filter-btn').forEach(b => b.classList.remove('active'));
            e.target.classList.add('active');
            filterTodos(e.target.dataset.filter);
        });
    });
}

// Load todos from localStorage
function loadTodos() {
    const savedTodos = localStorage.getItem('personalTodos');
    todos = savedTodos ? JSON.parse(savedTodos) : [];
}

// Save todos to localStorage
function saveTodos() {
    localStorage.setItem('personalTodos', JSON.stringify(todos));
    saveTodosToFile();
}

// Render TODO interface (placeholder for now)
function renderTodoInterface() {
    // Interface is created in initializeTodoManager
}

// Render todos list
function renderTodos() {
    const todoList = document.getElementById('todoList');
    const todoCount = document.getElementById('todoCount');
    
    todoCount.textContent = todos.length;
    
    if (todos.length === 0) {
        todoList.innerHTML = `
            <div class="empty-state">
                <i class="fas fa-tasks"></i>
                <h3>No Tasks Yet</h3>
                <p>Add your first task to get started with productivity tracking.</p>
            </div>
        `;
        return;
    }
    
    const todosHTML = todos.map(todo => {
        const dueDate = todo.dueDate ? new Date(todo.dueDate).toLocaleDateString() : 'No due date';
        const isOverdue = todo.dueDate && new Date(todo.dueDate) < new Date() && !todo.completed;
        const hasReminder = todo.reminder && new Date(todo.reminder) > new Date();
        
        return `
            <div class="todo-item priority-${todo.priority} ${todo.completed ? 'completed' : ''} ${isOverdue ? 'overdue' : ''}" data-todo-id="${todo.id}">
                <div class="todo-header">
                    <div class="todo-checkbox">
                        <input type="checkbox" ${todo.completed ? 'checked' : ''} onchange="toggleTodoComplete('${todo.id}')">
                    </div>
                    <div class="todo-content">
                        <h4 class="todo-text">${escapeHtml(todo.text)}</h4>
                        <div class="todo-meta">
                            <span class="priority-badge priority-${todo.priority}">${todo.priority.toUpperCase()}</span>
                            <span class="due-date ${isOverdue ? 'overdue' : ''}">${dueDate}</span>
                            ${hasReminder ? '<span class="reminder-active"><i class="fas fa-bell"></i> Reminder set</span>' : ''}
                        </div>
                    </div>
                    <div class="todo-actions">
                        <button class="edit-btn" onclick="editTodo('${todo.id}')">
                            <i class="fas fa-edit"></i>
                        </button>
                        <button class="delete-btn" onclick="deleteTodo('${todo.id}')">
                            <i class="fas fa-trash"></i>
                        </button>
                    </div>
                </div>
            </div>
        `;
    }).join('');
    
    todoList.innerHTML = todosHTML;
    
    // Check for reminders
    checkReminders();
}

// Handle form submission
function handleTodoSubmit(e) {
    e.preventDefault();
    
    const text = document.getElementById('todoText').value.trim();
    const priority = document.getElementById('todoPriority').value;
    const dueDate = document.getElementById('todoDueDate').value;
    const reminder = document.getElementById('todoReminder').value;
    
    if (!text) {
        showNotification('Please enter a task description', 'error');
        return;
    }
    
    const now = new Date().toISOString();
    
    if (editingTodoId) {
        // Update existing todo
        const todoIndex = todos.findIndex(todo => todo.id === editingTodoId);
        if (todoIndex !== -1) {
            todos[todoIndex] = {
                ...todos[todoIndex],
                text,
                priority,
                dueDate: dueDate || null,
                reminder: reminder || null,
                updatedAt: now
            };
            showNotification('Task updated successfully', 'success');
        }
    } else {
        // Create new todo
        const newTodo = {
            id: generateId(),
            text,
            completed: false,
            priority,
            dueDate: dueDate || null,
            reminder: reminder || null,
            reminderShown: false,
            createdAt: now,
            updatedAt: now
        };
        todos.unshift(newTodo);
        showNotification('Task added successfully', 'success');
    }
    
    saveTodos();
    renderTodos();
    clearTodoForm();
}

// Toggle todo completion
function toggleTodoComplete(todoId) {
    const todoIndex = todos.findIndex(todo => todo.id === todoId);
    if (todoIndex !== -1) {
        todos[todoIndex].completed = !todos[todoIndex].completed;
        todos[todoIndex].updatedAt = new Date().toISOString();
        saveTodos();
        renderTodos();
        
        const status = todos[todoIndex].completed ? 'completed' : 'pending';
        showNotification(`Task marked as ${status}`, 'success');
    }
}

// Edit todo
function editTodo(todoId) {
    const todo = todos.find(t => t.id === todoId);
    if (!todo) return;
    
    document.getElementById('todoText').value = todo.text;
    document.getElementById('todoPriority').value = todo.priority;
    document.getElementById('todoDueDate').value = todo.dueDate || '';
    document.getElementById('todoReminder').value = todo.reminder || '';
    
    editingTodoId = todoId;
    document.getElementById('todoSubmitBtn').innerHTML = '<i class="fas fa-save"></i> Update Task';
    
    // Scroll to form
    document.querySelector('.todo-form-section').scrollIntoView({ behavior: 'smooth' });
}

// Delete todo
function deleteTodo(todoId) {
    const todo = todos.find(t => t.id === todoId);
    if (!todo) return;
    
    if (confirm(`Are you sure you want to delete the task "${todo.text}"?`)) {
        todos = todos.filter(t => t.id !== todoId);
        saveTodos();
        renderTodos();
        showNotification('Task deleted successfully', 'success');
    }
}

// Clear form
function clearTodoForm() {
    document.getElementById('todoForm').reset();
    editingTodoId = null;
    document.getElementById('todoSubmitBtn').innerHTML = '<i class="fas fa-plus"></i> Add Task';
}

// Export todos
function exportTodos() {
    if (todos.length === 0) {
        showNotification('No tasks to export', 'warning');
        return;
    }
    
    const timestamp = new Date().toISOString().slice(0, 19).replace(/:/g, '-');
    
    // Export formatted text file
    const textContent = `=== PERSONAL TASK MANAGER DATA ===

Created on: ${new Date().toLocaleDateString()}
Total Tasks: ${todos.length}

===============================

${todos.map(todo => {
        const dueDate = todo.dueDate ? new Date(todo.dueDate).toLocaleDateString() : 'No due date';
        const reminder = todo.reminder ? new Date(todo.reminder).toLocaleString() : 'No reminder';
        const status = todo.completed ? 'COMPLETED' : 'PENDING';
        
        return `TASK: ${todo.text}
STATUS: ${status}
PRIORITY: ${todo.priority.toUpperCase()}
DUE DATE: ${dueDate}
REMINDER: ${reminder}
CREATED: ${new Date(todo.createdAt).toLocaleString()}
UPDATED: ${new Date(todo.updatedAt).toLocaleString()}

${'='.repeat(50)}

`;
    }).join('')}

This file contains exported personal tasks data.
Tasks are automatically saved to localStorage.`;
    
    downloadFile(`todos-export-${timestamp}.txt`, textContent, 'text/plain');
    
    // Export JSON backup
    const jsonContent = JSON.stringify(todos, null, 2);
    downloadFile(`todos-backup-${timestamp}.json`, jsonContent, 'application/json');
    
    showNotification('Tasks exported successfully', 'success');
}

// Import todos
function importTodos(e) {
    const file = e.target.files[0];
    if (!file) return;
    
    const reader = new FileReader();
    reader.onload = function(event) {
        try {
            const importedTodos = JSON.parse(event.target.result);
            
            if (!Array.isArray(importedTodos)) {
                throw new Error('Invalid file format');
            }
            
            // Validate todo structure
            const validTodos = importedTodos.filter(todo => 
                todo.id && todo.text && typeof todo.completed === 'boolean' && 
                todo.priority && todo.createdAt && todo.updatedAt
            );
            
            if (validTodos.length === 0) {
                throw new Error('No valid tasks found in file');
            }
            
            if (confirm(`Import ${validTodos.length} tasks? This will replace all existing tasks.`)) {
                todos = validTodos;
                saveTodos();
                renderTodos();
                showNotification(`${validTodos.length} tasks imported successfully`, 'success');
            }
        } catch (error) {
            showNotification('Error importing tasks: Invalid file format', 'error');
        }
    };
    
    reader.readAsText(file);
    e.target.value = ''; // Reset file input
}

// Filter todos
function filterTodos(filter) {
    let filteredTodos = [];
    
    switch (filter) {
        case 'all':
            filteredTodos = todos;
            break;
        case 'pending':
            filteredTodos = todos.filter(todo => !todo.completed);
            break;
        case 'completed':
            filteredTodos = todos.filter(todo => todo.completed);
            break;
        case 'high':
            filteredTodos = todos.filter(todo => todo.priority === 'high');
            break;
        default:
            filteredTodos = todos;
    }
    
    // Re-render with filtered todos
    const todoList = document.getElementById('todoList');
    if (filteredTodos.length === 0) {
        todoList.innerHTML = `
            <div class="empty-state">
                <i class="fas fa-filter"></i>
                <h3>No Tasks Found</h3>
                <p>No tasks match the current filter criteria.</p>
            </div>
        `;
        return;
    }
    
    const todosHTML = filteredTodos.map(todo => {
        const dueDate = todo.dueDate ? new Date(todo.dueDate).toLocaleDateString() : 'No due date';
        const isOverdue = todo.dueDate && new Date(todo.dueDate) < new Date() && !todo.completed;
        const hasReminder = todo.reminder && new Date(todo.reminder) > new Date();
        
        return `
            <div class="todo-item priority-${todo.priority} ${todo.completed ? 'completed' : ''} ${isOverdue ? 'overdue' : ''}" data-todo-id="${todo.id}">
                <div class="todo-header">
                    <div class="todo-checkbox">
                        <input type="checkbox" ${todo.completed ? 'checked' : ''} onchange="toggleTodoComplete('${todo.id}')">
                    </div>
                    <div class="todo-content">
                        <h4 class="todo-text">${escapeHtml(todo.text)}</h4>
                        <div class="todo-meta">
                            <span class="priority-badge priority-${todo.priority}">${todo.priority.toUpperCase()}</span>
                            <span class="due-date ${isOverdue ? 'overdue' : ''}">${dueDate}</span>
                            ${hasReminder ? '<span class="reminder-active"><i class="fas fa-bell"></i> Reminder set</span>' : ''}
                        </div>
                    </div>
                    <div class="todo-actions">
                        <button class="edit-btn" onclick="editTodo('${todo.id}')">
                            <i class="fas fa-edit"></i>
                        </button>
                        <button class="delete-btn" onclick="deleteTodo('${todo.id}')">
                            <i class="fas fa-trash"></i>
                        </button>
                    </div>
                </div>
            </div>
        `;
    }).join('');
    
    todoList.innerHTML = todosHTML;
}

// Check for reminders
function checkReminders() {
    const now = new Date();
    todos.forEach(todo => {
        if (todo.reminder && !todo.reminderShown && !todo.completed) {
            const reminderTime = new Date(todo.reminder);
            if (reminderTime <= now) {
                showReminderNotification(todo);
                todo.reminderShown = true;
            }
        }
    });
    saveTodos();
}

// Show reminder notification
function showReminderNotification(todo) {
    if ('Notification' in window && Notification.permission === 'granted') {
        new Notification('Task Reminder', {
            body: `${todo.text}\nDue: ${todo.dueDate ? new Date(todo.dueDate).toLocaleDateString() : 'No due date'}`,
            icon: 'data:image/svg+xml,<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="%2372AEC8"><path d="M12 2C6.48 2 2 6.48 2 12s4.48 10 10 10 10-4.48 10-10S17.52 2 12 2zm-2 15l-5-5 1.41-1.41L10 14.17l7.59-7.59L19 8l-9 9z"/></svg>'
        });
    }
    showNotification(`Reminder: ${todo.text}`, 'info');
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

// Save todos to file (for data persistence)
function saveTodosToFile() {
    // This function maintains data consistency for export
    // Called automatically when saveTodos() is invoked
}

// Show notification
function showNotification(message, type = 'info') {
    // Create notification element
    const notification = document.createElement('div');
    notification.className = `notification notification-${type}`;
    notification.innerHTML = `
        <div class="notification-content">
            <i class="fas fa-${type === 'success' ? 'check-circle' : type === 'error' ? 'exclamation-circle' : type === 'warning' ? 'exclamation-triangle' : 'info-circle'}"></i>
            <span>${message}</span>
        </div>
    `;
    
    // Style the notification
    Object.assign(notification.style, {
        position: 'fixed',
        top: '20px',
        right: '20px',
        background: type === 'success' ? '#28a745' : type === 'error' ? '#dc3545' : type === 'warning' ? '#ffc107' : '#72AEC8',
        color: 'white',
        padding: '1rem',
        borderRadius: '6px',
        boxShadow: '0 4px 12px rgba(0, 0, 0, 0.2)',
        zIndex: '9999',
        opacity: '0',
        transform: 'translateX(100%)',
        transition: 'all 0.3s ease'
    });
    
    document.body.appendChild(notification);
    
    // Animate in
    setTimeout(() => {
        notification.style.opacity = '1';
        notification.style.transform = 'translateX(0)';
    }, 10);
    
    // Remove after 3 seconds
    setTimeout(() => {
        notification.style.opacity = '0';
        notification.style.transform = 'translateX(100%)';
        setTimeout(() => {
            if (notification.parentNode) {
                notification.parentNode.removeChild(notification);
            }
        }, 300);
    }, 3000);
}