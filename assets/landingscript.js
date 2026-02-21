/**
 * ==========================================
 * SCROLL REVEAL ANIMATION LOGIC
 * ==========================================
 * This script uses the Intersection Observer API to detect when 
 * elements become visible on the screen and triggers animations.
 */
document.addEventListener('DOMContentLoaded', () => {
    
    // Configuration options for the observer
    const observerOptions = {
        root: null,         // Use the browser viewport as the container
        rootMargin: '0px',  // No margin around the root
        threshold: 0.15     // Trigger when 15% of the element is visible
    };

    // Initialize the observer
    const observer = new IntersectionObserver((entries, observer) => {
        entries.forEach(entry => {
            // Check if the element has entered the viewport
            if (entry.isIntersecting) {
                // Add the 'active' class to trigger CSS transitions/animations
                entry.target.classList.add('active');
                
                // Optional: Stop observing after the animation has triggered once
                // observer.unobserve(entry.target);
            }
        });
    }, observerOptions);

    // Select all elements that should be revealed on scroll
    const sections = document.querySelectorAll('.reveal-section');
    
    // Attach the observer to each selected section
    sections.forEach(section => {
        observer.observe(section);
    });
});

/**
 * ==========================================
 * NAVIGATION FUNCTIONS
 * ==========================================
 */

/**
 * Redirects the user to the login page.
 */
function goToLogin() {
    window.location.href = "login.php";
}