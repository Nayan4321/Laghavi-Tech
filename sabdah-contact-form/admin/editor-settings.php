<?php
/**
 * Form editor: the catalog of field setting controls and the ready choice lists.
 *
 * Each setting key (see the field type's settings()) maps to one control:
 *   panel   general|appearance|advanced|logic
 *   control the control type that editor.js draws
 *   label   control label
 *   help    short help text for the "?" tooltip
 *   prop    field property the control edits (simple controls)
 *   options value => label (select / radio controls)
 *
 * @package Sabdah
 */

defined( 'ABSPATH' ) || exit;

if ( ! function_exists( 'sabdah_editor_panels' ) ) {
	/**
	 * Accordion panels of the Field Settings tab, in order.
	 *
	 * @return array
	 */
	function sabdah_editor_panels() {
		return array(
			'general'    => __( 'General', 'sabdah-contact-form' ),
			'appearance' => __( 'Appearance', 'sabdah-contact-form' ),
			'advanced'   => __( 'Advanced', 'sabdah-contact-form' ),
			'logic'      => __( 'Conditional Logic', 'sabdah-contact-form' ),
		);
	}
}

if ( ! function_exists( 'sabdah_editor_controls' ) ) {
	/**
	 * Setting controls, keyed by setting key. The order here is the order in the panels.
	 *
	 * @return array
	 */
	function sabdah_editor_controls() {
		$placements_label = array(
			''       => __( 'Use form setting', 'sabdah-contact-form' ),
			'top'    => __( 'Top', 'sabdah-contact-form' ),
			'left'   => __( 'Left', 'sabdah-contact-form' ),
			'right'  => __( 'Right', 'sabdah-contact-form' ),
			'hidden' => __( 'Hidden', 'sabdah-contact-form' ),
		);
		$controls = array(
			// General.
			'label'                 => array(
				'panel'   => 'general',
				'control' => 'text',
				'prop'    => 'label',
				'label'   => __( 'Field Label', 'sabdah-contact-form' ),
				'help'    => __( 'The name of the field that people see on the form.', 'sabdah-contact-form' ),
			),
			'description'           => array(
				'panel'   => 'general',
				'control' => 'textarea',
				'prop'    => 'description',
				'label'   => __( 'Description', 'sabdah-contact-form' ),
				'help'    => __( 'Short help text shown with the field. Simple HTML is allowed.', 'sabdah-contact-form' ),
			),
			'content'               => array(
				'panel'   => 'general',
				'control' => 'code',
				'prop'    => 'content',
				'label'   => __( 'Content', 'sabdah-contact-form' ),
				'help'    => __( 'Text or HTML shown on the form. Scripts are removed.', 'sabdah-contact-form' ),
			),
			'consent_text'          => array(
				'panel'   => 'general',
				'control' => 'text',
				'prop'    => 'consentText',
				'label'   => __( 'Checkbox Label', 'sabdah-contact-form' ),
				'help'    => __( 'Text next to the consent checkbox, for example "I agree to the privacy policy".', 'sabdah-contact-form' ),
			),
			'consent_description'   => array(
				'panel'   => 'general',
				'control' => 'textarea',
				'prop'    => 'consentDescription',
				'label'   => __( 'Consent Details', 'sabdah-contact-form' ),
				'help'    => __( 'Longer text, such as your terms, shown below the checkbox.', 'sabdah-contact-form' ),
			),
			'name_format'           => array(
				'panel'   => 'general',
				'control' => 'select',
				'prop'    => 'nameFormat',
				'label'   => __( 'Name Format', 'sabdah-contact-form' ),
				'help'    => __( 'Simple shows one box. Advanced shows separate boxes for first name, last name and more.', 'sabdah-contact-form' ),
				'options' => array(
					'advanced' => __( 'Advanced (separate parts)', 'sabdah-contact-form' ),
					'simple'   => __( 'Simple (one box)', 'sabdah-contact-form' ),
				),
			),
			'address_type'          => array(
				'panel'   => 'general',
				'control' => 'select',
				'prop'    => 'addressType',
				'label'   => __( 'Address Type', 'sabdah-contact-form' ),
				'help'    => __( 'Choose the address layout. United States and Canada show a state or province box.', 'sabdah-contact-form' ),
				'options' => array(
					'international' => __( 'International', 'sabdah-contact-form' ),
					'us'            => __( 'United States', 'sabdah-contact-form' ),
					'canadian'      => __( 'Canada', 'sabdah-contact-form' ),
				),
			),
			'default_country'       => array(
				'panel'   => 'general',
				'control' => 'country',
				'label'   => __( 'Default Country', 'sabdah-contact-form' ),
				'help'    => __( 'This country is selected when the form loads.', 'sabdah-contact-form' ),
			),
			'sub_labels'            => array(
				'panel'   => 'general',
				'control' => 'inputs',
				'mode'    => 'labels',
				'label'   => __( 'Parts', 'sabdah-contact-form' ),
				'help'    => __( 'Turn parts on or off and change the small label under each box.', 'sabdah-contact-form' ),
			),
			'choices'               => array(
				'panel'   => 'general',
				'control' => 'choices',
				'label'   => __( 'Choices', 'sabdah-contact-form' ),
				'help'    => __( 'Add, remove and sort the choices. Click the circle or box to make a choice selected by default.', 'sabdah-contact-form' ),
			),
			'image_choices'         => array(
				'panel'   => 'general',
				'control' => 'imagestyle',
				'label'   => __( 'Image Style', 'sabdah-contact-form' ),
				'help'    => __( 'The shape of the choice images and if the choice text shows under them.', 'sabdah-contact-form' ),
				'options' => array(
					'square'  => __( 'Square', 'sabdah-contact-form' ),
					'circle'  => __( 'Circle', 'sabdah-contact-form' ),
					'natural' => __( 'Natural size', 'sabdah-contact-form' ),
				),
			),
			'multiple'              => array(
				'panel'   => 'general',
				'control' => 'toggle',
				'prop'    => 'multiple',
				'label'   => __( 'Allow more than one choice', 'sabdah-contact-form' ),
				'help'    => __( 'On: people can pick many images (checkboxes). Off: only one (radio buttons).', 'sabdah-contact-form' ),
			),
			'select_all'            => array(
				'panel'   => 'general',
				'control' => 'toggle',
				'prop'    => 'enableSelectAll',
				'label'   => __( 'Show "Select All"', 'sabdah-contact-form' ),
				'help'    => __( 'Adds a link that checks all boxes at once.', 'sabdah-contact-form' ),
			),
			'other_choice'          => array(
				'panel'   => 'general',
				'control' => 'toggle',
				'prop'    => 'enableOtherChoice',
				'label'   => __( 'Show "Other" choice', 'sabdah-contact-form' ),
				'help'    => __( 'Adds an "Other" choice with a text box.', 'sabdah-contact-form' ),
			),
			'date_input_type'       => array(
				'panel'   => 'general',
				'control' => 'select',
				'prop'    => 'dateType',
				'label'   => __( 'Date Input Type', 'sabdah-contact-form' ),
				'help'    => __( 'How people enter the date.', 'sabdah-contact-form' ),
				'options' => array(
					'picker'   => __( 'Date picker', 'sabdah-contact-form' ),
					'field'    => __( 'Separate boxes', 'sabdah-contact-form' ),
					'dropdown' => __( 'Drop downs', 'sabdah-contact-form' ),
				),
			),
			'date_format'           => array(
				'panel'   => 'general',
				'control' => 'select',
				'prop'    => 'dateFormat',
				'label'   => __( 'Date Format', 'sabdah-contact-form' ),
				'help'    => __( 'The order of day, month and year.', 'sabdah-contact-form' ),
				'options' => array(
					'mdy'       => 'mm/dd/yyyy',
					'dmy'       => 'dd/mm/yyyy',
					'dmy_dash'  => 'dd-mm-yyyy',
					'dmy_dot'   => 'dd.mm.yyyy',
					'ymd_slash' => 'yyyy/mm/dd',
					'ymd_dash'  => 'yyyy-mm-dd',
					'ymd_dot'   => 'yyyy.mm.dd',
				),
			),
			'time_format'           => array(
				'panel'   => 'general',
				'control' => 'select',
				'prop'    => 'timeFormat',
				'label'   => __( 'Time Format', 'sabdah-contact-form' ),
				'help'    => __( '12 hour (with am/pm) or 24 hour time.', 'sabdah-contact-form' ),
				'options' => array(
					'12' => __( '12 hour', 'sabdah-contact-form' ),
					'24' => __( '24 hour', 'sabdah-contact-form' ),
				),
			),
			'phone_format'          => array(
				'panel'   => 'general',
				'control' => 'select',
				'prop'    => 'phoneFormat',
				'label'   => __( 'Phone Format', 'sabdah-contact-form' ),
				'help'    => __( 'Standard checks for (###) ###-####. International accepts any phone number.', 'sabdah-contact-form' ),
				'options' => array(
					'international' => __( 'International', 'sabdah-contact-form' ),
					'standard'      => '(###) ###-####',
				),
			),
			'phone_country'         => array(
				'panel'   => 'general',
				'control' => 'phonecountry',
				'prop'    => 'phoneCountry',
				'label'   => __( 'Default country', 'sabdah-contact-form' ),
				'help'    => __( 'The country code that is selected when the form loads. "Detect" uses the language of the visitor\'s browser.', 'sabdah-contact-form' ),
			),
			'phone_preferred'       => array(
				'panel'   => 'general',
				'control' => 'countrymulti',
				'prop'    => 'phonePreferred',
				'label'   => __( 'Countries at the top of the list', 'sabdah-contact-form' ),
				'help'    => __( 'These countries are shown first in the country code list.', 'sabdah-contact-form' ),
			),
			'phone_only'            => array(
				'panel'   => 'general',
				'control' => 'countrymulti',
				'prop'    => 'phoneOnly',
				'label'   => __( 'Allow only these countries', 'sabdah-contact-form' ),
				'help'    => __( 'Leave empty to allow phone numbers from all countries.', 'sabdah-contact-form' ),
			),
			'number_format'         => array(
				'panel'   => 'general',
				'control' => 'select',
				'prop'    => 'numberFormat',
				'label'   => __( 'Number Format', 'sabdah-contact-form' ),
				'help'    => __( 'How numbers are written: 9,999.99 or 9.999,99.', 'sabdah-contact-form' ),
				'options' => array(
					'decimal_dot'   => '9,999.99',
					'decimal_comma' => '9.999,99',
					'currency'      => __( 'Currency', 'sabdah-contact-form' ),
				),
			),
			'range'                 => array(
				'panel'   => 'general',
				'control' => 'range',
				'label'   => __( 'Range', 'sabdah-contact-form' ),
				'help'    => __( 'The smallest and largest number people can enter. Leave empty for no limit.', 'sabdah-contact-form' ),
			),
			'calculation'           => array(
				'panel'   => 'general',
				'control' => 'calculation',
				'label'   => __( 'Enable Calculation', 'sabdah-contact-form' ),
				'help'    => __( 'Work out this number from other number fields, for example {Quantity:3} * 5.', 'sabdah-contact-form' ),
			),
			'email_confirm'         => array(
				'panel'   => 'general',
				'control' => 'toggle',
				'prop'    => 'emailConfirmEnabled',
				'label'   => __( 'Enable Email Confirmation', 'sabdah-contact-form' ),
				'help'    => __( 'Shows a second box so people type their email twice.', 'sabdah-contact-form' ),
			),
			'file_extensions'       => array(
				'panel'       => 'general',
				'control'     => 'text',
				'prop'        => 'allowedExtensions',
				'label'       => __( 'Allowed File Types', 'sabdah-contact-form' ),
				'help'        => __( 'File extensions separated by commas, for example jpg, png, pdf. Leave empty to allow all safe types.', 'sabdah-contact-form' ),
				'placeholder' => 'jpg, png, pdf',
			),
			'file_size'             => array(
				'panel'   => 'general',
				'control' => 'number',
				'prop'    => 'maxFileSize',
				'label'   => __( 'Maximum File Size (MB)', 'sabdah-contact-form' ),
				'help'    => __( 'The largest file people can upload. Leave empty to use the server limit.', 'sabdah-contact-form' ),
			),
			'multiple_files'        => array(
				'panel'   => 'general',
				'control' => 'multifiles',
				'label'   => __( 'Allow Multiple Files', 'sabdah-contact-form' ),
				'help'    => __( 'Let people upload more than one file.', 'sabdah-contact-form' ),
			),
			'list_columns'          => array(
				'panel'   => 'general',
				'control' => 'listcolumns',
				'label'   => __( 'Enable Multiple Columns', 'sabdah-contact-form' ),
				'help'    => __( 'Each row of the list can have more than one box, each with its own column name.', 'sabdah-contact-form' ),
			),
			'max_rows'              => array(
				'panel'   => 'general',
				'control' => 'number',
				'prop'    => 'maxRows',
				'label'   => __( 'Maximum Rows', 'sabdah-contact-form' ),
				'help'    => __( 'How many rows people can add. Leave empty for no limit.', 'sabdah-contact-form' ),
			),
			'next_button'           => array(
				'panel'   => 'general',
				'control' => 'pagebutton',
				'prop'    => 'nextButton',
				'label'   => __( 'Next Button', 'sabdah-contact-form' ),
				'help'    => __( 'The button that goes to the next page. Use text or an image.', 'sabdah-contact-form' ),
				'logic'   => 1,
			),
			'previous_button'       => array(
				'panel'   => 'general',
				'control' => 'pagebutton',
				'prop'    => 'previousButton',
				'label'   => __( 'Previous Button', 'sabdah-contact-form' ),
				'help'    => __( 'The button that goes back to the page before.', 'sabdah-contact-form' ),
			),
			'no_duplicates'         => array(
				'panel'   => 'general',
				'control' => 'toggle',
				'prop'    => 'noDuplicates',
				'label'   => __( 'No Duplicates', 'sabdah-contact-form' ),
				'help'    => __( 'Stop a value that was already sent in an earlier entry.', 'sabdah-contact-form' ),
				'group'   => __( 'Rules', 'sabdah-contact-form' ),
			),
			'required'              => array(
				'panel'   => 'general',
				'control' => 'toggle',
				'prop'    => 'isRequired',
				'label'   => __( 'Required', 'sabdah-contact-form' ),
				'help'    => __( 'People must fill in this field before they can send the form.', 'sabdah-contact-form' ),
				'group'   => __( 'Rules', 'sabdah-contact-form' ),
			),
			'max_length'            => array(
				'panel'     => 'general',
				'control'   => 'number',
				'prop'      => 'maxLength',
				'label'     => __( 'Maximum characters', 'sabdah-contact-form' ),
				'help'      => __( 'The most characters people can type. Leave empty for no limit.', 'sabdah-contact-form' ),
				'group'     => __( 'Spam protection', 'sabdah-contact-form' ),
				'groupHelp' => __( 'Stop spam and very long messages. These checks also run on the server, so bots cannot skip them.', 'sabdah-contact-form' ),
			),
			'min_length'            => array(
				'panel'     => 'general',
				'control'   => 'number',
				'prop'      => 'minLength',
				'label'     => __( 'Minimum characters', 'sabdah-contact-form' ),
				'help'      => __( 'The fewest characters people must type. Leave empty for no minimum.', 'sabdah-contact-form' ),
				'group'     => __( 'Spam protection', 'sabdah-contact-form' ),
				'groupHelp' => __( 'Stop spam and very long messages. These checks also run on the server, so bots cannot skip them.', 'sabdah-contact-form' ),
			),
			'link_rule'             => array(
				'panel'     => 'general',
				'control'   => 'linkrule',
				'prop'      => 'linkRule',
				'label'     => __( 'Links in this field', 'sabdah-contact-form' ),
				'help'      => __( 'Spam often has links. Block shows an error. Mark as spam saves the entry as spam and sends no email.', 'sabdah-contact-form' ),
				'group'     => __( 'Spam protection', 'sabdah-contact-form' ),
				'groupHelp' => __( 'Stop spam and very long messages. These checks also run on the server, so bots cannot skip them.', 'sabdah-contact-form' ),
				'options'   => array(
					'allow' => __( 'Allow links', 'sabdah-contact-form' ),
					'block' => __( 'Block — show an error', 'sabdah-contact-form' ),
					'spam'  => __( 'Mark the entry as spam', 'sabdah-contact-form' ),
				),
			),
			// Appearance.
			'placeholder'           => array(
				'panel'   => 'appearance',
				'control' => 'text',
				'prop'    => 'placeholder',
				'label'   => __( 'Placeholder', 'sabdah-contact-form' ),
				'help'    => __( 'Light grey hint text inside the box. It goes away when people type.', 'sabdah-contact-form' ),
			),
			'input_placeholders'    => array(
				'panel'   => 'appearance',
				'control' => 'inputs',
				'mode'    => 'placeholders',
				'label'   => __( 'Placeholders', 'sabdah-contact-form' ),
				'help'    => __( 'Hint text inside each box.', 'sabdah-contact-form' ),
			),
			'error_message'         => array(
				'panel'   => 'appearance',
				'control' => 'text',
				'prop'    => 'errorMessage',
				'label'   => __( 'Custom Error Message', 'sabdah-contact-form' ),
				'help'    => __( 'Shown when the field is not filled in correctly. Leave empty to use the standard message.', 'sabdah-contact-form' ),
			),
			'label_placement'       => array(
				'panel'   => 'appearance',
				'control' => 'select',
				'prop'    => 'labelPlacement',
				'label'   => __( 'Label Position', 'sabdah-contact-form' ),
				'help'    => __( 'Where the label is shown for this field.', 'sabdah-contact-form' ),
				'options' => $placements_label,
			),
			'description_placement' => array(
				'panel'   => 'appearance',
				'control' => 'select',
				'prop'    => 'descriptionPlacement',
				'label'   => __( 'Description Position', 'sabdah-contact-form' ),
				'help'    => __( 'Show the description above or below the field.', 'sabdah-contact-form' ),
				'options' => array(
					''      => __( 'Use form setting', 'sabdah-contact-form' ),
					'below' => __( 'Below inputs', 'sabdah-contact-form' ),
					'above' => __( 'Above inputs', 'sabdah-contact-form' ),
				),
			),
			'sub_label_placement'   => array(
				'panel'   => 'appearance',
				'control' => 'select',
				'prop'    => 'subLabelPlacement',
				'label'   => __( 'Sub-Label Position', 'sabdah-contact-form' ),
				'help'    => __( 'Where the small labels of each part are shown.', 'sabdah-contact-form' ),
				'options' => array(
					''       => __( 'Use form setting', 'sabdah-contact-form' ),
					'below'  => __( 'Below inputs', 'sabdah-contact-form' ),
					'above'  => __( 'Above inputs', 'sabdah-contact-form' ),
					'hidden' => __( 'Hidden', 'sabdah-contact-form' ),
				),
			),
			'size'                  => array(
				'panel'   => 'appearance',
				'control' => 'select',
				'prop'    => 'size',
				'label'   => __( 'Field Size', 'sabdah-contact-form' ),
				'help'    => __( 'The width of the input box inside its column.', 'sabdah-contact-form' ),
				'options' => array(
					'small'  => __( 'Small', 'sabdah-contact-form' ),
					'medium' => __( 'Medium', 'sabdah-contact-form' ),
					'large'  => __( 'Large', 'sabdah-contact-form' ),
				),
			),
			'choice_columns'        => array(
				'panel'   => 'appearance',
				'control' => 'select',
				'prop'    => 'choiceColumns',
				'label'   => __( 'Choice Layout', 'sabdah-contact-form' ),
				'help'    => __( 'Show the choices in one or more columns, or in one line.', 'sabdah-contact-form' ),
				'options' => array(
					'1'      => __( 'One column', 'sabdah-contact-form' ),
					'2'      => __( 'Two columns', 'sabdah-contact-form' ),
					'3'      => __( 'Three columns', 'sabdah-contact-form' ),
					'inline' => __( 'In one line', 'sabdah-contact-form' ),
				),
			),
			'textarea_height'       => array(
				'panel'   => 'appearance',
				'control' => 'number',
				'prop'    => 'textareaHeight',
				'label'   => __( 'Box Height (px)', 'sabdah-contact-form' ),
				'help'    => __( 'The height of the text box in pixels.', 'sabdah-contact-form' ),
			),
			'column_span'           => array(
				'panel'   => 'appearance',
				'control' => 'span',
				'prop'    => 'columnSpan',
				'label'   => __( 'Field Width', 'sabdah-contact-form' ),
				'help'    => __( 'How much of the row this field uses. You can also drag the right edge of the field in the form.', 'sabdah-contact-form' ),
				'options' => array(
					'12' => __( 'Full width', 'sabdah-contact-form' ),
					'9'  => __( 'Three quarters', 'sabdah-contact-form' ),
					'8'  => __( 'Two thirds', 'sabdah-contact-form' ),
					'6'  => __( 'Half', 'sabdah-contact-form' ),
					'4'  => __( 'One third', 'sabdah-contact-form' ),
					'3'  => __( 'One quarter', 'sabdah-contact-form' ),
				),
			),
			'css_class'             => array(
				'panel'   => 'appearance',
				'control' => 'text',
				'prop'    => 'cssClass',
				'label'   => __( 'Custom CSS Class', 'sabdah-contact-form' ),
				'help'    => __( 'Extra CSS class names for this field, separated by spaces.', 'sabdah-contact-form' ),
			),
			// Advanced.
			'admin_label'           => array(
				'panel'   => 'advanced',
				'control' => 'text',
				'prop'    => 'adminLabel',
				'label'   => __( 'Admin Field Label', 'sabdah-contact-form' ),
				'help'    => __( 'A label only you see, in entries and emails. Leave empty to use the field label.', 'sabdah-contact-form' ),
			),
			'default_value'         => array(
				'panel'   => 'advanced',
				'control' => 'text',
				'prop'    => 'defaultValue',
				'label'   => __( 'Default Value', 'sabdah-contact-form' ),
				'help'    => __( 'The value that is already filled in when the form loads.', 'sabdah-contact-form' ),
			),
			'default_input_values'  => array(
				'panel'   => 'advanced',
				'control' => 'inputs',
				'mode'    => 'defaults',
				'label'   => __( 'Default Values', 'sabdah-contact-form' ),
				'help'    => __( 'Values already filled in for each part when the form loads.', 'sabdah-contact-form' ),
			),
			'date_range'            => array(
				'panel'   => 'advanced',
				'control' => 'daterange',
				'label'   => __( 'Allowed Dates', 'sabdah-contact-form' ),
				'help'    => __( 'The first and last date people can pick. Leave empty for no limit.', 'sabdah-contact-form' ),
			),
			'input_mask'            => array(
				'panel'   => 'advanced',
				'control' => 'mask',
				'prop'    => 'inputMask',
				'label'   => __( 'Input Mask', 'sabdah-contact-form' ),
				'help'    => __( 'A pattern people must follow. 9 = a digit, a = a letter, * = any letter or digit.', 'sabdah-contact-form' ),
			),
			'autocomplete'          => array(
				'panel'   => 'advanced',
				'control' => 'autocomplete',
				'prop'    => 'autocomplete',
				'label'   => __( 'Autocomplete Attribute', 'sabdah-contact-form' ),
				'help'    => __( 'Helps browsers fill in this field for people, for example "email" or "tel".', 'sabdah-contact-form' ),
			),
			'visibility'            => array(
				'panel'   => 'advanced',
				'control' => 'radio',
				'prop'    => 'visibility',
				'label'   => __( 'Visibility', 'sabdah-contact-form' ),
				'help'    => __( 'Visible: everyone sees it. Hidden: not shown, but still saved. Administrative: only admins see it when editing entries.', 'sabdah-contact-form' ),
				'options' => array(
					'visible'        => __( 'Visible', 'sabdah-contact-form' ),
					'hidden'         => __( 'Hidden', 'sabdah-contact-form' ),
					'administrative' => __( 'Administrative', 'sabdah-contact-form' ),
				),
			),
			'prepopulate'           => array(
				'panel'   => 'advanced',
				'control' => 'prepopulate',
				'label'   => __( 'Allow field to be filled from the URL', 'sabdah-contact-form' ),
				'help'    => __( 'Fill this field from a link like ?name=value, from the shortcode or from code.', 'sabdah-contact-form' ),
			),
			// Conditional logic.
			'conditional_logic'     => array(
				'panel'   => 'logic',
				'control' => 'logic',
				'prop'    => 'conditionalLogic',
				'label'   => __( 'Enable Conditional Logic', 'sabdah-contact-form' ),
				'help'    => __( 'Show or hide this field based on the answers in other fields.', 'sabdah-contact-form' ),
			),
		);

		/**
		 * Filter the field setting controls of the form editor.
		 *
		 * @param array $controls Controls keyed by setting key.
		 */
		return apply_filters( 'sabdah_editor_controls', $controls );
	}
}

if ( ! function_exists( 'sabdah_editor_input_masks' ) ) {
	/**
	 * Ready input mask patterns.
	 *
	 * @return array label => mask
	 */
	function sabdah_editor_input_masks() {
		return array(
			__( 'US Phone', 'sabdah-contact-form' )            => '(999) 999-9999',
			__( 'US Phone + Ext', 'sabdah-contact-form' )      => '(999) 999-9999? x99999',
			__( 'Date', 'sabdah-contact-form' )                => '99/99/9999',
			__( 'Tax ID', 'sabdah-contact-form' )              => '99-9999999',
			__( 'Social Security Number', 'sabdah-contact-form' ) => '999-99-9999',
			__( 'ZIP Code', 'sabdah-contact-form' )            => '99999',
			__( 'ZIP Code + 4', 'sabdah-contact-form' )        => '99999-9999',
			__( 'Canadian Postal Code', 'sabdah-contact-form' ) => 'a9a 9a9',
			__( 'UK Postcode (simple)', 'sabdah-contact-form' ) => 'aa99 9aa',
			__( 'Indian PIN Code', 'sabdah-contact-form' )     => '999999',
			__( 'Indian Mobile', 'sabdah-contact-form' )       => '+91 99999 99999',
		);
	}
}

if ( ! function_exists( 'sabdah_editor_autocomplete_tokens' ) ) {
	/**
	 * Common autocomplete tokens for the suggestion list.
	 *
	 * @return array
	 */
	function sabdah_editor_autocomplete_tokens() {
		return array( 'name', 'given-name', 'family-name', 'honorific-prefix', 'additional-name', 'honorific-suffix', 'email', 'tel', 'tel-national', 'organization', 'organization-title', 'street-address', 'address-line1', 'address-line2', 'address-level2', 'address-level1', 'postal-code', 'country', 'country-name', 'url', 'bday', 'sex', 'language', 'username', 'off' );
	}
}

if ( ! function_exists( 'sabdah_editor_countries' ) ) {
	/**
	 * Country names.
	 *
	 * @return array
	 */
	function sabdah_editor_countries() {
		return array( 'Afghanistan', 'Albania', 'Algeria', 'Andorra', 'Angola', 'Antigua and Barbuda', 'Argentina', 'Armenia', 'Australia', 'Austria', 'Azerbaijan', 'Bahamas', 'Bahrain', 'Bangladesh', 'Barbados', 'Belarus', 'Belgium', 'Belize', 'Benin', 'Bhutan', 'Bolivia', 'Bosnia and Herzegovina', 'Botswana', 'Brazil', 'Brunei', 'Bulgaria', 'Burkina Faso', 'Burundi', 'Cambodia', 'Cameroon', 'Canada', 'Cape Verde', 'Central African Republic', 'Chad', 'Chile', 'China', 'Colombia', 'Comoros', 'Congo', 'Costa Rica', 'Croatia', 'Cuba', 'Cyprus', 'Czech Republic', 'Democratic Republic of the Congo', 'Denmark', 'Djibouti', 'Dominica', 'Dominican Republic', 'East Timor', 'Ecuador', 'Egypt', 'El Salvador', 'Equatorial Guinea', 'Eritrea', 'Estonia', 'Eswatini', 'Ethiopia', 'Fiji', 'Finland', 'France', 'Gabon', 'Gambia', 'Georgia', 'Germany', 'Ghana', 'Greece', 'Grenada', 'Guatemala', 'Guinea', 'Guinea-Bissau', 'Guyana', 'Haiti', 'Honduras', 'Hong Kong', 'Hungary', 'Iceland', 'India', 'Indonesia', 'Iran', 'Iraq', 'Ireland', 'Israel', 'Italy', 'Ivory Coast', 'Jamaica', 'Japan', 'Jordan', 'Kazakhstan', 'Kenya', 'Kiribati', 'Kosovo', 'Kuwait', 'Kyrgyzstan', 'Laos', 'Latvia', 'Lebanon', 'Lesotho', 'Liberia', 'Libya', 'Liechtenstein', 'Lithuania', 'Luxembourg', 'Madagascar', 'Malawi', 'Malaysia', 'Maldives', 'Mali', 'Malta', 'Marshall Islands', 'Mauritania', 'Mauritius', 'Mexico', 'Micronesia', 'Moldova', 'Monaco', 'Mongolia', 'Montenegro', 'Morocco', 'Mozambique', 'Myanmar', 'Namibia', 'Nauru', 'Nepal', 'Netherlands', 'New Zealand', 'Nicaragua', 'Niger', 'Nigeria', 'North Korea', 'North Macedonia', 'Norway', 'Oman', 'Pakistan', 'Palau', 'Palestine', 'Panama', 'Papua New Guinea', 'Paraguay', 'Peru', 'Philippines', 'Poland', 'Portugal', 'Puerto Rico', 'Qatar', 'Romania', 'Russia', 'Rwanda', 'Saint Kitts and Nevis', 'Saint Lucia', 'Saint Vincent and the Grenadines', 'Samoa', 'San Marino', 'Sao Tome and Principe', 'Saudi Arabia', 'Senegal', 'Serbia', 'Seychelles', 'Sierra Leone', 'Singapore', 'Slovakia', 'Slovenia', 'Solomon Islands', 'Somalia', 'South Africa', 'South Korea', 'South Sudan', 'Spain', 'Sri Lanka', 'Sudan', 'Suriname', 'Sweden', 'Switzerland', 'Syria', 'Taiwan', 'Tajikistan', 'Tanzania', 'Thailand', 'Togo', 'Tonga', 'Trinidad and Tobago', 'Tunisia', 'Turkey', 'Turkmenistan', 'Tuvalu', 'Uganda', 'Ukraine', 'United Arab Emirates', 'United Kingdom', 'United States', 'Uruguay', 'Uzbekistan', 'Vanuatu', 'Vatican City', 'Venezuela', 'Vietnam', 'Yemen', 'Zambia', 'Zimbabwe' );
	}
}

if ( ! function_exists( 'sabdah_editor_bulk_lists' ) ) {
	/**
	 * Ready lists for "Bulk Add" in the choices editor.
	 *
	 * @return array list name => array of choice texts
	 */
	function sabdah_editor_bulk_lists() {
		$lists = array(
			__( 'Countries', 'sabdah-contact-form' )    => sabdah_editor_countries(),
			__( 'US States', 'sabdah-contact-form' )    => array( 'Alabama', 'Alaska', 'Arizona', 'Arkansas', 'California', 'Colorado', 'Connecticut', 'Delaware', 'District of Columbia', 'Florida', 'Georgia', 'Hawaii', 'Idaho', 'Illinois', 'Indiana', 'Iowa', 'Kansas', 'Kentucky', 'Louisiana', 'Maine', 'Maryland', 'Massachusetts', 'Michigan', 'Minnesota', 'Mississippi', 'Missouri', 'Montana', 'Nebraska', 'Nevada', 'New Hampshire', 'New Jersey', 'New Mexico', 'New York', 'North Carolina', 'North Dakota', 'Ohio', 'Oklahoma', 'Oregon', 'Pennsylvania', 'Rhode Island', 'South Carolina', 'South Dakota', 'Tennessee', 'Texas', 'Utah', 'Vermont', 'Virginia', 'Washington', 'West Virginia', 'Wisconsin', 'Wyoming' ),
			__( 'Days', 'sabdah-contact-form' )         => array( __( 'Monday', 'sabdah-contact-form' ), __( 'Tuesday', 'sabdah-contact-form' ), __( 'Wednesday', 'sabdah-contact-form' ), __( 'Thursday', 'sabdah-contact-form' ), __( 'Friday', 'sabdah-contact-form' ), __( 'Saturday', 'sabdah-contact-form' ), __( 'Sunday', 'sabdah-contact-form' ) ),
			__( 'Months', 'sabdah-contact-form' )       => array( __( 'January', 'sabdah-contact-form' ), __( 'February', 'sabdah-contact-form' ), __( 'March', 'sabdah-contact-form' ), __( 'April', 'sabdah-contact-form' ), __( 'May', 'sabdah-contact-form' ), __( 'June', 'sabdah-contact-form' ), __( 'July', 'sabdah-contact-form' ), __( 'August', 'sabdah-contact-form' ), __( 'September', 'sabdah-contact-form' ), __( 'October', 'sabdah-contact-form' ), __( 'November', 'sabdah-contact-form' ), __( 'December', 'sabdah-contact-form' ) ),
			__( 'Ages', 'sabdah-contact-form' )         => array( __( 'Under 18', 'sabdah-contact-form' ), '18-24', '25-34', '35-44', '45-54', '55-64', __( '65 or older', 'sabdah-contact-form' ) ),
			__( 'Satisfaction', 'sabdah-contact-form' ) => array( __( 'Very satisfied', 'sabdah-contact-form' ), __( 'Satisfied', 'sabdah-contact-form' ), __( 'Neutral', 'sabdah-contact-form' ), __( 'Unsatisfied', 'sabdah-contact-form' ), __( 'Very unsatisfied', 'sabdah-contact-form' ) ),
			__( 'Importance', 'sabdah-contact-form' )   => array( __( 'Very important', 'sabdah-contact-form' ), __( 'Important', 'sabdah-contact-form' ), __( 'Somewhat important', 'sabdah-contact-form' ), __( 'Not important', 'sabdah-contact-form' ) ),
			__( 'Agreement', 'sabdah-contact-form' )    => array( __( 'Strongly agree', 'sabdah-contact-form' ), __( 'Agree', 'sabdah-contact-form' ), __( 'Disagree', 'sabdah-contact-form' ), __( 'Strongly disagree', 'sabdah-contact-form' ) ),
		);

		/**
		 * Filter the ready lists of the choices "Bulk Add" box.
		 *
		 * @param array $lists List name => choice texts.
		 */
		return apply_filters( 'sabdah_editor_bulk_lists', $lists );
	}
}
