<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Banners now belong to the banner slider section they are uploaded in
 * (owner, 18-12-2026); there is no separate Banners screen any more.
 *
 * Each hero slider section takes the banners it showed at the time of the
 * migration - the ones it named, in its order, or every live banner when it
 * named none - with their images, text and link. A banner shown by two
 * sections is copied, so each section owns its own row (the image file is
 * shared, and ImageStore keeps a file while any row uses it).
 *
 * Banners no section showed (switched off, expired or not yet started) are
 * dropped; their files stay on disk. The schedule and on/off columns go:
 * nothing can set them any more. The section's `autoplay_seconds` becomes
 * `seconds_per_slide`, 2 to 30 (0 = "off" becomes the default 5).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('banners', function (Blueprint $table) {
            $table->foreignId('home_section_id')->nullable()->after('id')->constrained('home_sections')->cascadeOnDelete();
            $table->string('title')->nullable()->change();
        });

        $now = now();
        $live = DB::table('banners')
            ->where('is_active', true)
            ->where(fn ($q) => $q->whereNull('starts_at')->orWhere('starts_at', '<=', $now))
            ->where(fn ($q) => $q->whereNull('ends_at')->orWhere('ends_at', '>=', $now))
            ->orderBy('sort_order')->orderBy('id')
            ->get()->keyBy('id');

        foreach (DB::table('home_sections')->where('type', 'hero_slider')->orderBy('id')->get() as $section) {
            $config = (array) (json_decode((string) $section->config, true) ?: []);
            $this->moveBanners((int) $section->id, $this->shownBy($config, $live));

            $seconds = (int) ($config['autoplay_seconds'] ?? 0);
            unset($config['banner_ids'], $config['autoplay_seconds']);
            $config['seconds_per_slide'] = $seconds <= 0 ? 5 : max(2, min(30, $seconds));

            DB::table('home_sections')->where('id', $section->id)->update(['config' => json_encode($config)]);
        }

        DB::table('banners')->whereNull('home_section_id')->delete();
        Cache::forget('content.home_sections.active');

        Schema::table('banners', function (Blueprint $table) {
            $table->dropIndex(['is_active', 'sort_order']);
        });
        Schema::table('banners', function (Blueprint $table) {
            $table->dropColumn(['is_active', 'starts_at', 'ends_at']);
            $table->index(['home_section_id', 'sort_order']);
        });
    }

    public function down(): void
    {
        Schema::table('banners', function (Blueprint $table) {
            $table->timestamp('starts_at')->nullable();
            $table->timestamp('ends_at')->nullable();
            $table->boolean('is_active')->default(true);
        });

        foreach (DB::table('home_sections')->where('type', 'hero_slider')->get() as $section) {
            $config = (array) (json_decode((string) $section->config, true) ?: []);
            $config['banner_ids'] = DB::table('banners')->where('home_section_id', $section->id)
                ->orderBy('sort_order')->orderBy('id')->pluck('id')->map(fn ($id) => (int) $id)->all();
            $config['autoplay_seconds'] = (int) ($config['seconds_per_slide'] ?? 6);
            unset($config['seconds_per_slide']);

            DB::table('home_sections')->where('id', $section->id)->update(['config' => json_encode($config)]);
        }

        Schema::table('banners', function (Blueprint $table) {
            $table->dropIndex(['home_section_id', 'sort_order']);
            $table->dropConstrainedForeignId('home_section_id');
            $table->index(['is_active', 'sort_order']);
        });
    }

    /**
     * @param  array<string, mixed>  $config
     * @param  Collection<int, object>  $live
     * @return array<int, object>
     */
    private function shownBy(array $config, Collection $live): array
    {
        $ids = array_values(array_filter(array_map('intval', (array) ($config['banner_ids'] ?? []))));

        if ($ids === []) {
            return $live->values()->all();
        }

        return array_values(array_filter(array_map(fn (int $id) => $live->get($id), $ids)));
    }

    /**
     * @param  array<int, object>  $banners
     */
    private function moveBanners(int $sectionId, array $banners): void
    {
        foreach ($banners as $order => $banner) {
            $owner = DB::table('banners')->where('id', $banner->id)->value('home_section_id');

            if ($owner === null) {
                DB::table('banners')->where('id', $banner->id)->update(['home_section_id' => $sectionId, 'sort_order' => $order]);

                continue;
            }

            $copy = (array) $banner;
            unset($copy['id']);
            DB::table('banners')->insert([...$copy, 'home_section_id' => $sectionId, 'sort_order' => $order]);
        }
    }
};
