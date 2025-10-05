/**
 * Platform Admin Dashboard JavaScript
 * Interactive functionality for the admin interface
 */

class PlatformAdmin {
    constructor() {
        this.init();
        this.bindEvents();
        this.initCharts();
        this.startAutoRefresh();
    }

    init() {
        console.log('Platform Admin Dashboard initialized');
        this.loadInitialData();
        this.initTooltips();
        this.initModals();
    }

    bindEvents() {
        // Sidebar toggle
        const sidebarToggle = document.querySelector('.sidebar-toggle');
        const sidebar = document.querySelector('.sidebar');
        
        if (sidebarToggle && sidebar) {
            sidebarToggle.addEventListener('click', () => {
                sidebar.classList.toggle('collapsed');
                localStorage.setItem('sidebarCollapsed', sidebar.classList.contains('collapsed'));
            });
        }

        // Restore sidebar state
        const sidebarCollapsed = localStorage.getItem('sidebarCollapsed') === 'true';
        if (sidebarCollapsed && sidebar) {
            sidebar.classList.add('collapsed');
        }

        // Mobile sidebar
        const mobileToggle = document.querySelector('.mobile-menu-toggle');
        if (mobileToggle && sidebar) {
            mobileToggle.addEventListener('click', () => {
                sidebar.classList.toggle('mobile-open');
            });
        }

        // Search functionality
        this.initSearch();
        
        // Form submissions
        this.initForms();
        
        // Data table interactions
        this.initDataTables();
        
        // Real-time updates
        this.initWebSocket();
        
        // Notification system
        this.initNotifications();
    }

    // === DATA LOADING === //
    async loadInitialData() {
        try {
            await Promise.all([
                this.loadDashboardStats(),
                this.loadRecentActivity(),
                this.loadSystemStatus()
            ]);
        } catch (error) {
            console.error('Error loading initial data:', error);
            this.showNotification('Error loading dashboard data', 'error');
        }
    }

    async loadDashboardStats() {
        try {
            const response = await fetch('/platform-admin/controllers/dashboard_stats.php');
            const data = await response.json();
            
            if (data.success) {
                this.updateStatsCards(data.stats);
            }
        } catch (error) {
            console.error('Error loading stats:', error);
        }
    }

    updateStatsCards(stats) {
        const cards = {
            'total-tenants': stats.totalTenants || 0,
            'active-subscriptions': stats.activeSubscriptions || 0,
            'monthly-revenue': stats.monthlyRevenue || 0,
            'storage-usage': stats.storageUsage || 0
        };

        Object.entries(cards).forEach(([id, value]) => {
            const element = document.getElementById(id);
            if (element) {
                this.animateCounter(element, value);
            }
        });
    }

    animateCounter(element, targetValue) {
        const startValue = 0;
        const duration = 1000;
        const startTime = performance.now();

        const animate = (currentTime) => {
            const elapsed = currentTime - startTime;
            const progress = Math.min(elapsed / duration, 1);
            
            const currentValue = Math.floor(startValue + (targetValue - startValue) * progress);
            element.textContent = this.formatNumber(currentValue);

            if (progress < 1) {
                requestAnimationFrame(animate);
            }
        };

        requestAnimationFrame(animate);
    }

    formatNumber(num) {
        if (num >= 1000000) {
            return (num / 1000000).toFixed(1) + 'M';
        } else if (num >= 1000) {
            return (num / 1000).toFixed(1) + 'K';
        }
        return num.toLocaleString();
    }

    // === CHARTS === //
    initCharts() {
        this.initRevenueChart();
        this.initUsageChart();
        this.initTenantGrowthChart();
    }

    initRevenueChart() {
        const ctx = document.getElementById('revenueChart');
        if (!ctx) return;

        this.revenueChart = new Chart(ctx, {
            type: 'line',
            data: {
                labels: ['Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun'],
                datasets: [{
                    label: 'Revenue',
                    data: [12000, 19000, 15000, 25000, 22000, 30000],
                    borderColor: '#667eea',
                    backgroundColor: 'rgba(102, 126, 234, 0.1)',
                    borderWidth: 3,
                    fill: true,
                    tension: 0.4
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: {
                        display: false
                    }
                },
                scales: {
                    y: {
                        beginAtZero: true,
                        grid: {
                            color: '#f3f4f6'
                        }
                    },
                    x: {
                        grid: {
                            display: false
                        }
                    }
                }
            }
        });
    }

    initUsageChart() {
        const ctx = document.getElementById('usageChart');
        if (!ctx) return;

        this.usageChart = new Chart(ctx, {
            type: 'doughnut',
            data: {
                labels: ['Used Storage', 'Available Storage'],
                datasets: [{
                    data: [65, 35],
                    backgroundColor: ['#667eea', '#e5e7eb'],
                    borderWidth: 0
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: {
                        position: 'bottom'
                    }
                }
            }
        });
    }

    initTenantGrowthChart() {
        const ctx = document.getElementById('tenantGrowthChart');
        if (!ctx) return;

        this.tenantGrowthChart = new Chart(ctx, {
            type: 'bar',
            data: {
                labels: ['Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat', 'Sun'],
                datasets: [{
                    label: 'New Tenants',
                    data: [12, 19, 8, 15, 22, 8, 25],
                    backgroundColor: '#10b981',
                    borderRadius: 4
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: {
                        display: false
                    }
                },
                scales: {
                    y: {
                        beginAtZero: true,
                        grid: {
                            color: '#f3f4f6'
                        }
                    },
                    x: {
                        grid: {
                            display: false
                        }
                    }
                }
            }
        });
    }

    // === SEARCH === //
    initSearch() {
        const searchInput = document.querySelector('.search-input');
        if (searchInput) {
            let searchTimeout;
            searchInput.addEventListener('input', (e) => {
                clearTimeout(searchTimeout);
                searchTimeout = setTimeout(() => {
                    this.performSearch(e.target.value);
                }, 300);
            });
        }
    }

    async performSearch(query) {
        if (query.length < 2) return;

        try {
            const response = await fetch(`/platform-admin/controllers/search.php?q=${encodeURIComponent(query)}`);
            const data = await response.json();
            
            if (data.success) {
                this.displaySearchResults(data.results);
            }
        } catch (error) {
            console.error('Search error:', error);
        }
    }

    displaySearchResults(results) {
        const resultsContainer = document.querySelector('.search-results');
        if (!resultsContainer) return;

        resultsContainer.innerHTML = '';
        
        if (results.length === 0) {
            resultsContainer.innerHTML = '<div class="no-results">No results found</div>';
            return;
        }

        results.forEach(result => {
            const resultElement = document.createElement('div');
            resultElement.className = 'search-result';
            resultElement.innerHTML = `
                <div class="result-title">${result.title}</div>
                <div class="result-description">${result.description}</div>
            `;
            resultElement.addEventListener('click', () => {
                window.location.href = result.url;
            });
            resultsContainer.appendChild(resultElement);
        });
    }

    // === FORMS === //
    initForms() {
        const forms = document.querySelectorAll('form[data-ajax]');
        forms.forEach(form => {
            form.addEventListener('submit', this.handleFormSubmit.bind(this));
        });
    }

    async handleFormSubmit(e) {
        e.preventDefault();
        const form = e.target;
        const submitBtn = form.querySelector('[type="submit"]');
        const originalText = submitBtn.textContent;

        // Show loading state
        submitBtn.disabled = true;
        submitBtn.innerHTML = '<span class="loading"></span> Processing...';

        try {
            const formData = new FormData(form);
            const response = await fetch(form.action, {
                method: 'POST',
                body: formData
            });

            const data = await response.json();

            if (data.success) {
                this.showNotification(data.message || 'Operation completed successfully', 'success');
                if (data.redirect) {
                    setTimeout(() => window.location.href = data.redirect, 1000);
                }
            } else {
                this.showNotification(data.message || 'Operation failed', 'error');
            }
        } catch (error) {
            console.error('Form submission error:', error);
            this.showNotification('An error occurred. Please try again.', 'error');
        } finally {
            // Reset button state
            submitBtn.disabled = false;
            submitBtn.textContent = originalText;
        }
    }

    // === DATA TABLES === //
    initDataTables() {
        const tables = document.querySelectorAll('.data-table');
        tables.forEach(table => {
            this.enhanceTable(table);
        });
    }

    enhanceTable(table) {
        // Add sorting functionality
        const headers = table.querySelectorAll('th[data-sort]');
        headers.forEach(header => {
            header.style.cursor = 'pointer';
            header.addEventListener('click', () => {
                this.sortTable(table, header.dataset.sort);
            });
        });

        // Add row actions
        const actionButtons = table.querySelectorAll('[data-action]');
        actionButtons.forEach(button => {
            button.addEventListener('click', this.handleTableAction.bind(this));
        });
    }

    sortTable(table, column) {
        // Implementation for table sorting
        console.log('Sorting table by:', column);
    }

    async handleTableAction(e) {
        e.preventDefault();
        const button = e.target.closest('[data-action]');
        const action = button.dataset.action;
        const id = button.dataset.id;

        switch (action) {
            case 'delete':
                if (confirm('Are you sure you want to delete this item?')) {
                    await this.deleteItem(id);
                }
                break;
            case 'activate':
                await this.toggleItemStatus(id, 'activate');
                break;
            case 'deactivate':
                await this.toggleItemStatus(id, 'deactivate');
                break;
        }
    }

    async deleteItem(id) {
        try {
            const response = await fetch(`/platform-admin/controllers/delete.php`, {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ id })
            });

            const data = await response.json();
            if (data.success) {
                this.showNotification('Item deleted successfully', 'success');
                location.reload();
            } else {
                this.showNotification(data.message, 'error');
            }
        } catch (error) {
            console.error('Delete error:', error);
            this.showNotification('Delete failed', 'error');
        }
    }

    // === NOTIFICATIONS === //
    initNotifications() {
        // Create notification container if it doesn't exist
        if (!document.querySelector('.notification-container')) {
            const container = document.createElement('div');
            container.className = 'notification-container';
            container.style.cssText = `
                position: fixed;
                top: 20px;
                right: 20px;
                z-index: 10000;
                max-width: 400px;
            `;
            document.body.appendChild(container);
        }
    }

    showNotification(message, type = 'info', duration = 5000) {
        const container = document.querySelector('.notification-container');
        const notification = document.createElement('div');
        
        notification.className = `notification notification-${type} fade-in`;
        notification.style.cssText = `
            padding: 16px;
            margin-bottom: 12px;
            border-radius: 8px;
            color: white;
            background: ${this.getNotificationColor(type)};
            box-shadow: 0 4px 6px rgba(0, 0, 0, 0.1);
            transform: translateX(100%);
            transition: transform 0.3s ease;
        `;
        
        notification.innerHTML = `
            <div style="display: flex; align-items: center; justify-content: space-between;">
                <span>${message}</span>
                <button onclick="this.parentElement.parentElement.remove()" style="background: none; border: none; color: white; cursor: pointer; font-size: 18px;">&times;</button>
            </div>
        `;

        container.appendChild(notification);

        // Animate in
        setTimeout(() => {
            notification.style.transform = 'translateX(0)';
        }, 100);

        // Auto remove
        if (duration > 0) {
            setTimeout(() => {
                notification.style.transform = 'translateX(100%)';
                setTimeout(() => notification.remove(), 300);
            }, duration);
        }
    }

    getNotificationColor(type) {
        const colors = {
            success: '#10b981',
            error: '#ef4444',
            warning: '#f59e0b',
            info: '#3b82f6'
        };
        return colors[type] || colors.info;
    }

    // === WEBSOCKET === //
    initWebSocket() {
        if (typeof WebSocket === 'undefined') return;

        try {
            this.ws = new WebSocket('ws://localhost:8080');
            
            this.ws.onopen = () => {
                console.log('WebSocket connected');
            };

            this.ws.onmessage = (event) => {
                const data = JSON.parse(event.data);
                this.handleWebSocketMessage(data);
            };

            this.ws.onerror = (error) => {
                console.error('WebSocket error:', error);
            };

            this.ws.onclose = () => {
                console.log('WebSocket disconnected');
                // Attempt to reconnect after 5 seconds
                setTimeout(() => this.initWebSocket(), 5000);
            };
        } catch (error) {
            console.log('WebSocket not available');
        }
    }

    handleWebSocketMessage(data) {
        switch (data.type) {
            case 'stats_update':
                this.updateStatsCards(data.stats);
                break;
            case 'notification':
                this.showNotification(data.message, data.level);
                break;
            case 'new_tenant':
                this.handleNewTenant(data.tenant);
                break;
        }
    }

    // === AUTO REFRESH === //
    startAutoRefresh() {
        // Refresh dashboard stats every 30 seconds
        setInterval(() => {
            this.loadDashboardStats();
        }, 30000);

        // Refresh activity feed every 60 seconds
        setInterval(() => {
            this.loadRecentActivity();
        }, 60000);
    }

    async loadRecentActivity() {
        try {
            const response = await fetch('/platform-admin/controllers/recent_activity.php');
            const data = await response.json();
            
            if (data.success) {
                this.updateActivityFeed(data.activities);
            }
        } catch (error) {
            console.error('Error loading activity:', error);
        }
    }

    updateActivityFeed(activities) {
        const feedContainer = document.querySelector('.activity-feed');
        if (!feedContainer) return;

        feedContainer.innerHTML = '';
        activities.forEach(activity => {
            const activityElement = document.createElement('div');
            activityElement.className = 'activity-item';
            activityElement.innerHTML = `
                <div class="activity-icon ${activity.type}">
                    <i class="${activity.icon}"></i>
                </div>
                <div class="activity-content">
                    <div class="activity-text">${activity.message}</div>
                    <div class="activity-time">${activity.time}</div>
                </div>
            `;
            feedContainer.appendChild(activityElement);
        });
    }

    // === UTILITIES === //
    initTooltips() {
        const tooltips = document.querySelectorAll('[data-tooltip]');
        tooltips.forEach(element => {
            element.addEventListener('mouseenter', this.showTooltip.bind(this));
            element.addEventListener('mouseleave', this.hideTooltip.bind(this));
        });
    }

    showTooltip(e) {
        const element = e.target;
        const text = element.dataset.tooltip;
        
        const tooltip = document.createElement('div');
        tooltip.className = 'tooltip';
        tooltip.textContent = text;
        tooltip.style.cssText = `
            position: absolute;
            background: #1f2937;
            color: white;
            padding: 8px 12px;
            border-radius: 6px;
            font-size: 12px;
            z-index: 10000;
            pointer-events: none;
        `;
        
        document.body.appendChild(tooltip);
        
        const rect = element.getBoundingClientRect();
        tooltip.style.top = (rect.top - tooltip.offsetHeight - 8) + 'px';
        tooltip.style.left = (rect.left + rect.width / 2 - tooltip.offsetWidth / 2) + 'px';
        
        element._tooltip = tooltip;
    }

    hideTooltip(e) {
        const element = e.target;
        if (element._tooltip) {
            element._tooltip.remove();
            element._tooltip = null;
        }
    }

    initModals() {
        const modalTriggers = document.querySelectorAll('[data-modal]');
        modalTriggers.forEach(trigger => {
            trigger.addEventListener('click', this.openModal.bind(this));
        });

        const modalCloses = document.querySelectorAll('.modal-close');
        modalCloses.forEach(close => {
            close.addEventListener('click', this.closeModal.bind(this));
        });
    }

    openModal(e) {
        e.preventDefault();
        const modalId = e.target.dataset.modal;
        const modal = document.getElementById(modalId);
        if (modal) {
            modal.classList.add('active');
            document.body.style.overflow = 'hidden';
        }
    }

    closeModal(e) {
        const modal = e.target.closest('.modal');
        if (modal) {
            modal.classList.remove('active');
            document.body.style.overflow = '';
        }
    }

    // === SYSTEM STATUS === //
    async loadSystemStatus() {
        try {
            const response = await fetch('/platform-admin/controllers/system_status.php');
            const data = await response.json();
            
            if (data.success) {
                this.updateSystemStatus(data.status);
            }
        } catch (error) {
            console.error('Error loading system status:', error);
        }
    }

    updateSystemStatus(status) {
        const statusIndicators = {
            'database-status': status.database,
            'storage-status': status.storage,
            'email-status': status.email,
            'payment-status': status.payment
        };

        Object.entries(statusIndicators).forEach(([id, isHealthy]) => {
            const element = document.getElementById(id);
            if (element) {
                element.className = `status-indicator ${isHealthy ? 'healthy' : 'unhealthy'}`;
                element.title = isHealthy ? 'Operational' : 'Issues detected';
            }
        });
    }
}

// === UTILITY FUNCTIONS === //
function formatCurrency(amount) {
    return new Intl.NumberFormat('en-US', {
        style: 'currency',
        currency: 'USD'
    }).format(amount);
}

function formatDate(date) {
    return new Intl.DateTimeFormat('en-US', {
        year: 'numeric',
        month: 'short',
        day: 'numeric',
        hour: '2-digit',
        minute: '2-digit'
    }).format(new Date(date));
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

// === INITIALIZATION === //
document.addEventListener('DOMContentLoaded', () => {
    window.platformAdmin = new PlatformAdmin();
});

// Export for external use
if (typeof module !== 'undefined' && module.exports) {
    module.exports = PlatformAdmin;
}