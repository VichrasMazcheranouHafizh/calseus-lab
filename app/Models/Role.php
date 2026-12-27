<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Role extends Model
{
    public const OWNER = 'owner';

    public const OPERATOR = 'operator';

    public const MARKETING = 'marketing';

    public const FINANCE = 'finance';

    public const CUSTOMER = 'customer';

    protected $fillable = ['slug', 'name', 'description'];

    public function users(): HasMany
    {
        return $this->hasMany(User::class);
    }

    public static function labels(): array
    {
        return [
            self::OWNER => 'Owner / Administrator',
            self::OPERATOR => 'Operator / Service Manager',
            self::MARKETING => 'Marketing',
            self::FINANCE => 'Finance / Administration',
            self::CUSTOMER => 'Pelanggan',
        ];
    }
}
