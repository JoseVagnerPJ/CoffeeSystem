<?php

namespace App\Support;

use App\Models\Sample;

class CuppingLotSample
{
    public static function resolve(array $lot, int $companyId): array
    {
        $inventory = Sample::where('main_company_id', $companyId);
        $name = trim($lot['sample_name'] ?? '');
        $sample = null;
        if (!empty($lot['sample_id'])) {
            $sample = $inventory->findOrFail($lot['sample_id']);
        } elseif (mb_strlen($name) >= 2) {
            $matches = $inventory->where(fn ($samples) => $samples->where('name', $name)
                ->orWhereRaw('LOWER(name) = ?', [mb_strtolower($name)]))->limit(2)->get();
            if ($matches->count() === 1) {
                $sample = $matches->first();
            }
        }

        $lot['sample_id'] = $sample?->id;
        $lot['is_avulso'] = $sample === null;
        if ($sample) {
            $lot = array_replace($lot, $sample->only([
                'variety', 'drying_process', 'fermentation', 'humidity', 'screen', 'altitude', 'crop',
                'origin_id', 'origin_type',
            ]));
        }
        $nickname = trim($lot['nickname'] ?? '');
        $lot['nickname'] = $nickname !== '' ? $nickname : ($sample?->name ?? __('Lote :number', ['number' => $lot['position']]));
        return $lot;
    }
}
