# Changelog

## [Unreleased]

### Cambiado
- **Módulo Vehículos**: Se migró el método `VehiculoController::index()` de un arreglo hardcodeado de datos de prueba a persistencia real mediante el modelo Eloquent `App\Models\Vehiculo`. La consulta lee desde la base de datos ordenando por placa y mantiene compatibilidad total con la vista existente mediante `ArrayAccess`.
