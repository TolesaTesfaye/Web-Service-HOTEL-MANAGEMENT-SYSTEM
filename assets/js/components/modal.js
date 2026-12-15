/**
 * LUXESTAY Modal System
 * Accessible and responsive modal dialogs
 */

class Modal {
    constructor(modalId) {
        this.modal = document.getElementById(modalId);
        this.backdrop = this.modal?.querySelector('.modal-backdrop');
        this.dialog = this.modal?.querySelector('.modal-dialog');
        this.closeButtons = this.modal?.querySelectorAll('[data-dismiss="modal"]');
        
        if (this.modal) {
            this.init();
        }
    }

    init() {
        // Close button handlers
        this.closeButtons?.forEach(btn => {
            btn.addEventListener('click', () => this.hide());
        });

        // Backdrop click to close
        this.backdrop?.addEventListener('click', (e) => {
            if (e.target === this.backdrop) {
                this.hide();
            }
        });

        // ESC key to close
        document.addEventListener('keydown', (e) => {
            if (e.key === 'Escape' && this.modal.classList.contains('active')) {
                this.hide();
            }
        });

        // Prevent backdrop clicks from closing when clicking inside dialog
        this.dialog?.addEventListener('click', (e) => {
            e.stopPropagation();
        });
    }

    /**
     * Show modal
     */
    show() {
        this.modal.classList.add('active');
        this.backdrop?.classList.add('active');
        document.body.style.overflow = 'hidden';
        
        // Focus trap
        this.focusFirst();
    }

    /**
     * Hide modal
     */
    hide() {
        this.modal.classList.remove('active');
        this.backdrop?.classList.remove('active');
        document.body.style.overflow = '';
    }

    /**
     * Focus first focusable element
     */
    focusFirst() {
        const focusable = this.dialog.querySelectorAll(
            'button, [href], input, select, textarea, [tabindex]:not([tabindex="-1"])'
        );
        if (focusable.length > 0) {
            focusable[0].focus();
        }
    }

    /**
     * Set modal content
     */
    setContent(html) {
        const body = this.modal.querySelector('.modal-body');
        if (body) {
            body.innerHTML = html;
        }
    }

    /**
     * Set modal title
     */
    setTitle(title) {
        const titleEl = this.modal.querySelector('.modal-title');
        if (titleEl) {
            titleEl.textContent = title;
        }
    }

    /**
     * Static method to create confirmation modal
     */
    static confirm(options = {}) {
        const {
            title = 'Confirm Action',
            message = 'Are you sure?',
            confirmText = 'Confirm',
            cancelText = 'Cancel',
            type = 'warning',
            onConfirm = () => {},
            onCancel = () => {}
        } = options;

        // Create modal HTML
        const modalHtml = `
            <div class="modal-backdrop"></div>
            <div class="modal-dialog">
                <div class="modal-body" style="text-align: center;">
                    <div class="modal-confirm-icon ${type}">
                        ${type === 'warning' ? '⚠' : type === 'danger' ? '✕' : '✓'}
                    </div>
                    <h3 class="modal-confirm-title">${title}</h3>
                    <p class="modal-confirm-text">${message}</p>
                </div>
                <div class="modal-footer">
                    <button class="btn btn-secondary" data-action="cancel">${cancelText}</button>
                    <button class="btn btn-${type === 'danger' ? 'danger' : 'primary'}" data-action="confirm">${confirmText}</button>
                </div>
            </div>
        `;

        // Create modal element
        const modalEl = document.createElement('div');
        modalEl.className = 'modal modal-confirm active';
        modalEl.innerHTML = modalHtml;
        document.body.appendChild(modalEl);

        // Prevent body scroll
        document.body.style.overflow = 'hidden';

        // Show backdrop
        const backdrop = modalEl.querySelector('.modal-backdrop');
        backdrop.classList.add('active');

        // Handle confirm
        const confirmBtn = modalEl.querySelector('[data-action="confirm"]');
        confirmBtn.addEventListener('click', () => {
            onConfirm();
            document.body.removeChild(modalEl);
            document.body.style.overflow = '';
        });

        // Handle cancel
        const cancelBtn = modalEl.querySelector('[data-action="cancel"]');
        cancelBtn.addEventListener('click', () => {
            onCancel();
            document.body.removeChild(modalEl);
            document.body.style.overflow = '';
        });

        // Handle backdrop click
        backdrop.addEventListener('click', () => {
            onCancel();
            document.body.removeChild(modalEl);
            document.body.style.overflow = '';
        });

        // ESC key
        const handleEscape = (e) => {
            if (e.key === 'Escape') {
                onCancel();
                document.body.removeChild(modalEl);
                document.body.style.overflow = '';
                document.removeEventListener('keydown', handleEscape);
            }
        };
        document.addEventListener('keydown', handleEscape);
    }
}

// Initialize all modals on page load
document.addEventListener('DOMContentLoaded', () => {
    document.querySelectorAll('[data-toggle="modal"]').forEach(trigger => {
        trigger.addEventListener('click', (e) => {
            e.preventDefault();
            const targetId = trigger.getAttribute('data-target');
            if (targetId) {
                const modal = new Modal(targetId.replace('#', ''));
                modal.show();
            }
        });
    });
});
