<?php

namespace App\Http\Requests\Management;

use App\Models\Page;

class PageUpsertRequest extends ContentUpsertRequest
{
    protected function contentModel(): string
    {
        return Page::class;
    }

    protected function routeParameter(): string
    {
        return 'page';
    }
}
