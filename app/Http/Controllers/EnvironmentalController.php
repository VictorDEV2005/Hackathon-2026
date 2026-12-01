<?php

namespace App\Http\Controllers;

use App\Http\Requests\EnvironmentalRequest;
use App\Policies\EnvironmentalPolicy;
use App\Services\EnvironmentalWorkspace;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

class EnvironmentalController extends Controller
{
    public function __construct(private EnvironmentalWorkspace $workspace, private EnvironmentalPolicy $policy) {}

    public function index(Request $request): JsonResponse
    {
        return response()->json($this->workspace->read($request->user(), $this->membership($request)))
            ->header('Cache-Control', 'private, no-store');
    }

    public function store(EnvironmentalRequest $request, string $operation): JsonResponse
    {
        $this->workspace->write($request->user(), $this->membership($request), $operation, $request->validated());

        return $this->index($request);
    }

    public function evidence(Request $request, string $type, int $id): StreamedResponse
    {
        $path = $this->workspace->evidence($request->user(), $this->membership($request), $type, $id);

        return Storage::disk('local')->download($path, 'evidencia.'.pathinfo($path, PATHINFO_EXTENSION), ['Cache-Control' => 'private, no-store']);
    }

    private function membership(Request $request): object
    {
        return $this->policy->membership($request->user(), $request->session()->get('environment_organization'));
    }
}
