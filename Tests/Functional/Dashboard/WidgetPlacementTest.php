<?php

declare(strict_types=1);

namespace MauticPlugin\LeuchtfeuerFloodlightB2BBundle\Tests\Functional\Dashboard;

use Mautic\CoreBundle\Helper\PathsHelper;
use Mautic\CoreBundle\Test\MauticMysqlTestCase;
use Mautic\CoreBundle\Tests\Functional\UserEntityTrait;
use Mautic\DashboardBundle\Entity\Widget;
use Mautic\UserBundle\Entity\User;
use MauticPlugin\LeuchtfeuerFloodlightB2BBundle\Dashboard\WidgetPlacement;

final class WidgetPlacementTest extends MauticMysqlTestCase
{
    use UserEntityTrait;

    public function testPlacesDefaultDashboardAndFloodlightForUserWithoutWidgets(): void
    {
        $user = $this->createUser('new@example.com', 'new-user', 'New', 'User', $this->createRole('Role'));
        $this->em->flush();

        $placement = self::getContainer()->get(WidgetPlacement::class);

        $this->assertTrue($placement->placeForUser($user));
        $this->assertFalse($placement->placeForUser($user));

        $this->assertSame(
            array_merge([WidgetPlacement::WIDGET_TYPE], $this->getDefaultDashboardTypes()),
            $this->getWidgetTypes($user)
        );
    }

    public function testKeepsExistingDashboardForUserWithWidgets(): void
    {
        $user = $this->createUser('existing@example.com', 'existing-user', 'Existing', 'User', $this->createRole('Role'));
        $this->em->flush();

        $widget = new Widget();
        $widget->setName('Own widget');
        $widget->setType('page.hits.in.time');
        $widget->setWidth(50);
        $widget->setHeight(330);
        $widget->setOrdering(0);
        $widget->setCreatedBy($user);
        $this->em->persist($widget);
        $this->em->flush();

        self::getContainer()->get(WidgetPlacement::class)->placeForUser($user);

        $this->assertSame([WidgetPlacement::WIDGET_TYPE, 'page.hits.in.time'], $this->getWidgetTypes($user));
    }

    /**
     * @return string[]
     */
    private function getWidgetTypes(User $user): array
    {
        $widgets = $this->em->getRepository(Widget::class)->findBy(['createdBy' => $user->getId()], ['ordering' => 'ASC']);

        return array_map(static fn (Widget $widget): string => $widget->getType(), $widgets);
    }

    /**
     * @return string[]
     */
    private function getDefaultDashboardTypes(): array
    {
        $path      = self::getContainer()->get(PathsHelper::class)->getSystemPath('dashboard.global').'/default.json';
        $dashboard = json_decode((string) file_get_contents($path), true);

        return array_column($dashboard['widgets'], 'type');
    }
}
