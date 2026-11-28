<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Filesystem\FilesystemAdapter;
use Illuminate\Support\Facades\Storage;
use App\Traits\BelongsToCompany;

class LotAttachment extends Model
{
    use HasFactory, BelongsToCompany;

    public const DIRECTORY = 'green-coffee-attachments';

    protected $fillable = ['main_company_id', 'green_coffee_lot_id', 'file_path', 'file_name'];

    public function disk(): FilesystemAdapter
    {
        // Os anexos anteriores eram gravados em storage/app/public/attachments.
        return Storage::disk(str_starts_with($this->file_path, self::DIRECTORY . '/') ? 'local' : 'public');
    }

    public function previewMimeType(): ?string
    {
        $mimeType = $this->disk()->mimeType($this->file_path);

        return in_array($mimeType, ['image/jpeg', 'image/png', 'image/gif', 'image/webp', 'image/bmp', 'image/avif'], true)
            ? $mimeType
            : null;
    }

    /**
     * Relacionamento: Pertence a uma empresa principal (Multi-empresa).
     */
    public function mainCompany(): BelongsTo
    {
        return $this->belongsTo(MainCompany::class, 'main_company_id');
    }

    /**
     * Relacionamento inverso: Um anexo pertence a um Lote de Café Verde.
     */
    public function greenCoffeeLot(): BelongsTo
    {
        return $this->belongsTo(GreenCoffeeLot::class);
    }
}
