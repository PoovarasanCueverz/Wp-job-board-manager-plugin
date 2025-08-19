<?php

$current_language = defined('ICL_LANGUAGE_CODE') ? ICL_LANGUAGE_CODE : 'default';

global $wpdb;

$subscriber_email_content = $wpdb->prefix . subscriber_table;

$onoff = 0;

$checkinterval = '';

$emailsubject = '';

$emailcontent = '';

$ccemails = '';

$admin_emailcontent = '';

$admin_emailsubject = '';

$admin_checkinterval = '';

$admin_notification_email = '';

if ($current_language == 'fr') {
	$Id = 2;
} else {
	$Id = 1;
}

$email_content_query = $wpdb->prepare(
	"SELECT * FROM $subscriber_email_content
WHERE id = %d",
	$Id
);

$existing_data = $wpdb->get_row($email_content_query);


// Set values if data exists

if ($existing_data) {

	$onoff = $existing_data->onoff;

	$checkinterval = $existing_data->checkinterval;

	$emailsubject = $existing_data->emailsubject;

	$emailcontent = $existing_data->emailcontent;

	$ccemails = $existing_data->ccemails;

	$admin_emailcontent = $existing_data->admin_emailcontent;

	$admin_emailsubject = $existing_data->admin_emailsubject;

	$email_language = get_option('selected_language_subscriber');

	$admin_checkinterval = $existing_data->admin_checkinterval;

	$admin_notification_email = $existing_data->admin_notification_email;
}

$success_message = '';


if (isset($_POST['sub_submit'])) {

	// Sanitize and prepare form data

	$onoff = isset($_POST['onoff']) ? intval($_POST['onoff']) : 0;

	$checkinterval = isset($_POST['checkinterval']) ? intval($_POST['checkinterval']) : '';

	$emailsubject = isset($_POST['emailsubject']) ? sanitize_text_field($_POST['emailsubject']) : '';

	$emailcontent = isset($_POST['sub_emailcontent']) ? wp_kses_post($_POST['sub_emailcontent']) : '';

	$ccemails = isset($_POST['ccemails']) ? sanitize_textarea_field($_POST['ccemails']) : '';

	$email_language = isset($_POST['email_lang']) ? sanitize_textarea_field($_POST['email_lang']) : '';

	$admin_emailcontent = isset($_POST['admin_emailcontent']) ? wp_kses_post($_POST['admin_emailcontent']) : '';

	$admin_emailsubject = isset($_POST['admin_emailsubject']) ? sanitize_text_field($_POST['admin_emailsubject']) : '';

	$admin_checkinterval = isset($_POST['admin_checkinterval']) ? intval($_POST['admin_checkinterval']) : '';

	$admin_notification_email = isset($_POST['admin_notification_email']) ? sanitize_textarea_field($_POST['admin_notification_email']) : '';

	update_option('selected_language_subscriber', $email_language);

	// Check if data already exists

	if ($existing_data) {

		// Update existing row

		$updated = $wpdb->update(

			$subscriber_email_content,

			array(

				'onoff' => $onoff,

				'checkinterval' => $checkinterval,

				'emailsubject' => wp_unslash($emailsubject),

				'emailcontent' => wp_unslash($emailcontent),

				'ccemails' => $ccemails,

				'admin_emailcontent' => wp_unslash($admin_emailcontent),

				'admin_emailsubject' => wp_unslash($admin_emailsubject),

				'admin_checkinterval' => $admin_checkinterval,

				'admin_notification_email' => $admin_notification_email,
			),

			array('id' => $existing_data->id),

			array('%d', '%s', '%s', '%s', '%s', '%s', '%s', '%s', '%s'),

			array('%d')

		);



		if ($updated !== false) {

			$success_message = __('Settings updated successfully.', 'wp-job-board-manager');
		}
	} else {

		// Insert new row

		$inserted = $wpdb->insert(

			$subscriber_email_content,

			array(

				'onoff' => $onoff,

				'checkinterval' => $checkinterval,

				'emailsubject' => wp_unslash($emailsubject),

				'emailcontent' => wp_unslash($emailcontent),

				'ccemails' => $ccemails,

				'admin_emailcontent' => wp_unslash($admin_emailcontent),

				'admin_emailsubject' => wp_unslash($admin_emailsubject),

				'admin_checkinterval' => $admin_checkinterval,

				'admin_notification_email' => $admin_notification_email,

			),

			array('%d', '%s', '%s', '%s', '%s', '%s', '%s', '%s', '%s')

		);



		if ($inserted !== false) {

			$success_message = __('Settings saved successfully.', 'wp-job-board-manager');
		}
	}
}


?>



<?php if (!empty($success_message)) : ?>

	<div class="notice notice-success">

		<p><?php echo esc_html($success_message); ?></p>

	</div>

<?php endif; ?>


<form method="post" action="">

	<?php
	$send_email = ($current_language == 'fr') ? 'Envoyer un courriel' : 'Send Mail in';
	$email_notication_label = ($current_language == 'fr') ? 'Notifications par courriel' : 'Email Notification';
	$checkinterval_label = ($current_language == 'fr') ? "Intervalle de notification par e-mail" : 'Email Notification Interval';
	$emailsubject_label = ($current_language == 'fr') ? 'Sujet' : 'Email Subject';
	$emailcontent_label = ($current_language == 'fr') ? "Contenu de l'e-mail" : 'Email Content';
	$ccemails_label = ($current_language == 'fr') ? 'E-mails pour Cci' : 'Emails for Bcc';
	$ccemails_label2 = ($current_language == 'fr') ? "Incluez les adresses e-mail Cci, séparées par des virgules." : 'Include Bcc email addresses, separated by commas.';
	$on_label = ($current_language == 'fr') ? 'Actif' : 'On';
	$off_label = ($current_language == 'fr') ? 'Inactif' : 'Off';
	$weeks = ($current_language == 'fr') ? 'mois' : 'Month';
	$button_name = ($current_language == 'fr') ? 'Enregistrer' : 'Save';

	$selectionname_en = ($current_language == 'fr') ? 'Anglais' : 'English';
	$selectionname_fr = ($current_language == 'fr') ? 'Français' : 'French';

	$admin_notification_email_label = ($current_language == 'fr') ? "E-mail de notification à l'administrateur" : 'Admin Notifcation Email';

	if (get_option('selected_language_subscriber') == 'fr' && $current_language == 'fr') {
		$delivery_lang = "e-mail sera envoyé en Français";
	} else if (get_option('selected_language_subscriber') == 'fr' && $current_language == 'en') {
		$delivery_lang = 'e-mail will be send in French';
	} else if (get_option('selected_language_subscriber') == 'en' && $current_language == 'fr') {
		$delivery_lang = "e-mail sera envoyé en Anglais";
	} else if (get_option('selected_language_subscriber') == 'en' && $current_language == 'en') {
		$delivery_lang = "e-mail will be send in English";
	}

	$mailcodesbody = ($current_language == 'fr') ? 'Les codes peuvent être utilisés à la fois dans l’objet et dans le message, mais le code doit être utilisé avec des doubles parenthèses.' : 'Codes can be used in both subject and message but code should be used with double brackets.';

	$mailcodesbody_s = ($current_language == 'fr') ? 'Les codes disponibles sont :' : 'Available Codes Are :';

	$admin_emailcontent_label = ($current_language == 'fr') ? "Contenu du courrier électronique de l'administrateur" : 'Admin Email Content';

	$admin_emailsubject_label = ($current_language == 'fr') ? "Objet de l'e-mail de l'administrateur" : 'Admin Email Subject';

	$admin_checkinterval_label = ($current_language == 'fr') ? "Intervalle de ré-vérification d'emplois" : 'Re Send Email Notification Interval';

	$admin_multi_email = ($current_language == 'fr') ? "Plusieurs e-mails peuvent être ajoutés par virgule" : 'Multiple emails can be added by comma';
	
	
	?>

	<div class="form_element_container">

		<label for="onoff"><?php _e($email_notication_label, 'wp-job-board-manager'); ?></label>

		<select name="onoff" id="onoff">

			<option value="0" <?php selected($onoff, 0); ?>><?php _e($off_label, 'wp-job-board-manager'); ?></option>

			<option value="1" <?php selected($onoff, 1); ?>><?php _e($on_label, 'wp-job-board-manager'); ?></option>

		</select>

	</div>

	<div class="form_element_container">

		<label for="email_lang"><?php _e($send_email, 'wp-job-board-manager'); ?></label>

		<select name="email_lang" id="email_lang">

			<option value="en" <?php selected($current_language, 'en'); ?>><?php _e($selectionname_en, 'wp-job-board-manager'); ?></option>

			<option value="fr" <?php selected($current_language, 'fr'); ?>><?php _e($selectionname_fr, 'wp-job-board-manager'); ?></option>

		</select>

		<span><?php echo $delivery_lang; ?></span>

	</div>

	<div class="form_element_container">

		<label for="checkinterval"><?php _e($checkinterval_label, 'wp-job-board-manager'); ?></label>

		<select name="checkinterval" id="checkinterval">

			<?php for ($i = 1; $i <= 12; $i++) : ?>

				<option value="<?php echo $i; ?>" <?php selected($checkinterval, $i); ?>><?php echo $i; ?> 
					<?php _e($weeks, 'wp-job-board-manager'); ?><?php if ($current_language == 'en' && $i > 1) { echo 's'; } ?>  
			</option>

			<?php endfor; ?>

		</select>

	</div>

	<div class="form_element_container">

		<label for="admin_checkinterval"><?php _e($admin_checkinterval_label, 'wp-job-board-manager'); ?></label>

		<select name="admin_checkinterval" id="admin_checkinterval">

			<?php for ($i = 1; $i <= 12; $i++) : ?>

				<option value="<?php echo $i; ?>" <?php selected($admin_checkinterval, $i); ?>><?php echo $i; ?> 
					<?php _e($weeks, 'wp-job-board-manager'); ?><?php if ($current_language == 'en' && $i > 1) { echo 's'; } ?>  
				</option>

			<?php endfor; ?>

		</select>

	</div>



	<div class="form_element_container">

		<label for="emailsubject"><?php _e($emailsubject_label, 'wp-job-board-manager'); ?></label>

		<input type="text" name="emailsubject" id="emailsubject" value="<?php echo wp_unslash($emailsubject); ?>">

	</div>



	<div class="form_element_container ccemails_container">

		<label for="emailcontent"><?php _e($emailcontent_label, 'wp-job-board-manager'); ?></label><br>

		<?php

		$editor_content = apply_filters('wpml_translate_single_string', $emailcontent, 'wp-job-board-manager', 'sub_emailcontent', get_locale());

		wp_editor(wp_unslash($editor_content), 'sub_emailcontent');

		?>
		<span style="display:block; margin:10px 0;">
			<?php _e($mailcodesbody, 'wp-job-board-manager'); ?>
		</span>
		<span style="display:block;">
			<?php _e($mailcodesbody_s, 'wp-job-board-manager'); ?> [[Full_name]] , [[Job_title]] , [[First_name]] , [[Last_name]] , [[Email]],[[Last_login]], [[Username]]
		</span>
	</div>



	<div class="form_element_container ccemails_container">

		<label for="ccemails"><?php _e($ccemails_label, 'wp-job-board-manager'); ?></label>

		<p><?php echo _e($ccemails_label2); ?></p>

		<textarea name="ccemails" id="ccemails" rows="4"><?php echo esc_textarea($ccemails); ?></textarea>

	</div>

	<div class="form_element_container ccemails_container">

		<label for="admin_notification_email"><?php _e($admin_notification_email_label, 'wp-job-board-manager'); ?></label>

		<input type="text" name="admin_notification_email" id="admin_notification_email" value="<?php echo wp_unslash($admin_notification_email); ?>">

		<span style="display:block; margin:10px 0;"><?php _e($admin_multi_email, 'wp-job-board-manager'); ?></span>
	</div>

	<div class="form_element_container">

		<label for="admin_emailsubject"><?php _e($admin_emailsubject_label, 'wp-job-board-manager'); ?></label>

		<input type="text" name="admin_emailsubject" id="admin_emailsubject" value="<?php echo wp_unslash($admin_emailsubject); ?>">

	</div>

	<div class="form_element_container ccemails_container">

		<label for="admin_emailcontent"><?php _e($admin_emailcontent_label, 'wp-job-board-manager'); ?></label><br>

		<?php

		$editor_content = apply_filters('wpml_translate_single_string', $admin_emailcontent, 'wp-job-board-manager', 'admin_emailcontent', get_locale());

		wp_editor(wp_unslash($editor_content), 'admin_emailcontent');

		?>
		<span style="display:block; margin:10px 0;">
			<?php _e($mailcodesbody, 'wp-job-board-manager'); ?>
		</span>
		<span style="display:block;">
			<?php _e($mailcodesbody_s, 'wp-job-board-manager'); ?> [[Full_name]] , [[Job_title]] , [[First_name]] , [[Last_name]] , [[Email]], [[Last_login]], [[Username]]
		</span>
	</div>


	<input type="submit" name="sub_submit" class="button button-primary" value="<?php _e($button_name, 'wp-job-board-manager'); ?>">
</form>