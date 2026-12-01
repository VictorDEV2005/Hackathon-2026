<?php

namespace App\Http\Controllers;

use App\Services\OrganizationSubscription;
use App\Services\SurveyModels;
use App\Services\WaterWorkspace;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class SurveyModelController extends Controller
{
    public function show(Request $request, int $facility, WaterWorkspace $workspace, OrganizationSubscription $subscriptions, SurveyModels $models): BinaryFileResponse
    {
        $context = $workspace->context($request);
        abort_unless($context['facilities']->has($facility), 404);
        abort_unless($subscriptions->activePlan($context['organization']->id)?->includes_3d, 403);
        $model = $models->latest($context, $facility);
        abort_unless($model, 404);

        return response()->file(Storage::disk('local')->path($model->file_path), [
            'Content-Type' => 'model/gltf-binary',
            'Cache-Control' => 'private, no-store',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }
}
