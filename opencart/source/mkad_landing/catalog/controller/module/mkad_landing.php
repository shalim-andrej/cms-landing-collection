<?php
namespace Opencart\Catalog\Controller\Extension\MkadLanding\Module;
/** Homepage-only landing. Does not replace product/cart/checkout templates. */
class MkadLanding extends \Opencart\System\Engine\Controller {
    public function before(string &$route, array &$args) {
        if ($route === 'common/home' && (int)$this->config->get('config_store_id') === 0 && $this->config->get('module_mkad_landing_status')) {
            $route = 'extension/mkad_landing/module/mkad_landing';
            // 4.0's front dispatcher needs an Action; 4.1 also observes the changed route.
            return new \Opencart\System\Engine\Action($route);
        }
        return null;
    }
    public function index(): void {
        if ((int)$this->config->get('config_store_id') !== 0 || !$this->config->get('module_mkad_landing_status')) {
            $this->response->redirect($this->url->link('common/home'));
            return;
        }
        $defaults = ['max_url' => 'https://max.ru/u/f9LHodD0cOL-UfrTsNUzC_z68r0fqBMHdlN1bYIq5WIQJ3jV0DtfmFPuHyM', 'seo_title' => 'Москва за МКАД — выходные ближе, чем кажется', 'seo_description' => 'Готовые маршруты выходного дня из Москвы без машины. Сергиев Посад, Коломна, Звенигород. Идеи для поездок и подробности в канале MAX «Москва за МКАД».', 'intro' => '', 'heading_1' => 'Не ждите', 'heading_2' => 'отпуска.'];
        $e = static fn($v) => htmlspecialchars((string)$v, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
        $plain = function($key) use ($defaults) { $name = 'module_mkad_landing_' . $key; $value = $this->config->get($name); return $this->config->has($name) && is_string($value) ? $value : ($defaults[$key] ?? ''); };
        $data = [];
        foreach ($defaults as $key => $value) { $data[$key] = $e($plain($key)); }
        foreach ($defaults as $key => $value) { if (str_starts_with($key, 'heading_')) { $data[$key] = nl2br($e($plain($key)), false); } }
        $intro = trim($plain('intro'));
        $data['intro'] = $intro === '' ? 'Готовые маршруты из Москвы без машины.<br>Полные описания — в MAX.' : nl2br($e($intro), false);
        $max = trim($plain('max_url'));
        $parts = parse_url($max);
        if (!$parts || strtolower($parts['scheme'] ?? '') !== 'https' || !in_array(strtolower($parts['host'] ?? ''), ['max.ru', 'www.max.ru'], true) || isset($parts['user']) || isset($parts['pass']) || isset($parts['port']) || preg_match('/[\x00-\x20]/', $max)) { $max = 'https://max.ru/u/f9LHodD0cOL-UfrTsNUzC_z68r0fqBMHdlN1bYIq5WIQJ3jV0DtfmFPuHyM'; }
        $data['max_url'] = $e($max);
        // Root-relative assets work on a domain and in a subdirectory, without mixed content.
        $root = rtrim((string)parse_url($this->config->get('config_url') ?: HTTP_SERVER, PHP_URL_PATH), '/');
        $data['asset'] = $e($root . '/extension/mkad_landing/catalog/view');
        $this->document->setTitle($plain('seo_title'));
        $this->document->setDescription($plain('seo_description'));
        $this->response->addHeader('Content-Type: text/html; charset=utf-8');
        $this->response->setOutput($this->load->view('extension/mkad_landing/module/mkad_landing', $data));
    }
}
