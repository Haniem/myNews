<?php

namespace Database\Seeders;

use App\Enums\OrganizationType;
use App\Enums\PublicationStatus;
use App\Enums\PublicationType;
use App\Enums\UserRole;
use App\Models\City;
use App\Models\Comment;
use App\Models\Event;
use App\Models\Organization;
use App\Models\Publication;
use App\Models\Region;
use App\Models\User;
use Illuminate\Database\Seeder;

class ChelyabinskDemoSeeder extends Seeder
{
    public function run(): void
    {
        $region = Region::query()->where('name', 'Челябинская область')->firstOrFail();
        $cities = City::query()->where('region_id', $region->id)->whereIn('name', ['Магнитогорск', 'Челябинск', 'Миасс', 'Златоуст', 'Копейск', 'Сатка', 'Троицк'])->get()->keyBy('name');
        $admin = User::query()->where('email', 'admin@city.local')->firstOrFail();
        $admin->regions()->syncWithoutDetaching([$region->id]); $admin->cities()->syncWithoutDetaching($cities->pluck('id'));
        $authors = collect([
            ['mag.editor@city.local', 'Алиса Молчанова'], ['mag.live@city.local', 'Роман Белов'], ['chel.people@city.local', 'Ольга Синицына'], ['ural.events@city.local', 'Максим Уралов'],
        ])->map(fn ($item) => User::query()->updateOrCreate(['email' => $item[0]], ['name' => $item[1], 'password' => 'Password123!', 'role' => UserRole::Resident]));
        $organization = Organization::query()->firstOrCreate(['slug' => 'magnitogorsk-city-demo'], ['city_id' => $cities['Магнитогорск']->id, 'name' => 'Городская афиша Магнитогорска', 'type' => OrganizationType::Government, 'is_verified' => true]);
        $organization->members()->syncWithoutDetaching([$admin->id => ['role' => 'owner']]);
        $items = [
            ['Магнитогорск','news','На левом берегу открылся новый прогулочный маршрут','Маршрут связал парк у Вечного огня с обновлённой смотровой площадкой. На пути появились лавочки, освещение и стойки для велосипедов.','Благоустройство',null],
            ['Магнитогорск','news','Жители собрали архив фотографий старой Магнитки','В цифровой коллекции уже больше тысячи снимков дворов, строек и семей первостроителей. Авторы проекта просят горожан делиться домашними архивами.','История',null],
            ['Магнитогорск','event','Большой пикник у городского курорта «Притяжение»','Музыка, спортивные площадки, мастер-классы для детей и маркет локальных проектов. Вход свободный.','Фестиваль','Притяжение'],
            ['Магнитогорск','news','Трамвайный маршрут № 17 получил дополнительные рейсы','В часы пик интервал движения сократится. Изменения особенно затронут жителей южных микрорайонов.','Транспорт',null],
            ['Магнитогорск','event','Ночной велопробег вдоль Урала','Участники проедут спокойный городской маршрут длиной 14 километров. Нужны шлем, фонарь и предварительная регистрация.','Спорт','Площадь Народных гуляний'],
            ['Магнитогорск','news','Во дворе на Карла Маркса соседи открыли мастерскую','Здесь бесплатно ремонтируют велосипеды, небольшую мебель и бытовые вещи, а по субботам проводят занятия для подростков.','Инициативы',null],
            ['Магнитогорск','event','Лекция «Как строилась Магнитка»','Историки и архитекторы разберут нереализованные проекты города и покажут редкие чертежи.','Образование','Краеведческий музей'],
            ['Магнитогорск','news','В Экопарке появилась площадка для выгула собак','Площадку разделили на зоны для крупных и небольших собак, установили питьевой фонтанчик и тренажёры.','Город',null],
            ['Магнитогорск','news','Волонтёры очистили берег Урала после выходных','За утро участники собрали больше сорока мешков мусора и отдельно отправили пластик на переработку.','Экология',null],
            ['Челябинск','event','Фестиваль уличных театров на Кировке','Артисты из пяти городов покажут короткие спектакли прямо на пешеходной улице.','Культура','Кировка'],
            ['Челябинск','news','На Северо-Западе заработал общественный огород','Жители выращивают зелень и овощи, проводят обмен семенами и открытые занятия для детей.','Инициативы',null],
            ['Миасс','news','На Тургояке запустили станции раздельного сбора','Контейнеры появились у популярных парковок и туристических маршрутов.','Экология',null],
            ['Златоуст','event','Открытая тренировка в парке Бажова','Инструкторы проведут занятие по скандинавской ходьбе для новичков.','Спорт','Парк Бажова'],
            ['Копейск','news','Библиотека вещей начала принимать инструменты','Горожане смогут бесплатно брать дрели, стремянки и садовый инвентарь на несколько дней.','Помощь',null],
            ['Сатка','event','Выходные современного искусства','Экскурсии, паблик-токи и семейные мастерские пройдут на нескольких площадках города.','Искусство','Арт-Сатка'],
        ];
        foreach ($items as $index => [$cityName, $type, $title, $body, $category, $venue]) {
            $city = $cities[$cityName]; $author = $type === 'event' ? $admin : $authors[$index % $authors->count()];
            $publication = Publication::query()->updateOrCreate(['title' => $title], ['city_id' => $city->id, 'author_id' => $author->id, 'organization_id' => $type === 'event' ? $organization->id : null, 'type' => PublicationType::from($type), 'status' => PublicationStatus::Published, 'body' => $body, 'body_html' => '<p>'.e($body).'</p><h2>Почему это важно</h2><p>Подробности обсуждают жители города. Делитесь наблюдениями и уточнениями в комментариях.</p>', 'category' => $category, 'published_at' => now()->subHours($index * 3 + 1), 'views_count' => 140 + $index * 37]);
            if ($type === 'event') Event::query()->updateOrCreate(['publication_id' => $publication->id], ['starts_at' => now()->addDays(5 + $index), 'ends_at' => now()->addDays(5 + $index)->addHours(3), 'venue' => $venue, 'latitude' => $city->latitude ?: 53.4072, 'longitude' => $city->longitude ?: 58.9791, 'capacity' => 80 + $index * 20]);
            if (!$publication->comments()->exists()) for ($i = 0; $i < 4 + $index % 6; $i++) Comment::query()->create(['publication_id' => $publication->id, 'user_id' => $authors[$i % $authors->count()]->id, 'body' => ['Наконец-то хорошие новости для нашего района.','Кто уже был? Расскажите, как всё устроено.','Спасибо за подробности, отправил соседям.','Надеюсь, проект будут развивать дальше.'][$i % 4]]);
        }
    }
}
