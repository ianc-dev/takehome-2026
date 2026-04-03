document.addEventListener('DOMContentLoaded', function() {
    const form = document.getElementById('clc-lead-form');
    const messageDiv = document.getElementById('clc-form-message');

    if (!form) return;

    form.addEventListener('submit', function(e) {
        e.preventDefault();

        const firstName = document.getElementById('clc-first-name').value.trim();
        const lastName = document.getElementById('clc-last-name').value.trim();
        const email = document.getElementById('clc-email').value.trim();
        const phone = document.getElementById('clc-phone').value.trim();
        const country = document.getElementById('clc-country').value;
        const dob = document.getElementById('clc-dob').value;
        const terms = document.getElementById('clc-terms').checked;

        const emailRegex = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
        if (!emailRegex.test(email)) {
            showError('Please enter a valid email address.');
            return;
        }

        if (phone) {
            if (/\D/.test(phone)) {
                showError('Please enter a valid phone number.');
                return;
            }
            if (phone.trim().length !== 10) {
                showError('Please enter a valid phone number.');
                return;
            }
        }

        if (dob) {
            var today = new Date();
            dobToDate = new Date(dob);
            if (dobToDate.getTime() >= today.setHours(0,0,0,0)) {
                showError('Please enter a valid date of birth.');
                return;
            }
        }

        if (!terms) {
            showError('You must agree to the Terms and Conditions and Privacy Policy.');
            return;
        }

        const formData = {
            first_name: firstName,
            last_name: lastName,
            email: email,
            phone: phone,
            country: country,
            dob: dob,
            terms: terms
        };

        fetch(clcData.apiUrl, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'X-WP-Nonce': clcData.nonce
            },
            body: JSON.stringify(formData)
        })
        .then(response => response.json())
        .then(data => {
            if (data.code === 'invalid_data' || data.message.includes('Validation failed')) {
                showError(data.message);
            } else {
                showSuccess(data.message);
                // Clear form on success
                form.reset();
            }
        })
        .catch(error => {
            showError('An error occurred. Please try again.');
            console.error('Error:', error);
        });

        function showError(msg) {
            messageDiv.textContent = msg;
            if (messageDiv.classList.contains("success")) {
                messageDiv.classList.remove("success");
            }
            messageDiv.classList.add("error");
        }

        function showSuccess(msg) {
            messageDiv.textContent = msg;
            if (messageDiv.classList.contains("error")) {
                messageDiv.classList.remove("error");
            }
            messageDiv.classList.add("success");
        }
    });
});
