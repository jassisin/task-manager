// Team Task Manager JavaScript
// Handles team collaboration tasks with member assignments

let teamTasks = [];
let editingTaskId = null;

// Team members with color coding
const teamMembers = [
    { name: 'Goutam', color: '#FF6B6B' },
    { name: 'Keerthana', color: '#4ECDC4' },
    { name: 'Harmeet', color: '#45B7D1' },
    { name: 'Kunal', color: '#96CEB4' },
    { name: 'Vamsi', color: '#FECA57' },
    { name: 'Other', color: '#9B59B6' }
];

// Initialize team task manager on DOM load
document.addEventListener('DOMContentLoaded', function() {
    initializeTeamTaskManager();
    loadTeamTasks();
    renderTeamTasks();
});

// Initialize the team task manager interface
function initializeTeamTaskManager() {
    const main = document.querySelector('.team-tasks-main');
    main.innerHTML = `
        <div class="team-task-interface">
            <div class="task-form-section">
                <h2><i class="fas fa-users"></i> Assign Team Task</h2>
                <form id="teamTaskForm" class="team-task-form">
                    <div class="form-group">
                        <input type="text" id="taskText" placeholder="Enter team task..." required>
                    </div>
                    
                    <div class="form-row">
                        <div class="form-group">
                            <label for="taskAssignee">Assign to:</label>
                            <select id="taskAssignee" required>
                                ${teamMembers.map(member => 
                                    `<option value="${member.name}">${member.name}</option>`
                                ).join('')}
                            </select>
                        </div>
                        
                        <div class="form-group">
                            <label for="taskPriority">Priority:</label>
                            <select id="taskPriority">
                                <option value="low">Low</option>
                                <option value="medium" selected>Medium</option>
                                <option value="high">High</option>
                            </select>
                        </div>
                    </div>
                    
                    <div class="form-actions">
                        <button type="submit" id="taskSubmitBtn">
                            <i class="fas fa-plus"></i> Add Team Task
                        </button>
                        <button type="button" id="taskClearBtn" class="clear-btn">
                            <i class="fas fa-times"></i> Clear
                        </button>
                    </div>
                </form>
            </div>
            
            <div class="team-task-list-section">
                <div class="task-header">
                    <h2><i class="fas fa-list-check"></i> Team Tasks (<span id="taskCount">0</span>)</h2>
                    <div class="task-actions">
                        <button id="exportTeamTasks" class="action-btn">
                            <i class="fas fa-download"></i> Export
                        </button>
                        <button id="importTeamTasks" class="action-btn">
                            <i class="fas fa-upload"></i> Import
                        </button>
                        <input type="file" id="importTeamFile" accept=".json" style="display: none;">
                    </div>
                </div>
                
                <div class="team-filters">
                    <button class="filter-btn active" data-filter="all">All Members</button>
                    ${teamMembers.map(member => 
                        `<button class="filter-btn" data-filter="${member.name}" style="border-color: ${member.color}">
                            ${member.name}
                        </button>`
                    ).join('')}
                </div>
                
                <div id="teamTaskList" class="team-task-list">
                    <!-- Team task items will be rendered here -->
                </div>
            </div>
        </div>
    `;
    
    // Add event listeners
    document.getElementById('teamTaskForm').addEventListener('submit', handleTeamTaskSubmit);
    document.getElementById('taskClearBtn').addEventListener('click', clearTeamTaskForm);
    document.getElementById('exportTeamTasks').addEventListener('click', exportTeamTasks);
    document.getElementById('importTeamTasks').addEventListener('click', () => document.getElementById('importTeamFile').click());
    document.getElementById('importTeamFile').addEventListener('change', importTeamTasks);
    
    // Filter buttons
    document.querySelectorAll('.filter-btn').forEach(btn => {
        btn.addEventListener('click', (e) => {
            document.querySelectorAll('.filter-btn').forEach(b => b.classList.remove('active'));
            e.target.classList.add('active');
            filterTeamTasks(e.target.dataset.filter);
        });
    });
}

// Load team tasks from localStorage
function loadTeamTasks() {
    const savedTasks = localStorage.getItem('teamTodos');
    teamTasks = savedTasks ? JSON.parse(savedTasks) : [];
}

// Save team tasks to localStorage
function saveTeamTasks() {
    localStorage.setItem('teamTodos', JSON.stringify(teamTasks));
    saveTeamTasksToFile();
}

// Render team tasks list
function renderTeamTasks() {
    document.getElementById('taskCount').textContent = teamTasks.length;
    // TODO: Implement rendering logic
}

// Handle form submission
function handleTeamTaskSubmit(e) {
    e.preventDefault();
    // TODO: Implement form handling
}

// Clear form
function clearTeamTaskForm() {
    document.getElementById('teamTaskForm').reset();
    editingTaskId = null;
    document.getElementById('taskSubmitBtn').innerHTML = '<i class="fas fa-plus"></i> Add Team Task';
}

// Export team tasks
function exportTeamTasks() {
    // TODO: Implement export functionality
}

// Import team tasks
function importTeamTasks(e) {
    // TODO: Implement import functionality
}

// Filter team tasks
function filterTeamTasks(filter) {
    // TODO: Implement filtering logic
}

// Save team tasks to file
function saveTeamTasksToFile() {
    // TODO: Implement file saving
}