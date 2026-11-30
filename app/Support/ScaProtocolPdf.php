<?php

namespace App\Support;

use App\Models\Cup;
use App\Models\CuppingProfile;
use App\Models\CuppingSession;
use Illuminate\Support\Collection;
use setasign\Fpdi\Tfpdf\Fpdi;

class ScaProtocolPdf
{
    private const MARGIN = 18;
    private const GAP = 5;
    private const INITIAL_TOP = 24;
    private const ADDITIONAL_TOP = 16;
    private const ADDITIONAL_PER_PAGE = 4;

    // Coordinates in points from the top left of resources/pdf/sca/adicional.pdf.
    private const SCORES = [
        'fragrance_aroma' => ['box' => [503, 24, 70, 48], 'scale' => [278, 74.8]],
        'flavor' => ['box' => [810, 24, 71, 49], 'scale' => [587, 76.8]],
        'aftertaste' => ['box' => [810, 167, 71, 42], 'scale' => [587, 213.8]],
        'acidity' => ['box' => [1119, 24, 71, 49], 'scale' => [895, 76.8]],
        'body' => ['box' => [1428, 24, 71, 49], 'scale' => [1202, 72.8]],
        'balance' => ['box' => [1736, 167, 71, 45], 'scale' => [1515, 214.8]],
        'overall' => ['box' => [2349, 24, 71, 49], 'scale' => [2125, 73.8]],
        'uniformity' => ['box' => [1736, 24, 71, 49], 'cups' => [1531, 111.5]],
        'clean_cup' => ['box' => [2044, 24, 71, 49], 'cups' => [1846, 111.5]],
        'sweetness' => ['box' => [2044, 167, 71, 45], 'cups' => [1846, 250.5]],
    ];

    private const INTENSITY_X = [
        'fragrance_dry' => 318,
        'fragrance_break' => 530,
        'acidity_intensity' => 937,
        'body_level' => 1243,
    ];

    private Fpdi $pdf;
    private float $scale;
    private float $left;
    private float $top;
    private int $sampleX;
    private int $sampleY;
    private array $continuations;

    /** @param Collection<int, Cup> $evaluations */
    public function render(CuppingSession $session, string $evaluatorName, Collection $evaluations): string
    {
        $this->pdf = new Fpdi('L', 'pt', 'A4');
        $this->pdf->SetMargins(self::MARGIN, self::MARGIN);
        $this->pdf->SetAutoPageBreak(false);
        $this->pdf->SetTitle(__('Ficha SCA - Mesa :number', ['number' => $session->id]), true);
        $this->pdf->AddFont('DejaVu', '', 'DejaVuSansCondensed.ttf', true);
        $this->pdf->AddFont('DejaVu', 'B', 'DejaVuSansCondensed-Bold.ttf', true);
        $this->pdf->SetDrawColor(20, 77, 136);
        $this->pdf->SetTextColor(20, 64, 111);
        $this->pdf->SetLineWidth(1.55);
        $this->continuations = [];

        $initial = $this->importTrimmedPage('inicial.pdf', self::INITIAL_TOP, 884);
        $additional = $this->importTrimmedPage('adicional.pdf', self::ADDITIONAL_TOP, 472);
        $pageWidth = $this->pdf->GetPageWidth();
        $pageHeight = $this->pdf->GetPageHeight();
        $size = $this->pdf->getTemplateSize($additional);
        $this->scale = min(
            ($pageWidth - 2 * self::MARGIN) / $size['width'],
            ($pageHeight - 2 * self::MARGIN - (self::ADDITIONAL_PER_PAGE - 1) * self::GAP)
                / (self::ADDITIONAL_PER_PAGE * $size['height'])
        );
        $width = $size['width'] * $this->scale;
        $this->left = ($pageWidth - $width) / 2;
        $additionalHeight = $size['height'] * $this->scale;
        $pageBottom = $pageHeight - self::MARGIN;
        $byItem = $evaluations->keyBy('cupping_item_id');

        $this->pdf->AddPage();
        $nextTop = self::MARGIN;
        $first = true;
        foreach ($session->items as $item) {
            if (!$first && $nextTop + $additionalHeight > $pageBottom + 0.01) {
                $this->pdf->AddPage();
                $nextTop = self::MARGIN;
            }

            $background = $first ? $initial : $additional;
            $size = $this->pdf->useTemplate($background, $this->left, $nextTop, $width);
            $this->top = $nextTop - ($first ? self::INITIAL_TOP : self::ADDITIONAL_TOP) * $this->scale;
            // The same sample block was placed 1 pt left and 412 pt down in the first template.
            $this->sampleX = $first ? -1 : 0;
            $this->sampleY = $first ? 412 : 0;
            if ($first) {
                $this->drawHeader($session, $evaluatorName, $evaluations, $byItem->count() < $session->items->count());
            }
            $this->drawSample($item->position, $byItem->get($item->id));
            $nextTop += $size['height'] + self::GAP;
            $first = false;
        }

        $this->drawContinuations();

        return $this->pdf->Output('S');
    }

    private function importTrimmedPage(string $filename, int $top, int $bottom): int
    {
        $this->pdf->setSourceFile(resource_path('pdf/sca/' . $filename));
        $page = $this->pdf->importPage(1);
        $size = $this->pdf->getTemplateSize($page);
        $template = $this->pdf->beginTemplate($size['width'], $bottom - $top);
        $this->pdf->useImportedPage($page, 0, -$top);
        $this->pdf->endTemplate();

        return $template;
    }

    private function drawHeader(CuppingSession $session, string $evaluatorName, Collection $evaluations, bool $missingSamples): void
    {
        $labelSize = 36 * $this->scale;
        $this->writeNarrative($evaluatorName, [929, 157, 802, 64], __('Avaliador'), $labelSize);
        $this->writeNarrative($session->title, [929, 236, 802, 64], __('Mesa'), $labelSize);
        $date = $session->started_at ? OperationalTime::local($session->started_at) : $session->session_date;
        $this->writeText($date->format(__('d/m/Y')), [2362, 12, 193, 48], $labelSize);

        if ($evaluations->contains(fn (Cup $cup) => $cup->captured_sca_fields === null)) {
            $this->writeText(__('Avaliações antigas podem conter valores padrão registrados pelo sistema.'), [26, 393, 2525, 30], 7.7, 'L');
        } elseif ($missingSamples || $evaluations->contains(fn (Cup $cup) =>
            count($cup->captured_sca_fields) < count(self::SCORES) + count(self::INTENSITY_X) + 3
        )) {
            $this->writeText(__('Os campos sem registro ficam em branco.'), [26, 393, 2525, 30], 7.7, 'L');
        }
    }

    private function drawSample(int $position, ?Cup $cup): void
    {
        $this->writeText((string) $position, $this->sampleBox([30, 120, 130, 104]), 15, 'C', 'B');
        if ($cup === null || $cup->is_invalid) {
            $message = $cup ? __('Avaliação invalidada') : __('Sem avaliação');
            if ($cup?->invalid_reason) {
                $message .= ' - ' . $cup->invalid_reason;
            }
            $this->writeNarrative($message, $this->sampleBox([377, 378, 1580, 74]), $this->sampleLabel($position, __('Observações')));
            return;
        }

        foreach (self::SCORES as $field => $layout) {
            $value = $this->value($cup, $field);
            if ($value === null) {
                continue;
            }
            $this->writeNumber($value, $layout['box']);

            if (isset($layout['scale']) && $value >= 6 && $value <= 10) {
                [$scaleX, $scaleY] = $layout['scale'];
                $x = $scaleX + 5 + 274 * ($value - 6) / 4;
                $this->line($x + 3, $scaleY + 2, $x - 3, $scaleY + 53);
            }
            if (isset($layout['cups']) && $value >= 0 && $value <= 10 && fmod($value, 2.0) === 0.0) {
                [$firstX, $y] = $layout['cups'];
                for ($i = 0; $i < $value / 2; $i++) {
                    $this->checkmark($firstX + 61.6 * $i, $y);
                }
            }
        }

        foreach (self::INTENSITY_X as $field => $x) {
            $value = $this->value($cup, $field);
            if ($value >= 1 && $value <= 10) {
                // Historical records use levels 1 to 5. The web tasting uses the 6 to 10 range.
                $level = $value <= 5 ? ($value - 1) / 4 : max(0, ($value - 6) / 4);
                $y = 279 - 96 * $level;
                $this->line($x - 21, $y - 2.5, $x + 21, $y + 2.5);
            }
        }

        $observations = (string) $cup->observations;
        $roast = $this->value($cup, 'roast_level');
        if ($roast !== null && $roast >= 0 && $roast <= 3) {
            $this->checkmark(241, 146 + 39 * $roast);
        } elseif ($roast !== null) {
            $observations = trim(__('Nível de torra registrado: :level.', ['level' => $roast]) . "\n" . $observations);
        }
        $this->drawTotals($cup);

        $this->writeNarrative($cup->tags->pluck('name')->implode(', '), $this->sampleBox([377, 304, 1580, 70]), $this->sampleLabel($position, __('Notas sensoriais')));
        $this->writeNarrative($observations, $this->sampleBox([377, 378, 1580, 74]), $this->sampleLabel($position, __('Observações')));
    }

    private function drawTotals(Cup $cup): void
    {
        $defectCups = $this->value($cup, 'defect_cups');
        $intensity = $this->value($cup, 'defect_intensity');
        if ($defectCups !== null) {
            $this->writeNumber($defectCups, [2230, 232, 56, 50]);
        }
        if ($intensity !== null && $defectCups !== 0.0) {
            $this->writeNumber($intensity === 0.0 ? 0 : -$intensity, [2342, 232, 56, 50]);
        }
        $defectsKnown = $defectCups === 0.0 || ($defectCups !== null && $intensity !== null);
        if ($defectsKnown && $cup->defects !== null) {
            $this->writeNumber(-$cup->defects, [2460, 221, 81, 61]);
        }

        $scores = [];
        foreach (CuppingProfile::SCORE_FIELDS as $field) {
            $value = $this->value($cup, $field);
            if ($value === null) {
                return;
            }
            $scores[] = $value;
        }
        $this->writeNumber(array_sum($scores), [2481, 26, 71, 49]);
        if ($defectsKnown && $cup->final_score !== null) {
            $this->writeText(LocalizedNumber::format($cup->final_score, 2), $this->sampleBox([2329, 305, 219, 147]), 18, 'C', 'B');
        }
    }

    private function value(Cup $cup, string $field): ?float
    {
        if ($cup->captured_sca_fields !== null && !in_array($field, $cup->captured_sca_fields, true)) {
            return null;
        }

        return $cup->$field === null ? null : (float) $cup->$field;
    }

    private function writeNumber(float $value, array $box): void
    {
        $this->writeText(LocalizedNumber::format($value, floor($value) === $value ? 0 : 2), $this->sampleBox($box), 9.4);
    }

    private function sampleLabel(int $position, string $label): string
    {
        return __('Amostra :number', ['number' => $position]) . ' - ' . $label;
    }

    private function sampleBox(array $box): array
    {
        [$x, $y, $width, $height] = $box;

        return [$x + $this->sampleX, $y + $this->sampleY, $width, $height];
    }

    private function writeText(string $text, array $box, float $size, string $alignment = 'C', string $style = ''): void
    {
        [$x, $y, $width, $height] = $box;
        $this->pdf->SetFont('DejaVu', $style, $size);
        $availableWidth = $width * $this->scale - ($alignment === 'C' ? 2 : 6);
        $textWidth = $this->pdf->GetStringWidth($text);
        if ($textWidth > $availableWidth) {
            $this->pdf->SetFont('DejaVu', $style, $size * $availableWidth / $textWidth);
        }
        $this->pdf->SetXY($this->left + $x * $this->scale, $this->top + $y * $this->scale);
        $this->pdf->Cell($width * $this->scale, $height * $this->scale, $text, 0, 0, $alignment);
    }

    private function writeNarrative(string $text, array $box, string $label, float $size = 10.2): void
    {
        $text = trim($text);
        if ($text === '') {
            return;
        }

        [$x, $y, $width, $height] = $box;
        $availableWidth = $width * $this->scale - 6;
        $this->pdf->SetFont('DejaVu', '', $size);
        $lines = $this->wrapText($text, $availableWidth);
        if (count($lines) > 1) {
            $size = min($size, $height * $this->scale / 2.24);
            $this->pdf->SetFont('DejaVu', '', $size);
            $lines = $this->wrapText($text, $availableWidth);
        }
        if (count($lines) > 2) {
            $lines = [$lines[0], __('Texto completo no complemento.')];
            $this->continuations[] = [$label, $text];
        }

        $lineHeight = 1.12 * $size / $this->scale;
        $lineTop = $y + ($height - $lineHeight * count($lines)) / 2;
        foreach ($lines as $line) {
            $this->writeText($line, [$x, $lineTop, $width, $lineHeight], $size, 'L');
            $lineTop += $lineHeight;
        }
    }

    /** Wrap using the actual PDF font metrics, including unusually long descriptor words. */
    private function wrapText(string $text, float $width): array
    {
        $lines = [];
        foreach (preg_split('/\R/u', $text) as $paragraph) {
            $line = '';
            foreach (preg_split('/\h+/u', trim($paragraph), -1, PREG_SPLIT_NO_EMPTY) as $word) {
                $candidate = $line === '' ? $word : $line . ' ' . $word;
                if ($this->pdf->GetStringWidth($candidate) <= $width) {
                    $line = $candidate;
                    continue;
                }
                if ($line !== '') {
                    $lines[] = $line;
                    $line = '';
                }
                foreach (preg_split('//u', $word, -1, PREG_SPLIT_NO_EMPTY) as $character) {
                    if ($this->pdf->GetStringWidth($line . $character) > $width && $line !== '') {
                        $lines[] = $line;
                        $line = '';
                    }
                    $line .= $character;
                }
            }
            $lines[] = $line;
        }

        return $lines;
    }

    private function drawContinuations(): void
    {
        if (!$this->continuations) {
            return;
        }

        $this->pdf->SetAutoPageBreak(true, self::MARGIN);
        $this->pdf->AddPage();
        $this->pdf->SetFont('DejaVu', 'B', 15);
        $this->pdf->Cell(0, 24, __('Complemento da ficha SCA'), 0, 1);
        foreach ($this->continuations as [$label, $text]) {
            if ($this->pdf->GetY() + 45 > $this->pdf->GetPageHeight() - self::MARGIN) {
                $this->pdf->AddPage();
            }
            $this->pdf->Ln(6);
            $this->pdf->SetFont('DejaVu', 'B', 10);
            $this->pdf->Cell(0, 15, $label, 0, 1);
            $this->pdf->SetFont('DejaVu', '', 9.5);
            $this->pdf->MultiCell(0, 13, $text);
        }
    }

    private function checkmark(float $x, float $y): void
    {
        $this->line($x - 10, $y, $x - 3, $y + 8);
        $this->line($x - 3, $y + 8, $x + 12, $y - 9);
    }

    private function line(float $x1, float $y1, float $x2, float $y2): void
    {
        $this->pdf->Line(
            $this->left + ($x1 + $this->sampleX) * $this->scale,
            $this->top + ($y1 + $this->sampleY) * $this->scale,
            $this->left + ($x2 + $this->sampleX) * $this->scale,
            $this->top + ($y2 + $this->sampleY) * $this->scale
        );
    }
}
