<?php

namespace App\Http\Controllers;

use App\Services\BilanDonnees;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;

class BilanPdfController extends Controller
{
    public function __invoke(Request $request)
    {
        $filtres = $request->validate([
            'debut' => ['nullable', 'date'],
            'fin'   => ['nullable', 'date'],
        ]);

        $bilan = new BilanDonnees($filtres['debut'] ?? null, $filtres['fin'] ?? null);

        return Pdf::loadView('pdf.bilan', ['b' => $bilan])
            ->setPaper('a4')
            ->download('bilan-fablab-' . now()->format('Y-m-d') . '.pdf');
    }
}