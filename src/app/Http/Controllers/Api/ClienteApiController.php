<?php

namespace App\Http\Controllers\Api;

use App\Filament\Resources\IncidenciaResource;
use App\Http\Controllers\Controller;
use App\Models\Cliente;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ClienteApiController extends Controller
{
    /**
     * Lista clientes activos con sus ubicaciones y servicios para selectores de la APK.
     */
    public function index(Request $request): JsonResponse
    {
        $search = trim((string) $request->query('search', ''));
        $perPage = min(100, max(1, (int) $request->query('per_page', 30)));

        $query = Cliente::query()
            ->with(['ubicaciones.servicios'])
            ->where('activo', true)
            ->orderBy('nombre');

        if ($search !== '') {
            $op = \Illuminate\Support\Facades\DB::connection()->getDriverName() === 'pgsql' ? 'ilike' : 'like';
            $query->where(function ($q) use ($search, $op) {
                $like = '%' . $search . '%';
                $q->where('nombre', $op, $like)
                    ->orWhere('nombre_comercial', $op, $like)
                    ->orWhere('codigo', $op, $like)
                    ->orWhere('telefono', $op, $like)
                    ->orWhere('email', $op, $like);
            });
        }

        return response()->json($query->paginate($perPage));
    }

    /**
     * Creación rápida de cliente (y primera sede opcional) desde el formulario de incidencia.
     */
    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'tipo_persona' => ['nullable', 'in:juridica,natural'],
            'nombre' => ['required', 'string', 'max:255'],
            'nombre_comercial' => ['nullable', 'string', 'max:255'],
            'telefono' => ['nullable', 'string', 'max:20'],
            'email' => ['nullable', 'email', 'max:255'],
            'direccion' => ['nullable', 'string', 'max:255'],
            'ubicacion_nombre' => ['nullable', 'string', 'max:255'],
            'ubicacion_tipo' => ['nullable', 'in:negocio,residencial'],
        ]);

        $clienteId = IncidenciaResource::createQuickCliente($validated);
        $cliente = Cliente::with('ubicaciones')->findOrFail($clienteId);

        return response()->json([
            'message' => 'Cliente creado correctamente.',
            'cliente' => $cliente,
        ], 201);
    }

    /**
     * Lista usuarios operativos (Técnicos, Especialistas, Supervisores, Admins) para asignar OTs.
     */
    public function usuariosOperativos(): JsonResponse
    {
        $usuarios = IncidenciaResource::getUsuariosOperativosQuery()
            ->get(['id', 'name', 'email', 'ldap_uid', 'phone'])
            ->map(fn ($u) => [
                'id' => $u->id,
                'name' => $u->name,
                'email' => $u->email,
                'ldap_uid' => $u->ldap_uid,
                'phone' => $u->phone,
                'roles' => method_exists($u, 'getRoleNames') ? $u->getRoleNames()->values()->all() : [],
            ]);

        return response()->json([
            'data' => $usuarios,
        ]);
    }
}
