<?php
namespace Opencart\Admin\Controller\Extension\YpLanding\Module;
class YpLanding extends \Opencart\System\Engine\Controller {
    public function index(): void {
        $this->load->language('extension/yp_landing/module/yp_landing');
        $this->document->setTitle('Яндекс продажи — лендинг');
        $data = [];
        $defaults = ['max_url' => 'https://max.ru/id591002056026_biz', 'seo_title' => 'Яндекс продажи — находки с четырёх маркетплейсов в MAX', 'seo_description' => 'Яндекс продажи в MAX: находки с Яндекс Маркета, AliExpress, Ozon и Wildberries. Примеры публикаций, цены и ссылки на товары.', 'intro' => '', 'heading_1' => 'Все маркетплейсы.', 'heading_2' => 'В одном канале.'];
        foreach ($defaults as $key => $value) {
            $saved = $this->config->get('module_yp_landing_' . $key);
            $data[$key] = $this->config->has('module_yp_landing_' . $key) && is_string($saved) ? $saved : $value;
        }
        $data['status'] = (int)$this->config->get('module_yp_landing_status');
        $data['save'] = $this->url->link('extension/yp_landing/module/yp_landing.save', 'user_token=' . $this->session->data['user_token']);
        $data['back'] = $this->url->link('marketplace/extension', 'user_token=' . $this->session->data['user_token'] . '&type=module');
        $data['header'] = $this->load->controller('common/header');
        $data['column_left'] = $this->load->controller('common/column_left');
        $data['footer'] = $this->load->controller('common/footer');
        $this->response->setOutput($this->load->view('extension/yp_landing/module/yp_landing', $data));
    }
    public function save(): void {
        $json = [];
        if (!$this->user->hasPermission('modify', 'extension/yp_landing/module/yp_landing')) { $json['error']['warning'] = 'Недостаточно прав для изменения модуля.'; }
        if (($this->request->server['REQUEST_METHOD'] ?? '') !== 'POST') { $json['error']['warning'] = 'Используйте форму настроек.'; }
        $defaults = ['max_url' => 'https://max.ru/id591002056026_biz', 'seo_title' => 'Яндекс продажи — находки с четырёх маркетплейсов в MAX', 'seo_description' => 'Яндекс продажи в MAX: находки с Яндекс Маркета, AliExpress, Ozon и Wildberries. Примеры публикаций, цены и ссылки на товары.', 'intro' => '', 'heading_1' => 'Все маркетплейсы.', 'heading_2' => 'В одном канале.'];
        $settings = ['module_yp_landing_status' => empty($this->request->post['module_yp_landing_status']) ? 0 : 1];
        foreach ($defaults as $key => $default) {
            $raw = $this->request->post['module_yp_landing_' . $key] ?? $default;
            if (!is_string($raw)) { $json['error']['warning'] = 'Некорректный формат поля.'; continue; }
            // OpenCart cleans request values with htmlspecialchars; decode once before saving plain text.
            $value = html_entity_decode($raw, ENT_QUOTES, 'UTF-8');
            $limit = str_starts_with($key, 'heading_') ? 100 : ($key === 'intro' ? 700 : ($key === 'seo_description' ? 400 : ($key === 'seo_title' ? 160 : 500)));
            if (mb_strlen($value, 'UTF-8') > $limit) { $json['error']['warning'] = 'Превышена допустимая длина текста.'; }
            $settings['module_yp_landing_' . $key] = $value;
        }
        $max = trim($settings['module_yp_landing_max_url'] ?? '');
        $parts = parse_url($max);
        if (!$parts || strtolower($parts['scheme'] ?? '') !== 'https' || !in_array(strtolower($parts['host'] ?? ''), ['max.ru', 'www.max.ru'], true) || isset($parts['user']) || isset($parts['pass']) || isset($parts['port']) || preg_match('/[\x00-\x20]/', $max)) { $json['error']['warning'] = 'Укажите HTTPS-ссылку на max.ru без логина, порта и пробелов.'; }
        if (!$json) {
            $settings['module_yp_landing_max_url'] = $max;
            $this->load->model('setting/setting');
            $this->model_setting_setting->editSetting('module_yp_landing', $settings, 0);
            // Exactly one of this five-module collection may own the default store homepage.
            if ($settings['module_yp_landing_status']) {
                foreach (['hz_landing', 'mkad_landing', 'obzhito_landing', 'kroshka_landing'] as $other) { $this->model_setting_setting->editValue('module_' . $other, 'module_' . $other . '_status', '0', 0); }
            }
            $this->cache->delete('setting');
            $json['success'] = 'Настройки сохранены. Если лендинг включён, остальные лендинги этой коллекции отключены.';
        }
        $this->response->addHeader('Content-Type: application/json');
        $this->response->setOutput(json_encode($json, JSON_UNESCAPED_UNICODE));
    }
    public function install(): void {
        $this->load->model('setting/event');
        $this->model_setting_event->deleteEventByCode('yp_landing_home');
        $this->model_setting_event->addEvent(['code' => 'yp_landing_home', 'description' => 'Яндекс продажи homepage landing', 'trigger' => 'catalog/controller/common/home/before', 'action' => 'extension/yp_landing/module/yp_landing.before', 'status' => 1, 'sort_order' => 100]);
    }
    public function uninstall(): void {
        $this->load->model('setting/event');
        $this->model_setting_event->deleteEventByCode('yp_landing_home');
        $this->load->model('setting/setting');
        $this->model_setting_setting->deleteSetting('module_yp_landing', 0);
        $this->cache->delete('setting');
    }
}
