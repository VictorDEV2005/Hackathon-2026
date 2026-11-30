<?php

namespace App\Http\Controllers;

use Illuminate\View\View;

class PrototypeController extends Controller
{
    private const PAGES = [
        'dashboard' => [
            'title' => 'Dashboard',
            'category' => 'General',
            'historical' => true,
            'description' => 'Panorama hídrico y ambiental de las instalaciones de tu empresa.',
        ],
        'instalaciones' => [
            'title' => 'Instalaciones',
            'category' => 'General',
            'historical' => false,
            'description' => 'Consulta la infraestructura hídrica de cada sitio.',
        ],
        'consumo' => [
            'title' => 'Consumo de agua',
            'category' => 'Gestión hídrica',
            'historical' => true,
            'description' => 'Seguimiento de consumos, metas y lecturas por instalación.',
        ],
        'medidores' => [
            'title' => 'Medidores',
            'category' => 'Gestión hídrica',
            'historical' => true,
            'description' => 'Inventario de equipos y trazabilidad de lecturas.',
        ],
        'aguas-residuales' => [
            'title' => 'Aguas residuales',
            'category' => 'Gestión hídrica',
            'historical' => true,
            'description' => 'Puntos de descarga, muestreos y resultados de laboratorio.',
        ],
        'cumplimiento' => [
            'title' => 'Cumplimiento normativo',
            'category' => 'Gestión ambiental',
            'historical' => true,
            'description' => 'Evaluación ilustrativa de mediciones frente a criterios vigentes.',
        ],
        'alertas' => [
            'title' => 'Alertas',
            'category' => 'Gestión ambiental',
            'historical' => false,
            'description' => 'Revisa eventos que requieren atención en tus instalaciones.',
        ],
        'incidencias' => [
            'title' => 'Incidencias',
            'category' => 'Gestión ambiental',
            'historical' => false,
            'description' => 'Seguimiento visual de acciones correctivas y responsables.',
        ],
        'reportes' => [
            'title' => 'Reportes',
            'category' => 'Análisis y documentación',
            'historical' => true,
            'description' => 'Previsualización de información por instalación y periodo.',
        ],
        'laboratorios' => [
            'title' => 'Laboratorios',
            'category' => 'Análisis y documentación',
            'historical' => false,
            'description' => 'Directorio, acreditaciones y solicitudes de muestreo.',
        ],
        'hydromap-3d' => [
            'title' => 'HydroMap 3D',
            'category' => 'Servicios avanzados',
            'historical' => false,
            'description' => 'Explorador geoespacial de capas hídricas y ambientales.',
        ],
        'usuarios' => [
            'title' => 'Usuarios y roles',
            'category' => 'Administración',
            'historical' => false,
            'description' => 'Administración de accesos para la organización.',
        ],
        'configuracion' => [
            'title' => 'Configuración',
            'category' => 'Administración',
            'historical' => false,
            'description' => 'Preferencias empresariales y parámetros del prototipo.',
        ],
    ];

    public function show(string $section): View
    {
        abort_unless(isset(self::PAGES[$section]), 404);

        return view('prototype.show', [
            'page' => ['slug' => $section, ...self::PAGES[$section]],
            'dashboardMetrics' => [
                ['label' => 'Consumo del periodo', 'value' => '8,420 m³', 'detail' => '↓ 6.4% vs. periodo anterior', 'tone' => 'positive'],
                ['label' => 'Costo estimado', 'value' => '$126,300 MXN', 'detail' => '3 instalaciones', 'tone' => 'neutral'],
                ['label' => 'Avance de meta', 'value' => '72%', 'detail' => 'Meta mensual: 11,700 m³', 'tone' => 'positive'],
                ['label' => 'Descargas evaluadas', 'value' => '92%', 'detail' => '1 resultado pendiente', 'tone' => 'notice'],
            ],
            'dashboardInstallations' => [
                ['name' => 'Planta Querétaro', 'region' => 'Querétaro', 'consumption' => '3,840 m³', 'status' => 'En seguimiento', 'tone' => 'notice'],
                ['name' => 'Hotel Bahía', 'region' => 'Quintana Roo', 'consumption' => '2,910 m³', 'status' => 'Dentro de meta', 'tone' => 'positive'],
                ['name' => 'Hospital Verde', 'region' => 'Guanajuato', 'consumption' => '1,670 m³', 'status' => 'Dentro de meta', 'tone' => 'positive'],
            ],
            'demoCards' => $this->cardsFor($section),
        ]);
    }

    private function cardsFor(string $section): array
    {
        return match ($section) {
            'instalaciones' => [
                ['title' => 'Planta Querétaro', 'detail' => 'Querétaro · 4 medidores · Última lectura hace 2 h', 'status' => 'En seguimiento', 'tone' => 'notice'],
                ['title' => 'Hotel Bahía', 'detail' => 'Quintana Roo · 3 medidores · Última lectura hoy', 'status' => 'Dentro de meta', 'tone' => 'positive'],
                ['title' => 'Hospital Verde', 'detail' => 'Guanajuato · 5 medidores · Última lectura hoy', 'status' => 'Dentro de meta', 'tone' => 'positive'],
            ],
            'consumo' => [
                ['title' => 'Consumo del periodo', 'detail' => '8,420 m³ · Variación de −6.4% frente al periodo anterior.', 'status' => 'Tendencia favorable', 'tone' => 'positive'],
                ['title' => 'Meta empresarial', 'detail' => '72% de avance · Proyección de cierre: 10,860 m³.', 'status' => 'En camino', 'tone' => 'positive'],
                ['title' => 'Lectura por revisar', 'detail' => 'Planta Querétaro · Medidor principal · Hoy, 09:42.', 'status' => 'Validación pendiente', 'tone' => 'notice'],
            ],
            'medidores' => [
                ['title' => 'Medidor principal · QRO-001', 'detail' => 'Planta Querétaro · Acumulativo · m³ · Captura manual', 'status' => 'Activo', 'tone' => 'positive'],
                ['title' => 'Medidor de servicios · HBA-003', 'detail' => 'Hotel Bahía · Acumulativo · m³ · Integración', 'status' => 'Activo', 'tone' => 'positive'],
                ['title' => 'Historial de lecturas', 'detail' => 'Consulta cronológica y variación por equipo.', 'status' => 'Datos ilustrativos', 'tone' => 'neutral'],
            ],
            'aguas-residuales' => [
                ['title' => 'Descarga norte · Planta Querétaro', 'detail' => 'Muestreo programado · 12 dic 2026 · Destino: alcantarillado.', 'status' => 'Próximo muestreo', 'tone' => 'notice'],
                ['title' => 'DQO · Resultado de laboratorio', 'detail' => '148 mg/L · Criterio ilustrativo: 200 mg/L.', 'status' => 'Dentro del criterio', 'tone' => 'positive'],
                ['title' => 'Muestra de salida · Hotel Bahía', 'detail' => 'Resultado de laboratorio aún no recibido.', 'status' => 'Pendiente de evaluación', 'tone' => 'neutral'],
            ],
            'cumplimiento' => [
                ['title' => 'Descarga norte · DQO', 'detail' => '148 mg/L · Criterio vigente ilustrativo: 200 mg/L.', 'status' => 'Dentro de límite', 'tone' => 'positive'],
                ['title' => 'Descarga sur · pH', 'detail' => '8.7 · Resultado próximo al límite ilustrativo.', 'status' => 'Próximo al límite', 'tone' => 'notice'],
                ['title' => 'Hotel Bahía · SST', 'detail' => 'Muestra en proceso; no hay resultado disponible.', 'status' => 'Pendiente', 'tone' => 'neutral'],
            ],
            'alertas' => [
                ['title' => 'Consumo inusual · Planta Querétaro', 'detail' => 'Consumo 18% por encima de su promedio diario.', 'status' => 'Alta · Sin asignar', 'tone' => 'notice'],
                ['title' => 'Muestreo próximo · Descarga norte', 'detail' => 'Fecha programada: 12 dic 2026.', 'status' => 'Observación', 'tone' => 'neutral'],
                ['title' => 'Lectura validada · Hotel Bahía', 'detail' => 'Medidor HBA-003 · Hoy, 08:15.', 'status' => 'Atendida', 'tone' => 'positive'],
            ],
            'incidencias' => [
                ['title' => 'Revisar consumo inusual', 'detail' => 'Planta Querétaro · Responsable: Ana Ruiz.', 'status' => 'En progreso', 'tone' => 'notice'],
                ['title' => 'Programar muestreo', 'detail' => 'Descarga norte · Responsable: Equipo ambiental.', 'status' => 'Abierta', 'tone' => 'neutral'],
                ['title' => 'Verificar medidor HBA-003', 'detail' => 'Hotel Bahía · Evidencia revisada.', 'status' => 'Cerrada', 'tone' => 'positive'],
            ],
            'reportes' => [
                ['title' => 'Consumo hídrico mensual', 'detail' => 'Vista previa · Toda la empresa · Noviembre 2026.', 'status' => 'Listo para revisar', 'tone' => 'positive'],
                ['title' => 'Evaluación ambiental', 'detail' => 'Incluye criterios ilustrativos y mediciones disponibles.', 'status' => 'Datos de demostración', 'tone' => 'neutral'],
                ['title' => 'Historial de reportes', 'detail' => 'Consulta las últimas vistas previas generadas.', 'status' => '3 reportes', 'tone' => 'neutral'],
            ],
            'laboratorios' => [
                ['title' => 'Laboratorio AquaLab', 'detail' => 'Acreditación vigente · Cobertura: Querétaro y Guanajuato.', 'status' => 'Acreditado', 'tone' => 'positive'],
                ['title' => 'Muestreo · Descarga norte', 'detail' => 'Solicitud para el 12 dic 2026.', 'status' => 'Programado', 'tone' => 'notice'],
                ['title' => 'Informe de laboratorio', 'detail' => 'Consulta documentación y resultados recibidos.', 'status' => '1 informe nuevo', 'tone' => 'neutral'],
            ],
            'hydromap-3d' => [
                ['title' => 'Servicio no habilitado', 'detail' => 'Esta instalación aún no cuenta con HydroMap 3D. El resto de HydroMap sigue disponible.', 'status' => 'Servicio avanzado opcional', 'tone' => 'neutral'],
                ['title' => 'Capas disponibles en el prototipo', 'detail' => 'Medidores · Sensores · Descargas · Zonas de riesgo.', 'status' => 'Vista ilustrativa', 'tone' => 'neutral'],
            ],
            'usuarios' => [
                ['title' => 'Ana Ruiz', 'detail' => 'Administración · Toda la empresa.', 'status' => 'Activo', 'tone' => 'positive'],
                ['title' => 'Luis Méndez', 'detail' => 'Operación · Planta Querétaro.', 'status' => 'Activo', 'tone' => 'positive'],
                ['title' => 'Permisos por instalación', 'detail' => 'La matriz de perfiles se definirá en una etapa posterior.', 'status' => 'Solo prototipo', 'tone' => 'neutral'],
            ],
            'configuracion' => [
                ['title' => 'Perfil empresarial', 'detail' => 'AquaCorp México · Zona horaria: Centro de México.', 'status' => 'Datos ficticios', 'tone' => 'neutral'],
                ['title' => 'Preferencias de visualización', 'detail' => 'Idioma: Español · Moneda: MXN · Volumen: m³.', 'status' => 'Configurado', 'tone' => 'positive'],
                ['title' => 'Metas y tarifas', 'detail' => 'Vista de referencia; la configuración operativa corresponde a otra etapa.', 'status' => 'Solo prototipo', 'tone' => 'neutral'],
            ],
            default => [],
        };
    }
}
