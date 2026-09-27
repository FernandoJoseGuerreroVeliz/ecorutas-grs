<?php

namespace Database\Seeders;

use App\Models\Color;
use App\Models\Marca;
use App\Models\Modelo;
use App\Models\Vehiculo;
use App\Models\VehiculoImagen;
use Illuminate\Database\Seeder;

class VehiculoSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        // 1. Catálogo de Marcas
        $marcasData = [
            ['nombre' => 'Volvo', 'pais' => 'Suecia', 'descripcion' => 'Líder en camiones pesados y compactación'],
            ['nombre' => 'Mercedes-Benz', 'pais' => 'Alemania', 'descripcion' => 'Vehículos comerciales de alta fiabilidad'],
            ['nombre' => 'Iveco', 'pais' => 'Italia', 'descripcion' => 'Especialistas en chasis de servicio urbano'],
            ['nombre' => 'Scania', 'pais' => 'Suecia', 'descripcion' => 'Eficiencia en consumo y bajas emisiones'],
            ['nombre' => 'Hino', 'pais' => 'Japón', 'descripcion' => 'Maniobrabilidad en rutas urbanas angostas'],
        ];

        $marcasMap = [];
        foreach ($marcasData as $m) {
            $marcasMap[$m['nombre']] = Marca::firstOrCreate(['nombre' => $m['nombre']], $m);
        }

        // 2. Catálogo de Colores
        $coloresData = [
            ['nombre' => 'Verde Ecológico', 'hex' => '#16a34a'],
            ['nombre' => 'Amarillo Reciclaje', 'hex' => '#f59e0b'],
            ['nombre' => 'Verde Institucional', 'hex' => '#15803d'],
            ['nombre' => 'Azul Operativo', 'hex' => '#2563eb'],
            ['nombre' => 'Blanco Municipal', 'hex' => '#f8fafc'],
        ];

        $coloresMap = [];
        foreach ($coloresData as $c) {
            $coloresMap[$c['nombre']] = Color::firstOrCreate(['nombre' => $c['nombre']], $c);
        }

        // 3. Catálogo de Modelos
        $modelosData = [
            ['nombre' => 'Volvo VM 270 6x2', 'marca_id' => $marcasMap['Volvo']->id, 'marca' => 'Volvo', 'descripcion' => 'Chasis rígido 6x2 para compactación pesada'],
            ['nombre' => 'Mercedes-Benz Atego 1726', 'marca_id' => $marcasMap['Mercedes-Benz']->id, 'marca' => 'Mercedes-Benz', 'descripcion' => 'Unidad versátil de alta eficiencia'],
            ['nombre' => 'Iveco Trakker Compactador', 'marca_id' => $marcasMap['Iveco']->id, 'marca' => 'Iveco', 'descripcion' => 'Resistencia reforzada para recojo urbano'],
            ['nombre' => 'Scania P280 Compactador', 'marca_id' => $marcasMap['Scania']->id, 'marca' => 'Scania', 'descripcion' => 'Bajas emisiones y cabina ergonómica'],
            ['nombre' => 'Hino 500 Series', 'marca_id' => $marcasMap['Hino']->id, 'marca' => 'Hino', 'descripcion' => 'Maniobrabilidad en calles angostas'],
        ];

        $modelosMap = [];
        foreach ($modelosData as $m) {
            $modelosMap[$m['nombre']] = Modelo::firstOrCreate(['nombre' => $m['nombre']], $m);
        }

        // 4. Vehículos
        $vehiculosData = [
            [
                'codigo' => 'V-001',
                'placa' => 'EAB-123',
                'marca_id' => $marcasMap['Volvo']->id,
                'modelo_id' => $modelosMap['Volvo VM 270 6x2']->id,
                'modelo' => 'Volvo VM 270 6x2',
                'color_id' => $coloresMap['Verde Ecológico']->id,
                'color' => 'Verde Ecológico',
                'tipo' => 'Compactador de Residuos 15m³',
                'anio' => 2022,
                'capacidad' => '15 m³',
                'estado' => 'Disponible',
                'imagenes' => [
                    ['ruta' => 'images/default-vehicle.jpg', 'es_principal' => true, 'orden' => 1],
                    ['ruta' => 'images/default-truck-2.jpg', 'es_principal' => false, 'orden' => 2],
                ],
            ],
            [
                'codigo' => 'V-002',
                'placa' => 'AB-4589',
                'marca_id' => $marcasMap['Mercedes-Benz']->id,
                'modelo_id' => $modelosMap['Mercedes-Benz Atego 1726']->id,
                'modelo' => 'Mercedes-Benz Atego 1726',
                'color_id' => $coloresMap['Amarillo Reciclaje']->id,
                'color' => 'Amarillo Reciclaje',
                'tipo' => 'Compactador de Residuos 12m³',
                'anio' => 2021,
                'capacidad' => '12 m³',
                'estado' => 'En recorrido',
                'imagenes' => [
                    ['ruta' => 'images/default-truck-2.jpg', 'es_principal' => true, 'orden' => 1],
                    ['ruta' => 'images/default-vehicle.jpg', 'es_principal' => false, 'orden' => 2],
                ],
            ],
            [
                'codigo' => 'V-003',
                'placa' => 'TBK-789',
                'marca_id' => $marcasMap['Iveco']->id,
                'modelo_id' => $modelosMap['Iveco Trakker Compactador']->id,
                'modelo' => 'Iveco Trakker Compactador',
                'color_id' => $coloresMap['Verde Institucional']->id,
                'color' => 'Verde Institucional',
                'tipo' => 'Compactador de Residuos 15m³',
                'anio' => 2023,
                'capacidad' => '15 m³',
                'estado' => 'Mantenimiento',
                'imagenes' => [
                    ['ruta' => 'images/default-vehicle.jpg', 'es_principal' => true, 'orden' => 1],
                ],
            ],
        ];

        foreach ($vehiculosData as $item) {
            $imagenes = $item['imagenes'];
            unset($item['imagenes']);

            $vehiculo = Vehiculo::updateOrCreate(['placa' => $item['placa']], $item);
            $vehiculo->imagenes()->delete();

            foreach ($imagenes as $img) {
                VehiculoImagen::create([
                    'vehiculo_id' => $vehiculo->id,
                    'ruta' => $img['ruta'],
                    'es_principal' => $img['es_principal'],
                    'orden' => $img['orden'],
                ]);
            }
        }
    }
}
