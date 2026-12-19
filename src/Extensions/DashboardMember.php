<?php

namespace Sunnysideup\Dashboard\Extensions;

use SilverStripe\Core\Config\Config;
use SilverStripe\ORM\DB;
use SilverStripe\Forms\FieldList;
use SilverStripe\Security\Member;
use SilverStripe\Security\Permission;
use SilverStripe\ORM\DataExtension;
use SilverStripe\SiteConfig\SiteConfig;
use Sunnysideup\Dashboard\Panels\DashboardPanel;

/**
 * Decorates the Member object to work with the Dashboard interface
 *
 * @package Dashboard
 * @author  Uncle Cheese <unclecheese@leftandmain.com>
 */
class DashboardMember extends DataExtension
{
    private static $db = [
       'HasConfiguredDashboard' => 'Boolean'
    ];

    private static $has_many = [
        'DashboardPanels' => DashboardPanel::class,
    ];

    /**
     * Removes the DashboardPanels tab from the Security section. Panels should not be managed there.
     */
    public function updateCMSFields(FieldList $fields)
    {
        $fields->removeByName("DashboardPanels");
    }

    /**
     * Only members who are allowed to use the dashboard get a set of panels.
     * Without this, every member that is saved (customers on a shop, for example) gets a copy of the
     * default panels that nobody can ever see.
     *
     * Set to false to give every member panels, as older versions of this module did.
     * Members who get the permission later are set up when they first open the dashboard (Dashboard::getPanels()).
     *
     * @var bool
     */
    private static $only_configure_for_dashboard_users = true;

    /**
     * Permission codes that allow a member to have a dashboard (any of them is enough; ADMIN has them all).
     *
     * @var array
     */
    private static $dashboard_permission_codes = ['CMS_ACCESS_Dashboard'];

    public function needsToConfigureDashboard(): bool
    {
        /** @var Member */
        $owner = $this->getOwner();

        if ($owner->HasConfiguredDashboard) {
            return false;
        }

        // not saved yet, or not allowed to use the dashboard: do not make panels that can never be used.
        $config = Config::inst();
        if ($config->get(self::class, 'only_configure_for_dashboard_users')) {
            if (! $owner->exists() || ! Permission::checkMember($owner, $config->get(self::class, 'dashboard_permission_codes'))) {
                return false;
            }
        }

        if ($owner->DashboardPanels()->exists()) {
            return false;
        }

        return true;
    }

    /**
     * Configure the default dashboard panels for the current user
     *
     * @return void
     */
    public function configureDefaultDashboardPanels()
    {
        /** @var Member */
        $owner = $this->getOwner();
        $config = SiteConfig::current_site_config();
        $panels = DashboardPanel::get()->filter([
            'MemberID' => 0,
            'SiteConfigID' => $config->ID
        ]);

        /** @var DashboardPanel $p */
        foreach ($panels as $p) {
            $clone = $p->duplicate();
            $clone->SiteConfigID = $config->ID;
            $clone->MemberID = $owner->ID;
            $clone->write();
        }

        DB::query("UPDATE \"Member\" SET \"HasConfiguredDashboard\" = 1 WHERE \"ID\" = {$owner->ID}");
        $owner->flushCache();
    }

    /**
     * Ensures that new members get the default dashboard configuration. Once it has been applied,
     * make sure this doesn't happen again, if for some reason a user insists on having an empty
     * dashboard.
     *
     * @throws \SilverStripe\ORM\ValidationException
     */
    public function onAfterWrite()
    {
        /** @var Member */
        $owner = $this->getOwner();

        if ($owner->needsToConfigureDashboard()) {
            $owner->configureDefaultDashboardPanels();
        }
    }
}
