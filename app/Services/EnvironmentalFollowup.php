<?php

namespace App\Services;

use App\Policies\WaterPolicy;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Throwable;

class EnvironmentalFollowup
{
    public const TRANSITIONS = [
        'pending' => ['investigating', 'in_progress'],
        'investigating' => ['in_progress'],
        'in_progress' => ['resolved'],
        'resolved' => ['in_progress', 'closed'],
        'closed' => [],
    ];

    public function __construct(private WaterWorkspace $workspace, private WaterPolicy $policy) {}

    public function change(array $context, string $operation, array $input): void
    {
        $this->policy->write($context['membership'], $operation);
        $organization = $context['organization']->id;
        $path = null;
        try {
            DB::transaction(function () use ($context, $operation, $input, $organization, &$path): void {
                $responsible = $input['responsible'] ?? null;
                if ($operation === 'alert') {
                    $query = $this->workspace->scoped($context, 'alerts', false)->where('id', $input['id']);
                    $alert = (clone $query)->lockForUpdate()->first();
                    abort_unless($alert, 404);
                    $this->authorizeAssignee($context, $alert->facility_id, $responsible);
                    $query->update(['status' => $input['status'], 'assigned_user_id' => $responsible]);

                    return;
                }
                if ($operation === 'incident') {
                    $facility = $input['facility'];
                    abort_unless($context['facilities']->has($facility), 404);
                    $this->authorizeAssignee($context, $facility, $responsible);
                    $alert = $input['alert'] ?? null;
                    if ($alert) {
                        abort_unless($this->workspace->scoped($context, 'alerts', false)->where('id', $alert)->where('facility_id', $facility)->lockForUpdate()->first(), 404);
                        abort_if($this->workspace->scoped($context, 'incidents', false)->where('alert_id', $alert)->exists(), 422, 'La alerta ya tiene una incidencia.');
                    }
                    $id = DB::table('incidents')->insertGetId([
                        'organization_id' => $organization, 'facility_id' => $facility, 'alert_id' => $alert,
                        'title' => $input['title'], 'priority' => $input['priority'], 'description' => $input['description'] ?? null,
                        'due_at' => isset($input['due']) ? $input['due'].' 23:59:59+00' : null, 'assigned_user_id' => $responsible,
                    ]);
                    $this->log($context, $id, 'created', 'Incidencia registrada.', null);

                    return;
                }
                $query = $this->workspace->scoped($context, 'incidents', false)->where('id', $input['incident']);
                $incident = (clone $query)->lockForUpdate()->first();
                abort_unless($incident, 404);
                $maintenance = $context['membership']->role === 'maintenance';
                abort_if($maintenance && ((int) $incident->assigned_user_id !== $context['user']->id || $input['status'] === 'closed'), 403);
                abort_if($incident->status === 'closed', 422, 'La incidencia ya está cerrada.');
                abort_unless($input['status'] === $incident->status || in_array($input['status'], self::TRANSITIONS[$incident->status], true), 422, 'La transición no está permitida.');
                if (isset($input['evidence'])) {
                    $path = $input['evidence']->store('water/'.$organization, 'local');
                    abort_unless($path, 503, 'La evidencia no se pudo almacenar.');
                }
                $query->update(['status' => $input['status']]);
                $event = $incident->status === $input['status'] ? 'action' : $incident->status.' → '.$input['status'];
                $this->log($context, $incident->id, $event, $input['description'], $path);
            });
        } catch (Throwable $error) {
            if ($path) {
                Storage::disk('local')->delete($path);
            }
            throw $error;
        }
    }

    private function log(array $context, int $id, string $event, string $description, ?string $path): void
    {
        DB::table('incident_events')->insert([
            'organization_id' => $context['organization']->id, 'incident_id' => $id,
            'actor_user_id' => $context['user']->id, 'event_type' => $event,
            'description' => $description, 'evidence_path' => $path,
        ]);
    }

    private function authorizeAssignee(array $context, int $facility, int|string|null $user): void
    {
        if ($user === null) {
            return;
        }
        $member = $this->workspace->members($context)->where('user_id', $user)->where('is_active', true)->first();
        abort_unless($member && ($member->facility_scope === 'all' || DB::table('facility_user')->where([
            'organization_id' => $context['organization']->id, 'facility_id' => $facility, 'user_id' => $user,
        ])->exists()), 422, 'El responsable debe tener acceso a esta instalación.');
    }
}
