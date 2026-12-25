<?php
/**
 * @package     CHIP Payment Gateway for Arastta eCommerce
 * @copyright   2018-2026 CHIPAsia. All rights reserved.
 * @license     GNU GPL version 3; see LICENSE.txt
 * @link        https://www.chip-in.asia
 */

class ControllerPaymentChip extends Controller {
    public function index() {
        $this->language->load('payment/chip');

        $data['text_instruction'] = $this->language->get('text_instruction');

        $data['chip_allow_instruction'] = $this->config->get('chip_allow_instruction');
        $data['chip_instruction'] = nl2br(htmlspecialchars(html_entity_decode((string) $this->config->get('chip_instruction_' . $this->config->get('config_language_id')), ENT_QUOTES, 'UTF-8'), ENT_QUOTES, 'UTF-8'));

        $data['button_continue'] = $this->language->get('button_continue');
        $data['button_continue_action'] = $this->url->link('payment/chip/create_purchase', '', 'SSL');

        /**
         * Clear stale CHIP session data for a different order, but keep it for this order so pending-purchase reuse can work.
         */
        if (!isset($this->session->data['chip']['reference'])
            || !isset($this->session->data['order_id'])
            || (string) $this->session->data['chip']['reference'] !== (string) $this->session->data['order_id']) {
            unset($this->session->data['chip']);
        }

        if (file_exists(DIR_TEMPLATE . $this->config->get('config_template') . '/template/payment/chip.tpl')) {
            return $this->load->view($this->config->get('config_template') . '/template/payment/chip.tpl', $data);
        } else {
            return $this->load->view('default/template/payment/chip.tpl', $data);
        }
    }

    public function create_purchase() {
        if ($this->session->data['payment_method']['code'] != 'chip') {
            exit;
        }

        $this->load->model('payment/chip');
        $this->load->model('checkout/order');

        $this->language->load('payment/chip');

        $order_info = $this->model_checkout_order->getOrder($this->session->data['order_id']);
        $products = $this->model_checkout_order->getOrderProducts($this->session->data['order_id']);

        /* Reject if MYR currency is not set up */

        if (!$this->currency->has('MYR')) {
            $this->session->data['error'] = $this->language->get('pending_myr_setup');
            $this->response->redirect($this->url->link('checkout/checkout', '', 'SSL'));
            return;
        }

        $total_override = $order_info['total'];

        if ($this->config->get('chip_convert_to_processing') == 0 AND $this->config->get('config_currency') != 'MYR') {
            $this->session->data['error'] = $this->language->get('convert_to_processing_disabled');
            $this->response->redirect($this->url->link('checkout/checkout', '', 'SSL'));
            return;
        }

        if ($this->config->get('config_currency') != 'MYR') {
            $total_override = $this->currency->convert($order_info['total'], $this->config->get('config_currency'), 'MYR');
        }

        $existing_report = $this->model_payment_chip->getReportByOrderId($this->session->data['order_id']);

        if ($existing_report
            && in_array($existing_report['status'], array('pending', 'created'), true)
            && isset($this->session->data['chip']['checkout_url'], $this->session->data['chip']['id'])
            && (string) $this->session->data['chip']['id'] === (string) $existing_report['chip_id']
            && (int) round((float) $existing_report['amount'] * 100) === (int) round($total_override * 100)) {
            $created_at  = strtotime($existing_report['date_added']);
            $due_minutes = abs((int) $this->config->get('chip_due_strict_timing'));
            $max_age     = ($due_minutes > 0 ? $due_minutes : 15) * 60;

            if ($created_at && (time() - $created_at) <= $max_age) {
                $this->response->redirect($this->session->data['chip']['checkout_url']);
                return;
            }
        }

        $now  = time();
        $rate = isset($this->session->data['chip_purchase_rate']) && is_array($this->session->data['chip_purchase_rate'])
            ? $this->session->data['chip_purchase_rate']
            : array('window' => $now, 'count' => 0);

        if ($now - (int) $rate['window'] > 600) {
            $rate = array('window' => $now, 'count' => 0);
        }

        if ((int) $rate['count'] >= 5) {
            $this->session->data['error'] = $this->language->get('error_purchase_rate_limit');
            $this->response->redirect($this->url->link('checkout/checkout', '', 'SSL'));
            return;
        }

        $rate['count'] = (int) $rate['count'] + 1;
        $this->session->data['chip_purchase_rate'] = $rate;

        $params = array(
            'success_callback' => $this->url->link('payment/chip/success_callback', '', 'SSL'),
            'success_redirect' => $this->url->link('payment/chip/success_redirect', '', 'SSL'),
            'failure_redirect' => $this->url->link('checkout/checkout', '', 'SSL'),
            'cancel_redirect'  => $this->url->link('checkout/cart', '', 'SSL'),
            'creator_agent'    => 'ARASTTA: 1.0.0',
            'reference'        => $this->session->data['order_id'],
            'platform'         => 'arastta',
            'send_receipt'     => $this->config->get('chip_purchase_send_receipt'),
            'due'              => time() + (abs((int)$this->config->get('chip_due_strict_timing')) * 60),
            'brand_id'         => $this->config->get('chip_brand_id'),
            'client'           => array(),
            'purchase'         => array(
                'total_override' => round($total_override * 100),
                'timezone'       => $this->config->get('chip_time_zone'),
                'currency'       => 'MYR',
                'due_strict'     => $this->config->get('chip_due_strict'),
                'products'       => array(),
            ),
        );

        $payment_method_whitelist = $this->config->get('chip_payment_method_whitelist');
        if (is_array($payment_method_whitelist) AND sizeof($payment_method_whitelist) > 0) {
            $params['payment_method_whitelist'] = $this->model_payment_chip->resolve_payment_method_whitelist(
                $payment_method_whitelist,
                'MYR',
                $params['purchase']['total_override']
            );
        }

        if ($this->config->get('chip_disable_success_redirect')) {
            unset($params['success_redirect']);
        }

        if ($this->config->get('chip_disable_success_callback')) {
            unset($params['success_callback']);
        }

        if ($this->config->get('chip_canceled_behavior') == 'cancel_order') {
            $params['cancel_redirect'] = $this->url->link('payment/chip/cancel_redirect', '', 'SSL');
        }

        if ($this->config->get('chip_failed_behavior') == 'fail_order') {
            $params['failure_redirect'] = $this->url->link('payment/chip/failure_redirect', '', 'SSL');
        }

        foreach ($products as $product) {
            $product_price = $this->currency->convert($product['price'], $this->config->get('config_currency'), 'MYR');

            $params['purchase']['products'][] = array(
                'name' => substr($product['name'], 0, 256),
                'quantity' => $product['quantity'],
                'price' => round($product_price * 100),
                'category' => $product['product_id']
            );
        }

        if (!empty($order_info['comment'])) {
            $params['purchase']['notes'] = substr($order_info['comment'], 0, 10000);
        }

        if (!empty($order_info['email'])) {
            $params['client']['email'] = $order_info['email'];
        }

        if (!empty($order_info['telephone'])) {
            $params['client']['phone'] = $order_info['telephone'];
        }

        $params_client_full_name = array();
        if ($order_info['payment_firstname']) {
            $params_client_full_name[] = $order_info['payment_firstname'];
        }

        if ($order_info['payment_lastname']) {
            $params_client_full_name[] = ' ' . $order_info['payment_lastname'];
        }

        if (!empty(trim(implode($params_client_full_name)))) {
            $params['client']['full_name'] = substr(implode($params_client_full_name), 0, 30);
        }

        /* Start of payment information */

        $params_client_street_address = array();
        if (!empty($order_info['payment_address_1'])) {
            $params_client_street_address[] = $order_info['payment_address_1'];
        }

        if (!empty($order_info['payment_address_2'])) {
            $params_client_street_address[] = $order_info['payment_address_2'];
        }

        if (!empty($params_client_street_address)) {
            $params['client']['street_address'] = substr(implode($params_client_street_address), 0, 128);
        }

        if (!empty($order_info['payment_postcode'])) {
            $params['client']['zip_code'] = substr($order_info['payment_postcode'], 0, 32);
        }

        if (!empty($order_info['payment_city'])) {
            $params['client']['city'] = substr($order_info['payment_city'], 0, 128);
        }

        if (!empty($order_info['payment_iso_code_2'])) {
            $params['client']['country'] = $order_info['payment_iso_code_2'];
        }

        /* End of payment information */
        /* Start of shipping information */

        $params_client_shipping_street_address = array();
        if (!empty($order_info['shipping_address_1'])) {
            $params_client_shipping_street_address[] = $order_info['shipping_address_1'];
        }

        if (!empty($order_info['shipping_address_2'])) {
            $params_client_shipping_street_address[] = ' ' . $order_info['shipping_address_2'];
        }

        if (!empty($params_client_shipping_street_address)) {
            $params['client']['shipping_street_address'] = substr(implode($params_client_shipping_street_address), 0, 128);
        }

        if (!empty($order_info['shipping_postcode'])) {
            $params['client']['shipping_zip_code'] = substr($order_info['shipping_postcode'], 0, 32);
        }

        if (!empty($order_info['shipping_city'])) {
            $params['client']['shipping_city'] = substr($order_info['shipping_city'], 0, 128);
        }

        if (!empty($order_info['shipping_iso_code_2'])) {
            $params['client']['shipping_country'] = $order_info['shipping_iso_code_2'];
        }

        /* End of shipping information */

        $this->model_payment_chip->set_keys($this->config->get('chip_secret_key'), '');

        $purchase = $this->model_payment_chip->create_purchase($params);

        if (!array_key_exists('id', $purchase)) {
            $this->session->data['error'] = print_r($purchase, true);

            if ($this->config->get('chip_debug')) {
                $this->log->write('CHIP API /purchases/ failed for order #' . $this->session->data['order_id'] . '. Response Body: ' . json_encode($purchase));
            }

            $this->response->redirect($this->url->link('checkout/checkout', '', 'SSL'));
        }

        // Save to chip_report table
        $customer_id = $order_info['customer_id'];
        $chip_id = $purchase['id'];
        $order_id = $order_info['order_id'];
        $status = isset($purchase['status']) ? $purchase['status'] : 'pending';
        $amount = $params['purchase']['total_override'] / 100;
        $environment_type = isset($purchase['is_test']) && $purchase['is_test'] ? 'staging' : 'production';

        $this->model_payment_chip->addReport(array(
            'customer_id' => $customer_id,
            'chip_id' => $chip_id,
            'order_id' => $order_id,
            'status' => $status,
            'amount' => $amount,
            'environment_type' => $environment_type
        ));

        $this->session->data['chip'] = $purchase;

        $this->response->redirect($purchase['checkout_url']);
    }

    public function success_callback() {
        $this->load->model('checkout/order');
        $this->load->model('payment/chip');
        $this->language->load('payment/chip');

        $public_key = $this->config->get('chip_general_public_key');

        if (!isset($this->request->server['HTTP_X_SIGNATURE'])) {
            exit('No HTTP_X_SIGNATURE detected');
        }

        $HTTP_X_SIGNATURE = $this->request->server['HTTP_X_SIGNATURE'];

        $purchase_json = file_get_contents('php://input');

        if (openssl_verify($purchase_json, base64_decode($HTTP_X_SIGNATURE), $public_key, 'sha256WithRSAEncryption') != 1) {
            $this->response->addHeader($this->request->server['SERVER_PROTOCOL'] . '/1.1 401 Unauthorized');
            exit;
        }

        $purchase = json_decode($purchase_json, true);

        if (!is_array($purchase) || !isset($purchase['status'], $purchase['id'], $purchase['reference'])) {
            exit;
        }

        if ('paid' !== $purchase['status']) {
            exit;
        }

        $purchase_id = (string) $purchase['id'];
        $order_id    = $purchase['reference'];

        if (!$this->purchase_matches_order($purchase, $order_id)) {
            $this->response->addHeader($this->request->server['SERVER_PROTOCOL'] . '/1.1 403 Forbidden');
            exit;
        }

        $lock_id = preg_replace('/[^A-Za-z0-9_]/', '', $purchase_id);

        $this->db->query("SELECT GET_LOCK('chip_payment_$lock_id', 15);");

        $order_info = $this->model_checkout_order->getOrder($order_id);
        if ($order_info['order_status_id'] != $this->config->get('chip_paid_order_status_id')) {
            $this->model_checkout_order->addOrderHistory($order_id, $this->config->get('chip_paid_order_status_id'), $this->language->get('payment_successful') . ' ' . sprintf($this->language->get('chip_receipt_url'), $purchase_id), true);
            $payment_method = isset($purchase['transaction_data']['payment_method']) ? $purchase['transaction_data']['payment_method'] : '';
            $this->model_checkout_order->addOrderHistory($order_id, $this->config->get('chip_paid_order_status_id'), $this->language->get('payment_method') . strtoupper((string) $payment_method));

            if (isset($purchase['is_test']) && $purchase['is_test'] == true) {
                $this->model_checkout_order->addOrderHistory($order_id, $this->config->get('chip_paid_order_status_id'), $this->language->get('test_mode_disclaimer'));
            }
        }

        // Update chip_report status to paid
        $this->model_payment_chip->updateReportStatus($purchase_id, 'paid');

        $this->db->query("SELECT RELEASE_LOCK('chip_payment_$lock_id');");

        exit;
    }

    public function success_redirect() {
        $this->language->load('payment/chip');

        if (!isset($this->session->data['chip'])) {
            exit($this->language->get('invalid_redirect'));
        }

        $purchase_id = $this->session->data['chip']['id'];
        $order_id = $this->session->data['chip']['reference'];

        $this->load->model('checkout/order');
        $this->load->model('payment/chip');

        $this->model_payment_chip->set_keys($this->config->get('chip_secret_key'), '');
        $purchase = $this->model_payment_chip->get_purchase($purchase_id);

        if (!is_array($purchase) || !array_key_exists('id', $purchase)) {
            $this->session->data['error'] = print_r($purchase, true);

            if ($this->config->get('chip_debug')) {
                $this->log->write('CHIP API /purchases/' . $purchase_id . '/ failed for order #' . $order_id . '. Response Body: ' . json_encode($purchase));
            }

            $this->response->redirect($this->session->data['chip']['checkout_url'] . 'receipt/');
            return;
        }

        if ('paid' !== $purchase['status'] || !$this->purchase_matches_order($purchase, $order_id)) {
            if ($this->config->get('chip_debug')) {
                $this->log->write('CHIP redirect rejected for order #' . $order_id . ': purchase ' . $purchase_id . ' status ' . (isset($purchase['status']) ? $purchase['status'] : 'unknown'));
            }

            $this->session->data['error'] = $this->language->get('invalid_redirect');
            $this->response->redirect($this->url->link('checkout/checkout', '', 'SSL'));
            return;
        }

        unset($this->session->data['chip']);

        $lock_id = preg_replace('/[^A-Za-z0-9_]/', '', (string) $purchase_id);

        $this->db->query("SELECT GET_LOCK('chip_payment_$lock_id', 15);");

        $order_info = $this->model_checkout_order->getOrder($order_id);
        if ($order_info['order_status_id'] != $this->config->get('chip_paid_order_status_id')) {
            $this->model_checkout_order->addOrderHistory($order_id, $this->config->get('chip_paid_order_status_id'), $this->language->get('payment_successful') . ' ' . sprintf($this->language->get('chip_receipt_url'), $purchase_id), true);
            $payment_method = isset($purchase['transaction_data']['payment_method']) ? $purchase['transaction_data']['payment_method'] : '';
            $this->model_checkout_order->addOrderHistory($order_id, $this->config->get('chip_paid_order_status_id'), $this->language->get('payment_method') . strtoupper((string) $payment_method));

            if (isset($purchase['is_test']) && $purchase['is_test'] == true) {
                $this->model_checkout_order->addOrderHistory($order_id, $this->config->get('chip_paid_order_status_id'), $this->language->get('test_mode_disclaimer'));
            }
        }

        // Update chip_report status to paid
        $this->model_payment_chip->updateReportStatus($purchase_id, 'paid');

        $this->db->query("SELECT RELEASE_LOCK('chip_payment_$lock_id');");

        $this->response->redirect($this->url->link('checkout/success', '', 'SSL'));
    }

    public function cancel_redirect() {
        $this->language->load('payment/chip');

        if (!isset($this->session->data['chip'])) {
            exit($this->language->get('invalid_redirect'));
        }

        $purchase_id = $this->session->data['chip']['id'];
        $order_id = $this->session->data['chip']['reference'];

        $this->load->model('checkout/order');
        $this->load->model('payment/chip');
        $this->model_payment_chip->set_keys($this->config->get('chip_secret_key'), '');

        $purchase = $this->model_payment_chip->get_purchase($purchase_id);

        if (!$this->purchase_matches_order($purchase, $order_id)
            || !in_array($purchase['status'], array('created', 'sent', 'viewed', 'error', 'overdue', 'cancelled', 'canceled'), true)) {
            $this->response->redirect($this->url->link('checkout/cart', '', 'SSL'));
            return;
        }

        unset($this->session->data['chip']);

        $lock_id = preg_replace('/[^A-Za-z0-9_]/', '', (string) $purchase_id);

        $this->db->query("SELECT GET_LOCK('chip_payment_$lock_id', 15);");

        $order_info = $this->model_checkout_order->getOrder($order_id);

        if (!empty($order_info['order_id'])
            && ($order_info['order_status_id'] == $this->config->get('chip_paid_order_status_id') || $this->model_payment_chip->hasPaidReport($order_id))) {
            $this->db->query("SELECT RELEASE_LOCK('chip_payment_$lock_id');");
            $this->response->redirect($this->url->link('checkout/success', '', 'SSL'));
            return;
        }

        if ($order_info['order_status_id'] != $this->config->get('chip_canceled_order_status_id')) {
            $this->model_checkout_order->addOrderHistory($order_id, $this->config->get('chip_canceled_order_status_id'), $this->language->get('payment_canceled') . ' ' . sprintf($this->language->get('chip_invoice_url'), $purchase_id), true);
        }

        // Update chip_report status to canceled
        $this->model_payment_chip->updateReportStatus($purchase_id, 'canceled');

        $this->db->query("SELECT RELEASE_LOCK('chip_payment_$lock_id');");

        $this->response->redirect($this->url->link('checkout/failure', '', 'SSL'));
    }

    public function failure_redirect() {
        $this->language->load('payment/chip');

        if (!isset($this->session->data['chip'])) {
            exit($this->language->get('invalid_redirect'));
        }

        $purchase_id = $this->session->data['chip']['id'];
        $order_id = $this->session->data['chip']['reference'];

        $this->load->model('checkout/order');
        $this->load->model('payment/chip');
        $this->model_payment_chip->set_keys($this->config->get('chip_secret_key'), '');

        $purchase = $this->model_payment_chip->get_purchase($purchase_id);

        if (!$this->purchase_matches_order($purchase, $order_id)
            || !in_array($purchase['status'], array('failed', 'error', 'blocked', 'cancelled', 'canceled', 'expired'), true)) {
            $this->response->redirect($this->url->link('checkout/checkout', '', 'SSL'));
            return;
        }

        unset($this->session->data['chip']);

        $lock_id = preg_replace('/[^A-Za-z0-9_]/', '', (string) $purchase_id);

        $this->db->query("SELECT GET_LOCK('chip_payment_$lock_id', 15);");

        $order_info = $this->model_checkout_order->getOrder($order_id);

        if (!empty($order_info['order_id'])
            && ($order_info['order_status_id'] == $this->config->get('chip_paid_order_status_id') || $this->model_payment_chip->hasPaidReport($order_id))) {
            $this->db->query("SELECT RELEASE_LOCK('chip_payment_$lock_id');");
            $this->response->redirect($this->url->link('checkout/success', '', 'SSL'));
            return;
        }

        if ($order_info['order_status_id'] != $this->config->get('chip_failed_order_status_id')) {
            $this->model_checkout_order->addOrderHistory($order_id, $this->config->get('chip_failed_order_status_id'), $this->language->get('payment_failed') . ' ' . sprintf($this->language->get('chip_invoice_url'), $purchase_id), true);
        }

        // Update chip_report status to failed
        $this->model_payment_chip->updateReportStatus($purchase_id, 'failed');

        $this->db->query("SELECT RELEASE_LOCK('chip_payment_$lock_id');");

        $this->response->redirect($this->url->link('checkout/failure', '', 'SSL'));
    }

    private function purchase_matches_order($purchase, $order_id) {
        if (!is_array($purchase) || !isset($purchase['id'], $purchase['reference'], $purchase['status'])) {
            return false;
        }

        if ((string) $purchase['reference'] !== (string) $order_id) {
            return false;
        }

        $order_info = $this->model_checkout_order->getOrder($order_id);

        if (empty($order_info['order_id'])) {
            return false;
        }

        $report = $this->model_payment_chip->getReportByChipId($purchase['id']);

        if (!$report
            || (string) $report['order_id'] !== (string) $order_id
            || !hash_equals((string) $report['chip_id'], (string) $purchase['id'])) {
            return false;
        }

        $amount = null;

        if (isset($purchase['purchase']['total'])) {
            $amount = $purchase['purchase']['total'];
        } elseif (isset($purchase['amount'])) {
            $amount = $purchase['amount'];
        }

        if (null === $amount || (int) $amount !== (int) round((float) $report['amount'] * 100)) {
            return false;
        }

        $currency = isset($purchase['purchase']['currency'])
            ? $purchase['purchase']['currency']
            : (isset($purchase['currency']) ? $purchase['currency'] : null);

        if (null !== $currency && 'MYR' !== (string) $currency) {
            return false;
        }

        $brand_id = isset($purchase['brand_id']) ? $purchase['brand_id'] : null;

        if (null !== $brand_id && (string) $brand_id !== (string) $this->config->get('chip_brand_id')) {
            return false;
        }

        if (isset($purchase['is_test']) && isset($report['environment_type'])) {
            $expected_environment = $purchase['is_test'] ? 'staging' : 'production';

            if ((string) $report['environment_type'] !== $expected_environment) {
                return false;
            }
        }

        return true;
    }

    public function confirm() {
        if ($this->session->data['payment_method']['code'] == 'chip') {
            $this->load->model('checkout/order');

            $this->model_checkout_order->addOrderHistory($this->session->data['order_id'], $this->config->get('chip_pending_order_status_id'));
        }
    }
}
