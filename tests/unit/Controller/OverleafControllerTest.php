<?php

declare(strict_types=1);

/**
 * SPDX-FileCopyrightText: 2026 Nextcloud GmbH and Nextcloud contributors
 * SPDX-License-Identifier: AGPL-3.0-or-later
 */

namespace OCA\Overleaf\Tests\Unit\Controller;

use OCA\Overleaf\AuditLog\Operation;
use OCA\Overleaf\Controller\OverleafController;
use OCA\Overleaf\Service\OverleafService;
use OCA\Overleaf\Service\OverleafSettingsService;
use OCP\EventDispatcher\IEventDispatcher;
use OCP\IRequest;
use OCP\Log\Audit\CriticalActionPerformedEvent;
use PHPUnit\Framework\TestCase;

final class OverleafControllerTest extends TestCase {
	public function testServerUrlChangeIsLogged(): void {
		$settingsService = $this->createMock(OverleafSettingsService::class);
		$settingsService->expects($this->once())->method('setOverleafServer')->with('https://overleaf.example.com');
		$events = [];
		$eventDispatcher = $this->createMock(IEventDispatcher::class);
		$eventDispatcher->method('dispatchTyped')->willReturnCallback(static function (object $event) use (&$events): void {
			$events[] = $event;
		});
		$controller = new OverleafController(
			'integration_overleaf',
			$this->createMock(IRequest::class),
			$this->createMock(OverleafService::class),
			$settingsService,
			'admin',
			$eventDispatcher,
		);

		$controller->overleafAdminConfig('https://overleaf.example.com');

		$this->assertCount(1, $events);
		$event = $events[0];
		$this->assertInstanceOf(CriticalActionPerformedEvent::class, $event);
		$this->assertSame('Overleaf server URL was changed to %s', $event->getLogMessage());
		$this->assertSame(['serverUrl' => 'https://overleaf.example.com'], $event->getParameters());
		if (method_exists($event, 'getOperation')) {
			$this->assertSame(Operation::ServerUrlUpdated->value, $event->getOperation());
		}
	}
}
