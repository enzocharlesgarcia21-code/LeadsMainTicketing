document.addEventListener('DOMContentLoaded', function() {
    // User dropdown toggle
    const userBtn = document.querySelector('.user-btn');
    const userDropdown = document.querySelector('.user-dropdown');
    
    if(userBtn && userDropdown) {
        userBtn.addEventListener('click', function(e) {
            e.stopPropagation();
            userDropdown.classList.toggle('show');
        });

        // Close dropdown when clicking outside
        document.addEventListener('click', function(e) {
            if (!userBtn.contains(e.target) && !userDropdown.contains(e.target)) {
                userDropdown.classList.remove('show');
            }
        });
    }

    // Mobile Navbar Toggle
    const navbarToggler = document.getElementById('navbarToggler');
    const navbarCollapse = document.getElementById('navbarCollapse');

    if (navbarToggler && navbarCollapse) {
        navbarToggler.addEventListener('click', function() {
            navbarCollapse.classList.toggle('show');
        });
    }

    // Optional: Add simple animation to stats numbers if needed
    // const statValues = document.querySelectorAll('.stat-value');
    // statValues.forEach(el => {
    //     // Animation logic can go here
    // });

    // File Upload Display
    const fileInput = document.getElementById('attachment');
    const fileNameSpan = document.querySelector('.file-name');

    if (fileInput && fileNameSpan) {
        fileInput.addEventListener('change', function(e) {
            if (this.files && this.files.length > 0) {
                fileNameSpan.textContent = this.files[0].name;
            } else {
                fileNameSpan.textContent = 'No file chosen';
            }
        });
    }

    // Dynamic Sub-Category Logic
    const categorySelect = document.getElementById("category");
    const subCategorySelect = document.getElementById("sub_category");

    if (categorySelect && subCategorySelect) {
        const subCategories = {
            "Hardware Issue": ["Printer Issue", "Monitor Issue", "Keyboard Issue", "CPU Issue"],
            "Software Issue": ["Login Error", "System Crash", "Installation Problem", "Update Issue"],
            "Network Issue": ["WiFi Not Connecting", "Slow Internet", "LAN Issue", "VPN Problem"],
            "Email Problem": ["Cannot Send", "Cannot Receive", "Spam Issue", "Login Failed"],
            "Account Access": ["Password Reset", "Account Locked", "New Account Request"]
        };

        categorySelect.addEventListener("change", function () {
            const selected = this.value;
            subCategorySelect.innerHTML = '<option value="">Select sub-category</option>';

            if (subCategories[selected]) {
                subCategories[selected].forEach(function (item) {
                    const option = document.createElement("option");
                    option.value = item;
                    option.textContent = item;
                    subCategorySelect.appendChild(option);
                });
            }
        });
    }
});
