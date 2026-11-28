<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class DocumentController extends Controller
{
    public function show(Request $request, string $path)
    {
        abort_if(str_contains($path, '..') || str_contains($path, '\\') || str_starts_with($path, '/'), 404);
        $viewer = $request->user();
        $owners = User::withTrashed()->where(fn ($q) => $q->where('credit_transfer_file', $path)->orWhere('registration_file', $path))->get();
        $allowed = $owners->contains(fn ($owner) => $owner->id === $viewer->id
            || $viewer->isAdmin() || $viewer->isAdministrationOfficer() || $viewer->isDeanPD() || $viewer->isCreditTransferAdmin()
            || ($viewer->isLecturer() && (int) $owner->assigned_pic_id === $viewer->id));
        if ($viewer->isStudent() && $owners->count() > 1) {
            $allowed = false;
        } // A shared batch file may identify other students.
        if ($viewer->isLecturer() && ! $owners->every(fn ($owner) => (int) $owner->assigned_pic_id === $viewer->id)) {
            $allowed = false;
        }
        if (str_starts_with($path, 'rosters/')) {
            $allowed = $viewer->isAdmin();
        }
        abort_unless($allowed, 404);
        // New retained evidence is private. Earlier upgrades stored the same path
        // on the legacy disk, which is also served only through this authorised route.
        $disk = str_starts_with($path, 'verified-applications/') && Storage::disk('local')->exists($path) ? 'local' : 'public';
        abort_unless(Storage::disk($disk)->exists($path), 404);

        return Storage::disk($disk)->download($path, basename($path), [
            'Cache-Control' => 'private, no-store', 'X-Content-Type-Options' => 'nosniff',
        ]);
    }
}
