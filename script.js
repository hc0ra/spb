document.addEventListener('DOMContentLoaded', () => {
    
    const scrollBtn = document.getElementById('scrollToAbout');
    if (scrollBtn) {
        scrollBtn.addEventListener('click', function(e) {
            const aboutSection = document.getElementById('about');
            if (aboutSection) {
                aboutSection.scrollIntoView({ behavior: 'smooth', block: 'start' });
            }
        });
    }

    
    const toggleBtn = document.getElementById('toggleBtn');
    const mainContainer = document.getElementById('dashboardMainContainer');

    if (toggleBtn && mainContainer) {
        toggleBtn.addEventListener('click', (event) => {
            event.preventDefault(); // Stop page refresh/jump
            
            // This adds or removes the 'sidebar-collapsed' class on the parent div
            mainContainer.classList.toggle('sidebar-collapsed');
            
            
        });
    }

     function togglePassword(fieldId) {
      const field = document.getElementById(fieldId);
      field.type = field.type === 'password' ? 'text' : 'password';
    }

    // Password strength checker
    document.getElementById('password').addEventListener('input', function(e) {
      const password = e.target.value;
      const strengthDiv = document.getElementById('passwordStrength');
      
      let strength = 0;
      if (password.length >= 8) strength++;
      if (password.match(/[a-z]/)) strength++;
      if (password.match(/[A-Z]/)) strength++;
      if (password.match(/[0-9]/)) strength++;
      if (password.match(/[^a-zA-Z0-9]/)) strength++;
      
      if (password.length === 0) {
        strengthDiv.textContent = '';
      } else if (strength <= 2) {
        strengthDiv.textContent = 'Lemah';
        strengthDiv.className = 'password-strength strength-weak';
      } else if (strength <= 3) {
        strengthDiv.textContent = 'Sederhana';
        strengthDiv.className = 'password-strength strength-medium';
      } else {
        strengthDiv.textContent = 'Kuat';
        strengthDiv.className = 'password-strength strength-strong';
      }
    });

    // Form validation
    document.getElementById('registerForm').addEventListener('submit', function(e) {
      const password = document.getElementById('password').value;
      const confirmPassword = document.getElementById('confirm_password').value;
      
      if (password !== confirmPassword) {
        e.preventDefault();
        alert('Kata laluan tidak sepadan!');
        return false;
      }
      
      if (password.length < 8) {
        e.preventDefault();
        alert('Kata laluan mesti sekurang-kurangnya 8 aksara');
        return false;
      }
      
      // Disable submit button to prevent double submission
      const submitBtn = document.getElementById('submitBtn');
      submitBtn.disabled = true;
      submitBtn.textContent = 'Sedang memproses...';
      
      // Re-enable after 3 seconds in case of error
      setTimeout(function() {
        submitBtn.disabled = false;
        submitBtn.textContent = 'Daftar';
      }, 3000);
    });
});