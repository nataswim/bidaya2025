<?php

namespace App\Http\Controllers\User;

use App\Http\Controllers\Controller;
use App\Services\TrainingProgressService;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Page « Mes progrès » de l'espace membre (lecture seule, à partir du calendrier).
 */
class ProgressController extends Controller
{
    public function index(Request $request, TrainingProgressService $progress): View
    {
        $user = $request->user();

        // Même règle que la planification : premium, éditeur, administrateur
        if (!($user->hasRole('user') || $user->hasRole('editor') || $user->hasRole('admin'))) {
            abort(403, 'Cette fonctionnalité est réservée aux membres premium');
        }

        return view('user.progress.index', [
            'stats' => $progress->forUser($user),
        ]);
    }
}
