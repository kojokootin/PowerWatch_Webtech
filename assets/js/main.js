
document.addEventListener('DOMContentLoaded', () => {
    // Restore the user's saved colour theme on every page.
    const savedTheme = localStorage.getItem('pw-theme') || 'light';
    document.documentElement.dataset.theme = savedTheme;

    // Switch between light and dark themes.
    const themeToggle = document.getElementById('themeToggle');

    if (themeToggle) {
        themeToggle.addEventListener('click', () => {
            const currentTheme = document.documentElement.dataset.theme;
            const nextTheme = currentTheme === 'dark' ? 'light' : 'dark';

            document.documentElement.dataset.theme = nextTheme;
            localStorage.setItem('pw-theme', nextTheme);

            if (window.drawUsageChart) {
                window.drawUsageChart();
            }
        });
    }

    // Open and close the mobile navigation.
    const menuToggle = document.getElementById('menuToggle');
    const sidebar = document.getElementById('sidebar');

    if (menuToggle && sidebar) {
        menuToggle.addEventListener('click', () => {
            sidebar.classList.toggle('open');
        });
    }

    // Demo sign-in: this is frontend-only and does not verify credentials.
    const loginForm = document.getElementById('loginForm');

    if (loginForm) {
        loginForm.addEventListener('submit', (event) => {
            event.preventDefault();

            const emailInput = loginForm.querySelector('input[type="email"]');
            const passwordInput = loginForm.querySelector('input[type="password"]');

            if (!emailInput || !passwordInput || !emailInput.value.trim() || !passwordInput.value) {
                showToast('Please enter your email and password.');
                return;
            }

            localStorage.setItem('pw-demo-user', emailInput.value.trim());
            window.location.href = 'dashboard.php';
        });
    }

    // Clear the temporary demo sign-in when the user logs out.
    const logoutLink = document.getElementById('logoutLink');

    if (logoutLink) {
        logoutLink.addEventListener('click', () => {
            localStorage.removeItem('pw-demo-user');
        });
    }

    // Profile picture functionality.
    const profilePhoto = document.getElementById('profilePhoto');
    const profilePhotoInput = document.getElementById('profilePhotoInput');
    const removeProfilePhoto = document.getElementById('removeProfilePhoto');

    const defaultProfilePhoto = '../assets/images/profiles/default-avatar.svg';

    if (profilePhoto && profilePhotoInput) {
        // Restore the previously selected picture.
        const savedPhoto = localStorage.getItem('pw-profile-photo');

        if (savedPhoto) {
            profilePhoto.src = savedPhoto;
        }

        // Select and preview a new picture.
        profilePhotoInput.addEventListener('change', () => {
            const file = profilePhotoInput.files[0];

            if (!file) {
                return;
            }

            if (!file.type.startsWith('image/')) {
                showToast('Please select a valid image file.');
                profilePhotoInput.value = '';
                return;
            }

            // Limit image size to 2 MB for browser storage.
            if (file.size > 2 * 1024 * 1024) {
                showToast('Please choose an image smaller than 2 MB.');
                profilePhotoInput.value = '';
                return;
            }

            const reader = new FileReader();

            reader.onload = () => {
                try {
                    localStorage.setItem('pw-profile-photo', reader.result);
                    profilePhoto.src = reader.result;
                    showToast('Profile picture updated.');
                } catch (error) {
                    showToast('Could not save this image. Please try a smaller one.');
                }
            };

            reader.onerror = () => {
                showToast('There was a problem reading your image.');
            };

            reader.readAsDataURL(file);
        });
    }

    // Remove the selected picture and restore the default avatar.
    if (removeProfilePhoto && profilePhoto) {
        removeProfilePhoto.addEventListener('click', () => {
            localStorage.removeItem('pw-profile-photo');
            profilePhoto.src = defaultProfilePhoto;

            if (profilePhotoInput) {
                profilePhotoInput.value = '';
            }

            showToast('Default profile picture restored.');
        });
    }

    // Handle other frontend-only forms with clear confirmation messages.
    document.querySelectorAll('[data-demo-form]').forEach((form) => {
        form.addEventListener('submit', (event) => {
            event.preventDefault();

            const message = form.dataset.success || 'Your changes have been saved.';
            showToast(message);
        });
    });
});

function showToast(message) {
    const toast = document.getElementById('toast');

    if (!toast) {
        return;
    }

    toast.textContent = message;
    toast.style.display = 'block';

    clearTimeout(window.pwToastTimer);
    window.pwToastTimer = setTimeout(() => {
        toast.style.display = 'none';
    }, 3000);
}
