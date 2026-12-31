<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\Menu;
use App\Models\User;
use App\Services\MenuCatalogKey;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class RestaurantSeeder extends Seeder
{
    use WithoutModelEvents;

    public function run(): void
    {
        User::firstOrCreate(
            ['email' => 'customer@example.com'],
            [
                'name' => 'Demo Customer',
                'phone' => '0771234567',
                'address' => '123 Main Street, Colombo',
                'password' => bcrypt('customer123'),
            ]
        );

        Category::query()->update(['status' => false]);

        $categories = [
            'Food (Hot & Fresh)' => 'Hot, fresh vegetarian and non-vegetarian meals.',
            'Atta Items' => 'Vegetarian and non-vegetarian atta meal choices.',
            'Special Non-Veg Items' => 'Special non-vegetarian combinations and biriyani.',
            'Prasadam Pure Veg Thali Special' => 'Occasional and festival pure vegetarian family packs.',
            'Tulsi Bhog & Normal Basmati Rice Variants' => 'Tulsi Bhog and normal basmati rice variants.',
        ];

        $categoryIds = [];

        foreach ($categories as $name => $description) {
            $category = Category::updateOrCreate(
                ['name' => $name],
                [
                    'description' => $description,
                    'status' => true,
                ]
            );
            $categoryIds[$name] = $category->id;
        }

        $catalog = $this->catalog();
        $catalogNames = array_column($catalog, 'name_en');

        Menu::query()
            ->whereNotIn('name_en', $catalogNames)
            ->update([
                'is_visible' => false,
                'is_active' => false,
            ]);

        foreach ($catalog as $item) {
            $categoryId = $categoryIds[$item['category']];
            $catalogKey = MenuCatalogKey::make(
                $categoryId,
                $item['name_en'],
                $item['dietary_type'],
                $item['serving_size'],
                $item['serving_capacity']
            );

            Menu::updateOrCreate(
                ['catalog_key' => $catalogKey],
                [
                    'category_id' => $categoryId,
                    'catalog_key' => $catalogKey,
                    'name' => $item['name_en'],
                    'name_en' => $item['name_en'],
                    'name_bn' => $item['name_bn'],
                    'price' => $item['price'],
                    'description' => $item['description'] ?? null,
                    'description_bn' => $item['description_bn'] ?? null,
                    'dietary_type' => $item['dietary_type'],
                    'gst_applicable' => $item['gst_applicable'],
                    'gst_rate' => $item['gst_rate'] ?? 0,
                    'customizations' => $item['customizations'],
                    'serving_size' => $item['serving_size'],
                    'serving_capacity' => $item['serving_capacity'],
                    'preparation_time' => $item['preparation_time'] ?? 20,
                    'is_available' => true,
                    'is_active' => true,
                    'is_visible' => true,
                    'archived_at' => null,
                ]
            );
        }
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private function catalog(): array
    {
        $onion = [
            [
                'id' => 'onion',
                'label_en' => 'Onion',
                'label_bn' => 'পেঁয়াজ',
                'options' => [
                    ['id' => 'with_onion', 'label_en' => 'With onion', 'label_bn' => 'পেঁয়াজ সহ', 'price' => 0],
                    ['id' => 'without_onion', 'label_en' => 'Without onion', 'label_bn' => 'পেঁয়াজ ছাড়া', 'price' => 0],
                ],
            ],
        ];

        $gravy = [
            [
                'id' => 'gravy',
                'label_en' => 'Gravy',
                'label_bn' => 'গ্রেভি',
                'options' => [
                    ['id' => 'red', 'label_en' => 'Red gravy', 'label_bn' => 'লাল গ্রেভি', 'price' => 0],
                    ['id' => 'white', 'label_en' => 'White gravy', 'label_bn' => 'সাদা গ্রেভি', 'price' => 0],
                ],
            ],
        ];

        $bread = [
            [
                'id' => 'bread',
                'label_en' => 'Bread',
                'label_bn' => 'রুটি',
                'options' => [
                    ['id' => 'luchi', 'label_en' => 'Luchi (5 pcs)', 'label_bn' => 'লুচি (৫ পিস)', 'price' => 15],
                    ['id' => 'paratha', 'label_en' => 'Paratha (4 pcs)', 'label_bn' => 'পরোটা (৪ পিস)', 'price' => 15],
                ],
            ],
        ];

        $dal = [
            [
                'id' => 'dal',
                'label_en' => 'Dal choice',
                'label_bn' => 'ডাল পছন্দ',
                'options' => [
                    ['id' => 'mixed_tadka', 'label_en' => 'Mixed tadka', 'label_bn' => 'মিক্সড তড়কা', 'price' => 0],
                    ['id' => 'single_dal', 'label_en' => 'Single dal tadka', 'label_bn' => 'সিঙ্গল ডাল তড়কা', 'price' => 0],
                ],
            ],
        ];

        $food = 'Food (Hot & Fresh)';
        $atta = 'Atta Items';
        $special = 'Special Non-Veg Items';
        $prasadam = 'Prasadam Pure Veg Thali Special';
        $tulsi = 'Tulsi Bhog & Normal Basmati Rice Variants';

        $items = [
            ['Veg Thali', 'ভেজ থালি', 300, 'veg', true, $onion, $food, 'Plain rice, salad, ghee, bhaji, dal, sukto, sabji, roti, paneer/aloo-gobi, chatni, papad and misti.', 'সাদা ভাত, স্যালাড, ঘি, ভাজা, ডাল, শুক্তো, সবজি, রুটি, পনির/আলু-ফুলকপি, চাটনি, পাঁপড় ও মিষ্টি।'],
            ['Basanti Polao (per plate)', 'বাসন্তী পোলাও (প্রতি প্লেট)', 120, 'veg', false, [], $food],
            ['Paneer Curry — 6 pcs (Red/White)', 'পনির কারি — ৬ পিস (লাল/সাদা)', 100, 'veg', false, $gravy, $food],
            ['Only Gobi / Fulkopi Curry (Red/White)', 'ফুলকপি কারি (লাল/সাদা)', 80, 'veg', false, $gravy, $food],
            ['Special Alur Dom (Red/White)', 'স্পেশাল আলুর দম (লাল/সাদা)', 60, 'veg', false, $gravy, $food],
            ['Dhoka', 'ধোকা', 60, 'veg', false, [], $food],
            ['Moong Dal (Special Veg)', 'মুগ ডাল (স্পেশাল ভেজ)', 50, 'veg', false, [], $food],
            ['Chana Dal (Special)', 'ছোলার ডাল (স্পেশাল)', 50, 'veg', false, [], $food],
            ['Motor Dal (Plain)', 'মটর ডাল (সাধারণ)', 30, 'veg', false, [], $food],
            ['Tok Dal (Motor Dal)', 'টক ডাল (মটর ডাল)', 40, 'veg', false, [], $food],
            ['Non-Veg Thali', 'নন-ভেজ থালি', 300, 'non_veg', true, [], $food, 'Plain rice, salad, ghee, bhaji, dal, sabji, roti, fish, chatni, papad and misti.', 'সাদা ভাত, স্যালাড, ঘি, ভাজা, ডাল, সবজি, রুটি, মাছ, চাটনি, পাঁপড় ও মিষ্টি।'],
            ['Only Chicken Polao (with salad, chat/chatni & rayta)', 'চিকেন পোলাও (স্যালাড, চাট/চাটনি ও রায়তা সহ)', 300, 'non_veg', true, [], $food],
            ['Mutton Polao (with salad, chat/chatni & rayta)', 'মাটন পোলাও (স্যালাড, চাট/চাটনি ও রায়তা সহ)', 450, 'non_veg', true, [], $food],
            ['Chicken Gravy Curry — Red (4 pcs)', 'চিকেন গ্রেভি কারি — লাল (৪ পিস)', 115, 'non_veg', false, [], $food],
            ['Chicken Gravy Curry — White (4 pcs)', 'চিকেন গ্রেভি কারি — সাদা (৪ পিস)', 115, 'non_veg', false, [], $food],
            ['Chicken Rezala (4 pcs)', 'চিকেন রেজালা (৪ পিস)', 130, 'non_veg', false, [], $food],
            ['Mutton Rezala (4 pcs)', 'মাটন রেজালা (৪ পিস)', 250, 'non_veg', false, [], $food],
            ['Mutton Kasha (4 pcs)', 'মাটন কষা (৪ পিস)', 250, 'non_veg', false, [], $food],
            ['Healthy Digestive Chicken (4 pcs)', 'হেলদি ডাইজেস্টিভ চিকেন (৪ পিস)', 130, 'non_veg', false, [], $food],
            ['Healthy Digestive Mutton (4 pcs)', 'হেলদি ডাইজেস্টিভ মাটন (৪ পিস)', 250, 'non_veg', false, [], $food],
            ['Mutton — No Onion, No Garlic (4 pcs)', 'মাটন — পেঁয়াজ-রসুন ছাড়া (৪ পিস)', 250, 'non_veg', false, [], $food],
            ['Veg Atta Thali', 'ভেজ আটা থালি', 130, 'veg', true, $onion, $atta, 'Roti, salad, sabji, chat/chatni and misti.', 'রুটি, স্যালাড, সবজি, চাট/চাটনি ও মিষ্টি।'],
            ['Luchi (5 pcs) / Paratha (4 pcs)', 'লুচি (৫ পিস) / পরোটা (৪ পিস)', 15, 'veg', false, $bread, $atta],
            ['Special Alur Dom (Red/White)', 'স্পেশাল আলুর দম (লাল/সাদা)', 60, 'veg', false, $gravy, $atta],
            ['Paneer Curry — Red/White (6 pcs)', 'পনির কারি — লাল/সাদা (৬ পিস)', 120, 'veg', false, $gravy, $atta],
            ['Special Sabji (with coconut, ghee & masala)', 'স্পেশাল সবজি (নারকেল, ঘি ও মশলা সহ)', 110, 'veg', false, [], $atta],
            ['Non-Veg Atta Thali', 'নন-ভেজ আটা থালি', 130, 'non_veg', true, $dal, $atta, 'Roti, salad, mixed or single dal tadka, chat/chatni and misti.', 'রুটি, স্যালাড, মিক্সড/সিঙ্গল ডাল তড়কা, চাট/চাটনি ও মিষ্টি।'],
            ['Luchi (5 pcs) / Paratha (4 pcs)', 'লুচি (৫ পিস) / পরোটা (৪ পিস)', 15, 'non_veg', false, $bread, $atta],
            ['Chicken Curry (4 pcs)', 'চিকেন কারি (৪ পিস)', 120, 'non_veg', false, [], $atta],
            ['Mutton Curry (4 pcs)', 'মাটন কারি (৪ পিস)', 250, 'non_veg', false, [], $atta],
            ['Paneer Curry (6 pcs)', 'পনির কারি (৬ পিস)', 120, 'veg', false, [], $atta],
            ['Special Alur Dom (Red/White)', 'স্পেশাল আলুর দম (লাল/সাদা)', 60, 'veg', false, $gravy, $atta],
            ['Special & Pure Kacchi Biriyani (only Mutton)', 'স্পেশাল ও খাঁটি কাচ্চি বিরিয়ানি (শুধুমাত্র মাটন)', 550, 'non_veg', false, [], $special],
            ['Desi Fried Rice + Chicken Kasha (4 pcs)', 'দেশি ফ্রাইড রাইস + চিকেন কষা (৪ পিস)', 350, 'non_veg', false, [], $special],
            ['Desi Fried Rice + Mutton Kasha (4 pcs)', 'দেশি ফ্রাইড রাইস + মাটন কষা (৪ পিস)', 480, 'non_veg', false, [], $special],
            ['Polao + Mutton Rezala (4 pcs)', 'পোলাও + মাটন রেজালা (৪ পিস)', 550, 'non_veg', false, [], $special],
            ['Polao + Chicken Rezala (4 pcs)', 'পোলাও + চিকেন রেজালা (৪ পিস)', 350, 'non_veg', false, [], $special],
            ['Polao + Chicken Leg (whole) / Wings (with half breast, 1 big pc ~250g)', 'পোলাও + চিকেন লেগ (গোটা) / উইংস (অর্ধেক ব্রেস্ট সহ, ১টি বড় পিস ~২৫০ গ্রাম)', 350, 'non_veg', false, [], $special],
            ['Polao + Green Chicken (Palang, 4 pcs)', 'পোলাও + গ্রিন চিকেন (পালং, ৪ পিস)', 350, 'non_veg', false, [], $special],
            ['Polao + Green Chicken (Palang, 6 pcs Boneless)', 'পোলাও + গ্রিন চিকেন (পালং, ৬ পিস বোনলেস)', 400, 'non_veg', false, [], $special],
            ['Luchi (5 pcs) / Paratha (4 pcs) + Green Chicken (Palang, 4 pcs with bone)', 'লুচি (৫ পিস) / পরোটা (৪ পিস) + গ্রিন চিকেন (পালং, ৪ পিস হাড় সহ)', 200, 'non_veg', false, $bread, $special],
            ['Luchi (5 pcs) / Paratha (4 pcs) + Green Chicken (Palang, 6 pcs Boneless)', 'লুচি (৫ পিস) / পরোটা (৪ পিস) + গ্রিন চিকেন (পালং, ৬ পিস বোনলেস)', 250, 'non_veg', false, $bread, $special],
            ['Polao + Green Chicken (Coriander leaves, 4 pcs with bone)', 'পোলাও + গ্রিন চিকেন (ধনেপাতা, ৪ পিস হাড় সহ)', 350, 'non_veg', false, [], $special],
            ['Polao + Green Chicken (Coriander leaves, 6 pcs Boneless)', 'পোলাও + গ্রিন চিকেন (ধনেপাতা, ৬ পিস বোনলেস)', 400, 'non_veg', false, [], $special],
            ['Luchi (5 pcs) / Paratha (4 pcs) + Green Chicken (Coriander leaves, 4 pcs with bone)', 'লুচি (৫ পিস) / পরোটা (৪ পিস) + গ্রিন চিকেন (ধনেপাতা, ৪ পিস হাড় সহ)', 200, 'non_veg', false, $bread, $special],
            ['Luchi (5 pcs) / Paratha (4 pcs) + Green Chicken (Coriander leaves, 6 pcs Boneless)', 'লুচি (৫ পিস) / পরোটা (৪ পিস) + গ্রিন চিকেন (ধনেপাতা, ৬ পিস বোনলেস)', 250, 'non_veg', false, $bread, $special],
            ['Polao + Green Paneer (Coriander leaves, 8 pcs)', 'পোলাও + গ্রিন পনির (ধনেপাতা, ৮ পিস)', 350, 'veg', false, [], $special],
            ['Luchi (5 pcs) / Paratha (4 pcs) + Green Paneer (Coriander leaves, 8 pcs)', 'লুচি (৫ পিস) / পরোটা (৪ পিস) + গ্রিন পনির (ধনেপাতা, ৮ পিস)', 200, 'veg', false, $bread, $special],
            ['Polao + Green Paneer (Palang, 8 pcs)', 'পোলাও + গ্রিন পনির (পালং, ৮ পিস)', 350, 'veg', false, [], $special],
            ['Luchi (5 pcs) / Paratha (4 pcs) + Green Paneer (Palang, 8 pcs)', 'লুচি (৫ পিস) / পরোটা (৪ পিস) + গ্রিন পনির (পালং, ৮ পিস)', 200, 'veg', false, $bread, $special],
            ['Special Afgani Chicken (8 pcs Boneless) with Roti / Paratha (4 pcs)', 'স্পেশাল আফগানি চিকেন (৮ পিস বোনলেস) রুটি / পরোটা (৪ পিস) সহ', 400, 'non_veg', false, $bread, $special],
        ];

        $catalog = [];

        foreach ($items as $item) {
            $catalog[] = $this->menuItem(
                $item[0],
                $item[1],
                $item[2],
                $item[3],
                $item[4],
                $item[5],
                $item[6],
                $item[7] ?? null,
                $item[8] ?? null
            );
        }

        $prasadamRows = [
            ['Prasadam Pure Veg Thali (Govindo Bhog Rice)', 'প্রসাদম স্পেশাল নিরামিষ থালি (গোবিন্দভোগ চাল)', 350, 1250, 5],
            ['Prasadam with Basanti Polao (Govindo Bhog Rice)', 'বাসন্তী পোলাও সহ প্রসাদম (গোবিন্দভোগ চাল)', 400, 1500, 5],
            ['Prasadam with Desi Fried Rice (Govindo Bhog Rice)', 'দেশি ফ্রাইড রাইস সহ প্রসাদম (গোবিন্দভোগ চাল)', 400, 1500, 5],
            ['Prasadam with Bhuni Khichuri (DAL excluded, Govindo Bhog Rice)', 'ভুনি খিচুড়ি সহ প্রসাদম (ডাল বাদে, গোবিন্দভোগ চাল)', 350, 1250, 5],
        ];

        foreach ($prasadamRows as [$nameEn, $nameBn, $singlePrice, $familyPrice, $familyCapacity]) {
            $catalog[] = $this->menuItem($nameEn, $nameBn, $singlePrice, 'veg', false, [], $prasadam, null, null, 'single_plate', 1);
            $catalog[] = $this->menuItem($nameEn, $nameBn, $familyPrice, 'veg', false, [], $prasadam, null, null, 'family_pack', $familyCapacity);
        }

        $catalog[] = $this->menuItem(
            'Seasonal/Occasional Special: Bhuni Khichuri + Begun Bhaja + Alur Dom (Red) / Fulkopi + Labra + Chatni + Misti/Payes (Govindo Bhog Rice)',
            'মৌসুমি/অনুষ্ঠান স্পেশাল: ভুনি খিচুড়ি + বেগুন ভাজা + আলুর দম (লাল) / ফুলকপি + লাবড়া + চাটনি + মিষ্টি/পায়েস (গোবিন্দভোগ চাল)',
            1250,
            'veg',
            false,
            [],
            $prasadam,
            null,
            null,
            'family_pack',
            6
        );

        $tulsiRows = [
            ['Prasadam with Basanti Polao (Tulsi Bhog Rice)', 'বাসন্তী পোলাও সহ প্রসাদম (তুলসীভোগ চাল)', 300, 1100],
            ['Prasadam with Desi Fried Rice (Normal Range Basmati Rice)', 'দেশি ফ্রাইড রাইস সহ প্রসাদম (সাধারণ বাসমতী চাল)', 300, 1100],
            ['Prasadam with Bhuni Khichuri (DAL excluded, Tulsi Bhog Rice)', 'ভুনি খিচুড়ি সহ প্রসাদম (ডাল বাদে, তুলসীভোগ চাল)', 300, 1100],
        ];

        foreach ($tulsiRows as [$nameEn, $nameBn, $singlePrice, $familyPrice]) {
            $catalog[] = $this->menuItem($nameEn, $nameBn, $singlePrice, 'veg', false, [], $tulsi, null, null, 'single_plate', 1);
            $catalog[] = $this->menuItem($nameEn, $nameBn, $familyPrice, 'veg', false, [], $tulsi, null, null, 'family_pack', 5);
        }

        $catalog[] = $this->menuItem(
            'Seasonal/Occasional Special: Bhuni Khichuri (Tulsi Bhog Rice) + Begun Bhaja + Alur Dom (Red) / Fulkopi + Labra + Chatni + Misti/Payes',
            'মৌসুমি/অনুষ্ঠান স্পেশাল: ভুনি খিচুড়ি (তুলসীভোগ চাল) + বেগুন ভাজা + আলুর দম (লাল) / ফুলকপি + লাবড়া + চাটনি + মিষ্টি/পায়েস',
            1250,
            'veg',
            false,
            [],
            $tulsi,
            null,
            null,
            'family_pack',
            6
        );

        return $catalog;
    }

    /**
     * @param  array<int, array<string, mixed>>  $customizations
     * @return array<string, mixed>
     */
    private function menuItem(
        string $nameEn,
        string $nameBn,
        float|int $price,
        string $dietaryType,
        bool $gstApplicable,
        array $customizations,
        string $category,
        ?string $description = null,
        ?string $descriptionBn = null,
        string $servingSize = 'per_item',
        ?int $servingCapacity = null
    ): array {
        return [
            'name_en' => $nameEn,
            'name_bn' => $nameBn,
            'price' => (float) $price,
            'dietary_type' => $dietaryType,
            'gst_applicable' => $gstApplicable,
            'customizations' => $customizations,
            'category' => $category,
            'description' => $description,
            'description_bn' => $descriptionBn,
            'serving_size' => $servingSize,
            'serving_capacity' => $servingCapacity,
            'preparation_time' => 20,
        ];
    }
}
