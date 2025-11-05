// Main Hub JavaScript - Task Manager Hub
// Handles quick access links loading and rendering

let links = [];

// Initialize app on DOM load
document.addEventListener('DOMContentLoaded', function() {
    loadLinksFromStorage();
    renderLinks(links);
});

// Load links from localStorage or initialize with defaults
function loadLinksFromStorage() {
    const savedLinks = localStorage.getItem('quickAccessLinks');
    
    if (savedLinks) {
        links = JSON.parse(savedLinks);
    } else {
        links = getDefaultLinks();
        saveLinksToStorage();
    }
}

// Save links to localStorage
function saveLinksToStorage() {
    localStorage.setItem('quickAccessLinks', JSON.stringify(links));
}

// Get default 17 link cards with complete details
function getDefaultLinks() {
    return [
        {
            title: 'Task Manager',
            description: 'Manage your personal tasks with priorities and reminders',
            category: 'productivity',
            icon: 'fas fa-tasks',
            urls: [{ name: 'Personal Tasks', url: 'todos.html' }]
        },
        {
            title: 'Team Tasks',
            description: 'Collaborate on team tasks and track assignments',
            category: 'productivity',
            icon: 'fas fa-users',
            urls: [{ name: 'Team Dashboard', url: 'team-tasks.html' }]
        },
        {
            title: 'Dev Environment',
            description: 'Development environment for Newfiwholesale applications',
            category: 'development',
            icon: 'fas fa-code',
            urls: [
                { name: 'Main App', url: 'https://dev.newfiwholesale.com' },
                { name: 'Admin Portal', url: 'https://dev.admin.newfiwholesale.com' },
                { name: 'API Docs', url: 'https://dev.api.newfiwholesale.com/swagger' }
            ]
        },
        {
            title: 'QA Environment',
            description: 'Quality assurance testing environment',
            category: 'development',
            icon: 'fas fa-bug',
            urls: [
                { name: 'QA App', url: 'https://qa.newfiwholesale.com' },
                { name: 'QA Admin', url: 'https://qa.admin.newfiwholesale.com' },
                { name: 'Test Reports', url: 'https://qa.reports.newfiwholesale.com' }
            ]
        },
        {
            title: 'UAT Environment',
            description: 'User acceptance testing environment',
            category: 'development',
            icon: 'fas fa-user-check',
            urls: [
                { name: 'UAT App', url: 'https://uat.newfiwholesale.com' },
                { name: 'UAT Admin', url: 'https://uat.admin.newfiwholesale.com' },
                { name: 'UAT Database', url: 'https://uat.db.newfiwholesale.com' }
            ]
        },
        {
            title: 'Prod Environment',
            description: 'Production environment monitoring and access',
            category: 'cloud',
            icon: 'fas fa-server',
            urls: [
                { name: 'Production App', url: 'https://newfiwholesale.com' },
                { name: 'Admin Portal', url: 'https://admin.newfiwholesale.com' },
                { name: 'Monitoring', url: 'https://monitoring.newfiwholesale.com' }
            ]
        },
        {
            title: 'UI/UX',
            description: 'Design system and UI/UX resources',
            category: 'development',
            icon: 'fas fa-paint-brush',
            urls: [
                { name: 'Design System', url: 'https://design.newfiwholesale.com' },
                { name: 'Figma Workspace', url: 'https://figma.com/newfiwholesale' },
                { name: 'Component Library', url: 'https://storybook.newfiwholesale.com' }
            ]
        },
        {
            title: 'Localhost',
            description: 'Local development servers and services',
            category: 'development',
            icon: 'fas fa-home',
            urls: [
                { name: 'Local App', url: 'http://localhost:9000' },
                { name: 'Eureka Server', url: 'http://localhost:8761' }
            ]
        },
        {
            title: 'Other Tasks',
            description: 'External task management and communication tools',
            category: 'productivity',
            icon: 'fas fa-clipboard-list',
            urls: [
                { name: 'Jira Board', url: 'https://company.atlassian.net' },
                { name: 'ServiceNow', url: 'https://company.service-now.com' },
                { name: 'Tavant Mail', url: 'https://mail.tavant.com' }
            ]
        },
        {
            title: 'AI Tools',
            description: 'Artificial intelligence and productivity assistants',
            category: 'productivity',
            icon: 'fas fa-robot',
            urls: [
                { name: 'ChatGPT', url: 'https://chat.openai.com' },
                { name: 'Claude', url: 'https://claude.ai' },
                { name: 'Gemini', url: 'https://gemini.google.com' },
                { name: 'GitHub Copilot', url: 'https://github.com/features/copilot' },
                { name: 'Perplexity', url: 'https://perplexity.ai' }
            ]
        },
        {
            title: 'Meetings',
            description: 'Video conferencing and meeting platforms',
            category: 'communication',
            icon: 'fas fa-video',
            urls: [
                { name: 'Webex', url: 'https://webex.com' },
                { name: 'Teams', url: 'https://teams.microsoft.com' },
                { name: 'Google Meet', url: 'https://meet.google.com' }
            ]
        },
        {
            title: 'Git Repositories',
            description: 'Source code repositories and version control',
            category: 'development',
            icon: 'fab fa-git-alt',
            urls: [
                { name: 'GitLab', url: 'https://gitlab.com' },
                { name: 'GitHub', url: 'https://github.com' }
            ]
        },
        {
            title: 'Self Learning',
            description: 'Online learning platforms and educational resources',
            category: 'education',
            icon: 'fas fa-graduation-cap',
            urls: [
                { name: 'Udemy', url: 'https://udemy.com' },
                { name: 'Medium', url: 'https://medium.com' }
            ]
        },
        {
            title: 'PDF Reader',
            description: 'Advanced PDF reader with highlighting and text-to-speech',
            category: 'productivity',
            icon: 'fas fa-file-pdf',
            urls: [{ name: 'Open PDF Reader', url: 'pdf-reader.html' }]
        },
        {
            title: 'Time Tracker',
            description: 'Track daily activities and generate time reports',
            category: 'productivity',
            icon: 'fas fa-clock',
            urls: [{ name: 'Time Tracker', url: 'time-tracker.html' }]
        },
        {
            title: 'Notes',
            description: 'Create and manage personal notes with CRUD operations',
            category: 'productivity',
            icon: 'fas fa-sticky-note',
            urls: [{ name: 'Notes Manager', url: 'notes.html' }]
        },
        {
            title: 'MLM',
            description: 'Meridian Link Mortgage application environments',
            category: 'development',
            icon: 'fas fa-building',
            urls: [
                { name: 'Secure Environment', url: 'https://secure.meridianlink.com' },
                { name: 'Beta Environment', url: 'https://beta.meridianlink.com' }
            ]
        }
    ];
}

// Create HTML for individual link card
function createLinkCard(link, index) {
    const categoryColors = {
        'development': '#72AEC8',
        'productivity': '#28a745',
        'cloud': '#ffc107',
        'communication': '#dc3545',
        'education': '#6f42c1'
    };

    const categoryColor = categoryColors[link.category] || '#717171';
    
    const urlButtons = link.urls.map(url => 
        `<a href="${url.url}" class="url-button" target="_blank" rel="noopener noreferrer">
            <i class="fas fa-external-link-alt"></i>
            ${url.name}
        </a>`
    ).join('');

    return `
        <div class="link-card" data-category="${link.category}">
            <div class="card-header">
                <div class="card-icon">
                    <i class="${link.icon}"></i>
                </div>
                <div class="card-title-section">
                    <h3 class="card-title">${link.title}</h3>
                    <span class="category-badge" style="background-color: ${categoryColor}">
                        ${link.category}
                    </span>
                </div>
            </div>
            
            <div class="card-content">
                <p class="card-description">${link.description}</p>
                <div class="url-buttons">
                    ${urlButtons}
                </div>
            </div>
        </div>
    `;
}

// Render all links to the container
function renderLinks(linksToRender) {
    const container = document.getElementById('linksContainer');
    const emptyState = document.getElementById('emptyState');
    
    if (linksToRender.length === 0) {
        container.innerHTML = '';
        emptyState.style.display = 'block';
    } else {
        const linksHTML = linksToRender.map((link, index) => createLinkCard(link, index)).join('');
        container.innerHTML = linksHTML;
        emptyState.style.display = 'none';
    }
}