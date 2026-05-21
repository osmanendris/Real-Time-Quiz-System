// assets/js/sidebar.js - Updated Version
function toggleSidebar() {
    const sidebar = document.querySelector('.sidebar');
    const toggleBtn = document.querySelector('.toggle-btn');
    const icon = toggleBtn.querySelector('i');
    
    sidebar.classList.toggle('active');
    
    if (sidebar.classList.contains('active')) {
        icon.className = 'fas fa-times';
        toggleBtn.style.background = 'linear-gradient(135deg, #ef4444, #dc2626)';
        // Prevent body scroll on mobile
        if (window.innerWidth <= 768) {
            document.body.style.overflow = 'hidden';
        }
    } else {
        icon.className = 'fas fa-bars';
        toggleBtn.style.background = 'linear-gradient(135deg, #3b82f6, #8b5cf6)';
        document.body.style.overflow = '';
    }
}

// Close sidebar when clicking outside on mobile
document.addEventListener('click', function(event) {
    const sidebar = document.querySelector('.sidebar');
    const toggleBtn = document.querySelector('.toggle-btn');
    
    if (window.innerWidth <= 768 && 
        !sidebar.contains(event.target) && 
        !toggleBtn.contains(event.target) && 
        sidebar.classList.contains('active')) {
        toggleSidebar();
    }
});

// Close sidebar with Escape key
document.addEventListener('keydown', function(event) {
    if (event.key === 'Escape') {
        const sidebar = document.querySelector('.sidebar');
        if (sidebar.classList.contains('active')) {
            toggleSidebar();
        }
    }
});

// Handle window resize
window.addEventListener('resize', function() {
    const sidebar = document.querySelector('.sidebar');
    const toggleBtn = document.querySelector('.toggle-btn');
    
    if (window.innerWidth > 768) {
        sidebar.classList.remove('active');
        if (toggleBtn) {
            toggleBtn.innerHTML = '<i class="fas fa-bars"></i>';
            toggleBtn.style.background = 'linear-gradient(135deg, #3b82f6, #8b5cf6)';
        }
        document.body.style.overflow = '';
    }
});

// Add active state to current page link
document.addEventListener('DOMContentLoaded', function() {
    const currentPage = window.location.pathname.split('/').pop();
    const links = document.querySelectorAll('.sidebar-nav a');
    
    links.forEach(link => {
        const href = link.getAttribute('href');
        if (href === currentPage || (currentPage === '' && href === 'dashboard.php')) {
            link.classList.add('active');
        }
        
        // Auto-hide sidebar on mobile when clicking a link
        link.addEventListener('click', function() {
            if (window.innerWidth <= 768) {
                const sidebar = document.querySelector('.sidebar');
                if (sidebar.classList.contains('active')) {
                    toggleSidebar();
                }
            }
        });
    });
    
    // Initialize toggle button visibility
    if (window.innerWidth <= 768) {
        document.querySelector('.toggle-btn').style.display = 'flex';
    }
});