<?php

namespace App\Livewire\Admin;

use App\Models\Collaborateurs;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rules\Password;
use Livewire\Attributes\On;
use Livewire\Component;

class PasswordModal extends Component
{
    public string $motDePasseActuel = '';
    public string $nouveauMotDePasse = '';
    public string $confirmationMotDePasse = '';
    public bool $misAJour = false;

    #[On('ouvrir-mdp')]
    public function reinitialiserFormulaire(): void
    {
        $this->reset(['motDePasseActuel', 'nouveauMotDePasse', 'confirmationMotDePasse', 'misAJour']);
        $this->resetValidation();
    }

    public function mettreAJourMotDePasse(): void
    {
        $this->misAJour = false;

        $this->validate([
            'motDePasseActuel' => ['required', 'string'],
            'nouveauMotDePasse' => ['required', 'string', Password::min(8), 'different:motDePasseActuel'],
            'confirmationMotDePasse' => ['required', 'string', 'same:nouveauMotDePasse'],
        ], [
            'motDePasseActuel.required' => 'Veuillez saisir votre mot de passe actuel.',
            'nouveauMotDePasse.required' => 'Veuillez saisir un nouveau mot de passe.',
            'nouveauMotDePasse.min' => 'Le nouveau mot de passe doit contenir au moins :min caractères.',
            'nouveauMotDePasse.different' => 'Le nouveau mot de passe doit être différent de l’actuel.',
            'confirmationMotDePasse.required' => 'Veuillez confirmer le nouveau mot de passe.',
            'confirmationMotDePasse.same' => 'La confirmation ne correspond pas au nouveau mot de passe.',
        ]);

        $userId = session('auth_user_id');
        $collaborateur = $userId ? Collaborateurs::find($userId) : null;

        if (! $collaborateur) {
            $this->addError('motDePasseActuel', 'Session expirée ou utilisateur introuvable. Veuillez vous reconnecter.');
            return;
        }

        if (! Hash::check($this->motDePasseActuel, (string) $collaborateur->mdp_hash)) {
            $this->addError('motDePasseActuel', 'Le mot de passe actuel est incorrect.');
            return;
        }

        $collaborateur->update([
            'mdp_hash' => Hash::make($this->nouveauMotDePasse),
        ]);

        $this->reset(['motDePasseActuel', 'nouveauMotDePasse', 'confirmationMotDePasse']);
        $this->resetValidation();
        $this->misAJour = true;

        $this->dispatch('fermer-mdp');
    }

    public function render()
    {
        return view('livewire.admin.password-modal');
    }
}