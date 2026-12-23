/**
 * LUXESTAY Dropdown Component
 * Handles dropdown menus and user interactions
 */

class Dropdown {
    constructor() {
        this.dropdowns = document.querySelectorAll('.dropdown');
        this.activeDropdown = null;
        
        if (this.dropdowns.length > 0) {
            this.init();
        }
    }

    init() {
        // Add click handlers to all dropdown toggles
        this.dropdowns.forEach(dropdown => {
            const toggle = dropdown.querySelector('[data-toggle="dropdown"]');
            
            if (toggle) {
                toggle.addEventListener('click', (e) => {
                    e.stopPropagation();
                    this.toggle(dropdown);
                });
            }
        });

        // Close dropdown when clicking outside
        document.addEventListener('click', (e) => {
            if (this.activeDropdown && !this.activeDropdown.contains(e.target)) {
                this.close(this.activeDropdown);
            }
        });

        // Close dropdown on escape key
        document.addEventListener('keydown', (e) => {
            if (e.key === 'Escape' && this.activeDropdown) {
                this.close(this.activeDropdown);
            }
        });

        // Close dropdown when clicking a dropdown item
        this.dropdowns.forEach(dropdown => {
            const items = dropdown.querySelectorAll('.dropdown-item');
            items.forEach(item => {
                item.addEventListener('click', () => {
                    // Don't close if it's a submenu or has nested content
                    if (!item.classList.contains('has-submenu')) {
                        this.close(dropdown);
                    }
                });
            });
        });
    }

    /**
     * Toggle dropdown
     */
    toggle(dropdown) {
        if (dropdown.classList.contains('active')) {
            this.close(dropdown);
        } else {
            // Close any open dropdowns first
            if (this.activeDropdown) {
                this.close(this.activeDropdown);
            }
            this.open(dropdown);
        }
    }

    /**
     * Open dropdown
     */
    open(dropdown) {
        const menu = dropdown.querySelector('.dropdown-menu');
        dropdown.classList.add('active');
        menu?.classList.add('active');
        this.activeDropdown = dropdown;
        
        // Emit custom event
        dropdown.dispatchEvent(new CustomEvent('dropdown:open', {
            detail: { dropdown }
        }));
    }

    /**
     * Close dropdown
     */
    close(dropdown) {
        const menu = dropdown.querySelector('.dropdown-menu');
        dropdown.classList.remove('active');
        menu?.classList.remove('active');
        if (this.activeDropdown === dropdown) {
            this.activeDropdown = null;
        }
        
        // Emit custom event
        dropdown.dispatchEvent(new CustomEvent('dropdown:close', {
            detail: { dropdown }
        }));
    }

    /**
     * Close all dropdowns
     */
    closeAll() {
        this.dropdowns.forEach(dropdown => {
            this.close(dropdown);
        });
    }
}

// Initialize dropdown on DOM load
document.addEventListener('DOMContentLoaded', () => {
    window.dropdownManager = new Dropdown();
});

// Export for manual initialization if needed
if (typeof module !== 'undefined' && module.exports) {
    module.exports = Dropdown;
}
