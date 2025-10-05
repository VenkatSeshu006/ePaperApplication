/**
 * Platform Admin Utilities
 * Additional JavaScript utilities and helpers
 */

// === DATA MANAGEMENT UTILITIES === //
class DataManager {
    constructor() {
        this.cache = new Map();
        this.apiBase = '/platform-admin/controllers/';
    }

    async get(endpoint, useCache = true) {
        if (useCache && this.cache.has(endpoint)) {
            return this.cache.get(endpoint);
        }

        try {
            const response = await fetch(this.apiBase + endpoint);
            const data = await response.json();
            
            if (useCache) {
                this.cache.set(endpoint, data);
                // Auto-expire cache after 5 minutes
                setTimeout(() => this.cache.delete(endpoint), 300000);
            }
            
            return data;
        } catch (error) {
            console.error('API Error:', error);
            throw error;
        }
    }

    async post(endpoint, data) {
        try {
            const response = await fetch(this.apiBase + endpoint, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-Requested-With': 'XMLHttpRequest'
                },
                body: JSON.stringify(data)
            });
            
            return await response.json();
        } catch (error) {
            console.error('API Error:', error);
            throw error;
        }
    }

    clearCache() {
        this.cache.clear();
    }
}

// === LOCAL STORAGE MANAGER === //
class StorageManager {
    static set(key, value, expiry = null) {
        const item = {
            value: value,
            timestamp: Date.now(),
            expiry: expiry
        };
        
        try {
            localStorage.setItem(key, JSON.stringify(item));
        } catch (error) {
            console.warn('localStorage not available:', error);
        }
    }

    static get(key) {
        try {
            const itemStr = localStorage.getItem(key);
            if (!itemStr) return null;
            
            const item = JSON.parse(itemStr);
            
            // Check if expired
            if (item.expiry && Date.now() > item.timestamp + item.expiry) {
                localStorage.removeItem(key);
                return null;
            }
            
            return item.value;
        } catch (error) {
            console.warn('Error reading from localStorage:', error);
            return null;
        }
    }

    static remove(key) {
        try {
            localStorage.removeItem(key);
        } catch (error) {
            console.warn('Error removing from localStorage:', error);
        }
    }

    static clear() {
        try {
            localStorage.clear();
        } catch (error) {
            console.warn('Error clearing localStorage:', error);
        }
    }
}

// === FORM VALIDATION === //
class FormValidator {
    constructor(form, rules) {
        this.form = form;
        this.rules = rules;
        this.errors = {};
        this.bindEvents();
    }

    bindEvents() {
        this.form.addEventListener('submit', (e) => {
            if (!this.validate()) {
                e.preventDefault();
                this.showErrors();
            }
        });

        // Real-time validation
        Object.keys(this.rules).forEach(fieldName => {
            const field = this.form.querySelector(`[name="${fieldName}"]`);
            if (field) {
                field.addEventListener('blur', () => this.validateField(fieldName));
                field.addEventListener('input', () => this.clearFieldError(fieldName));
            }
        });
    }

    validate() {
        this.errors = {};
        
        Object.keys(this.rules).forEach(fieldName => {
            this.validateField(fieldName);
        });

        return Object.keys(this.errors).length === 0;
    }

    validateField(fieldName) {
        const field = this.form.querySelector(`[name="${fieldName}"]`);
        const rules = this.rules[fieldName];
        const value = field ? field.value.trim() : '';

        rules.forEach(rule => {
            if (typeof rule === 'string') {
                // Built-in rules
                switch (rule) {
                    case 'required':
                        if (!value) {
                            this.addError(fieldName, `${fieldName} is required`);
                        }
                        break;
                    case 'email':
                        if (value && !this.isValidEmail(value)) {
                            this.addError(fieldName, 'Please enter a valid email address');
                        }
                        break;
                    case 'url':
                        if (value && !this.isValidUrl(value)) {
                            this.addError(fieldName, 'Please enter a valid URL');
                        }
                        break;
                }
            } else if (typeof rule === 'object') {
                // Custom rules
                if (rule.min && value.length < rule.min) {
                    this.addError(fieldName, `${fieldName} must be at least ${rule.min} characters`);
                }
                if (rule.max && value.length > rule.max) {
                    this.addError(fieldName, `${fieldName} must be no more than ${rule.max} characters`);
                }
                if (rule.pattern && !rule.pattern.test(value)) {
                    this.addError(fieldName, rule.message || `${fieldName} format is invalid`);
                }
                if (rule.custom && !rule.custom(value)) {
                    this.addError(fieldName, rule.message || `${fieldName} is invalid`);
                }
            }
        });
    }

    addError(field, message) {
        if (!this.errors[field]) {
            this.errors[field] = [];
        }
        this.errors[field].push(message);
    }

    clearFieldError(fieldName) {
        delete this.errors[fieldName];
        const errorElement = this.form.querySelector(`.error-${fieldName}`);
        if (errorElement) {
            errorElement.remove();
        }
        
        const field = this.form.querySelector(`[name="${fieldName}"]`);
        if (field) {
            field.classList.remove('error');
        }
    }

    showErrors() {
        // Clear previous errors
        this.form.querySelectorAll('.field-error').forEach(el => el.remove());
        this.form.querySelectorAll('.error').forEach(el => el.classList.remove('error'));

        Object.keys(this.errors).forEach(fieldName => {
            const field = this.form.querySelector(`[name="${fieldName}"]`);
            if (field) {
                field.classList.add('error');
                
                const errorDiv = document.createElement('div');
                errorDiv.className = `field-error error-${fieldName}`;
                errorDiv.style.cssText = 'color: #ef4444; font-size: 0.875rem; margin-top: 0.25rem;';
                errorDiv.textContent = this.errors[fieldName][0];
                
                field.parentNode.insertBefore(errorDiv, field.nextSibling);
            }
        });
    }

    isValidEmail(email) {
        return /^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(email);
    }

    isValidUrl(url) {
        try {
            new URL(url);
            return true;
        } catch {
            return false;
        }
    }
}

// === MODAL MANAGER === //
class ModalManager {
    constructor() {
        this.activeModal = null;
        this.bindEvents();
    }

    bindEvents() {
        document.addEventListener('click', (e) => {
            if (e.target.matches('[data-modal-trigger]')) {
                e.preventDefault();
                this.open(e.target.dataset.modalTrigger);
            }
            
            if (e.target.matches('.modal-backdrop') || e.target.matches('[data-modal-close]')) {
                this.close();
            }
        });

        document.addEventListener('keydown', (e) => {
            if (e.key === 'Escape' && this.activeModal) {
                this.close();
            }
        });
    }

    open(modalId) {
        const modal = document.getElementById(modalId);
        if (!modal) return;

        this.activeModal = modal;
        modal.classList.add('active');
        document.body.classList.add('modal-open');
        
        // Focus management
        const firstFocusable = modal.querySelector('input, button, select, textarea, [tabindex]:not([tabindex="-1"])');
        if (firstFocusable) {
            firstFocusable.focus();
        }
    }

    close() {
        if (!this.activeModal) return;

        this.activeModal.classList.remove('active');
        document.body.classList.remove('modal-open');
        this.activeModal = null;
    }

    create(options) {
        const modal = document.createElement('div');
        modal.className = 'modal';
        modal.innerHTML = `
            <div class="modal-backdrop"></div>
            <div class="modal-content" style="max-width: ${options.width || '500px'};">
                <div class="modal-header">
                    <h3>${options.title || 'Modal'}</h3>
                    <button class="modal-close" data-modal-close>&times;</button>
                </div>
                <div class="modal-body">
                    ${options.content || ''}
                </div>
                ${options.footer ? `<div class="modal-footer">${options.footer}</div>` : ''}
            </div>
        `;

        document.body.appendChild(modal);
        return modal;
    }
}

// === PROGRESS TRACKER === //
class ProgressTracker {
    constructor(container) {
        this.container = container;
        this.steps = [];
        this.currentStep = 0;
    }

    addStep(step) {
        this.steps.push(step);
        this.render();
    }

    setCurrentStep(index) {
        this.currentStep = index;
        this.render();
    }

    nextStep() {
        if (this.currentStep < this.steps.length - 1) {
            this.currentStep++;
            this.render();
        }
    }

    prevStep() {
        if (this.currentStep > 0) {
            this.currentStep--;
            this.render();
        }
    }

    render() {
        this.container.innerHTML = '';
        
        const progressBar = document.createElement('div');
        progressBar.className = 'progress-bar';
        progressBar.style.cssText = 'display: flex; align-items: center; margin-bottom: 2rem;';

        this.steps.forEach((step, index) => {
            const stepElement = document.createElement('div');
            stepElement.className = 'progress-step';
            stepElement.style.cssText = `
                display: flex;
                align-items: center;
                flex: 1;
                ${index > 0 ? 'margin-left: 1rem;' : ''}
            `;

            const stepNumber = document.createElement('div');
            stepNumber.style.cssText = `
                width: 32px;
                height: 32px;
                border-radius: 50%;
                display: flex;
                align-items: center;
                justify-content: center;
                font-weight: 600;
                font-size: 0.875rem;
                ${index <= this.currentStep ? 
                    'background: #667eea; color: white;' : 
                    'background: #e5e7eb; color: #6b7280;'
                }
            `;
            stepNumber.textContent = index + 1;

            const stepLabel = document.createElement('span');
            stepLabel.style.cssText = `
                margin-left: 0.5rem;
                font-size: 0.875rem;
                ${index <= this.currentStep ? 'color: #1f2937;' : 'color: #6b7280;'}
            `;
            stepLabel.textContent = step.label;

            stepElement.appendChild(stepNumber);
            stepElement.appendChild(stepLabel);

            if (index < this.steps.length - 1) {
                const connector = document.createElement('div');
                connector.style.cssText = `
                    flex: 1;
                    height: 2px;
                    margin: 0 1rem;
                    ${index < this.currentStep ? 
                        'background: #667eea;' : 
                        'background: #e5e7eb;'
                    }
                `;
                stepElement.appendChild(connector);
            }

            progressBar.appendChild(stepElement);
        });

        this.container.appendChild(progressBar);
    }
}

// === FILE UPLOAD MANAGER === //
class FileUploadManager {
    constructor(input, options = {}) {
        this.input = input;
        this.options = {
            maxSize: options.maxSize || 10 * 1024 * 1024, // 10MB
            allowedTypes: options.allowedTypes || ['image/*', 'application/pdf'],
            multiple: options.multiple || false,
            onProgress: options.onProgress || (() => {}),
            onComplete: options.onComplete || (() => {}),
            onError: options.onError || (() => {})
        };
        
        this.bindEvents();
    }

    bindEvents() {
        this.input.addEventListener('change', (e) => {
            this.handleFiles(e.target.files);
        });

        // Drag and drop support
        const dropZone = this.input.closest('.file-drop-zone');
        if (dropZone) {
            dropZone.addEventListener('dragover', (e) => {
                e.preventDefault();
                dropZone.classList.add('drag-over');
            });

            dropZone.addEventListener('dragleave', () => {
                dropZone.classList.remove('drag-over');
            });

            dropZone.addEventListener('drop', (e) => {
                e.preventDefault();
                dropZone.classList.remove('drag-over');
                this.handleFiles(e.dataTransfer.files);
            });
        }
    }

    handleFiles(files) {
        const fileArray = Array.from(files);
        
        if (!this.options.multiple && fileArray.length > 1) {
            this.options.onError('Only one file is allowed');
            return;
        }

        fileArray.forEach(file => {
            if (!this.validateFile(file)) return;
            this.uploadFile(file);
        });
    }

    validateFile(file) {
        if (file.size > this.options.maxSize) {
            this.options.onError(`File ${file.name} is too large. Maximum size is ${this.formatBytes(this.options.maxSize)}`);
            return false;
        }

        const isValidType = this.options.allowedTypes.some(type => {
            if (type.endsWith('/*')) {
                return file.type.startsWith(type.slice(0, -1));
            }
            return file.type === type;
        });

        if (!isValidType) {
            this.options.onError(`File ${file.name} has an invalid type`);
            return false;
        }

        return true;
    }

    async uploadFile(file) {
        const formData = new FormData();
        formData.append('file', file);

        try {
            const xhr = new XMLHttpRequest();
            
            xhr.upload.addEventListener('progress', (e) => {
                if (e.lengthComputable) {
                    const percentComplete = (e.loaded / e.total) * 100;
                    this.options.onProgress(percentComplete, file);
                }
            });

            xhr.addEventListener('load', () => {
                if (xhr.status === 200) {
                    const response = JSON.parse(xhr.responseText);
                    this.options.onComplete(response, file);
                } else {
                    this.options.onError(`Upload failed for ${file.name}`);
                }
            });

            xhr.addEventListener('error', () => {
                this.options.onError(`Upload failed for ${file.name}`);
            });

            xhr.open('POST', '/platform-admin/controllers/upload.php');
            xhr.send(formData);

        } catch (error) {
            this.options.onError(`Upload failed for ${file.name}: ${error.message}`);
        }
    }

    formatBytes(bytes) {
        if (bytes === 0) return '0 Bytes';
        const k = 1024;
        const sizes = ['Bytes', 'KB', 'MB', 'GB'];
        const i = Math.floor(Math.log(bytes) / Math.log(k));
        return parseFloat((bytes / Math.pow(k, i)).toFixed(2)) + ' ' + sizes[i];
    }
}

// === EXPORT UTILITIES === //
class ExportManager {
    static async exportToCSV(data, filename = 'export.csv') {
        const csv = this.arrayToCSV(data);
        this.downloadFile(csv, filename, 'text/csv');
    }

    static async exportToJSON(data, filename = 'export.json') {
        const json = JSON.stringify(data, null, 2);
        this.downloadFile(json, filename, 'application/json');
    }

    static arrayToCSV(data) {
        if (!data.length) return '';
        
        const headers = Object.keys(data[0]);
        const csvContent = [
            headers.join(','),
            ...data.map(row => 
                headers.map(header => {
                    const value = row[header];
                    return typeof value === 'string' && value.includes(',') 
                        ? `"${value.replace(/"/g, '""')}"` 
                        : value;
                }).join(',')
            )
        ].join('\n');

        return csvContent;
    }

    static downloadFile(content, filename, mimeType) {
        const blob = new Blob([content], { type: mimeType });
        const url = window.URL.createObjectURL(blob);
        
        const link = document.createElement('a');
        link.href = url;
        link.download = filename;
        link.style.display = 'none';
        
        document.body.appendChild(link);
        link.click();
        document.body.removeChild(link);
        
        window.URL.revokeObjectURL(url);
    }
}

// === INITIALIZE UTILITIES === //
document.addEventListener('DOMContentLoaded', () => {
    // Initialize global instances
    window.dataManager = new DataManager();
    window.modalManager = new ModalManager();
    
    // Auto-initialize file uploads
    document.querySelectorAll('.file-upload').forEach(input => {
        new FileUploadManager(input);
    });
    
    // Auto-initialize form validation
    document.querySelectorAll('form[data-validate]').forEach(form => {
        const rules = JSON.parse(form.dataset.validate || '{}');
        new FormValidator(form, rules);
    });
});

// Export for external use
if (typeof module !== 'undefined' && module.exports) {
    module.exports = {
        DataManager,
        StorageManager,
        FormValidator,
        ModalManager,
        ProgressTracker,
        FileUploadManager,
        ExportManager
    };
}