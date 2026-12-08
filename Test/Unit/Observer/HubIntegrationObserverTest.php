<?php

namespace Pagarme\Pagarme\Test\Unit\Observer;

use Magento\Framework\Event;
use Magento\Framework\Event\Observer;
use Pagarme\Pagarme\Model\Api\HubCommand;
use Pagarme\Pagarme\Observer\HubIntegrationObserver;
use PHPUnit\Framework\TestCase;

/**
 * @covers \Pagarme\Pagarme\Observer\HubIntegrationObserver
 */
class HubIntegrationObserverTest extends TestCase
{
    /**
     * @dataProvider configDataProvider
     */
    public function testUninstallsOnlyWhenWebsiteIntegrationExplicitlyInherits($website, array $groups, $calls)
    {
        $hubCommand = $this->createMock(HubCommand::class);
        $hubCommand->expects($this->exactly($calls))->method('uninstallCommand');

        $observer = new Observer(['event' => new Event([
            'configData' => ['website' => $website, 'groups' => $groups],
        ])]);

        (new HubIntegrationObserver($hubCommand))->execute($observer);
    }

    public static function configDataProvider(): array
    {
        $pagarmeGroups = static function (array $fields): array {
            return ['pagarme_pagarme' => ['groups' => ['pagarme_pagarme_global' => ['fields' => $fields]]]];
        };

        $generalGroups = ['general' => ['groups' => [
            'store_information' => ['fields' => ['name' => ['value' => 'Store']]],
        ]]];

        return [
            'unrelated website settings' => [1, $generalGroups, 0],
            'missing global group' => [1, ['pagarme_pagarme' => ['groups' => []]], 0],
            'missing global fields' => [1, ['pagarme_pagarme' => ['groups' => ['pagarme_pagarme_global' => []]]], 0],
            'missing hub integration' => [1, $pagarmeGroups(['active' => ['value' => '1']]), 0],
            'missing inherit flag' => [1, $pagarmeGroups(['hub_integration' => ['value' => '1']]), 0],
            'explicit inherit' => [1, $pagarmeGroups(['hub_integration' => ['inherit' => '1']]), 1],
            'explicit override' => [1, $pagarmeGroups(['hub_integration' => ['inherit' => '0']]), 0],
            'integer inherit retains strict comparison' => [1, $pagarmeGroups(['hub_integration' => ['inherit' => 1]]), 0],
            'default scope' => [null, $pagarmeGroups(['hub_integration' => ['inherit' => '1']]), 0],
        ];
    }
}
