<?php

namespace App\Models;

use App\Authorization\ModuleRegistry;
use App\Enums\RoleType;
use App\Models\Concerns\BelongsToCompany;
use Database\Factories\RoleFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * Vloga znotraj enega podjetja.
 *
 * @property int $id
 * @property int $company_id
 * @property string $name
 * @property RoleType $type
 * @property string|null $description
 * @property int $sort_order
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
#[Fillable(['company_id', 'name', 'type', 'description', 'sort_order'])]
class Role extends Model
{
    use BelongsToCompany;

    /** @use HasFactory<RoleFactory> */
    use HasFactory;

    protected function casts(): array
    {
        return [
            'type' => RoleType::class,
        ];
    }

    public function isOwner(): bool
    {
        return $this->type === RoleType::Owner;
    }

    /**
     * Shranjene pravice vloge (za lastnika prazno – njegove pravice se izračunajo).
     *
     * @return list<string>
     */
    public function storedPermissions(): array
    {
        /** @var list<string> */
        return DB::table('role_permission')
            ->where('role_id', $this->id)
            ->orderBy('permission')
            ->pluck('permission')
            ->all();
    }

    /**
     * Zamenja pravice vloge. Pravice, ki jih ni v registru, se zavrnejo.
     *
     * @param  list<string>  $permissions
     */
    public function syncPermissions(array $permissions): void
    {
        $permissions = array_values(array_unique($permissions));

        foreach ($permissions as $permission) {
            if (! ModuleRegistry::exists($permission)) {
                throw new \InvalidArgumentException("Neznana pravica: {$permission}");
            }
        }

        DB::transaction(function () use ($permissions) {
            DB::table('role_permission')->where('role_id', $this->id)->delete();
            DB::table('role_permission')->insert(
                array_map(fn (string $permission) => ['role_id' => $this->id, 'permission' => $permission], $permissions),
            );
        });
    }
}
