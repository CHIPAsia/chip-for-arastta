<?php
/**
 * @package     CHIP Payment Gateway for Arastta eCommerce
 * @copyright   2018-2026 CHIPAsia. All rights reserved.
 * @license     GNU GPL version 3; see LICENSE.txt
 * @link        https://www.chip-in.asia
 */

class ControllerPaymentChip extends Controller {
    private $error = array();

    public function index() {
        $this->load->language('payment/chip');

        $this->document->setTitle($this->language->get('heading_title'));

        $this->load->model('setting/setting');
        $this->load->model('localisation/order_status');
        $this->load->model('localisation/geo_zone');
        $this->load->model('localisation/language');

        if (($this->request->server['REQUEST_METHOD'] == 'POST') && $this->validate()) {
            unset($this->request->post['chip_module']);

            $this->model_setting_setting->editSetting('chip', $this->request->post);

            $this->session->data['success'] = $this->language->get('text_success');

            if (isset($this->request->post['button']) and $this->request->post['button'] == 'save') {
                $route = $this->request->get['route'];
                $module_id = '';
                if (isset($this->request->get['module_id'])) {
                    $module_id = '&module_id=' . $this->request->get['module_id'];
                } elseif ($this->db->getLastId()) {
                    $module_id = '&module_id=' . $this->db->getLastId();
                }
                $this->response->redirect($this->url->link($route, 'token=' . $this->session->data['token'] . $module_id, 'SSL'));
            }

            $this->response->redirect($this->url->link('extension/payment', 'token=' . $this->session->data['token'], 'SSL'));
        }

        $data['heading_title'] = $this->language->get('heading_title');

        $data['text_edit'] = $this->language->get('text_edit');
        $data['text_enabled'] = $this->language->get('text_enabled');
        $data['text_disabled'] = $this->language->get('text_disabled');
        $data['text_all_zones'] = $this->language->get('text_all_zones');
        $data['text_yes'] = $this->language->get('text_yes');
        $data['text_no'] = $this->language->get('text_no');
        $data['text_payment'] = $this->language->get('text_payment');

        $data['tab_general'] = $this->language->get('tab_general');
        $data['tab_order_status'] = $this->language->get('tab_order_status');
        $data['tab_api_details'] = $this->language->get('tab_api_details');
        $data['tab_checkout'] = $this->language->get('tab_checkout');
        $data['tab_troubleshoot'] = $this->language->get('tab_troubleshoot');
        $data['tab_report'] = $this->language->get('tab_report');

        $data['entry_payment_name'] = $this->language->get('entry_payment_name');
        $data['entry_secret_key'] = $this->language->get('entry_secret_key');
        $data['entry_brand_id'] = $this->language->get('entry_brand_id');
        $data['entry_webhook_url'] = $this->language->get('entry_webhook_url');
        $data['entry_public_key'] = $this->language->get('entry_public_key');
        $data['entry_general_public_key'] = $this->language->get('entry_general_public_key');
        $data['entry_payment_method_whitelist'] = $this->language->get('entry_payment_method_whitelist');
        $data['entry_purchase_send_receipt'] = $this->language->get('entry_purchase_send_receipt');
        $data['entry_due_strict'] = $this->language->get('entry_due_strict');
        $data['entry_due_strict_timing'] = $this->language->get('entry_due_strict_timing');
        $data['entry_time_zone'] = $this->language->get('entry_time_zone');
        $data['entry_debug'] = $this->language->get('entry_debug');
        $data['entry_convert_to_processing'] = $this->language->get('entry_convert_to_processing');
        $data['entry_disable_success_redirect'] = $this->language->get('entry_disable_success_redirect');
        $data['entry_disable_success_callback'] = $this->language->get('entry_disable_success_callback');

        $data['entry_total'] = $this->language->get('entry_total');
        $data['entry_geo_zone'] = $this->language->get('entry_geo_zone');
        $data['entry_status'] = $this->language->get('entry_status');
        $data['entry_sort_order'] = $this->language->get('entry_sort_order');

        $data['entry_canceled_behavior'] = $this->language->get('entry_canceled_behavior');
        $data['entry_failed_behavior'] = $this->language->get('entry_failed_behavior');
        $data['entry_canceled_order_status'] = $this->language->get('entry_canceled_order_status');
        $data['entry_failed_order_status'] = $this->language->get('entry_failed_order_status');
        $data['entry_paid_order_status'] = $this->language->get('entry_paid_order_status');
        $data['entry_refunded_order_status'] = $this->language->get('entry_refunded_order_status');
        $data['entry_pending_order_status'] = $this->language->get('entry_pending_order_status');

        $data['entry_allow_instruction'] = $this->language->get('entry_allow_instruction');
        $data['entry_instruction'] = $this->language->get('entry_instruction');

        $data['help_payment_name'] = $this->language->get('help_payment_name');
        $data['help_secret_key'] = $this->language->get('help_secret_key');
        $data['help_brand_id'] = $this->language->get('help_brand_id');
        $data['help_webhook_url'] = $this->language->get('help_webhook_url');
        $data['help_public_key'] = $this->language->get('help_public_key');
        $data['help_general_public_key'] = $this->language->get('help_general_public_key');
        $data['help_payment_method_whitelist'] = $this->language->get('help_payment_method_whitelist');
        $data['help_due_strict'] = $this->language->get('help_due_strict');
        $data['help_due_strict_timing'] = $this->language->get('help_due_strict_timing');
        $data['help_total'] = $this->language->get('help_total');
        $data['help_status'] = $this->language->get('help_status');
        $data['help_sort_order'] = $this->language->get('help_sort_order');
        $data['help_canceled_order_status'] = $this->language->get('help_canceled_order_status');
        $data['help_failed_order_status'] = $this->language->get('help_failed_order_status');
        $data['help_paid_order_status'] = $this->language->get('help_paid_order_status');
        $data['help_refunded_order_status'] = $this->language->get('help_refunded_order_status');
        $data['help_pending_order_status'] = $this->language->get('help_pending_order_status');
        $data['help_allow_instruction'] = $this->language->get('help_allow_instruction');
        $data['help_instruction'] = $this->language->get('help_instruction');
        $data['help_time_zone'] = $this->language->get('help_time_zone');
        $data['help_convert_to_processing'] = $this->language->get('help_convert_to_processing');
        $data['help_disable_success_redirect'] = $this->language->get('help_disable_success_redirect');
        $data['help_disable_success_callback'] = $this->language->get('help_disable_success_callback');
        $data['help_canceled_behavior'] = $this->language->get('help_canceled_behavior');
        $data['help_failed_behavior'] = $this->language->get('help_failed_behavior');

        $data['button_save'] = $this->language->get('button_save');
        $data['button_savenew'] = $this->language->get('button_savenew');
        $data['button_saveclose'] = $this->language->get('button_saveclose');
        $data['button_cancel'] = $this->language->get('button_cancel');

        if (isset($this->error['warning'])) {
            $data['error_warning'] = $this->error['warning'];
        } else {
            $data['error_warning'] = '';
        }

        $data['breadcrumbs'] = array();

        $data['breadcrumbs'][] = array(
            'text' => $this->language->get('text_home'),
            'href' => $this->url->link('common/dashboard', 'token=' . $this->session->data['token'], 'SSL')
        );

        $data['breadcrumbs'][] = array(
            'text' => $this->language->get('text_payment'),
            'href' => $this->url->link('extension/payment', 'token=' . $this->session->data['token'], 'SSL')
        );

        $data['breadcrumbs'][] = array(
            'text' => $this->language->get('heading_title'),
            'href' => $this->url->link('payment/chip', 'token=' . $this->session->data['token'], 'SSL')
        );

        $data['action'] = $this->url->link('payment/chip', 'token=' . $this->session->data['token'], 'SSL');

        $data['cancel'] = $this->url->link('extension/payment', 'token=' . $this->session->data['token'], 'SSL');

        $languages = $this->model_localisation_language->getLanguages();

        foreach ($languages as $language) {
            if (isset($this->error['instruction_' . $language['language_id']])) {
                $data['error_instruction_' . $language['language_id']] = $this->error['instruction_' . $language['language_id']];
            } else {
                $data['error_instruction_' . $language['language_id']] = '';
            }

            if (isset($this->error['payment_name_' . $language['language_id']])) {
                $data['error_payment_name_' . $language['language_id']] = $this->error['payment_name_' . $language['language_id']];
            } else {
                $data['error_payment_name_' . $language['language_id']] = '';
            }

            if (isset($this->request->post['chip_instruction_' . $language['language_id']])) {
                $data['chip_instruction_' . $language['language_id']] = $this->request->post['chip_instruction_' . $language['language_id']];
            } else {
                $data['chip_instruction_' . $language['language_id']] = $this->config->get('chip_instruction_' . $language['language_id']);
            }

            if (isset($this->request->post['chip_payment_name_' . $language['language_id']])) {
                $data['chip_payment_name_' . $language['language_id']] = $this->request->post['chip_payment_name_' . $language['language_id']];
            } else {
                $data['chip_payment_name_' . $language['language_id']] = $this->config->get('chip_payment_name_' . $language['language_id']);
            }
        }

        $data['languages'] = $languages;

        if (isset($this->error['secret_key'])) {
            $data['error_secret_key'] = $this->error['secret_key'];
        } else {
            $data['error_secret_key'] = '';
        }

        if (isset($this->error['brand_id'])) {
            $data['error_brand_id'] = $this->error['brand_id'];
        } else {
            $data['error_brand_id'] = '';
        }

        if (isset($this->error['public_key'])) {
            $data['error_public_key'] = $this->error['public_key'];
        } else {
            $data['error_public_key'] = '';
        }

        if (isset($this->error['due_strict_timing'])) {
            $data['error_due_strict_timing'] = $this->error['due_strict_timing'];
        } else {
            $data['error_due_strict_timing'] = '';
        }

        if (isset($this->request->post['chip_secret_key'])) {
            $data['chip_secret_key'] = $this->request->post['chip_secret_key'];
        } else {
            $data['chip_secret_key'] = $this->config->get('chip_secret_key');
        }

        if (isset($this->request->post['chip_brand_id'])) {
            $data['chip_brand_id'] = $this->request->post['chip_brand_id'];
        } else {
            $data['chip_brand_id'] = $this->config->get('chip_brand_id');
        }

        if (isset($this->request->post['chip_public_key'])) {
            $data['chip_public_key'] = $this->request->post['chip_public_key'];
        } else {
            $data['chip_public_key'] = $this->config->get('chip_public_key');
        }

        if (isset($this->request->post['chip_general_public_key'])) {
            $data['chip_general_public_key'] = $this->request->post['chip_general_public_key'];
        } else {
            $data['chip_general_public_key'] = $this->config->get('chip_general_public_key');
        }

        if (isset($this->request->post['chip_payment_method_whitelist'])) {
            $data['chip_payment_method_whitelist'] = $this->request->post['chip_payment_method_whitelist'];
        } elseif ($this->config->get('chip_payment_method_whitelist')) {
            $data['chip_payment_method_whitelist'] = $this->config->get('chip_payment_method_whitelist');
        } else {
            $data['chip_payment_method_whitelist'] = array();
        }

        $data['chip_available_payment_methods'] = array('fpx', 'fpx_b2b1', 'mastercard', 'maestro', 'visa', 'razer_atome', 'razer_grabpay', 'razer_maybankqr', 'shopee_pay', 'razer_tng', 'duitnow_qr', 'crypto_coin');

        $data['chip_payment_method_labels'] = array(
            'fpx'             => 'FPX',
            'fpx_b2b1'        => 'FPX B2B1',
            'mastercard'      => 'Mastercard',
            'maestro'         => 'Maestro',
            'visa'            => 'Visa',
            'razer_atome'     => 'Atome',
            'razer_grabpay'   => 'GrabPay',
            'razer_maybankqr' => 'Maybank QR',
            'shopee_pay'      => 'ShopeePay',
            'razer_tng'       => "Touch 'n Go",
            'duitnow_qr'      => 'DuitNow QR',
            'crypto_coin'     => 'Crypto Coin',
        );

        if (isset($this->request->post['chip_purchase_send_receipt'])) {
            $data['chip_purchase_send_receipt'] = $this->request->post['chip_purchase_send_receipt'];
        } else {
            $data['chip_purchase_send_receipt'] = $this->config->get('chip_purchase_send_receipt');
        }

        if (isset($this->request->post['chip_due_strict'])) {
            $data['chip_due_strict'] = $this->request->post['chip_due_strict'];
        } else {
            $data['chip_due_strict'] = $this->config->get('chip_due_strict');
        }

        if (isset($this->request->post['chip_due_strict_timing'])) {
            $data['chip_due_strict_timing'] = $this->request->post['chip_due_strict_timing'];
        } else {
            $data['chip_due_strict_timing'] = !empty($this->config->get('chip_due_strict_timing')) ? $this->config->get('chip_due_strict_timing') : '60';
        }

        if (isset($this->request->post['chip_total'])) {
            $data['chip_total'] = $this->request->post['chip_total'];
        } else {
            $data['chip_total'] = $this->config->get('chip_total');
        }

        if (isset($this->request->post['chip_canceled_order_status_id'])) {
            $data['chip_canceled_order_status_id'] = $this->request->post['chip_canceled_order_status_id'];
        } else {
            $data['chip_canceled_order_status_id'] = $this->config->get('chip_canceled_order_status_id');
        }

        if (isset($this->request->post['chip_failed_order_status_id'])) {
            $data['chip_failed_order_status_id'] = $this->request->post['chip_failed_order_status_id'];
        } else {
            $data['chip_failed_order_status_id'] = $this->config->get('chip_failed_order_status_id');
        }

        if (isset($this->request->post['chip_paid_order_status_id'])) {
            $data['chip_paid_order_status_id'] = $this->request->post['chip_paid_order_status_id'];
        } else {
            $data['chip_paid_order_status_id'] = $this->config->get('chip_paid_order_status_id');
        }

        if (isset($this->request->post['chip_refunded_order_status_id'])) {
            $data['chip_refunded_order_status_id'] = $this->request->post['chip_refunded_order_status_id'];
        } else {
            $data['chip_refunded_order_status_id'] = $this->config->get('chip_refunded_order_status_id');
        }

        if (isset($this->request->post['chip_pending_order_status_id'])) {
            $data['chip_pending_order_status_id'] = $this->request->post['chip_pending_order_status_id'];
        } else {
            $data['chip_pending_order_status_id'] = $this->config->get('chip_pending_order_status_id');
        }

        if (isset($this->request->post['chip_allow_instruction'])) {
            $data['chip_allow_instruction'] = $this->request->post['chip_allow_instruction'];
        } else {
            $data['chip_allow_instruction'] = $this->config->get('chip_allow_instruction');
        }

        if (isset($this->request->post['chip_convert_to_processing'])) {
            $data['chip_convert_to_processing'] = $this->request->post['chip_convert_to_processing'];
        } else {
            $data['chip_convert_to_processing'] = $this->config->get('chip_convert_to_processing');
        }

        if (isset($this->request->post['chip_canceled_behavior'])) {
            $data['chip_canceled_behavior'] = $this->request->post['chip_canceled_behavior'];
        } else {
            $data['chip_canceled_behavior'] = $this->config->get('chip_canceled_behavior');
        }

        if (isset($this->request->post['chip_failed_behavior'])) {
            $data['chip_failed_behavior'] = $this->request->post['chip_failed_behavior'];
        } else {
            $data['chip_failed_behavior'] = $this->config->get('chip_failed_behavior');
        }

        if (isset($this->request->post['chip_disable_success_redirect'])) {
            $data['chip_disable_success_redirect'] = $this->request->post['chip_disable_success_redirect'];
        } else {
            $data['chip_disable_success_redirect'] = $this->config->get('chip_disable_success_redirect');
        }

        if (isset($this->request->post['chip_disable_success_callback'])) {
            $data['chip_disable_success_callback'] = $this->request->post['chip_disable_success_callback'];
        } else {
            $data['chip_disable_success_callback'] = $this->config->get('chip_disable_success_callback');
        }

        if (isset($this->request->post['chip_debug'])) {
            $data['chip_debug'] = $this->request->post['chip_debug'];
        } else {
            $data['chip_debug'] = $this->config->get('chip_debug');
        }

        $modified_time_zones = DateTimeZone::listIdentifiers(DateTimeZone::ALL);

        if (($key = array_search('Asia/Kuala_Lumpur', $modified_time_zones)) !== false) {
            unset($modified_time_zones[$key]);
            array_unshift($modified_time_zones, 'Asia/Kuala_Lumpur');
        }

        $data['time_zones'] = $modified_time_zones;

        if (isset($this->request->post['chip_time_zone'])) {
            $data['chip_time_zone'] = $this->request->post['chip_time_zone'];
        } else {
            $data['chip_time_zone'] = $this->config->get('chip_time_zone');
        }

        $data['order_statuses'] = $this->model_localisation_order_status->getOrderStatuses();

        if (isset($this->request->post['chip_geo_zone_id'])) {
            $data['chip_geo_zone_id'] = $this->request->post['chip_geo_zone_id'];
        } else {
            $data['chip_geo_zone_id'] = $this->config->get('chip_geo_zone_id');
        }

        $data['geo_zones'] = $this->model_localisation_geo_zone->getGeoZones();

        if (isset($this->request->post['chip_status'])) {
            $data['chip_status'] = $this->request->post['chip_status'];
        } else {
            $data['chip_status'] = $this->config->get('chip_status');
        }

        if (isset($this->request->post['chip_sort_order'])) {
            $data['chip_sort_order'] = $this->request->post['chip_sort_order'];
        } else {
            $data['chip_sort_order'] = $this->config->get('chip_sort_order');
        }

        $data['canceled_behaviors'] = array(
            'missing_order' => $this->language->get('behavior_missing_order'),
            'cancel_order' => $this->language->get('behavior_cancel_order'),
        );

        $data['failed_behaviors'] = array(
            'missing_order' => $this->language->get('behavior_missing_order'),
            'fail_order' => $this->language->get('behavior_fail_order'),
        );

        $data['webhook'] = HTTPS_CATALOG . 'index.php?route=payment/chip/success_callback';

        $data['report'] = $this->getReport();

        $data['header'] = $this->load->controller('common/header');
        $data['column_left'] = $this->load->controller('common/column_left');
        $data['footer'] = $this->load->controller('common/footer');

        $this->response->setOutput($this->load->view('payment/chip.tpl', $data));
    }

    protected function validate() {
        if (!$this->user->hasPermission('modify', 'payment/chip')) {
            $this->error['warning'] = $this->language->get('error_permission');
        }

        $this->load->model('localisation/language');

        $languages = $this->model_localisation_language->getLanguages();

        foreach ($languages as $language) {
            if (isset($this->request->post['chip_allow_instruction']) && $this->request->post['chip_allow_instruction'] == '1' && !$this->request->post['chip_instruction_' . $language['language_id']]) {
                $this->error['instruction_' . $language['language_id']] = $this->language->get('error_instruction');
            }

            if (!$this->request->post['chip_payment_name_' . $language['language_id']]) {
                $this->error['payment_name_' . $language['language_id']] = $this->language->get('error_payment_name');
            }
        }

        if ($this->request->post['chip_secret_key']) {
            $this->configure_general_public_key();
        } else {
            $this->error['secret_key'] = $this->language->get('error_secret_key');
        }

        if (!$this->request->post['chip_due_strict_timing']) {
            $this->error['due_strict_timing'] = $this->language->get('error_due_strict_timing');
        }

        if (!$this->request->post['chip_brand_id']) {
            $this->error['brand_id'] = $this->language->get('error_brand_id');
        }

        if ($this->request->post['chip_public_key']) {
            $public_key_validity = openssl_pkey_get_public($this->request->post['chip_public_key']);

            if (!$public_key_validity) {
                $this->error['public_key'] = $this->language->get('error_public_key');
            }
        }

        return !$this->error;
    }

    public function install() {
        $this->load->language('payment/chip');

        if (!$this->user->hasPermission('modify', 'extension/payment')) {
            $this->session->data['error'] = $this->language->get('error_permission');
            $this->response->redirect($this->url->link('extension/payment', 'token=' . $this->session->data['token'], 'SSL'));
            return;
        }

        $this->load->model('payment/chip');
        $this->model_payment_chip->install();
    }

    public function uninstall() {
        $this->load->language('payment/chip');

        if (!$this->user->hasPermission('modify', 'extension/payment')) {
            $this->session->data['error'] = $this->language->get('error_permission');
            $this->response->redirect($this->url->link('extension/payment', 'token=' . $this->session->data['token'], 'SSL'));
            return;
        }

        $this->load->model('payment/chip');
        $this->model_payment_chip->uninstall();
    }

    private function configure_general_public_key() {
        $this->load->model('payment/chip');
        $this->model_payment_chip->set_keys($this->request->post['chip_secret_key'], '');
        $general_public_key = str_replace('\n', "\n", $this->model_payment_chip->get_public_key());

        if (isset($general_public_key['__all__'])) {
            $this->error['secret_key'] = implode('. ', $general_public_key['__all__'][0]);
            return false;
        }

        if (empty($general_public_key) OR !openssl_pkey_get_public($general_public_key)) {
            $this->error['secret_key'] = $this->language->get('error_secret_key_invalid');
            return false;
        }

        $this->request->post['chip_general_public_key'] = $general_public_key;
        return true;
    }

    public function getReport() {
        $page = isset($this->request->get['page']) ? (int)$this->request->get['page'] : 1;
        $limit = $this->config->get('config_limit_admin');
        $start = ($page - 1) * $limit;

        // Get total count
        $total_query = $this->db->query("SELECT COUNT(*) as total FROM `" . DB_PREFIX . "chip_report`");
        $total = $total_query->row['total'];

        // Get paginated reports
        $reports = $this->db->query("SELECT * FROM `" . DB_PREFIX . "chip_report` ORDER BY `date_added` DESC LIMIT " . (int)$start . ", " . (int)$limit);

        $data = array();
        $data['reports'] = array();
        if ($reports->num_rows) {
            foreach ($reports->rows as $report) {
                $order_url = $this->url->link('sale/order', 'token=' . $this->session->data['token'] . '&order_id=' . $report['order_id']);
                $data['reports'][] = array(
                    'order_id' => $report['order_id'],
                    'order' => $order_url,
                    'chip_id' => $report['chip_id'],
                    'status' => $report['status'],
                    'amount' => $report['amount'],
                    'environment_type' => $report['environment_type'],
                    'date_added' => date('Y-m-d H:i:s', strtotime($report['date_added']))
                );
            }
        }

        // Pagination
        $pagination = new Pagination();
        $pagination->total = $total;
        $pagination->page = $page;
        $pagination->limit = $this->config->get('config_limit_admin');
        $pagination->url = $this->url->link('payment/chip', 'token=' . $this->session->data['token'] . '&page={page}');
        $data['report_pagination'] = $pagination->render();

        // Load language
        $this->language->load('payment/chip');
        $data['column_order'] = $this->language->get('column_order');
        $data['column_chip_id'] = $this->language->get('column_chip_id');
        $data['column_status'] = $this->language->get('column_status');
        $data['column_amount'] = $this->language->get('column_amount');
        $data['column_environment'] = $this->language->get('column_environment');
        $data['column_date_added'] = $this->language->get('column_date_added');
        $data['text_no_results'] = $this->language->get('text_no_results');

        return $this->load->view('payment/chip_report.tpl', $data);
    }
}
