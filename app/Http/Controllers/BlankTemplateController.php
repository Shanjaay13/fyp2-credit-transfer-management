<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;

class BlankTemplateController extends Controller
{
    public function __invoke(Request $request, string $template)
    {
        $actor = $request->user();
        $path = match ($template) {
            'intake-curriculum' => $actor->isAdmin() || $actor->isDeanPD() ? 'docs/templates/intake-curriculum-blank.xlsx' : null,
            'rpl-exemption' => $actor->isOfficer() || $actor->isDeanPD() ? 'docs/templates/rpl-exemption-assessment-blank.xlsx' : null,
            'application-checklist' => $actor->isOfficer() ? 'docs/sample-applications/templates/application_checklist.pdf' : null,
            'admission-form' => $actor->isOfficer() ? 'docs/sample-applications/templates/registration.pdf' : null,
            default => null,
        };
        abort_unless($path && is_file(base_path($path)), 404);

        return response()->download(base_path($path));
    }
}
