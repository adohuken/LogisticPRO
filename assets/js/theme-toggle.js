/**
 * Theme Toggle - LogisticPRO
 * Script para cambiar entre tema claro y oscuro
 */
(function() {
    'use strict';

    // Obtener tema guardado o usar preferencia del sistema
    function getPreferredTheme() {
        const savedTheme = localStorage.getItem('logistic-theme');
        if (savedTheme) {
            return savedTheme;
        }
        // Usar preferencia del sistema
        return window.matchMedia('(prefers-color-scheme: dark)').matches ? 'dark' : 'light';
    }

    // Aplicar tema
    function setTheme(theme) {
        document.documentElement.setAttribute('data-theme', theme);
        localStorage.setItem('logistic-theme', theme);
        updateToggleButton(theme);
    }

    // Actualizar icono del botón
    function updateToggleButton(theme) {
        const toggleBtn = document.getElementById('themeToggle');
        if (toggleBtn) {
            toggleBtn.innerHTML = theme === 'dark' 
                ? '<i class="bi bi-sun-fill"></i>' 
                : '<i class="bi bi-moon-fill"></i>';
            toggleBtn.title = theme === 'dark' ? 'Cambiar a tema claro' : 'Cambiar a tema oscuro';
        }
    }

    // Alternar tema
    function toggleTheme() {
        const currentTheme = document.documentElement.getAttribute('data-theme') || 'light';
        const newTheme = currentTheme === 'dark' ? 'light' : 'dark';
        setTheme(newTheme);
    }

    // Crear botón de toggle
    function createToggleButton() {
        const btn = document.createElement('button');
        btn.id = 'themeToggle';
        btn.className = 'theme-toggle';
        btn.onclick = toggleTheme;
        document.body.appendChild(btn);
        
        // Actualizar icono inicial
        const currentTheme = document.documentElement.getAttribute('data-theme') || 'light';
        updateToggleButton(currentTheme);
    }

    // Inicializar al cargar
    function init() {
        // Aplicar tema guardado inmediatamente
        const theme = getPreferredTheme();
        setTheme(theme);

        // Crear botón cuando DOM esté listo
        if (document.readyState === 'loading') {
            document.addEventListener('DOMContentLoaded', createToggleButton);
        } else {
            createToggleButton();
        }
    }

    // Ejecutar
    init();

    // Escuchar cambios en preferencia del sistema
    window.matchMedia('(prefers-color-scheme: dark)').addEventListener('change', e => {
        if (!localStorage.getItem('logistic-theme')) {
            setTheme(e.matches ? 'dark' : 'light');
        }
    });

})();
