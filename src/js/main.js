// Main JavaScript file for HR Management System

// Password validation for signup form
document.addEventListener('DOMContentLoaded', function() {
    const signupForm = document.querySelector('form[action="src/php/register.php"]');
    
    if (signupForm) {
        signupForm.addEventListener('submit', function(e) {
            const password = document.getElementById('password').value;
            const confirmPassword = document.getElementById('confirm-password').value;
            
            if (password !== confirmPassword) {
                e.preventDefault();
                alert('Passwords do not match!');
                return false;
            }
            
            // Check if admin checkbox is checked and validate admin code
            const adminCheckbox = document.getElementById('admin-checkbox');
            if (adminCheckbox && adminCheckbox.checked) {
                const adminCode = document.getElementById('admin-code').value;
                if (adminCode !== 'ADMIN123') {
                    e.preventDefault();
                    alert('Invalid admin access code!');
                    return false;
                }
            }
            
            return true;
        });
    }
});

// Toggle functionality for mobile navigation
document.addEventListener('DOMContentLoaded', function() {
    const menuToggle = document.querySelector('.menu-toggle');
    const navMenu = document.querySelector('.nav-menu ul');
    
    if (menuToggle && navMenu) {
        menuToggle.addEventListener('click', function() {
            navMenu.classList.toggle('show');
        });
    }
});

// Utility functions
function formatDate(dateString) {
    const date = new Date(dateString);
    return date.toLocaleDateString();
}

function confirmDelete(id, type) {
    if (confirm(`Are you sure you want to delete this ${type}?`)) {
        window.location.href = `src/php/delete.php?id=${id}&type=${type}`;
    }
}

// Show notification message
function showNotification(message, type = 'info') {
    // Remove any existing notifications
    const existingNotification = document.querySelector('.notification');
    if (existingNotification) {
        existingNotification.remove();
    }
    
    // Create notification element
    const notification = document.createElement('div');
    notification.className = `notification ${type}`;
    notification.innerHTML = `
        <div class="notification-content">
            <span>${message}</span>
            <button class="close-notification" onclick="this.parentElement.parentElement.remove()">×</button>
        </div>
    `;
    
    // Add to document
    document.body.appendChild(notification);
    
    // Auto remove after 5 seconds
    setTimeout(() => {
        if (notification.parentElement) {
            notification.remove();
        }
    }, 5000);
}

// Handle URL parameters for messages
document.addEventListener('DOMContentLoaded', function() {
    const urlParams = new URLSearchParams(window.location.search);
    
    // Handle status messages
    if (urlParams.has('status')) {
        const status = urlParams.get('status');
        
        if (status === 'reset_success') {
            showNotification('Password reset successful! You can now log in with your new password.', 'success');
        } else if (status === 'sent') {
            showNotification('Verification code sent! Please check your email.', 'success');
        }
    }
    
    // Handle error messages
    if (urlParams.has('error')) {
        const error = urlParams.get('error');
        showNotification(decodeURIComponent(error), 'error');
    }
});

// Add navigation hover effects
document.addEventListener('DOMContentLoaded', function() {
    // Close notification messages
    const closeButtons = document.querySelectorAll('.close-notification');
    closeButtons.forEach(function(button) {
        button.addEventListener('click', function() {
            this.closest('.notification').style.display = 'none';
        });
    });

    // Auto hide notifications after 5 seconds
    setTimeout(function() {
        const notifications = document.querySelectorAll('.notification');
        notifications.forEach(function(notification) {
            notification.style.display = 'none';
        });
    }, 5000);
    
    // Navigation links and current page highlighting
    const navLinks = document.querySelectorAll('.navbar-menu a');
    const currentPage = window.location.pathname.split('/').pop();
    
    navLinks.forEach(function(link) {
        // Add smooth scroll when clicking navigation links
        link.addEventListener('click', function(e) {
            // Add a small animation to indicate navigation is happening
            if (!this.classList.contains('active')) {
                this.classList.add('navigating');
                setTimeout(() => {
                    this.classList.remove('navigating');
                }, 300);
            }
        });
        
        // Highlight current page in navbar
        const linkPage = link.getAttribute('href');
        if (linkPage === currentPage) {
            link.classList.add('active');
        }
    });
    
    // Search functionality
    const searchInputs = document.querySelectorAll('.search-input');
    searchInputs.forEach(function(input) {
        input.addEventListener('input', function() {
            // Add debounce for search
            clearTimeout(this.searchTimeout);
            this.searchTimeout = setTimeout(() => {
                // Highlight search matches
                const searchTerm = this.value.toLowerCase();
                if (searchTerm.length > 2) {
                    // Add a small animation to indicate search is happening
                    this.classList.add('searching');
                    setTimeout(() => {
                        this.classList.remove('searching');
                    }, 300);
                }
            }, 200);
        });
    });
    
    // Make navbar sticky on scroll
    const navbar = document.querySelector('.main-navbar');
    if (navbar) {
        const navbarOffset = navbar.offsetTop;
        window.addEventListener('scroll', function() {
            if (window.pageYOffset > navbarOffset) {
                navbar.classList.add('sticky');
            } else {
                navbar.classList.remove('sticky');
            }
        });
    }
}); 