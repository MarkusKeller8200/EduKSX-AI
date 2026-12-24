<?php

namespace App\Models;

use App\Enums\ProtectionLevel;
use App\Models\Concerns\IsMainTable;
use App\Support\Demo;
use EduKSX\Core\Data\RecordsDataChanges;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Carbon;

/**
 * Betriebsort (AI-F-17).
 *
 * @property string $id
 * @property string $organization_id
 * @property string|null $created_by_id
 * @property int $lock_version
 * @property string $name
 * @property string $endpoint_kind
 * @property string|null $location
 * @property string $base_url
 * @property string $api_style
 * @property string|null $secret_reference
 * @property string|null $infrastructure
 * @property string|null $certifications
 * @property bool $subject_to_cloud_act
 * @property string $dpa_status
 * @property ProtectionLevel $max_protection_level
 * @property string $approval_status
 * @property Carbon|null $approved_on
 * @property string|null $approved_by_id
 * @property bool $is_active
 * @property string|null $provider_url
 * @property string|null $remarks
 * @property EndpointCheck|null $latestCheck
 */
class InferenceEndpoint extends Model
{
    use IsMainTable, RecordsDataChanges;

    protected $guarded = [];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return ['max_protection_level' => ProtectionLevel::class, 'subject_to_cloud_act' => 'boolean', 'is_active' => 'boolean', 'approved_on' => 'date'];
    }

    /** @return HasMany<ModelDeployment, $this> */
    public function deployments(): HasMany
    {
        return $this->hasMany(ModelDeployment::class);
    }

    /** @return HasOne<EndpointCheck, $this> */
    public function latestCheck(): HasOne
    {
        // latestOfMany() braucht max(id), das es für UUIDs nicht gibt
        return $this->hasOne(EndpointCheck::class)->whereIn('id', EndpointCheck::query()
            ->selectRaw('distinct on (inference_endpoint_id) id')->orderBy('inference_endpoint_id')->orderByDesc('checked_at'));
    }

    public function isInternal(): bool
    {
        return $this->endpoint_kind === 'internal';
    }

    /** Darf der Ort eine Anfrage dieser Stufe erhalten? Dieselbe Regel erzwingt die Datenbank zusätzlich mit CHECKs. */
    public function accepts(ProtectionLevel $level): bool
    {
        return $this->is_active && $this->approval_status === 'approved' && $this->endpoint_kind !== 'foreign'
            && ($this->api_style !== 'demo' || Demo::enabled())
            && ($this->isInternal() || $this->dpa_status === 'signed')
            && ($level !== ProtectionLevel::Sensitive || $this->isInternal())
            && $this->max_protection_level->allows($level);
    }

    /** Anzeige in Chat und Antworten: «Name, Standort». */
    public function label(): string
    {
        return $this->location ? $this->name.', '.$this->location : $this->name;
    }

    /** Ort für `ProcessingBadge` aus `@eduksx/ui`. */
    public static function place(?string $kind): string
    {
        return match ($kind) {
            'internal' => 'lokal',
            'foreign' => 'ausland',
            default => 'schweiz',
        };
    }
}
