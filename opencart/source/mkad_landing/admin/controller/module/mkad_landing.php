<?php
namespace Opencart\Admin\Controller\Extension\MkadLanding\Module;
class MkadLanding extends \Opencart\System\Engine\Controller {
    public function index(): void {
        $this->load->language('extension/mkad_landing/module/mkad_landing');
        $this->document->setTitle('Москва за МКАД — лендинг');
        $data = [];
        $defaults = ['max_url' => 'https://max.ru/u/f9LHodD0cOL-UfrTsNUzC_z68r0fqBMHdlN1bYIq5WIQJ3jV0DtfmFPuHyM', 'seo_title' => 'Москва за МКАД — выходные ближе, чем кажется', 'seo_description' => 'Готовые маршруты выходного дня из Москвы без машины. Сергиев Посад, Коломна, Звенигород. Идеи для поездок и подробности в канале MAX «Москва за МКАД».', 'intro' => '', 'heading_1' => 'Не ждите', 'heading_2' => 'отпуска.'];
        foreach ($defaults as $key => $value) {
            $saved = $this->config->get('module_mkad_landing_' . $key);
            $data[$key] = $this->config->has('module_mkad_landing_' . $key) && is_string($saved) ? $saved : $value;
        }
        $data['status'] = (int)$this->config->get('module_mkad_landing_status');
        $data['save'] = $this->url->link('extension/mkad_landing/module/mkad_landing.save', 'user_token=' . $this->session->data['user_token']);
        $data['back'] = $this->url->link('marketplace/extension', 'user_token=' . $this->session->data['user_token'] . '&type=module');
        $data['header'] = $this->load->controller('common/header');
        $data['column_left'] = $this->load->controller('common/column_left');
        $data['footer'] = $this->load->controller('common/footer');
        $this->response->setOutput($this->load->view('extension/mkad_landing/module/mkad_landing', $data));
    }
    public function save(): void {
        $json = [];
        if (!$this->user->hasPermission('modify', 'extension/mkad_landing/module/mkad_landing')) { $json['error']['warning'] = 'Недостаточно прав для изменения модуля.'; }
        if (($this->request->server['REQUEST_METHOD'] ?? '') !== 'POST') { $json['error']['warning'] = 'Используйте форму настроек.'; }
        $defaults = ['max_url' => 'https://max.ru/u/f9LHodD0cOL-UfrTsNUzC_z68r0fqBMHdlN1bYIq5WIQJ3jV0DtfmFPuHyM', 'seo_title' => 'Москва за МКАД — выходные ближе, чем кажется', 'seo_description' => 'Готовые маршруты выходного дня из Москвы без машины. Сергиев Посад, Коломна, Звенигород. Идеи для поездок и подробности в канале MAX «Москва за МКАД».', 'intro' => '', 'heading_1' => 'Не ждите', 'heading_2' => 'отпуска.'];
        $settings = ['module_mkad_landing_status' => empty($this->request->post['module_mkad_landing_status']) ? 0 : 1];
        foreach ($defaults as $key => $default) {
            $raw = $this->request->post['module_mkad_landing_' . $key] ?? $default;
            if (!is_string($raw)) { $json['error']['warning'] = 'Некорректный формат поля.'; continue; }
            // OpenCart cleans request values with htmlspecialchars; decode once before saving plain text.
            $value = html_entity_decode($raw, ENT_QUOTES, 'UTF-8');
            $limit = str_starts_with($key, 'heading_') ? 100 : ($key === 'intro' ? 700 : ($key === 'seo_description' ? 400 : ($key === 'seo_title' ? 160 : 500)));
            if (mb_strlen($value, 'UTF-8') > $limit) { $json['error']['warning'] = 'Превышена допустимая длина текста.'; }
            $settings['module_mkad_landing_' . $key] = $value;
        }
        $max = trim($settings['module_mkad_landing_max_url'] ?? '');
        $parts = parse_url($max);
        if (!$parts || strtolower($parts['scheme'] ?? '') !== 'https' || !in_array(strtolower($parts['host'] ?? ''), ['max.ru', 'www.max.ru'], true) || isset($parts['user']) || isset($parts['pass']) || isset($parts['port']) || preg_match('/[\x00-\x20]/', $max)) { $json['error']['warning'] = 'Укажите HTTPS-ссылку на max.ru без логина, порта и пробелов.'; }
        if (!$json) {
            $settings['module_mkad_landing_max_url'] = $max;
            $this->load->model('setting/setting');
            $this->model_setting_setting->editSetting('module_mkad_landing', $settings, 0);
            // Exactly one of this five-module collection may own the default store homepage.
            if ($settings['module_mkad_landing_status']) {
                foreach (['hz_landing', 'yp_landing', 'obzhito_landing', 'kroshka_landing'] as $other) { $this->model_setting_setting->editValue('module_' . $other, 'module_' . $other . '_status', '0', 0); }
            }
            $this->cache->delete('setting');
            $json['success'] = 'Настройки сохранены. Если лендинг включён, остальные лендинги этой коллекции отключены.';
        }
        $this->response->addHeader('Content-Type: application/json');
        $this->response->setOutput(json_encode($json, JSON_UNESCAPED_UNICODE));
    }
    public function install(): void {
        $this->load->model('setting/event');
        $this->model_setting_event->deleteEventByCode('mkad_landing_home');
        $this->model_setting_event->addEvent(['code' => 'mkad_landing_home', 'description' => 'Москва за МКАД homepage landing', 'trigger' => 'catalog/controller/common/home/before', 'action' => 'extension/mkad_landing/module/mkad_landing.before', 'status' => 1, 'sort_order' => 100]);
    }
    public function uninstall(): void {
        $this->load->model('setting/event');
        $this->model_setting_event->deleteEventByCode('mkad_landing_home');
        $this->load->model('setting/setting');
        $this->model_setting_setting->deleteSetting('module_mkad_landing', 0);
        $this->cache->delete('setting');
    }
}
