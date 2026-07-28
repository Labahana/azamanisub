/**
 * JavaScript for Authentication Pages
 *
 * Handles multi-step registration form logic.
 */

function nextStep(currentStepNum, nextStepNum) {
    if (validateStep(currentStepNum)) {
        document.getElementById('step' + currentStepNum).style.display = 'none';
        document.getElementById('step' + nextStepNum).style.display = 'block';
    }
}

function prevStep(currentStepNum, prevStepNum) {
    document.getElementById('step' + currentStepNum).style.display = 'none';
    document.getElementById('step' + prevStepNum).style.display = 'block';
}

function validateStep(stepNum) {
    let isValid = true;
    const step = document.getElementById('step' + stepNum);
    const inputs = step.querySelectorAll('input[required], select[required]');

    inputs.forEach(input => {
        if (!input.value.trim()) {
            isValid = false;
            // You can add more specific error handling here, like highlighting the field
            console.error(input.id + ' is required.');
            alert(input.labels[0].innerText + ' is required.');
        }

        if (input.type === 'email' && input.value.trim() && !/\S+@\S+\.\S+/.test(input.value)) {
            isValid = false;
            alert('Please enter a valid email address.');
        }

        if (input.type === 'tel' && !/^[0-9]{10,14}$/.test(input.value.replace(/\s+/g, ''))) {
            isValid = false;
            alert('Please enter a valid phone number.');
        }
    });

    return isValid;
}

// Attach a submit listener to the form to validate the final step before submitting
document.getElementById('regForm').addEventListener('submit', function(event) {
    const password = document.getElementById('password').value;
    const confirmPassword = document.getElementById('confirm_password').value;
    const pin = document.getElementById('transaction_pin').value;

    if (password.length < 8) {
        alert('Password must be at least 8 characters long.');
        event.preventDefault();
        return;
    }

    if (password !== confirmPassword) {
        alert('Passwords do not match.');
        event.preventDefault();
        return;
    }

    if (!/^\d{4}$/.test(pin)) {
        alert('Transaction PIN must be exactly 4 digits.');
        event.preventDefault();
        return;
    }
});
