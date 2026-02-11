<?php

$wp_services = null;
$wp_loaded = false;

function get_wordpress_services() {

  if (function_exists('curl_init')) {
    $ch = curl_init();
    curl_setopt($ch, CURLOPT_URL, 'http://localhost:8080/wp/wp-json/wp/v2/services?per_page=100');
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_TIMEOUT, 5);
    curl_setopt($ch, CURLOPT_CONNECTTIMEOUT, 5);

    $response = curl_exec($ch);
    $http_code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);

    if ($http_code == 200 && !empty($response)) {
      $data = json_decode($response, true);
      if (is_array($data) && count($data) > 0) {
        return $data;
      }
    }
  }

  if (file_exists(__DIR__ . '/wp/wp-load.php')) {
    @require_once __DIR__ . '/wp/wp-load.php';

    if (function_exists('get_posts')) {
      $services = get_posts([
        'post_type' => 'service',
        'posts_per_page' => 100,
        'post_status' => 'publish',
      ]);

      if (!empty($services)) {
        $result = [];
        foreach ($services as $post) {
          $meta = [];
          foreach (['price', 'tags', 'rating', 'service_group', 'demo'] as $key) {
            $value = get_post_meta($post->ID, $key, true);
            if ($value !== '') {
              $meta[$key] = $value;
            }
          }

          $categories = [];
          if (function_exists('wp_get_post_terms')) {
            $terms = wp_get_post_terms($post->ID, 'service_category', ['fields' => 'names']);
            if (!is_wp_error($terms) && !empty($terms)) {
              $categories = $terms;
            }
          }

          $item = [
            'id' => $post->ID,
            'title' => ['rendered' => $post->post_title],
            'content' => ['rendered' => $post->post_content],
            'modified' => $post->post_modified,
            'meta' => $meta,
            'categories' => !empty($categories) ? $categories : [],
          ];

          if (!empty($categories)) {
            $cat_ids = [];
            $category_terms = wp_get_post_terms($post->ID, 'service_category');
            if (!is_wp_error($category_terms)) {
              foreach ($category_terms as $term) {
                $cat_ids[] = $term->term_id;
              }
            }
            if (!empty($cat_ids)) {
              $item['service_category'] = $cat_ids;
            }
          }

          $result[] = $item;
        }
        return $result;
      }
    }
  }

  return null;
}

function get_service_categories() {
  if (function_exists('curl_init')) {
    $ch = curl_init();
    curl_setopt($ch, CURLOPT_URL, 'http://localhost:8080/wp/wp-json/wp/v2/service_categories?per_page=100');
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_TIMEOUT, 5);
    curl_setopt($ch, CURLOPT_CONNECTTIMEOUT, 5);

    $response = curl_exec($ch);
    $http_code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);

    if ($http_code == 200 && !empty($response)) {
      $data = json_decode($response, true);
      if (is_array($data)) {
        return $data;
      }
    }
  }

  if (file_exists(__DIR__ . '/wp/wp-load.php')) {
    @require_once __DIR__ . '/wp/wp-load.php';

    if (function_exists('get_terms')) {
      $categories = get_terms([
        'taxonomy' => 'service_category',
        'hide_empty' => false,
      ]);

      if (!empty($categories)) {
        $result = [];
        foreach ($categories as $cat) {
          $result[] = [
            'id' => $cat->term_id,
            'name' => $cat->name,
            'slug' => $cat->slug,
          ];
        }
        return $result;
      }
    }
  }

  return null;
}

function enrich_services_with_categories($services, $categories) {
  if (empty($services) || empty($categories)) {
    return $services;
  }

  $cat_map = [];
  foreach ($categories as $cat) {
    $cat_map[$cat['id']] = $cat['name'];
  }

  foreach ($services as &$service) {
    $service['categories'] = [];

    if (!empty($service['service_category'])) {
      foreach ((array)$service['service_category'] as $cat_id) {
        if (isset($cat_map[$cat_id])) {
          $service['categories'][] = $cat_map[$cat_id];
        }
      }
    }
  }

  return $services;
}

$wp_services = get_wordpress_services();
$wp_categories = get_service_categories();

if (!empty($wp_services) && !empty($wp_categories)) {
  $wp_services = enrich_services_with_categories($wp_services, $wp_categories);
}

if (empty($wp_services)) {
  $api_url = 'http://localhost:8080/wp/wp-json/wp/v2/services?per_page=100';
  if (function_exists('file_get_contents') && ini_get('allow_url_fopen')) {
    $response = @file_get_contents($api_url);
    if ($response) {
      $data = json_decode($response, true);
      if (is_array($data) && !empty($data)) {
        $wp_services = $data;
        if (empty($wp_categories)) {
          $cat_url = 'http://localhost:8080/wp/wp-json/wp/v2/service_categories?per_page=100';

          $cat_response = @file_get_contents($cat_url);
          if ($cat_response) {
            $wp_categories = json_decode($cat_response, true);
            if (is_array($wp_categories)) {
              $wp_services = enrich_services_with_categories($wp_services, $wp_categories);
            }
          }
        }
      }
    }
  }
}
?>
<!DOCTYPE html>
<html lang="ru">

<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>АЙТИСЕРВИСЛАНА - Автоматизация бизнеса</title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Days+One&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="styles.css">
  <script src="https://api-maps.yandex.ru/2.1/?lang=ru_RU" type="text/javascript"></script>
</head>

<body>
  <header class="header">
    <div class="header-container">
      <div class="logo" id="logo">
        <img src="assets/images/header-logo.png" class="logo-icon" alt="" />
        <div class="logo-text">
          <span class="logo-main">АЙТИСЕРВИСЛАНА</span>
          <span class="logo-subtitle">ФРАНЧАЙЗИ</span>
        </div>
      </div>
      <nav class="navigation">
        <a href="#home" class="nav-link">ГЛАВНАЯ</a>
        <a href="#services" class="nav-link">УСЛУГИ</a>
        <a href="#implementation" class="nav-link">ВНЕДРЕНИЕ 1С</a>
        <a href="#emergency" class="nav-link">СКОРАЯ ПОМОЩЬ</a>
        <a href="#support" class="nav-link">СОПРОВОЖДЕНИЕ</a>
        <a href="report.html" class="nav-link">1С-ОТЧЁТНОСТЬ</a>
      </nav>
    </div>
  </header>

  <main>
    <section class="preview-section">
      <div class="preview-content">
        <h1 class="preview-tagline">Автоматизация бизнеса на базе решений «1С»</h1>
        <p class="preview-motto">Всерьёз и надолго</p>
        <a href="#about-section" class="preview-btn">Узнать больше</a>
      </div>
    </section>

    <section id="about-section" id="home" class="services-section">
      <div class="container">
        <section class="about-section">
          <h1 class="about-title">О нас</h1>
          <p class="about-text">
            Мы помогаем компаниям навести порядок в учёте и автоматизировать бизнес-процессы на базе решений «1С».
            Подбираем оптимальные конфигурации под специфику деятельности, берём на себя внедрение, обучение
            сотрудников и дальнейшее сопровождение. Наша цель — чтобы программы «1С» работали над ростом вашего
            бизнеса, а не создавали сложности.
          </p>
        </section>
        <h2 class="main-title">АВТОМАТИЗАЦИЯ БИЗНЕСА С ПОМОЩЬЮ ПРОГРАММ "1С"</h2>
        <div class="services-grid">
          <div class="service-card">
            <h2 class="service-title">ПРОДАЖА 1С</h2>
            <p class="service-description">Вы решили купить программное обеспечение 1С. Хотите узнать цены или получить
              консультацию специалиста?</p>
            <a href="#products" class="service-link">Подробнее <span class="arrow">→</span></a>
          </div>
          <div class="service-card">
            <h2 class="service-title">ВНЕДРЕНИЕ 1С</h2>
            <p class="service-description">Вы купили программу 1С, но коробка от программы так и пылится в шкафу?
              Обучение и доработка типового функционала.</p>
            <a href="#implementation" class="service-link">Подробнее <span class="arrow">→</span></a>
          </div>
          <div class="service-card">
            <h2 class="service-title">СОПРОВОЖДЕНИЕ 1С</h2>
            <p class="service-description">Качественное сопровождение является залогом стабильной, эффективной и
              бесперебойной работы вашей организации.</p>
            <a href="#support" class="service-link">Подробнее <span class="arrow">→</span></a>
          </div>
          <div class="service-card">
            <h2 class="service-title">СРОЧНАЯ ПОМОЩЬ ПО 1С</h2>
            <p class="service-description">Случилось то, что случилось. Вам нужно оперативное, эффективное решение
              проблемы по 1С</p>
            <a href="#emergency" class="service-link">Подробнее <span class="arrow">→</span></a>
          </div>
          <div class="service-card">
            <h2 class="service-title">1С В ОБЛАКЕ</h2>
            <p class="service-description">от 700 руб в месяц, зависит от конфигурации программы</p>
            <a href="#cloud" class="service-link">Подробнее <span class="arrow">→</span></a>
          </div>
          <div class="service-card">
            <h2 class="service-title">СОЗДАНИЕ САЙТОВ</h2>
            <p class="service-description">Создание и продвижение сайтов любой сложности. Визитки, Лендинги,
              Корпоративные Интернет магазины</p>
            <a href="#websites" class="service-link">Подробнее <span class="arrow">→</span></a>
          </div>
        </div>
      </div>
    </section>

    <section class="statuses-section">
      <div class="container">
        <h2 class="statuses-title">Статусы фирмы</h2>
        <div class="statuses-grid">
          <div class="status-card">
            <h3 class="status-card-title">1С:Франчайзи</h3>
            <p class="status-card-text">Сеть 1С:Франчайзи создана и развивается фирмой «1С» для квалифицированного
              выполнения работ по обслуживанию пользователей системы «1С:Предприятие» и гарантирует качество оказываемых
              услуг.</p>
          </div>
          <div class="status-card">
            <h3 class="status-card-title">Центр реальной автоматизации</h3>
            <p class="status-card-text">Реальная автоматизация – это комплекс работ по анализу и оптимизации
              бизнес-процессов, подбору программного продукта и его доработки. Особое внимание при автоматизации
              уделяется индивидуальным особенностям бизнеса, внедрению, а также обучению сотрудников компаний
              эффективной работе в программных продуктах фирмы 1С.</p>
          </div>
          <div class="status-card">
            <h3 class="status-card-title">«1С:Центр сетевой компетенции»</h3>
            <p class="status-card-text">«1С:ЦСК» — статус, который фирма «1С» присваивает партнерам по продвижению
              сервиса «1С:Предприятие 8» через интернет. Данный статус позволяет подключать и поддерживать клиентов,
              использующих сервис 1С:Предприятие через Интернет, а также предоставлять дополнительные услуги обучения,
              диагностики, настройки и персональных консультаций.</p>
          </div>
          <div class="status-card">
            <h3 class="status-card-title">1С: Центр ERP (Кандидат)</h3>
            <p class="status-card-text">«Кандидат в 1С:Центр ERP» – партнер фирмы «1С» с базовыми компетенциями по
              ERP-решениям. Имеет право на разовые или регулярные продажи клиентам ERP-решений фирмы «1С» с учетом
              наличия опыта успешного внедрения и развития компетенций до статуса «1С:Центр ERP».</p>
          </div>
          <div class="status-card">
            <h3 class="status-card-title">Центр компетенции по бюджетному учету 1С (ЦКБ)</h3>
            <p class="status-card-text">ЦКБ - статус партнёра фирмы «1С», показывающий, что данный партнёр обладает
              квалификациями по внедрению решений 1С в бюджетных предприятиях. Мы сертифицированы фирмой «1С» как Центр
              Компетенции по Бюджетному учету и работаем с государственными компаниями через партнерскую сеть 1С.</p>
          </div>
        </div>
      </div>
    </section>

    <section class="team-section">
      <div class="container">
        <div class="team-content">
          <div class="team-image">
            <div class="team-image-placeholder">
              <p>Изображение команды</p>
            </div>
          </div>
          <div class="team-capabilities">
            <h2 class="team-title">НАША КОМАНДА УМЕЕТ:</h2>
            <ol class="capabilities-list">
              <li class="capability-item">
                <span class="capability-number">1</span>
                <span class="capability-text">определять в каких именно процессах поможет автоматизация</span>
              </li>
              <li class="capability-item">
                <span class="capability-number">2</span>
                <span class="capability-text">подбирать решения и настраивать их под специфику вашей компании</span>
              </li>
              <li class="capability-item">
                <span class="capability-number">3</span>
                <span class="capability-text">обучать эффективно работать в системе 1С:Предприятие, это поможет снизить
                  затраты на ручные операции, оптимизировать бизнес-процессы и повысить прибыльность компании.</span>
              </li>
            </ol>
          </div>
        </div>
      </div>
    </section>

    <section id="implementation" class="implementation-section">
      <div class="container">
        <h2 class="implementation-main-title">Внедрение 1С в Ваше предприятие</h2>
        <div class="implementation-items">
          <div class="implementation-item">
            <div class="implementation-icon">
              <div class="icon-1c">1С</div>
              <div class="icon-monitor">🖥</div>
            </div>
            <div class="implementation-content">
              <h3 class="implementation-question">КУПИЛИ 1С, НО НЕ ВНЕДРИЛИ?</h3>
              <p class="implementation-text">Вы купили программу 1С, но коробка от программы так и пылится в шкафу на
                полке? Обучение и доработка типового функционала позволят уверенно и правильно начать работу с 1С.</p>
            </div>
          </div>
          <div class="implementation-item">
            <div class="implementation-icon">
              <div class="icon-1c">1С</div>
              <div class="icon-document">📄</div>
            </div>
            <div class="implementation-content">
              <h3 class="implementation-question">НЕУДОБНО И ТРУДНО РАБОТАТЬ?</h3>
              <p class="implementation-text">В 1С возникают частые ошибки, нет разграничения прав, недостаточный
                функционал? Специалисты проведут обследование системы и дадут рекомендации.</p>
            </div>
          </div>
          <div class="implementation-item">
            <div class="implementation-icon">
              <div class="icon-1c">1С</div>
              <div class="icon-consultant">👤</div>
            </div>
            <div class="implementation-content">
              <h3 class="implementation-question">ЕСТЬ ОТРАСЛЕВАЯ СПЕЦИФИКА?</h3>
              <p class="implementation-text">Не подходит типовое решение и есть отраслевая специфика предприятия?
                Индивидуальные доработки и сопровождение 1С – оптимальное решение для вашей компании. Специалисты
                сделают внешние обработки и отчеты, проведут обучение. Внедрение 1С:Предприятия 8 позволит: использовать
                широкий функционал 1С, получить индивидуально настроенную систему под текущие бизнес-процессы
                предприятия</p>
            </div>
          </div>
        </div>
      </div>
    </section>

    <section id="emergency" class="emergency-section">
      <div class="container">
        <div class="emergency-content">
          <div class="emergency-image">
            <div class="emergency-image-placeholder">
              <p>Изображение: руки на клавиатуре</p>
            </div>
          </div>
          <div class="emergency-text">
            <h2 class="emergency-title">
              <span class="emergency-icon">+</span>
              Срочная помощь по 1С
            </h2>
            <p class="emergency-paragraph">При выгрузке отчетов вылезает непонятная ошибка? Программа «подвисает»
              настолько, что невозможно нормально работать? Нужно наладить выгрузку накладных? По непонятной причине
              «слетела» база»? А уже близок день подачи налоговой декларации.</p>
            <p class="emergency-paragraph">Мы не будем читать вам нотации о том. как важно регулярно обслуживать
              программы 1С дабы избежать подобных сбоев. И даже не будем навязывать Вам наши услуги по регулярному
              обслуживанию (хотя не можем не отметить, что эго не допустило бы появления подобных ситуаций).</p>
            <p class="emergency-paragraph">Случилось то, что случилось. Вам нужно оперативное и эффективное решение
              проблемы по 1С Мы пока не знаем, что у вас произошло, но если Вы расскажете нам суть проблемы, мы решим ее
              без лишней волокиты и расспросов.</p>
            <button class="emergency-btn">Заказать звонок</button>
          </div>
        </div>
      </div>
    </section>

    <section id="support" class="support-section">
      <div class="container">
        <div class="support-content">
          <div class="support-text">
            <h2 class="support-title">Поддержка и сопровождение 1С</h2>
            <p class="support-paragraph">Качественное <strong>сопровождение</strong> является залогом стабильной,
              эффективной и бесперебойной работы вашей организации как на <strong>этапе внедрения</strong>, так и при
              последующей эксплуатации программных продуктов <strong>"1С:Предприятие"</strong>.</p>
            <p class="support-paragraph">Наша компания оказывает регулярную и оперативную поддержку пользователей /
              подписчиков 1С по единой, разработанной фирмой «1С» технологии сопровождения (1С: КП ПРОФ)</p>
            <p class="support-paragraph"><strong>1С:КП ПРОФ</strong> - это комплексный договор сопровождения, по
              которому предоставляется официальная поддержка разработчика и наши услуги.</p>
            <p class="support-paragraph">Выбрав 1С:Бухгалтерия Базовая, вы не останетесь один на один с системой. В течение первых 3 месяцев после приобретения 1С:Бухгалтерия Базовая вы будете бесплатно получать поддержку от наших консультантов, чтобы максимально быстро и успешно начать работать в системе и автоматизировать бизнес-процессы Вашей компании.</p>
          </div>
          <div class="support-image">
            <div class="support-image-placeholder">
              <p>Изображение: клавиатура с выделенной клавишей</p>
            </div>
          </div>
        </div>
      </div>
    </section>

    <section id="cloud" class="cloud-section">
      <div class="container">
        <div class="cloud-content">
          <h2 class="cloud-title">Программы 1С в "облаке" <span class="cloud-price">от <span
                class="cloud-price-number">700</span> руб/в месяц</span></h2>
          <p class="cloud-description">Не нужно покупать программу 1С и обновления. Не нужно покупать компьютер под
            требования 1С. Нужен интернет и программа будет работать через браузер или мобильное приложение!!!</p>
          <button class="cloud-btn">ЗАКАЗАТЬ 1С ФРЕШ</button>
        </div>
      </div>
    </section>

    <section id="services" class="modules-section">
      <div class="container">
        <h2 class="modules-main-title">УСЛУГИ</h2>

        <div class="services-description">
          <p>Наша компания предоставляет готовые решения, программы для учета бизнеса, CRM-системы и лицензии 1С. С
            помощью этих инструментов ваш бизнес будет развиваться, ведь работа в онлайне — необходимый фактор успеха. С
            помощью наших решений вы сможете автоматизировать процессы в компании, использовать эффективную
            маркетинговую стратегию, увеличивать прибыль. Решения отличаются простотой, дают возможность настраивать
            сайт даже человеку без опыта программирования.</p>
        </div>

        <div class="modules-accordion">
          <?php
            $services_data = null;

            if (is_array($wp_services) && !empty($wp_services)) {
              $groups = [];

              foreach ($wp_services as $service) {
                $meta = isset($service['meta']) ? $service['meta'] : [];

                $categories = isset($service['categories']) && !empty($service['categories'])
                  ? $service['categories']
                  : ['Другое'];

                $item = [
                  'title' => isset($service['title']['rendered']) ? strip_tags($service['title']['rendered']) : 'Без названия',
                  'description' => isset($service['content']['rendered']) ? strip_tags($service['content']['rendered']) : '',
                  'tags' => isset($meta['tags']) ? $meta['tags'] : '',
                  'rating' => isset($meta['rating']) ? $meta['rating'] : '',
                  'updated' => isset($service['modified']) ? date('d.m.Y', strtotime($service['modified'])) : '',
                  'installs' => '',
                  'demo' => !empty($meta['demo']) ? (bool)$meta['demo'] : false,
                  'price' => isset($meta['price']) ? $meta['price'] : '',
                ];

                foreach ($categories as $group) {
                  $group = trim($group);
                  $slug = preg_replace('/[^a-z0-9_-]+/i', '-', strtolower($group));

                  if (!isset($groups[$group])) {
                    $groups[$group] = [
                      'slug' => $slug,
                      'title' => $group,
                      'items' => [],
                    ];
                  }

                  $groups[$group]['items'][] = $item;
                }
              }

              $services_data = [];
              foreach ($groups as $group) {
                $group['count'] = count($group['items']);
                $services_data[] = $group;
              }
            }

            if (empty($services_data)):
          ?>
            <div style="padding: 20px; background: #fff3cd; border: 1px solid #ffc107; border-radius: 4px; color: #856404;">
              <strong>⚠️ Ошибка загрузки услуг</strong><br>
              Не удалось загрузить услуги из WordPress REST API.<br>
              <small>Пожалуйста, проверьте что WordPress запущен: <a href="http://localhost:8080/wp/wp-admin/">http://localhost:8080/wp/wp-admin/</a></small>
            </div>

          <?php else: ?>
            <?php foreach ($services_data as $cat): ?>
            <div class="modules-item">
              <div class="modules-header" data-module="<?php echo htmlspecialchars($cat['slug']); ?>">
                <span class="modules-category"><?php echo htmlspecialchars($cat['title'] . ' (' . (isset($cat['count']) ? $cat['count'] : count($cat['items'])) . ')'); ?></span>
                <span class="modules-arrow">></span>
              </div>

              <div class="modules-content">
                <?php foreach ($cat['items'] as $item): ?>
                  <div class="modules-list-item">
                    <div class="modules-item-info">
                      <h4 class="modules-item-title"><?php echo htmlspecialchars($item['title']); ?></h4>

                      <p class="modules-item-description"><?php echo htmlspecialchars($item['description']); ?></p>

                      <div class="modules-item-meta">
                        <span class="modules-tags"><?php echo htmlspecialchars($item['tags'] ?? ''); ?></span>
                        <?php if (!empty($item['rating'])): ?><span class="modules-rating"><?php echo htmlspecialchars($item['rating']); ?></span><?php endif; ?>
                        <?php if (!empty($item['updated'])): ?><span class="modules-updated">Обновлено: <?php echo htmlspecialchars($item['updated']); ?></span><?php endif; ?>
                        <?php if (!empty($item['installs'])): ?><span class="modules-installs"><?php echo htmlspecialchars($item['installs']); ?> установок</span><?php endif; ?>
                        <?php if (!empty($item['demo'])): ?><span class="modules-demo">Есть демо</span><?php endif; ?>
                      </div>
                    </div>

                    <div class="modules-item-action">
                      <div class="modules-price"><?php echo htmlspecialchars($item['price'] ?? '—'); ?></div>
                      <button class="modules-order-btn">Заказать</button>
                    </div>
                  </div>
                <?php endforeach; ?>
              </div>
            </div>
            <?php endforeach; ?>
          <?php endif; ?>
        </div>
      </div>
    </section>

    <section id="products" class="products-section">
      <div class="container">
        <h2 class="products-main-title">Программы 1С</h2>
        <div class="products-accordion">
          <div class="products-item">
            <div class="products-header" data-category="accounting">
              <span class="products-category">Программы для бухгалтерского учета</span>
              <span class="products-arrow">></span>
            </div>
            <div class="products-content">
              <div class="products-list-item">
                <span class="products-name">1С:Бухгалтерия 8.Учебная версия</span>
                <span class="products-price">390</span>
              </div>
              <div class="products-list-item">
                <span class="products-name">1С:Бухгалтерия 8.Базовая версия</span>
                <span class="products-price">7 300</span>
              </div>
              <div class="products-list-item">
                <span class="products-name">1С:Бухгалтерия 8 ПРОФ</span>
                <span class="products-price">20 100</span>
              </div>
              <div class="products-list-item">
                <span class="products-name">1С:Бухгалтерия 8. Комплект на 5 пользователей</span>
                <span class="products-price">39 900</span>
              </div>
              <div class="products-list-item">
                <span class="products-name">1С:Бухгалтерия государственного учреждения 8. Базовая версия</span>
                <span class="products-price">4 900</span>
              </div>
              <div class="products-list-item">
                <span class="products-name">1С:Бухгалтерия государственного учреждения 8 ПРОФ</span>
                <span class="products-price">22 200</span>
              </div>
            </div>
          </div>
          <div class="products-item">
            <div class="products-header" data-category="trade">
              <span class="products-category">Программы для торгового учета</span>
              <span class="products-arrow">></span>
            </div>
            <div class="products-content">
              <div class="products-list-item">
                <span class="products-name">1С:Управление торговлей 8. Базовая версия</span>
                <span class="products-price">9 700</span>
              </div>
              <div class="products-list-item">
                <span class="products-name">1С:Управление торговлей ПРОФ 8</span>
                <span class="products-price">34 800</span>
              </div>
              <div class="products-list-item">
                <span class="products-name">1С:Розница 8. Базовая версия</span>
                <span class="products-price">4 900</span>
              </div>
              <div class="products-list-item">
                <span class="products-name">1С:Управление нашей фирмой 8. Базовая версия</span>
                <span class="products-price">7 300</span>
              </div>
              <div class="products-list-item">
                <span class="products-name">1С:Управление нашей фирмой 8 ПРОФ</span>
                <span class="products-price">26 800</span>
              </div>
            </div>
          </div>
          <div class="products-item">
            <div class="products-header" data-category="complex">
              <span class="products-category">Комплексные решения</span>
              <span class="products-arrow">></span>
            </div>
            <div class="products-content">
              <div class="products-list-item">
                <span class="products-name">1С:Комплексная автоматизация 8</span>
                <span class="products-price">94 700</span>
              </div>
            </div>
          </div>
          <div class="products-item">
            <div class="products-header" data-category="agriculture">
              <span class="products-category">Для сельского хозяйства</span>
              <span class="products-arrow">></span>
            </div>
            <div class="products-content">
              <div class="products-list-item">
                <span class="products-name">1С:Предприятие 8. Бухгалтерия крестьянско-фермерского хозяйства. Базовая
                  версия</span>
                <span class="products-price">12 300</span>
              </div>
              <div class="products-list-item">
                <span class="products-name">1С:Предприятие 8. Бухгалтерия сельскохозяйственного предприятия</span>
                <span class="products-price">48 500</span>
              </div>
            </div>
          </div>
          <div class="products-item">
            <div class="products-header" data-category="transport">
              <span class="products-category">Для автотранспортных предприятий</span>
              <span class="products-arrow">></span>
            </div>
            <div class="products-content">
              <div class="products-list-item">
                <span class="products-name">1С:Предприятие 8. Управление автотранспортом Стандарт</span>
                <span class="products-price">43 500</span>
              </div>
              <div class="products-list-item">
                <span class="products-name">1С:Предприятие 8. Управление автотранспортом Проф</span>
                <span class="products-price">100 900</span>
              </div>
            </div>
          </div>
          <div class="products-item">
            <div class="products-header" data-category="licenses">
              <span class="products-category">Лицензии 1С:Предприятие 8</span>
              <span class="products-arrow">></span>
            </div>
            <div class="products-content">
              <div class="products-list-item">
                <span class="products-name">1С:Предприятие 8. Клиентская лицензия на 1 рабочее место (программная
                  защита)</span>
                <span class="products-price">8 500</span>
              </div>
              <div class="products-list-item">
                <span class="products-name">1С:Предприятие 8. Клиентская лицензия на 5 рабочих мест (программная
                  защита)</span>
                <span class="products-price">28 900</span>
              </div>
              <div class="products-list-item">
                <span class="products-name">1С:Предприятие 8. Клиентская лицензия на 10 рабочих мест (программная
                  защита)</span>
                <span class="products-price">55 300</span>
              </div>
              <div class="products-list-item">
                <span class="products-name">1С:Предприятие 8. Клиентская лицензия на 20 рабочих мест (программная
                  защита)</span>
                <span class="products-price">103 900</span>
              </div>
              <div class="products-list-item">
                <span class="products-name">1С:Предприятие 8. Клиентская лицензия на 50 рабочих мест (программная
                  защита)</span>
                <span class="products-price">249 300</span>
              </div>
              <div class="products-list-item">
                <span class="products-name">1С:Предприятие 8.3. Сервер МИНИ на 5 подключений. Электронная
                  поставка</span>
                <span class="products-price">19 300</span>
              </div>
              <div class="products-list-item">
                <span class="products-name">1С:Предприятие 8.3 ПРОФ. Лицензия на сервер (x86-64). Электронная
                  поставка</span>
                <span class="products-price">115 200</span>
              </div>
            </div>
          </div>
          <div class="products-item">
            <div class="products-header" data-category="its">
              <span class="products-category">1С:ИТС</span>
              <span class="products-arrow">></span>
            </div>
            <div class="products-content">
              <p class="products-its-text">Возможность заказа ИС 1С:ИТС подписки за 16 800 р. (актуально для клиентов
                Базовых версий или те, кто использует Техно у других партнеров), а также, заказать демо доступ на 7
                дней.</p>
            </div>
          </div>
        </div>
      </div>
    </section>

    <section id="websites" class="websites-section">
      <div class="container">
        <h2 class="websites-main-title">СОЗДАНИЕ И ПРОДВИЖЕНИЕ САЙТОВ</h2>

        <div class="websites-grid">
          <div class="websites-card">
            <h3 class="websites-card-title">Создание сайтов</h3>
            <ul class="websites-list">
              <li class="websites-list-item">
                <span class="websites-item-name">Сайт «Визитка»</span>
                <span class="websites-item-price">от <strong>7000</strong> руб</span>
              </li>
              <li class="websites-list-item">
                <span class="websites-item-name">Одностраничник «Лендинг»</span>
                <span class="websites-item-price">от <strong>12000</strong> руб</span>
              </li>
              <li class="websites-list-item">
                <span class="websites-item-name">Сайт «Для бизнеса»</span>
                <span class="websites-item-price">от <strong>20000</strong> руб</span>
              </li>
              <li class="websites-list-item">
                <span class="websites-item-name">«Интернет магазин»</span>
                <span class="websites-item-price">от <strong>27000</strong> руб</span>
              </li>
            </ul>
          </div>

          <div class="websites-card">
            <h3 class="websites-card-title">Создание контента</h3>
            <ul class="websites-list">
              <li class="websites-list-item">
                <span class="websites-item-name">Тексты для сайта</span>
              </li>
              <li class="websites-list-item">
                <span class="websites-item-name">Фото контент</span>
              </li>
              <li class="websites-list-item">
                <span class="websites-item-name">Видео контент</span>
              </li>
              <li class="websites-list-item">
                <span class="websites-item-name">Аудио контент</span>
              </li>
              <li class="websites-list-item">
                <span class="websites-item-name">Банеры</span>
              </li>
            </ul>
          </div>
          <div class="websites-card">
            <h3 class="websites-card-title">Продвижение сайтов</h3>
            <ul class="websites-list">
              <li class="websites-list-item">
                <span class="websites-item-name">Анализ для продвижения</span>
              </li>
              <li class="websites-list-item">
                <span class="websites-item-name">Внутренняя SEO оптимизация</span>
              </li>
              <li class="websites-list-item">
                <span class="websites-item-name">Реклама в Яндекс</span>
              </li>
              <li class="websites-list-item">
                <span class="websites-item-name">Реклама в Google</span>
              </li>
              <li class="websites-list-item">
                <span class="websites-item-name">Увеличение ссылочной массы</span>
              </li>
              <li class="websites-list-item">
                <span class="websites-item-name">Заполнение справочников и каталогов</span>
              </li>
            </ul>
          </div>
        </div>
      </div>
    </section>

    <section class="gallery-section">
      <div class="container">
        <h2 class="gallery-title">Наши работы</h2>
        <div class="gallery-grid">
          <div class="gallery-item">
            <div class="gallery-image-placeholder">
              <span>Фото 1</span>
            </div>
          </div>
          <div class="gallery-item">
            <div class="gallery-image-placeholder">
              <span>Фото 2</span>
            </div>
          </div>
          <div class="gallery-item">
            <div class="gallery-image-placeholder">
              <span>Фото 3</span>
            </div>
          </div>
          <div class="gallery-item">
            <div class="gallery-image-placeholder">
              <span>Фото 4</span>
            </div>
          </div>
          <div class="gallery-item">
            <div class="gallery-image-placeholder">
              <span>Фото 5</span>
            </div>
          </div>
          <div class="gallery-item">
            <div class="gallery-image-placeholder">
              <span>Фото 6</span>
            </div>
          </div>
          <div class="gallery-item">
            <div class="gallery-image-placeholder">
              <span>Фото 7</span>
            </div>
          </div>
          <div class="gallery-item">
            <div class="gallery-image-placeholder">
              <span>Фото 8</span>
            </div>
          </div>
        </div>
      </div>
    </section>

    <section class="map-section">
      <div class="container">
        <h2 class="map-title">Как нас найти</h2>
        <div id="yandex-map" class="yandex-map"></div>
        <div class="map-info">
          <p class="map-address">461040, Бузулук, ул. Пушкина, д.3 "Б"</p>
          <a href="https://yandex.ru/maps" target="_blank" class="map-link">Открыть в Яндекс Картах</a>
        </div>
      </div>
    </section>

    <section class="order-form-section">
      <div class="container">
        <h2 class="order-form-title">Заказать звонок</h2>
        <form class="order-form js-captcha-form" id="orderForm">
          <input type="text" class="order-input" name="name" placeholder="Как к Вам обращаться?" required>
          <input type="email" class="order-input" name="email" placeholder="Ваша почта для связи" required>
          <div class="order-captcha">
            <label class="order-checkbox-label">
              <input type="checkbox" class="order-checkbox">
              <span>Я не робот</span>
            </label>
            <div class="order-captcha-details">
              <span class="order-captcha-text"></span>
              <input type="text" class="order-captcha-input" placeholder="Введите текст с картинки">
              <button type="button" class="order-captcha-refresh">Обновить</button>
              <p class="order-captcha-error"></p>
            </div>
          </div>
          <button type="submit" class="order-btn">Заказать звонок</button>
        </form>
      </div>
    </section>

    <section class="vacancies-section" id="vacancies-section">
      <div class="container">
        <h2 class="vacancies-title">ВАКАНСИИ</h2>
        <div class="vacancies-grid">
          <a href="vacancy.html?id=1" class="vacancy-card" style="text-decoration: none;">
            <h3 class="vacancy-company">1С-специалист (Самара/Сызрань)</h3>
            <div class="vacancy-meta">
              <span class="vacancy-tag">Самара</span>
              <span class="vacancy-tag">Сызрань</span>
            </div>
            <p class="vacancy-short-text">
              Работа с задачами по поддержке, консультации и доработке «1С» для клиентов.<br>
              Плоская структура, упор на обучение и дружная команда.
              Гибкий подход, официальное оформление с отсрочкой от армии.</p>
            <button class="vacancy-more-btn">Подробнее →</button>
          </a>
        </div>
      </div>
    </section>

    <section class="contacts-section">
      <div class="container">
        <div class="contacts-content">
          <div class="contact-item">
            <div class="contact-icon">📞</div>
            <div class="contact-info">
              <h3 class="contact-label">Телефон</h3>
              <p class="contact-value">+7(35342) 21-978, 67-857, 67-437</p>
            </div>
          </div>
          <div class="contact-item">
            <div class="contact-icon">📍</div>
            <div class="contact-info">
              <h3 class="contact-label">Адрес</h3>
              <p class="contact-value">461040, Бузулук, ул. Пушкина, д.3 "Б"</p>
            </div>
          </div>
          <div class="contact-item">
            <div class="contact-icon">✉️</div>
            <div class="contact-info">
              <h3 class="contact-label">E-mail</h3>
              <p class="contact-value">info@katrion.ru</p>
            </div>
          </div>
        </div>
      </div>
    </section>
  </main>

  <div class="modal-overlay" id="orderModal">
    <div class="modal">
      <button class="modal-close" type="button" aria-label="Закрыть">&times;</button>
      <h2 class="modal-title">Заказ услуги</h2>
      <p class="modal-subtitle">Услуга: <span id="modalServiceName"></span></p>
      <form class="modal-form js-captcha-form" id="modalOrderForm">
        <input type="text" class="modal-input" name="name" placeholder="Как к Вам обращаться?" required>
        <input type="email" class="modal-input" name="email" placeholder="Ваша почта для счёта" required>
        <div class="order-captcha">
          <label class="order-checkbox-label">
            <input type="checkbox" class="order-checkbox">
            <span>Я не робот</span>
          </label>
          <div class="order-captcha-details">
            <span class="order-captcha-text"></span>
            <input type="text" class="order-captcha-input" placeholder="Введите текст с картинки">
            <button type="button" class="order-captcha-refresh">Обновить</button>
            <p class="order-captcha-error"></p>
          </div>
        </div>
        <button type="submit" class="modal-btn">Отправить реквизиты</button>
      </form>
    </div>
  </div>

  <button class="scroll-to-top" id="scrollToTop" aria-label="Наверх">
    <span class="arrow-up">↑</span>
  </button>

  <script src="script.js"></script>
</body>

</html>
