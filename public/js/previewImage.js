const inputPreview = document.querySelector('.input-preview');

inputPreview.addEventListener('change', function (event) {
    const file = event.target.files[0];
    if (!file) return;

    const reader = new FileReader();
    reader.onload = function (e) {
        const filePreview = document.querySelector('.file-preview img');
        if (filePreview) {
            filePreview.src = e.target.result;
        } else {
            const wrapper = document.createElement('div');
            wrapper.classList.add('file-preview');

            const img = document.createElement('img');
            img.alt = 'Preview';

            wrapper.appendChild(img);

            // Insert new preview container right after the input field
            inputPreview.insertAdjacentElement('beforebegin', wrapper);

            filePreview = img;
        }

    }
    reader.readAsDataURL(file);
});
