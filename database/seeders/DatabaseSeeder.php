<?php

namespace Database\Seeders;

use App\Models\Cup;
use App\Models\CuppingProfile;
use App\Models\MainCompany;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class DatabaseSeeder extends Seeder
{
    private const ROAST_STATUSES = ['finished', 'finished', 'finished', 'finished', 'finished', 'roasting', 'pending', 'pending'];
    private const BATCH_WEIGHTS = [4, 10];
    private const BATCHES_PER_DEMAND = 2;

    public function run(): void
    {
        $today = CarbonImmutable::now('America/Sao_Paulo')->startOfDay();

        DB::transaction(function () use ($today) {
            $company = MainCompany::updateOrCreate(['cnpj' => '99999999999999'], [
                'name' => 'empresa teste',
                'is_active' => true,
                'mod_lab' => true,
                'mod_stock' => true,
                'mod_roast' => true,
            ]);

            [$developer, $operator] = $this->seedTeam($company);
            $samples = $this->seedSamples($company, $today);
            $lots = $this->seedStock($company, $developer, $samples, $today);
            $this->seedLaboratory($company, $developer, $operator, $samples, $today);
            $this->seedRoasting($company, $developer, $operator, $lots, $today);

            foreach (['Mensalidade inicial (demo)', 'Mensalidade atual (demo)'] as $index => $description) {
                $company->payments()->firstOrCreate(['notes' => $description], [
                    'payment_date' => $today->subDays(35 - $index * 30)->toDateString(),
                    'amount' => 299.90,
                    'payment_method' => 'Pix',
                ]);
            }

            $latestPayment = $company->payments()->first()->payment_date;
            if (!$company->last_payment_date || $company->last_payment_date->toDateString() < $latestPayment) {
                $company->update(['last_payment_date' => $latestPayment]);
            }
        });
    }

    private function seedTeam(MainCompany $company): array
    {
        $developerProfile = $company->profiles()->updateOrCreate(['name' => 'Desenvolvedor'], [
            'permissions' => ['dev_access' => true, 'all_access' => true],
        ]);

        $developer = $company->users()->firstOrNew(['username' => 'zevagner']);
        $developer->fill([
            'name' => 'Zevagner',
            'profile_id' => $developerProfile->id,
            'is_active' => true,
        ]);
        if (!$developer->password || !Hash::check('1572', $developer->password)) {
            $developer->password = Hash::make('1572');
        }
        $developer->save();

        $operatorProfile = $company->profiles()->firstOrCreate(['name' => 'Operação (demo)'], [
            'permissions' => ['green_coffee_view' => true, 'lab_full' => true, 'machine_view' => true],
        ]);
        $operator = $company->users()->firstOrCreate(['username' => 'operacao.demo'], [
            'name' => 'Marina Alves (demo)',
            'profile_id' => $operatorProfile->id,
            'password' => Hash::make(Str::random(32)),
            'is_active' => true,
        ]);

        return [$developer, $operator];
    }

    private function seedSamples(MainCompany $company, CarbonImmutable $today): array
    {
        $origins = [
            ['Fazenda Brisa Alta', 'Ana Ribeiro', 'Mantiqueira de Minas', 'Carmo de Minas', 'MG', 1240, 'Bourbon Amarelo', 'Natural'],
            ['Sítio Vale do Ipê', 'Rafael Souza', 'Mantiqueira de Minas', 'Cristina', 'MG', 1160, 'Catuaí Vermelho', 'Cereja Despolpado'],
            ['Fazenda Água Clara', 'Lúcia Fernandes', 'Cerrado Mineiro', 'Patrocínio', 'MG', 1030, 'Mundo Novo', 'Natural'],
            ['Sítio Pedra do Sol', 'Bruno Moreira', 'Cerrado Mineiro', 'Araxá', 'MG', 1080, 'Arara', 'Natural'],
            ['Fazenda Horizonte Sul', 'Helena Lopes', 'Mogiana', 'Franca', 'SP', 980, 'Catuaí Amarelo', 'Cereja Despolpado'],
            ['Sítio Serra Azul', 'Mateus Lima', 'Mogiana', 'Pedregulho', 'SP', 1020, 'Obatã', 'Natural'],
        ];
        $samples = [];

        foreach ($origins as $index => [$farmName, $producerName, $region, $city, $state, $altitude, $variety, $process]) {
            $supplier = $company->companies()->firstOrCreate(['name' => "Cooperativa {$region} (demo)"], [
                'action_type' => 'Cooperativa',
                'city' => $city,
                'state' => $state,
                'country' => 'Brasil',
            ]);
            $producer = $company->producers()->firstOrCreate(['name' => "{$producerName} (demo)"]);
            $farm = $company->farms()->firstOrCreate(['name' => "{$farmName} (demo)"], [
                'city' => $city,
                'state' => $state,
                'country' => 'Brasil',
                'altitude' => $altitude,
                'varieties_tags' => $variety,
            ]);
            $farm->producers()->syncWithoutDetaching([$producer->id => ['main_company_id' => $company->id]]);
            $farm->companies()->syncWithoutDetaching([$supplier->id => ['main_company_id' => $company->id]]);

            foreach ([$farm, $index % 2 === 0 ? $producer : $supplier] as $sampleIndex => $origin) {
                $code = sprintf('DEMO-AM-%02d', count($samples) + 1);
                $samples[] = $company->samples()->firstOrCreate(['supplier_batch' => $code], [
                    'name' => "{$farmName} " . ($sampleIndex + 1) . ' (demo)',
                    'origin_id' => $origin->id,
                    'origin_type' => $origin->getMorphClass(),
                    'variety' => $variety,
                    'drying_process' => $process,
                    'humidity' => 10.5 + $index * 0.2,
                    'screen' => (string) (16 + $index % 3),
                    'altitude' => $altitude,
                    'crop' => $today->subYear()->format('y') . '/' . $today->format('y'),
                    'receipt_date' => $today->subDays(51 - $index * 5 - $sampleIndex)->toDateString(),
                    'observations' => 'Amostra de demonstração para classificação e prova.',
                ]);
            }
        }

        return $samples;
    }

    private function seedStock(MainCompany $company, User $developer, array $samples, CarbonImmutable $today): array
    {
        $profiles = [
            ['Chocolate e castanhas', 'Média', '#744735', 'Cacau, avelã e açúcar mascavo.', 4, 2, 5, 2],
            ['Frutas amarelas', 'Média-Clara', '#bf7626', 'Damasco, mel e laranja.', 5, 4, 3, 1],
            ['Floral e cítrico', 'Clara', '#666ca0', 'Jasmim, limão e chá preto.', 4, 5, 2, 1],
            ['Blend da casa', 'Média', '#527858', 'Caramelo, chocolate e fruta madura.', 4, 3, 4, 2],
        ];
        $sensoryProfiles = [];
        foreach ($profiles as $index => [$name, $intensity, $color, $notes, $sweetness, $acidity, $body, $bitterness]) {
            $profile = $company->sensoryProfiles()->firstOrCreate(['name' => "{$name} (demo)"], [
                'is_blend' => $index === 3,
                'roast_intensity' => $intensity,
                'color_hex' => $color,
                'notes' => $notes,
                'sweetness' => $sweetness,
                'acidity' => $acidity,
                'body' => $body,
                'bitterness' => $bitterness,
            ]);

            $components = $index === 3 ? [0 => 60, 2 => 40] : [$index * 2 => 100];
            foreach ($components as $sampleIndex => $percentage) {
                $profile->components()->firstOrCreate([
                    'main_company_id' => $company->id,
                    'sample_id' => $samples[$sampleIndex]->id,
                ], ['percentage' => $percentage]);
            }
            $sensoryProfiles[] = $profile;
        }

        $inventory = $company->inventorySessions()->firstOrCreate(['notes' => 'Contagem de estoque (demo)'], [
            'user_id' => $developer->id,
                'inventory_date' => $today->toDateString(),
            'status' => 'finalizado',
            'total_diff_kg' => -6,
        ]);
        $lots = [];
        foreach ($samples as $index => $sample) {
            $received = $today->subDays(45 - $index * 4)->setTime(8, 30);
            $receivedBags = 5 + $index % 6;
            $receivedWeight = $receivedBags * 60;
            $roastWeight = isset(self::ROAST_STATUSES[$index])
                ? self::BATCH_WEIGHTS[$index % 2] * self::BATCHES_PER_DEMAND
                : 0;
            $manualOut = $roastWeight > 0 ? 0 : 10;
            $difference = $index < 3 ? -2 : 0;
            $systemWeight = $receivedWeight - $roastWeight - $manualOut;
            $physicalWeight = $systemWeight + $difference;
            $closedBags = intdiv($physicalWeight, 60);
            $remainder = $physicalWeight % 60;

            $lot = $company->greenCoffeeLots()->firstOrCreate([
                'reference' => sprintf('DEMO-CV-%02d', $index + 1),
            ], [
                'user_id' => $developer->id,
                'sensory_profile_id' => $sensoryProfiles[$index % count($sensoryProfiles)]->id,
                'origin_type' => $sample->origin_type,
                'origin_id' => $sample->origin_id,
                'origin' => $sample->origin->name,
                'process' => $sample->drying_process,
                'quantity_bags' => $closedBags,
                'unit_weight' => 60,
                'total_weight' => $physicalWeight,
                'created_at' => $received->utc(),
            ]);

            $location = $lot->locations()->firstOrCreate([
                'main_company_id' => $company->id,
                'address_row' => ['C', 'D', 'F'][intdiv($index, 4)],
                'address_pos' => 1 + $index % 4,
            ], ['quantity_bags' => $closedBags, 'remainder_weight' => $remainder]);

            $movement = [
                'main_company_id' => $company->id,
                'location_id' => $location->id,
                'user_id' => $developer->id,
            ];
            $lot->movements()->firstOrCreate(['type' => 'in', 'reason' => 'Recebimento (demo)'], $movement + [
                'weight' => $receivedWeight,
                'created_at' => $received->utc(),
            ]);
            if ($manualOut > 0) {
                $lot->movements()->firstOrCreate(['type' => 'out', 'reason' => 'Separação de amostras (demo)'], $movement + [
                    'weight' => $manualOut,
                    'created_at' => $received->addHours(3)->utc(),
                ]);
            }

            $company->inventoryAdjustments()->firstOrCreate([
                'inventory_session_id' => $inventory->id,
                'green_coffee_lot_id' => $lot->id,
            ], [
                'closed_bags' => $closedBags,
                'bag_weight' => 60,
                'remainder_weight' => $remainder,
                'system_weight' => $systemWeight,
                'physical_weight' => $physicalWeight,
                'difference_kg' => $difference,
                'new_address_row' => $location->address_row,
                'new_address_pos' => $location->address_pos,
                'reason' => $difference ? 'Diferença verificada na pesagem.' : null,
            ]);
            $lots[] = $lot;
        }

        return $lots;
    }

    private function seedLaboratory(
        MainCompany $company,
        User $developer,
        User $operator,
        array $samples,
        CarbonImmutable $today
    ): void {
        $protocol = CuppingProfile::firstOrCreate(['main_company_id' => $company->id, 'name' => 'Protocolo SCA (demo)'], [
            'description' => 'Ficha completa para avaliação de cafés de demonstração.',
        ]);
        $tags = [];
        foreach (['Chocolate', 'Caramelo', 'Frutado', 'Floral', 'Cítrico', 'Castanhas'] as $name) {
            $tags[] = $company->tags()->firstOrCreate(['name' => $name])->id;
        }

        for ($index = 0; $index < 12; $index++) {
            $finished = $index < 10;
            $date = $today->subDays(22 - $index * 2)->setTime(9, 0);
            $session = $company->cuppingSessions()->firstOrCreate([
                'title' => sprintf('Mesa de prova (demo) %02d', $index + 1),
            ], [
                'cupping_profile_id' => $protocol->id,
                'created_by' => $developer->id,
                'session_date' => $date->toDateString(),
                'status' => $finished ? 'finalizado' : 'aberto',
                'is_blind' => $index % 2 === 0,
                'items_count' => 3,
                'notes' => 'Avaliação de amostras da safra.',
                'started_at' => $finished ? $date->utc() : null,
                'finished_at' => $finished ? $date->addHour()->utc() : null,
                'created_at' => $date->utc(),
            ]);
            if ($session->wasRecentlyCreated) {
                $session->users()->attach([$developer->id, $operator->id], ['has_finished' => $finished]);
            }

            for ($position = 1; $position <= 3; $position++) {
                $sample = $samples[($index + $position - 1) % count($samples)];
                $item = $session->items()->firstOrCreate([
                    'main_company_id' => $company->id,
                    'position' => $position,
                ], ['sample_id' => $sample->id, 'nickname' => $sample->name]);

                if (!$finished) {
                    continue;
                }

                foreach ([$developer, $operator] as $graderIndex => $grader) {
                    $score = 7.5 + (($index + $position + $graderIndex) % 5) * 0.25;
                    $cup = $item->evaluations()->firstOrCreate([
                        'main_company_id' => $company->id,
                        'user_id' => $grader->id,
                    ], [
                        'uniformity' => 10,
                        'clean_cup' => 10,
                        'sweetness' => 10,
                        'fragrance_dry' => 3,
                        'fragrance_break' => 4,
                        'acidity_intensity' => 3,
                        'body_level' => 3,
                        'observations' => 'Xícara limpa e finalização equilibrada.',
                        'created_at' => $date->addMinutes(30)->utc(),
                    ] + array_fill_keys(CuppingProfile::SCORE_FIELDS, $score));
                    $cup->tags()->syncWithoutDetaching([
                        $tags[$index % count($tags)] => ['main_company_id' => $company->id],
                        $tags[($index + $position) % count($tags)] => ['main_company_id' => $company->id],
                    ]);
                }
            }
        }
    }

    private function seedRoasting(
        MainCompany $company,
        User $developer,
        User $operator,
        array $lots,
        CarbonImmutable $today
    ): void {
        $machines = [];
        foreach (['Torrador Piloto', 'Torrador Produção'] as $index => $name) {
            $machine = $company->machines()->firstOrCreate(['serial_number' => 'DEMO-TR-0' . ($index + 1)], [
                'name' => "{$name} (demo)",
                'brand' => 'Torra Modelo',
                'model' => $index === 0 ? 'Perfil 5' : 'Perfil 15',
                'year' => 2024,
                'max_capacity' => $index === 0 ? 5 : 15,
                'min_capacity' => $index === 0 ? 2 : 5,
                'cleaning_threshold' => 15,
                'current_roasts' => $index === 0 ? 6 : 4,
            ]);
            $machine->maintenances()->firstOrCreate([
                'main_company_id' => $company->id,
                'description' => 'Revisão preventiva e inspeção dos queimadores (demo).',
            ], [
                'maintenance_date' => $today->subDays(30)->toDateString(),
                'next_maintenance_date' => $today->addDays(60)->toDateString(),
                'provider' => 'Oficina de Torra (demo)',
            ]);
            $machine->cleaningLogs()->firstOrCreate(['main_company_id' => $company->id, 'notes' => 'Limpeza do ciclone (demo).'], [
                'user_id' => $operator->id,
                'cleaned_at' => $today->subDays(14)->setTime(8, 0)->utc(),
            ]);
            $machines[] = $machine;
        }

        foreach (self::ROAST_STATUSES as $index => $status) {
            $lot = $lots[$index];
            $machine = $machines[$index % 2];
            $weight = self::BATCH_WEIGHTS[$index % 2];
            $date = $today->subDays(max(1, 10 - $index * 2))->setTime(10, 0);
            $started = $status === 'roasting' ? CarbonImmutable::now('America/Sao_Paulo')->subMinutes(4) : $date;
            $demand = $company->roastDemands()->firstOrCreate([
                'reference' => sprintf('DEMO-TOR-%02d', $index + 1),
            ], [
                'user_id' => $developer->id,
                'mestre_user_id' => $operator->id,
                'green_coffee_lot_id' => $lot->id,
                'sensory_profile_id' => $lot->sensory_profile_id,
                'machine_id' => $machine->id,
                'total_weight_requested' => $weight * self::BATCHES_PER_DEMAND,
                'partial_weight' => $weight,
                'roast_level' => 'Torra ' . $lot->sensoryProfile->roast_intensity,
                'status' => $status,
                'position' => $index + 1,
                'notes' => 'Programação de torra para demonstração.',
                'created_at' => $date->utc(),
                'updated_at' => $status === 'finished' ? $date->addMinutes(32)->utc() : $date->utc(),
            ]);

            for ($batchNumber = 1; $batchNumber <= self::BATCHES_PER_DEMAND; $batchNumber++) {
                $batchStatus = $status === 'roasting' && $batchNumber === 2 ? 'pending' : $status;
                $batchStart = $started->addMinutes(($batchNumber - 1) * 20);
                $demand->batches()->firstOrCreate(['main_company_id' => $company->id, 'batch_number' => $batchNumber], [
                    'mestre_user_id' => $operator->id,
                    'status' => $batchStatus,
                    'weight_in' => $weight,
                    'weight_out' => $batchStatus === 'finished' ? round($weight * 0.85, 2) : null,
                    'started_at' => $batchStatus !== 'pending' ? $batchStart->utc() : null,
                    'finished_at' => $batchStatus === 'finished' ? $batchStart->addMinutes(12)->utc() : null,
                ]);
            }
            $lot->movements()->firstOrCreate([
                'type' => 'out',
                'reason' => "Torra {$demand->reference}",
            ], [
                'main_company_id' => $company->id,
                'location_id' => $lot->locations->first()->id,
                'user_id' => $developer->id,
                'weight' => $weight * self::BATCHES_PER_DEMAND,
                'created_at' => $date->utc(),
            ]);
        }
    }
}
