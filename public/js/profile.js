// Auto-hide toast messages
setTimeout(() => {
    const toasts = document.querySelectorAll('.toast');
    toasts.forEach(toast => toast.style.display = 'none');
}, 5000);

// Photo menu functions
function togglePhotoMenu() {
    const menu = document.getElementById('photo-menu');
    menu.style.display = menu.style.display === 'none' ? 'block' : 'none';
}

function hidePhotoMenu() {
    document.getElementById('photo-menu').style.display = 'none';
}

function triggerFileUpload() {
    console.log('triggerFileUpload called');
    const fileInput = document.getElementById('profile-upload');
    if (fileInput) {
        console.log('File input found, triggering click');
        fileInput.click();
    } else {
        console.error('File input not found!');
    }
    hidePhotoMenu();
}

// Close menu when clicking outside
document.addEventListener('click', function(e) {
    const menu = document.getElementById('photo-menu');
    const btn = document.getElementById('btn-change-photo');
    if (menu && btn && !menu.contains(e.target) && !btn.contains(e.target)) {
        hidePhotoMenu();
    }
});

// Webcam functions
let stream = null;
let capturedBlob = null;

async function showWebcamModal() {
    document.getElementById('webcam-modal').style.display = 'flex';
    try {
        stream = await navigator.mediaDevices.getUserMedia({ video: { facingMode: 'user' }, audio: false });
        document.getElementById('webcam').srcObject = stream;
    } catch (err) {
        showAlert('Unable to access webcam: ' + err.message, 'error');
        hideWebcamModal();
    }
}

function hideWebcamModal() {
    if (stream) {
        stream.getTracks().forEach(track => track.stop());
        stream = null;
    }
    document.getElementById('webcam-modal').style.display = 'none';
    document.getElementById('webcam').style.display = 'block';
    document.getElementById('captured-image').style.display = 'none';
    document.getElementById('capture-btn').style.display = 'inline-block';
    document.getElementById('retake-btn').style.display = 'none';
    document.getElementById('use-photo-btn').style.display = 'none';
}

function capturePhoto() {
    const video = document.getElementById('webcam');
    const canvas = document.getElementById('canvas');
    const photo = document.getElementById('photo');
    
    canvas.width = video.videoWidth;
    canvas.height = video.videoHeight;
    canvas.getContext('2d').drawImage(video, 0, 0);
    
    canvas.toBlob(function(blob) {
        capturedBlob = blob;
        photo.src = URL.createObjectURL(blob);
        
        document.getElementById('webcam').style.display = 'none';
        document.getElementById('captured-image').style.display = 'block';
        document.getElementById('capture-btn').style.display = 'none';
        document.getElementById('retake-btn').style.display = 'inline-block';
        document.getElementById('use-photo-btn').style.display = 'inline-block';
    }, 'image/jpeg', 0.95);
}

function retakePhoto() {
    document.getElementById('webcam').style.display = 'block';
    document.getElementById('captured-image').style.display = 'none';
    document.getElementById('capture-btn').style.display = 'inline-block';
    document.getElementById('retake-btn').style.display = 'none';
    document.getElementById('use-photo-btn').style.display = 'none';
}

function usePhoto() {
    if (capturedBlob) {
        const file = new File([capturedBlob], 'selfie.jpg', { type: 'image/jpeg' });
        const dataTransfer = new DataTransfer();
        dataTransfer.items.add(file);
        document.getElementById('profile-upload').files = dataTransfer.files;
        
        // Trigger preview
        const reader = new FileReader();
        reader.onload = function(e) {
            const profilePic = document.querySelector('.profile-picture');
            profilePic.innerHTML = `<img src="${e.target.result}" alt="Profile Picture">`;
        };
        reader.readAsDataURL(file);
        
        hideWebcamModal();
    }
}

// Profile picture upload preview with validation - wrapped in DOMContentLoaded
document.addEventListener('DOMContentLoaded', function() {
    const profileUpload = document.getElementById('profile-upload');
    console.log('DOMContentLoaded - profileUpload element:', profileUpload);
    
    if (profileUpload) {
        profileUpload.addEventListener('change', function (e) {
            console.log('File input change event triggered');
            console.log('Files selected:', e.target.files);
            
            const file = e.target.files[0];
            if (file) {
                console.log('File details:', file.name, file.size, file.type);
                
                // Validate file size (max 5MB)
                const maxSize = 5 * 1024 * 1024; // 5MB in bytes
                if (file.size > maxSize) {
                    showAlert('File size must be less than 5MB', 'error');
                    this.value = ''; // Clear the input
                    return;
                }
                
                // Validate file type
                const allowedTypes = ['image/jpeg', 'image/jpg', 'image/png', 'image/gif', 'image/webp'];
                if (!allowedTypes.includes(file.type)) {
                    showAlert('Please select a valid image file (JPG, PNG, GIF, or WEBP)', 'error');
                    this.value = ''; // Clear the input
                    return;
                }
                
                console.log('File validation passed, reading file...');
                const reader = new FileReader();
                reader.onload = function (e) {
                    console.log('FileReader loaded successfully');
                    const profilePic = document.querySelector('.profile-picture');
                    if (profilePic) {
                        profilePic.innerHTML = `<img src="${e.target.result}" alt="Profile Picture">`;
                        console.log('Preview image updated');
                    }
                };
                reader.readAsDataURL(file);
            } else {
                console.log('No file selected');
            }
        });
        console.log('File input change listener attached successfully');
    } else {
        console.error('profile-upload element not found in DOM!');
    }

    // Profile phone number validation
    const profilePhone = document.getElementById('profile-phone-number');
    if (profilePhone) {
        profilePhone.addEventListener('input', function (e) {
            this.value = this.value.replace(/[^0-9]/g, '');
        });
    }

    // Profile name validation
    const nameInput = document.getElementById('name');
    if (nameInput) {
        nameInput.addEventListener('input', function (e) {
            this.value = this.value.replace(/[^A-Za-z ]/g, '');
        });
    }
});

// Tab functionality
function showTab(tabName) {
    // Hide all tab contents
    document.querySelectorAll('.tab-content').forEach(tab => {
        tab.classList.remove('active');
    });

    // Deactivate all tab buttons
    document.querySelectorAll('.tab-btn').forEach(btn => {
        btn.classList.remove('active');
    });

    // Activate specific tab content
    const tabContent = document.getElementById(tabName + '-tab');
    if (tabContent) {
        tabContent.classList.add('active');
    }

    // Activate specific tab button
    // Find button by onclick attribute since they don't have IDs
    const buttons = document.querySelectorAll('.tab-btn');
    buttons.forEach(btn => {
        if (btn.getAttribute('onclick').includes(`'${tabName}'`)) {
            btn.classList.add('active');
        }
    });

    // Handle specific tab logic
    const changePhotoBtn = document.getElementById('btn-change-photo');
    const membershipDisplay = document.getElementById('membership-display');
    const profilePic = document.getElementById('profile-pic');

    if (tabName === 'membership') {
        if (changePhotoBtn) changePhotoBtn.style.display = 'none';
        if (membershipDisplay) membershipDisplay.style.display = 'block';
        if (profilePic) profilePic.style.display = 'none';
    } else {
        if (membershipDisplay) membershipDisplay.style.display = 'none';
        if (profilePic) profilePic.style.display = '';
        if (changePhotoBtn) changePhotoBtn.style.display = tabName === 'profile' ? '' : 'none';
    }
    
    // Update URL without reloading (optional, but good for history)
    const url = new URL(window.location);
    url.searchParams.set('tab', tabName);
    window.history.pushState({}, '', url);
}

// Initialize tab from URL on page load
document.addEventListener('DOMContentLoaded', function() {
    const urlParams = new URLSearchParams(window.location.search);
    let tab = urlParams.get('tab');
    
    // Also support hash-based tab navigation (e.g., #shipping)
    if (!tab && window.location.hash) {
        tab = window.location.hash.substring(1); // Remove the # character
    }
    
    if (tab) {
        showTab(tab);
    }
});

// Address modal functions
function showAddressModal(address = null) {
    const modal = document.getElementById('address-modal');
    const form = document.getElementById('address-form');
    const title = document.getElementById('modal-title');

    if (address) {
        title.textContent = 'EDIT ADDRESS';
        form.action = 'index.php?controller=profile&action=shipping';
        document.getElementById('address-action').value = 'update';
        document.getElementById('address-id').value = address.address_id;
        document.getElementById('recipient_name').value = address.recipient_name;

        // Parse phone number to extract country code and number
        const phoneNumber = address.phone || '';
        let countryCode = '+60'; // default
        let phoneOnly = phoneNumber;

        // Check if phone number starts with a country code
        const countryCodeOptions = ['+60', '+65', '+62', '+63', '+66', '+84', '+95', '+673', '+855', '+856', '+81', '+82', '+86', '+852', '+853', '+886', '+91', '+92', '+977', '+94', '+880', '+960', '+975', '+98', '+964', '+962', '+961', '+965', '+966', '+971', '+974', '+968', '+973', '+972'];

        for (const code of countryCodeOptions) {
            if (phoneNumber.startsWith(code)) {
                countryCode = code;
                phoneOnly = phoneNumber.substring(code.length);
                break;
            }
        }

        document.getElementById('modal_country_code').value = countryCode;
        document.getElementById('modal_phone_number').value = phoneOnly;
        document.getElementById('address_line_1').value = address.address_line1;
        document.getElementById('address_line_2').value = address.address_line2 || '';
        document.getElementById('city').value = address.city;
        // Set country first to trigger state field type
        document.getElementById('country').value = address.country;
        document.getElementById('country').dispatchEvent(new Event('change'));

        // Then set state value
        setTimeout(() => {
            document.getElementById('state').value = address.state;
        }, 0);
        document.getElementById('postal_code').value = address.postal_code;
        document.getElementById('country').value = address.country;
        document.getElementById('is-default').checked = address.is_default == 1;
    } else {
        title.textContent = 'ADD NEW ADDRESS';
        form.action = 'index.php?controller=profile&action=shipping';
        document.getElementById('address-action').value = 'create';
        form.reset();
        document.getElementById('address-id').value = '';
        document.getElementById('modal_country_code').value = '+60'; // default to Malaysia
    }

    modal.style.display = 'flex';

    // Attach validation listeners after modal is shown
    document.getElementById('modal_phone_number').addEventListener('input', function (e) {
        this.value = this.value.replace(/[^0-9]/g, '');
    });

    document.getElementById('recipient_name').addEventListener('input', function (e) {
        this.value = this.value.replace(/[^A-Za-z\s]/g, '');
    });

    document.getElementById('city').addEventListener('input', function (e) {
        this.value = this.value.replace(/[^A-Za-z\s]/g, '');
    });

    document.getElementById('postal_code').addEventListener('input', function (e) {
        this.value = this.value.replace(/[^0-9]/g, '');
    });
}

function hideAddressModal() {
    document.getElementById('address-modal').style.display = 'none';
}

function editAddress(address) {
    showAddressModal(address);
}

// Country change handler - switch state field
const countrySelect = document.getElementById('country');
if (countrySelect) {
    countrySelect.addEventListener('change', function () {
        const stateGroup = document.getElementById('state').parentElement;
        const currentValue = document.getElementById('state').value;

        if (this.value === 'Malaysia') {
            // Show dropdown for Malaysia
            stateGroup.innerHTML = `
            <label for="state">STATE *</label>
            <select id="state" name="state" required>
                <option value="">Select State</option>
                <option value="Johor">Johor</option>
                <option value="Kedah">Kedah</option>
                <option value="Kelantan">Kelantan</option>
                <option value="Kuala Lumpur">Kuala Lumpur</option>
                <option value="Labuan">Labuan</option>
                <option value="Melaka">Melaka</option>
                <option value="Negeri Sembilan">Negeri Sembilan</option>
                <option value="Pahang">Pahang</option>
                <option value="Penang">Penang</option>
                <option value="Perak">Perak</option>
                <option value="Perlis">Perlis</option>
                <option value="Putrajaya">Putrajaya</option>
                <option value="Sabah">Sabah</option>
                <option value="Sarawak">Sarawak</option>
                <option value="Selangor">Selangor</option>
                <option value="Terengganu">Terengganu</option>
            </select>
        `;
        } else {
            // Show text input for other countries
            stateGroup.innerHTML = `
            <label for="state">STATE *</label>
            <input type="text" id="state" name="state" value="${currentValue}" required>
        `;
        }
    });
}

// Password confirmation validation
const confirmPassword = document.getElementById('confirm-password');
if (confirmPassword) {
    confirmPassword.addEventListener('input', function () {
        const newPassword = document.getElementById('new-password').value;
        const confirmPassword = this.value;

        if (newPassword !== confirmPassword) {
            this.setCustomValidity('Passwords do not match');
        } else {
            this.setCustomValidity('');
        }
    });
}

// Auto-open address modal if requested (e.g. after validation error)
document.addEventListener('DOMContentLoaded', function() {
    const urlParams = new URLSearchParams(window.location.search);
    if (urlParams.get('modal') === 'address') {
        const addressId = document.getElementById('address-id').value;
        const modal = document.getElementById('address-modal');
        const title = document.getElementById('modal-title');
        const form = document.getElementById('address-form');
        
        // If address-id is populated (sticky), it means we were editing
        if (addressId) {
            title.textContent = 'EDIT ADDRESS';
            form.action = 'index.php?controller=profile&action=shipping';
            document.getElementById('address-action').value = 'update';
        } else {
            title.textContent = 'ADD NEW ADDRESS';
            form.action = 'index.php?controller=profile&action=shipping';
            document.getElementById('address-action').value = 'create';
        }
        modal.style.display = 'flex';
    }
});

// Certificate modal functions
function showCertificateModal() {
    document.getElementById('certificate-modal').style.display = 'block';
    document.body.style.overflow = 'hidden'; // Prevent background scrolling
}

function closeCertificateModal() {
    document.getElementById('certificate-modal').style.display = 'none';
    document.body.style.overflow = 'auto'; // Restore scrolling
}

// Close modal when clicking outside
document.addEventListener('click', function(e) {
    const modal = document.getElementById('certificate-modal');
    if (modal && e.target === modal) {
        closeCertificateModal();
    }
});
