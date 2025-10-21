<?php
session_start();
if (!isset($_SESSION['username'])) {
    http_response_code(403);
    exit('Forbidden');
}
require_once __DIR__ . '/../Includes/db.php';
?>

<link rel="stylesheet" href="../Assets/css/Analytics.css">
<link rel="stylesheet" href="../Assets/css/NotificationSystem.css">

<div class="analytics-container">
    <!-- Page Header -->
    <div class="analytics-header">
        <h1>📊 Analytics and Report Generation</h1>
        <div class="analytics-controls">
            <div class="date-range-picker">
                <label>Date Range:</label>
                <input type="date" id="date-from" value="<?php echo date('Y-m-01'); ?>">
                <span>to</span>
                <input type="date" id="date-to" value="<?php echo date('Y-m-d'); ?>">
            </div>
            <div class="filter-controls">
                <select id="facility-filter">
                    <option value="">All Facilities</option>
                    <option value="main">Main Facility</option>
                    <option value="temporary">Temporary Holding</option>
                </select>
                <select id="crime-type-filter">
                    <option value="">All Crime Types</option>
                    <option value="Assault">Assault</option>
                    <option value="Drug Possession">Drug Possession</option>
                    <option value="Theft">Theft</option>
                    <option value="Fraud">Fraud</option>
                </select>
                <button id="generate-report" class="btn-primary">
                    📄 Generate Report
                    <select id="report-format" style="margin-left: 10px;">
                        <option value="pdf">PDF</option>
                        <option value="excel">Excel</option>
                        <option value="csv">CSV</option>
                    </select>
                </button>
            </div>
        </div>
    </div>
    
    <!-- Loading Indicator -->
    <div id="analytics-loading" class="loading-indicator" style="display: none;">
        <div class="spinner"></div>
        <p>Loading analytics data...</p>
    </div>
    
    <!-- Error Message -->
    <div id="analytics-error" class="error-message" style="display: none;"></div>
    
    <!-- ==============================================
         MODULE 1: INMATE POPULATION ANALYTICS
         ============================================== -->
    <div class="analytics-module">
        <h2>👥 Inmate Population Analytics</h2>
        <div class="module-description">
            <p>Comprehensive analysis of inmate demographics, population trends, and distribution patterns.</p>
        </div>
        
        <!-- KPI Summary for Inmate Population -->
        <div class="kpi-section">
            <h3>Population Overview</h3>
            <div class="kpi-grid">
                <div class="kpi-card">
                    <div class="kpi-icon">👥</div>
                    <div class="kpi-content">
                        <h3 id="kpi-total-inmates">-</h3>
                        <p>Total Inmate Population</p>
                    </div>
                </div>
                <div class="kpi-card">
                    <div class="kpi-icon">📈</div>
                    <div class="kpi-content">
                        <h3 id="kpi-monthly-admissions">-</h3>
                        <p>Monthly Admissions</p>
                    </div>
                </div>
                <div class="kpi-card">
                    <div class="kpi-icon">📉</div>
                    <div class="kpi-content">
                        <h3 id="kpi-monthly-releases">-</h3>
                        <p>Monthly Releases</p>
                    </div>
                </div>
                <div class="kpi-card">
                    <div class="kpi-icon">⏱️</div>
                    <div class="kpi-content">
                        <h3 id="kpi-avg-stay">-</h3>
                        <p>Average Stay Duration (days)</p>
                    </div>
                </div>
            </div>
        </div>

        <!-- Population Analytics Charts -->
        <div class="charts-grid">
            <div class="chart-container">
                <h3>Population Trends Over Time</h3>
                <canvas id="population-trends-chart"></canvas>
            </div>
            <div class="chart-container">
                <h3>Inmate Demographics by Gender</h3>
                <canvas id="gender-distribution-chart"></canvas>
            </div>
            <div class="chart-container">
                <h3>Age Group Distribution</h3>
                <canvas id="age-distribution-chart"></canvas>
            </div>
            <div class="chart-container">
                <h3>Status Distribution</h3>
                <canvas id="status-distribution-chart"></canvas>
            </div>
        </div>
    </div>

    <!-- ==============================================
         MODULE 2: PRISON CRIME ANALYTICS
         ============================================== -->
    <div class="analytics-module">
        <h2>🚔 Prison Crime Analytics</h2>
        <div class="module-description">
            <p>Analysis of crime patterns, types, and trends within the prison system.</p>
        </div>
        
        <!-- Crime Analytics KPI -->
        <div class="kpi-section">
            <h3>Crime Overview</h3>
            <div class="kpi-grid">
                <div class="kpi-card">
                    <div class="kpi-icon">⚖️</div>
                    <div class="kpi-content">
                        <h3 id="kpi-total-crimes">-</h3>
                        <p>Total Crime Types</p>
                    </div>
                </div>
                <div class="kpi-card">
                    <div class="kpi-icon">🔴</div>
                    <div class="kpi-content">
                        <h3 id="kpi-most-common-crime">-</h3>
                        <p>Most Common Crime</p>
                    </div>
                </div>
                <div class="kpi-card">
                    <div class="kpi-icon">📊</div>
                    <div class="kpi-content">
                        <h3 id="kpi-crime-rate">-</h3>
                        <p>Crime Rate (%)</p>
                    </div>
                </div>
            </div>
        </div>

        <!-- Crime Analytics Charts -->
        <div class="charts-grid">
            <div class="chart-container">
                <h3>Crime Type Distribution</h3>
                <canvas id="crime-type-chart"></canvas>
            </div>
            <div class="chart-container">
                <h3>Crime Trends by Month</h3>
                <canvas id="crime-trends-chart"></canvas>
            </div>
            <div class="chart-container">
                <h3>Crime by Gender Analysis</h3>
                <canvas id="crime-gender-chart"></canvas>
        </div>
            <div class="chart-container">
                <h3>Crime by Age Group</h3>
                <canvas id="crime-age-chart"></canvas>
            </div>
        </div>
    </div>

    <!-- ==============================================
         MODULE 3: HEALTH CONDITION TRENDS ANALYTICS
         ============================================== -->
    <div class="analytics-module">
        <h2>🏥 Health Condition Trends Analytics</h2>
        <div class="module-description">
            <p>Monitoring and analysis of inmate health conditions, medical trends, and treatment compliance.</p>
        </div>
        
        <!-- Health Analytics KPI -->
        <div class="kpi-section">
            <h3>Health Overview</h3>
            <div class="kpi-grid">
                <div class="kpi-card">
                    <div class="kpi-icon">🏥</div>
                    <div class="kpi-content">
                        <h3 id="kpi-health-alerts">-</h3>
                        <p>Active Health Alerts</p>
                    </div>
                </div>
                <div class="kpi-card">
                    <div class="kpi-icon">💊</div>
                    <div class="kpi-content">
                        <h3 id="kpi-under-treatment">-</h3>
                        <p>Under Treatment</p>
                    </div>
                </div>
                <div class="kpi-card">
                    <div class="kpi-icon">✅</div>
                    <div class="kpi-content">
                        <h3 id="kpi-healthy">-</h3>
                        <p>Healthy Inmates</p>
                    </div>
                </div>
                <div class="kpi-card">
                    <div class="kpi-icon">📋</div>
                    <div class="kpi-content">
                        <h3 id="kpi-medical-compliance">-</h3>
                        <p>Medical Compliance (%)</p>
                    </div>
                </div>
            </div>
        </div>

        <!-- Health Analytics Charts -->
        <div class="charts-grid">
            <div class="chart-container">
                <h3>Common Medical Conditions</h3>
                <canvas id="medical-conditions-chart"></canvas>
            </div>
            <div class="chart-container">
                <h3>Health Status Distribution</h3>
                <canvas id="health-status-chart"></canvas>
            </div>
            <div class="chart-container">
                <h3>Medical Check-up Trends</h3>
                <canvas id="medical-compliance-chart"></canvas>
        </div>
            <div class="chart-container">
                <h3>Treatment Compliance Over Time</h3>
                <canvas id="treatment-compliance-chart"></canvas>
            </div>
        </div>
    </div>

    <!-- ==============================================
         MODULE 4: VISITATION TRENDS ANALYTICS
         ============================================== -->
    <div class="analytics-module">
        <h2>👤 Visitation Trends Analytics</h2>
        <div class="module-description">
            <p>Analysis of visitor patterns, frequency, and visitation trends within the facility.</p>
        </div>
        
        <!-- Visitation Analytics KPI -->
        <div class="kpi-section">
            <h3>Visitation Overview</h3>
            <div class="kpi-grid">
                <div class="kpi-card">
                    <div class="kpi-icon">👥</div>
                    <div class="kpi-content">
                        <h3 id="kpi-todays-visitors">-</h3>
                        <p>Today's Visitors</p>
                    </div>
                </div>
                <div class="kpi-card">
                    <div class="kpi-icon">📅</div>
                    <div class="kpi-content">
                        <h3 id="kpi-weekly-visitors">-</h3>
                        <p>Weekly Visitors</p>
                    </div>
                </div>
                <div class="kpi-card">
                    <div class="kpi-icon">⭐</div>
                    <div class="kpi-content">
                        <h3 id="kpi-top-visitor">-</h3>
                        <p>Most Frequent Visitor</p>
                    </div>
                </div>
                <div class="kpi-card">
                    <div class="kpi-icon">📊</div>
                    <div class="kpi-content">
                        <h3 id="kpi-visitation-rate">-</h3>
                        <p>Visitation Rate (%)</p>
                    </div>
                </div>
            </div>
        </div>

        <!-- Visitation Analytics Charts -->
        <div class="charts-grid">
        <div class="chart-container">
                <h3>Visitor Volume Over Time</h3>
                <canvas id="visitor-volume-chart"></canvas>
        </div>
        <div class="chart-container">
                <h3>Visitor Demographics</h3>
                <canvas id="visitor-demographics-chart"></canvas>
        </div>
        <div class="chart-container">
                <h3>Visitation Purpose Distribution</h3>
                <canvas id="visitation-purpose-chart"></canvas>
        </div>
        <div class="chart-container">
                <h3>Peak Visitation Hours</h3>
                <canvas id="peak-hours-chart"></canvas>
            </div>
        </div>

        <!-- Top Visitors Table -->
        <div class="table-container">
            <h3>Top Visitors by Frequency</h3>
            <div class="table-wrapper">
                <table id="top-visitors-table">
                    <thead>
                        <tr>
                            <th>Visitor Name</th>
                            <th>Visit Count</th>
                            <th>Relationship</th>
                            <th>Last Visit</th>
                        </tr>
                    </thead>
                    <tbody id="top-visitors-tbody">
                        <tr><td colspan="4">Loading...</td></tr>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <!-- ==============================================
         MODULE 5: GENERATION OF ANALYTIC REPORT
         ============================================== -->
    <div class="analytics-module">
        <h2>📄 Generation of Analytic Report</h2>
        <div class="module-description">
            <p>Comprehensive report generation system for all analytics modules with multiple export formats.</p>
        </div>
        
        <!-- Report Generation Options -->
        <div class="report-generation-section">
            <h3>Available Reports</h3>
            <div class="report-options-grid">
                <div class="report-option">
                    <h4>📊 Population Report</h4>
                    <p>Complete inmate population analysis and demographics</p>
                    <div class="report-actions">
                        <button class="export-btn" data-type="population" data-format="pdf">PDF</button>
                        <button class="export-btn" data-type="population" data-format="excel">Excel</button>
                        <button class="export-btn" data-type="population" data-format="csv">CSV</button>
                    </div>
                </div>
                
                <div class="report-option">
                    <h4>🚔 Crime Analysis Report</h4>
                    <p>Detailed crime patterns and trends analysis</p>
                    <div class="report-actions">
                        <button class="export-btn" data-type="crime" data-format="pdf">PDF</button>
                        <button class="export-btn" data-type="crime" data-format="excel">Excel</button>
                        <button class="export-btn" data-type="crime" data-format="csv">CSV</button>
                    </div>
                </div>
                
                <div class="report-option">
                    <h4>🏥 Health Trends Report</h4>
                    <p>Medical conditions and health compliance analysis</p>
                    <div class="report-actions">
                        <button class="export-btn" data-type="health" data-format="pdf">PDF</button>
                        <button class="export-btn" data-type="health" data-format="excel">Excel</button>
                        <button class="export-btn" data-type="health" data-format="csv">CSV</button>
                    </div>
                </div>
                
                <div class="report-option">
                    <h4>👤 Visitation Report</h4>
                    <p>Visitor patterns and visitation trends analysis</p>
                    <div class="report-actions">
                        <button class="export-btn" data-type="visitation" data-format="pdf">PDF</button>
                        <button class="export-btn" data-type="visitation" data-format="excel">Excel</button>
                        <button class="export-btn" data-type="visitation" data-format="csv">CSV</button>
                    </div>
                </div>
                
                <div class="report-option">
                    <h4>📈 Executive Summary</h4>
                    <p>Comprehensive overview of all analytics modules</p>
                    <div class="report-actions">
                        <button class="export-btn" data-type="executive" data-format="pdf">PDF</button>
                        <button class="export-btn" data-type="executive" data-format="excel">Excel</button>
                        <button class="export-btn" data-type="executive" data-format="csv">CSV</button>
                    </div>
                </div>
            </div>
        </div>

        <!-- Report Generation Status -->
        <div class="report-status">
            <h3>Report Generation Status</h3>
            <div id="report-status-list">
                <div class="status-item">
                    <span class="status-icon">⏳</span>
                    <span class="status-text">Ready to generate reports</span>
        </div>
    </div>
        </div>
    </div>
</div>

<!-- Chart.js CDN -->
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script src="https://cdn.jsdelivr.net/npm/chartjs-adapter-date-fns/dist/chartjs-adapter-date-fns.bundle.min.js"></script>
<script src="../Assets/js/ComprehensiveAnalytics.js"></script>

<!-- Analytics JavaScript -->
<script>
// Debug: Check if scripts are loading
console.log('Analytics page loaded');
console.log('Chart.js available:', typeof Chart !== 'undefined');

// Force immediate analytics loading
document.addEventListener('DOMContentLoaded', function() {
    console.log('DOM loaded, initializing analytics...');
    
    // Always use fallback for now to ensure it works
    console.log('Using direct fallback analytics...');
    initializeFallbackAnalytics();
});

// Also try to load immediately if DOM is already loaded
if (document.readyState === 'loading') {
    console.log('DOM still loading, will initialize when ready');
} else {
    console.log('DOM already loaded, initializing immediately');
    initializeFallbackAnalytics();
}

function initializeFallbackAnalytics() {
    console.log('Initializing fallback analytics...');

    // Load KPI data immediately
    loadKPIData();

    // Load basic charts with a small delay to ensure DOM is ready
    setTimeout(() => {
        console.log('Loading charts after timeout...');
        loadBasicCharts();
    }, 100);
    
    // Also try to load charts immediately
    loadBasicCharts();
}

function loadKPIData() {
    console.log('Loading KPI data...');
    
    // Update KPI elements with mock data
    const kpiElements = {
        'kpi-total-inmates': 25,
        'kpi-monthly-admissions': 7,
        'kpi-monthly-releases': 0,
        'kpi-avg-stay': 262,
        'kpi-total-crimes': 20,
        'kpi-most-common-crime': 'Theft',
        'kpi-crime-rate': '15.2%',
        'kpi-health-alerts': 3,
        'kpi-under-treatment': 8,
        'kpi-healthy': 17,
        'kpi-medical-compliance': '85%',
        'kpi-todays-visitors': 12,
        'kpi-weekly-visitors': 45,
        'kpi-top-visitor': 'John Doe',
        'kpi-visitation-rate': '78%'
    };
    
    Object.entries(kpiElements).forEach(([id, value]) => {
        const element = document.getElementById(id);
        if (element) {
            element.textContent = value;
            console.log(`Updated ${id} with value: ${value}`);
        } else {
            console.log(`Element ${id} not found`);
        }
    });
}

function loadBasicCharts() {
    console.log('Loading basic charts...');
    
    // Create admissions/releases chart
    createAdmissionsReleasesChart();
    
    // Create crime type chart
    createCrimeTypeChart();
    
    // Create gender distribution chart
    createGenderChart();
    
    // Create age distribution chart
    createAgeChart();
    
    // Create status distribution chart
    createStatusChart();
}

function createAdmissionsReleasesChart() {
    console.log('Creating admissions/releases chart...');
    const ctx = document.getElementById('population-trends-chart');
    if (!ctx) {
        console.error('Canvas element population-trends-chart not found');
        return;
    }
    if (typeof Chart === 'undefined') {
        console.error('Chart.js not loaded');
        return;
    }
    
    console.log('Canvas found, creating chart...');
    
    // Destroy existing chart
    if (Chart.getChart(ctx)) {
        console.log('Destroying existing chart...');
        Chart.getChart(ctx).destroy();
    }
    
    try {
        const chart = new Chart(ctx, {
            type: 'line',
            data: {
                labels: ['Jan 2025', 'Feb 2025', 'Mar 2025', 'Apr 2025', 'May 2025', 'Jun 2025'],
                datasets: [
                    {
                        label: 'Admissions',
                        data: [5, 8, 6, 7, 9, 8],
                        borderColor: '#e74c3c',
                        backgroundColor: 'rgba(231, 76, 60, 0.1)',
                        tension: 0.4
                    },
                    {
                        label: 'Releases',
                        data: [3, 4, 2, 5, 3, 6],
                        borderColor: '#27ae60',
                        backgroundColor: 'rgba(39, 174, 96, 0.1)',
                        tension: 0.4
                    }
                ]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: { legend: { position: 'top' } },
                scales: { y: { beginAtZero: true } }
            }
        });
        console.log('✅ Admissions/Releases chart created successfully');
    } catch (error) {
        console.error('❌ Error creating admissions/releases chart:', error);
    }
}

function createCrimeTypeChart() {
    console.log('Creating crime type chart...');
    const ctx = document.getElementById('crime-type-chart');
    if (!ctx) {
        console.error('Canvas element crime-type-chart not found');
        return;
    }
    if (typeof Chart === 'undefined') {
        console.error('Chart.js not loaded');
        return;
    }
    
    console.log('Canvas found, creating chart...');
    
    // Destroy existing chart
    if (Chart.getChart(ctx)) {
        console.log('Destroying existing chart...');
        Chart.getChart(ctx).destroy();
    }
    
    try {
        const chart = new Chart(ctx, {
            type: 'pie',
            data: {
                labels: ['Theft', 'Assault', 'Drug Possession', 'Fraud'],
                datasets: [{
                    data: [8, 5, 4, 3],
                    backgroundColor: ['#3498db', '#e74c3c', '#f39c12', '#9b59b6']
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: { legend: { position: 'bottom' } }
            }
        });
        console.log('✅ Crime type chart created successfully');
    } catch (error) {
        console.error('❌ Error creating crime type chart:', error);
    }
}

function createGenderChart() {
    const ctx = document.getElementById('gender-distribution-chart');
    if (!ctx || typeof Chart === 'undefined') return;
    
    // Destroy existing chart
    if (Chart.getChart(ctx)) {
        Chart.getChart(ctx).destroy();
    }
    
    new Chart(ctx, {
        type: 'doughnut',
        data: {
            labels: ['Male', 'Female'],
            datasets: [{
                data: [20, 5],
                backgroundColor: ['#3498db', '#e74c3c']
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: { legend: { position: 'bottom' } }
        }
    });
    console.log('Gender distribution chart created');
}

function createAgeChart() {
    const ctx = document.getElementById('age-distribution-chart');
    if (!ctx || typeof Chart === 'undefined') return;
    
    // Destroy existing chart
    if (Chart.getChart(ctx)) {
        Chart.getChart(ctx).destroy();
    }
    
    new Chart(ctx, {
        type: 'bar',
        data: {
            labels: ['<20', '20-29', '30-39', '40-49', '50+'],
            datasets: [{
                label: 'Count',
                data: [3, 8, 10, 3, 1],
                backgroundColor: '#9b59b6'
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: { legend: { position: 'top' } },
            scales: { y: { beginAtZero: true } }
        }
    });
    console.log('Age distribution chart created');
}

function createStatusChart() {
    const ctx = document.getElementById('status-distribution-chart');
    if (!ctx || typeof Chart === 'undefined') return;
    
    // Destroy existing chart
    if (Chart.getChart(ctx)) {
        Chart.getChart(ctx).destroy();
    }
    
    new Chart(ctx, {
        type: 'doughnut',
        data: {
            labels: ['Active', 'Awaiting Trial', 'Sentenced'],
            datasets: [{
                data: [20, 3, 2],
                backgroundColor: ['#3498db', '#e74c3c', '#f39c12']
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: { legend: { position: 'bottom' } }
        }
    });
    console.log('Status distribution chart created');
}

function showError(message) {
    console.error('Analytics Error:', message);
    const error = document.getElementById('analytics-error');
    if (error) {
        error.textContent = message;
        error.style.display = 'block';
        setTimeout(() => { error.style.display = 'none'; }, 5000);
    }
}
</script>