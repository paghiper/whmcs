<?php
/**
 * Adiciona QR code do PIX nos templates do WHMCS
 * 
 * @package    PagHiper para WHMCS
 * @version    3.1.2
 * @author     Equipe PagHiper https://github.com/paghiper/whmcs
 * @author     Henrique Cruz
 * @license    BSD License (3-clause)
 * @copyright  (c) 2017-2026, PagHiper
 * @link       https://www.paghiper.com/
 */

if (!defined("WHMCS")) die("This file cannot be accessed directly");

use WHMCS\Database\Capsule;

function paghiper_display_pix_qr_code($vars) {
	
	// PHP 5.x compatibility
	if (version_compare(PHP_VERSION, '7.0.0') >= 0) {
		$basedir = (function_exists('dirname')) ? dirname(__DIR__, 2) : realpath(__DIR__ . '/../..');
	} else {
		$basedir = (function_exists('dirname') && function_exists('dirname_with_levels')) ? dirname_with_levels(__DIR__, 2) : realpath(__DIR__ . '/../..');
	}

    // Em e-mails sem relação com faturas (ex.: recuperação de senha), o WHMCS 9.1
    // executa este hook sem ter carregado a função getGatewayVariables()
    require_once ROOTDIR . '/includes/gatewayfunctions.php';

    $merge_fields = [];
    $email_template = $vars['messagename'];
    $invoice_id = $vars['relid'];

    $paghiper_pix_config = getGatewayVariables('paghiper_pix');
    $db_templates = isset($paghiper_pix_config['email_templates']) ? $paghiper_pix_config['email_templates'] : '';
        
    $target_templates = $db_templates ? array_map('trim', explode(',', $db_templates)) : [];

    if(in_array($email_template, $target_templates)) {

        $invoice = Capsule::table('tblinvoices')->where('id', $invoice_id)->first();
        if (!$invoice) return [];
        
        $paghiper_pix_config = getGatewayVariables('paghiper_pix');
    $issue_all_pix = isset($paghiper_pix_config['issue_all']) ? $paghiper_pix_config['issue_all'] : '';
        
        if ($invoice->paymentmethod == 'paghiper_pix' || $issue_all_pix == '1' || $issue_all_pix == 'on') {
            require_once($basedir . '/modules/gateways/paghiper/classes/PaghiperTransaction.php');
            $paghiperTransaction    = new PaghiperTransaction(['invoiceID' => $invoice_id, 'format' => 'array', 'forceGateway' => 'paghiper_pix']);
            $invoiceTransaction     = $paghiperTransaction->process();

        if($invoiceTransaction) {
		
            $digitable_line 	= $invoiceTransaction['emv'];
            $qrcode_image_url 	= $invoiceTransaction['qrcode_image_url'];
    
            if($digitable_line) {
                $merge_fields['codigo_pix'] = "<div style='text-align: center;' class='qr-code-container'><img class='qr-code' width='320' height='320' src='{$qrcode_image_url}'><br>";
                $merge_fields['codigo_pix'] .= '<h2 style="font-size: 16px; color: #000000">Use a opção QR Code no seu app de internet banking<br><span style="font-size: 14px; font-weight: normal;">Ou, se preferir, copie o texto abaixo para fazer o pagamento</span></h2>';
                $merge_fields['codigo_pix'] .= '<span>Seu código PIX: <br><span style="font-size: 16px; color: #000000"><strong>';
                $merge_fields['codigo_pix'] .= $digitable_line;
                $merge_fields['codigo_pix'] .= '</strong></span></span></div>';
            }
        }
        
        } // End of PIX check

    }
    return $merge_fields;
}

add_hook('EmailPreSend', 1, "paghiper_display_pix_qr_code");
