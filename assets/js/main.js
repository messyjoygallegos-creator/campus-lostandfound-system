/**
 * Campus Lost and Found - Main JavaScript
 * Handles form validation, notifications, and UI enhancements.
 */

document.addEventListener('DOMContentLoaded', function () {

    // Auto-dismiss alerts after 5 seconds
    const alerts = document.querySelectorAll('.alert-dismissible');
    alerts.forEach(function (alert) {
        setTimeout(function () {
            const bsAlert = new bootstrap.Alert(alert);
            bsAlert.close();
        }, 5000);
    });

    // Select all checkboxes for bulk actions
    const selectAllLost = document.getElementById('selectAllLost');
    if (selectAllLost) {
        selectAllLost.addEventListener('change', function () {
            document.querySelectorAll('.lostCheckbox').forEach(function (cb) {
                cb.checked = selectAllLost.checked;
            });
        });
    }

    const selectAllFound = document.getElementById('selectAllFound');
    if (selectAllFound) {
        selectAllFound.addEventListener('change', function () {
            document.querySelectorAll('.foundCheckbox').forEach(function (cb) {
                cb.checked = selectAllFound.checked;
            });
        });
    }

    // Password confirmation validation
    const registerForm = document.querySelector('form[action*="register.php"]');
    if (registerForm) {
        registerForm.addEventListener('submit', function (e) {
            const password = document.querySelector('input[name="password"]');
            const confirm = document.querySelector('input[name="confirm_password"]');
            if (password && confirm && password.value !== confirm.value) {
                e.preventDefault();
                alert('Passwords do not match!');
            }
        });
    }

    // File upload size validation
    const fileInputs = document.querySelectorAll('input[type="file"]');
    fileInputs.forEach(function (input) {
        input.addEventListener('change', function () {
            if (this.files && this.files[0]) {
                const maxSize = 5 * 1024 * 1024; // 5MB
                if (this.files[0].size > maxSize) {
                    alert('File size exceeds the 5MB limit. Please choose a smaller file.');
                    this.value = '';
                }
                const allowedTypes = ['image/jpeg', 'image/png', 'image/gif'];
                if (!allowedTypes.includes(this.files[0].type)) {
                    alert('Invalid file type. Only JPG, PNG, and GIF are allowed.');
                    this.value = '';
                }
            }
        });
    });

    // Confirm delete actions via modals
    const deleteForms = document.querySelectorAll('.modal form');
    deleteForms.forEach(function (form) {
        form.addEventListener('submit', function () {
            // Let the form submit naturally
        });
    });

    // Tab persistence via URL hash
    const tabLinks = document.querySelectorAll('[data-bs-toggle="tab"]');
    tabLinks.forEach(function (tab) {
        tab.addEventListener('shown.bs.tab', function (e) {
            const hash = e.target.getAttribute('data-bs-target') || e.target.getAttribute('href');
            if (hash && history.pushState) {
                history.replaceState(null, null, '#' + hash.substring(1));
            }
        });
    });

    // Restore tab from hash on page load
    const hash = window.location.hash;
    if (hash) {
        const tab = document.querySelector('[data-bs-target="' + hash + '"]') ||
                    document.querySelector('a[href="' + hash + '"]');
        if (tab) {
            const bsTab = new bootstrap.Tab(tab);
            bsTab.show();
        }
    }

    // Tooltip initialization
    const tooltipTriggerList = document.querySelectorAll('[data-bs-toggle="tooltip"]');
    if (tooltipTriggerList.length > 0) {
        Array.from(tooltipTriggerList).map(function (el) {
            return new bootstrap.Tooltip(el);
        });
    }

    // Prevent double form submissions
    const forms = document.querySelectorAll('form');
    forms.forEach(function (form) {
        form.addEventListener('submit', function () {
            const submitBtn = form.querySelector('button[type="submit"]');
            if (submitBtn) {
                submitBtn.disabled = true;
                setTimeout(function () {
                    submitBtn.disabled = false;
                }, 3000);
            }
        });
    });

});
