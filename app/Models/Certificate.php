<?php

namespace App\Models;

use App\Models\Concerns\ResolvesLocalMediaUrl;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Certificate extends Model
{
    use ResolvesLocalMediaUrl;

    use HasFactory;

    protected $fillable = [
        'title',
        'issuer',
        'date',
        'image',
        'pdf_file',
        'credential_url',
    ];

    public function getImageAttribute(?string $value): ?string
    {
        return $this->resolveMediaUrl($value);
    }

    public function getCredentialUrlAttribute(?string $value): ?string
    {
        return $this->webUrlOrNull($value);
    }
}
