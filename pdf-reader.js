// PDF Reader JavaScript
// Advanced PDF reader with highlighting, text-to-speech, and multiple viewing modes

let currentPDF = null;
let currentPage = 1;
let totalPages = 0;
let currentScale = 1.0;
let highlights = {};
let darkMode = false;
let readingMode = false;

// Highlighting colors
const highlightColors = {
    yellow: '#FFFF00',
    green: '#00FF00',
    blue: '#00BFFF',
    pink: '#FF69B4',
    orange: '#FFA500'
};

let selectedHighlightColor = 'yellow';

// Initialize PDF reader on DOM load
document.addEventListener('DOMContentLoaded', function() {
    initializePDFReader();
    loadSettings();
    
    // Set PDF.js worker
    pdfjsLib.GlobalWorkerOptions.workerSrc = 'https://cdnjs.cloudflare.com/ajax/libs/pdf.js/3.11.174/pdf.worker.min.js';
});

// Initialize PDF reader interface
function initializePDFReader() {
    const main = document.querySelector('.pdf-reader-main');
    main.innerHTML = `
        <div class="pdf-reader-interface">
            <div class="pdf-toolbar">
                <div class="toolbar-section">
                    <input type="file" id="pdfFileInput" accept=".pdf" style="display: none;">
                    <button id="uploadPdfBtn" class="toolbar-btn">
                        <i class="fas fa-upload"></i> Upload PDF
                    </button>
                </div>
                
                <div class="toolbar-section" id="pdfControls" style="display: none;">
                    <button id="prevPageBtn" class="toolbar-btn">
                        <i class="fas fa-chevron-left"></i>
                    </button>
                    <span id="pageInfo">Page 1 of 1</span>
                    <button id="nextPageBtn" class="toolbar-btn">
                        <i class="fas fa-chevron-right"></i>
                    </button>
                </div>
                
                <div class="toolbar-section" id="viewControls" style="display: none;">
                    <button id="zoomOutBtn" class="toolbar-btn">
                        <i class="fas fa-search-minus"></i>
                    </button>
                    <span id="zoomInfo">100%</span>
                    <button id="zoomInBtn" class="toolbar-btn">
                        <i class="fas fa-search-plus"></i>
                    </button>
                </div>
                
                <div class="toolbar-section" id="modeControls" style="display: none;">
                    <button id="darkModeBtn" class="toolbar-btn">
                        <i class="fas fa-moon"></i> Dark
                    </button>
                    <button id="readingModeBtn" class="toolbar-btn">
                        <i class="fas fa-book"></i> Reading
                    </button>
                    <button id="ttsBtn" class="toolbar-btn">
                        <i class="fas fa-volume-up"></i> Speak
                    </button>
                </div>
                
                <div class="toolbar-section" id="highlightControls" style="display: none;">
                    <label>Highlight:</label>
                    ${Object.keys(highlightColors).map(color => 
                        `<button class="highlight-btn ${color === 'yellow' ? 'active' : ''}" 
                                data-color="${color}" 
                                style="background-color: ${highlightColors[color]}">
                        </button>`
                    ).join('')}
                </div>
            </div>
            
            <div class="pdf-viewer-container">
                <canvas id="pdfCanvas" class="pdf-canvas"></canvas>
                <div id="pdfLoadingMessage" class="loading-message">
                    <i class="fas fa-file-pdf"></i>
                    <p>Upload a PDF file to get started</p>
                </div>
            </div>
        </div>
    `;
    
    // Add event listeners
    document.getElementById('uploadPdfBtn').addEventListener('click', () => document.getElementById('pdfFileInput').click());
    document.getElementById('pdfFileInput').addEventListener('change', loadPDF);
    document.getElementById('prevPageBtn').addEventListener('click', () => changePage(-1));
    document.getElementById('nextPageBtn').addEventListener('click', () => changePage(1));
    document.getElementById('zoomInBtn').addEventListener('click', () => changeZoom(0.1));
    document.getElementById('zoomOutBtn').addEventListener('click', () => changeZoom(-0.1));
    document.getElementById('darkModeBtn').addEventListener('click', toggleDarkMode);
    document.getElementById('readingModeBtn').addEventListener('click', toggleReadingMode);
    document.getElementById('ttsBtn').addEventListener('click', speakPage);
    
    // Highlight color selection
    document.querySelectorAll('.highlight-btn').forEach(btn => {
        btn.addEventListener('click', (e) => {
            document.querySelectorAll('.highlight-btn').forEach(b => b.classList.remove('active'));
            e.target.classList.add('active');
            selectedHighlightColor = e.target.dataset.color;
        });
    });
}

// Load PDF file
function loadPDF(event) {
    const file = event.target.files[0];
    if (!file) return;
    
    const fileReader = new FileReader();
    fileReader.onload = function(e) {
        const typedarray = new Uint8Array(e.target.result);
        
        pdfjsLib.getDocument(typedarray).promise.then(pdf => {
            currentPDF = pdf;
            totalPages = pdf.numPages;
            currentPage = 1;
            
            // Show controls
            document.getElementById('pdfControls').style.display = 'flex';
            document.getElementById('viewControls').style.display = 'flex';
            document.getElementById('modeControls').style.display = 'flex';
            document.getElementById('highlightControls').style.display = 'flex';
            
            renderPage();
            updatePageInfo();
        }).catch(error => {
            console.error('Error loading PDF:', error);
            showNotification('Error loading PDF file', 'error');
        });
    };
    
    fileReader.readAsArrayBuffer(file);
}

// Render current page
function renderPage() {
    if (!currentPDF) return;
    
    document.getElementById('pdfLoadingMessage').style.display = 'none';
    
    currentPDF.getPage(currentPage).then(page => {
        const canvas = document.getElementById('pdfCanvas');
        const context = canvas.getContext('2d');
        
        const viewport = page.getViewport({ scale: currentScale });
        canvas.height = viewport.height;
        canvas.width = viewport.width;
        
        const renderContext = {
            canvasContext: context,
            viewport: viewport
        };
        
        page.render(renderContext).promise.then(() => {
            loadHighlights();
            applyModes();
        });
    });
}

// Change page
function changePage(delta) {
    const newPage = currentPage + delta;
    if (newPage >= 1 && newPage <= totalPages) {
        currentPage = newPage;
        renderPage();
        updatePageInfo();
    }
}

// Change zoom
function changeZoom(delta) {
    currentScale = Math.max(0.5, Math.min(3.0, currentScale + delta));
    renderPage();
    document.getElementById('zoomInfo').textContent = Math.round(currentScale * 100) + '%';
}

// Update page info
function updatePageInfo() {
    document.getElementById('pageInfo').textContent = `Page ${currentPage} of ${totalPages}`;
}

// Toggle dark mode
function toggleDarkMode() {
    darkMode = !darkMode;
    localStorage.setItem('pdfReaderDarkMode', darkMode);
    applyModes();
    
    const btn = document.getElementById('darkModeBtn');
    btn.innerHTML = darkMode ? '<i class="fas fa-sun"></i> Light' : '<i class="fas fa-moon"></i> Dark';
}

// Toggle reading mode
function toggleReadingMode() {
    readingMode = !readingMode;
    localStorage.setItem('pdfReaderReadingMode', readingMode);
    applyModes();
    
    const btn = document.getElementById('readingModeBtn');
    btn.classList.toggle('active', readingMode);
}

// Apply visual modes
function applyModes() {
    const canvas = document.getElementById('pdfCanvas');
    const container = document.querySelector('.pdf-viewer-container');
    
    if (darkMode) {
        canvas.style.filter = 'invert(1) hue-rotate(180deg)';
        container.style.backgroundColor = '#1a1a1a';
    } else {
        canvas.style.filter = 'none';
        container.style.backgroundColor = '#f5f5f5';
    }
    
    if (readingMode) {
        container.classList.add('reading-mode');
    } else {
        container.classList.remove('reading-mode');
    }
}

// Text-to-speech functionality
function speakPage() {
    if (!currentPDF) return;
    
    currentPDF.getPage(currentPage).then(page => {
        page.getTextContent().then(textContent => {
            const text = textContent.items.map(item => item.str).join(' ');
            
            if ('speechSynthesis' in window) {
                const utterance = new SpeechSynthesisUtterance(text);
                utterance.rate = 0.8;
                utterance.pitch = 1;
                speechSynthesis.speak(utterance);
                showNotification('Reading page aloud...', 'success');
            } else {
                showNotification('Text-to-speech not supported', 'error');
            }
        });
    });
}

// Load highlights for current page
function loadHighlights() {
    const pageHighlights = localStorage.getItem(`pdfHighlights_page${currentPage}`);
    if (pageHighlights) {
        highlights = JSON.parse(pageHighlights);
        // TODO: Apply highlights to canvas
    }
}

// Save highlights for current page
function saveHighlights() {
    localStorage.setItem(`pdfHighlights_page${currentPage}`, JSON.stringify(highlights));
}

// Load settings
function loadSettings() {
    darkMode = localStorage.getItem('pdfReaderDarkMode') === 'true';
    readingMode = localStorage.getItem('pdfReaderReadingMode') === 'true';
}

// Show notification
function showNotification(message, type = 'info') {
    // TODO: Implement notification system
    console.log(`${type.toUpperCase()}: ${message}`);
}