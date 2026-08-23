<?php

namespace Database\Seeders;

use App\Enums\OrganizationType;
use App\Enums\PublicationStatus;
use App\Enums\PublicationType;
use App\Enums\UserRole;
use App\Models\City;
use App\Models\Comment;
use App\Models\District;
use App\Models\Organization;
use App\Models\Publication;
use App\Models\PublicationView;
use App\Models\Region;
use App\Models\User;
use App\Models\UserReport;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        $admin = User::query()->updateOrCreate(['email' => 'admin@city.local'], [
            'name' => 'Администратор',
            'password' => 'Admin123!',
            'role' => UserRole::Administrator,
        ]);

        $region = Region::query()->firstOrCreate(['slug' => 'sverdlovskaya-oblast'], ['name' => 'Свердловская область']);
        $city = City::query()->firstOrCreate(
            ['region_id' => $region->id, 'slug' => 'ekaterinburg'],
            ['name' => 'Екатеринбург', 'latitude' => 56.8389, 'longitude' => 60.6057],
        );
        $locations = [
            ['Челябинская область', 'chelyabinskaya-oblast', [['Челябинск', 'chelyabinsk', 55.1644, 61.4368], ['Магнитогорск', 'magnitogorsk', 53.4072, 58.9791], ['Миасс', 'miass', 55.0450, 60.1083]]],
            ['Пермский край', 'permskiy-kray', [['Пермь', 'perm', 58.0105, 56.2502], ['Березники', 'berezniki', 59.4091, 56.8204], ['Кунгур', 'kungur', 57.4288, 56.9438]]],
            ['Тюменская область', 'tyumenskaya-oblast', [['Тюмень', 'tyumen', 57.1522, 65.5272], ['Тобольск', 'tobolsk', 58.2017, 68.2538], ['Ишим', 'ishim', 56.1128, 69.4902]]],
        ];
        $demoCities = collect([$city]);
        foreach ($locations as [$regionName, $regionSlug, $cities]) {
            $demoRegion = Region::query()->firstOrCreate(['slug' => $regionSlug], ['name' => $regionName]);
            foreach ($cities as [$cityName, $citySlug, $latitude, $longitude]) {
                $demoCities->push(City::query()->firstOrCreate(
                    ['region_id' => $demoRegion->id, 'slug' => $citySlug],
                    ['name' => $cityName, 'latitude' => $latitude, 'longitude' => $longitude],
                ));
            }
        }
        foreach ($demoCities as $demoCity) {
            foreach (['Центральный', 'Северный', 'Южный'] as $districtName) {
                District::query()->firstOrCreate(
                    ['city_id' => $demoCity->id, 'slug' => str($districtName)->lower()->transliterate()->slug()],
                    ['name' => $districtName.' округ'],
                );
            }
        }
        $admin->update([
            'bio' => 'Администратор и редактор городской ленты.',
            'telegram' => '@city_admin',
            'website' => 'https://example.com',
        ]);
        $admin->regions()->sync([$region->id]);
        $admin->cities()->sync($demoCities->where('name', 'Челябинск')->pluck('id')->push($city->id)->all());
        $organization = Organization::query()->firstOrCreate(
            ['slug' => 'ekaterinburg-administration'],
            ['city_id' => $city->id, 'name' => 'Администрация Екатеринбурга', 'type' => OrganizationType::Government, 'is_verified' => true],
        );
        $organization->members()->syncWithoutDetaching([$admin->id => ['role' => 'owner']]);

        Publication::query()->firstOrCreate(['title' => 'Добро пожаловать в «Город говорит»'], [
            'city_id' => $city->id,
            'author_id' => $admin->id,
            'organization_id' => $organization->id,
            'type' => PublicationType::Official,
            'status' => PublicationStatus::Published,
            'body' => 'Это единая лента городских новостей, объявлений, мероприятий и официальных сообщений.',
            'category' => 'Город',
            'is_pinned' => true,
            'published_at' => now(),
        ]);

        $residents = collect([
            ['name' => 'Анна Крылова', 'email' => 'anna@city.local'],
            ['name' => 'Илья Ветров', 'email' => 'ilya@city.local'],
            ['name' => 'Марина Соколова', 'email' => 'marina@city.local'],
            ['name' => 'Денис Чернов', 'email' => 'denis@city.local'],
        ])->map(fn (array $user) => User::query()->updateOrCreate(
            ['email' => $user['email']],
            $user + ['password' => 'Password123!', 'role' => UserRole::Resident],
        ));

        $museum = Organization::query()->firstOrCreate(
            ['slug' => 'eltsin-center'],
            ['city_id' => $city->id, 'name' => 'Ельцин Центр', 'type' => OrganizationType::NonProfit, 'is_verified' => true],
        );
        $transport = Organization::query()->firstOrCreate(
            ['slug' => 'gortrans-ekaterinburg'],
            ['city_id' => $city->id, 'name' => 'Гортранс Екатеринбург', 'type' => OrganizationType::Business, 'is_verified' => true],
        );

        $items = [
            ['news', 'На набережной Исети открыли новый участок велодорожки', 'Маршрут соединил Плотинку и улицу Куйбышева. Жители уже делятся первыми впечатлениями и отмечают места, где не хватает съездов.', 'Транспорт', 2, null, 8],
            ['event', 'Ночной забег вокруг городского пруда', 'Участников ждут дистанции на 3 и 10 километров, музыка на старте и горячий чай после финиша.', 'Спорт', 4, $museum, 12],
            ['announcement', 'На неделю изменится движение трамваев по Ленина', 'Из-за ремонта путей маршруты 2, 6 и 13 будут следовать по временной схеме. На остановках появятся информационные плакаты.', 'Транспорт', 6, $transport, 5],
            ['news', 'Жители Уралмаша спасли старую яблоневую аллею', 'Соседи организовали субботник, убрали сухие ветки и договорились с питомником о новых саженцах.', 'Районы', 9, null, 18],
            ['event', 'Фестиваль уличной еды «Есть город»', 'Два дня локальных проектов, музыки и открытых мастер-классов во дворе бывшего завода.', 'Еда', 12, $museum, 21],
            ['official', 'Началось голосование за благоустройство парков', 'Горожане могут выбрать одну из пяти территорий, которые получат финансирование в следующем году.', 'Благоустройство', 15, $organization, 14],
            ['news', 'Во дворе на ВИЗе появился бесплатный шкаф обмена книгами', 'Шкаф собрали сами жители. Книги можно брать без регистрации и возвращать в любое удобное время.', 'Инициативы', 20, null, 9],
            ['announcement', 'Приюту срочно нужны старые одеяла и корм', 'В выходные волонтёры организуют сбор помощи. Подойдут чистые пледы, полотенца и закрытые упаковки корма.', 'Помощь', 28, $museum, 25],
            ['event', 'Открытая экскурсия по конструктивистскому городку', 'Архитектор расскажет, как менялся район и почему его здания важны для истории Екатеринбурга.', 'Культура', 32, $museum, 7],
            ['news', 'На Вторчермете соседи вернули свет на спортивную площадку', 'После коллективного обращения заменили повреждённый кабель и установили два дополнительных фонаря.', 'Районы', 40, null, 16],
            ['official', 'Проверка системы городского оповещения', 'В среду в 11:30 прозвучат сирены. Жителям не требуется предпринимать никаких действий.', 'Безопасность', 48, $organization, 3],
            ['announcement', 'Библиотека принимает настольные игры для подросткового клуба', 'Можно принести игры в хорошем состоянии или стать ведущим одной из встреч.', 'Образование', 60, $museum, 11],
        ];

        foreach ($items as $index => [$type, $title, $body, $category, $hoursAgo, $itemOrganization, $commentsCount]) {
            $author = $itemOrganization ? $admin : $residents[$index % $residents->count()];
            $publicationCity = $itemOrganization ? $city : $demoCities[$index % $demoCities->count()];
            $publication = Publication::query()->updateOrCreate(['title' => $title], [
                'city_id' => $publicationCity->id,
                'district_id' => $publicationCity->districts()->value('id'),
                'author_id' => $author->id,
                'organization_id' => $itemOrganization?->id,
                'type' => PublicationType::from($type),
                'status' => PublicationStatus::Published,
                'body' => $body,
                'category' => $category,
                'is_pinned' => false,
                'published_at' => now()->subHours($hoursAgo),
                'views_count' => 50 + $commentsCount * 17 + $index * 9,
            ]);

            if ($type === 'event') {
                $publication->event()->updateOrCreate([], [
                    'starts_at' => now()->addDays(4 + $index),
                    'ends_at' => now()->addDays(4 + $index)->addHours(3),
                    'venue' => ['Площадь 1905 года', 'Парк Маяковского', 'Литературный квартал'][$index % 3],
                    'latitude' => 56.8389,
                    'longitude' => 60.6057,
                    'capacity' => 100 + $index * 25,
                ]);
            }

            $publication->comments()->delete();
            for ($commentIndex = 0; $commentIndex < $commentsCount; $commentIndex++) {
                Comment::query()->create([
                    'publication_id' => $publication->id,
                    'user_id' => $residents[$commentIndex % $residents->count()]->id,
                    'body' => [
                        'Спасибо, что написали об этом. Буду следить за обновлениями.',
                        'Хорошая инициатива — надеюсь, её поддержат и в других районах.',
                        'Кто уже был на месте? Поделитесь подробностями.',
                        'Добавил событие в календарь, выглядит интересно.',
                    ][$commentIndex % 4],
                    'created_at' => now()->subMinutes($commentIndex * 7),
                    'updated_at' => now()->subMinutes($commentIndex * 7),
                ]);
            }

            $publication->views()->delete();
            $uniqueViews = min(5 + $commentsCount, 30);
            for ($viewIndex = 0; $viewIndex < $uniqueViews; $viewIndex++) {
                PublicationView::query()->create([
                    'publication_id' => $publication->id,
                    'viewer_key' => hash('sha256', "seed:{$publication->id}:{$viewIndex}"),
                    'last_viewed_at' => now()->subMinutes($viewIndex),
                ]);
            }
        }

        $reportedPublication = Publication::query()->where('author_id', $residents[3]->id)->first();
        if ($reportedPublication) {
            UserReport::query()->updateOrCreate([
                'reporter_id' => $residents[0]->id,
                'reported_user_id' => $residents[3]->id,
                'publication_id' => $reportedPublication->id,
            ], [
                'reason' => 'Автор регулярно переходит на личности в обсуждениях и игнорирует просьбы соблюдать правила сообщества.',
                'status' => 'pending',
                'resolved_by' => null,
                'resolved_at' => null,
            ]);
        }
    }
}
