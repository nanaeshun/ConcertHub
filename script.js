document.addEventListener('DOMContentLoaded', function() {
    // Smooth scroll for anchor links
    document.querySelectorAll('a[href^="#"]').forEach(anchor => {
        anchor.addEventListener('click', function(e) {
            e.preventDefault();
            const target = document.querySelector(this.getAttribute('href'));
            if (target) target.scrollIntoView({ behavior: 'smooth' });
        });
    });

    // Add active class to current nav
    const currentPath = window.location.pathname;
    document.querySelectorAll('nav a').forEach(link => {
        if (link.getAttribute('href') === currentPath.split('/').pop()) {
            link.classList.add('active');
        }
    });

    // Form validation enhancement
    const forms = document.querySelectorAll('form');
    forms.forEach(form => {
        form.addEventListener('submit', function(e) {
            const required = form.querySelectorAll('[required]');
            for (let field of required) {
                if (!field.value.trim()) {
                    e.preventDefault();
                    field.style.borderColor = '#ff4757';
                    alert('Please fill all required fields');
                    return;
                }
            }
        });
    });
});


let metadata = {
    concert_id: document.getElementById('concert_id').value,
    tier_id: document.getElementById('tier_id').value,
    quantity: document.getElementById('quantity').value,
    fullname: document.getElementById('fullname').value,
    phone: document.getElementById('phone').value
};

// Inside Paystack setup:
handler = PaystackPop.setup({
    key: '<?php echo PAYSTACK_PUBLIC_KEY; ?>',
    email: userEmail,
    amount: totalAmount * 100,
    currency: 'GHS',
    ref: 'TXN_' + Math.floor(Math.random() * 1000000000),
    metadata: metadata,
    callback: function(response) {
        window.location.href = 'payment-callback.php?reference=' + response.reference;
    }
});