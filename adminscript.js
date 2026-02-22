document.addEventListener('DOMContentLoaded', () => {
    const navItems = document.querySelectorAll('.nav-item');

    // Handle Sidebar Navigation Clicks
    navItems.forEach(item => {
        item.addEventListener('click', function(e) {
            e.preventDefault();
            
            // Remove active class from all
            navItems.forEach(nav => nav.classList.remove('active'));
            
            // Add active class to clicked item
            this.classList.add('active');
            
            console.log(`Mapsd to: ${this.innerText.trim()}`);
        });
    });

    // Handle Settings Button Click
    const settingsBtn = document.querySelector('.btn-settings');
    if(settingsBtn) {
        settingsBtn.addEventListener('click', () => {
            alert('Opening Settings Menu...');
        });
    }
});

// Example JS for "Add New" buttons (pop up alert)
document.querySelectorAll('.btn-add-new').forEach(button => {
    button.addEventListener('click', () => {
        alert('Feature coming soon!');
    });
});

// Optional: Card click effect
document.querySelectorAll('.info-card').forEach(card => {
    card.addEventListener('click', () => {
        card.style.backgroundColor = '#e0f2fe'; // light highlight
        setTimeout(() => {
            card.style.backgroundColor = '#f3f4f6';
        }, 300);
    });
});

/*doctor*/
