const vehiclePhotoInput = document.querySelector('[data-vehicle-photo-input]');
const vehiclePhotoPreview = document.querySelector('[data-vehicle-photo-preview]');
const vehiclePhotoPlaceholder = document.querySelector('[data-vehicle-photo-placeholder]');

if (vehiclePhotoInput && vehiclePhotoPreview) {
    let previewUrl = null;

    vehiclePhotoInput.addEventListener('change', () => {
        const [file] = vehiclePhotoInput.files;

        if (!file) {
            return;
        }

        if (previewUrl) {
            URL.revokeObjectURL(previewUrl);
        }

        previewUrl = URL.createObjectURL(file);
        vehiclePhotoPreview.src = previewUrl;
        vehiclePhotoPreview.hidden = false;

        if (vehiclePhotoPlaceholder) {
            vehiclePhotoPlaceholder.hidden = true;
        }
    });

    window.addEventListener('pagehide', () => {
        if (previewUrl) {
            URL.revokeObjectURL(previewUrl);
        }
    }, { once: true });
}
