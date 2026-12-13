<?php

namespace App\Models;

use App\Models\Concerns\Trackable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Rendu extends Model
{
    use Trackable;

    protected $primaryKey = 'CodeRendu';

    protected $fillable = [
        'FichierRendu',
        'MatEtud',
        'CodeEval',
    ];

    public function etudiant(): BelongsTo
    {
        return $this->belongsTo(Etudiant::class, 'MatEtud', 'MatEtud');
    }

    public function evaluation(): BelongsTo
    {
        return $this->belongsTo(Evaluation::class, 'CodeEval', 'CodeEval');
    }

    public function correction(): HasOne
    {
        return $this->hasOne(Correction::class, 'CodeRendu', 'CodeRendu');
    }
}
