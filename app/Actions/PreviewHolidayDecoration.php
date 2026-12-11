<?php

namespace App\Actions;

use Illuminate\Support\Collection;
use Statamic\Actions\Action;
use Statamic\Contracts\Auth\User;
use Statamic\Contracts\Entries\Entry;

/**
 * Opens the home page in a new tab wearing a holiday's decoration, whatever today's date.
 */
class PreviewHolidayDecoration extends Action
{
    protected $icon = 'eye';

    protected $confirm = false;

    public static function title(): string
    {
        return __('Preview decoration');
    }

    public function visibleTo($item): bool
    {
        return $item instanceof Entry
            && $item->collectionHandle() === 'holidays'
            && filled($item->get('decoration'));
    }

    public function visibleToBulk($items): bool
    {
        return false;
    }

    public function authorize($user, $item): bool
    {
        return $user instanceof User && $user->can('view', $item);
    }

    public function dirtyWarningText(): string
    {
        return __('Unsaved changes to the decoration won’t show in the preview.');
    }

    /**
     * @param  Collection<int, Entry>  $items
     * @param  array<string, mixed>  $values
     * @return array{message: false, callback: array{0: string, 1: string}}
     */
    public function run($items, $values): array
    {
        return [
            'message' => false,
            'callback' => ['openInNewTab', url('/') . '?' . http_build_query(['holiday' => $items->first()->get('decoration')])],
        ];
    }
}
