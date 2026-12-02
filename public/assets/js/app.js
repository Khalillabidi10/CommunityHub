document.addEventListener('DOMContentLoaded', () => {
    // Prévisualisation sécurisée d'image avant upload (sans innerHTML)
    document.querySelectorAll('input[type="file"][data-preview-target]').forEach((input) => {
        input.addEventListener('change', (event) => {
            const targetId = input.getAttribute('data-preview-target');
            const previewImg = document.getElementById(targetId);
            if (!previewImg) return;

            const file = event.target.files && event.target.files[0];
            if (!file) {
                previewImg.classList.add('d-none');
                previewImg.removeAttribute('src');
                return;
            }

            const allowedTypes = ['image/jpeg', 'image/png', 'image/webp'];
            if (!allowedTypes.includes(file.type)) {
                alert('Format non supporté. Veuillez choisir une image JPEG, PNG ou WebP.');
                input.value = '';
                previewImg.classList.add('d-none');
                return;
            }

            const reader = new FileReader();
            reader.onload = (e) => {
                previewImg.src = e.target.result;
                previewImg.classList.remove('d-none');
            };
            reader.readAsDataURL(file);
        });
    });

    // Confirmation sur les formulaires sensibles (suppression, annulation)
    document.querySelectorAll('form[data-confirm]').forEach((form) => {
        form.addEventListener('submit', (event) => {
            const message = form.getAttribute('data-confirm') || 'Confirmer cette action ?';
            if (!window.confirm(message)) {
                event.preventDefault();
            }
        });
    });
});
