<?php

namespace Database\Seeders;

use App\Models\CategoryPrice;
use App\Models\Departure;
use App\Models\DeparturePrice;
use App\Models\FeeAmortizationConfig;
use App\Models\ParticipantCategory;
use App\Models\ParticipantCategoryTraduccion;
use App\Models\Tour;
use App\Models\TourIdioma;
use App\Models\TourMedia;
use App\Models\TourMediaTraduccion;
use App\Models\TourTraduccion;
use App\Models\TourWarning;
use App\Models\TourWarningTraduccion;
use Carbon\CarbonImmutable;
use Illuminate\Database\Seeder;

class DemoToursSeeder extends Seeder
{
    private const TIMEZONE = 'America/Cancun';

    private const CATEGORIES = [
        [
            'key' => 'adult',
            'position' => 0,
            'age_from' => 12,
            'age_to' => null,
            'is_national' => false,
            'is_reference_from' => true,
            'es' => 'Adulto (12+)',
            'en' => 'Adult (12+)',
            'mxn' => 150000,
            'usd' => 8500,
        ],
        [
            'key' => 'child',
            'position' => 1,
            'age_from' => 3,
            'age_to' => 11,
            'is_national' => false,
            'is_reference_from' => false,
            'es' => 'Niño (3-11)',
            'en' => 'Child (3-11)',
            'mxn' => 90000,
            'usd' => 5100,
        ],
        [
            'key' => 'infant',
            'position' => 2,
            'age_from' => 0,
            'age_to' => 2,
            'is_national' => false,
            'is_reference_from' => false,
            'es' => 'Infante (0-2)',
            'en' => 'Infant (0-2)',
            'mxn' => 30000,
            'usd' => 1700,
        ],
        [
            'key' => 'national_adult',
            'position' => 3,
            'age_from' => 12,
            'age_to' => null,
            'is_national' => true,
            'is_reference_from' => false,
            'es' => 'Adulto nacional (12+)',
            'en' => 'National adult (12+)',
            'mxn' => 120000,
            'usd' => 6800,
        ],
        [
            'key' => 'national_child',
            'position' => 4,
            'age_from' => 3,
            'age_to' => 11,
            'is_national' => true,
            'is_reference_from' => false,
            'es' => 'Niño nacional (3-11)',
            'en' => 'National child (3-11)',
            'mxn' => 75000,
            'usd' => 4200,
        ],
    ];

    private const TOURS = [
        [
            'slug' => 'isla-mujeres-catamaran',
            'duration_minutes' => 480,
            'is_featured' => true,
            'featured_order' => 1,
            'media_url' => 'https://placehold.co/1200x800?text=Isla+Mujeres',
            'translations' => [
                'es' => [
                    'name' => 'Isla Mujeres en catamarán',
                    'summary' => 'Navega al Caribe mexicano con snorkel, playa y comida a bordo.',
                    'description' => 'Salida en catamarán desde Cancún hacia Isla Mujeres. Incluye parada de snorkel en el arrecife, tiempo libre en Playa Norte y buffet a bordo.',
                    'includes' => 'Transporte en catamarán, equipo de snorkel, buffet y bebidas no alcohólicas.',
                    'excludes' => 'Propinas, fotografías del tour y gastos personales.',
                    'location' => 'Cancún, Quintana Roo',
                    'meeting_point' => 'Marina V Marina, km 5.5 de la Zona Hotelera, Cancún.',
                    'arrival_instructions' => 'Llega 30 minutos antes de la salida con identificación y comprobante de reserva.',
                ],
                'en' => [
                    'name' => 'Isla Mujeres Catamaran',
                    'summary' => 'Sail the Mexican Caribbean with snorkeling, beach time and an onboard buffet.',
                    'description' => 'Catamaran departure from Cancún to Isla Mujeres. Includes a snorkel stop at the reef, free time at Playa Norte and a buffet on board.',
                    'includes' => 'Catamaran transport, snorkel gear, buffet and soft drinks.',
                    'excludes' => 'Tips, tour photos and personal expenses.',
                    'location' => 'Cancún, Quintana Roo',
                    'meeting_point' => 'Marina V Marina, km 5.5 Hotel Zone, Cancún.',
                    'arrival_instructions' => 'Arrive 30 minutes before departure with your ID and booking confirmation.',
                ],
            ],
            'media_alt' => [
                'es' => 'Catamarán navegando frente a la costa de Isla Mujeres',
                'en' => 'Catamaran sailing off the coast of Isla Mujeres',
            ],
        ],
        [
            'slug' => 'chichen-itza-clasico',
            'duration_minutes' => 720,
            'is_featured' => false,
            'featured_order' => null,
            'media_url' => 'https://placehold.co/1200x800?text=Chichen+Itza',
            'translations' => [
                'es' => [
                    'name' => 'Chichén Itzá clásico',
                    'summary' => 'Un día completo en la zona arqueológica con guía certificado y cenote.',
                    'description' => 'Recorrido guiado por Chichén Itzá con tiempo para fotografías, comida regional y visita a un cenote sagrado.',
                    'includes' => 'Entrada a la zona arqueológica, guía certificado, comida regional y visita al cenote.',
                    'excludes' => 'Bebidas en el restaurante, renta de sombrillas y propinas.',
                    'location' => 'Chichén Itzá, Yucatán',
                    'meeting_point' => 'Lobby del hotel de recogida en la Zona Hotelera de Cancún.',
                    'arrival_instructions' => 'Espera en el lobby 10 minutos antes de la hora indicada; el transporte puede demorar por el tráfico.',
                ],
                'en' => [
                    'name' => 'Chichen Itza Classic',
                    'summary' => 'A full day at the archaeological site with a certified guide and a cenote visit.',
                    'description' => 'Guided tour of Chichén Itzá with time for photos, a regional lunch and a visit to a sacred cenote.',
                    'includes' => 'Archaeological site admission, certified guide, regional lunch and cenote visit.',
                    'excludes' => 'Restaurant drinks, umbrella rental and tips.',
                    'location' => 'Chichén Itzá, Yucatán',
                    'meeting_point' => 'Hotel lobby pickup in the Cancún Hotel Zone.',
                    'arrival_instructions' => 'Wait in the lobby 10 minutes before the scheduled time; traffic may delay the transport.',
                ],
            ],
            'media_alt' => [
                'es' => 'Pirámide de Kukulkán en Chichén Itzá',
                'en' => 'Kukulkan Pyramid at Chichen Itza',
            ],
        ],
        [
            'slug' => 'cenotes-sagrados',
            'duration_minutes' => 360,
            'is_featured' => true,
            'featured_order' => 2,
            'media_url' => 'https://placehold.co/1200x800?text=Cenotes',
            'translations' => [
                'es' => [
                    'name' => 'Cenotes sagrados',
                    'summary' => 'Nada en aguas cristalinas y descubre dos cenotes mayas en una tarde.',
                    'description' => 'Visita dos cenotes abiertos de la Riviera Maya con guía local, chaleco salvavidas y tiempo libre para nadar.',
                    'includes' => 'Entradas a los cenotes, chaleco salvavidas, guía local y refrigerio ligero.',
                    'excludes' => 'Transporte al punto de encuentro, toallas y propinas.',
                    'location' => 'Riviera Maya, Quintana Roo',
                    'meeting_point' => 'Entrada del Cenote Dos Ojos, carretera Tulum-Playa del Carmen.',
                    'arrival_instructions' => 'Llega 20 minutos antes; usa protector solar biodegradable y lleva ropa de baño.',
                ],
                'en' => [
                    'name' => 'Sacred Cenotes',
                    'summary' => 'Swim in crystal-clear water and discover two Mayan cenotes in one afternoon.',
                    'description' => 'Visit two open cenotes in the Riviera Maya with a local guide, life jacket and free time to swim.',
                    'includes' => 'Cenote admission, life jacket, local guide and a light snack.',
                    'excludes' => 'Transport to the meeting point, towels and tips.',
                    'location' => 'Riviera Maya, Quintana Roo',
                    'meeting_point' => 'Cenote Dos Ojos entrance, Tulum-Playa del Carmen highway.',
                    'arrival_instructions' => 'Arrive 20 minutes early; use biodegradable sunscreen and bring your swimwear.',
                ],
            ],
            'media_alt' => [
                'es' => 'Aguas turquesa de un cenote de la Riviera Maya',
                'en' => 'Turquoise water in a Riviera Maya cenote',
            ],
        ],
    ];

    public function run(): void
    {
        $firstDay = CarbonImmutable::now(self::TIMEZONE)->addDay()->startOfDay();

        foreach (self::TOURS as $index => $data) {
            $tour = Tour::updateOrCreate(
                ['slug' => $data['slug']],
                [
                    'estado_codigo' => 'publicado',
                    'duration_minutes' => $data['duration_minutes'],
                    'timezone' => self::TIMEZONE,
                    'booking_cutoff_hours' => 24,
                    'cancellation_hours' => 24,
                    'min_people' => 1,
                    'max_people' => 10,
                    'requires_adult' => true,
                    'is_featured' => $data['is_featured'],
                    'featured_order' => $data['featured_order'],
                ]
            );

            $this->seedTranslations($tour, $data);
            $this->seedMedia($tour, $data);
            $categories = $this->seedCategories($tour);
            $this->seedDepartures($tour, $firstDay, $index === 0, $categories['adult']);
            $this->seedWarning($tour);
        }

        $this->seedFeeConfigs();
    }

    /**
     * @param  array{translations: array<string, array<string, string>>}  $data
     */
    private function seedTranslations(Tour $tour, array $data): void
    {
        foreach ($data['translations'] as $lang => $copy) {
            TourTraduccion::updateOrCreate(
                ['tour_id' => $tour->id, 'idioma_codigo' => $lang],
                $copy
            );

            TourIdioma::updateOrCreate(
                ['tour_id' => $tour->id, 'idioma_codigo' => $lang]
            );
        }
    }

    /**
     * @param  array{media_url: string, media_alt: array<string, string>}  $data
     */
    private function seedMedia(Tour $tour, array $data): void
    {
        $media = TourMedia::updateOrCreate(
            ['tour_id' => $tour->id, 'position' => 0],
            ['url' => $data['media_url']]
        );

        foreach ($data['media_alt'] as $lang => $alt) {
            TourMediaTraduccion::updateOrCreate(
                ['tour_media_id' => $media->id, 'idioma_codigo' => $lang],
                ['alt' => $alt]
            );
        }
    }

    /**
     * @return array<string, ParticipantCategory>
     */
    private function seedCategories(Tour $tour): array
    {
        $categories = [];

        foreach (self::CATEGORIES as $definition) {
            $category = ParticipantCategory::updateOrCreate(
                ['tour_id' => $tour->id, 'position' => $definition['position']],
                [
                    'age_from' => $definition['age_from'],
                    'age_to' => $definition['age_to'],
                    'is_national' => $definition['is_national'],
                    'occupies_capacity' => true,
                    'is_reference_from' => $definition['is_reference_from'],
                    'active' => true,
                ]
            );

            foreach (['es' => $definition['es'], 'en' => $definition['en']] as $lang => $name) {
                ParticipantCategoryTraduccion::updateOrCreate(
                    ['participant_category_id' => $category->id, 'idioma_codigo' => $lang],
                    ['name' => $name]
                );
            }

            foreach (['MXN' => $definition['mxn'], 'USD' => $definition['usd']] as $currency => $price) {
                CategoryPrice::updateOrCreate(
                    ['participant_category_id' => $category->id, 'moneda_codigo' => $currency],
                    ['base_price' => $price]
                );
            }

            $categories[$definition['key']] = $category;
        }

        return $categories;
    }

    /**
     * @param  array<string, ParticipantCategory>  $categories
     */
    private function seedDepartures(Tour $tour, CarbonImmutable $firstDay, bool $withOverride, ParticipantCategory $adult): void
    {
        $firstDeparture = null;

        foreach (range(0, 13) as $offset) {
            foreach (['05:00', '08:00'] as $time) {
                $startsAt = $firstDay->addDays($offset)->setTimeFromTimeString($time)->utc();

                $departure = Departure::updateOrCreate(
                    ['tour_id' => $tour->id, 'starts_at' => $startsAt],
                    ['capacity' => 20, 'estado_codigo' => 'abierta']
                );

                $firstDeparture ??= $departure;
            }
        }

        if ($withOverride && $firstDeparture !== null) {
            foreach (['MXN' => 175000, 'USD' => 9800] as $currency => $price) {
                DeparturePrice::updateOrCreate(
                    [
                        'departure_id' => $firstDeparture->id,
                        'participant_category_id' => $adult->id,
                        'moneda_codigo' => $currency,
                    ],
                    ['base_price' => $price]
                );
            }
        }
    }

    private function seedWarning(Tour $tour): void
    {
        $warning = TourWarning::updateOrCreate(
            ['tour_id' => $tour->id, 'position' => 0],
            [
                'tipo_advertencia_codigo' => 'identificacion_nacional',
                'amount' => null,
                'moneda_codigo' => null,
                'requires_acceptance' => true,
            ]
        );

        $texts = [
            'es' => 'Las tarifas nacionales requieren presentar identificación oficial (INE o pasaporte) al abordar.',
            'en' => 'National rates require presenting official photo ID (INE or passport) at boarding.',
        ];

        foreach ($texts as $lang => $text) {
            TourWarningTraduccion::updateOrCreate(
                ['tour_warning_id' => $warning->id, 'idioma_codigo' => $lang],
                ['text' => $text]
            );
        }
    }

    private function seedFeeConfigs(): void
    {
        foreach (['MXN', 'USD'] as $currency) {
            FeeAmortizationConfig::updateOrCreate(
                ['moneda_codigo' => $currency],
                ['percentage_bp' => 0, 'rounding_rule' => 'ceil']
            );
        }
    }
}
