<?php

namespace App\Http\Controllers;

use App\Models\Categorium;
use App\Http\Requests\CategoriumRequest;
use App\Models\Operacione;
use App\Models\Empresa;
use App\Models\Persona;
use App\Models\RelCategoriasucursal;
use App\Models\Sucursal;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

/**
 * Class CategoriaController
 * @package App\Http\Controllers
 */
class CategoriumController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index(Request $request)
    {
        $operaciones = Operacione::where('tabla_id', 57)
            ->where('estado', true)
            ->get();
        $perPage = $request->input('perPage', 10);
        $user = Auth::user();
        $persona = Persona::find($user->persona_id);
        $sucursal = Sucursal::find($persona->sucursal_id);

        // Query base: categorías ligadas a la sucursal
        $branchCategories = Categorium::whereHas('relCategoriasucursal', function ($q) use ($sucursal) {
            $q->where('sucursal_id', $sucursal->id);
        });
        $query = (clone $branchCategories)->with([
            'relCategoriasucursal' => fn ($q) => $q->where('sucursal_id', $sucursal->id),
        ]);

        // Si hay búsqueda
        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('descripcion', 'ILIKE', "%{$search}%")
                    ->orWhere('abreviatura', 'ILIKE', "%{$search}%")
                    ->orWhere('nivel', 'ILIKE', "%{$search}%")
                    ->orWhere('orden', '::text ILIKE', "%{$search}%");
            });
        }

        // Mantener el orden visible consistente con los controles para subir/bajar.
        $firstCategoryId = (clone $branchCategories)->orderBy('orden', 'asc')->orderBy('id', 'asc')->value('id');
        $lastCategoryId = (clone $branchCategories)->orderBy('orden', 'desc')->orderBy('id', 'desc')->value('id');
        $query->orderBy('orden', 'asc')->orderBy('id', 'asc');
        $categorias = $query->paginate($perPage);

        return view('categoria.index', compact('categorias', 'operaciones', 'firstCategoryId', 'lastCategoryId'))
            ->with('i', (request()->input('page', 1) - 1) * $categorias->perPage());
    }


    /**
     * Show the form for creating a new resource.
     */

    public function create()
    {
        $categoria = new Categorium();

        // Obtener el usuario autenticado
        $user = Auth::user();

        // Acceder a persona asociada
        $persona = Persona::find($user->persona_id);

        // Acceder a la sucursal de la persona
        $sucursal = Sucursal::find($persona->sucursal_id);

        // Obtener el empresa_id de la sucursal
        $empresa_id = $sucursal->empresa_id;
        $sucursal_id = $sucursal->id;
        $categorias = Categorium::whereNull('categoria_id')
            ->whereHas('relCategoriasucursal', function ($query) use ($sucursal) {
                $query->where('sucursal_id', $sucursal->id);
            })
            ->with('categorias')
            ->get();

        // Pasar la lista de empresas (si es necesario) y el empresa_id actual
        return view('categoria.create', compact('categoria', 'categorias', 'empresa_id', 'sucursal_id'));
    }


    /**
     * Store a newly created resource in storage.
     */
    public function store(CategoriumRequest $request)
    {
        DB::beginTransaction(); // Iniciar la transacción

        try {
            $persona = Persona::with('sucursal')->findOrFail(Auth::user()->persona_id);
            $sucursal = $persona->sucursal;
            abort_unless($sucursal, 403, 'El usuario no tiene una sucursal asignada.');

            $datos = $request->validated();
            if (!empty($datos['categoria_id'])) {
                $padreValido = Categorium::whereKey($datos['categoria_id'])
                    ->whereHas('relCategoriasucursal', fn ($q) => $q->where('sucursal_id', $sucursal->id))
                    ->exists();
                abort_unless($padreValido, 422, 'La categoría padre no pertenece a esta sucursal.');
            }
            unset($datos['imagen']);
            $datos['empresa_id'] = $sucursal->empresa_id;
            $categoria = Categorium::create($datos);
            if ($request->hasFile('imagen')) {
                $categoria->imagen = $request->file('imagen')->store('categoria_images', 'public');
                $categoria->save();
            }

            // Insertar en la tabla 'rel_categoriasucursal'
            $relCategoriaSucursal = new RelCategoriasucursal();
            $relCategoriaSucursal->categoria_id = $categoria->id;
            $relCategoriaSucursal->sucursal_id = $sucursal->id;
            $relCategoriaSucursal->tipocarta = 'NINGUNA';
            $relCategoriaSucursal->situacion = $request->input('situacion', 'E');
            $relCategoriaSucursal->save();

            // Confirmar la transacción
            DB::commit();

            $pagina_actual = $request->input('pagina_actual', 1);

            return response()->json([
                'success' => true,
                'message' => 'Categoría creada exitosamente.',
                'categoria' => $categoria,
                'redirect_url' => route('categoria.index', ['page' => $pagina_actual])
            ]);
        } catch (\Illuminate\Http\Exceptions\HttpResponseException|\Illuminate\Validation\ValidationException $e) {
            DB::rollBack();
            throw $e;
        } catch (\Exception $e) {
            // Si ocurre un error, revertir la transacción
            DB::rollBack();

            return response()->json([
                'success' => false,
                'errors' => $e->getMessage()
            ], 500);
        }
    }


    /**
     * Show the form for editing the specified resource.
     */
    public function edit($id)
    {
        $user = Auth::user();
        $persona = Persona::with('sucursal')->findOrFail($user->persona_id);
        $sucursal = $persona->sucursal;
        abort_unless($sucursal, 403, 'El usuario no tiene una sucursal asignada.');
        $categoria = Categorium::with('relCategoriasucursal')
            ->whereKey($id)
            ->whereHas('relCategoriasucursal', fn ($q) => $q->where('sucursal_id', $sucursal->id))
            ->firstOrFail();
        $sucursal_id = $sucursal->id;
        $empresa_id = $sucursal->empresa_id;

        $categorias = Categorium::whereNull('categoria_id')
            ->whereHas('relCategoriasucursal', function ($query) use ($sucursal) {
                $query->where('sucursal_id', $sucursal->id);
            })
            ->with('categorias')
            ->get();

        return view('categoria.edit', compact('categoria', 'categorias', 'empresa_id', 'sucursal_id'));
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(CategoriumRequest $request, $id)
    {
        DB::beginTransaction();

        try {
            $persona = Persona::with('sucursal')->findOrFail(Auth::user()->persona_id);
            $sucursal = $persona->sucursal;
            abort_unless($sucursal, 403, 'El usuario no tiene una sucursal asignada.');
            $categoria = Categorium::whereKey($id)
                ->whereHas('relCategoriasucursal', fn ($q) => $q->where('sucursal_id', $sucursal->id))
                ->firstOrFail();
            $datos = $request->validated();
            if (!empty($datos['categoria_id'])) {
                abort_if((int) $datos['categoria_id'] === (int) $categoria->id, 422, 'Una categoría no puede ser su propia categoría padre.');
                $padreValido = Categorium::whereKey($datos['categoria_id'])
                    ->whereHas('relCategoriasucursal', fn ($q) => $q->where('sucursal_id', $sucursal->id))
                    ->exists();
                abort_unless($padreValido, 422, 'La categoría padre no pertenece a esta sucursal.');
            }
            $categoria->descripcion = $datos['descripcion'];
            $categoria->abreviatura = $datos['abreviatura'];
            $categoria->categoria_id = $datos['categoria_id'] ?? null;
            $categoria->empresa_id = $sucursal->empresa_id;

            // Para la imagen
            if ($request->hasFile('imagen')) {
                $categoria->imagen = $request->file('imagen')->store('categoria_images', 'public');
            }

            $categoria->save();

            // Buscar o crear la relación relCategoriasucursal
            $relacion = \App\Models\RelCategoriasucursal::firstOrNew(['categoria_id' => $categoria->id]);


            // La clasificación de carta ya no se configura desde el catálogo.
            // Preserva el valor existente para no alterar categorías usadas por otros módulos.
            if (!$relacion->exists) {
                $relacion->tipocarta = 'NINGUNA';
                $relacion->situacion = 'E';
            }

            // Asignar sucursal_id si es nuevo registro
            if (!$relacion->exists) {
                $relacion->sucursal_id = $sucursal->id;
            }

            $relacion->save();

            DB::commit();

            return response()->json([
                'success' => true,
                'message' => 'Categoría actualizada exitosamente.',
                'categoria' => $categoria,
                'redirect_url' => route('categoria.index')
            ]);
        } catch (\Illuminate\Http\Exceptions\HttpResponseException|\Illuminate\Validation\ValidationException $e) {
            DB::rollBack();
            throw $e;
        } catch (\Exception $e) {
            DB::rollBack();

            return response()->json([
                'success' => false,
                'errors' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy($id)
    {
        try {
            Categorium::find($id)->delete();

            return response()->json([
                'success' => true,
                'message' => 'Categoría eliminada correctamente.',
                'redirect_url' => route('categoria.index')
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'errors' => $e->getMessage()
            ], 500);
        }
    }

    public function activar($id)
    {
        return $this->actualizarSituacion($id, 'A');
    }

    public function desactivar($id)
    {
        return $this->actualizarSituacion($id, 'E');
    }

    private function actualizarSituacion($id, string $situacion)
    {
        $sucursalId = Auth::user()->persona->sucursal_id;
        $relacion = RelCategoriasucursal::where('categoria_id', $id)
            ->where('sucursal_id', $sucursalId)
            ->firstOrFail();
        $relacion->update(['situacion' => $situacion]);

        return response()->json([
            'success' => true,
            'message' => $situacion === 'A' ? 'Categoría activada.' : 'Categoría desactivada.',
            'redirect_url' => route('categoria.index'),
        ]);
    }

    public function moveOrder($id, string $direction)
    {
        abort_unless(in_array($direction, ['Subir', 'Bajar'], true), 422);

        $sucursalId = Auth::user()->persona->sucursal_id;
        $categoria = Categorium::whereKey($id)
            ->whereHas('relCategoriasucursal', fn ($q) => $q->where('sucursal_id', $sucursalId))
            ->firstOrFail();

        $neighborQuery = Categorium::whereHas('relCategoriasucursal', fn ($q) => $q->where('sucursal_id', $sucursalId));
        if ($direction === 'Subir') {
            $neighbor = $neighborQuery->where(function ($q) use ($categoria) {
                $q->where('orden', '<', $categoria->orden)
                    ->orWhere(fn ($q) => $q->where('orden', $categoria->orden)->where('id', '<', $categoria->id));
            })->orderBy('orden', 'desc')->orderBy('id', 'desc')->first();
        } else {
            $neighbor = $neighborQuery->where(function ($q) use ($categoria) {
                $q->where('orden', '>', $categoria->orden)
                    ->orWhere(fn ($q) => $q->where('orden', $categoria->orden)->where('id', '>', $categoria->id));
            })->orderBy('orden')->orderBy('id')->first();
        }

        if ($neighbor) {
            DB::transaction(function () use ($categoria, $neighbor) {
                $orden = $categoria->orden;
                $categoria->update(['orden' => $neighbor->orden]);
                $neighbor->update(['orden' => $orden]);
            });
        }

        return response()->json([
            'success' => true,
            'message' => 'Orden de categorías actualizado.',
            'redirect_url' => route('categoria.index'),
        ]);
    }
}
