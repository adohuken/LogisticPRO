/**
 * Theme Manager for LogisticPRO
 * Handles dark/light mode toggling and persistence
 */
const ThemeManager = {
    init() {
        // Check local storage or system preference
        const storedTheme = localStorage.getItem('theme');
        if (storedTheme) {
            this.setTheme(storedTheme);
        } else if (window.matchMedia('(prefers-color-scheme: dark)').matches) {
            this.setTheme('dark');
        }

        // Add event listener to toggles
        document.addEventListener('DOMContentLoaded', () => {
            const toggles = document.querySelectorAll('.theme-toggle');
            toggles.forEach(btn => {
                btn.addEventListener('click', () => this.toggle());
            });
            this.updateIcon();
        });
    },

    toggle() {
        const current = document.documentElement.getAttribute('data-theme');
        const next = current === 'dark' ? 'light' : 'dark';
        this.setTheme(next);
    },

    setTheme(theme) {
        document.documentElement.setAttribute('data-theme', theme);
        localStorage.setItem('theme', theme);
        this.updateIcon();
    },

    updateIcon() {
        const theme = document.documentElement.getAttribute('data-theme');
        const icon = theme === 'dark' ? 'bi-sun-fill' : 'bi-moon-stars-fill';
        
        const toggles = document.querySelectorAll('.theme-toggle i');
        toggles.forEach(i => {
            i.className = `bi ${icon}`;
        });
    }
};

ThemeManager.init();
