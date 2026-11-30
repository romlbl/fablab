import 'cropperjs/dist/cropper.css';
import cropperImage from './components/cropperImage';

document.addEventListener('alpine:init', () => {
    window.Alpine.data('cropperImage', cropperImage);
});