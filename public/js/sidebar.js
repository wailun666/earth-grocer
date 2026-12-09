$(document).ready(function() {
    const sidebar = $("#sidebar");
    const sidebarContainer = $(".sidebar-container");
    const toggleBtn = $("#toggle-btn");
    const submenuToggles = $(".submenu-toggle");
    const mainContent = $(".page-content");
    
    // Function to activate current menu item based on URL
    function activateCurrentMenu() {
        const currentPath = window.location.pathname;
        const currentSearch = window.location.search;
        const fullPath = currentPath + currentSearch;
        
        // Remove active class from all menu items first
        $('.menu-link').removeClass('active');
        
        // Check for profile first since it's more specific
        if (fullPath.includes('user') && fullPath.includes('action=profile')) {
            $('a.menu-link[href*="profile"]').addClass('active');
            return;
        }
        
        // Define URL patterns and their corresponding menu items
        const menuPatterns = {
            'dashboard': 'dashboard',
            'user': 'staff',
            'customer': 'customer',
            'product': 'product',
            'order': 'order',
            'rating': 'rating',
            'discount': 'discount'
        };
        
        // Check which pattern matches the current URL
        for (const [pattern, section] of Object.entries(menuPatterns)) {
            if (fullPath.includes(pattern)) {
                // Find the corresponding menu item
                if (section === 'staff') {
                    $(".menu-link.submenu-toggle:contains('Staff')").addClass('active').next('.submenu').addClass('active');
                } else if (section === 'customer') {
                    $(".menu-link.submenu-toggle:contains('Customer')").addClass('active').next('.submenu').addClass('active');
                } else if (section === 'product') {
                    $(".menu-link.submenu-toggle:contains('Product')").addClass('active').next('.submenu').addClass('active');
                } else if (section === 'order') {
                    $(".menu-link.submenu-toggle:contains('Order')").addClass('active').next('.submenu').addClass('active');
                } else if (section === 'rating') {
                    $(".menu-link.submenu-toggle:contains('Rating')").addClass('active').next('.submenu').addClass('active');
                } else if (section === 'discount') {
                    $(".menu-link.submenu-toggle:contains('Discount')").addClass('active').next('.submenu').addClass('active');
                } else {
                    // For non-submenu items like dashboard
                    $(`a.menu-link[href*="${pattern}"]`).addClass('active');
                }
                break;
            }
        }
    }
    
    if (localStorage.getItem("dark-mode") === "enabled") {
        $("body").addClass("dark-mode");
    }
    
    // Restore state
    if (localStorage.getItem("sidebar-collapsed") === "true") {
        sidebarContainer.addClass("collapsed");
        mainContent.addClass("expanded");
        // We don't need hide-content class anymore as CSS handles overflow hidden on collapsed container
    }

    toggleBtn.on("click", function(e) {
        e.preventDefault();
        const windowWidth = window.innerWidth;

        // Toggle classes
        sidebarContainer.toggleClass("collapsed");
        mainContent.toggleClass("expanded");

        // Only store collapsed state if not on mobile
        if (windowWidth > 767) {
            localStorage.setItem("sidebar-collapsed", sidebarContainer.hasClass("collapsed"));
        }

        setTimeout(function() {
            $(window).trigger('resize');
        }, 300);
    });

    // Handle submenu toggle clicks
    submenuToggles.on("click", function(e) {
        e.preventDefault();
        const $this = $(this);
        const $submenu = $this.next(".submenu");
        const isOpen = $submenu.hasClass('active');
        
        // Remove active class from ALL menu items (including parent toggles)
        $('.menu-link').removeClass('active');
        // Close ALL submenus first
        $(".submenu").slideUp().removeClass('active');
        
        // If it wasn't open before, open it now
        if (!isOpen) {
            $this.addClass('active');
            $submenu.slideDown().addClass('active');
        }
    });
    
    // Handle clicks on non-submenu items (direct links like Dashboard, Staff Profile)
    $('.menu-link:not(.submenu-toggle)').on('click', function() {
        // Remove active class from ALL menu items
        $('.menu-link').removeClass('active');
        // Close all submenus
        $('.submenu').slideUp().removeClass('active');
        // Add active class to clicked item
        $(this).addClass('active');
    });
    
    function adjustContentLayout() {
        const windowWidth = window.innerWidth;
        
        if (windowWidth <= 767) { 
            // On mobile, default to collapsed
            // Only collapse if not already collapsed (to avoid overriding manual toggle if we wanted that, but usually mobile starts collapsed)
             if (!sidebarContainer.hasClass("collapsed")) {
                sidebarContainer.addClass("collapsed");
                mainContent.addClass("expanded"); // Actually on mobile expanded means full width
             }
             
             // Mobile specific CSS adjustments are handled by media queries usually, 
             // but here we ensure the class logic is consistent.
             mainContent.css('margin-left', '0');
             mainContent.css('width', '100%');
             
        } else { 
            // Desktop
            if (sidebarContainer.hasClass("collapsed")) {
                mainContent.css({
                    'margin-left': '60px',
                    'width': 'calc(100% - 60px)'
                });
            } else {
                mainContent.css({
                    'margin-left': '250px',
                    'width': 'calc(100% - 250px)'
                });
            }
        }
    }
    
    // Initial adjustment
    adjustContentLayout();
    
    // Re-adjust on resize
    $(window).on('resize', adjustContentLayout);
    
    // Activate the current menu item when page loads
    activateCurrentMenu();
});