document.addEventListener('DOMContentLoaded', function () {
    // --- Menu mobile ---
    var navToggle = document.getElementById('navToggle');
    var mainNav = document.getElementById('mainNav');
    if (navToggle && mainNav) {
        navToggle.addEventListener('click', function () {
            mainNav.classList.toggle('open');
        });
    }

    // --- Géolocalisation : bouton "Utiliser ma position" ---
    document.querySelectorAll('[data-geoloc-button]').forEach(function (button) {
        button.addEventListener('click', function () {
            if (!navigator.geolocation) {
                alert("La géolocalisation n'est pas supportée par votre navigateur.");
                return;
            }
            var latField = document.querySelector(button.dataset.latTarget);
            var lngField = document.querySelector(button.dataset.lngTarget);
            button.textContent = 'Localisation en cours...';

            navigator.geolocation.getCurrentPosition(function (position) {
                if (latField) latField.value = position.coords.latitude.toFixed(6);
                if (lngField) lngField.value = position.coords.longitude.toFixed(6);
                button.textContent = '📍 Position détectée';
            }, function () {
                alert("Impossible de récupérer votre position. Vérifiez les autorisations de votre navigateur.");
                button.textContent = '📍 Utiliser ma position';
            });
        });
    });

    // --- Scroll automatique vers le bas de la conversation ---
    var chatMessages = document.querySelector('.chat-messages');
    if (chatMessages) {
        chatMessages.scrollTop = chatMessages.scrollHeight;
    }

    // --- Confirmation avant suppression ---
    document.querySelectorAll('[data-confirm]').forEach(function (form) {
        form.addEventListener('submit', function (event) {
            if (!confirm(form.dataset.confirm || 'Confirmez-vous cette action ?')) {
                event.preventDefault();
            }
        });
    });

    // --- Aperçu image avant envoi (formulaire produit) ---
    var imageInput = document.querySelector('#productImageInput');
    var imagePreview = document.querySelector('#productImagePreview');
    if (imageInput && imagePreview) {
        imageInput.addEventListener('change', function () {
            var file = imageInput.files[0];
            if (file) {
                imagePreview.src = URL.createObjectURL(file);
                imagePreview.style.display = 'block';
            }
        });
    }

    // --- Fermeture automatique des messages flash ---
    document.querySelectorAll('.flash').forEach(function (flash) {
        setTimeout(function () {
            flash.style.transition = 'opacity 0.5s ease';
            flash.style.opacity = '0';
            setTimeout(function () { flash.remove(); }, 500);
        }, 5000);
    });
});
