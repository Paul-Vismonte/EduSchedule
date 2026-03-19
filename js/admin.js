document.addEventListener('DOMContentLoaded', function() {
    // Make all dashboard sections collapsible
    const sections = document.querySelectorAll('.dashboard-section');
    
    sections.forEach(section => {
        const header = section.querySelector('.section-header');
        const content = section.querySelector('.section-content');
        const icon = header.querySelector('.toggle-icon');
        
        // Toggle section visibility when header is clicked
        header.addEventListener('click', () => {
            const isHidden = content.style.display === 'none' || !content.style.display;
            
            if (isHidden) {
                content.style.display = 'block';
                icon.classList.remove('fa-chevron-down');
                icon.classList.add('fa-chevron-up');
            } else {
                content.style.display = 'none';
                icon.classList.remove('fa-chevron-up');
                icon.classList.add('fa-chevron-down');
            }
            
            // Store the state in localStorage
            localStorage.setItem(`section-${section.id}`, isHidden ? 'expanded' : 'collapsed');
        });
        
        // Initialize section state from localStorage
        const savedState = localStorage.getItem(`section-${section.id}`);
        if (savedState === 'collapsed' || !section.classList.contains('expanded-by-default')) {
            content.style.display = 'none';
            icon.classList.remove('fa-chevron-up');
            icon.classList.add('fa-chevron-down');
        }
    });
});
