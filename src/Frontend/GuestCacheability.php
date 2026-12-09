<?php

declare(strict_types=1);

namespace MagnaCms\Blog\Frontend;

use Illuminate\Contracts\Auth\Factory as AuthFactory;
use Illuminate\Http\Request;

/**
 * Whether a public blog page rendered for this request is the same for every
 * visitor, and so may be offered to the page cache: only a guest's plain GET.
 * A signed-in visitor's page, or one carrying a flash notice or form errors,
 * is never offered — what it shows is that visitor's alone.
 */
final class GuestCacheability
{
    public function __construct(
        private readonly Request $request,
        private readonly AuthFactory $auth,
    ) {}

    public function allows(): bool
    {
        if ($this->auth->guard()->check()) {
            return false;
        }

        if (! $this->request->hasSession()) {
            return true;
        }

        $session = $this->request->session();

        return $session->get('_flash.old', []) === []
            && $session->get('_flash.new', []) === []
            && ! $session->has('errors');
    }
}
