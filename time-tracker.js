// Time Tracker JavaScript
// Handles daily activity tracking with monthly reports

let activities = [];
let editingActivityId = null;

// Activity categories
const activityCategories = [
    'Meeting',
    'Coding',
    'Review',
    'Documentation',
    'Planning',
    'Learning',
    'Break',
    'Other'
];

// Initialize time tracker on DOM load
document.addEventListener('DOMContentLoaded', function() {
    initializeTimeTracker();
    loadActivities();
    renderActivities();
});

// Initialize time tracker interface
function initializeTimeTracker() {
    const main = document.querySelector('.time-tracker-main');
    main.innerHTML = `
        <div class="time-tracker-interface">
            <div class="activity-form-section">
                <h2><i class="fas fa-clock"></i> Track Activity</h2>
                <form id="activityForm" class="activity-form">
                    <div class="form-group">
                        <input type="text" id="activityName" placeholder="Activity name..." required>
                    </div>
                    
                    <div class="form-row">
                        <div class="form-group">
                            <label for="activityDate">Date:</label>
                            <input type="date" id="activityDate" required>
                        </div>
                        
                        <div class="form-group">
                            <label for="activityCategory">Category:</label>
                            <select id="activityCategory" required>
                                ${activityCategories.map(category => 
                                    `<option value="${category.toLowerCase()}">${category}</option>`
                                ).join('')}
                            </select>
                        </div>
                    </div>
                    
                    <div class="form-row">
                        <div class="form-group">
                            <label for="startTime">Start Time:</label>
                            <input type="time" id="startTime" required>
                        </div>
                        
                        <div class="form-group">
                            <label for="endTime">End Time:</label>
                            <input type="time" id="endTime" required>
                        </div>
                        
                        <div class="form-group">
                            <label>Duration:</label>
                            <span id="durationDisplay">--:--</span>
                        </div>
                    </div>
                    
                    <div class="form-group">
                        <label for="activityDescription">Description (optional):</label>
                        <textarea id="activityDescription" placeholder="Additional notes..."></textarea>
                    </div>
                    
                    <div class="form-actions">
                        <button type="submit" id="activitySubmitBtn">
                            <i class="fas fa-plus"></i> Add Activity
                        </button>
                        <button type="button" id="activityClearBtn" class="clear-btn">
                            <i class="fas fa-times"></i> Clear
                        </button>
                    </div>
                </form>
            </div>
            
            <div class="activity-list-section">
                <div class="activity-header">
                    <h2><i class="fas fa-list"></i> Activities (<span id="activityCount">0</span>)</h2>
                    <div class="activity-actions">
                        <button id="exportActivities" class="action-btn">
                            <i class="fas fa-download"></i> Export
                        </button>
                        <button id="importActivities" class="action-btn">
                            <i class="fas fa-upload"></i> Import
                        </button>
                        <button id="showReports" class="action-btn">
                            <i class="fas fa-chart-bar"></i> Reports
                        </button>
                        <input type="file" id="importActivityFile" accept=".json" style="display: none;">
                    </div>
                </div>
                
                <div class="activity-filters">
                    <button class="filter-btn active" data-filter="all">All</button>
                    <button class="filter-btn" data-filter="today">Today</button>
                    <button class="filter-btn" data-filter="week">This Week</button>
                    <button class="filter-btn" data-filter="month">This Month</button>
                </div>
                
                <div id="activityList" class="activity-list">
                    <!-- Activity items will be rendered here -->
                </div>
            </div>
            
            <div id="reportsModal" class="modal" style="display: none;">
                <div class="modal-content">
                    <div class="modal-header">
                        <h3><i class="fas fa-chart-bar"></i> Time Reports</h3>
                        <button class="modal-close">&times;</button>
                    </div>
                    <div class="modal-body">
                        <div class="report-controls">
                            <select id="reportMonth">
                                <!-- Month options will be populated -->
                            </select>
                            <select id="reportYear">
                                <!-- Year options will be populated -->
                            </select>
                            <button id="generateReport" class="action-btn">Generate Report</button>
                        </div>
                        <div id="reportContent">
                            <canvas id="reportChart"></canvas>
                            <div id="reportSummary"></div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    `;
    
    // Set default date to today
    document.getElementById('activityDate').value = new Date().toISOString().split('T')[0];
    
    // Add event listeners
    document.getElementById('activityForm').addEventListener('submit', handleActivitySubmit);
    document.getElementById('activityClearBtn').addEventListener('click', clearActivityForm);
    document.getElementById('startTime').addEventListener('change', calculateDuration);
    document.getElementById('endTime').addEventListener('change', calculateDuration);
    document.getElementById('exportActivities').addEventListener('click', exportActivities);
    document.getElementById('importActivities').addEventListener('click', () => document.getElementById('importActivityFile').click());
    document.getElementById('importActivityFile').addEventListener('change', importActivities);
    document.getElementById('showReports').addEventListener('click', showReportsModal);
    document.querySelector('.modal-close').addEventListener('click', hideReportsModal);
    document.getElementById('generateReport').addEventListener('click', generateReport);
    
    // Filter buttons
    document.querySelectorAll('.filter-btn').forEach(btn => {
        btn.addEventListener('click', (e) => {
            document.querySelectorAll('.filter-btn').forEach(b => b.classList.remove('active'));
            e.target.classList.add('active');
            filterActivities(e.target.dataset.filter);
        });
    });
    
    // Modal click outside to close
    document.getElementById('reportsModal').addEventListener('click', (e) => {
        if (e.target.classList.contains('modal')) {
            hideReportsModal();
        }
    });
    
    populateReportControls();
}

// Calculate duration between start and end times
function calculateDuration() {
    const startTime = document.getElementById('startTime').value;
    const endTime = document.getElementById('endTime').value;
    
    if (startTime && endTime) {
        const start = new Date(`2000-01-01 ${startTime}`);
        const end = new Date(`2000-01-01 ${endTime}`);
        
        if (end > start) {
            const diff = end - start;
            const hours = Math.floor(diff / (1000 * 60 * 60));
            const minutes = Math.floor((diff % (1000 * 60 * 60)) / (1000 * 60));
            document.getElementById('durationDisplay').textContent = `${hours.toString().padStart(2, '0')}:${minutes.toString().padStart(2, '0')}`;
        } else {
            document.getElementById('durationDisplay').textContent = 'Invalid time range';
        }
    }
}

// Load activities from localStorage
function loadActivities() {
    const savedActivities = localStorage.getItem('timeTrackerActivities');
    activities = savedActivities ? JSON.parse(savedActivities) : [];
}

// Save activities to localStorage
function saveActivities() {
    localStorage.setItem('timeTrackerActivities', JSON.stringify(activities));
    saveActivitiesToFile();
}

// Render activities list
function renderActivities() {
    document.getElementById('activityCount').textContent = activities.length;
    // TODO: Implement rendering logic
}

// Handle form submission
function handleActivitySubmit(e) {
    e.preventDefault();
    
    const startTime = document.getElementById('startTime').value;
    const endTime = document.getElementById('endTime').value;
    
    // Validate time range
    if (startTime && endTime) {
        const start = new Date(`2000-01-01 ${startTime}`);
        const end = new Date(`2000-01-01 ${endTime}`);
        
        if (end <= start) {
            showNotification('End time must be after start time', 'error');
            return;
        }
    }
    
    // TODO: Implement form handling
}

// Clear form
function clearActivityForm() {
    document.getElementById('activityForm').reset();
    document.getElementById('activityDate').value = new Date().toISOString().split('T')[0];
    document.getElementById('durationDisplay').textContent = '--:--';
    editingActivityId = null;
    document.getElementById('activitySubmitBtn').innerHTML = '<i class="fas fa-plus"></i> Add Activity';
}

// Export activities
function exportActivities() {
    // TODO: Implement export functionality
}

// Import activities
function importActivities(e) {
    // TODO: Implement import functionality
}

// Filter activities
function filterActivities(filter) {
    // TODO: Implement filtering logic
}

// Show reports modal
function showReportsModal() {
    document.getElementById('reportsModal').style.display = 'flex';
}

// Hide reports modal
function hideReportsModal() {
    document.getElementById('reportsModal').style.display = 'none';
}

// Populate report controls
function populateReportControls() {
    const monthSelect = document.getElementById('reportMonth');
    const yearSelect = document.getElementById('reportYear');
    
    // Populate months
    const months = [
        'January', 'February', 'March', 'April', 'May', 'June',
        'July', 'August', 'September', 'October', 'November', 'December'
    ];
    
    months.forEach((month, index) => {
        const option = document.createElement('option');
        option.value = index;
        option.textContent = month;
        if (index === new Date().getMonth()) {
            option.selected = true;
        }
        monthSelect.appendChild(option);
    });
    
    // Populate years (current year and previous 2 years)
    const currentYear = new Date().getFullYear();
    for (let year = currentYear; year >= currentYear - 2; year--) {
        const option = document.createElement('option');
        option.value = year;
        option.textContent = year;
        if (year === currentYear) {
            option.selected = true;
        }
        yearSelect.appendChild(option);
    }
}

// Generate report
function generateReport() {
    // TODO: Implement report generation with Chart.js
}

// Save activities to file
function saveActivitiesToFile() {
    // TODO: Implement file saving
}

// Show notification
function showNotification(message, type = 'info') {
    // TODO: Implement notification system
    console.log(`${type.toUpperCase()}: ${message}`);
}