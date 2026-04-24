// ─── THEME SYSTEM ───────────────────────────────────────────
// User  theme key: 'theme_user'
// Provider theme key: 'theme_provider'
// Role is set via <body data-role="user|provider">
// ────────────────────────────────────────────────────────────

(function () {
    const role = document.body.getAttribute('data-role');
    if (!role) return; // only apply on user/provider pages
    const key = 'theme_' + role;
    if (localStorage.getItem(key) === 'light') {
        document.body.classList.add('light-mode');
    }
})();

function toggleTheme() {
    const role = document.body.getAttribute('data-role');
    if (!role) return;
    const key = 'theme_' + role;
    const isLight = document.body.classList.toggle('light-mode');
    localStorage.setItem(key, isLight ? 'light' : 'dark');
    updateToggleBtn(isLight);
}

function updateToggleBtn(isLight) {
    const btn = document.getElementById('themeToggleBtn');
    if (btn) btn.innerHTML = isLight ? '🌙' : '☀️';
}

document.addEventListener('DOMContentLoaded', function () {
    const role = document.body.getAttribute('data-role');
    if (!role) return;
    const key = 'theme_' + role;
    updateToggleBtn(localStorage.getItem(key) === 'light');
});
