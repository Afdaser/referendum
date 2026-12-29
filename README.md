# Referendum Social

Referendum Social is an online polling platform where people can ask questions, share their views, and explore how other participants respond. The English-language edition focuses on topics relevant to the United States, including politics, society, media, technology, and everyday life.

Explore the [latest USA public opinion (polls)](https://en.referendum.social/) to find questions, cast your vote, and view the results.

Visit the English-language website at <https://en.referendum.social/>.

Participants can vote as guests or with a registered account. Registered users can create polls with a single answer or multiple selections, depending on the question. Poll pages bring together answer counts, charts, comments, and related polls so visitors can follow a topic and take part in the discussion.

Optional demographic information lets participants explore results by age, sex, and US state where those details are available. The results reflect the people who choose to participate in each poll. Administrators can also publish downloadable result images with demographic breakdowns and an update timestamp.

This repository contains the application behind Referendum Social, built with PHP and the Yii framework.

Документацію дивіться у [docs/overview.md](docs/overview.md).

## Журнал робіт

Нижче зібрано узагальнену історію робіт у межах цього проєкту від початку приєднання.
<!-- Примітка: оновлюйте цей блок, додаючи нові записи зверху. -->

- На `nz.referendum.social` після голосування доступний добровільний вибір регіону: 16 регіонів Нової Зеландії та окремо Chatham Islands. Фільтр результатів показує лише регіони NZ з голосами, наприклад `Auckland, New Zealand`; вони також доступні через `@voted_regions`. Перед запуском виконайте `php yii migrate --interactive=0` (нова міграція `m261110_000001_add_nz_vote_regions`) та очистіть кеш схеми. Міграція прив'язує країну до `NZ`, заповнює регіони зі збереженням наявних ID і розширює поле коду; старим голосам локація не приписується. Докладніше: [довідник і розгортання NZ](docs/nz-regions.md).

- На `en.referendum.social` список регіонів у панелі «Показати голоси» містить лише регіони США з підписами на зразок `Arizona, USA`. Інші піддомени та підрахунок голосів не змінено.
- У статичному тексті опитувань, мета-тегах, H1 та FAQ доступна змінна `@voted_regions`: назви регіонів зі спільного довідника, з яких є голоси саме в цьому опитуванні, через кому, за абеткою та без повторів. Показує лише регіони країни поточного піддомену згідно з `domainCountryCodes` (en → US, nz → NZ, ua → UA, ru → RU, no → NO). Країна в довіднику повинна мати відповідний `country.iso_code`. За відсутності відповідності виводиться порожній рядок, а не регіони інших країн. Враховуються гості й поточні профілі зареєстрованих користувачів; невідома локація пропускається. За відсутності відомих регіонів підставляється порожній рядок. Назви виводяться як збережені в довіднику, без додавання перекладів. Приклад: `Votes from: @voted_regions`. Нові міграції для цієї змінної не потрібні.

- На всіх піддоменах із панелі «Показати голоси» прибрано вибір країни та лічильник голосів у вибірці. Фільтри статі, віку, штату / регіону й реєстрації збережено.

- Голоси перенесено до спільної таблиці `poll_vote` з ознакою `is_guest`; країна й регіон гостей та профілів використовують єдиний довідник. Фільтри та діаграми підсумовують обидві групи; додано фільтр регіону й кількість голосів у вибірці. Зареєстровані голоси використовують поточний профіль, без знімків даних.
- Уже застосовану міграцію локацій не відкочуйте. Для нової міграції `m261102_000001_unify_poll_votes` потрібна зупинка записів на час перенесення. Інструкції розгортання та збереження даних: [docs/unified-votes.md](docs/unified-votes.md).

- Під заголовком кожного гостьового кроку додано коротку підказку: «Зареєструйтеся, щоб не повторювати ці кроки.»
- Для нових гостьових голосів виключно на піддомені `en.referendum.social` (незалежно від мови опитування) країна та штат залишаються невідомими до вибору штату; після підтвердження разом зберігаються `US` та код обраного штату. Після статі й віку додано третій добровільний крок: випадаючий список 50 штатів та округу Колумбія за абеткою, без запиту міста чи адреси. Вибраний поштовий код штату записується в `option_guest_vote.state_code`; пропуск зберігає вже надані відповіді. Інші версії залишаються двокроковими.
- Перед розгортанням виконайте `php yii migrate --interactive=0`, включно з міграцією `m261026_000001_add_location_to_guest_vote`. Історичні голоси не отримують країну чи штат автоматично.

- Після нового гостьового голосу додано добровільний крок «Будь ласка, доповніть вибірку»: стать при народженні або помітна кнопка «Показати результати (пропустити)». Українська є базовою; додано переклади для en-US, en-NZ, ru-RU та no-NO.
- Стать доповнює наявний голос за його ID, опитуванням, IP та сесією. Голос не дублюється; після пропуску стать залишається невідомою. Фільтри й усі діаграми враховують зазначену стать гостей.
- Перед розгортанням цього оновлення застосуйте міграцію `m261021_000001_add_sex_at_birth_to_guest_vote` командою `php yii migrate`. Старі голоси залишаються без зазначеної статі.

- Семантичну кнопку очищення фільтрів голосів відокремлено від навігаційних посилань, а елементи фільтрації отримали доступні підписи й чисту структуру розмітки.
- Додано колонку `polls_count` у таблиці `tag` для зберігання кількості опитувань, прив'язаних до кожного тегу.
- Лічильник автоматично оновлюється при зміні зв'язків `poll_tag` та при видаленні опитувань.
- Для створення та первинного заповнення колонки використовується SQL-скрипт `db/migrations/add_polls_count_to_tag.sql`.
- Сторінки тегів автоматично редіректять на канонічний піддомен відповідно до мови тегу.
- Canonical-посилання для тегів враховує пагінацію (`/page/N`).
- Додано резерв місця під верхній банер (`top_banner_b`), щоб реклама не спричиняла зміщення макета під час завантаження сторінки.
- Інформаційний блок з описом тегу тепер показується тільки на першій сторінці списку опитувань.
- На сторінках пагінації опис тегу приховано, щоб уникнути дублювання.
- Заголовок сторінки тегів має вигляд «Останні опитування {tag} та думка громадськості | Referendum».
- Слайдер активних опитувань у шапці показує сумарну кількість голосів, включно з голосами гостей.
- Для відображення використовується метод `Poll::getCountPollOptionsVoters()` для підрахунку авторизованих та анонімних користувачів.
- Метаопис тегів містить кількість опитувань за тегом: «Опитування та думки щодо {tag}: беріть участь у {count} захопливих опитуваннях, висловлюйте свої думки, коментуйте актуальні питання, спілкуйтеся з іншими та досліджуйте результати.»
- Усунуто застарілу генерацію метатегів у `PollSearch`, щоб уникнути дублювання.
- Вкладка «Популярне» у бічній панелі сортує опитування за кількістю голосів за останні 7 днів.
- Вкладки «Найновіше» і «Популярне» відображають не більше п'яти опитувань.
- Голосування у всіх шаблонах відправляє форму методом POST, параметр `option` не з'являється в URL.
- Контролер голосування приймає лише POST-запити, а старі GET-посилання переадресовують користувача назад до опитування.
- Віджет списку опитувань підставляє CSRF-токен у форми, щоб POST-голоси з головної не блокувалися перевіркою.
- Прикладові шаблони містять коментарі з нагадуванням додати CSRF-токен під час реального рендеру.
- `robots.txt` тепер віддається без перенаправлення на HTTPS, доступний за обома протоколами.
- Для кожного мовного піддомену (`en`, `ru`, `ua`, `no`, `nz`) налаштовано власну версію `robots.txt` із коректними sitemap-посиланнями.
- Вміст `robots.txt` для мовних піддоменів синхронізований: однакові правила `Disallow` і порожній блок `Allow`.
- Для новозеландського піддомену `nz` синхронізовано правила `robots.txt` із рештою мовних версій та додано посилання на `https://nz.referendum.social/sitemap.xml`.
- В Apache використано прапор `[END]`, щоб після підстановки мовного `robots.txt` запит не оброблявся далі.
- У `.htaccess` консолідовано правила для `robots.txt` та sitemap-файлів, щоб додавання нових мов не вимагало дублювання правил.
- Видалено модальне вікно `registration_info`, оскільки повідомлення дублювало підказки для користувачів.
- Разом із модаллю прибрано рекламний блок, що заважав фокусуватись на формі входу.

## Налаштування оточення

Скопіюйте файл `.env.example` у `.env` та задайте параметри підключення до бази даних. Файл `.env` додається до `.gitignore` і не повинен потрапляти у репозиторій.

## Getting started

To make it easy for you to get started with GitLab, here's a list of recommended next steps.

Already a pro? Just edit this README.md and make it your own. Want to make it easy? [Use the template at the bottom](#editing-this-readme)!

## Add your files

- [ ] [Create](https://docs.gitlab.com/ee/user/project/repository/web_editor.html#create-a-file) or [upload](https://docs.gitlab.com/ee/user/project/repository/web_editor.html#upload-a-file) files
- [ ] [Add files using the command line](https://docs.gitlab.com/ee/gitlab-basics/add-file.html#add-a-file-using-the-command-line) or push an existing Git repository with the following command:

```
cd existing_repo
git remote add origin https://gitlab.com/alex_shcherbyna/referendum-social.git
git branch -M main
git push -uf origin main
```

## Integrate with your tools

- [ ] [Set up project integrations](https://gitlab.com/alex_shcherbyna/referendum-social/-/settings/integrations)

## Collaborate with your team

- [ ] [Invite team members and collaborators](https://docs.gitlab.com/ee/user/project/members/)
- [ ] [Create a new merge request](https://docs.gitlab.com/ee/user/project/merge_requests/creating_merge_requests.html)
- [ ] [Automatically close issues from merge requests](https://docs.gitlab.com/ee/user/project/issues/managing_issues.html#closing-issues-automatically)
- [ ] [Enable merge request approvals](https://docs.gitlab.com/ee/user/project/merge_requests/approvals/)
- [ ] [Automatically merge when pipeline succeeds](https://docs.gitlab.com/ee/user/project/merge_requests/merge_when_pipeline_succeeds.html)

## Test and Deploy

Use the built-in continuous integration in GitLab.

- [ ] [Get started with GitLab CI/CD](https://docs.gitlab.com/ee/ci/quick_start/index.html)
- [ ] [Analyze your code for known vulnerabilities with Static Application Security Testing(SAST)](https://docs.gitlab.com/ee/user/application_security/sast/)
- [ ] [Deploy to Kubernetes, Amazon EC2, or Amazon ECS using Auto Deploy](https://docs.gitlab.com/ee/topics/autodevops/requirements.html)
- [ ] [Use pull-based deployments for improved Kubernetes management](https://docs.gitlab.com/ee/user/clusters/agent/)
- [ ] [Set up protected environments](https://docs.gitlab.com/ee/ci/environments/protected_environments.html)

***

# Editing this README

When you're ready to make this README your own, just edit this file and use the handy template below (or feel free to structure it however you want - this is just a starting point!). Thank you to [makeareadme.com](https://www.makeareadme.com/) for this template.

## Suggestions for a good README
Every project is different, so consider which of these sections apply to yours. The sections used in the template are suggestions for most open source projects. Also keep in mind that while a README can be too long and detailed, too long is better than too short. If you think your README is too long, consider utilizing another form of documentation rather than cutting out information.

## Name
Choose a self-explaining name for your project.

## Description
Let people know what your project can do specifically. Provide context and add a link to any reference visitors might be unfamiliar with. A list of Features or a Background subsection can also be added here. If there are alternatives to your project, this is a good place to list differentiating factors.

## Badges
On some READMEs, you may see small images that convey metadata, such as whether or not all the tests are passing for the project. You can use Shields to add some to your README. Many services also have instructions for adding a badge.

## Visuals
Depending on what you are making, it can be a good idea to include screenshots or even a video (you'll frequently see GIFs rather than actual videos). Tools like ttygif can help, but check out Asciinema for a more sophisticated method.

## Installation
Within a particular ecosystem, there may be a common way of installing things, such as using Yarn, NuGet, or Homebrew. However, consider the possibility that whoever is reading your README is a novice and would like more guidance. Listing specific steps helps remove ambiguity and gets people to using your project as quickly as possible. If it only runs in a specific context like a particular programming language version or operating system or has dependencies that have to be installed manually, also add a Requirements subsection.

## Usage
Use examples liberally, and show the expected output if you can. It's helpful to have inline the smallest example of usage that you can demonstrate, while providing links to more sophisticated examples if they are too long to reasonably include in the README.

## Support
Tell people where they can go to for help. It can be any combination of an issue tracker, a chat room, an email address, etc.

## Roadmap
If you have ideas for releases in the future, it is a good idea to list them in the README.

## Contributing
State if you are open to contributions and what your requirements are for accepting them.

For people who want to make changes to your project, it's helpful to have some documentation on how to get started. Perhaps there is a script that they should run or some environment variables that they need to set. Make these steps explicit. These instructions could also be useful to your future self.

You can also document commands to lint the code or run tests. These steps help to ensure high code quality and reduce the likelihood that the changes inadvertently break something. Having instructions for running tests is especially helpful if it requires external setup, such as starting a Selenium server for testing in a browser.

## Authors and acknowledgment
Show your appreciation to those who have contributed to the project.

## License
For open source projects, say how it is licensed.

## Project status
If you have run out of energy or time for your project, put a note at the top of the README saying that development has slowed down or stopped completely. Someone may choose to fork your project or volunteer to step in as a maintainer or owner, allowing your project to keep going. You can also make an explicit request for maintainers.

## Оновлення лічильника опитувань для тегів

- Додано колонку `polls_count` у таблиці `tag` для зберігання кількості опитувань, прив'язаних до кожного тегу.
- Лічильник автоматично оновлюється при зміні зв'язків `poll_tag` та при видаленні опитувань.
- Для створення та первинного заповнення колонки виконайте SQL-скрипт `db/migrations/add_polls_count_to_tag.sql`.

## Канонічні піддомени для тегів

- Сторінки тегів автоматично редіректять на канонічний піддомен відповідно до мови тегу.
- Canonical-посилання також враховує пагінацію (`/page/N`).

## Зменшення Cumulative Layout Shift

- Додано резерв місця під верхній банер (`top_banner_b`), щоб реклама не спричиняла зміщення макета під час завантаження сторінки.

## Опис тегів лише на першій сторінці

- Інформаційний блок з описом тегу тепер показується тільки на першій сторінці списку опитувань.
- На сторінках пагінації текст приховано, щоб уникнути дублювання.

## Тайтл і опис сторінок тегів

- Заголовок сторінки має вигляд «Останні опитування {tag} та думка громадськості | Referendum».

## Відображення голосів у хедері

- Слайдер активних опитувань у шапці тепер показує сумарну кількість голосів, включно з голосами гостей.
- Для відображення використовується метод `Poll::getCountPollOptionsVoters()`, який підраховує як авторизованих, так і анонімних користувачів.
- Метаопис містить кількість опитувань за тегом: «Опитування та думки щодо {tag}: беріть участь у {count} захопливих опитуваннях, висловлюйте свої думки, коментуйте актуальні питання, спілкуйтеся з іншими та досліджуйте результати.»
- Усунуто застарілу генерацію метатегів у `PollSearch`, щоб уникнути дублювання.

## Популярні опитування у бічній панелі

- Вкладка «Популярне» тепер сортує опитування за кількістю голосів за останні 7 днів, а не за рейтингом.
- Обидві вкладки («Найновіше» і «Популярне») відображають не більше п'яти опитувань, щоб не перевантажувати користувача списком.

## Голосування лише через POST

- Кнопки голосування у всіх шаблонах тепер відправляють форму методом POST, тому параметр `option` більше не з'являється в URL.
- Контролер голосування приймає лише POST-запити; старі GET-посилання переадресовують користувача назад до опитування без повторного голосу.
- Віджет списку опитувань підставляє CSRF-токен у форми, щоб POST-голоси з головної сторінки не блокувалися перевіркою безпеки.
- Прикладові шаблони містять коментарі з нагадуванням додати CSRF-токен під час реального рендеру.

## Доступ до robots.txt і llms.txt

- Файл `robots.txt` тепер віддається без перенаправлення на HTTPS, тому доступний за обома протоколами: `http://` і `https://`.
- Для кожного мовного піддомену (`en`, `ru`, `ua`, `no`, `nz`) налаштовано власну версію `robots.txt` із коректними посиланнями на sitemap-файли саме цього домену.
- Новозеландський піддомен (`nz`) тепер використовує ту саму структуру `robots.txt`, що й інші мовні піддомени, включно з посиланням на `https://nz.referendum.social/sitemap.xml`.
- Вміст `robots.txt` для мовних піддоменів синхронізований: однакові правила `Disallow` і порожній блок `Allow` гарантують узгоджені вимоги для ботів, а URL карт сайту містять відповідний домен.
- В Apache використано прапор `[END]`, щоб після підстановки мовного `robots.txt` запит більше не оброблявся та не потрапляв у головне правило Yii.
- Кореневий домен `referendum.social` продовжує використовувати базові `robots.txt` і `llms.txt`, а вибір потрібного файлу виконується через окремі правила в `.htaccess`.
- Файл `llms.txt` віддається за тією самою схемою, що й `robots.txt`: для мовних піддоменів (`en`, `ru`, `ua`, `no`, `nz`) використовується відповідний файл `robots/llms.<locale>.txt`, а для основного домену — кореневий `llms.txt`.
- У `.htaccess` консолідовано правила для `robots.txt` та sitemap-файлів: локаль тепер зчитується зі змінної оточення `%1`, тож додавання нових мов зводиться до оновлення одного регулярного виразу.

## Прибирання дубльованого модального вікна реєстрації

- Видалено модальне вікно `registration_info`, оскільки повідомлення дублювало вже наявні підказки для користувачів.
- Разом із модаллю прибрано рекламний блок, що заважав фокусуватись на формі входу.

<!-- Статистика лендінгу навмисно рахується поза вебзапитом, щоб не навантажувати головну сторінку. -->
## Оновлення статистики головної сторінки

Додайте до `crontab` періодичний запуск (наприклад, кожні 15 хвилин):

```cron
*/15 * * * * cd /path/to/referendum && php yii statistics/refresh >/dev/null 2>&1
```

Команда одним записом оновлює спільний файловий кеш із загальними показниками для основного домену та окремими показниками для кожного мовного піддомену. Окрема таблиця та міграція для цього не потрібні; до першого успішного запуску інфографіка безпечно показує нульові значення.

Показники охоплюють користувачів, опитування, голоси й опубліковані коментарі (включно з гостьовими та відповідями). Добовий приріст рахується за останні 24 години; нульовий приріст не відображається. Мова коментаря визначається мовою його опитування. Після додавання картки коментарів запустіть `php yii statistics/refresh` або дочекайтеся cron: до оновлення старого кешу нова картка показує 0.

## Скрипти головної сторінки

Перед використанням поля **Scripts** у розділі **SEO-текст головної сторінки** виконайте міграції з кореня проєкту:

```sh
php yii migrate
```

Міграція `m261208_000001_add_main_page_scripts` додає текстове поле `scripts` до наявної таблиці `main_page_seo_text`.
Для потрібного домену вставте повний HTML-код із тегами `<script>` у поле Scripts і збережіть. Код виводиться в `<head>` лише на першій сторінці головної цього домену. Він не успадковується іншими піддоменами та не додається на пагінацію чи сторінки опитувань. Порожнє поле прибирає скрипти. Запис із заповненим лише полем Scripts також зберігається.

## PNG результатів за регіонами

У перегляді та редагуванні опитування адміністратор має кнопки **Створити PNG / Оновити PNG**, **Відкрити PNG** та **Видалити файл PNG**. Генерація і видалення виконуються лише POST-запитами з перевіркою адміністратора та CSRF. Видалення фізично прибирає файл із сервера; уже завантажені користувачами копії залишаються в них.

Потрібні PHP GD із FreeType та право PHP створювати файли в `frontend/web/uploads/poll-regions`. Використовуються наявні TTF-шрифти Arimo. Python, нові таблиці й міграції не потрібні. За відсутності GD адмінка повідомляє, що треба ввімкнути. Папку з PNG потрібно зберігати під час розгортань і включити до резервних копій завантажених файлів.

PNG є знімком: нові голоси потраплять до нього лише після повторної генерації. Країна визначається за мовою опитування, а не доменом адмінки. Показано лише регіони цієї країни з голосами, за абеткою; відсотки розраховано від суми відповідей у кожному регіоні. Дані отримуються через наявні регіональні фільтри, включно з гостьовими голосами. Голоси без визначеного регіону не включено. За відсутності даних старий PNG не перезаписується: його можна видалити окремою кнопкою.

На публічній сторінці файл показано після статистичного тексту та перед FAQ на всю ширину контейнера. Генератор не запускається під час перегляду сторінки. Розміри зображення задані наперед, завантаження відкладене. PNG містить назву, смуги відповідей, шкалу відсотків, легенду, джерело та час UTC.

### Підписи PNG у статистичному тексті

У HTML-режимі статичного тексту можна вставити зображення після блоку методології:

```html
<img src="@poll_image" alt="Результати опитування @title" title="Власний SEO-підпис: @title">
```

Система підставить файл відповідного опитування, його розміри й адаптивний стиль. `alt` і `title` редагуються у цьому HTML; доступні змінні статистичного тексту. Якщо PNG немає, елемент прибирається. Інші картинки не змінюються. За наявності цього елемента автоматична картинка перед FAQ не дублюється; без нього працює попереднє автоматичне розміщення. Нових полів бази даних немає.

PNG тепер включає логотип, SEO-title опитування (або стандартну назву за відсутності SEO-title), локалізовану країну, секції регіонів, статі й віку, підпис останнього оновлення UTC та джерело. Усі секції обмежені країною мовної версії; кожна смуга рахується від голосів відповідної групи. Вікові інтервали й стать беруться з наявних довідників та фільтрів. Групи без голосів не додаються до PNG. Якщо вся секція порожня, її заголовок також не виводиться. Примітку «Лише голоси з визначеним регіоном» прибрано. Щоб змінити вже створене зображення, натисніть **Оновити PNG**.

`alt` і `title` підтримують усі загальні змінні статистичного тексту (наприклад, `@title`, `@votes_total`, `@month`, `@most_active_region`, `@options_titles`). Значення, що містять HTML (`@tags`, `@options_list` та інші списки), у підписах перетворюються на звичайний текст. HTML-сутності декодуються перед остаточним екрануванням атрибута, тому лапки й амперсанди відображаються коректно. Це не змінює HTML списків у самому статистичному тексті. Змінні конкретного рядка `@option_*` мають контекст лише всередині шаблону рядка таблиці; для всієї картинки використовуйте загальні змінні.

### Незмінна адреса PNG

Посилання на знімки мають вигляд `/uploads/poll-regions/234.png`, без параметра версії. Повторна генерація спочатку створює тимчасовий PNG і лише після успіху атомарно замінює старий файл за тією самою адресою. Окремі старі версії не накопичуються.

Файл `frontend/web/uploads/poll-regions/.htaccess` необхідно розгорнути разом із кодом навіть тоді, коли папка завантажень зберігається окремо. Він вимикає успадкований строк кешу для знімків і задає `Cache-Control: no-cache, must-revalidate`, щоб браузер перевіряв оновлення. Для nginx відповідне правило наведене у `vagrant/nginx/app.conf`. Уже закешовану раніше відповідь із тижневим строком може знадобитися один раз оновити без кешу; новий заголовок не може змінити відповідь, яка вже зберігається у браузері.
