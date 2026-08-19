/**
 * Camera & Photo Upload Enhancement Module for Toilet Monitor
 * Supports:
 * - Live Camera capture (HTML5 getUserMedia, back/front camera toggle)
 * - Shutter sound / visual flash animation
 * - Drag & Drop / File input selection
 * - Unified preview list with instant deletion & count badge
 * - DataTransfer synchronization with HTML form file input
 * - Global image lightbox modal
 */

(function () {
    'use strict';

    // Global Lightbox
    function initLightbox() {
        let lightbox = document.getElementById('tm-lightbox');
        if (!lightbox) {
            lightbox = document.createElement('div');
            lightbox.id = 'tm-lightbox';
            lightbox.className = 'tm-lightbox';
            lightbox.innerHTML = `
                <div class="tm-lightbox-backdrop"></div>
                <div class="tm-lightbox-content">
                    <img class="tm-lightbox-img" src="" alt="Preview">
                    <button type="button" class="tm-lightbox-close" title="Close">&times;</button>
                </div>
            `;
            document.body.appendChild(lightbox);

            const closeBtn = lightbox.querySelector('.tm-lightbox-close');
            const backdrop = lightbox.querySelector('.tm-lightbox-backdrop');

            function close() {
                lightbox.classList.remove('active');
            }

            closeBtn.addEventListener('click', close);
            backdrop.addEventListener('click', close);
            document.addEventListener('keydown', (e) => {
                if (e.key === 'Escape' && lightbox.classList.contains('active')) {
                    close();
                }
            });
        }

        const imgElement = lightbox.querySelector('.tm-lightbox-img');

        document.addEventListener('click', function (e) {
            const target = e.target.closest('.photo-grid img, .photo-grid a, .camera-preview-item img');
            if (target) {
                // If it's inside an anchor with href or img itself
                let src = '';
                if (target.tagName === 'IMG') {
                    src = target.src;
                } else if (target.tagName === 'A') {
                    src = target.href;
                }

                if (src && !src.endsWith('#') && !target.closest('.camera-delete-btn')) {
                    e.preventDefault();
                    imgElement.src = src;
                    lightbox.classList.add('active');
                }
            }
        });
    }

    // Camera Uploader Component
    function initCameraUploader(container) {
        if (!container) return;

        const fileInput = container.querySelector('input[type="file"]');
        const cameraBox = container.querySelector('.camera-box');
        const video = container.querySelector('.camera-video');
        const canvas = container.querySelector('.camera-canvas') || document.createElement('canvas');
        const btnOpenCamera = container.querySelector('.btn-open-camera');
        const btnCloseCamera = container.querySelector('.btn-close-camera');
        const btnSnapPhoto = container.querySelector('.btn-snap-photo');
        const btnSwitchCamera = container.querySelector('.btn-switch-camera');
        const btnChooseFile = container.querySelector('.btn-choose-file');
        const previewContainer = container.querySelector('.camera-preview-list');
        const dropzone = container.querySelector('.camera-dropzone');
        const countBadge = container.querySelector('.photo-count-badge');
        const form = container.closest('form');

        let currentStream = null;
        let facingMode = 'environment'; // default to rear/back camera
        let filesList = []; // Array of File objects

        // Update File Input using DataTransfer
        function syncFileInput() {
            const dt = new DataTransfer();
            filesList.forEach((file) => dt.items.add(file));
            fileInput.files = dt.files;

            // Update badge count
            if (countBadge) {
                if (filesList.length > 0) {
                    countBadge.textContent = `${filesList.length} photo(s) selected`;
                    countBadge.style.display = 'inline-block';
                } else {
                    countBadge.textContent = '';
                    countBadge.style.display = 'none';
                }
            }

            renderPreviews();
        }

        // Render preview thumbnails
        function renderPreviews() {
            if (!previewContainer) return;
            previewContainer.innerHTML = '';

            filesList.forEach((file, index) => {
                const item = document.createElement('div');
                item.className = 'camera-preview-item';

                const img = document.createElement('img');
                img.alt = file.name || `Photo ${index + 1}`;
                img.title = 'Click to zoom';

                const url = URL.createObjectURL(file);
                img.src = url;

                const delBtn = document.createElement('button');
                delBtn.type = 'button';
                delBtn.className = 'camera-delete-btn';
                delBtn.innerHTML = '&times;';
                delBtn.title = 'Remove this photo';
                delBtn.addEventListener('click', (e) => {
                    e.stopPropagation();
                    URL.revokeObjectURL(url);
                    filesList.splice(index, 1);
                    syncFileInput();
                });

                const label = document.createElement('span');
                label.className = 'camera-preview-label';
                label.textContent = `#${index + 1}`;

                item.appendChild(img);
                item.appendChild(delBtn);
                item.appendChild(label);
                previewContainer.appendChild(item);
            });
        }

        // Add file(s)
        function addFiles(newFiles) {
            for (let i = 0; i < newFiles.length; i++) {
                const file = newFiles[i];
                if (!file.type.startsWith('image/')) {
                    alert(`"${file.name}" is not an image file.`);
                    continue;
                }
                // 5MB limit check
                if (file.size > 5 * 1024 * 1024) {
                    alert(`"${file.name}" exceeds the 5MB file size limit.`);
                    continue;
                }
                filesList.push(file);
            }
            syncFileInput();
        }

        // Camera functions
        async function startCamera() {
            stopCamera();

            if (!navigator.mediaDevices || !navigator.mediaDevices.getUserMedia) {
                alert('Your browser or connection does not support live camera access. Please use the file upload option.');
                return;
            }

            try {
                const constraints = {
                    video: {
                        facingMode: { ideal: facingMode },
                        width: { ideal: 1920 },
                        height: { ideal: 1080 }
                    },
                    audio: false
                };

                const stream = await navigator.mediaDevices.getUserMedia(constraints);
                currentStream = stream;
                video.srcObject = stream;
                await video.play();

                cameraBox.classList.add('active');
                if (btnOpenCamera) btnOpenCamera.style.display = 'none';
            } catch (err) {
                console.error('Camera access error:', err);
                let msg = 'Unable to access camera. Please check your camera permissions.';
                if (err.name === 'NotAllowedError' || err.name === 'PermissionDeniedError') {
                    msg = 'Camera permission was denied. Please allow camera access in browser settings.';
                } else if (err.name === 'NotFoundError' || err.name === 'DevicesNotFoundError') {
                    msg = 'No camera device found.';
                }
                alert(msg);
            }
        }

        function stopCamera() {
            if (currentStream) {
                currentStream.getTracks().forEach((track) => track.stop());
                currentStream = null;
            }
            if (video) {
                video.srcObject = null;
            }
            if (cameraBox) {
                cameraBox.classList.remove('active');
            }
            if (btnOpenCamera) {
                btnOpenCamera.style.display = 'inline-flex';
            }
        }

        function switchCamera() {
            facingMode = (facingMode === 'environment') ? 'user' : 'environment';
            startCamera();
        }

        function takeSnapshot() {
            if (!currentStream || !video.videoWidth) {
                alert('Camera is not ready yet. Please wait a moment.');
                return;
            }

            // Flash effect
            const flash = container.querySelector('.camera-flash') || document.createElement('div');
            flash.className = 'camera-flash';
            cameraBox.appendChild(flash);
            setTimeout(() => flash.remove(), 250);

            // Capture from video to canvas
            canvas.width = video.videoWidth;
            canvas.height = video.videoHeight;
            const ctx = canvas.getContext('2d');
            ctx.drawImage(video, 0, 0, canvas.width, canvas.height);

            // Convert canvas to Blob
            canvas.toBlob((blob) => {
                if (!blob) {
                    alert('Failed to capture photo.');
                    return;
                }
                const now = new Date();
                const pad = (n) => String(n).padStart(2, '0');
                const timeStr = `${now.getFullYear()}${pad(now.getMonth() + 1)}${pad(now.getDate())}_${pad(now.getHours())}${pad(now.getMinutes())}${pad(now.getSeconds())}`;
                const filename = `photo_${timeStr}.jpg`;

                const file = new File([blob], filename, { type: 'image/jpeg' });
                addFiles([file]);
            }, 'image/jpeg', 0.92);
        }

        // Event listeners
        if (btnOpenCamera) {
            btnOpenCamera.addEventListener('click', (e) => {
                e.preventDefault();
                startCamera();
            });
        }

        if (btnCloseCamera) {
            btnCloseCamera.addEventListener('click', (e) => {
                e.preventDefault();
                stopCamera();
            });
        }

        if (btnSwitchCamera) {
            btnSwitchCamera.addEventListener('click', (e) => {
                e.preventDefault();
                switchCamera();
            });
        }

        if (btnSnapPhoto) {
            btnSnapPhoto.addEventListener('click', (e) => {
                e.preventDefault();
                takeSnapshot();
            });
        }

        const chooseFileBtns = container.querySelectorAll('.btn-choose-file');
        chooseFileBtns.forEach((btn) => {
            btn.addEventListener('click', (e) => {
                // If clicked on an inner child or the button/dropzone itself
                if (e.target.closest('.btn-snap') || e.target.closest('.camera-delete-btn')) return;
                e.preventDefault();
                fileInput.click();
            });
        });

        if (fileInput) {
            fileInput.addEventListener('change', (e) => {
                if (e.target.files && e.target.files.length > 0) {
                    addFiles(e.target.files);
                }
            });
        }

        // Drag and Drop
        if (dropzone) {
            ['dragenter', 'dragover'].forEach((eventName) => {
                dropzone.addEventListener(eventName, (e) => {
                    e.preventDefault();
                    e.stopPropagation();
                    dropzone.classList.add('dragover');
                });
            });

            ['dragleave', 'drop'].forEach((eventName) => {
                dropzone.addEventListener(eventName, (e) => {
                    e.preventDefault();
                    e.stopPropagation();
                    dropzone.classList.remove('dragover');
                });
            });

            dropzone.addEventListener('drop', (e) => {
                e.preventDefault();
                e.stopPropagation();
                if (e.dataTransfer && e.dataTransfer.files && e.dataTransfer.files.length > 0) {
                    addFiles(e.dataTransfer.files);
                }
            });
        }

        // Form validation before submit
        if (form) {
            form.addEventListener('submit', (e) => {
                if (fileInput.hasAttribute('required') && filesList.length === 0) {
                    e.preventDefault();
                    alert('Please take or upload at least one photo showing the toilet condition before submitting.');
                } else {
                    stopCamera();
                }
            });
        }
    }

    // Auto-init on DOMContentLoaded
    document.addEventListener('DOMContentLoaded', () => {
        initLightbox();
        document.querySelectorAll('.camera-uploader-widget').forEach((el) => {
            initCameraUploader(el);
        });
    });
})();
