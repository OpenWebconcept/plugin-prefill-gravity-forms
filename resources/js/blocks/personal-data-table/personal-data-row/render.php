<?php

use OWC\PrefillGravityForms\Services\PersonalDataService;

$retrievedValue = (new PersonalDataService($attributes['selectedSupplier']['value'] ?? ''))->get($attributes['selectedOption']['value'] ?? '', $attributes['goalBinding'] ?? '');
$label = preg_replace('/\s*\(V\d+\)$/', '', $attributes['selectedOption']['label'] ?? '');
$htmlElement = $attributes['htmlElement'] ?? 'p';
$htmlElement = in_array($htmlElement, ['div', 'p', 'span'], true) ? $htmlElement : 'p';

if (! empty($attributes['isChildOfTable']) && ! empty($retrievedValue)) : ?>
	<tr>
		<th><?php echo esc_html($label); ?></th>
		<td><?php echo esc_html($retrievedValue); ?></td>
	</tr>
<?php elseif (! empty($retrievedValue)) :
    printf(
        '<%1$s>%2$s</%1$s>',
        tag_escape($htmlElement),
        esc_html($retrievedValue)
    );
endif;
