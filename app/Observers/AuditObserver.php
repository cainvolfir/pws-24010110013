<?php

namespace App\Observers;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Log;

class AuditObserver
{
    // Kolom teknis yang tidak perlu dicatat perubahannya
    private const EXCLUDED = ['id', 'created_at', 'updated_at', 'deleted_at'];

    public function created(Model $model): void
    {
        $this->write($model, 'created', array_map(
            fn ($value) => ['old' => null, 'new' => $value],
            $this->attributes($model),
        ));
    }

    public function updated(Model $model): void
    {
        $changes = [];

        foreach (array_diff_key($model->getChanges(), array_flip(self::EXCLUDED)) as $key => $new) {
            $changes[$key] = ['old' => $model->getOriginal($key), 'new' => $new];
        }

        // restore() hanya mengubah deleted_at, jadi tidak perlu baris updated tambahan
        if ($changes === []) {
            return;
        }

        $this->write($model, 'updated', $changes);
    }

    public function deleted(Model $model): void
    {
        $this->write($model, 'deleted', array_map(
            fn ($value) => ['old' => $value, 'new' => null],
            $this->attributes($model),
        ));
    }

    public function restored(Model $model): void
    {
        $this->write($model, 'restored', array_map(
            fn ($value) => ['old' => null, 'new' => $value],
            $this->attributes($model),
        ));
    }

    private function attributes(Model $model): array
    {
        return array_diff_key($model->getAttributes(), array_flip(self::EXCLUDED));
    }

    private function write(Model $model, string $action, array $changes): void
    {
        $entity = strtolower(class_basename($model));

        Log::channel('audit')->info("{$entity}.{$action}", [
            'user_id' => rescue(fn () => auth('api')->id(), null, false),
            'id' => $model->getKey(),
            'changes' => $changes,
        ]);
    }
}
