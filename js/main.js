/**
 * Résidence Madior - Main JavaScript
 * Gestion des interactions et fonctionnalités dynamiques
 */

// ==================== SMOOTH SCROLLING ====================
document.querySelectorAll('a[href^="#"]').forEach(anchor => {
    anchor.addEventListener('click', function (e) {
        e.preventDefault();
        const target = document.querySelector(this.getAttribute('href'));
        if (target) {
            target.scrollIntoView({
                behavior: 'smooth',
                block: 'start'
            });
            // Fermer le menu mobile si ouvert
            const navbarCollapse = document.querySelector('.navbar-collapse');
            if (navbarCollapse.classList.contains('show')) {
                navbarCollapse.classList.remove('show');
            }
        }
    });
});

// ==================== NAVBAR SCROLL EFFECT ====================
window.addEventListener('scroll', function() {
    const nav = document.getElementById('mainNav');
    if (window.scrollY > 100) {
        nav.classList.add('scrolled');
    } else {
        nav.classList.remove('scrolled');
    }
});

// ==================== SWIPER GALLERY ====================
const gallerySwiper = new Swiper('.gallerySwiper', {
    effect: 'coverflow',
    grabCursor: true,
    centeredSlides: true,
    slidesPerView: 'auto',
    spaceBetween: 30,
    loop: true,
    autoplay: {
        delay: 3500,
        disableOnInteraction: false,
    },
    coverflowEffect: {
        rotate: 50,
        stretch: 0,
        depth: 100,
        modifier: 1,
        slideShadows: true,
    },
    pagination: {
        el: '.swiper-pagination',
        clickable: true,
    },
    navigation: {
        nextEl: '.swiper-button-next',
        prevEl: '.swiper-button-prev',
    },
    breakpoints: {
        320: {
            slidesPerView: 1,
            spaceBetween: 10
        },
        768: {
            slidesPerView: 2,
            spaceBetween: 20
        },
        1024: {
            slidesPerView: 3,
            spaceBetween: 30
        }
    }
});

// ==================== FORM VALIDATION & SUBMISSION ====================
const reservationForm = document.getElementById('reservationForm');
const successMsg = document.getElementById('successMsg');
const errorMsg = document.getElementById('errorMsg');

// Définir la date minimum (aujourd'hui)
const today = new Date().toISOString().split('T')[0];
document.querySelector('input[name="dateArrivee"]').setAttribute('min', today);
document.querySelector('input[name="dateDepart"]').setAttribute('min', today);

// Validation des dates
document.querySelector('input[name="dateArrivee"]').addEventListener('change', function() {
    const dateArrivee = this.value;
    document.querySelector('input[name="dateDepart"]').setAttribute('min', dateArrivee);
});

// Soumission du formulaire
if (reservationForm) {
    reservationForm.addEventListener('submit', function(e) {
        e.preventDefault();
        
        // Récupérer les données du formulaire
        const formData = new FormData(reservationForm);
        
        // Validation des dates
        const dateArrivee = new Date(formData.get('dateArrivee'));
        const dateDepart = new Date(formData.get('dateDepart'));
        
        if (dateDepart <= dateArrivee) {
            showMessage(errorMsg, "La date de départ doit être après la date d'arrivée.");
            return;
        }
        
        // Masquer les messages précédents
        successMsg.classList.add('d-none');
        errorMsg.classList.add('d-none');
        
        // Désactiver le bouton pendant l'envoi
        const submitBtn = reservationForm.querySelector('button[type="submit"]');
        const originalBtnText = submitBtn.innerHTML;
        submitBtn.disabled = true;
        submitBtn.innerHTML = '<i class="bi bi-hourglass-split me-2"></i>Envoi en cours...';
        
        // Envoyer les données au serveur PHP (utilise API_URL défini dans js/config.js)
        fetch(API_URL, {
            method: 'POST',
            body: formData
        })
        .then(response => response.json())
        .then(data => {
            submitBtn.disabled = false;
            submitBtn.innerHTML = originalBtnText;
            
            if (data.success) {
                showMessage(successMsg, data.message);
                reservationForm.reset();
                // Scroll vers le message de succès
                successMsg.scrollIntoView({ behavior: 'smooth', block: 'center' });
            } else {
                showMessage(errorMsg, data.message || "Une erreur est survenue. Veuillez réessayer.");
            }
        })
        .catch(error => {
            console.error('Error:', error);
            submitBtn.disabled = false;
            submitBtn.innerHTML = originalBtnText;
            showMessage(errorMsg, "Erreur de connexion. Veuillez vérifier votre connexion Internet.");
        });
    });
}

// Fonction pour afficher les messages
function showMessage(element, message) {
    element.textContent = message;
    element.classList.remove('d-none');
    setTimeout(() => {
        element.classList.add('d-none');
    }, 8000);
}

// ==================== SCROLL ANIMATIONS ====================
// Observer pour les animations au scroll
const observerOptions = {
    threshold: 0.1,
    rootMargin: '0px 0px -100px 0px'
};

const observer = new IntersectionObserver(function(entries) {
    entries.forEach(entry => {
        if (entry.isIntersecting) {
            entry.target.style.opacity = '1';
            entry.target.style.transform = 'translateY(0)';
        }
    });
}, observerOptions);

// Appliquer l'animation aux cartes
document.addEventListener('DOMContentLoaded', function() {
    const cards = document.querySelectorAll('.advantage-card, .room-card, .testimonial-card');
    cards.forEach(card => {
        card.style.opacity = '0';
        card.style.transform = 'translateY(30px)';
        card.style.transition = 'opacity 0.6s ease, transform 0.6s ease';
        observer.observe(card);
    });
});

// ==================== LAZY LOADING IMAGES ====================
if ('loading' in HTMLImageElement.prototype) {
    // Le navigateur supporte le lazy loading natif
    const images = document.querySelectorAll('img[loading="lazy"]');
    images.forEach(img => {
        img.src = img.src;
    });
} else {
    // Fallback pour les navigateurs plus anciens
    const script = document.createElement('script');
    script.src = 'https://cdnjs.cloudflare.com/ajax/libs/lazysizes/5.3.2/lazysizes.min.js';
    document.body.appendChild(script);
}

// ==================== CALCUL AUTOMATIQUE DU PRIX ====================
function calculateStayPrice() {
    const dateArrivee = document.querySelector('input[name="dateArrivee"]').value;
    const dateDepart = document.querySelector('input[name="dateDepart"]').value;
    const typeChambre = document.querySelector('select[name="typeChambre"]').value;
    
    if (dateArrivee && dateDepart && typeChambre) {
        const date1 = new Date(dateArrivee);
        const date2 = new Date(dateDepart);
        const diffTime = Math.abs(date2 - date1);
        const diffDays = Math.ceil(diffTime / (1000 * 60 * 60 * 24));
        
        const prices = {
            'standard': 45000,
            'deluxe': 75000,
            'studio': 95000
        };
        
        const totalPrice = diffDays * prices[typeChambre];
        
        // Afficher le prix calculé (optionnel)
        console.log(`Nombre de nuits: ${diffDays}, Prix total: ${totalPrice.toLocaleString()} FCFA`);
    }
}

// Écouter les changements pour le calcul automatique
document.querySelector('input[name="dateArrivee"]')?.addEventListener('change', calculateStayPrice);
document.querySelector('input[name="dateDepart"]')?.addEventListener('change', calculateStayPrice);
document.querySelector('select[name="typeChambre"]')?.addEventListener('change', calculateStayPrice);

// ==================== PROTECTION DES FORMULAIRES ====================
// Protection contre les soumissions multiples
let formSubmitting = false;

reservationForm?.addEventListener('submit', function(e) {
    if (formSubmitting) {
        e.preventDefault();
        return false;
    }
    formSubmitting = true;
    setTimeout(() => {
        formSubmitting = false;
    }, 3000);
});

// ==================== ANALYTICS (Optionnel) ====================
// Tracker les clics sur les boutons WhatsApp
document.querySelectorAll('a[href*="wa.me"]').forEach(link => {
    link.addEventListener('click', function() {
        console.log('WhatsApp click tracked');
        // Ici vous pouvez ajouter votre code Google Analytics
        // gtag('event', 'whatsapp_click', { 'event_category': 'engagement' });
    });
});

// Tracker les clics sur les boutons de réservation
document.querySelectorAll('a[href="#reservation"]').forEach(link => {
    link.addEventListener('click', function() {
        console.log('Reservation button clicked');
        // gtag('event', 'reservation_button_click', { 'event_category': 'conversion' });
    });
});

// ==================== CONSOLE WELCOME MESSAGE ====================
console.log('%c Résidence Madior ', 'background: #1a4d2e; color: #c6a055; font-size: 20px; padding: 10px;');
console.log('%c Site développé avec ❤️ ', 'color: #c6a055; font-size: 12px;');