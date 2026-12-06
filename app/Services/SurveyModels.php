<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class SurveyModels
{
    public function latest(array $context, ?int $facility = null): ?object
    {
        $organization = $context['organization']->id;
        $facilities = $context['facilities'];
        $selected = $facility ?? $context['facility'];
        if ($selected !== null) {
            $facilities = $facilities->only([$selected]);
        }

        return DB::table('surveys')
            ->join('survey_assets as assets', function ($join): void {
                $join->on('assets.survey_id', '=', 'surveys.id')->on('assets.organization_id', '=', 'surveys.organization_id');
            })
            ->where('surveys.organization_id', $organization)
            ->whereIn('surveys.facility_id', $facilities->keys())
            ->where('surveys.status', 'ready')
            ->where('assets.asset_type', 'glb')
            ->orderByDesc('surveys.surveyed_at')->orderByDesc('assets.id')
            ->select(['surveys.facility_id', 'assets.file_path'])->cursor()
            ->first(fn ($asset) => preg_match("~^survey-models/{$organization}/[a-f0-9]{64}\.glb$~D", $asset->file_path)
                && Storage::disk('local')->exists($asset->file_path));
    }
}
