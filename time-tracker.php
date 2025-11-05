<?php
/**
 * Time Tracker - Frontend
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
    <title>Time Tracker - Task Manager Hub</title>
    <link rel="stylesheet" href="styles.css">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Jost:wght@300;400;500;600;700&family=Lato:wght@300;400;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        .time-tracker-container {
            max-width: 1400px;
            margin: 0 auto;
            padding: 2rem;
        }

        .tracker-header {
            text-align: center;
            margin-bottom: 3rem;
        }

        .tracker-header h1 {
            color: #72AEC8;
            font-size: 2.5rem;
            font-weight: 600;
            margin-bottom: 0.5rem;
        }

        .tracker-header p {
            color: rgba(255, 255, 255, 0.8);
            font-size: 1.1rem;
        }

        .tracker-interface {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 2rem;
            margin-bottom: 2rem;
        }

        .timer-section {
            background: rgba(255, 255, 255, 0.1);
            backdrop-filter: blur(10px);
            border: 1px solid rgba(255, 255, 255, 0.2);
            border-radius: 20px;
            padding: 2rem;
            text-align: center;
        }

        .timer-display {
            font-size: 4rem;
            font-weight: 700;
            color: #72AEC8;
            margin: 2rem 0;
            font-family: 'Courier New', monospace;
            text-shadow: 0 0 20px rgba(114, 174, 200, 0.3);
        }

        .timer-controls {
            display: flex;
            gap: 1rem;
            justify-content: center;
            margin-bottom: 2rem;
        }

        .timer-btn {
            background: linear-gradient(135deg, #72AEC8, #5A9BD4);
            color: white;
            border: none;
            padding: 1rem 2rem;
            border-radius: 15px;
            cursor: pointer;
            font-weight: 600;
            font-size: 1.1rem;
            transition: all 0.3s ease;
            display: flex;
            align-items: center;
            gap: 0.5rem;
            min-width: 120px;
            justify-content: center;
        }

        .timer-btn:hover:not(:disabled) {
            transform: translateY(-3px);
            box-shadow: 0 10px 25px rgba(114, 174, 200, 0.4);
        }

        .timer-btn:disabled {
            opacity: 0.5;
            cursor: not-allowed;
        }

        .timer-btn.stop {
            background: linear-gradient(135deg, #ff6b6b, #ee5a52);
        }

        .timer-btn.pause {
            background: linear-gradient(135deg, #ffc107, #fd7e14);
        }

        .current-activity {
            background: rgba(255, 255, 255, 0.05);
            border: 1px solid rgba(255, 255, 255, 0.1);
            border-radius: 15px;
            padding: 1.5rem;
            margin-top: 1rem;
        }

        .current-activity h3 {
            color: white;
            margin-bottom: 1rem;
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }

        .activity-form-section {
            background: rgba(255, 255, 255, 0.1);
            backdrop-filter: blur(10px);
            border: 1px solid rgba(255, 255, 255, 0.2);
            border-radius: 20px;
            padding: 2rem;
        }

        .activity-form-section h2 {
            color: #72AEC8;
            font-size: 1.3rem;
            margin-bottom: 1.5rem;
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }

        .form-row {
            display: flex;
            gap: 1rem;
            margin-bottom: 1rem;
        }

        .form-group {
            flex: 1;
            margin-bottom: 1rem;
        }

        .form-group.half {
            flex: 0.5;
        }

        .form-group label {
            display: block;
            color: rgba(255, 255, 255, 0.8);
            margin-bottom: 0.5rem;
            font-weight: 500;
        }

        .form-group input, .form-group select, .form-group textarea {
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
            height: 80px;
        }

        .form-group input::placeholder, .form-group textarea::placeholder {
            color: rgba(255, 255, 255, 0.5);
        }

        .form-actions {
            display: flex;
            gap: 1rem;
            justify-content: flex-end;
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

        .btn-secondary {
            background: rgba(255, 255, 255, 0.1);
            color: rgba(255, 255, 255, 0.8);
            border: 1px solid rgba(255, 255, 255, 0.2);
            padding: 0.8rem 1.5rem;
            border-radius: 10px;
            cursor: pointer;
            font-weight: 500;
            transition: all 0.3s ease;
        }

        .btn-secondary:hover {
            background: rgba(255, 255, 255, 0.2);
        }

        .activities-section {
            background: rgba(255, 255, 255, 0.1);
            backdrop-filter: blur(10px);
            border: 1px solid rgba(255, 255, 255, 0.2);
            border-radius: 20px;
            padding: 2rem;
            grid-column: 1 / -1;
        }

        .activities-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 1.5rem;
            flex-wrap: wrap;
            gap: 1rem;
        }

        .activities-header h2 {
            color: #72AEC8;
            font-size: 1.3rem;
            margin: 0;
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }

        .activities-controls {
            display: flex;
            gap: 1rem;
            align-items: center;
            flex-wrap: wrap;
        }

        .date-picker {
            display: flex;
            gap: 0.5rem;
            align-items: center;
        }

        .date-picker input {
            padding: 0.5rem;
            border: 1px solid rgba(255, 255, 255, 0.2);
            border-radius: 8px;
            background: rgba(255, 255, 255, 0.1);
            color: white;
            font-size: 0.9rem;
        }

        .category-filter select {
            padding: 0.5rem;
            border: 1px solid rgba(255, 255, 255, 0.2);
            border-radius: 8px;
            background: rgba(255, 255, 255, 0.1);
            color: white;
            font-size: 0.9rem;
        }

        .activities-list {
            max-height: 500px;
            overflow-y: auto;
        }

        .activity-card {
            background: rgba(255, 255, 255, 0.05);
            border: 1px solid rgba(255, 255, 255, 0.1);
            border-radius: 15px;
            padding: 1.5rem;
            margin-bottom: 1rem;
            transition: all 0.3s ease;
        }

        .activity-card:hover {
            background: rgba(255, 255, 255, 0.1);
            transform: translateY(-2px);
        }

        .activity-header {
            display: flex;
            justify-content: space-between;
            align-items: start;
            margin-bottom: 1rem;
        }

        .activity-title {
            color: white;
            font-size: 1.1rem;
            font-weight: 600;
            margin: 0;
            flex: 1;
        }

        .activity-category {
            padding: 0.3rem 0.8rem;
            border-radius: 12px;
            font-size: 0.8rem;
            font-weight: 500;
            text-transform: capitalize;
        }

        .category-meeting { background: rgba(52, 152, 219, 0.2); color: #3498db; }
        .category-coding { background: rgba(46, 204, 113, 0.2); color: #2ecc71; }
        .category-review { background: rgba(155, 89, 182, 0.2); color: #9b59b6; }
        .category-documentation { background: rgba(241, 196, 15, 0.2); color: #f1c40f; }
        .category-planning { background: rgba(230, 126, 34, 0.2); color: #e67e22; }
        .category-learning { background: rgba(26, 188, 156, 0.2); color: #1abc9c; }
        .category-break { background: rgba(231, 76, 60, 0.2); color: #e74c3c; }
        .category-other { background: rgba(149, 165, 166, 0.2); color: #95a5a6; }

        .activity-time {
            display: flex;
            gap: 1rem;
            align-items: center;
            color: rgba(255, 255, 255, 0.8);
            font-size: 0.9rem;
            margin-bottom: 0.5rem;
        }

        .activity-duration {
            color: #72AEC8;
            font-weight: 600;
            font-size: 1.1rem;
        }

        .activity-description {
            color: rgba(255, 255, 255, 0.7);
            font-size: 0.9rem;
            margin-bottom: 1rem;
            line-height: 1.4;
        }

        .activity-actions {
            display: flex;
            gap: 0.5rem;
            justify-content: flex-end;
        }

        .btn-activity-action {
            background: none;
            border: none;
            color: rgba(255, 255, 255, 0.6);
            cursor: pointer;
            padding: 0.3rem;
            border-radius: 5px;
            transition: all 0.3s ease;
        }

        .btn-activity-action:hover {
            color: #72AEC8;
            background: rgba(114, 174, 200, 0.1);
        }

        .btn-delete:hover {
            color: #ff6b6b;
            background: rgba(255, 107, 107, 0.1);
        }

        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 1rem;
            margin-bottom: 2rem;
        }

        .stat-card {
            background: rgba(255, 255, 255, 0.1);
            backdrop-filter: blur(10px);
            border: 1px solid rgba(255, 255, 255, 0.2);
            border-radius: 15px;
            padding: 1.5rem;
            text-align: center;
        }

        .stat-value {
            color: #72AEC8;
            font-size: 2rem;
            font-weight: 700;
            margin-bottom: 0.5rem;
        }

        .stat-label {
            color: rgba(255, 255, 255, 0.8);
            font-size: 0.9rem;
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

        .loading {
            text-align: center;
            color: #72AEC8;
            padding: 2rem;
        }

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

        .timer-status {
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 0.5rem;
            margin-bottom: 1rem;
            font-size: 1.1rem;
        }

        .status-indicator {
            width: 12px;
            height: 12px;
            border-radius: 50%;
            animation: pulse 2s infinite;
        }

        .status-running { background: #28c76f; }
        .status-paused { background: #ffc107; }
        .status-stopped { background: #6c757d; }

        @keyframes pulse {
            0% { opacity: 1; }
            50% { opacity: 0.5; }
            100% { opacity: 1; }
        }

        /* Responsive Design */
        @media (max-width: 1024px) {
            .tracker-interface {
                grid-template-columns: 1fr;
            }
        }

        @media (max-width: 768px) {
            .time-tracker-container {
                padding: 1rem;
            }
            
            .timer-display {
                font-size: 2.5rem;
            }
            
            .timer-controls {
                flex-direction: column;
            }
            
            .form-row {
                flex-direction: column;
            }
            
            .activities-controls {
                flex-direction: column;
                align-items: stretch;
            }
            
            .activity-header {
                flex-direction: column;
                gap: 1rem;
            }
            
            .activity-time {
                flex-direction: column;
                gap: 0.5rem;
            }
        }
    </style>
</head>
<body>
    <div class="time-tracker-container">
        <div class="tracker-header">
            <h1><i class="fas fa-stopwatch"></i> Time Tracker</h1>
            <p>Track your time, analyze productivity, and optimize your workflow</p>
        </div>

        <div id="messageContainer"></div>

        <!-- Statistics Overview -->
        <div class="stats-grid" id="statsGrid">
            <div class="stat-card">
                <div class="stat-value" id="todayTotal">0h 0m</div>
                <div class="stat-label">Today's Total</div>
            </div>
            <div class="stat-card">
                <div class="stat-value" id="todayActivities">0</div>
                <div class="stat-label">Activities Today</div>
            </div>
            <div class="stat-card">
                <div class="stat-value" id="averageSession">0m</div>
                <div class="stat-label">Average Session</div>
            </div>
            <div class="stat-card">
                <div class="stat-value" id="mostProductiveCategory">-</div>
                <div class="stat-label">Top Category</div>
            </div>
        </div>

        <div class="tracker-interface">
            <!-- Timer Section -->
            <div class="timer-section">
                <h2><i class="fas fa-clock"></i> Active Timer</h2>
                
                <div class="timer-status">
                    <span class="status-indicator status-stopped" id="statusIndicator"></span>
                    <span id="timerStatus">Stopped</span>
                </div>
                
                <div class="timer-display" id="timerDisplay">00:00:00</div>
                
                <div class="timer-controls">
                    <button class="timer-btn" id="startBtn">
                        <i class="fas fa-play"></i> Start
                    </button>
                    <button class="timer-btn pause" id="pauseBtn" disabled>
                        <i class="fas fa-pause"></i> Pause
                    </button>
                    <button class="timer-btn stop" id="stopBtn" disabled>
                        <i class="fas fa-stop"></i> Stop
                    </button>
                </div>
                
                <div class="current-activity" id="currentActivity" style="display: none;">
                    <h3><i class="fas fa-play-circle"></i> Current Activity</h3>
                    <div id="currentActivityDetails"></div>
                </div>
            </div>

            <!-- Activity Form Section -->
            <div class="activity-form-section">
                <h2><i class="fas fa-plus-circle"></i> <span id="formTitle">Log Activity</span></h2>
                
                <form id="activityForm">
                    <div class="form-group">
                        <label for="activityName">Activity Name</label>
                        <input type="text" id="activityName" placeholder="What are you working on?" required maxlength="200">
                    </div>
                    
                    <div class="form-row">
                        <div class="form-group">
                            <label for="activityDate">Date</label>
                            <input type="date" id="activityDate" required>
                        </div>
                        <div class="form-group">
                            <label for="activityCategory">Category</label>
                            <select id="activityCategory" required>
                                <option value="">Select category</option>
                                <option value="meeting">Meeting</option>
                                <option value="coding">Coding</option>
                                <option value="review">Review</option>
                                <option value="documentation">Documentation</option>
                                <option value="planning">Planning</option>
                                <option value="learning">Learning</option>
                                <option value="break">Break</option>
                                <option value="other">Other</option>
                            </select>
                        </div>
                    </div>
                    
                    <div class="form-row">
                        <div class="form-group half">
                            <label for="startTime">Start Time</label>
                            <input type="time" id="startTime" required>
                        </div>
                        <div class="form-group half">
                            <label for="endTime">End Time</label>
                            <input type="time" id="endTime" required>
                        </div>
                    </div>
                    
                    <div class="form-group">
                        <label for="activityDescription">Description (Optional)</label>
                        <textarea id="activityDescription" placeholder="Additional details about this activity..." maxlength="1000"></textarea>
                    </div>
                    
                    <div class="form-actions">
                        <button type="button" id="clearFormBtn" class="btn-secondary">
                            <i class="fas fa-times"></i> Clear
                        </button>
                        <button type="submit" id="saveActivityBtn" class="btn-primary">
                            <i class="fas fa-save"></i> Save Activity
                        </button>
                    </div>
                </form>
            </div>
        </div>

        <!-- Activities List -->
        <div class="activities-section">
            <div class="activities-header">
                <h2><i class="fas fa-list"></i> Recent Activities</h2>
                <div class="activities-controls">
                    <div class="date-picker">
                        <label for="filterDate">Date:</label>
                        <input type="date" id="filterDate">
                    </div>
                    <div class="category-filter">
                        <select id="categoryFilter">
                            <option value="">All Categories</option>
                            <option value="meeting">Meeting</option>
                            <option value="coding">Coding</option>
                            <option value="review">Review</option>
                            <option value="documentation">Documentation</option>
                            <option value="planning">Planning</option>
                            <option value="learning">Learning</option>
                            <option value="break">Break</option>
                            <option value="other">Other</option>
                        </select>
                    </div>
                    <button class="btn-primary" onclick="generateReport()">
                        <i class="fas fa-chart-bar"></i> Reports
                    </button>
                </div>
            </div>
            
            <div id="activitiesList" class="activities-list">
                <div class="loading">
                    <i class="fas fa-spinner fa-spin"></i> Loading activities...
                </div>
            </div>
        </div>
    </div>

    <script>
        // Global variables
        let activities = [];
        let currentTimer = null;
        let timerStartTime = null;
        let timerPausedTime = 0;
        let timerInterval = null;
        let editingActivityId = null;

        // Initialize the application
        document.addEventListener('DOMContentLoaded', function() {
            setupEventListeners();
            initializeDates();
            loadActivities();
            loadTodayStats();
        });

        function setupEventListeners() {
            // Form events
            document.getElementById('activityForm').addEventListener('submit', handleActivitySubmit);
            document.getElementById('clearFormBtn').addEventListener('click', clearActivityForm);
            
            // Timer events
            document.getElementById('startBtn').addEventListener('click', startTimer);
            document.getElementById('pauseBtn').addEventListener('click', pauseTimer);
            document.getElementById('stopBtn').addEventListener('click', stopTimer);
            
            // Filter events
            document.getElementById('filterDate').addEventListener('change', loadActivities);
            document.getElementById('categoryFilter').addEventListener('change', loadActivities);
        }

        function initializeDates() {
            const today = new Date().toISOString().split('T')[0];
            document.getElementById('activityDate').value = today;
            document.getElementById('filterDate').value = today;
        }

        // Timer functionality
        function startTimer() {
            const activityName = document.getElementById('activityName').value.trim();
            const category = document.getElementById('activityCategory').value;
            
            if (!activityName || !category) {
                showMessage('Please enter activity name and category before starting timer', 'error');
                return;
            }
            
            timerStartTime = Date.now() - timerPausedTime;
            timerInterval = setInterval(updateTimerDisplay, 1000);
            
            // Update UI
            document.getElementById('startBtn').disabled = true;
            document.getElementById('pauseBtn').disabled = false;
            document.getElementById('stopBtn').disabled = false;
            document.getElementById('timerStatus').textContent = 'Running';
            document.getElementById('statusIndicator').className = 'status-indicator status-running';
            
            // Show current activity
            const currentActivity = document.getElementById('currentActivity');
            const currentActivityDetails = document.getElementById('currentActivityDetails');
            currentActivityDetails.innerHTML = `
                <strong>${activityName}</strong><br>
                <span class="activity-category category-${category}">${category}</span>
            `;
            currentActivity.style.display = 'block';
            
            showMessage('Timer started!', 'success');
        }

        function pauseTimer() {
            if (timerInterval) {
                clearInterval(timerInterval);
                timerInterval = null;
                timerPausedTime = Date.now() - timerStartTime;
                
                // Update UI
                document.getElementById('startBtn').disabled = false;
                document.getElementById('pauseBtn').disabled = true;
                document.getElementById('timerStatus').textContent = 'Paused';
                document.getElementById('statusIndicator').className = 'status-indicator status-paused';
                
                showMessage('Timer paused', 'success');
            }
        }

        function stopTimer() {
            if (timerInterval) {
                clearInterval(timerInterval);
            }
            
            // Calculate duration
            const endTime = Date.now();
            const totalDuration = endTime - timerStartTime;
            const minutes = Math.floor(totalDuration / 60000);
            
            if (minutes > 0) {
                // Auto-fill form with timer data
                const startDate = new Date(timerStartTime);
                const endDate = new Date(endTime);
                
                document.getElementById('startTime').value = formatTimeForInput(startDate);
                document.getElementById('endTime').value = formatTimeForInput(endDate);
                
                showMessage(`Timer stopped! Duration: ${minutes} minutes. Ready to save activity.`, 'success');
            }
            
            // Reset timer
            resetTimer();
        }

        function resetTimer() {
            if (timerInterval) {
                clearInterval(timerInterval);
                timerInterval = null;
            }
            
            timerStartTime = null;
            timerPausedTime = 0;
            
            // Update UI
            document.getElementById('timerDisplay').textContent = '00:00:00';
            document.getElementById('startBtn').disabled = false;
            document.getElementById('pauseBtn').disabled = true;
            document.getElementById('stopBtn').disabled = true;
            document.getElementById('timerStatus').textContent = 'Stopped';
            document.getElementById('statusIndicator').className = 'status-indicator status-stopped';
            document.getElementById('currentActivity').style.display = 'none';
        }

        function updateTimerDisplay() {
            if (timerStartTime) {
                const elapsed = Date.now() - timerStartTime;
                const hours = Math.floor(elapsed / 3600000);
                const minutes = Math.floor((elapsed % 3600000) / 60000);
                const seconds = Math.floor((elapsed % 60000) / 1000);
                
                document.getElementById('timerDisplay').textContent = 
                    `${hours.toString().padStart(2, '0')}:${minutes.toString().padStart(2, '0')}:${seconds.toString().padStart(2, '0')}`;
            }
        }

        function formatTimeForInput(date) {
            return date.toTimeString().slice(0, 5);
        }

        // Activity management
        async function handleActivitySubmit(e) {
            e.preventDefault();
            
            const formData = {
                name: document.getElementById('activityName').value.trim(),
                activity_date: document.getElementById('activityDate').value,
                category: document.getElementById('activityCategory').value,
                start_time: document.getElementById('startTime').value,
                end_time: document.getElementById('endTime').value,
                description: document.getElementById('activityDescription').value.trim()
            };
            
            if (!formData.name || !formData.activity_date || !formData.category || 
                !formData.start_time || !formData.end_time) {
                showMessage('Please fill in all required fields', 'error');
                return;
            }
            
            try {
                const method = editingActivityId ? 'PUT' : 'POST';
                const endpoint = editingActivityId ? 'api/time-tracker/update.php' : 'api/time-tracker/create.php';
                
                if (editingActivityId) {
                    formData.id = editingActivityId;
                }
                
                const response = await fetch(endpoint, {
                    method: method,
                    headers: {
                        'Content-Type': 'application/json',
                    },
                    body: JSON.stringify(formData)
                });
                
                const data = await response.json();
                
                if (data.success) {
                    showMessage(editingActivityId ? 'Activity updated successfully!' : 'Activity saved successfully!', 'success');
                    clearActivityForm();
                    resetTimer();
                    loadActivities();
                    loadTodayStats();
                } else {
                    showMessage('Error: ' + data.message, 'error');
                }
            } catch (error) {
                console.error('Error saving activity:', error);
                showMessage('Failed to save activity. Please try again.', 'error');
            }
        }

        async function loadActivities() {
            try {
                const date = document.getElementById('filterDate').value;
                const category = document.getElementById('categoryFilter').value;
                
                const params = new URLSearchParams({
                    date: date,
                    ...(category && { category: category })
                });
                
                const response = await fetch(`api/time-tracker/get.php?${params}`);
                const data = await response.json();
                
                if (data.success) {
                    activities = data.data || [];
                    renderActivities();
                } else {
                    showMessage('Error: ' + data.message, 'error');
                }
            } catch (error) {
                console.error('Error loading activities:', error);
                showMessage('Failed to load activities. Please try again.', 'error');
            }
        }

        async function loadTodayStats() {
            try {
                const today = new Date().toISOString().split('T')[0];
                const response = await fetch(`api/time-tracker/get.php?date=${today}`);
                const data = await response.json();
                
                if (data.success && data.statistics) {
                    const stats = data.statistics;
                    document.getElementById('todayTotal').textContent = stats.total_formatted || '0h 0m';
                    document.getElementById('todayActivities').textContent = stats.total_activities || '0';
                    document.getElementById('averageSession').textContent = stats.average_formatted || '0m';
                    
                    // Find most productive category
                    const topCategory = stats.by_category && stats.by_category.length > 0 
                        ? stats.by_category[0].category 
                        : '-';
                    document.getElementById('mostProductiveCategory').textContent = topCategory;
                }
            } catch (error) {
                console.error('Error loading today stats:', error);
            }
        }

        async function deleteActivity(activityId) {
            const activity = activities.find(a => a.id === activityId);
            if (!activity) return;
            
            if (!confirm(`Are you sure you want to delete "${activity.name}"?`)) {
                return;
            }
            
            try {
                const response = await fetch(`api/time-tracker/delete.php?id=${activityId}`, {
                    method: 'DELETE'
                });
                
                const data = await response.json();
                
                if (data.success) {
                    showMessage('Activity deleted successfully!', 'success');
                    loadActivities();
                    loadTodayStats();
                } else {
                    showMessage('Error: ' + data.message, 'error');
                }
            } catch (error) {
                console.error('Error deleting activity:', error);
                showMessage('Failed to delete activity. Please try again.', 'error');
            }
        }

        function editActivity(activityId) {
            const activity = activities.find(a => a.id === activityId);
            if (!activity) return;
            
            document.getElementById('activityName').value = activity.name;
            document.getElementById('activityDate').value = activity.activity_date;
            document.getElementById('activityCategory').value = activity.category;
            document.getElementById('startTime').value = activity.start_time;
            document.getElementById('endTime').value = activity.end_time;
            document.getElementById('activityDescription').value = activity.description || '';
            
            editingActivityId = activityId;
            document.getElementById('formTitle').textContent = 'Edit Activity';
            document.getElementById('saveActivityBtn').innerHTML = '<i class="fas fa-save"></i> Update Activity';
            
            document.querySelector('.activity-form-section').scrollIntoView({ behavior: 'smooth' });
        }

        function clearActivityForm() {
            document.getElementById('activityForm').reset();
            initializeDates();
            editingActivityId = null;
            document.getElementById('formTitle').textContent = 'Log Activity';
            document.getElementById('saveActivityBtn').innerHTML = '<i class="fas fa-save"></i> Save Activity';
        }

        function renderActivities() {
            const activitiesList = document.getElementById('activitiesList');
            
            if (activities.length === 0) {
                activitiesList.innerHTML = `
                    <div class="empty-state">
                        <i class="fas fa-clock"></i>
                        <h3>No Activities Found</h3>
                        <p>Start tracking your time or adjust your filters.</p>
                    </div>
                `;
                return;
            }
            
            const activitiesHTML = activities.map(activity => `
                <div class="activity-card">
                    <div class="activity-header">
                        <h4 class="activity-title">${escapeHtml(activity.name)}</h4>
                        <div class="activity-category category-${activity.category}">${activity.category}</div>
                    </div>
                    <div class="activity-time">
                        <span><i class="fas fa-clock"></i> ${activity.start_time} - ${activity.end_time}</span>
                        <span class="activity-duration">${activity.duration_formatted}</span>
                    </div>
                    ${activity.description ? `<div class="activity-description">${escapeHtml(activity.description)}</div>` : ''}
                    <div class="activity-actions">
                        <button class="btn-activity-action" onclick="editActivity(${activity.id})" title="Edit">
                            <i class="fas fa-edit"></i>
                        </button>
                        <button class="btn-activity-action btn-delete" onclick="deleteActivity(${activity.id})" title="Delete">
                            <i class="fas fa-trash"></i>
                        </button>
                    </div>
                </div>
            `).join('');
            
            activitiesList.innerHTML = activitiesHTML;
        }

        function generateReport() {
            // This could open a modal with various report options
            window.open('api/time-tracker/reports.php?type=daily&start_date=' + 
                       document.getElementById('filterDate').value + '&end_date=' + 
                       document.getElementById('filterDate').value, '_blank');
        }

        // Utility functions
        function escapeHtml(text) {
            const div = document.createElement('div');
            div.textContent = text;
            return div.innerHTML;
        }

        function showMessage(message, type) {
            const messageContainer = document.getElementById('messageContainer');
            const messageDiv = document.createElement('div');
            messageDiv.className = `message message-${type}`;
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