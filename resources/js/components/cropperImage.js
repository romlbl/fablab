import Cropper from 'cropperjs';

export default function cropperImage({ aspectRatio = 16 / 9 }) {
    return {
        aspectRatio,
        cropper: null,
        imageSrc: null,
        isSubmitting: false,

        openFilePicker() {
            this.$refs.fileInput?.click();
        },

        onFileSelected(event) {
            const fichier = event.target.files?.[0];
            if (!fichier) return;

            const lecteur = new FileReader();
            lecteur.onload = (e) => {
                this.imageSrc = e.target.result;

                if (this.$refs.cropDialog && !this.$refs.cropDialog.open) {
                    this.$refs.cropDialog.showModal();
                }

                this.$nextTick(() => {
                    this.initCropper();
                });
            };
            lecteur.readAsDataURL(fichier);

            event.target.value = '';
        },

        initCropper() {
            this.destroyCropper();

            if (!this.$refs.cropImage) return;

            this.cropper = new Cropper(this.$refs.cropImage, {
                aspectRatio: this.aspectRatio,
                viewMode: 1,
                dragMode: 'move',
                autoCropArea: 0.9,
                responsive: true,
                background: false,
            });
        },

        zoom(delta) {
            this.cropper?.zoom(delta);
        },

        rotate(deg) {
            this.cropper?.rotate(deg);
        },

        reset() {
            this.cropper?.reset();
        },

        closeModal() {
            this.destroyCropper();
            this.imageSrc = null;

            if (this.$refs.cropDialog?.open) {
                this.$refs.cropDialog.close();
            }
        },

        applyCrop() {
            if (!this.cropper || this.isSubmitting) return;

            this.isSubmitting = true;

            const toile = this.cropper.getCroppedCanvas({
                maxWidth: 1600,
                maxHeight: 1600,
                imageSmoothingEnabled: true,
                imageSmoothingQuality: 'high',
            });

            if (!toile) {
                this.isSubmitting = false;
                return;
            }

            const typeMime = 'image/webp';
            const qualite = 0.82;

            toile.toBlob((blob) => {
                if (!blob) {
                    this.isSubmitting = false;
                    return;
                }

                const fichier = new File([blob], 'cropped.webp', { type: typeMime });

                this.$wire.upload(
                    'croppedUpload',
                    fichier,
                    () => {
                        this.isSubmitting = false;
                        this.closeModal();
                    },
                    () => {
                        this.isSubmitting = false;
                        alert("Erreur lors de l'envoi de l'image recadrée.");
                    }
                );
            }, typeMime, qualite);
        },

        destroyCropper() {
            if (this.cropper) {
                this.cropper.destroy();
                this.cropper = null;
            }
        },
    };
}