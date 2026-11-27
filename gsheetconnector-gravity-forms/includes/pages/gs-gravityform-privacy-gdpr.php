<?php if (! defined('ABSPATH')) {
	exit; // Exit if accessed directly
}
// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound
$gscgff_privacy_settings = get_option('gscgff_privacy_settings', array(
	'privacy'  => array('enabled' => 1, 'text' => '', 'page_id' => 0),
	'gdpr'     => array('enabled' => 1, 'text' => '', 'page_id' => 0),
	'branding' => array('enabled' => 1, 'display' => 'visible', 'nofollow' => 1),
));

$gscgff_privacy = wp_parse_args($gscgff_privacy_settings['privacy'] ?? array(), array(
	'enabled' => 1,
	'text'    => '',
	'page_id' => 0,
));

$gscgff_gdpr = wp_parse_args($gscgff_privacy_settings['gdpr'] ?? array(), array(
	'enabled' => 1,
	'text'    => '',
	'page_id' => 0,
));

$gscgff_branding = wp_parse_args(
	isset($gscgff_privacy_settings['branding']) && is_array($gscgff_privacy_settings['branding'])
		? $gscgff_privacy_settings['branding']
		: array(),
	array('enabled' => 1, 'display' => 'visible', 'nofollow' => 1)
);

// Default notice texts live in the service class so the admin editor and the front end stay in sync.
$gscgff_service = new GFGS_Connector_Service();

$gscgff_privacy_text = $gscgff_privacy['text'] ?: $gscgff_service->gscgff_default_privacy_text();
$gscgff_gdpr_text    = $gscgff_gdpr['text'] ?: wp_strip_all_tags($gscgff_service->gscgff_default_gdpr_text());

?>
<div class="wrap w-100 m-0 gs-form" id="opener">
	<div class="system-general_setting inner-wrap w-100 bg-white p-40" id="googlesheet">
		<div class="gs-form opacity-down">
			<div class="gsc-access-wrapper">
				<div>
					<div class="heading mt-0">
						<?php echo esc_html__('GDPR & Privacy Policy', 'gsheetconnector-gravity-forms'); ?>
					</div>
					<p><?php echo esc_html__('Manage the notices displayed on your connected forms and your website’s Privacy Policy page. Customize the messages to explain how submitted information may be used and stored.', 'gsheetconnector-gravity-forms'); ?></p>

					<div class="gsc-setting-text justify-between align-center pt-15 pb-15 mt-30 bg-white">
						<div class="d-flex justify-between">
							<div>
								<div class="systemifo fw-600 text-dark">
									<?php echo esc_html__('Enable GDPR Notice', 'gsheetconnector-gravity-forms'); ?>
								</div>
								<label for="gscgff_gdpr_enable" class="fw-400">
									<?php echo esc_html__('Display a notice below Gravity Forms connected to Google Sheets through GSheetConnector.', 'gsheetconnector-gravity-forms'); ?>
								</label>
							</div>
							<div>
								<input type="hidden" name="gscgff_gdpr_enable" value="0">
								<div class="custom-check">
									<input type="checkbox"
										class="check-toggle"
										id="gscgff_gdpr_enable"
										name="gscgff_gdpr_enable"
										value="1"
										<?php checked((int) $gscgff_gdpr['enabled'], 1); ?>>
									<label for="gscgff_gdpr_enable" class="button-toggle"></label>
								</div>
							</div>
						</div>
						<div class="gdpr-section">
							<!-- GDPR Notice Text -->
							<div class="mb-30 mt-30">
								<?php
								wp_editor(
									$gscgff_gdpr_text,
									'gscgfpgdprtext',
									array(
										'textarea_name' => 'gscgff_gdpr_text',
										'textarea_rows' => 6,
										'media_buttons' => false,
										'teeny'         => false,
										'quicktags'     => false,
										'tinymce'       => array(
											'toolbar1' => 'bold,italic,underline,link,unlink',
											'toolbar2' => '',
										),
									)
								);
								?>

								<p class="gsc-hint mt-10">
									<?php echo esc_html__('You can customize this message using the text editor below. The notice is displayed only when this setting is enabled.', 'gsheetconnector-gravity-forms'); ?>
								</p>
							</div>
						</div>
					</div>

					<div class="gsc-setting-text justify-between align-center pt-15 pb-15 mt-30 bg-white">
						<div class="d-flex justify-between">
							<div>
								<div class="systemifo fw-600 text-dark">
									<?php esc_html_e('Enable “Powered by GSheetConnector” credit', 'gsheetconnector-gravity-forms'); ?>
								</div>
								<label for="gscgff_branding_enable" class="fw-400">
									<?php esc_html_e('Show a small credit link below your Gravity Forms.', 'gsheetconnector-gravity-forms'); ?>
								</label>
							</div>
							<div>
								<div class="custom-check">
									<input type="checkbox"
										class="check-toggle"
										id="gscgff_branding_enable"
										name="gscgff_branding_enable"
										value="1"
										<?php checked((int) $gscgff_branding['enabled'], 1); ?>>
									<label for="gscgff_branding_enable" class="button-toggle"></label>
								</div>
							</div>
						</div>

						<div class="gsc-branding-section <?php echo empty($gscgff_branding['enabled']) ? 'd-none' : ''; ?>">

							<!-- Preview -->
							<div class="mb-30 mt-30 msg-inner gs-info-box-blue text-dark fw-600 mt-10 mb-10">
								<div class="gsc-branding-preview">
									<?php esc_html_e('Powered by', 'gsheetconnector-gravity-forms'); ?>
									<a href="https://www.gsheetconnector.com/" target="_blank" rel="noopener noreferrer">GSheetConnector ↗</a>
								</div>
								<p class="gsc-hint mt-10 mb-0">
									<?php esc_html_e('Preview of the branding credit', 'gsheetconnector-gravity-forms'); ?>
								</p>
							</div>

							<!-- Display -->
							<div class="mb-30 mt-30">
								<div class="systemifo fw-600 text-dark mb-10">
									<?php esc_html_e('Display', 'gsheetconnector-gravity-forms'); ?>
								</div>
								<label class="d-block mb-10">
									<input type="radio" name="gscgff_branding_display" value="visible"
										<?php checked($gscgff_branding['display'], 'visible'); ?>>
									<?php esc_html_e('Visible beneath the form notice', 'gsheetconnector-gravity-forms'); ?>
								</label>
								<label class="d-block">
									<input type="radio" name="gscgff_branding_display" value="hidden"
										<?php checked($gscgff_branding['display'], 'hidden'); ?>>
									<?php esc_html_e('Hidden', 'gsheetconnector-gravity-forms'); ?>
								</label>
							</div>

							<!-- nofollow -->
							<div class="mb-30 mt-30">
								<label class="d-block">
									<input type="checkbox" name="gscgff_branding_nofollow" value="1"
										<?php checked((int) $gscgff_branding['nofollow'], 1); ?>>
									<?php esc_html_e('Add rel="nofollow" to the branding link', 'gsheetconnector-gravity-forms'); ?>
								</label>
							</div>
						</div>
					</div>

					<div class="gsc-setting-text justify-between align-center pt-15 pb-15 mt-30 bg-white">
						<div class="d-flex justify-between">
							<div>
								<div class="systemifo fw-600 text-dark">
									<?php echo esc_html__('Enable Privacy Policy Notice', 'gsheetconnector-gravity-forms'); ?>
								</div>
								<label for="gscgff_privacy_enable" class="fw-400">
									<?php echo esc_html__('Choose where to display a privacy notice on your website’s designated Privacy Policy page.', 'gsheetconnector-gravity-forms'); ?>
								</label>
							</div>
							<div>
								<input type="hidden" name="gscgff_privacy_enable" value="0">
								<div class="custom-check">
									<input type="checkbox"
										class="check-toggle"
										id="gscgff_privacy_enable"
										name="gscgff_privacy_enable"
										value="1"
										<?php checked((int) $gscgff_privacy['enabled'], 1); ?>>
									<label for="gscgff_privacy_enable" class="button-toggle"></label>
								</div>
							</div>
						</div>
						<div class="gdpr-privacy-section">
							<div class="mb-30 mt-30">
								<div class="gsc-privacy-policy-display">
									<div class="systemifo fw-600 text-dark mb-10">
										<?php esc_html_e('Display On', 'gsheetconnector-gravity-forms'); ?>
									</div>
									<?php
									$gscgff_privacy_page_id  = (int) get_option('wp_page_for_privacy_policy');
									$gscgff_privacy_page_url = $gscgff_privacy_page_id
										? get_permalink($gscgff_privacy_page_id)
										: '';
									?>
									<?php if ($gscgff_privacy_page_url) : ?>
										<div class="d-flex justify-between">
											<p class="gsc-description">
												<?php esc_html_e('Shown on your website’s designated Privacy Policy page.', 'gsheetconnector-gravity-forms'); ?>
											</p>
											<a
												href="<?php echo esc_url($gscgff_privacy_page_url); ?>"
												target="_blank"
												rel="noopener noreferrer"
												class="gsc-privacy-policy-link">
												<?php esc_html_e('View Privacy Policy Page', 'gsheetconnector-gravity-forms'); ?>
											</a>
										</div>
									<?php else : ?>
										<p class="gsc-description">
											<?php esc_html_e('No Privacy Policy page has been selected. Please configure one in Settings → Privacy.', 'gsheetconnector-gravity-forms'); ?>
										</p>
									<?php endif; ?>
								</div>
							</div>
							<div class="mb-30 mt-30">
								<?php
								wp_editor(
									$gscgff_privacy_text,
									'gscgfpprivacytext',
									array(
										'textarea_name' => 'gscgff_privacy_text',
										'textarea_rows' => 6,
										'media_buttons' => false,
										'teeny'         => false,
										'quicktags'     => false,
										'tinymce'       => array(
											'toolbar1' => 'bold,italic,underline,link,unlink',
											'toolbar2' => '',
										),
									)
								);
								?>
								<p class="gsc-hint mt-10">
									<?php echo esc_html__('Customize this message to match your website’s data practices. The notice is displayed according to the setting selected above.', 'gsheetconnector-gravity-forms'); ?>
								</p>
							</div>
						</div>
					</div>
				</div>

				<div class="gsc-access-info">
					<div class='para-heading fw-700 mb-20'><?php esc_html_e('GDPR Notices', 'gsheetconnector-gravity-forms'); ?></div>
					<div class="gsc-preview-wrap">
						<div class="mb-10">
							<label class="mb-10">
								<?php esc_html_e('Form Preview', 'gsheetconnector-gravity-forms'); ?>
							</label>

							<select id="gscgff_preview_form" class="gsc-select">
								<?php
								$gscgff_forms = class_exists('GFAPI') ? GFAPI::get_forms(true) : array();

								if (! empty($gscgff_forms)) :
									foreach ($gscgff_forms as $gscgff_index => $gscgff_form) :
								?>
										<option
											value="<?php echo esc_attr($gscgff_form['id']); ?>"
											<?php selected(0, $gscgff_index); ?>>
											<?php echo esc_html($gscgff_form['title']); ?>
										</option>
									<?php
									endforeach;
								else :
									?>
									<option value=""><?php echo esc_html__('No forms found', 'gsheetconnector-gravity-forms'); ?></option>
								<?php
								endif;
								?>
							</select>
							<span id="gscgff_preview_loader" class="gscgff-loader" style="display:none;"></span>
						</div>
						<div id="gscgff_form_preview"></div>
					</div>
				</div>
			</div>
			<div class="text-right mt-30">
				<span class="gscgff_privacy_loder"></span>
				<input type="button" class="btn btn-primary"
					name="gscgff_privacy_save" id="gscgff_privacy_save"
					value="<?php echo esc_attr__('Save Settings', 'gsheetconnector-gravity-forms'); ?>" />
				<div id="gscgff-privacy-popup" class="gsc-msg gsc-success d-none fw-400 text-dark text-center pt-10 pb-10 manual-margin">
					<?php echo esc_html__('Save Settings successfully.', 'gsheetconnector-gravity-forms'); ?>
				</div>
			</div>
			<input type="hidden" name="gscgff-privacy-setting-ajax-nonce" id="gscgff-privacy-setting-ajax-nonce"
				value="<?php echo esc_attr(wp_create_nonce('gscgff-privacy-setting-ajax-nonce')); ?>" />
		</div>
	</div>
</div>