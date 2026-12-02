<?php

namespace App\Support;

use App\Models\CuppingSession;
use Illuminate\Support\Collection;

class CuppingPdfProtocols
{
    public const DEFAULT = 'sca';

    public static function options(): array
    {
        return [self::DEFAULT => __('Protocolo SCA Completo')];
    }

    public static function targets(CuppingSession $session, Collection $evaluations): array
    {
        $eligible = $evaluations->filter(fn ($evaluation) => $evaluation->canExportSca($session->profile));
        $targets = [];
        foreach ($eligible->whereNotNull('user_id')->unique('user_id') as $evaluation) {
            if ($evaluation->user) {
                $targets['user_' . $evaluation->user_id] = $evaluation->user->name;
            }
        }

        $visitorEvaluations = $eligible->whereNull('user_id');
        if ($visitorEvaluations->isNotEmpty()) {
            $visitorIds = $visitorEvaluations->pluck('cupping_visitor_id')->filter();
            $legacyCpfs = $visitorEvaluations->whereNull('cupping_visitor_id')->pluck('visitor_cpf')->filter();
            foreach ($session->visitors as $visitor) {
                if ($visitorIds->contains($visitor->id) || $legacyCpfs->contains($visitor->cpf)) {
                    $targets['visitor_' . $visitor->id] = $visitor->name;
                }
            }
        }

        return $targets;
    }
}
