<?php

use Carbon\CarbonImmutable;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

class NormalizeLegacyOperationalTimestamps extends Migration
{
    private const OLD_ZONE = 'America/Sao_Paulo';

    public function up(): void
    {
        // A sessão de banco permanece igual. A correção atua sobre os horários que o Laravel lia como UTC.
        DB::transaction(function () {
            $this->convert(DB::table('roasting_batches'), ['started_at', 'finished_at']);
            $this->convert(DB::table('machine_cleaning_logs'), ['cleaned_at']);

            DB::table('cupping_sessions')->chunkById(250, function ($sessions) {
                foreach ($sessions as $session) {
                    $changes = [];
                    $demo = str_starts_with($session->title, 'Mesa de prova (demo) ');
                    foreach (['started_at' => 'created_at', 'finished_at' => 'updated_at'] as $event => $reference) {
                        if (!$session->$event) {
                            continue;
                        }

                        $utc = $this->utc($session->$event);
                        $expected = $session->$reference;
                        // As mesas web já gravavam em UTC. Só converte a API quando o evento
                        // convertido coincide com o timestamp automático daquela gravação.
                        if ($demo || ($expected && abs($utc->diffInSeconds(CarbonImmutable::parse($expected, 'UTC'), false)) <= 30
                            && $utc->format('Y-m-d H:i:s') !== $session->$event)) {
                            $changes[$event] = $utc;
                        }
                    }

                    if ($demo && $session->created_at) {
                        $changes['created_at'] = $this->utc($session->created_at);
                    }
                    if ($changes) {
                        DB::table('cupping_sessions')->where('id', $session->id)->update($changes);
                    }
                }
            });

            $this->convert(DB::table('green_coffee_lots')->where('reference', 'like', 'DEMO-CV-%'), ['created_at']);
            $this->convert(DB::table('stock_movements')->where(function ($query) {
                $query->whereIn('reason', ['Recebimento (demo)', 'Separação de amostras (demo)'])
                    ->orWhere('reason', 'like', 'Torra DEMO-TOR-%');
            }), ['created_at']);
            $this->convert(DB::table('roast_demands')->where('reference', 'like', 'DEMO-TOR-%')
                ->whereRaw('updated_at = created_at'), ['updated_at']);
            $this->convert(DB::table('roast_demands')->where('reference', 'like', 'DEMO-TOR-%'), ['created_at']);
        });
    }

    private function convert($query, array $columns): void
    {
        $query->select('id', ...$columns)->chunkById(250, function ($rows) use ($query, $columns) {
            foreach ($rows as $row) {
                $changes = [];
                foreach ($columns as $column) {
                    if ($row->$column) {
                        $changes[$column] = $this->utc($row->$column);
                    }
                }
                if ($changes) {
                    DB::table($query->from)->where('id', $row->id)->update($changes);
                }
            }
        });
    }

    private function utc(string $value): CarbonImmutable
    {
        return CarbonImmutable::parse($value, self::OLD_ZONE)->utc();
    }

    public function down(): void
    {
        // A origem de um horário normalizado não pode ser deduzida com segurança.
    }
}
