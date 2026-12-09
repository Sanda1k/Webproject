<?php

declare(strict_types=1);

require __DIR__ . '/server/auth.php';

header('Content-Type: text/html; charset=utf-8');
header('Cache-Control: no-store');

$method = $_SERVER['REQUEST_METHOD'];
$error = '';
$user = null;
$csrf = '';

try {
    startLoginSession();

    if ($method === 'POST') {
        $action = $_POST['action'] ?? '';

        if (!checkFormToken($_POST['csrf'] ?? null)) {
            http_response_code(403);
            $error = 'Форма устарела. Обновите страницу и повторите действие.';
        } elseif ($action === 'logout') {
            logoutUser();
            header('Location: index.php', true, 303);
            exit;
        } elseif ($action === 'login') {
            $login = $_POST['login'] ?? '';
            $password = $_POST['password'] ?? '';

            if (is_string($login) && is_string($password)
                && preg_match('/\A[a-z0-9_-]{3,32}\z/i', trim($login))
                && strlen($password) >= 12 && strlen($password) <= 72 && !str_contains($password, "\0")
                && loginUser(trim($login), $password)) {
                header('Location: index.php', true, 303);
                exit;
            }

            http_response_code(401);
            $error = 'Неверный логин или пароль.';
        } else {
            http_response_code(400);
            $error = 'Неизвестное действие формы.';
        }
    } elseif ($method !== 'GET' && $method !== 'HEAD') {
        header('Allow: GET, HEAD, POST');
        http_response_code(405);
        $error = 'Этот метод не поддерживается.';
    }

    $user = $_SESSION['user'] ?? null;
    $csrf = $_SESSION['csrf'];
} catch (Throwable $failure) {
    error_log('Gastro Chef auth: ' . $failure->getMessage());
    http_response_code(500);
    $error = 'Сервис входа недоступен. Проверьте конфигурацию и терминал PHP.';
}

function escape(string $value): string
{
    return htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}
?>
<!DOCTYPE html>
<html lang="ru">
  <head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Gastro Chef — сервис доставки здорового питания</title>
    <link rel="stylesheet" href="css/style.css">
    <script src="scripts/script.js" defer></script>
  </head>
  <body class="page">

    <!-- Верхний ярус: логотип -->
    <header class="header">
      <div class="container header__container">
        <a class="header__logo-link" href="index.php">
          <span class="header__logo-title">GastroChef</span>
          <span class="header__logo-subtitle">healthy ration</span>
        </a>
      </div>
    </header>

    <!-- Нижний ярус: навигация и статус аккаунта -->
    <div class="sticky-nav">
      <div class="container sticky-nav__container">
        <nav class="sticky-nav__nav" aria-label="Основная навигация">
          <ul class="sticky-nav__list">
            <li class="sticky-nav__item">
              <a class="sticky-nav__link" href="#programs">Программы питания</a>
            </li>
            <li class="sticky-nav__item">
              <a class="sticky-nav__link" href="#lunches">Бизнес-ланчи</a>
            </li>
            <li class="sticky-nav__item">
              <a class="sticky-nav__link" href="#shop">Gastro Shop</a>
            </li>
            <li class="sticky-nav__item">
              <a class="sticky-nav__link" href="#about">О нас</a>
            </li>
            <li class="sticky-nav__item">
              <a class="sticky-nav__link" href="#blog">Блог</a>
            </li>
          </ul>
        </nav>

        <div class="sticky-nav__actions">
          <div class="lang-switcher" role="group" aria-label="Выбор языка">
            <button class="lang-switcher__button lang-switcher__button--active" type="button">RU</button>
            <button class="lang-switcher__button" type="button">UA</button>
            <button class="lang-switcher__button" type="button">EN</button>
          </div>

          <a class="sticky-nav__phone" href="tel:+380689494919">+38 (068) 949-49-19</a>

          <?php if ($user !== null): ?>
            <div class="auth-bar">
              <span class="auth-bar__name" id="account-name"><?= escape($user['name']) ?></span>
              <form class="auth-bar__form" method="post">
                <input type="hidden" name="action" value="logout">
                <input type="hidden" name="csrf" value="<?= escape($csrf) ?>">
                <button class="button button--secondary auth-bar__logout" type="submit">Выйти</button>
              </form>
            </div>
          <?php else: ?>
            <a class="button button--primary auth-bar__login-link" href="#login-block">Войти</a>
          <?php endif; ?>
        </div>
      </div>
    </div>

    <main class="main">

      <?php if ($error !== ''): ?>
        <div class="container">
          <p class="auth-banner-error" role="alert"><?= escape($error) ?></p>
        </div>
      <?php endif; ?>

      <!-- Hero-блок -->
      <section class="hero" id="hero">
        <div class="container hero__container">
          <div class="hero__offer">
            <h1 class="hero__title">Сервис правильного питания Gastro Chef</h1>
            <p class="hero__subtitle">Худей быстро или выбери программу под свои цели!</p>

            <div class="hero__card">
              <h2 class="hero__card-title">Detox программа — вкусное очищение организма</h2>
              <p class="hero__card-text">8 бутылочек натуральных смузи и фрешей.</p>
              <p class="hero__card-price">Пробный день всего: <strong class="hero__price-val">427 грн</strong></p>
              <a class="button button--primary hero__order-button" href="<?= $user !== null ? '#member-block' : '#login-block' ?>">
                <?= $user !== null ? 'Заказать' : 'Войти для заказа' ?>
              </a>
            </div>

            <div class="hero__filters">
              <span class="visually-hidden">Фильтры программ питания</span>
              <ul class="hero__filter-list">
                <li class="hero__filter-item">
                  <button class="filter-badge filter-badge--active" type="button">Программы 800 - 2400 ккал</button>
                </li>
                <li class="hero__filter-item">
                  <button class="filter-badge" type="button">Fish</button>
                </li>
                <li class="hero__filter-item">
                  <button class="filter-badge" type="button">Veggie</button>
                </li>
                <li class="hero__filter-item">
                  <button class="filter-badge" type="button">Detox</button>
                </li>
                <li class="hero__filter-item">
                  <button class="filter-badge" type="button">Keto</button>
                </li>
                <li class="hero__filter-item">
                  <button class="filter-badge" type="button">5 стол</button>
                </li>
              </ul>
            </div>
          </div>

          <div class="hero__media">
            <div class="hero__circle-bg">
              <img class="hero__image" src="assets/images/dish-example.jpg" alt="Свежие смузи и рацион правильного питания Gastro Chef" width="460" height="460">
            </div>
          </div>
        </div>
      </section>

      <!-- Направления рационов (загружаются из data/categories.json) -->
      <section class="categories" id="categories" aria-labelledby="categories-title">
        <div class="container">
          <h2 class="categories__title section-title" id="categories-title">Направления питания</h2>

          <ul class="categories__list" data-categories-list></ul>

          <div class="categories__state">
            <p class="categories__status" role="status" data-categories-status></p>
            <button class="button button--secondary" type="button" data-categories-retry hidden>Повторить</button>
          </div>

          <noscript>
            <p class="categories__status">Направления питания загружаются с помощью JavaScript. Включите его в браузере.</p>
          </noscript>

          <template id="category-card-template">
            <li class="category-card">
              <span class="category-card__icon-wrap" aria-hidden="true">
                <img class="category-card__icon" src="assets/images/icon/kcal.png" alt="" width="72" height="72">
              </span>
              <h3 class="category-card__title"></h3>
              <p class="category-card__text"></p>
            </li>
          </template>
        </div>
      </section>

      <!-- Преимущества сервиса -->
      <section class="advantages" id="advantages">
        <div class="container">
          <h2 class="advantages__title section-title">Почему выбирают Gastro Chef</h2>
          <ul class="advantages__list">
            <li class="advantages__item">
              <h3 class="advantages__item-title">Бережём природу</h3>
              <p class="advantages__item-text">Эко-тара и биоразлагаемые приборы в каждом заказе.</p>
            </li>
            <li class="advantages__item">
              <h3 class="advantages__item-title">Разнообразное меню</h3>
              <p class="advantages__item-text">28 дней без повторения, более 300 авторских блюд.</p>
            </li>
            <li class="advantages__item">
              <h3 class="advantages__item-title">Гибкая настройка</h3>
              <p class="advantages__item-text">Бесплатно заменяем блюда и нежелательные ингредиенты.</p>
            </li>
            <li class="advantages__item">
              <h3 class="advantages__item-title">Свежесть приготовления</h3>
              <p class="advantages__item-text">Готовим ночью, упаковываем и сразу отправляем вам.</p>
            </li>
            <li class="advantages__item">
              <h3 class="advantages__item-title">Бесплатная доставка</h3>
              <p class="advantages__item-text">Ежедневная удобная доставка курьером с 6:00 до 10:00 утра.</p>
            </li>
            <li class="advantages__item">
              <h3 class="advantages__item-title">Экономия времени</h3>
              <p class="advantages__item-text">Сохраняем вашу энергию и освобождаем до 14 часов в неделю от готовки.</p>
            </li>
          </ul>
        </div>
      </section>

      <!-- Каталог программ -->
      <section class="programs" id="programs">
        <div class="container">
          <h2 class="programs__title section-title">Программы питания</h2>

          <div class="programs__tabs">
            <button class="programs__tab programs__tab--active" type="button">Программы питания</button>
            <button class="programs__tab" type="button">Специальные программы</button>
          </div>

          <ul class="programs__calories-nav">
            <li class="programs__calories-item">
              <button class="programs__calories-btn" type="button" aria-pressed="false" data-tariff="express">EXPRESS FIT (800 ккал)</button>
            </li>
            <li class="programs__calories-item">
              <button class="programs__calories-btn" type="button" aria-pressed="false" data-tariff="slim">SLIM (1000 ккал)</button>
            </li>
            <li class="programs__calories-item">
              <button class="programs__calories-btn programs__calories-btn--active" type="button" aria-pressed="true" data-tariff="fitness">FITNESS (1300 ккал)</button>
            </li>
            <li class="programs__calories-item">
              <button class="programs__calories-btn" type="button" aria-pressed="false" data-tariff="balance">BALANCE (1600 ккал)</button>
            </li>
            <li class="programs__calories-item">
              <button class="programs__calories-btn" type="button" aria-pressed="false" data-tariff="balance-plus">BALANCE + (1800 ккал)</button>
            </li>
            <li class="programs__calories-item">
              <button class="programs__calories-btn" type="button" aria-pressed="false" data-tariff="strong">STRONG (2000 ккал)</button>
            </li>
            <li class="programs__calories-item">
              <button class="programs__calories-btn" type="button" aria-pressed="false" data-tariff="maxi">MAXI FIT (2400 ккал)</button>
            </li>
          </ul>

          <article class="tariff-card" data-tariff-card>
            <header class="tariff-card__header">
              <h3 class="tariff-card__title" data-tariff-title>Тариф FITNESS — 1300 ккал</h3>
              <p class="tariff-card__description" data-tariff-description>Программа здорового питания Fitness. Идеально для снижения веса, повышения энергии и сил при сидячем образе жизни.</p>
            </header>

            <div class="tariff-card__details">
              <div class="tariff-card__prices">
                <h4 class="tariff-card__subtitle">Стоимость рациона:</h4>
                <ul class="tariff-card__price-list">
                  <li class="tariff-card__price-item">Тестовый день: <strong data-tariff-price>387 грн</strong></li>
                  <li class="tariff-card__price-item">1 день: <strong data-tariff-price>510 грн</strong></li>
                  <li class="tariff-card__price-item">от 7 дней: <strong data-tariff-price>490 грн/день</strong></li>
                  <li class="tariff-card__price-item">от 14 дней: <strong data-tariff-price>470 грн/день</strong></li>
                  <li class="tariff-card__price-item">от 30 дней: <strong data-tariff-price>445 грн/день</strong></li>
                  <li class="tariff-card__price-item">Завтрак и ужин: <strong data-tariff-price>433 грн</strong> (-15%)</li>
                </ul>
              </div>

              <div class="tariff-card__schedule">
                <h4 class="tariff-card__subtitle">Пример меню на Понедельник (общий для всех тарифов):</h4>
                <ul class="tariff-card__schedule-list">
                  <li class="tariff-card__schedule-item">
                    <span class="tariff-card__meal-time">Завтрак (7:00 - 9:00):</span>
                    <span class="tariff-card__meal-name">Фриттата с сыром и кабачками — 170 г</span>
                  </li>
                  <li class="tariff-card__schedule-item">
                    <span class="tariff-card__meal-time">2-й завтрак (10:00 - 12:00):</span>
                    <span class="tariff-card__meal-name">Фермерский йогурт (200 г), печенье из орехов (2 шт)</span>
                  </li>
                  <li class="tariff-card__schedule-item">
                    <span class="tariff-card__meal-time">Обед (13:00 - 15:00):</span>
                    <span class="tariff-card__meal-name">Люля-кебаб из индейки (100 г), летний салат (100 г)</span>
                  </li>
                  <li class="tariff-card__schedule-item">
                    <span class="tariff-card__meal-time">Полдник (16:00 - 17:30):</span>
                    <span class="tariff-card__meal-name">Творожное суфле с какао и вишней — 100 г</span>
                  </li>
                  <li class="tariff-card__schedule-item">
                    <span class="tariff-card__meal-time">Ужин (19:00 - 20:00):</span>
                    <span class="tariff-card__meal-name">Рыбный терин (100 г), овощи гриль (150 г)</span>
                  </li>
                </ul>
              </div>
            </div>

            <footer class="tariff-card__footer">
              <a class="button button--primary tariff-card__button" href="<?= $user !== null ? '#member-block' : '#login-block' ?>">
                <?= $user !== null ? 'Заказать программу' : 'Войти для заказа' ?>
              </a>
            </footer>
          </article>
        </div>
      </section>

      <!-- О компании и основателе -->
      <section class="about" id="about">
        <div class="container about__container">
          <h2 class="about__title section-title">О сервисе и нашей команде</h2>

          <div class="about__grid">
            <article class="about__card">
              <h3 class="about__subtitle">Здравствуйте! Меня зовут Кобылинский Кирилл, и я основатель GastroChef</h3>
              <p class="about__text">Я Мастер Спорта Украины по тяжёлой атлетике, состоял в сборной Украины. Имею высшее образование НУФВСУ, в прошлом профессиональный фитнес-тренер.</p>
              <a class="button button--secondary about__link" href="https://instagram.com" target="_blank" rel="noopener noreferrer">Мой инстаграм</a>
            </article>

            <article class="about__card">
              <h3 class="about__subtitle">История GastroChef началась более 6-ти лет назад</h3>
              <p class="about__text">Долгое время я наблюдал, как людям не хватает времени для правильного и здорового питания. Вместе с профессиональным диетологом мы разработали рационы с точным подсчетом калорий и балансом БЖУ для любых жизненных целей.</p>
            </article>

            <article class="about__card">
              <h3 class="about__subtitle">«GastroChef — легко для занятых»</h3>
              <p class="about__text">Все продукты закупаются исключительно с сертификатами качества от проверенных поставщиков. Рационы готовятся на современной кухне ночью перед утренним выездом к вам, сохраняя максимум пользы и свежести!</p>
            </article>
          </div>
        </div>
      </section>

      <!-- Фото блюд -->
      <section class="gallery" id="gallery">
        <div class="container">
          <h2 class="gallery__title section-title">Фото блюд</h2>
          <figure class="gallery__item">
            <img class="gallery__image" src="assets/images/dish-example.jpg" alt="Свежеприготовленное филе индейки с овощами гриль и салатом Gastro Chef" width="600" height="400">
            <figcaption class="gallery__caption">Пример готового рациона: сбалансированное горячее блюдо со свежими овощами</figcaption>
          </figure>
        </div>
      </section>

      <!-- Закрытый блок заказа (только после входа) / Форма входа для гостя + FAQ -->
      <div class="order-faq-layout">
        <div class="container order-faq-layout__container">

          <?php if ($user !== null): ?>
            <!-- Закрытый блок для вошедшего пользователя -->
            <section class="order-form-section order-form-section--member" id="member-block">
              <h2 class="order-form-section__title">Оформить заказ</h2>
              <p class="order-form-section__description">Вы вошли как <strong><?= escape($user['name']) ?></strong>. Оформите заявку на доставку рациона онлайн.</p>

              <form class="order-form" action="/api/orders" method="post" novalidate data-order-form>
                <div class="order-form__field" data-field>
                  <label class="order-form__label" for="client-name">Имя</label>
                  <input
                    class="order-form__input"
                    type="text"
                    id="client-name"
                    name="name"
                    value="<?= escape($user['name']) ?>"
                    placeholder="Иван"
                    autocomplete="name"
                    required
                    minlength="2"
                    maxlength="50"
                    aria-describedby="client-name-error"
                  >
                  <p class="order-form__error" id="client-name-error" data-error></p>
                </div>

                <div class="order-form__field" data-field>
                  <label class="order-form__label" for="client-phone">Номер телефона</label>
                  <input
                    class="order-form__input"
                    type="tel"
                    id="client-phone"
                    name="phone"
                    placeholder="+38 (097) 214-06-32"
                    autocomplete="tel"
                    required
                    pattern="^\+?[0-9\s\-\(\)]{10,22}$"
                    aria-describedby="client-phone-hint client-phone-error"
                  >
                  <p class="order-form__hint" id="client-phone-hint">От 10 до 15 цифр (можно использовать +, пробелы, скобки и дефисы)</p>
                  <p class="order-form__error" id="client-phone-error" data-error></p>
                </div>

                <div class="order-form__field" data-field>
                  <label class="order-form__label" for="order-program">Программа питания</label>
                  <select
                    class="order-form__input"
                    id="order-program"
                    name="program"
                    required
                    disabled
                    aria-describedby="order-program-status order-program-error"
                    data-order-program
                  >
                    <option value="">Загружаем программы…</option>
                  </select>
                  <p class="order-form__hint" id="order-program-status" role="status" data-order-program-status></p>
                  <p class="order-form__error" id="order-program-error" data-error></p>
                </div>

                <div class="order-form__field" data-field>
                  <label class="order-form__label" for="order-date">Дата начала доставки</label>
                  <input
                    class="order-form__input"
                    type="date"
                    id="order-date"
                    name="start_date"
                    required
                    aria-describedby="order-date-error"
                  >
                  <p class="order-form__error" id="order-date-error" data-error></p>
                </div>

                <div class="order-form__field" data-field>
                  <label class="order-form__label" for="order-days">Количество дней (от 1 до 30)</label>
                  <input
                    class="order-form__input"
                    type="number"
                    id="order-days"
                    name="days"
                    value="7"
                    min="1"
                    max="30"
                    step="1"
                    inputmode="numeric"
                    required
                    aria-describedby="order-days-error"
                  >
                  <p class="order-form__error" id="order-days-error" data-error></p>
                </div>

                <fieldset class="order-form__fieldset">
                  <legend class="order-form__legend">Дополнительные опции</legend>

                  <div class="order-form__field" data-field>
                    <div class="order-form__checkbox-group">
                      <input class="order-form__checkbox" type="checkbox" id="test-day" name="test_day" value="discount_30">
                      <label class="order-form__checkbox-label" for="test-day">Тест-день! Получить скидку -30%?</label>
                    </div>
                  </div>

                  <div class="order-form__field" data-field>
                    <div class="order-form__checkbox-group">
                      <input
                        class="order-form__checkbox"
                        type="checkbox"
                        id="terms"
                        name="terms_agreed"
                        required
                        aria-describedby="terms-error"
                      >
                      <label class="order-form__checkbox-label" for="terms">Согласен с условиями сотрудничества</label>
                    </div>
                    <p class="order-form__error" id="terms-error" data-error></p>
                  </div>
                </fieldset>

                <div class="order-form__actions">
                  <button class="button button--secondary order-form__btn" type="reset">Очистить</button>
                  <button class="button button--primary order-form__btn" type="submit">Онлайн заказ</button>
                </div>

                <p class="order-form__status" role="status" data-order-status></p>
              </form>

              <div class="order-form__result" hidden data-order-result>
                <h3 class="order-form__result-title">Данные заявки (JSON)</h3>
                <pre class="order-form__result-code" data-order-json></pre>
              </div>
            </section>
          <?php else: ?>
            <!-- Форма входа для гостя (закрытого блока заказа в HTML нет) -->
            <section class="order-form-section" id="login-block">
              <h2 class="order-form-section__title">Вход в личный кабинет</h2>
              <p class="order-form-section__description">Оформление онлайн-заказа доступно после входа. Войдите под учётным аккаунтом.</p>

              <form class="order-form" method="post">
                <input type="hidden" name="action" value="login">
                <input type="hidden" name="csrf" value="<?= escape($csrf) ?>">

                <div class="order-form__field">
                  <label class="order-form__label" for="login-input">Логин</label>
                  <input
                    class="order-form__input"
                    type="text"
                    id="login-input"
                    name="login"
                    placeholder="student08"
                    autocomplete="username"
                    maxlength="32"
                    required
                  >
                </div>

                <div class="order-form__field">
                  <label class="order-form__label" for="password-input">Пароль</label>
                  <input
                    class="order-form__input"
                    type="password"
                    id="password-input"
                    name="password"
                    autocomplete="current-password"
                    maxlength="72"
                    required
                  >
                </div>

                <div class="order-form__actions">
                  <button class="button button--primary order-form__btn" type="submit">Войти</button>
                </div>
              </form>
            </section>
          <?php endif; ?>

          <!-- Часто задаваемые вопросы -->
          <section class="faq" id="faq">
            <h2 class="faq__title">Часто задаваемые вопросы</h2>

            <div class="faq__search">
              <label class="faq__search-label" for="faq-search">Поиск по вопросам</label>
              <input
                class="faq__search-input"
                type="search"
                id="faq-search"
                placeholder="Например: доставка, аллергия, заморозка..."
                autocomplete="off"
                data-faq-search
              >
              <p class="faq__status" role="status" data-faq-status></p>
            </div>

            <div class="faq__list">
              <details class="faq__item" data-faq-item>
                <summary class="faq__question">Как осуществляется доставка правильного питания?</summary>
                <p class="faq__answer">Ежедневная бесплатная доставка осуществляется нашей собственной курьерской службой в удобный утренний интервал с 6:00 до 10:00 утра прямо к вашей двери или в офис.</p>
              </details>
              <details class="faq__item" data-faq-item>
                <summary class="faq__question">Можно ли менять время доставки / место?</summary>
                <p class="faq__answer">Да, вы можете предупредить менеджера об изменении адреса или времени доставки за 12 часов до планируемого выезда курьера через любой удобный мессенджер.</p>
              </details>
              <details class="faq__item" data-faq-item>
                <summary class="faq__question">Как и в чем приезжает еда?</summary>
                <p class="faq__answer">Все блюда доставляются в герметичных пищевых эко-контейнерах с маркировкой приемов пищи, готовых к безопасному разогреву в микроволновой печи.</p>
              </details>
              <details class="faq__item" data-faq-item>
                <summary class="faq__question">Когда вы готовите?</summary>
                <p class="faq__answer">Мы готовим рационы ночью непосредственно перед утренней отправкой, поэтому вы получаете максимально свежие блюда с сохранением всех полезных нутриентов.</p>
              </details>
              <details class="faq__item" data-faq-item>
                <summary class="faq__question">Какие продукты вы используете?</summary>
                <p class="faq__answer">Мы используем исключительно свежие сертифицированные продукты от проверенных поставщиков: фермерское мясо и рыбу, свежие овощи без сахара и химических консервантов.</p>
              </details>
              <details class="faq__item" data-faq-item>
                <summary class="faq__question">Я буду есть одно и то же?</summary>
                <p class="faq__answer">Нет, наша программа питания рассчитана на 28 дней без повторения и насчитывает свыше 300 авторских рецептов от шеф-повара и нутрициолога.</p>
              </details>
              <details class="faq__item" data-faq-item>
                <summary class="faq__question">У меня аллергия и непереносимость определенных продуктов?</summary>
                <p class="faq__answer">Мы бесплатно заменяем любые ингредиенты и блюда с учетом ваших индивидуальных аллергий, непереносимости лактозы или глютена и личных вкусовых предпочтений.</p>
              </details>
              <details class="faq__item" data-faq-item>
                <summary class="faq__question">Можно ли замораживать программу?</summary>
                <p class="faq__answer">Да, вы можете бесплатно приостановить доставку рациона на период командировки или отпуска, просто предупредив менеджера за сутки.</p>
              </details>
            </div>
          </section>

        </div>
      </div>

      <!-- Видимые компактные заглушки будущих разделов -->
      <section class="placeholder-section" id="lunches">
        <div class="container">
          <h2 class="placeholder-section__title">Бизнес-ланчи</h2>
          <p class="placeholder-section__text">Раздел находится в разработке. Скоро здесь появится меню корпоративного питания.</p>
        </div>
      </section>

      <section class="placeholder-section" id="shop">
        <div class="container">
          <h2 class="placeholder-section__title">Gastro Shop</h2>
          <p class="placeholder-section__text">Раздел находится в разработке. Скоро здесь появится фирменная эко-продукция и десерты без сахара.</p>
        </div>
      </section>

      <section class="placeholder-section" id="blog">
        <div class="container">
          <h2 class="placeholder-section__title">Блог</h2>
          <p class="placeholder-section__text">Раздел находится в разработке. Полезные статьи о нутрициологии и здоровом образе жизни появятся позже.</p>
        </div>
      </section>

      <section class="placeholder-section" id="terms-page">
        <div class="container">
          <h2 class="placeholder-section__title">Условия сотрудничества</h2>
          <p class="placeholder-section__text">Раздел находится в разработке. Подробный регламент доставки и оплаты будет опубликован в ближайшее время.</p>
        </div>
      </section>

    </main>

    <!-- Подвал сайта -->
    <footer class="footer">
      <div class="container footer__container">
        <div class="footer__brand">
          <p class="footer__logo-title">GastroChef</p>
          <p class="footer__logo-subtitle">сервис здорового питания</p>
        </div>

        <nav class="footer__nav" aria-label="Служебная навигация">
          <ul class="footer__nav-list">
            <li class="footer__nav-item"><a class="footer__nav-link" href="#programs">Программы питания</a></li>
            <li class="footer__nav-item"><a class="footer__nav-link" href="#about">О нас</a></li>
            <li class="footer__nav-item"><a class="footer__nav-link" href="#lunches">Бизнес-ланчи</a></li>
            <li class="footer__nav-item"><a class="footer__nav-link" href="#shop">Gastro Shop</a></li>
            <li class="footer__nav-item"><a class="footer__nav-link" href="#blog">Блог</a></li>
            <li class="footer__nav-item"><a class="footer__nav-link" href="#terms-page">Условия</a></li>
            <li class="footer__nav-item"><a class="footer__nav-link" href="#faq">FAQ</a></li>
          </ul>
        </nav>

        <address class="footer__contacts">
          <p class="footer__phone-wrap">
            <a class="footer__phone" href="tel:+380689494919">+38 (068) 949 - 49 - 19</a>
          </p>
          <ul class="footer__socials">
            <li class="footer__socials-item"><a class="footer__socials-link" href="https://instagram.com" target="_blank" rel="noopener noreferrer">Instagram</a></li>
            <li class="footer__socials-item"><a class="footer__socials-link" href="https://facebook.com" target="_blank" rel="noopener noreferrer">Facebook</a></li>
            <li class="footer__socials-item"><a class="footer__socials-link" href="https://viber.com" target="_blank" rel="noopener noreferrer">Viber</a></li>
            <li class="footer__socials-item"><a class="footer__socials-link" href="https://t.me" target="_blank" rel="noopener noreferrer">Telegram</a></li>
          </ul>
        </address>
      </div>
    </footer>

  </body>
</html>