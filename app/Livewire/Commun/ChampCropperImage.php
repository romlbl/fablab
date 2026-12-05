<?php

namespace App\Livewire\Commun;

use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Livewire\Attributes\Modelable;
use Livewire\Attributes\On;
use Livewire\Component;
use Livewire\WithFileUploads;

class ChampCropperImage extends Component
{
    use WithFileUploads;

    #[Modelable]
    public ?string $value = null;

    public ?string $originalValue = null;

    public string $ratio = '16/9';

    public string $folder = 'projets';

    public ?string $filename = null;

    public $croppedUpload = null;

    public function mount( $ratio = '16/9', $folder = 'projets', $value = null, $filename = null){
        $this->ratio = $ratio;
        $this->folder = $this->sanitizeFolder($folder);
        $this->filename = $filename;
        $this->value = $value;
        $this->originalValue = $value;
    }

    #[On('cropper-set-image')]
    public function setImage($path, $filename = null){
        $this->cleanupIfTemp($this->value);
        $this->value = $path;
        $this->originalValue = $path;

        if ($filename !== null) {
            $this->filename = $filename;
        }
    }

    public function updatedCroppedUpload() {
        $this->validate([
            'croppedUpload' => ['required', 'image', 'max:5120'],
        ]);

        // Si une deja image temporaire, on la supprime
        $this->cleanupIfTemp($this->value);

        $tempName = Str::uuid() . '.webp';
        $this->value = $this->croppedUpload->storeAs('_cropper_temp', $tempName, 'public');
        $this->croppedUpload = null;
    }

    public function removeImage() {
        $this->cleanupIfTemp($this->value);
        $this->value = null;
    }

    #[On('cropper-discard')]
    public function discard() {
        $this->cleanupIfTemp($this->value);
        $this->value = $this->originalValue;
    }


    public static function finaliserImage($currentPath, $originalPath, $folder = 'projets', $filename = null){
        $folder = trim(preg_replace('/[^a-zA-Z0-9\/_-]/', '', trim($folder, '/')), '/') ?: 'uploads';

        // qi image supprimée
        if ($currentPath === null) {
            if ($originalPath && Storage::disk('public')->exists($originalPath)) {
                Storage::disk('public')->delete($originalPath);
            }

            return null;
        }

        // nouvelle image temp recadrée -> on la déplace dans $folder
        if (str_starts_with($currentPath, '_cropper_temp/')) {
            if (! Storage::disk('public')->exists($currentPath)) {
                return $originalPath;
            }

            $baseName = $filename ? Str::slug(pathinfo($filename, PATHINFO_FILENAME)) : '';
            $targetFilename = ($baseName !== '' ? $baseName : Str::uuid()) . '.webp';
            $finalPath = $folder . '/' . $targetFilename;

            if ($originalPath && $originalPath !== $finalPath && Storage::disk('public')->exists($originalPath)) {
                Storage::disk('public')->delete($originalPath);
            }

            if (Storage::disk('public')->exists($finalPath)) {
                Storage::disk('public')->delete($finalPath);
            }

            Storage::disk('public')->move($currentPath, $finalPath);

            // Nettoyer dossier _cropper_temp si vide
            if (empty(Storage::disk('public')->files('_cropper_temp'))) {
                Storage::disk('public')->deleteDirectory('_cropper_temp');
            }

            return $finalPath;
        }

        // si rien changé
        return $currentPath;
    }

    public function getPreviewUrlProperty(){
        if ($this->value && Storage::disk('public')->exists($this->value)) {
            $url = Storage::disk('public')->url($this->value);
            $version = Storage::disk('public')->lastModified($this->value);

            return $url . '?v=' . $version;
        }

        return null;
    }

    protected function cleanupIfTemp($path){
        if ($path && str_starts_with($path, '_cropper_temp/') && Storage::disk('public')->exists($path)) {
            Storage::disk('public')->delete($path);
        }
    }

    protected function sanitizeFolder($folder) {
        $cleaned = preg_replace('/[^a-zA-Z0-9\/_-]/', '', trim($folder, '/'));

        return $cleaned !== '' ? $cleaned : 'uploads';
    }

    public function getAspectRatioFloatProperty() {
        if (! str_contains($this->ratio, '/')) {
            return is_numeric($this->ratio) ? (float) $this->ratio : 16 / 9;
        }

        [$w, $h] = array_map('floatval', explode('/', $this->ratio, 2));

        return ($w > 0 && $h > 0) ? ($w / $h) : (16 / 9);
    }

    public function getCssAspectRatioProperty(){
        if (str_contains($this->ratio, '/')) {
            [$w, $h] = array_map('trim', explode('/', $this->ratio, 2));

            return "{$w} / {$h}";
        }

        return is_numeric($this->ratio) ? (string) $this->ratio : '16 / 9';
    }

    public function render(){
        return view('livewire.commun.champ-cropper-image');
    }
}