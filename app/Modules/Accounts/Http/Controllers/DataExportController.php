<?php

namespace App\Modules\Accounts\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Accounts\Actions\ExportUserData;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

// This file handles the "My data" page, where people download everything I hold about them.
class DataExportController extends Controller
{
    /**
     * The "Download my data" page.
     */
    public function show(Request $request): View
    {
        // Check the permission rules first. You can only see your own.
        Gate::authorize('export', $request->user());

        // Show the page with the download button.
        return view('accounts::export');
    }

    /**
     * Send the logged-in user's own data as a JSON file.
     */
    public function download(Request $request, ExportUserData $action): JsonResponse
    {
        // Check the permission rules first. You can only download your own.
        Gate::authorize('export', $request->user());

        // Collect their data, lay it out neatly so it's easy to read,
        // and tell the browser to save it as a file called my-data.json.
        return response()
            ->json($action->handle($request->user()), 200, [], JSON_PRETTY_PRINT)
            ->header('Content-Disposition', 'attachment; filename="my-data.json"');
    }
}
