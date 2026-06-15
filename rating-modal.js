// js/rating-modal.js
let ratingModalActive = false;

function createRatingModal() {
    if (ratingModalActive) return;
    ratingModalActive = true;

    const modal = document.createElement('div');
    modal.id = 'rating-modal';
    modal.innerHTML = `
        <div class="modal-overlay">
            <div class="modal-content glass-card">
                <button class="modal-close">&times;</button>
                <h3><i class="fas fa-star"></i> Rate ConcertHub</h3>
                <p>How would you rate your experience?</p>
                <div class="stars">
                    <i class="far fa-star" data-rating="1"></i>
                    <i class="far fa-star" data-rating="2"></i>
                    <i class="far fa-star" data-rating="3"></i>
                    <i class="far fa-star" data-rating="4"></i>
                    <i class="far fa-star" data-rating="5"></i>
                </div>
                <textarea id="rating-review" placeholder="Optional: tell us what you think..." rows="3"></textarea>
                <button id="submit-rating" class="btn-primary">Submit Rating</button>
                <button id="close-rating" class="btn-secondary">Maybe Later</button>
                <div id="rating-message"></div>
            </div>
        </div>
    `;
    document.body.appendChild(modal);

    const style = document.createElement('style');
    style.textContent = `
        .modal-overlay {
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: rgba(0,0,0,0.7);
            backdrop-filter: blur(4px);
            display: flex;
            align-items: center;
            justify-content: center;
            z-index: 10000;
        }
        .modal-content {
            background: rgba(26,26,46,0.95);
            backdrop-filter: blur(12px);
            border-radius: 32px;
            padding: 30px;
            max-width: 450px;
            width: 90%;
            text-align: center;
            position: relative;
        }
        .modal-close {
            position: absolute;
            top: 15px;
            right: 20px;
            background: none;
            border: none;
            font-size: 28px;
            cursor: pointer;
            color: white;
        }
        .stars {
            display: flex;
            justify-content: center;
            gap: 15px;
            margin: 20px 0;
            font-size: 32px;
            cursor: pointer;
        }
        .stars i { transition: 0.2s; color: #ddd; }
        .stars i.fas, .stars i.hovered { color: #f39c12; }
        textarea {
            width: 100%;
            padding: 10px;
            border-radius: 16px;
            background: rgba(255,255,255,0.1);
            border: 1px solid rgba(255,255,255,0.2);
            color: white;
            margin-bottom: 15px;
        }
        #rating-message { margin-top: 15px; font-size: 14px; }
        .btn-primary {
            background: #6c63ff;
            color: white;
            border: none;
            padding: 10px 20px;
            border-radius: 40px;
            cursor: pointer;
            font-weight: 600;
            margin-right: 10px;
        }
        .btn-secondary {
            background: rgba(108,99,255,0.3);
            color: white;
            border: 1px solid #6c63ff;
            padding: 10px 20px;
            border-radius: 40px;
            cursor: pointer;
            font-weight: 600;
        }
    `;
    document.head.appendChild(style);

    let selectedRating = 0;
    const stars = modal.querySelectorAll('.stars i');

    stars.forEach(star => {
        star.addEventListener('mouseenter', () => highlightStars(parseInt(star.dataset.rating)));
        star.addEventListener('mouseleave', () => highlightStars(selectedRating));
        star.addEventListener('click', () => {
            selectedRating = parseInt(star.dataset.rating);
            highlightStars(selectedRating);
        });
    });

    function highlightStars(rating) {
        stars.forEach((star, idx) => {
            star.className = idx < rating ? 'fas fa-star' : 'far fa-star';
        });
    }

    document.getElementById('submit-rating').addEventListener('click', () => {
        if (selectedRating === 0) {
            document.getElementById('rating-message').innerHTML = '<span style="color:#e74c3c;">Please select a rating</span>';
            return;
        }
        const review = document.getElementById('rating-review').value;
        fetch('/concert-booking/includes/rating.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
            body: 'rating=' + selectedRating + '&review=' + encodeURIComponent(review)
        })
        .then(res => res.json())
        .then(data => {
            if (data.success) {
                document.getElementById('rating-message').innerHTML = '<span style="color:#2ecc71;">' + data.message + '</span>';
                localStorage.setItem('concerthub_rated', 'true');
                setTimeout(() => modal.remove(), 2000);
            } else {
                document.getElementById('rating-message').innerHTML = '<span style="color:#e74c3c;">' + data.message + '</span>';
            }
        })
        .catch(() => {
            document.getElementById('rating-message').innerHTML = '<span style="color:#e74c3c;">Network error. Please try again.</span>';
        });
    });

    document.getElementById('close-rating').addEventListener('click', () => modal.remove());
    modal.querySelector('.modal-close').addEventListener('click', () => modal.remove());
}

document.addEventListener('DOMContentLoaded', () => {
    const hasRated = localStorage.getItem('concerthub_rated') === 'true';
    if (!hasRated) {
        setTimeout(() => createRatingModal(), 5000);
    }
});