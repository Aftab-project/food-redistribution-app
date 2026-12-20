<?php

namespace App\Modules\Accounts\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Accounts\Actions\ExportUserData;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class DataExportController extends Controller
{
    /**
     * The "Download my data" page.
     */
    public function show(Request $request): View
    {
        Gate::authorize('export', $request->user());

        return view('accounts::export');
    }

    /**
     * Send the logged-in user's own data as a JSON file.
     */
    public function download(Request $request, ExportUserData $action): JsonResponse
    {
        Gate::authorize('export', $request->user());

        return response()
            ->json($action->handle($request->user()), 200, [], JSON_PRETTY_PRINT)
            ->header('Content-Disposition', 'attachment; filename="my-data.json"');
    }
}
