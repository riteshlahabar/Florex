<?php

namespace Database\Seeders;

use Florex\Catalog\Database\Seeders\CatalogProductsSeeder;
use Florex\Catalog\Database\Seeders\CatalogTaxonomySeeder;
use Florex\Content\Database\Seeders\ContentFaqsSeeder;
use Florex\Content\Database\Seeders\ContentHomeSeeder;
use Florex\Content\Database\Seeders\ContentMenusSeeder;
use Florex\Content\Database\Seeders\ContentPagesSeeder;
use Florex\Content\Database\Seeders\ContentSettingsSeeder;
use Florex\Delivery\Database\Seeders\DeliverySeeder;
use Florex\Notifications\Database\Seeders\NotificationSettingsSeeder;
use Florex\Notifications\Database\Seeders\NotificationTemplateSeeder;
use Florex\Offers\Database\Seeders\OffersSeeder;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

/**
 * A fresh install renders like the FLOREX prototype rather than blank, with
 * every word, image and rule editable in admin. See decision D6.
 */
class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    public function run(): void
    {
        $this->call([
            ContentSettingsSeeder::class,
            ContentPagesSeeder::class,
            ContentFaqsSeeder::class,
            ContentMenusSeeder::class,
            ContentHomeSeeder::class,
            CatalogTaxonomySeeder::class,
            CatalogProductsSeeder::class,
            DeliverySeeder::class,
            OffersSeeder::class,

            // Last: the template rows are the default channel matrix as well as
            // the default wording, and an active row is what enables a channel.
            NotificationSettingsSeeder::class,
            NotificationTemplateSeeder::class,
        ]);
    }
}
