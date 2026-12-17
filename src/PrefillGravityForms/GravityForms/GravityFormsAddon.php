<?php

declare(strict_types=1);

namespace OWC\PrefillGravityForms\GravityForms;

use GFAddOn;

use function OWC\PrefillGravityForms\Foundation\Helpers\config;
use function OWC\PrefillGravityForms\Foundation\Helpers\storage_path;

class GravityFormsAddon extends GFAddOn
{
    /**
     * Subview slug.
     *
     * @var string
     */
    protected $_slug = 'owc-gravityforms-iconnect';

    /**
     * The complete title of the Add-On.
     *
     * @var string
     */
    protected $_title = 'OWC Prefill';

    /**
     * The short title of the Add-On to be used in limited spaces.
     *
     * @var string
     */
    protected $_short_title = 'OWC Prefill';

    /**
     * Instance object
     *
     * @var self
     */
    private static $_instance = null;

    /**
     * The full path to the Add-On file.
     *
     * @var string
     */
    protected $_full_path = __FILE__;

    /**
     * Singleton loader.
     */
    public static function get_instance(): self
    {
        if (null == self::$_instance) {
            self::$_instance = new self();
        }

        return self::$_instance;
    }

    /**
     * HTML message about the supplier migration, shown with the settings saved message.
     */
    private string $supplierMigrationMessage = '';

    /**
     * Return the plugin's icon for the plugin/form settings menu.
     *
     * @since 2.5
     *
     * @return string
     */
    public function get_menu_icon()
    {
        return 'dashicons-yard-y';
    }

    /**
     * Configures the settings which should be rendered on the Form Settings > Simple Add-On tab.
     */
    public function plugin_settings_fields(): array
    {
        $prefix = 'owc-iconnect-';

        return [
            [
                'title' => esc_html__('Algemeen', 'prefill-gravity-forms'),
                'fields' => [
                    [
                        'label' => esc_html__('Verzoeken uitschakelen', 'prefill-gravity-forms'),
                        'description' => esc_html__('Schakel deze optie in om alle uitgaande verzoeken naar de API van de leverancier uit te schakelen. Gebruik dit als tijdelijke onderhoudsmodus wanneer de verbinding met de leverancier niet werkt, om te voorkomen dat de website vertraagt doordat verzoeken wachten tot de time-out is verstreken.', 'prefill-gravity-forms'),
                        'type' => 'toggle',
                        'name' => "{$prefix}disable-requests",
                        'required' => false,
                        'default_value' => false,
                    ],
                    [
                        'label' => esc_html__('OIN nummer', 'prefill-gravity-forms'),
                        'type' => 'text',
                        'class' => 'medium',
                        'name' => "{$prefix}oin-number",
                        'required' => true,
                    ],
                    [
                        'label' => esc_html__('Basis URL', 'prefill-gravity-forms'),
                        'type' => 'text',
                        'class' => 'medium',
                        'name' => "{$prefix}base-url",
                        'required' => true,
                    ],
                    [
                        'label' => __('Verwerking (v2)', 'prefill-gravity-forms'),
                        'tooltip' => __('Beschrijft voor welk werkproces of welke processtap de BRP-gegevens worden opgevraagd. De mogelijke waarden zijn implementatieafhankelijk en dienen door de leverancier te worden aangeleverd.', 'prefill-gravity-forms'),
                        'type' => 'text',
                        'class' => 'medium',
                        'name' => "{$prefix}processing",
                        'required' => false,
                    ],
                    [
                        'label' => __('Gebruiker (v2)', 'prefill-gravity-forms'),
                        'tooltip' => __('Gebruiker die de "HaalCentraal" aanroept, meestal "BurgerZelf".', 'prefill-gravity-forms'),
                        'type' => 'text',
                        'class' => 'medium',
                        'name' => "{$prefix}user",
                        'required' => false,
                    ],
                    [
                        'label' => __('Doelbinding (v2)', 'prefill-gravity-forms'),
                        'tooltip' => __('Algemene doelbinding voor verzoeken zonder specifieke doelbinding. Beschrijft waarom de persoonsgegevens worden opgevraagd en op basis van welke wettelijke taak of bevoegdheid de organisatie dit doet. De mogelijke waarden zijn implementatieafhankelijk en worden door de leverancier bepaald.', 'prefill-gravity-forms'),
                        'type' => 'text',
                        'class' => 'medium',
                        'name' => "{$prefix}goal-binding",
                        'required' => false,
                    ],
                    [
                        'label' => __('Leverancier', 'prefill-gravity-forms'),
                        'type' => 'select',
                        'class' => 'medium',
                        'name' => "{$prefix}supplier",
                        'required' => true,
                        'choices' => array_merge([['label' => 'Selecteer een leverancier', 'value' => '']], array_map(function ($supplier) {
                            return [
                                'label' => $supplier,
                                'value' => $supplier,
                            ];
                        }, array_values(config('suppliers.mapping', [])))),
                    ],
                    [
                        // Set by JavaScript when the user confirms the migration of forms and blocks to the V2 supplier.
                        'type' => 'hidden',
                        'name' => SupplierMigrationSettings::SETTING_CONFIRMED,
                        'default_value' => '',
                    ],
                    [
                        'label' => esc_html__('Gebruik API authenticatie', 'prefill-gravity-forms'),
                        'description' => esc_html__('Deze authenticatie zal gebruikt worden naast de gebruikelijke authenticatie middels certificaten.', 'prefill-gravity-forms'),
                        'type' => 'toggle',
                        'name' => "{$prefix}api-use-authentication",
                        'required' => false,
                        'default_value' => false,
                    ],
                    [
                        'label' => esc_html__('Gebruik SSL certificaten', 'prefill-gravity-forms'),
                        'description' => esc_html__('Schakel deze optie in om SSL certificaten te gebruiken voor de communicatie met de API van de leverancier.', 'prefill-gravity-forms'),
                        'type' => 'toggle',
                        'name' => "{$prefix}use-ssl-certificates",
                        'required' => false,
                        'default_value' => false,
                    ]
                ],
            ],
            [
                'title' => esc_html__('API sleutel', 'prefill-gravity-forms'),
                'class' => 'gform-settings-panel--half',
                'description' => esc_html__('Vul alleen in als de API van de leverancier dit gebruikt.', 'prefill-gravity-forms'),
                'fields' => [
                    [
                        'label' => esc_html__('Sleutel', 'prefill-gravity-forms'),
                        'type' => 'text',
                        'class' => 'medium',
                        'name' => "{$prefix}api-key",
                    ],
                    [
                        'label' => esc_html__('Header naam', 'prefill-gravity-forms'),
                        'type' => 'text',
                        'class' => 'medium',
                        'name' => "{$prefix}api-key-header-name",
                        'default_value' => 'x-api-key',
                        'description' => esc_html__('Is vereist als header in HTTP verzoeken.', 'prefill-gravity-forms'),
                    ],
                ],
                'dependency' => [
                    'live' => true,
                    'fields' => [
                        [
                            'field' => "{$prefix}api-use-authentication",
                            'values' => [true, '1'],
                        ]
                    ]
                ],
            ],
            [
                'title' => esc_html__('API OAuth 2.0', 'prefill-gravity-forms'),
                'class' => 'gform-settings-panel--half',
                'description' => esc_html__('Vul alleen in als de API van de leverancier dit gebruikt.', 'prefill-gravity-forms'),
                'fields' => [
                    [
                        'label' => __('Gebruikersnaam', 'prefill-gravity-forms'),
                        'type' => 'text',
                        'class' => 'medium',
                        'name' => "{$prefix}api-basic-token-username",
                    ],
                    [
                        'label' => __('Wachtwoord', 'prefill-gravity-forms'),
                        'type' => 'text',
                        'class' => 'medium',
                        'name' => "{$prefix}api-basic-token-password",
                        'sanitize_callback' => false,
                    ],
                ],
                'dependency' => [
                    'live' => true,
                    'fields' => [
                        [
                            'field' => "{$prefix}api-use-authentication",
                            'values' => [true, '1'],
                        ]
                    ]
                ],
            ],
            [
                'title' => __('Gebruikersmodel', 'prefill-gravity-forms'),
                'fields' => [
                    [
                        'label' => esc_html__('Activeer gebruikersmodel', 'prefill-gravity-forms'),
                        'description' => esc_html__(
                            'Het Gebruikersmodel (UserModel) bevat gegevens van de ingelogde burger die beschikbaar worden gesteld voor gebruik in templates en weergaven. Meer informatie is te vinden in de README van deze plugin.',
                            'prefill-gravity-forms'
                        ),
                        'type' => 'toggle',
                        'name' => "{$prefix}enable-user-model",
                        'required' => false,
                        'default_value' => false,
                    ],
                ],
            ],
            [
                'title' => __('Berichtenverkeer logboek', 'prefill-gravity-forms'),
                'fields' => [
                    [
                        'name' => "{$prefix}logging-enabled",
                        'label' => esc_html__('Logging inschakelen', 'prefill-gravity-forms'),
                        'type' => 'toggle',
                        'required' => false,
                        'default_value' => false,
                        'description' => esc_html__('Schakel deze optie in om het loggen van foutmeldingen te activeren. Dit kan nuttig zijn voor het opsporen en oplossen van problemen binnen de plug-in.', 'prefill-gravity-forms'),
                    ],
                ],
            ],
            [
                'title' => esc_html__('Verbinding (TLS)', 'prefill-gravity-forms'),
                'description' => esc_html__('Het servercertificaat van de API van de leverancier wordt altijd gevalideerd, ook wanneer er geen SSL certificaten (mTLS) worden gebruikt.', 'prefill-gravity-forms'),
                'fields' => [
                    [
                        'label' => __('Certificaten hoofd locatie', 'prefill-gravity-forms'),
                        'type' => 'text',
                        'class' => 'medium',
                        'name' => "{$prefix}location-root-path-certificates",
                        'default_value' => $this->getRootPathToCertificates(),
                        'required' => false,
                        'tooltip' => esc_html__('De map waarin de certificaten staan. Bij een multisite staan de certificaten in een submap met het ID van de site.', 'prefill-gravity-forms'),
                    ],
                    [
                        'label' => esc_html__('Leverancier certificaat (CA)', 'prefill-gravity-forms'),
                        'type' => 'select',
                        'name' => "{$prefix}supplier-certificate",
                        'choices' => $this->getSupplierCertificates(),
                        'required' => false,
                        'tooltip' => esc_html__('Optioneel: het certificaat of de CA van de leverancier (.crt, .cer of .pem) om het servercertificaat van de API te valideren. Nodig wanneer de leverancier een eigen of self-signed CA gebruikt. Plaats het bestand in de certificaten hoofd locatie. Als dit niet is ingesteld, wordt het servercertificaat gevalideerd tegen de standaard CA-bundel van de server.', 'prefill-gravity-forms'),
                    ],
                ],
            ],
            [
                'title' => esc_html__('Certificaten', 'prefill-gravity-forms'),
                'fields' => [
                    [
                        'label' => esc_html__('Publiek certificaat', 'prefill-gravity-forms'),
                        'type' => 'select',
                        'name' => "{$prefix}public-certificate",
                        'choices' => $this->getPublicCertificates(),
                        'required' => true,
                        'tooltip' => esc_html__('Selecteer het publieke certificaat waarmee deze applicatie zich identificeert bij de API tijdens de mTLS-handshake.', 'prefill-gravity-forms'),
                    ],
                    [
                        'label' => esc_html__('Privé certificaat', 'prefill-gravity-forms'),
                        'type' => 'select',
                        'name' => "{$prefix}private-certificate",
                        'choices' => $this->getPrivateCertificates(),
                        'required' => true,
                        'tooltip' => esc_html__('Selecteer het privé certificaat dat hoort bij het publieke certificaat. Deze sleutel wordt gebruikt om het certificaat cryptografisch te valideren tijdens de TLS-handshake.', 'prefill-gravity-forms'),
                    ],
                    [
                        'label' => esc_html__('Wachtwoord', 'prefill-gravity-forms'),
                        'type' => 'text',
                        'class' => 'medium',
                        'name' => "{$prefix}passphrase",
                        'required' => false,
                        'tooltip' => esc_html__('Voer hier het wachtwoord in dat hoort bij het publieke en privé certificaat. Laat dit veld leeg als het privé certificaat niet met een wachtwoord is beveiligd.', 'prefill-gravity-forms'),
                    ],
                ],
                'dependency' => [
                    'live' => true,
                    'fields' => [
                        [
                            'field' => "{$prefix}use-ssl-certificates",
                            'values' => [true, '1'],
                        ]
                    ]
                ],
            ],
        ];
    }

    /**
     * @since 3.1.0
     */
    public function init_admin()
    {
        parent::init_admin();

        add_action('admin_enqueue_scripts', $this->enqueueSupplierMigrationScript(...));
    }

    /**
     * @since 3.1.0
     */
    public function plugin_settings_init()
    {
        parent::plugin_settings_init();

        $renderer = $this->get_settings_renderer();

        if (! is_object($renderer) || ! method_exists($renderer, 'set_postback_message_callback')) {
            return;
        }

        $renderer->set_postback_message_callback(function ($message) {
            return $message . $this->supplierMigrationMessage;
        });
    }

    /**
     * Migrates the forms and blocks when the supplier is changed from V1 to V2 and the user confirmed this.
     *
     * @param array $settings
     * @since 3.1.0
     */
    public function update_plugin_settings($settings)
    {
        $confirmed = '1' === (string) ($settings[SupplierMigrationSettings::SETTING_CONFIRMED] ?? '');
        unset($settings[SupplierMigrationSettings::SETTING_CONFIRMED]);

        $previousSettings = $this->get_plugin_settings();
        $previousSupplier = is_array($previousSettings) ? (string) ($previousSettings[SupplierMigrationSettings::SETTING_SUPPLIER] ?? '') : '';

        parent::update_plugin_settings($settings);

        $this->supplierMigrationMessage = (new SupplierMigrationSettings())->handleSupplierChange(
            $previousSupplier,
            (string) ($settings[SupplierMigrationSettings::SETTING_SUPPLIER] ?? ''),
            $confirmed
        );
    }

    /**
     * @since 3.1.0
     */
    private function enqueueSupplierMigrationScript(): void
    {
        if (! $this->is_plugin_settings($this->get_slug())) {
            return;
        }

        $settings = $this->get_plugin_settings();

        (new SupplierMigrationSettings())->enqueueConfirmScript(
            is_array($settings) ? (string) ($settings[SupplierMigrationSettings::SETTING_SUPPLIER] ?? '') : ''
        );
    }

    /**
     * Format the list of certificates for the selectbox.
     */
    private function formatListOfCertificates(array $certificates): array
    {
        $noCertificate = [
            [
                'label' => __('Geen certificaat geselecteerd', 'prefill-gravity-forms'),
                'value' => 'no-certificate',
            ],
        ];

        $certificates = array_values(array_map(function ($certificate) {
            return [
                'label' => basename($certificate),
                'value' => $certificate,
            ];
        }, $certificates));

        return array_merge($noCertificate, $certificates);
    }

    /**
     * Get all the public certificates from the storage map.
     */
    private function getPublicCertificates(): array
    {
        return $this->formatListOfCertificates(glob($this->getCertificateLocation() . '/*.{crt,cer}', GLOB_BRACE));
    }

    /**
     * Get all the certificates from the storage map which can be used as the supplier CA.
     */
    private function getSupplierCertificates(): array
    {
        return $this->formatListOfCertificates(glob($this->getCertificateLocation() . '/*.{crt,cer,pem}', GLOB_BRACE) ?: []);
    }

    /**
     * Get all the private certificates from the storage map.
     */
    private function getPrivateCertificates(): array
    {
        return $this->formatListOfCertificates(glob($this->getCertificateLocation() . '/*.{key}', GLOB_BRACE));
    }

    /**
     * Get the correct path for the certificates of the current site.
     */
    private function getCertificateLocation(): string
    {
        if (is_multisite()) {
            return sprintf('%s/%s', $this->getRootPathToCertificates(), get_current_blog_id() ?? '1');
        }

        return sprintf('%s', $this->getRootPathToCertificates());
    }

    /**
     * Get root path to certificates.
     */
    private function getRootPathToCertificates(): string
    {
        $configured = GravityFormsSettings::make()->get('location-root-path-certificates');
        $fallback = storage_path('certificates');

        if (empty($configured)) {
            return $fallback;
        }

        $realPath = realpath($configured);

        if (false === $realPath) {
            return $fallback;
        }

        $safeBase = realpath(\ABSPATH . '/../../');

        if (false === $safeBase || ! str_starts_with($realPath, $safeBase . DIRECTORY_SEPARATOR)) {
            return $fallback;
        }

        if (! is_dir($realPath) || ! is_readable($realPath)) {
            return $fallback;
        }

        return $realPath;
    }
}
