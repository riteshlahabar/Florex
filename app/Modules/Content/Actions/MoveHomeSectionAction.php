<?php

declare(strict_types=1);

namespace Florex\Content\Actions;

use Florex\Content\Models\HomeSection;
use Florex\Content\Repositories\Admin\HomeSectionAdminRepository;
use Florex\Content\Repositories\HomeSectionRepository;
use Illuminate\Support\Facades\DB;

/**
 * Moves a section one place up or down the homepage - the up / down arrows
 * on the list. Every section is renumbered 0, 1, 2... so equal or gappy old
 * orders cannot make a move do nothing.
 */
class MoveHomeSectionAction
{
    public function __construct(
        private readonly HomeSectionAdminRepository $sections,
        private readonly HomeSectionRepository $published,
    ) {}

    /**
     * @param  int  $step  -1 up, 1 down
     */
    public function handle(HomeSection $section, int $step): void
    {
        DB::transaction(function () use ($section, $step): void {
            $ordered = $this->sections->allOrdered()->values();
            $from = $ordered->search(fn (HomeSection $row): bool => $row->id === $section->id);
            $to = $from === false ? false : $from + ($step < 0 ? -1 : 1);

            if ($from !== false && $to >= 0 && $to < $ordered->count()) {
                $moving = $ordered[$from];
                $ordered[$from] = $ordered[$to];
                $ordered[$to] = $moving;
            }

            $ordered->each(fn (HomeSection $row, int $index) => $this->sections->setOrder($row, $index));
        });

        $this->published->forget();
    }
}
