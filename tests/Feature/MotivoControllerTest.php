<?php

namespace Tests\Feature;

use App\Models\Motivo;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MotivoControllerTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    protected function setUp(): void
    {
        parent::setUp();
        $this->user = User::factory()->create();
    }

    public function test_authenticated_user_can_access_motivos_index(): void
    {
        $response = $this->actingAs($this->user)->get(route('motivos.index'));
        $response->assertStatus(200);
        $response->assertSee('Lista de Motivos');
    }

    public function test_motivos_datatable_returns_json(): void
    {
        Motivo::create([
            'nombre' => 'IMPREVISTOS',
            'descripcion' => 'Acontecimientos inesperados',
            'activo' => true,
        ]);

        $response = $this->actingAs($this->user)->get(route('motivos.data'));
        $response->assertStatus(200);
        $response->assertJsonStructure(['data']);
        $response->assertSee('IMPREVISTOS');
    }

    public function test_user_can_create_new_motivo(): void
    {
        $payload = [
            'nombre' => 'FALLA ELÉCTRICA',
            'descripcion' => 'Problema con la batería o cableado.',
        ];

        $response = $this->actingAs($this->user)->postJson(route('motivos.store'), $payload);
        $response->assertStatus(200);
        $response->assertJson([
            'success' => true,
            'message' => 'Motivo registrado exitosamente.',
        ]);

        $this->assertDatabaseHas('motivos', [
            'nombre' => 'FALLA ELÉCTRICA',
            'descripcion' => 'Problema con la batería o cableado.',
        ]);
    }

    public function test_create_motivo_validates_required_and_unique_nombre(): void
    {
        Motivo::create([
            'nombre' => 'REPROGRAMACIÓN',
            'descripcion' => 'Ajuste operativo',
        ]);

        $response = $this->actingAs($this->user)->postJson(route('motivos.store'), [
            'nombre' => 'REPROGRAMACIÓN',
        ]);

        $response->assertStatus(422);
        $response->assertJsonValidationErrors(['nombre']);
    }

    public function test_user_can_update_motivo(): void
    {
        $motivo = Motivo::create([
            'nombre' => 'OTRO MOTIVOS',
            'descripcion' => 'Inicial',
        ]);

        $response = $this->actingAs($this->user)->putJson(route('motivos.update', $motivo), [
            'nombre' => 'OTROS MOTIVOS GENERALES',
            'descripcion' => 'Actualizado correctamente',
        ]);

        $response->assertStatus(200);
        $response->assertJson([
            'success' => true,
            'message' => 'Motivo actualizado exitosamente.',
        ]);

        $this->assertDatabaseHas('motivos', [
            'id' => $motivo->id,
            'nombre' => 'OTROS MOTIVOS GENERALES',
            'descripcion' => 'Actualizado correctamente',
        ]);
    }

    public function test_user_can_delete_motivo(): void
    {
        $motivo = Motivo::create([
            'nombre' => 'MOTIVO TEMPORAL',
            'descripcion' => 'Para borrar',
        ]);

        $response = $this->actingAs($this->user)->deleteJson(route('motivos.destroy', $motivo));
        $response->assertStatus(200);
        $response->assertJson([
            'success' => true,
            'message' => 'Motivo eliminado correctamente.',
        ]);

        $this->assertDatabaseMissing('motivos', [
            'id' => $motivo->id,
        ]);
    }
}
