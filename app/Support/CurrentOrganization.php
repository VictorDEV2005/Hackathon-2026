<?php

namespace App\Support;

use App\Models\Organization;
use Illuminate\Support\Facades\Cache;

/**
 * Organización cuyo alcance se aplica a cada consulta.
 * Con una persona autenticada es la suya (sin organización no ve nada). Mientras el prototipo
 * no tenga inicio de sesión, usa la organización de demostración.
 */
class CurrentOrganization
{
    public static function id(): ?int
    {
        $request = request();

        if (! $request->attributes->has('organization_id')) {
            $request->attributes->set('organization_id', auth()->check()
                ? auth()->user()->organization_id
                : self::demoId());
        }

        return $request->attributes->get('organization_id');
    }

    /** Se guarda en caché: evita una consulta por petición a una base remota. */
    private static function demoId(): ?int
    {
        $name = config('hydromap.company');

        return Cache::remember("demo-organization:{$name}", 600, fn () => Organization::query()->where('name', $name)->value('id'));
    }
}
