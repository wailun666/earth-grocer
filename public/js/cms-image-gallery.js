(function () {
    function initGallery(root) {
        if (!root) return;

        const fileInput = document.querySelector(root.dataset.inputSelector || 'input[name="images[]"]');
        const previewList = root.querySelector('[data-gallery-previews]');
        const lightbox = root.querySelector('[data-gallery-lightbox]');
        const lightboxImg = lightbox ? lightbox.querySelector('img') : null;
        const prevBtn = lightbox ? lightbox.querySelector('[data-gallery-prev]') : null;
        const nextBtn = lightbox ? lightbox.querySelector('[data-gallery-next]') : null;
        const deleteAction = root.dataset.deleteAction || '';
        const entityKey = root.dataset.entityKey || '';
        const entityId = root.dataset.entityId || '';
        const confirmText = root.dataset.confirmText || 'Remove this image?';

        let gallery = [];
        let currentIndex = -1;
        let deleteForm = null;

        function rebuildGallery() {
            gallery = Array.from(root.querySelectorAll('.cms-gallery__img'));
            gallery.forEach((img, idx) => {
                img.dataset.galleryIndex = String(idx);
            });
        }

        function openLightbox(img) {
            if (!lightbox || !lightboxImg || !img) return;
            lightboxImg.src = img.dataset.full || img.src;
            lightbox.classList.add('is-open');
            currentIndex = parseInt(img.dataset.galleryIndex || '-1', 10);
        }

        function closeLightbox() {
            if (!lightbox || !lightboxImg) return;
            lightbox.classList.remove('is-open');
            lightboxImg.src = '';
            currentIndex = -1;
        }

        function showByIndex(idx) {
            if (!gallery.length) return;
            const normalized = ((idx % gallery.length) + gallery.length) % gallery.length;
            const target = gallery[normalized];
            if (target) {
                openLightbox(target);
            }
        }

        function ensureDeleteForm() {
            if (deleteForm || !deleteAction) {
                return;
            }
            deleteForm = document.createElement('form');
            deleteForm.method = 'POST';
            deleteForm.action = deleteAction;
            deleteForm.style.display = 'none';
            deleteForm.innerHTML = `
                <input type="hidden" name="image_id" value="">
                ${entityKey ? `<input type="hidden" name="${entityKey}" value="">` : ''}
            `;
            document.body.appendChild(deleteForm);
        }

        root.addEventListener('click', (event) => {
            const removeBtn = event.target.closest('.cms-gallery__remove');
            if (removeBtn) {
                if (!deleteAction) return;
                const imageId = removeBtn.dataset.imageId;
                if (!imageId) return;
                if (confirmText && !window.confirm(confirmText)) return;
                ensureDeleteForm();
                if (!deleteForm) return;
                const imageInput = deleteForm.querySelector('input[name="image_id"]');
                if (imageInput) {
                    imageInput.value = imageId;
                }
                if (entityKey) {
                    const entityInput = deleteForm.querySelector(`input[name="${entityKey}"]`);
                    if (entityInput) {
                        entityInput.value = removeBtn.dataset.entityId || entityId || '';
                    }
                }
                deleteForm.submit();
                return;
            }

            const img = event.target.closest('.cms-gallery__img');
            if (img && root.contains(img)) {
                openLightbox(img);
            }
        });

        if (lightbox) {
            lightbox.addEventListener('click', (event) => {
                if (event.target === lightbox) {
                    closeLightbox();
                }
            });
        }

        if (prevBtn) {
            prevBtn.addEventListener('click', (event) => {
                event.stopPropagation();
                showByIndex(currentIndex - 1);
            });
        }

        if (nextBtn) {
            nextBtn.addEventListener('click', (event) => {
                event.stopPropagation();
                showByIndex(currentIndex + 1);
            });
        }

        document.addEventListener('keydown', (event) => {
            if (event.key === 'Escape' && lightbox && lightbox.classList.contains('is-open')) {
                closeLightbox();
            }
        });

        if (fileInput && previewList) {
            fileInput.addEventListener('change', (event) => {
                previewList.innerHTML = '';
                const files = Array.from(event.target.files || []);
                files.forEach((file) => {
                    if (!file.type.match(/^image\//)) return;
                    const reader = new FileReader();
                    reader.onload = (e) => {
                        const wrapper = document.createElement('div');
                        wrapper.className = 'cms-gallery__item cms-gallery__item--preview';

                        const img = document.createElement('img');
                        img.className = 'cms-gallery__img';
                        img.src = e.target?.result || '';
                        img.alt = file.name || 'Preview';

                        wrapper.appendChild(img);
                        previewList.appendChild(wrapper);
                        rebuildGallery();
                    };
                    reader.readAsDataURL(file);
                });
                rebuildGallery();
            });
        }

        rebuildGallery();
    }

    document.addEventListener('DOMContentLoaded', () => {
        document.querySelectorAll('.cms-gallery').forEach(initGallery);
    });
})();
