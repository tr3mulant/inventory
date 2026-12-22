<?php

namespace Stevebauman\Inventory\Traits;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\Lang;
use Stevebauman\Inventory\Exceptions\InvalidMovementException;
use Stevebauman\Inventory\Exceptions\InvalidQuantityException;
use Stevebauman\Inventory\Exceptions\NotEnoughStockException;
use Stevebauman\Inventory\InventoryServiceProvider;
use Stevebauman\Inventory\Models\InventoryStockMovement;

/**
 * Trait InventoryStockTrait.
 */
trait InventoryStockTrait
{
    /*
     * Helpers for starting database transactions
     */
    use DatabaseTransactionTrait;

    /*
     * Used for easily grabbing a specified location
     */
    use LocationTrait;

    /*
     * Set's the models constructor method to automatically assign the
     * created_by's attribute to the current logged in user
     */
    use UserIdentificationTrait;

    /*
     * Verification helper functions
     */
    use VerifyTrait;

    /**
     * Stores the quantity before an update.
     *
     * @var int|float|numeric-string
     */
    private $beforeQuantity = 0;

    /**
     * Stores the reason for updating / creating a stock.
     *
     * @var string
     */
    public $reason = '';

    /**
     * Stores the cost for updating a stock.
     *
     * @var int|float|numeric-string
     */
    public $cost = 0;

    /**
     * The hasOne location relationship.
     *
     * @return HasOne
     */
    abstract public function location();

    /**
     * The belongsTo item relationship.
     *
     * @return BelongsTo
     */
    abstract public function item();

    /**
     * The hasMany movements relationship.
     *
     * @return HasMany
     */
    abstract public function movements();

    /**
     * The hasMany transactions relationship.
     *
     * @return HasMany
     */
    abstract public function transactions();

    /**
     * Overrides the models boot function to set the user ID automatically
     * to every new record.
     *
     * @return void
     */
    public static function bootInventoryStockTrait()
    {
        static::creating(function (self $model) {
            $model->created_by = $model->getCurrentUserId();

            /*
             * Check if a reason has been set, if not
             * let's retrieve the default first entry reason
             */
            if (! $model->reason) {
                $model->reason = Lang::get('inventory::reasons.first_record');
            }
        });

        static::created(function (self $model) {
            $model->postCreate();
        });

        static::updating(function (self $model) {
            /*
             * Retrieve the original quantity before it was updated,
             * so we can create generate an update with it
             */
            $original = $model->getOriginal('quantity');

            $model->beforeQuantity = is_numeric($original) ? $original : 0;

            /*
             * Check if a reason has been set, if not let's retrieve the default change reason
             */
            if (! $model->reason) {
                $model->reason = Lang::get('inventory::reasons.change');
            }
        });

        static::updated(function (self $model) {
            $model->postUpdate();
        });
    }

    /**
     * Generates a stock movement on the creation of a stock.
     *
     * @return void
     */
    public function postCreate()
    {
        /*
         * Only create a first record movement if one isn't created already
         */
        if (! $this->getLastMovement()) {
            /*
             * Generate the movement
             */
            $this->quantity = is_null($this->quantity) ? 0 : $this->quantity;

            $this->generateStockMovement(0, $this->quantity, $this->reason, $this->cost);
        }
    }

    /**
     * Generates a stock movement after a stock is updated.
     *
     * @return void
     */
    public function postUpdate()
    {
        $this->generateStockMovement($this->beforeQuantity, $this->quantity ?? 0, $this->reason, $this->cost);
    }

    /**
     * Performs a quantity update. Automatically determining
     * depending on the quantity entered if stock is being taken
     * or added.
     *
     * @param  int|float|numeric-string  $quantity
     * @param  string  $reason
     * @param  int|float|numeric-string  $cost
     * @return $this|false
     *
     * @throws InvalidQuantityException
     */
    public function updateQuantity($quantity, $reason = '', $cost = 0)
    {
        $this->isValidQuantity($quantity);

        return $this->changeQuantity(fn () => [
            $quantity,
            $quantity > $this->quantity ? 'inventory.stock.added' : 'inventory.stock.taken',
        ], $reason, $cost);
    }

    /**
     * Removes the specified quantity from the current stock.
     *
     * @param  int|float|numeric-string  $quantity
     * @param  string  $reason
     * @param  int|float|numeric-string  $cost
     * @return $this|false
     */
    public function remove($quantity, $reason = '', $cost = 0)
    {
        return $this->take($quantity, $reason, $cost);
    }

    /**
     * Processes a 'take' operation on the current stock.
     *
     * @param  int|float|numeric-string  $quantity
     * @param  string  $reason
     * @param  int|float|numeric-string  $cost
     * @return $this|false
     *
     * @throws InvalidQuantityException
     * @throws NotEnoughStockException
     */
    public function take($quantity, $reason = '', $cost = 0)
    {
        $this->isValidQuantity($quantity);

        return $this->changeQuantity(function () use ($quantity) {
            $this->hasEnoughStock($quantity);

            return [$this->quantity - $quantity, 'inventory.stock.taken'];
        }, $reason, $cost);
    }

    /**
     * Alias for put function.
     *
     * @param  int|float|numeric-string  $quantity
     * @param  string  $reason
     * @param  int|float|numeric-string  $cost
     * @return $this|false
     */
    public function add($quantity, $reason = '', $cost = 0)
    {
        return $this->put($quantity, $reason, $cost);
    }

    /**
     * Processes a 'put' operation on the current stock.
     *
     * @param  int|float|numeric-string  $quantity
     * @param  string  $reason
     * @param  int|float|numeric-string  $cost
     * @return $this|false
     *
     * @throws InvalidQuantityException
     */
    public function put($quantity, $reason = '', $cost = 0)
    {
        $this->isValidQuantity($quantity);

        return $this->changeQuantity(fn () => [$quantity + $this->quantity, 'inventory.stock.added'], $reason, $cost);
    }

    /**
     * Moves a stock to the specified location.
     *
     * @param  Model|int|string  $location
     * @return $this|false
     */
    public function moveTo($location)
    {
        $location = $this->getLocation($location);

        return $this->processMoveOperation($location);
    }

    /**
     * Rolls back the last movement, or the movement specified. If recursive is set to true,
     * it will rollback all movements leading up to the movement specified in one database
     * transaction, and return the stock once per movement rolled back, newest first. If any
     * of them fails, nothing is rolled back and it returns false.
     *
     * @param  InventoryStockMovement|int|string|null  $movement
     * @param  bool  $recursive
     * @return ($recursive is true ? list<$this>|false : $this|false)
     */
    public function rollback($movement = null, $recursive = false)
    {
        if ($movement) {
            return $this->rollbackMovement($movement, $recursive);
        } else {
            $movement = $this->getLastMovement();

            if ($movement) {
                return $this->processRollbackOperation($movement, $recursive);
            }
        }

        return false;
    }

    /**
     * Rolls back a specific movement. If recursive is set to true, it also rolls back every
     * later movement in one database transaction, and returns the stock once per movement
     * rolled back, newest first. If any of them fails, nothing is rolled back and it
     * returns false.
     *
     * @param  InventoryStockMovement|int|string  $movement
     * @param  bool  $recursive
     * @return ($recursive is true ? list<$this>|false : $this|false)
     *
     * @throws InvalidMovementException
     */
    public function rollbackMovement($movement, $recursive = false)
    {
        $movement = $this->getMovement($movement);

        return $this->processRollbackOperation($movement, $recursive);
    }

    /**
     * Returns true if there is enough stock for the specified quantity being taken.
     * Throws NotEnoughStockException otherwise.
     *
     * @param  int|float|numeric-string  $quantity
     * @return bool
     *
     * @throws NotEnoughStockException
     */
    public function hasEnoughStock($quantity = 0)
    {
        /*
         * Using double equals for validation of complete value only, not variable type. For example:
         * '20' (string) equals 20 (int)
         */
        if ($this->quantity == $quantity || $this->quantity > $quantity) {
            return true;
        }

        $message = Lang::get('inventory::exceptions.NotEnoughStockException', [
            'quantity' => $quantity,
            'available' => $this->quantity,
        ]);

        throw new NotEnoughStockException($message);
    }

    /**
     * Returns the last movement on the current stock record.
     *
     * @return InventoryStockMovement|false
     */
    public function getLastMovement()
    {
        $movement = $this->movements()->orderBy('id', 'desc')->first();

        if ($movement) {
            return $movement;
        }

        return false;
    }

    /**
     * Returns a movement depending on the specified argument. If an object is supplied, it is checked if it
     * is an instance of an eloquent model. If a numeric value is entered, it is retrieved by it's ID.
     *
     * @param  InventoryStockMovement|int|string  $movement
     * @return InventoryStockMovement
     *
     * @throws InvalidMovementException
     */
    public function getMovement($movement)
    {
        $model = is_numeric($movement) ? $this->getMovementById($movement) : $movement;

        if ($this->isModel($model)) {
            return $model;
        }

        $message = Lang::get('inventory::exceptions.InvalidMovementException', [
            'movement' => $movement,
        ]);

        throw new InvalidMovementException($message);
    }

    /**
     * Creates and returns a new un-saved stock transaction
     * instance with the current stock ID attached.
     *
     * @param  string  $name
     * @return Model
     */
    public function newTransaction($name = '')
    {
        $transaction = $this->transactions()->getRelated();

        /*
         * Set the transaction attributes so they don't
         * need to be set manually
         */
        $transaction->setAttribute('stock_id', $this->getKey());
        $transaction->name = $name;

        return $transaction;
    }

    /**
     * Retrieves a movement by the specified ID.
     *
     * @param  int|float|string  $id  anything is_numeric() accepts
     * @return InventoryStockMovement|null
     */
    private function getMovementById($id)
    {
        return $this->movements()->find($id);
    }

    /**
     * Locks the stored row and reloads its quantity, then saves the quantity
     * that $change computes from it. $change returns the new quantity and the
     * event to fire after commit.
     *
     * @param  callable(): array{int|float|numeric-string, string}  $change
     * @param  string  $reason
     * @param  int|float|numeric-string  $cost
     * @return $this|false
     *
     * @throws NotEnoughStockException
     */
    private function changeQuantity(callable $change, $reason, $cost)
    {
        $event = '';
        $notEnough = null;

        $saved = $this->dbTransaction(function () use ($change, $reason, $cost, &$event, &$notEnough) {
            $this->lockQuantity();

            try {
                [$quantity, $event] = $change();
            } catch (NotEnoughStockException $e) {
                $notEnough = $e;

                return false;
            }

            /*
             * If the updated total and the beginning total are the same, we'll check if
             * duplicate movements are allowed. We'll return the current record if
             * they aren't.
             */
            if ($quantity == $this->quantity && ! $this->allowDuplicateMovementsEnabled()) {
                $event = '';

                return true;
            }

            $this->quantity = $quantity;

            /**
             * TODO: This mofo set the reason on an InventoryStock where
             * it has no business being.
             */
            $this->setReason($reason);

            $this->setCost($cost);

            return $this->save();
        });

        if ($notEnough) {
            throw $notEnough;
        }

        if (! $saved) {
            return false;
        }

        if ($event) {
            try {
                $this->fireEvent($event, ['stock' => $this]);
            } catch (\Exception) {
                return false;
            }
        }

        return $this;
    }

    /**
     * Locks the stored row and reloads its quantity, keeping other unsaved attributes.
     */
    private function lockQuantity(): void
    {
        if (! $this->exists) {
            return;
        }

        $quantity = $this->newQueryWithoutScopes()
            ->whereKey($this->getKey())
            ->lockForUpdate()
            ->value('quantity');

        if (! is_numeric($quantity)) {
            return;
        }

        $this->quantity = $quantity;

        $this->syncOriginalAttribute('quantity');
    }

    /**
     * Processes the stock moving from it's current
     * location, to the specified location.
     *
     * @return $this|false
     */
    private function processMoveOperation(Model $location): static|false
    {
        $this->setAttribute('location_id', $location->getKey());

        return $this->dbTransaction(fn () => $this->save(), 'inventory.stock.moved', ['stock' => $this]) ? $this : false;
    }

    /**
     * Processes a single rollback operation.
     *
     * @param  InventoryStockMovement  $movement
     * @param  bool  $recursive
     * @return ($recursive is true ? list<$this>|false : $this|false)
     */
    private function processRollbackOperation(Model $movement, $recursive = false): static|array|false
    {
        if ($recursive) {
            return $this->processRecursiveRollbackOperation($movement);
        }

        $this->fillRollback($movement);

        return $this->dbTransaction(fn () => $this->save(), 'inventory.stock.rollback', ['stock' => $this, 'movement' => $movement]) ? $this : false;
    }

    /**
     * Sets the quantity, reason and cost that roll the movement back, without saving.
     *
     * @param  InventoryStockMovement  $movement
     */
    private function fillRollback(Model $movement): void
    {
        $this->quantity = $movement->before;

        $reason = Lang::get('inventory::reasons.rollback', [
            'id' => $movement->getOriginal('id'),
            'date' => $movement->getOriginal('created_at'),
        ]);

        $this->setReason($reason);

        if ($this->rollbackCostEnabled()) {
            $this->setCost($movement->cost ?? 0);

            $this->reverseCost();
        }
    }

    /**
     * Processes a recursive rollback operation in one database transaction. If a
     * rollback fails, none is written, no event fires and the stock is put back
     * as it was, so the caller can retry on it.
     *
     * @param  InventoryStockMovement  $movement
     * @return list<$this>|false
     */
    private function processRecursiveRollbackOperation(Model $movement): array|false
    {
        /*
         * Retrieve movements that were created after
         * the specified movement, and order them descending
         */
        $movements = $this
            ->movements()
            ->where('id', '>=', $movement->getOriginal('id'))
            ->orderBy('id', 'desc')
            ->get();

        $attributes = $this->getAttributes();
        $original = $this->getRawOriginal();
        $changes = $this->changes;
        $previous = $this->previous;
        $reason = $this->reason;
        $cost = $this->cost;

        $rolledBack = false;

        try {
            $rolledBack = $this->dbTransaction(function () use ($movements) {
                foreach ($movements as $movement) {
                    $this->fillRollback($movement);

                    if (! $this->save()) {
                        return false;
                    }
                }

                return true;
            });
        } finally {
            if (! $rolledBack) {
                $this->setRawAttributes($original, true);
                $this->setRawAttributes($attributes);
                $this->changes = $changes;
                $this->previous = $previous;
                $this->reason = $reason;
                $this->cost = $cost;
            }
        }

        if (! $rolledBack) {
            return false;
        }

        foreach ($movements as $movement) {
            $this->fireEvent('inventory.stock.rollback', ['stock' => $this, 'movement' => $movement]);
        }

        return array_fill(0, $movements->count(), $this);
    }

    /**
     * Creates a new stock movement record.
     *
     * @param  int|float|numeric-string  $before
     * @param  int|float|numeric-string  $after
     * @param  string  $reason
     * @param  int|float|numeric-string  $cost
     * @return Model
     */
    private function generateStockMovement($before, $after, $reason = '', $cost = 0)
    {
        $insert = [
            'stock_id' => $this->getKey(),
            'before' => $before,
            'after' => $after,
            'reason' => $reason,
            'cost' => $cost,
        ];

        return $this->movements()->create($insert);
    }

    /**
     * Sets the cost attribute.
     *
     * @param  int|float|numeric-string  $cost
     */
    private function setCost($cost = 0): void
    {
        $this->cost = $cost;
    }

    /**
     * Reverses the cost of a movement.
     */
    private function reverseCost(): void
    {
        $this->setCost(-$this->cost);
    }

    /**
     * Sets the reason attribute.
     *
     * @param  string  $reason
     */
    private function setReason($reason = ''): void
    {
        $this->reason = $reason;
    }

    /**
     * Returns true/false from the configuration file determining
     * whether or not stock movements can have the same before and after
     * quantities.
     *
     * @return bool
     */
    private function allowDuplicateMovementsEnabled()
    {
        return (bool) Config::get('inventory'.InventoryServiceProvider::$packageConfigSeparator.'allow_duplicate_movements');
    }

    /**
     * Returns true/false from the configuration file determining
     * whether or not to rollback costs when a rollback occurs on
     * a stock.
     *
     * @return bool
     */
    private function rollbackCostEnabled()
    {
        return (bool) Config::get('inventory'.InventoryServiceProvider::$packageConfigSeparator.'rollback_cost');
    }
}
