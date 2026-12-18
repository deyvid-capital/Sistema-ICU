<?php

declare(strict_types=1);

namespace CapitalSafi\Shield\Tests\Feature\Permissions;

use CapitalSafi\Shield\FilamentShield;
use CapitalSafi\Shield\Support\Utils;
use CapitalSafi\Shield\Tests\TestCase;
use PHPUnit\Framework\Attributes\Test;

class PermissionLabelingTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        // Mock Filament panel to avoid NoDefaultPanelSetException
        $this->app->bind('filament', function () {
            return new class
            {
                public function getResources()
                {
                    return [];
                }
            };
        });
    }

    #[Test]
    public function to_localization_key_converts_permission_key_to_snake_case(): void
    {
        $this->assertSame('view_any', Utils::toLocalizationKey('viewAny'));
        $this->assertSame('delete_any', Utils::toLocalizationKey('deleteAny'));
        $this->assertSame('force_delete', Utils::toLocalizationKey('forceDelete'));
    }

    #[Test]
    public function to_localization_key_handles_colon_separator_with_pascal_case(): void
    {
        config()->set('filament-shield.permissions.separator', ':');

        // ViewAny:User -> ViewAny_User -> view_any_user
        $this->assertSame('view_dashboard', Utils::toLocalizationKey('view:Dashboard'));
        $this->assertSame('view_any_user', Utils::toLocalizationKey('ViewAny:User'));
    }

    #[Test]
    public function to_localization_key_handles_underscore_separator_with_pascal_case(): void
    {
        config()->set('filament-shield.permissions.separator', '_');

        // ViewAny_User -> ViewAny_User -> view_any__user -> view_any_user
        $this->assertSame('view_any_user', Utils::toLocalizationKey('ViewAny_User'));
        $this->assertSame('view_dashboard', Utils::toLocalizationKey('view_Dashboard'));
    }

    #[Test]
    public function to_localization_key_handles_underscore_separator_with_lower_snake_case(): void
    {
        config()->set('filament-shield.permissions.separator', '_');

        // Already snake_case - should remain unchanged
        $this->assertSame('view_any_user', Utils::toLocalizationKey('view_any_user'));
        $this->assertSame('force_delete_any_post', Utils::toLocalizationKey('force_delete_any_post'));
    }

    #[Test]
    public function to_localization_key_handles_keys_without_separator(): void
    {
        $this->assertSame('view_any', Utils::toLocalizationKey('viewAny'));
        $this->assertSame('view', Utils::toLocalizationKey('view'));
    }

    #[Test]
    public function to_localization_key_cleans_up_double_underscores(): void
    {
        config()->set('filament-shield.permissions.separator', ':');

        // Ensures no double underscores in output
        $this->assertSame('view_test', Utils::toLocalizationKey('view:_test'));
    }

    #[Test]
    public function get_localized_label_returns_package_translation_when_localization_is_disabled(): void
    {
        config()->set('filament-shield.localization.enabled', false);

        $shield = new FilamentShield;

        // Package has translations for standard affixes
        $this->assertSame('View', $shield->getLocalizedLabel('view'));
        $this->assertSame('View Any', $shield->getLocalizedLabel('view_any'));
        $this->assertSame('Create', $shield->getLocalizedLabel('create'));
    }

    #[Test]
    public function get_localized_label_falls_back_to_headline_when_no_translation_exists(): void
    {
        config()->set('filament-shield.localization.enabled', false);

        $shield = new FilamentShield;

        // Custom method not in package translations
        $this->assertSame('Validate', $shield->getLocalizedLabel('validate'));
        $this->assertSame('Publish Post', $shield->getLocalizedLabel('publish_post'));
    }

    #[Test]
    public function get_localized_label_uses_provided_fallback_when_no_translation_exists(): void
    {
        config()->set('filament-shield.localization.enabled', false);

        $shield = new FilamentShield;

        $this->assertSame('My Custom Action', $shield->getLocalizedLabel('custom_action', 'My Custom Action'));
    }

    #[Test]
    public function get_localized_label_checks_user_translation_first_when_localization_is_enabled(): void
    {
        config()->set('filament-shield.localization.enabled', true);
        config()->set('filament-shield.localization.key', 'shield-permissions');

        $shield = new FilamentShield;

        // When user translation doesn't exist, falls back to package translation
        // The package has 'view' translated as 'View'
        $this->assertSame('View', $shield->getLocalizedLabel('view'));

        // Custom keys not in package translations fall back to headline
        $this->assertSame('Custom Action', $shield->getLocalizedLabel('custom_action'));
    }

    #[Test]
    public function get_localized_label_falls_back_to_package_translation_when_user_translation_missing(): void
    {
        config()->set('filament-shield.localization.enabled', true);
        config()->set('filament-shield.localization.key', 'shield-permissions');

        $shield = new FilamentShield;

        // Package translation should still work for standard affixes
        $this->assertSame('Delete', $shield->getLocalizedLabel('delete'));
    }

    #[Test]
    public function get_affix_label_returns_localized_label_for_resource_affixes(): void
    {
        config()->set('filament-shield.localization.enabled', false);

        $shield = new FilamentShield;

        $this->assertSame('View', $shield->getAffixLabel('view'));
        $this->assertSame('View Any', $shield->getAffixLabel('viewAny'));
        $this->assertSame('Create', $shield->getAffixLabel('create'));
        $this->assertSame('Update', $shield->getAffixLabel('update'));
        $this->assertSame('Delete', $shield->getAffixLabel('delete'));
        $this->assertSame('Delete Any', $shield->getAffixLabel('deleteAny'));
        $this->assertSame('Force Delete', $shield->getAffixLabel('forceDelete'));
        $this->assertSame('Force Delete Any', $shield->getAffixLabel('forceDeleteAny'));
        $this->assertSame('Restore', $shield->getAffixLabel('restore'));
        $this->assertSame('Restore Any', $shield->getAffixLabel('restoreAny'));
        $this->assertSame('Replicate', $shield->getAffixLabel('replicate'));
        $this->assertSame('Reorder', $shield->getAffixLabel('reorder'));
    }

    #[Test]
    public function get_affix_label_headlines_custom_affixes_not_in_package_translations(): void
    {
        config()->set('filament-shield.localization.enabled', false);

        $shield = new FilamentShield;

        $this->assertSame('Validate', $shield->getAffixLabel('validate'));
        $this->assertSame('Publish', $shield->getAffixLabel('publish'));
        $this->assertSame('Approve Request', $shield->getAffixLabel('approveRequest'));
    }

    #[Test]
    public function get_custom_permission_label_returns_config_label_when_localization_is_disabled(): void
    {
        config()->set('filament-shield.localization.enabled', false);

        $shield = new FilamentShield;

        $this->assertSame('Approve Posts', $shield->getCustomPermissionLabel('approve_posts', 'Approve Posts'));
        $this->assertSame('Manage Settings', $shield->getCustomPermissionLabel('manage_settings', 'Manage Settings'));
    }

    #[Test]
    public function get_custom_permission_label_headlines_key_when_no_config_label_provided(): void
    {
        config()->set('filament-shield.localization.enabled', false);

        $shield = new FilamentShield;

        $this->assertSame('Approve Posts', $shield->getCustomPermissionLabel('approve_posts'));
        $this->assertSame('Manage Settings', $shield->getCustomPermissionLabel('manage_settings'));
    }

    #[Test]
    public function get_custom_permission_label_checks_user_translation_when_localization_is_enabled(): void
    {
        config()->set('filament-shield.localization.enabled', true);
        config()->set('filament-shield.localization.key', 'shield-permissions');

        $shield = new FilamentShield;

        // Falls back to headline when user translation doesn't exist
        $this->assertSame('Approve Posts', $shield->getCustomPermissionLabel('approve_posts'));
    }

    #[Test]
    public function translations_command_generates_correct_keys_for_affixes(): void
    {
        config()->set('filament-shield.permissions.separator', ':');

        // Standard affixes
        $this->assertSame('view', Utils::toLocalizationKey('view'));
        $this->assertSame('view_any', Utils::toLocalizationKey('viewAny'));
        $this->assertSame('force_delete_any', Utils::toLocalizationKey('forceDeleteAny'));
    }

    #[Test]
    public function translations_command_generates_correct_keys_for_page_permissions(): void
    {
        config()->set('filament-shield.permissions.separator', ':');

        // Page permission keys
        $this->assertSame('view_dashboard', Utils::toLocalizationKey('view:Dashboard'));
        $this->assertSame('view_settings_page', Utils::toLocalizationKey('view:SettingsPage'));
    }

    #[Test]
    public function translations_command_generates_correct_keys_for_widget_permissions(): void
    {
        config()->set('filament-shield.permissions.separator', ':');

        // Widget permission keys
        $this->assertSame('view_stats_overview', Utils::toLocalizationKey('view:StatsOverview'));
        $this->assertSame('view_revenue_widget', Utils::toLocalizationKey('view:RevenueWidget'));
    }

    #[Test]
    public function localization_fallback_chain_follows_correct_fallback_order_for_affixes(): void
    {
        // 1. User translation (when enabled)
        // 2. Package resource_permission_prefixes_labels
        // 3. Headline

        config()->set('filament-shield.localization.enabled', false);

        $shield = new FilamentShield;

        // Step 2: Package translation exists
        $this->assertSame('View', $shield->getLocalizedLabel('view'));

        // Step 3: No package translation, fallback to headline
        $this->assertSame('Custom Action', $shield->getLocalizedLabel('custom_action'));
    }

    #[Test]
    public function localization_fallback_chain_respects_localization_enabled_setting(): void
    {
        $shield = new FilamentShield;

        // When disabled, should still get package translations
        config()->set('filament-shield.localization.enabled', false);
        $this->assertSame('View', $shield->getLocalizedLabel('view'));

        // When enabled but no user translation, should still get package translations
        config()->set('filament-shield.localization.enabled', true);
        config()->set('filament-shield.localization.key', 'shield-permissions');
        $this->assertSame('View', $shield->getLocalizedLabel('view'));
    }
}
