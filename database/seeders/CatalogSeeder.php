<?php

namespace Database\Seeders;

use App\Models\EstadoOrden;
use App\Models\EstadoOrderItem;
use App\Models\EstadoPago;
use App\Models\EstadoReembolso;
use App\Models\EstadoSalida;
use App\Models\EstadoTour;
use App\Models\Idioma;
use App\Models\Moneda;
use App\Models\Rol;
use App\Models\TipoAdvertencia;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Seeder;

class CatalogSeeder extends Seeder
{
    public function run(): void
    {
        $this->seed(Idioma::class, [
            'es' => 'Español',
            'en' => 'English',
        ]);

        $this->seed(Moneda::class, [
            'MXN' => 'Peso mexicano',
            'USD' => 'Dólar estadounidense',
        ]);

        $this->seed(Rol::class, [
            'customer' => 'Cliente',
            'staff' => 'Operador',
            'admin' => 'Administrador',
        ]);

        $this->seed(EstadoTour::class, [
            'borrador' => 'Borrador',
            'publicado' => 'Publicado',
            'archivado' => 'Archivado',
        ]);

        $this->seed(EstadoSalida::class, [
            'abierta' => 'Abierta',
            'cerrada' => 'Cerrada',
            'cancelada' => 'Cancelada',
        ]);

        $this->seed(EstadoOrden::class, [
            'pendiente' => 'Pendiente',
            'confirmada' => 'Confirmada',
            'expirada' => 'Expirada',
            'pagada_sin_cupo' => 'Pagada sin cupo',
            'reembolsada' => 'Reembolsada',
            'cancelada' => 'Cancelada',
        ]);

        $this->seed(EstadoOrderItem::class, [
            'pendiente' => 'Pendiente',
            'confirmado' => 'Confirmado',
            'cancelado' => 'Cancelado',
        ]);

        $this->seed(EstadoPago::class, [
            'pendiente' => 'Pendiente',
            'pagado' => 'Pagado',
            'fallido' => 'Fallido',
            'reembolsado' => 'Reembolsado',
        ]);

        $this->seed(EstadoReembolso::class, [
            'pendiente' => 'Pendiente',
            'completado' => 'Completado',
            'fallido' => 'Fallido',
        ]);

        $this->seed(TipoAdvertencia::class, [
            'identificacion_nacional' => 'Identificación nacional',
            'general' => 'General',
        ]);
    }

    /**
     * @param  class-string<Model>  $model
     * @param  array<string, string>  $rows
     */
    private function seed(string $model, array $rows): void
    {
        foreach ($rows as $codigo => $nombre) {
            $model::updateOrCreate(
                ['codigo' => $codigo],
                ['nombre' => $nombre, 'activo' => true]
            );
        }
    }
}
