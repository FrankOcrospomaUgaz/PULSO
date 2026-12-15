<?php

namespace Database\Seeders;

use App\Models\Categorium;
use App\Models\PacienteClinico;
use App\Models\Personamaestro;
use App\Models\Persona;
use App\Models\ProfesionalClinico;
use App\Models\ServicioClinico;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class ClinicaDemoCatalogoSeeder extends Seeder
{
    public function run(): void
    {
        $user = User::with('persona')->where('name', 'CAJADEMO')->firstOrFail();
        $branch = $user->persona?->sucursal;
        if (!$branch?->id || !$branch?->empresa_id) {
            throw new \RuntimeException('CAJADEMO debe tener una sucursal y empresa asignadas.');
        }
        $districtId = (int) ($user->persona?->distrito_id ?? 0);
        if (!$districtId) {
            throw new \RuntimeException('CAJADEMO debe tener un distrito asignado para cargar proveedores de prueba.');
        }

        DB::transaction(function () use ($branch, $districtId): void {
            $branchId = (int) $branch->id;
            $companyId = (int) $branch->empresa_id;
            $this->actualizarProveedoresDemo($branchId, $districtId);
            $this->actualizarServiciosClinicos($branchId);
            $this->actualizarPersonasDePrueba($branchId);
            $this->actualizarCitasDePrueba($branchId);
            $this->actualizarCatalogoFarmacia($branchId, $companyId);
        });

        $this->command?->info('Catálogo clínico realista y datos de prueba actualizados para CLINICA DEMO.');
    }

    private function actualizarProveedoresDemo(int $branchId, int $districtId): void
    {
        $roleId = DB::table('rol')->whereNull('deleted_at')
            ->whereRaw('LOWER(TRIM(descripcion)) = ?', ['proveedor'])->value('id');
        if (!$roleId) {
            $roleId = DB::table('rol')->insertGetId([
                'descripcion' => 'Proveedor', 'created_at' => now(), 'updated_at' => now(),
            ]);
        }

        $samples = [
            ['20600000001', 'DISTRIBUIDORA MÉDICA ANDINA DEMO', '999000301', 'proveedor.andina@example.test'],
            ['20600000002', 'FARMASALUD PERÚ DEMO', '999000302', 'proveedor.farmasalud@example.test'],
            ['20600000003', 'INSUMOS CLÍNICOS DEL NORTE DEMO', '999000303', 'proveedor.insumos@example.test'],
        ];

        foreach ($samples as [$ruc, $businessName, $phone, $email]) {
            $master = Personamaestro::updateOrCreate(
                ['nrodoc' => $ruc],
                ['tipopersona' => 'Juridico', 'nombres' => $businessName, 'apellidos' => '', 'sexo' => 'M']
            );
            $supplier = Persona::updateOrCreate(
                ['personamaestro_id' => $master->id, 'sucursal_id' => $branchId],
                [
                    'nombres' => $businessName,
                    'apellidos' => '',
                    'direccion' => 'Av. Demo 100, Lima',
                    'email' => $email,
                    'telefonofijo' => '014000301',
                    'telefonomovil' => $phone,
                    'imagen' => '-',
                    'compartido' => 'N',
                    'distrito_id' => $districtId,
                ]
            );

            DB::table('rolpersona')->updateOrInsert(
                ['persona_id' => $supplier->id, 'rol_id' => $roleId, 'sucursal_id' => $branchId],
                ['deleted_at' => null, 'created_at' => now(), 'updated_at' => now()]
            );
        }
    }

    private function actualizarServiciosClinicos(int $branchId): void
    {
        $services = [
            ['Consulta pediátrica DEMO', 'Consulta pediátrica', 'Pediatría', 'Evaluación médica integral para pacientes pediátricos.', 30, 80.00],
            ['Control de crecimiento DEMO', 'Control de crecimiento y desarrollo', 'Pediatría', 'Evaluación periódica del crecimiento y desarrollo infantil.', 30, 60.00],
            ['Consulta medicina general DEMO', 'Consulta de medicina general', 'Medicina general', 'Evaluación y orientación médica general.', 30, 70.00],
            ['Orientación nutricional DEMO', 'Consulta de nutrición', 'Nutrición', 'Evaluación nutricional y plan de alimentación.', 45, 90.00],
            ['Consulta ginecológica', 'Consulta ginecológica', 'Ginecología', 'Evaluación ginecológica ambulatoria.', 40, 100.00],
            ['Evaluación odontológica', 'Evaluación odontológica', 'Odontología', 'Evaluación de salud bucal y plan de tratamiento.', 40, 80.00],
            ['Consulta cardiológica', 'Consulta cardiológica', 'Cardiología', 'Evaluación cardiovascular ambulatoria.', 45, 120.00],
        ];

        foreach ($services as [$oldName, $name, $specialty, $description, $duration, $price]) {
            $service = ServicioClinico::where('sucursal_id', $branchId)
                ->whereIn('nombre', [$oldName, $name])
                ->first() ?? new ServicioClinico();
            $service->forceFill([
                'sucursal_id' => $branchId,
                'nombre' => $name,
                'especialidad' => $specialty,
                'descripcion' => $description,
                'duracion_minutos' => $duration,
                'precio' => $price,
                'activo' => true,
            ])->save();
        }
    }

    private function actualizarPersonasDePrueba(int $branchId): void
    {
        $patients = [
            ['701000001', 'Lucía Fernanda', 'Ramos Salazar'],
            ['701000002', 'Mateo Andrés', 'Salazar Quispe'],
            ['701000003', 'Camila Isabel', 'Torres Rojas'],
            ['701000004', 'Nicolás Javier', 'Paredes Cárdenas'],
            ['701000005', 'Valentina Sofía', 'León Vargas'],
        ];

        foreach ($patients as [$document, $names, $surnames]) {
            $master = Personamaestro::where('nrodoc', $document)->first();
            if ($master) {
                $master->forceFill(['nombres' => $names, 'apellidos' => $surnames])->save();
                Persona::where('personamaestro_id', $master->id)->where('sucursal_id', $branchId)
                    ->update(['nombres' => $names, 'apellidos' => $surnames]);
            }
            PacienteClinico::where('sucursal_id', $branchId)->where('numero_documento', $document)
                ->update(['nombres' => $names, 'apellidos' => $surnames]);
        }

        $professionals = [
            ['709000001', 'Elena', 'Medina Ruiz', 'CMP 000001'],
            ['709000002', 'Renato', 'Campos Salazar', 'CMP 000002'],
            ['709000003', 'Andrea', 'Vargas Paredes', 'CMP 000003', 'Pediatría', '999000203'],
            ['709000004', 'Marco', 'Rivas Cárdenas', 'CMP 000004', 'Medicina general', '999000204'],
            ['709000005', 'Paola', 'Gutiérrez León', 'CTNP 000005', 'Nutrición', '999000205'],
            ['709000006', 'Karla', 'Rojas Mendoza', 'CMP 000006', 'Ginecología', '999000206'],
            ['709000007', 'Diego', 'Salazar Flores', 'COP 000007', 'Odontología', '999000207'],
            ['709000008', 'Patricia', 'Núñez Castro', 'CMP 000008', 'Cardiología', '999000208'],
        ];
        foreach ($professionals as $sample) {
            [$document, $names, $surnames, $license] = $sample;
            $specialty = $sample[4] ?? ($document === '709000001' ? 'Pediatría' : 'Medicina general');
            $phone = $sample[5] ?? ($document === '709000001' ? '999000201' : '999000202');
            ProfesionalClinico::updateOrCreate(
                ['sucursal_id' => $branchId, 'numero_documento' => $document],
                [
                    'tipo_documento' => 'DNI', 'nombres' => $names, 'apellidos' => $surnames,
                    'especialidad' => $specialty, 'registro_profesional' => $license,
                    'telefono' => $phone, 'email' => strtolower(str_replace(' ', '.', $names)).'.clinic@example.test',
                    'activo' => true,
                ]
            );
        }
    }

    private function actualizarCitasDePrueba(int $branchId): void
    {
        DB::table('cita_clinica')->where('sucursal_id', $branchId)
            ->where(function ($query) {
                $query->where('motivo', 'like', '%demostración%')
                    ->orWhere('motivo', 'like', '%DEMO%')
                    ->orWhere('notas', 'like', '%DEMO%');
            })
            ->update(['motivo' => 'Consulta de control', 'notas' => null, 'updated_at' => now()]);
    }

    private function actualizarCatalogoFarmacia(int $branchId, int $companyId): void
    {
        $items = [
            ['Paracetamol 500 mg tableta', 'Medicamentos', .20, .50, 'BIEN', 0],
            ['Ibuprofeno 400 mg tableta', 'Medicamentos', .35, .80, 'BIEN', 0],
            ['Amoxicilina 500 mg cápsula', 'Medicamentos', .55, 1.20, 'BIEN', 0],
            ['Azitromicina 500 mg tableta', 'Medicamentos', 2.20, 4.50, 'BIEN', 0],
            ['Cetirizina 10 mg tableta', 'Medicamentos', .25, .60, 'BIEN', 0],
            ['Loratadina 10 mg tableta', 'Medicamentos', .25, .60, 'BIEN', 0],
            ['Omeprazol 20 mg cápsula', 'Medicamentos', .35, .80, 'BIEN', 0],
            ['Diclofenaco 50 mg tableta', 'Medicamentos', .25, .60, 'BIEN', 0],
            ['Metformina 850 mg tableta', 'Medicamentos', .30, .70, 'BIEN', 0],
            ['Losartán 50 mg tableta', 'Medicamentos', .30, .70, 'BIEN', 0],
            ['Enalapril 10 mg tableta', 'Medicamentos', .20, .50, 'BIEN', 0],
            ['Amlodipino 5 mg tableta', 'Medicamentos', .25, .60, 'BIEN', 0],
            ['Ácido acetilsalicílico 100 mg tableta', 'Medicamentos', .10, .30, 'BIEN', 0],
            ['Sales de rehidratación oral sobre', 'Medicamentos', 1.10, 2.00, 'BIEN', 0],
            ['Sulfato ferroso 300 mg tableta', 'Medicamentos', .15, .40, 'BIEN', 0],
            ['Complejo B tableta', 'Medicamentos', .25, .60, 'BIEN', 0],
            ['Ambroxol 15 mg/5 ml jarabe 120 ml', 'Medicamentos', 5.00, 9.00, 'BIEN', 0],
            ['Paracetamol 120 mg/5 ml suspensión 60 ml', 'Medicamentos', 4.50, 8.00, 'BIEN', 0],
            ['Ibuprofeno 100 mg/5 ml suspensión 60 ml', 'Medicamentos', 5.00, 9.00, 'BIEN', 0],
            ['Amoxicilina 250 mg/5 ml suspensión 60 ml', 'Medicamentos', 6.00, 11.00, 'BIEN', 0],
            ['Clorfenamina 4 mg tableta', 'Medicamentos', .15, .40, 'BIEN', 0],
            ['Hidróxido de aluminio suspensión 180 ml', 'Medicamentos', 6.00, 10.00, 'BIEN', 0],
            ['Dextrometorfano jarabe 120 ml', 'Medicamentos', 5.50, 9.50, 'BIEN', 0],
            ['Salbutamol inhalador 100 mcg', 'Medicamentos', 12.00, 20.00, 'BIEN', 0],
            ['Clotrimazol 1% crema 20 g', 'Medicamentos', 4.00, 7.50, 'BIEN', 0],
            ['Jeringa descartable 1 ml', 'Material médico descartable', .18, .50, 'BIEN', 0],
            ['Jeringa descartable 3 ml', 'Material médico descartable', .20, .60, 'BIEN', 0],
            ['Jeringa descartable 5 ml', 'Material médico descartable', .25, .70, 'BIEN', 0],
            ['Jeringa descartable 10 ml', 'Material médico descartable', .40, 1.00, 'BIEN', 0],
            ['Aguja hipodérmica 21 G', 'Material médico descartable', .08, .30, 'BIEN', 0],
            ['Aguja hipodérmica 23 G', 'Material médico descartable', .08, .30, 'BIEN', 0],
            ['Catéter intravenoso 18 G', 'Material médico descartable', 1.50, 3.00, 'BIEN', 0],
            ['Catéter intravenoso 20 G', 'Material médico descartable', 1.50, 3.00, 'BIEN', 0],
            ['Equipo de venoclisis', 'Material médico descartable', 2.50, 5.00, 'BIEN', 0],
            ['Extensión para equipo de venoclisis', 'Material médico descartable', 1.50, 3.00, 'BIEN', 0],
            ['Tubo para muestra al vacío', 'Material médico descartable', .50, 1.20, 'BIEN', 0],
            ['Frasco estéril para muestra 100 ml', 'Material médico descartable', 1.00, 2.50, 'BIEN', 0],
            ['Bajalenguas de madera unidad', 'Material médico descartable', .08, .20, 'BIEN', 0],
            ['Gasa estéril 10 x 10 cm paquete', 'Curación y primeros auxilios', .80, 1.50, 'BIEN', 0],
            ['Venda de gasa 4 pulgadas', 'Curación y primeros auxilios', 1.50, 3.00, 'BIEN', 0],
            ['Venda elástica 4 pulgadas', 'Curación y primeros auxilios', 4.00, 7.00, 'BIEN', 0],
            ['Esparadrapo hipoalergénico 1 pulgada', 'Curación y primeros auxilios', 2.00, 4.00, 'BIEN', 0],
            ['Algodón hidrófilo 100 g', 'Curación y primeros auxilios', 2.00, 3.50, 'BIEN', 0],
            ['Apósitos adhesivos caja x 100', 'Curación y primeros auxilios', 4.50, 8.00, 'BIEN', 0],
            ['Venda triangular de algodón', 'Curación y primeros auxilios', 3.00, 6.00, 'BIEN', 0],
            ['Compresa fría instantánea', 'Curación y primeros auxilios', 4.00, 8.00, 'BIEN', 0],
            ['Alcohol medicinal 70% frasco 1 L', 'Antisépticos y desinfectantes', 8.00, 13.00, 'BIEN', 0],
            ['Agua oxigenada 10 volúmenes 120 ml', 'Antisépticos y desinfectantes', 2.00, 4.00, 'BIEN', 0],
            ['Clorhexidina 2% frasco 250 ml', 'Antisépticos y desinfectantes', 8.00, 14.00, 'BIEN', 0],
            ['Yodopovidona 10% frasco 120 ml', 'Antisépticos y desinfectantes', 5.00, 9.00, 'BIEN', 0],
            ['Suero fisiológico 0.9% bolsa 1 L', 'Antisépticos y desinfectantes', 4.00, 7.00, 'BIEN', 0],
            ['Jabón antiséptico frasco 1 L', 'Antisépticos y desinfectantes', 12.00, 20.00, 'BIEN', 0],
            ['Guantes de nitrilo caja x 100', 'Protección personal', 20.00, 32.00, 'BIEN', 0],
            ['Mascarilla quirúrgica caja x 50', 'Protección personal', 8.00, 15.00, 'BIEN', 0],
            ['Respirador KN95 unidad', 'Protección personal', 1.50, 3.00, 'BIEN', 0],
            ['Gorro descartable paquete x 100', 'Protección personal', 8.00, 14.00, 'BIEN', 0],
            ['Mandil descartable unidad', 'Protección personal', 2.00, 4.00, 'BIEN', 0],
            ['Termómetro digital clínico', 'Equipos de diagnóstico', 9.00, 16.00, 'BIEN', 0],
            ['Oxímetro de pulso portátil', 'Equipos de diagnóstico', 45.00, 75.00, 'BIEN', 0],
            ['Glucómetro digital', 'Equipos de diagnóstico', 35.00, 60.00, 'BIEN', 0],
            ['Tira reactiva para glucómetro unidad', 'Equipos de diagnóstico', 1.20, 2.00, 'BIEN', 0],
            ['Consulta de medicina general', 'Servicios clínicos', 0, 70.00, 'SERVICIO', 30],
            ['Consulta pediátrica', 'Servicios clínicos', 0, 80.00, 'SERVICIO', 30],
            ['Curación simple', 'Servicios clínicos', 0, 25.00, 'SERVICIO', 20],
            ['Nebulización', 'Servicios clínicos', 0, 30.00, 'SERVICIO', 20],
        ];

        $products = DB::table('rel_productosucursal as r')
            ->join('producto as p', 'p.id', '=', 'r.producto_id')
            ->where('r.sucursal_id', $branchId)
            ->whereNull('r.deleted_at')
            ->whereNull('p.deleted_at')
            ->whereRaw("p.codigo ~ '^P[0-9]{3}$'")
            ->orderBy('p.id')
            ->select('p.id')
            ->get();

        if ($products->count() !== count($items)) {
            $this->command?->warn('No se modificó el catálogo: la cantidad de productos ligados a CLINICA DEMO no coincide con la lista de datos preparada.');
            return;
        }

        $categoryIds = [];
        $legacyCategoryNames = [
            'Medicamentos' => ['Licores'],
            'Material médico descartable' => ['Higiene personal'],
            'Curación y primeros auxilios' => ['Gaseosas'],
            'Antisépticos y desinfectantes' => ['AGUA'],
            'Protección personal' => ['AGUA'],
            'Equipos de diagnóstico' => ['AGUA'],
            'Servicios clínicos' => ['DEPORTE'],
        ];
        $claimedCategoryIds = [];
        foreach (array_unique(array_column($items, 1)) as $index => $name) {
            $category = Categorium::withTrashed()
                ->where('empresa_id', $companyId)
                ->whereIn('descripcion', array_merge([$name], $legacyCategoryNames[$name] ?? []))
                ->whereNotIn('id', $claimedCategoryIds ?: [0])
                ->orderBy('id')
                ->first() ?? new Categorium();
            if ($category->trashed()) $category->restore();
            $category->forceFill([
                'empresa_id' => $companyId,
                'descripcion' => $name,
                'abreviatura' => Str::limit($name, 40, ''),
                'nivel' => 1,
                'orden' => $index + 1,
                'padre' => 'N',
                'imagen' => ' ',
                'categoria_id' => null,
            ])->save();
            $categoryIds[$name] = $category->id;
            $claimedCategoryIds[] = $category->id;

            DB::table('rel_categoriasucursal')->updateOrInsert(
                ['categoria_id' => $category->id, 'sucursal_id' => $branchId],
                ['tipocarta' => 'FARMACIA', 'situacion' => 'A', 'deleted_at' => null, 'updated_at' => now(), 'created_at' => $category->wasRecentlyCreated ? now() : $category->created_at]
            );
        }

        $brands = $this->actualizarMarcasClinicas();
        $brandIndexes = [];
        $brandsByCategory = [
            'Medicamentos' => ['Genfar', 'Medifarma', 'Laboratorios Portugal', 'AC Farma'],
            'Material médico descartable' => ['Nipro', 'Terumo', 'B. Braun'],
            'Curación y primeros auxilios' => ['3M', 'B. Braun', 'Johnson & Johnson'],
            'Antisépticos y desinfectantes' => ['Laboratorios Portugal', 'Johnson & Johnson', 'Medifarma'],
            'Protección personal' => ['3M', 'Nipro', 'B. Braun'],
            'Equipos de diagnóstico' => ['Roche', 'Omron', 'Terumo'],
        ];

        foreach ($products as $index => $product) {
            [$description, $category, $purchase, $sale, $classification, $duration] = $items[$index];
            $brandId = null;
            if ($classification !== 'SERVICIO') {
                $brandOptions = $brandsByCategory[$category] ?? [];
                if ($brandOptions) {
                    $brandIndex = $brandIndexes[$category] ?? 0;
                    $brandId = $brands[$brandOptions[$brandIndex % count($brandOptions)]] ?? null;
                    $brandIndexes[$category] = $brandIndex + 1;
                }
            }
            DB::table('producto')->where('id', $product->id)->update([
                'descripcion' => $description,
                'abreviatura' => Str::limit($description, 45, ''),
                'categoria_id' => $categoryIds[$category],
                'marca_id' => $brandId,
                'clasificacion' => $classification,
                'comentario' => $classification === 'SERVICIO' ? 'Atención ambulatoria de referencia para la sede.' : 'Artículo de referencia para inventario clínico.',
                'caracteristicas' => $description,
                'updated_at' => now(),
            ]);

            DB::table('rel_productosucursal')->where('producto_id', $product->id)->where('sucursal_id', $branchId)
                ->whereNull('deleted_at')->update([
                    'duracion' => $duration,
                    'fechavencimiento' => $classification === 'SERVICIO' ? null : now()->addMonths(18)->toDateString(),
                    'stockminimo' => $classification === 'SERVICIO' ? 0 : 5,
                    'stockmaximo' => $classification === 'SERVICIO' ? 0 : 100,
                    'stockoptimo' => $classification === 'SERVICIO' ? 0 : 30,
                    'minimovender' => $classification === 'SERVICIO' ? 0 : 1,
                    'minimocomprar' => $classification === 'SERVICIO' ? 0 : 10,
                    'updated_at' => now(),
                ]);

            $unitIds = DB::table('listaunidad')->where('producto_id', $product->id)->whereNull('deleted_at')->pluck('id');
            DB::table('rel_listaunidadsucursal')->whereIn('listaunidad_id', $unitIds)->where('sucursal_id', $branchId)
                ->whereNull('deleted_at')->update(['preciocompra' => $purchase, 'precioventa' => $sale, 'moneda' => 'PEN', 'updated_at' => now()]);
        }

        DB::table('rel_categoriasucursal')
            ->where('sucursal_id', $branchId)
            ->whereNotIn('categoria_id', array_values($categoryIds))
            ->whereNull('deleted_at')
            ->whereNotExists(function ($query) use ($branchId) {
                $query->selectRaw('1')->from('rel_productosucursal as r')
                    ->join('producto as p', 'p.id', '=', 'r.producto_id')
                    ->whereColumn('p.categoria_id', 'rel_categoriasucursal.categoria_id')
                    ->where('r.sucursal_id', $branchId)->whereNull('r.deleted_at')->whereNull('p.deleted_at');
            })
            ->update(['deleted_at' => now(), 'updated_at' => now()]);
    }

    private function actualizarMarcasClinicas(): array
    {
        $legacyBrands = [
            'COCA COLA' => ['Genfar', 'GEN'],
            'INKA COLA' => ['Medifarma', 'MED'],
            'SPORADE' => ['Laboratorios Portugal', 'PORT'],
            'GATORADE' => ['AC Farma', 'ACF'],
            'VINO BORGOÑA' => ['B. Braun', 'BB'],
            'PILSEN' => ['Nipro', 'NIP'],
            'HEINEKEN' => ['3M', '3M'],
            'VOLT' => ['Roche', 'ROC'],
            'MIKES' => ['Omron', 'OMR'],
            'CIELO' => ['Terumo', 'TER'],
            'SAN LUIS' => ['Johnson & Johnson', 'J&J'],
        ];

        foreach ($legacyBrands as $legacyName => [$name, $abbreviation]) {
            DB::table('marca')->where('descripcion', $legacyName)
                ->whereNotExists(function ($query) {
                    $query->selectRaw('1')->from('producto')->whereColumn('producto.marca_id', 'marca.id');
                })
                ->update(['descripcion' => $name, 'abreviatura' => $abbreviation, 'updated_at' => now()]);
        }

        $brands = [];
        foreach ($legacyBrands as [$name, $abbreviation]) {
            $brand = DB::table('marca')->where('descripcion', $name)->whereNull('deleted_at')->first();
            if (!$brand) {
                $id = DB::table('marca')->insertGetId([
                    'descripcion' => $name,
                    'abreviatura' => $abbreviation,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            } else {
                $id = $brand->id;
            }
            $brands[$name] = $id;
        }

        return $brands;
    }
}
