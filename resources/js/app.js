// Garés Frontend Core JS

document.addEventListener('DOMContentLoaded', () => {
    window.toggleDashboardSidebar = function(sidebarId) {
        const sidebar = document.getElementById(sidebarId);
        if (sidebar) sidebar.classList.toggle('mobile-sidebar-open');
    };

    // -------------------------------------------------------------
    // 1. Floating Bottom Navbar: Show / Hide Tenggelam Controller
    // -------------------------------------------------------------
    const floatingNav = document.getElementById('floating-bottom-nav');
    const dockHandle = document.getElementById('floating-navbar-dock');

    window.hideFloatingNavbar = function() {
        if (floatingNav) floatingNav.classList.add('floating-navbar-hidden');
        if (dockHandle) dockHandle.classList.remove('dock-hidden');
    };

    window.showFloatingNavbar = function() {
        if (floatingNav) floatingNav.classList.remove('floating-navbar-hidden');
        if (dockHandle) dockHandle.classList.add('dock-hidden');
    };

    if (floatingNav && dockHandle) {
        let lastScrollY = window.scrollY;
        let isInputFocused = false;

        const handleScroll = () => {
            if (isInputFocused) return;

            const currentScrollY = window.scrollY;
            // Scroll ke bawah lebih dari 60px -> masuk mode hide
            if (currentScrollY > lastScrollY && currentScrollY > 70) {
                window.hideFloatingNavbar();
            } else if (currentScrollY < lastScrollY - 15) {
                // Scroll ke atas -> munculkan kembali
                window.showFloatingNavbar();
            }
            lastScrollY = currentScrollY;
        };

        window.addEventListener('scroll', handleScroll, { passive: true });

        // Sembunyikan saat fokus input
        const formInputs = document.querySelectorAll('input, textarea, select');
        formInputs.forEach((input) => {
            input.addEventListener('focus', () => {
                isInputFocused = true;
                window.hideFloatingNavbar();
            });
            input.addEventListener('blur', () => {
                isInputFocused = false;
                setTimeout(() => {
                    // Jangan show jika sedang memilih court slot yang menampilkan dynamic action bar
                    const actionBar = document.getElementById('dynamic-action-bar');
                    if (!actionBar || actionBar.classList.contains('hidden')) {
                        window.showFloatingNavbar();
                    }
                }, 150);
            });
        });
    }

    // -------------------------------------------------------------
    // 2. Top Header Profile Dropdown Controller
    // -------------------------------------------------------------
    const profileBtn = document.getElementById('top-profile-button');
    const profileDropdown = document.getElementById('top-profile-dropdown');

    window.toggleTopProfileDropdown = function(event) {
        if (event) event.stopPropagation();
        if (profileDropdown) {
            profileDropdown.classList.toggle('hidden');
        }
    };

    // Close profile dropdown when clicking outside
    document.addEventListener('click', (e) => {
        if (profileDropdown && !profileDropdown.classList.contains('hidden')) {
            const container = document.getElementById('top-profile-container');
            if (container && !container.contains(e.target)) {
                profileDropdown.classList.add('hidden');
            }
        }
    });

    // -------------------------------------------------------------
    // 3. Password Visibility Toggle (Show / Hide Mata)
    // -------------------------------------------------------------
    window.togglePasswordVisibility = function(inputId, btn) {
        const input = document.getElementById(inputId);
        if (!input) return;

        const isPassword = input.type === 'password';
        input.type = isPassword ? 'text' : 'password';

        const icon = btn.querySelector('i');
        if (icon) {
            if (isPassword) {
                icon.className = 'ri-eye-off-line text-lg text-[#2C99D6]';
            } else {
                icon.className = 'ri-eye-line text-lg text-slate-400';
            }
        }
    };

    // -------------------------------------------------------------
    // 4. Real-Time Password Confirmation Match Validator
    // -------------------------------------------------------------
    const setupPasswordConfirmationValidation = () => {
        const confirmInputs = document.querySelectorAll('[data-password-match]');
        confirmInputs.forEach((confirmInput) => {
            const originalInputId = confirmInput.getAttribute('data-password-match');
            const originalInput = document.getElementById(originalInputId);
            const feedbackEl = document.getElementById(confirmInput.id + '-feedback');

            if (!originalInput || !feedbackEl) return;

            const validate = () => {
                const val1 = originalInput.value;
                const val2 = confirmInput.value;

                if (val2.length > 0 && val1 !== val2) {
                    feedbackEl.textContent = 'Password tidak cocok/salah';
                    feedbackEl.classList.remove('hidden');
                    confirmInput.classList.add('border-[#EB2F33]', 'focus:border-[#EB2F33]', 'focus:ring-red-100');
                    confirmInput.classList.remove('border-slate-200', 'focus:border-[#2C99D6]');
                } else {
                    feedbackEl.textContent = '';
                    feedbackEl.classList.add('hidden');
                    confirmInput.classList.remove('border-[#EB2F33]', 'focus:border-[#EB2F33]', 'focus:ring-red-100');
                    confirmInput.classList.add('border-slate-200', 'focus:border-[#2C99D6]');
                }
            };

            confirmInput.addEventListener('input', validate);
            originalInput.addEventListener('input', () => {
                if (confirmInput.value.length > 0) {
                    validate();
                }
            });
        });
    };

    setupPasswordConfirmationValidation();

    // -------------------------------------------------------------
    // 5. Real-Time Search di Top Navbar untuk Katalog Lapangan
    // -------------------------------------------------------------
    const topSearch = document.getElementById('navbar-top-search');
    if (topSearch) {
        let debounceTimer;
        topSearch.addEventListener('input', (e) => {
            const query = e.target.value.toLowerCase().trim();
            const cards = document.querySelectorAll('.grid a[href*="lapangan/"]');

            // Filter kartu di halaman secara real-time
            if (cards.length > 0) {
                let matchCount = 0;
                cards.forEach((card) => {
                    const text = card.textContent.toLowerCase();
                    if (!query || text.includes(query)) {
                        card.style.display = '';
                        matchCount++;
                    } else {
                        card.style.display = 'none';
                    }
                });
            }

            // Juga siapkan submit jika user selesai mengetik (opsional server search)
            clearTimeout(debounceTimer);
            debounceTimer = setTimeout(() => {
                // Jangan reload jika user hanya memfilter cepat di client
            }, 500);
        });

        topSearch.addEventListener('keydown', (e) => {
            if (e.key === 'Enter') {
                e.preventDefault();
                const url = new URL(window.location.href);
                if (topSearch.value.trim()) {
                    url.searchParams.set('cari', topSearch.value.trim());
                } else {
                    url.searchParams.delete('cari');
                }
                window.location.href = url.toString();
            }
        });
    }

    // -------------------------------------------------------------
    // 6. Auth Split-Screen Slider Controller
    // -------------------------------------------------------------
    const authContainer = document.getElementById('auth-container');
    if (authContainer) {
        window.setAuthMode = function(mode) {
            const overlay = document.getElementById('auth-overlay');
            const loginForm = document.getElementById('login-form-wrapper');
            const registerForm = document.getElementById('register-form-wrapper');
            const tabLogin = document.getElementById('mobile-tab-login');
            const tabRegister = document.getElementById('mobile-tab-register');

            if (mode === 'register') {
                authContainer.classList.add('register-active');
                if (tabRegister) {
                    tabRegister.classList.add('bg-sky-blue', 'text-white');
                    tabRegister.classList.remove('text-slate-600');
                }
                if (tabLogin) {
                    tabLogin.classList.remove('bg-sky-blue', 'text-white');
                    tabLogin.classList.add('text-slate-600');
                }
            } else {
                authContainer.classList.remove('register-active');
                if (tabLogin) {
                    tabLogin.classList.add('bg-sky-blue', 'text-white');
                    tabLogin.classList.remove('text-slate-600');
                }
                if (tabRegister) {
                    tabRegister.classList.remove('bg-sky-blue', 'text-white');
                    tabRegister.classList.add('text-slate-600');
                }
            }
        };
    }
});
