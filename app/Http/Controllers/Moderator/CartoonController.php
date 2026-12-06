<?php

namespace App\Http\Controllers\Moderator;

use App\Http\Controllers\Admin\CartoonController as AdminCartoonController;

/**
 * Moderators see the cartoon gallery and can retry and download; settings,
 * sponsors and paid test runs stay with the admins.
 */
class CartoonController extends AdminCartoonController
{
    protected function indexView(): string
    {
        return 'moderator.cartoon.index';
    }

    protected function routePrefix(): string
    {
        return 'moderator.';
    }

    /**
     * @return list<string>
     */
    protected function cartoonActions(): array
    {
        return ['download', 'retry'];
    }
}
