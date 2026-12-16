<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * Whether Printlet's fulfillment cost is paid from the wallet automatically. Card-paid (prepaid) and
 * cash-on-delivery orders are controlled separately, and both default to manual.
 */
class FulfillmentSetting extends Model
{
    protected $fillable = ['auto_commit_prepaid', 'auto_commit_cod'];

    protected function casts(): array
    {
        return ['auto_commit_prepaid' => 'boolean', 'auto_commit_cod' => 'boolean'];
    }

    public static function current(): self
    {
        return static::firstOrCreate([], ['auto_commit_prepaid' => false, 'auto_commit_cod' => false]);
    }

    public function autoCommitsFor(Order $order): bool
    {
        return $order->payment_method === 'cod' ? $this->auto_commit_cod : $this->auto_commit_prepaid;
    }
}
