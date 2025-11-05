<?php
/**
 * Team Tasks Manager - Frontend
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
    <title>Team Tasks - Task Manager Hub</title>
    <link rel="stylesheet" href="styles.css">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Jost:wght@300;400;500;600;700&family=Lato:wght@300;400;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        .team-container {
            max-width: 1200px;
            margin: 0 auto;
            padding: 2rem;
        }

        .team-header {
            text-align: center;
            margin-bottom: 3rem;
        }

        .team-header h1 {
            color: #72AEC8;
            font-size: 2.5rem;
            font-weight: 600;
            margin-bottom: 0.5rem;
        }

        .team-header p {
            color: rgba(255, 255, 255, 0.8);
            font-size: 1.1rem;
        }

        .team-stats {
            display: flex;
            gap: 1rem;
            margin-bottom: 2rem;
            justify-content: center;
            flex-wrap: wrap;
        }

        .stat-card {
            background: rgba(255, 255, 255, 0.1);
            backdrop-filter: blur(10px);
            border: 1px solid rgba(255, 255, 255, 0.2);
            border-radius: 15px;
            padding: 1.5rem;
            text-align: center;
            min-width: 120px;
        }

        .stat-card h3 {
            color: #72AEC8;
            font-size: 2rem;
            font-weight: 700;
            margin-bottom: 0.5rem;
        }

        .stat-card p {
            color: rgba(255, 255, 255, 0.8);
            font-size: 0.9rem;
            margin: 0;
        }

        .add-task-section {
            background: rgba(255, 255, 255, 0.1);
            backdrop-filter: blur(10px);
            border: 1px solid rgba(255, 255, 255, 0.2);
            border-radius: 20px;
            padding: 2rem;
            margin-bottom: 2rem;
        }

        .add-task-form {
            display: flex;
            gap: 1rem;
            align-items: end;
            flex-wrap: wrap;
        }

        .form-group {
            flex: 1;
            min-width: 200px;
        }

        .form-group label {
            display: block;
            color: rgba(255, 255, 255, 0.8);
            margin-bottom: 0.5rem;
            font-weight: 500;
        }

        .form-group input, .form-group select {
            width: 100%;
            padding: 0.8rem;
            border: 1px solid rgba(255, 255, 255, 0.2);
            border-radius: 10px;
            background: rgba(255, 255, 255, 0.1);
            color: white;
            font-size: 1rem;
        }

        .form-group input::placeholder {
            color: rgba(255, 255, 255, 0.5);
        }

        .btn-add-task {
            background: linear-gradient(135deg, #72AEC8, #5A9BD4);
            color: white;
            border: none;
            padding: 0.8rem 2rem;
            border-radius: 10px;
            cursor: pointer;
            font-weight: 600;
            transition: all 0.3s ease;
            white-space: nowrap;
        }

        .btn-add-task:hover {
            transform: translateY(-2px);
            box-shadow: 0 8px 20px rgba(114, 174, 200, 0.3);
        }

        .team-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(350px, 1fr));
            gap: 2rem;
        }

        .team-member-card {
            background: rgba(255, 255, 255, 0.1);
            backdrop-filter: blur(10px);
            border: 1px solid rgba(255, 255, 255, 0.2);
            border-radius: 20px;
            padding: 1.5rem;
            transition: all 0.3s ease;
        }

        .team-member-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.2);
        }

        .member-header {
            display: flex;
            align-items: center;
            margin-bottom: 1.5rem;
        }

        .member-avatar {
            width: 50px;
            height: 50px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-weight: 600;
            font-size: 1.2rem;
            margin-right: 1rem;
        }

        .member-info h3 {
            color: white;
            margin: 0 0 0.2rem 0;
            font-size: 1.1rem;
            font-weight: 600;
        }

        .member-info p {
            color: rgba(255, 255, 255, 0.7);
            margin: 0;
            font-size: 0.9rem;
        }

        .task-count {
            background: rgba(255, 255, 255, 0.2);
            color: white;
            padding: 0.3rem 0.8rem;
            border-radius: 15px;
            font-size: 0.8rem;
            font-weight: 600;
            margin-left: auto;
        }

        .tasks-list {
            max-height: 300px;
            overflow-y: auto;
        }

        .task-item {
            background: rgba(255, 255, 255, 0.05);
            border: 1px solid rgba(255, 255, 255, 0.1);
            border-radius: 10px;
            padding: 1rem;
            margin-bottom: 0.8rem;
            transition: all 0.3s ease;
        }

        .task-item:hover {
            background: rgba(255, 255, 255, 0.1);
        }

        .task-header {
            display: flex;
            justify-content: between;
            align-items: start;
            margin-bottom: 0.5rem;
        }

        .task-text {
            color: white;
            font-weight: 500;
            flex: 1;
            margin-right: 1rem;
        }

        .task-priority {
            padding: 0.2rem 0.6rem;
            border-radius: 10px;
            font-size: 0.7rem;
            font-weight: 600;
            text-transform: uppercase;
        }

        .priority-high {
            background: rgba(255, 107, 107, 0.2);
            color: #ff6b6b;
            border: 1px solid rgba(255, 107, 107, 0.3);
        }

        .priority-medium {
            background: rgba(255, 193, 7, 0.2);
            color: #ffc107;
            border: 1px solid rgba(255, 193, 7, 0.3);
        }

        .priority-low {
            background: rgba(40, 199, 111, 0.2);
            color: #28c76f;
            border: 1px solid rgba(40, 199, 111, 0.3);
        }

        .task-meta {
            display: flex;
            justify-content: between;
            align-items: center;
            font-size: 0.8rem;
            color: rgba(255, 255, 255, 0.6);
            margin-top: 0.5rem;
        }

        .task-actions {
            display: flex;
            gap: 0.5rem;
        }

        .btn-task-action {
            background: none;
            border: none;
            color: rgba(255, 255, 255, 0.6);
            cursor: pointer;
            padding: 0.3rem;
            border-radius: 5px;
            transition: all 0.3s ease;
        }

        .btn-task-action:hover {
            color: #72AEC8;
            background: rgba(114, 174, 200, 0.1);
        }

        .btn-complete {
            color: #28c76f;
        }

        .btn-complete:hover {
            background: rgba(40, 199, 111, 0.1);
        }

        .btn-delete {
            color: #ff6b6b;
        }

        .btn-delete:hover {
            background: rgba(255, 107, 107, 0.1);
        }

        .empty-state {
            text-align: center;
            color: rgba(255, 255, 255, 0.6);
            padding: 2rem;
            font-style: italic;
        }

        .loading {
            text-align: center;
            color: #72AEC8;
            padding: 2rem;
        }

        .error-message {
            background: rgba(255, 107, 107, 0.1);
            border: 1px solid rgba(255, 107, 107, 0.3);
            color: #ff6b6b;
            padding: 1rem;
            border-radius: 10px;
            margin-bottom: 1rem;
        }

        .success-message {
            background: rgba(40, 199, 111, 0.1);
            border: 1px solid rgba(40, 199, 111, 0.3);
            color: #28c76f;
            padding: 1rem;
            border-radius: 10px;
            margin-bottom: 1rem;
        }

        /* Team member colors */
        .alex { background: linear-gradient(135deg, #667eea, #764ba2); }
        .sarah { background: linear-gradient(135deg, #f093fb, #f5576c); }
        .mike { background: linear-gradient(135deg, #4facfe, #00f2fe); }
        .emma { background: linear-gradient(135deg, #43e97b, #38f9d7); }
        .david { background: linear-gradient(135deg, #fa709a, #fee140); }
        .lisa { background: linear-gradient(135deg, #a8edea, #fed6e3); }

        @media (max-width: 768px) {
            .add-task-form {
                flex-direction: column;
            }
            
            .form-group {
                min-width: auto;
            }
            
            .team-grid {
                grid-template-columns: 1fr;
            }
        }
    </style>
</head>
<body>
    <div class="team-container">
        <div class="team-header">
            <h1><i class="fas fa-users"></i> Team Tasks</h1>
            <p>Collaborate and manage team assignments efficiently</p>
        </div>

        <div class="team-stats">
            <div class="stat-card">
                <h3 id="totalTasks">0</h3>
                <p>Total Tasks</p>
            </div>
            <div class="stat-card">
                <h3 id="activeTasks">0</h3>
                <p>Active Tasks</p>
            </div>
            <div class="stat-card">
                <h3 id="completedTasks">0</h3>
                <p>Completed</p>
            </div>
            <div class="stat-card">
                <h3 id="highPriorityTasks">0</h3>
                <p>High Priority</p>
            </div>
        </div>

        <div class="add-task-section">
            <form class="add-task-form" id="addTaskForm">
                <div class="form-group">
                    <label for="taskText">Task Description</label>
                    <input type="text" id="taskText" placeholder="Enter task description..." required>
                </div>
                <div class="form-group">
                    <label for="assignee">Assign To</label>
                    <select id="assignee" required>
                        <option value="">Select team member</option>
                        <option value="Alex">Alex Johnson</option>
                        <option value="Sarah">Sarah Smith</option>
                        <option value="Mike">Mike Wilson</option>
                        <option value="Emma">Emma Davis</option>
                        <option value="David">David Brown</option>
                        <option value="Lisa">Lisa Garcia</option>
                    </select>
                </div>
                <div class="form-group">
                    <label for="priority">Priority</label>
                    <select id="priority" required>
                        <option value="low">Low</option>
                        <option value="medium" selected>Medium</option>
                        <option value="high">High</option>
                    </select>
                </div>
                <button type="submit" class="btn-add-task">
                    <i class="fas fa-plus"></i> Add Task
                </button>
            </form>
        </div>

        <div id="messageContainer"></div>

        <div class="team-grid" id="teamGrid">
            <div class="loading">
                <i class="fas fa-spinner fa-spin"></i> Loading team tasks...
            </div>
        </div>
    </div>

    <script>
        // Team member data
        const teamMembers = [
            { name: 'Alex', fullName: 'Alex Johnson', role: 'Frontend Developer', color: 'alex' },
            { name: 'Sarah', fullName: 'Sarah Smith', role: 'Backend Developer', color: 'sarah' },
            { name: 'Mike', fullName: 'Mike Wilson', role: 'DevOps Engineer', color: 'mike' },
            { name: 'Emma', fullName: 'Emma Davis', role: 'UI/UX Designer', color: 'emma' },
            { name: 'David', fullName: 'David Brown', role: 'Project Manager', color: 'david' },
            { name: 'Lisa', fullName: 'Lisa Garcia', role: 'QA Engineer', color: 'lisa' }
        ];

        let tasks = [];

        // Initialize the page
        document.addEventListener('DOMContentLoaded', function() {
            loadTasks();
            setupEventListeners();
        });

        function setupEventListeners() {
            const addTaskForm = document.getElementById('addTaskForm');
            addTaskForm.addEventListener('submit', handleAddTask);
        }

        // Load tasks from API
        async function loadTasks() {
            try {
                const response = await fetch('api/team-tasks/get.php');
                const data = await response.json();
                
                if (data.success) {
                    tasks = data.data || [];
                    renderTeamGrid();
                    updateStats();
                } else {
                    showMessage('Error: ' + data.message, 'error');
                }
            } catch (error) {
                console.error('Error loading tasks:', error);
                showMessage('Failed to load tasks. Please try again.', 'error');
            }
        }

        // Add new task
        async function handleAddTask(e) {
            e.preventDefault();
            
            const taskText = document.getElementById('taskText').value.trim();
            const assignee = document.getElementById('assignee').value;
            const priority = document.getElementById('priority').value;
            
            if (!taskText || !assignee || !priority) {
                showMessage('Please fill in all fields', 'error');
                return;
            }
            
            try {
                const response = await fetch('api/team-tasks/create.php', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                    },
                    body: JSON.stringify({
                        text: taskText,
                        assignee: assignee,
                        priority: priority
                    })
                });
                
                const data = await response.json();
                
                if (data.success) {
                    showMessage('Task added successfully!', 'success');
                    document.getElementById('addTaskForm').reset();
                    loadTasks(); // Reload tasks
                } else {
                    showMessage('Error: ' + data.message, 'error');
                }
            } catch (error) {
                console.error('Error adding task:', error);
                showMessage('Failed to add task. Please try again.', 'error');
            }
        }

        // Update task status
        async function updateTaskStatus(taskId, completed) {
            try {
                const response = await fetch('api/team-tasks/update.php', {
                    method: 'PUT',
                    headers: {
                        'Content-Type': 'application/json',
                    },
                    body: JSON.stringify({
                        id: taskId,
                        completed: completed
                    })
                });
                
                const data = await response.json();
                
                if (data.success) {
                    showMessage(completed ? 'Task completed!' : 'Task reopened!', 'success');
                    loadTasks(); // Reload tasks
                } else {
                    showMessage('Error: ' + data.message, 'error');
                }
            } catch (error) {
                console.error('Error updating task:', error);
                showMessage('Failed to update task. Please try again.', 'error');
            }
        }

        // Delete task
        async function deleteTask(taskId) {
            if (!confirm('Are you sure you want to delete this task?')) {
                return;
            }
            
            try {
                const response = await fetch(`api/team-tasks/delete.php?id=${taskId}`, {
                    method: 'DELETE'
                });
                
                const data = await response.json();
                
                if (data.success) {
                    showMessage('Task deleted successfully!', 'success');
                    loadTasks(); // Reload tasks
                } else {
                    showMessage('Error: ' + data.message, 'error');
                }
            } catch (error) {
                console.error('Error deleting task:', error);
                showMessage('Failed to delete task. Please try again.', 'error');
            }
        }

        // Render team grid
        function renderTeamGrid() {
            const teamGrid = document.getElementById('teamGrid');
            
            if (tasks.length === 0) {
                teamGrid.innerHTML = `
                    <div class="empty-state">
                        <i class="fas fa-tasks" style="font-size: 3rem; margin-bottom: 1rem; opacity: 0.5;"></i>
                        <p>No team tasks yet. Add your first task above!</p>
                    </div>
                `;
                return;
            }
            
            const memberCards = teamMembers.map(member => {
                const memberTasks = tasks.filter(task => task.assignee === member.name);
                const activeTasks = memberTasks.filter(task => !task.completed);
                
                return `
                    <div class="team-member-card">
                        <div class="member-header">
                            <div class="member-avatar ${member.color}">
                                ${member.name.charAt(0)}
                            </div>
                            <div class="member-info">
                                <h3>${member.fullName}</h3>
                                <p>${member.role}</p>
                            </div>
                            <div class="task-count">${activeTasks.length} active</div>
                        </div>
                        <div class="tasks-list">
                            ${memberTasks.length === 0 ? 
                                '<div class="empty-state">No tasks assigned</div>' :
                                memberTasks.map(task => renderTaskItem(task)).join('')
                            }
                        </div>
                    </div>
                `;
            }).join('');
            
            teamGrid.innerHTML = memberCards;
        }

        // Render individual task item
        function renderTaskItem(task) {
            const createdDate = new Date(task.created_at).toLocaleDateString();
            const isCompleted = task.completed;
            
            return `
                <div class="task-item ${isCompleted ? 'completed' : ''}">
                    <div class="task-header">
                        <div class="task-text">${task.text}</div>
                        <div class="task-priority priority-${task.priority}">${task.priority}</div>
                    </div>
                    <div class="task-meta">
                        <span>Created: ${createdDate}</span>
                        <div class="task-actions">
                            <button class="btn-task-action btn-complete" 
                                    onclick="updateTaskStatus(${task.id}, ${!isCompleted})"
                                    title="${isCompleted ? 'Mark as incomplete' : 'Mark as complete'}">
                                <i class="fas fa-${isCompleted ? 'undo' : 'check'}"></i>
                            </button>
                            <button class="btn-task-action btn-delete" 
                                    onclick="deleteTask(${task.id})"
                                    title="Delete task">
                                <i class="fas fa-trash"></i>
                            </button>
                        </div>
                    </div>
                </div>
            `;
        }

        // Update statistics
        function updateStats() {
            const totalTasks = tasks.length;
            const activeTasks = tasks.filter(task => !task.completed).length;
            const completedTasks = tasks.filter(task => task.completed).length;
            const highPriorityTasks = tasks.filter(task => task.priority === 'high' && !task.completed).length;
            
            document.getElementById('totalTasks').textContent = totalTasks;
            document.getElementById('activeTasks').textContent = activeTasks;
            document.getElementById('completedTasks').textContent = completedTasks;
            document.getElementById('highPriorityTasks').textContent = highPriorityTasks;
        }

        // Show message to user
        function showMessage(message, type) {
            const messageContainer = document.getElementById('messageContainer');
            const messageDiv = document.createElement('div');
            messageDiv.className = `${type}-message`;
            messageDiv.innerHTML = `
                <i class="fas fa-${type === 'success' ? 'check-circle' : 'exclamation-circle'}"></i>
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