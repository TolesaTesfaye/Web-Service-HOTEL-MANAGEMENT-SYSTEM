/**
 * LUXESTAY Sidebar Component
 * Handles sidebar toggle, mobile navigation, and active states
 */

class Sidebar {
    constructor() {
        this.sidebar = document.querySelector('.sidebar');
        this.toggleBtn = document.querySelector('.topbar-toggle');
        this.sidebarToggleBtn = document.querySelector('.sidebar-toggle-btn');
        this.backdrop = document.querySelector('.sidebar-backdrop');
        this.sidebarLinks = document.querySelectorAll('.sidebar-nav-item');
        
        if (this.sidebar) {
            this.init();
        }
    }

    init() {
        // Toggle sidebar on button click (topbar)
        this.toggleBtn?.addEventListener('click', () => this.toggle());
        
        // Toggle sidebar on button click (sidebar itself)
        this.sidebarToggleBtn?.addEventListener('click', () => this.toggle());

        // Close sidebar when clicking backdrop (mobile)
        this.backdrop?.addEventListener('click', () => this.close());

        // Set active link based on current page
        this.setActiveLink();

        // Handle window resize
        window.addEventListener('resize', () => this.handleResize());
        
        // Initial resize check
        this.handleResize();
    }

    /**
     * Toggle sidebar
     */
    toggle() {
        if (window.innerWidth <= 1024) {
            // Mobile: slide in/out
            this.sidebar.classList.toggle('active');
            this.backdrop?.classList.toggle('active');
            document.body.style.overflow = this.sidebar.classList.contains('active') ? 'hidden' : '';
        } else {
            // Desktop: collapse/expand
            this.sidebar.classList.toggle('collapsed');
            document.body.classList.toggle('sidebar-collapsed', this.sidebar.classList.contains('collapsed'));
            // Save state to localStorage
            localStorage.setItem('sidebarCollapsed', this.sidebar.classList.contains('collapsed'));
        }
    }

    /**
     * Close sidebar (mobile)
     */
    close() {
        this.sidebar.classList.remove('active');
        this.backdrop?.classList.remove('active');
        document.body.style.overflow = '';
    }

    /**
     * Open sidebar (mobile)
     */
    open() {
        this.sidebar.classList.add('active');
        this.backdrop?.classList.add('active');
        document.body.style.overflow = 'hidden';
    }

    /**
     * Handle window resize
     */
    handleResize() {
        if (window.innerWidth > 1024) {
            // Desktop: remove mobile classes
            this.sidebar.classList.remove('active');
            this.backdrop?.classList.remove('active');
            document.body.style.overflow = '';
            
            // Restore collapsed state from localStorage
            const collapsed = localStorage.getItem('sidebarCollapsed') === 'true';
            if (collapsed) {
                this.sidebar.classList.add('collapsed');
                document.body.classList.add('sidebar-collapsed');
            }
        } else {
            // Mobile: remove collapsed class
            this.sidebar.classList.remove('collapsed');
            document.body.classList.remove('sidebar-collapsed');
        }
    }

    /**
     * Set active navigation link based on current page
     */
    setActiveLink() {
        const currentPath = window.location.pathname;
        
        this.sidebarLinks.forEach(link => {
            const href = link.getAttribute('href');
            
            // Remove active class from all
            link.classList.remove('active');
            
            // Add active to current page
            if (href && currentPath.includes(href)) {
                link.classList.add('active');
            }
        });
    }

    /**
     * Highlight specific nav item programmatically
     */
    setActive(itemId) {
        this.sidebarLinks.forEach(link => {
            link.classList.remove('active');
            if (link.getAttribute('data-nav-id') === itemId) {
                link.classList.add('active');
            }
        });
    }
}

// Initialize sidebar on DOM load
document.addEventListener('DOMContentLoaded', () => {
    new Sidebar();
});
