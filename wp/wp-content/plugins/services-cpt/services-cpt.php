<?php
/**
 * Plugin Name: Services CPT + REST
 * Description: Регистрирует тип записи "service" и предоставляет данные услуг через REST API. Создаёт демо-услуги при активации.
 * Version: 0.2
 * Author: Auto-generated
 */

if (!defined('ABSPATH')) {
    exit;
}

add_action('init', function() {
    $labels = [
        'name' => 'Услуги',
        'singular_name' => 'Услуга',
        'add_new_item' => 'Добавить услугу',
        'edit_item' => 'Редактировать услугу',
        'new_item' => 'Новая услуга',
        'view_item' => 'Просмотр услуги',
        'search_items' => 'Поиск услуг',
        'not_found' => 'Услуги не найдены',
    ];

    register_post_type('service', [
        'labels' => $labels,
        'public' => true,
        'has_archive' => false,
        'show_in_rest' => true,
        'rest_base' => 'services',
        'supports' => ['title', 'editor', 'custom-fields'],
        'menu_icon' => 'dashicons-hammer',
        'taxonomies' => ['service_category'],
    ]);

    register_taxonomy('service_category', 'service', [
        'label' => 'Категории услуг',
        'singular_name' => 'Категория услуг',
        'public' => true,
        'hierarchical' => true,
        'show_in_rest' => true,
        'rest_base' => 'service_categories',
        'show_in_menu' => true,
        'show_in_quick_edit' => true,
    ]);

    // Регистрация мета-полей, доступных через REST
    register_post_meta('service', 'price', [
        'show_in_rest' => true,
        'single' => true,
        'type' => 'string',
        'sanitize_callback' => 'sanitize_text_field',
    ]);

    register_post_meta('service', 'tags', [
        'show_in_rest' => true,
        'single' => true,
        'type' => 'string',
        'sanitize_callback' => 'sanitize_text_field',
    ]);

    register_post_meta('service', 'rating', [
        'show_in_rest' => true,
        'single' => true,
        'type' => 'string',
        'sanitize_callback' => 'sanitize_text_field',
    ]);

    register_post_meta('service', 'service_group', [
        'show_in_rest' => true,
        'single' => true,
        'type' => 'string',
        'sanitize_callback' => 'sanitize_text_field',
    ]);

    register_post_meta('service', 'demo', [
        'show_in_rest' => true,
        'single' => true,
        'type' => 'boolean',
        'sanitize_callback' => function($value) { return (bool)$value; },
    ]);
});

// Добавляем метабокс для полей услуги в админ-интерфейсе
add_action('add_meta_boxes', function() {
    add_meta_box(
        'service_details',
        'Детали услуги',
        function($post) {
            wp_nonce_field('service_details_nonce', 'service_details_nonce');
            
            $price = get_post_meta($post->ID, 'price', true);
            $tags = get_post_meta($post->ID, 'tags', true);
            $rating = get_post_meta($post->ID, 'rating', true);
            $demo = get_post_meta($post->ID, 'demo', true);
            ?>
            <div style="padding: 10px 0;">
                <label for="service_price" style="display: block; margin-bottom: 10px;">
                    <strong>Цена:</strong><br/>
                    <input type="text" id="service_price" name="service_price" value="<?php echo esc_attr($price); ?>" style="width: 100%; padding: 5px; box-sizing: border-box;" placeholder="Например: 10000 ₽">
                </label>
                
                <label for="service_tags" style="display: block; margin-bottom: 10px;">
                    <strong>Теги:</strong><br/>
                    <input type="text" id="service_tags" name="service_tags" value="<?php echo esc_attr($tags); ?>" style="width: 100%; padding: 5px; box-sizing: border-box;" placeholder="Например: УТ, КА, ERP">
                </label>
                
                <label for="service_rating" style="display: block; margin-bottom: 10px;">
                    <strong>Рейтинг:</strong><br/>
                    <input type="text" id="service_rating" name="service_rating" value="<?php echo esc_attr($rating); ?>" style="width: 100%; padding: 5px; box-sizing: border-box;" placeholder="Например: 4.9 (208)">
                </label>
                
                <label for="service_demo" style="display: block;">
                    <input type="checkbox" id="service_demo" name="service_demo" value="1" <?php checked($demo, true); ?>>
                    <strong>Это демо-услуга</strong>
                </label>
            </div>
            <?php
        },
        'service'
    );
});

// Сохраняем данные метабокса при сохранении поста
add_action('save_post_service', function($post_id) {
    if (!isset($_POST['service_details_nonce']) || !wp_verify_nonce($_POST['service_details_nonce'], 'service_details_nonce')) {
        return;
    }
    
    if (defined('DOING_AUTOSAVE') && DOING_AUTOSAVE) {
        return;
    }
    
    if (!current_user_can('edit_post', $post_id)) {
        return;
    }
    
    // Сохраняем цену
    if (isset($_POST['service_price'])) {
        update_post_meta($post_id, 'price', sanitize_text_field($_POST['service_price']));
    }
    
    // Сохраняем теги
    if (isset($_POST['service_tags'])) {
        update_post_meta($post_id, 'tags', sanitize_text_field($_POST['service_tags']));
    }
    
    // Сохраняем рейтинг
    if (isset($_POST['service_rating'])) {
        update_post_meta($post_id, 'rating', sanitize_text_field($_POST['service_rating']));
    }
    
    // Сохраняем флаг демо
    $demo = isset($_POST['service_demo']) ? true : false;
    update_post_meta($post_id, 'demo', $demo);
});

register_activation_hook(__FILE__, function() {
    // Создать демонстрационные услуги, если их нет
    if (get_posts(['post_type' => 'service', 'posts_per_page' => 1])) {
        return; // уже есть услуги
    }

    $demo = [
        [
            'post_title' => 'Учет зарплаты в 1С УТ11: начисления, удержания, выплаты, налоги',
            'post_content' => 'Детальный учет зарплаты сотрудников в 1С:Управление торговлей 11, включая различные виды начислений, регистрацию удержаний и отражение выплат.',
            'meta' => [
                'price' => '12000 ₽',
                'tags' => 'УТ, КА, ERP',
                'rating' => '4.9 (208)',
                'service_group' => 'Новый функционал',
                'demo' => true,
            ],
        ],
        [
            'post_title' => 'Автоматическое снятие резервов и закрытие отработанных заказов в 1С',
            'post_content' => 'Автоматическое снятие зависших резервов товаров по настраиваемым правилам и закрытие отработанных заказов.',
            'meta' => [
                'price' => '6000 ₽',
                'tags' => 'УТ, КА, ERP',
                'rating' => '4.9 (200)',
                'service_group' => 'Новый функционал',
                'demo' => true,
            ],
        ],
        [
            'post_title' => 'Расчет и отображение веса, объема и площади в документах 1С',
            'post_content' => 'Отображение веса и объема товарных позиций в документах и печатных формах.',
            'meta' => [
                'price' => '5000 ₽',
                'tags' => 'УТ, КА, ERP',
                'rating' => '4.9 (113)',
                'service_group' => 'Новый функционал',
                'demo' => false,
            ],
        ],
        [
            'post_title' => 'Товары на складе у поставщика в 1С - отображение, автозагрузка',
            'post_content' => 'Отображение остатков товаров на складах поставщиков, сравнение цен, пересчет собственных цен.',
            'meta' => [
                'price' => '7500 ₽',
                'tags' => 'УНФ, УТ, КА, ERP',
                'rating' => '4.9 (90)',
                'service_group' => 'Новый функционал',
                'demo' => true,
            ],
        ],
        [
            'post_title' => 'Пример услуги 1',
            'post_content' => 'Описание услуги по работе с номенклатурой.',
            'meta' => [
                'price' => '8000 ₽',
                'tags' => 'УТ, КА',
                'rating' => '4.8 (50)',
                'service_group' => 'Работа с номенклатурой',
                'demo' => false,
            ],
        ],
        [
            'post_title' => 'Пример услуги 2',
            'post_content' => 'Описание услуги по рабочим местам и аналитике.',
            'meta' => [
                'price' => '10000 ₽',
                'tags' => 'УТ, ERP',
                'rating' => '4.7 (30)',
                'service_group' => 'Рабочие места, доп.аналитика',
                'demo' => false,
            ],
        ],
    ];

    foreach ($demo as $d) {
        $post_id = wp_insert_post([
            'post_title' => $d['post_title'],
            'post_content' => $d['post_content'],
            'post_status' => 'publish',
            'post_type' => 'service',
        ]);

        if ($post_id && !empty($d['meta'])) {
            foreach ($d['meta'] as $k => $v) {
                update_post_meta($post_id, $k, $v);
            }
        }
    }
});

// Флаг для инициализации после активации плагина
add_action('init', function() {
    if (get_option('services_cpt_initialized')) {
        return;
    }

    // Заново регистрируем CPT для избежания конфликтов
    if (!taxonomy_exists('service_category')) {
        register_taxonomy('service_category', 'service', [
            'label' => 'Категории услуг',
            'singular_name' => 'Категория услуг',
            'public' => true,
            'hierarchical' => true,
            'show_in_rest' => true,
            'show_in_menu' => true,
            'show_in_quick_edit' => true,
        ]);
    }

    // Если услуг нет — создаём демо
    if (!get_posts(['post_type' => 'service', 'posts_per_page' => 1, 'post_status' => 'any'])) {
        do_action('services_cpt_create_demo');
    }

    update_option('services_cpt_initialized', true);
}, 11);

add_action('services_cpt_create_demo', function() {
    $demo = [
        [
            'post_title' => 'Учет зарплаты в 1С УТ11: начисления, удержания, выплаты, налоги',
            'post_content' => 'Детальный учет зарплаты сотрудников в 1С:Управление торговлей 11, включая различные виды начислений, регистрацию удержаний и отражение выплат.',
            'meta' => [
                'price' => '12000 ₽',
                'tags' => 'УТ, КА, ERP',
                'rating' => '4.9 (208)',
                'service_group' => 'Новый функционал',
                'demo' => true,
            ],
        ],
    ];

    foreach ($demo as $d) {
        $post_id = wp_insert_post([
            'post_title' => $d['post_title'],
            'post_content' => $d['post_content'],
            'post_status' => 'publish',
            'post_type' => 'service',
        ]);

        if ($post_id && !empty($d['meta'])) {
            foreach ($d['meta'] as $k => $v) {
                update_post_meta($post_id, $k, $v);
            }
        }
    }
});

?>
