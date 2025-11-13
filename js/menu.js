document.addEventListener('DOMContentLoaded', function() {
    // Create menu toggle button
    const menuToggle = document.createElement('button');
    menuToggle.className = 'menu-toggle';
    menuToggle.setAttribute('aria-label', 'Toggle Menu');
    menuToggle.innerHTML = '<span></span><span></span><span></span>';
    
    const headerContent = document.querySelector('.header-content');
    const nav = document.querySelector('.header-nav');
    
    // Create overlay
    const overlay = document.createElement('div');
    overlay.className = 'menu-overlay';
    document.body.appendChild(overlay);
    
    // Insert menu toggle button
    headerContent.insertBefore(menuToggle, nav);
    
    // Handle menu toggle click
    menuToggle.addEventListener('click', function() {
        menuToggle.classList.toggle('active');
        nav.classList.toggle('active');
        overlay.classList.toggle('active');
        
        // Prevent body scroll when menu is open
        document.body.style.overflow = nav.classList.contains('active') ? 'hidden' : '';
        
        // Update aria attributes
        menuToggle.setAttribute('aria-expanded', nav.classList.contains('active'));
    });
    
    // Handle overlay click
    overlay.addEventListener('click', function() {
        menuToggle.classList.remove('active');
        nav.classList.remove('active');
        overlay.classList.remove('active');
        document.body.style.overflow = '';
        menuToggle.setAttribute('aria-expanded', 'false');
    });

    // Handle window resize
    let resizeTimeout;
    window.addEventListener('resize', function() {
        clearTimeout(resizeTimeout);
        resizeTimeout = setTimeout(function() {
            if (window.innerWidth > 991 && nav.classList.contains('active')) {
                menuToggle.classList.remove('active');
                nav.classList.remove('active');
                overlay.classList.remove('active');
                document.body.style.overflow = '';
                menuToggle.setAttribute('aria-expanded', 'false');
            }
        }, 250);
    });

    // Add table scroll indicators
    const addTableIndicators = () => {
        document.querySelectorAll('.table-responsive').forEach(table => {
            table.addEventListener('scroll', function() {
                if (this.scrollWidth > this.clientWidth) {
                    const scrolled = this.scrollLeft / (this.scrollWidth - this.clientWidth);
                    
                    if (scrolled > 0 && scrolled < 1) {
                        this.classList.add('scrolling');
                    } else {
                        this.classList.remove('scrolling');
                    }
                }
            });

            // Initial check
            if (table.scrollWidth > table.clientWidth) {
                table.classList.add('has-scroll');
            }
        });
    };

    // Initialize table indicators
    addTableIndicators();

    // Handle dynamic content loading
    const observer = new MutationObserver(function(mutations) {
        mutations.forEach(function(mutation) {
            if (mutation.addedNodes.length) {
                addTableIndicators();
            }
        });
    });

    // Observe changes in the main container
    const mainContainer = document.querySelector('main.container');
    if (mainContainer) {
        observer.observe(mainContainer, { 
            childList: true, 
            subtree: true 
        });
    }
});