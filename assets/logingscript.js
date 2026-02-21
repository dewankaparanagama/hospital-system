document.getElementById('loginForm').addEventListener('submit', function(e) {
    e.preventDefault(); // stop form from submitting

    const email = document.getElementById('email').value;
    const password = document.getElementById('password').value;

    if(email === "" || password === ""){
        alert("Please fill all fields!");
        return;
    }

    // Simple alert for demonstration
    alert(`Logging in with:\nEmail: ${email}\nPassword: ${'*'.repeat(password.length)}`);

    // TODO: Replace alert with actual login POST request
});
// register.php -> js

function switchTab(role) {
    // Remove active class from all role buttons
    document.querySelectorAll('.role-btn').forEach(btn => {
        btn.classList.remove('active');
    });

    // Add active class to clicked button
    event.currentTarget.classList.add('active');

    // Hide all forms
    document.getElementById('patient-form').style.display = 'none';
    document.getElementById('doctor-form').style.display = 'none';
    document.getElementById('admin-form').style.display = 'none';

    // Show selected form
    document.getElementById(role + '-form').style.display = 'block';
}




