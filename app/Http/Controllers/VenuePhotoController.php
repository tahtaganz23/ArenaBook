<?php

namespace App\Http\Controllers;

use App\Models\Venue;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\Response;

class VenuePhotoController extends Controller
{
    public function show(Request $request, Venue $venue): Response
    {
        $user = $request->user();
        abort_unless(
            $venue->isApproved() || ($user && ($user->isAdmin() || $user->id === $venue->owner_id)),
            404
        );
        abort_unless($venue->photo && str_starts_with($venue->photo, 'venues/'), 404);
        abort_unless(Storage::disk('private')->exists($venue->photo), 404);

        $mime = Storage::disk('private')->mimeType($venue->photo) ?: 'application/octet-stream';
        abort_unless(in_array($mime, ['image/jpeg', 'image/png'], true), 404);

        return Storage::disk('private')->response($venue->photo, null, [
            'Content-Type' => $mime,
            'X-Content-Type-Options' => 'nosniff',
            'Cache-Control' => 'private, max-age=3600',
        ]);
    }
}
