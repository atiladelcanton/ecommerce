<?php

declare(strict_types=1);

namespace App\Actions\Catalog;

use App\Domain\Catalog\Models\SizeGuide;
use Illuminate\Support\Facades\DB;

final class CreateSizeGuideAction
{
    public function __construct(private readonly ValidateSizeGuideData $validation) {}

    public function execute(array $data): SizeGuide
    {
        return DB::transaction(function () use ($data): SizeGuide {
            return SizeGuide::query()->create($this->validation->reusable($data));
        }, 3);
    }
}
