<?php

declare(strict_types=1);

/**
 * SPDX-FileCopyrightText: 2026 Nextcloud GmbH and Nextcloud contributors
 * SPDX-License-Identifier: AGPL-3.0-or-later
 */

namespace Test;

use OC\Preloader;
use OCP\ITempManager;
use OCP\Server;
use PhpParser\Node\Stmt;
use PhpParser\ParserFactory;

class PreloaderTest extends TestCase {
	public function testGetFiles(): void {
		$files = array_map(realpath(...), Preloader::getFiles(\OC::$SERVERROOT));

		$this->assertNotContains(false, $files);
		$this->assertContains(\OC::$SERVERROOT . '/lib/public/IUser.php', $files);
		$this->assertContains(\OC::$SERVERROOT . '/lib/private/Server.php', $files);
		$this->assertContains(\OC::$SERVERROOT . '/3rdparty/sabre/dav/lib/DAV/Server.php', $files);
		$this->assertNotContains(\OC::$SERVERROOT . '/lib/OC.php', $files);
		$this->assertNotContains(\OC::$SERVERROOT . '/core/Command/Base.php', $files);
		foreach ($files as $file) {
			$this->assertStringStartsNotWith(\OC::$SERVERROOT . '/apps/', $file);
		}
	}

	/**
	 * Preloading does not execute statements like class_alias() or define(). As the
	 * file is not loaded again during a request, their effect would be missing.
	 */
	public function testFilesOnlyDeclareClasses(): void {
		$parser = (new ParserFactory())->createForHostVersion();

		$unsupported = [];
		foreach (Preloader::getFiles(\OC::$SERVERROOT) as $file) {
			$statements = $parser->parse(file_get_contents($file));
			while ($statement = array_shift($statements)) {
				if ($statement instanceof Stmt\Namespace_) {
					array_push($statements, ...$statement->stmts);
				} elseif (!$statement instanceof Stmt\ClassLike
					&& !$statement instanceof Stmt\Use_
					&& !$statement instanceof Stmt\GroupUse
					&& !$statement instanceof Stmt\Declare_
					&& !$statement instanceof Stmt\Nop) {
					$unsupported[] = $file . ':' . $statement->getStartLine();
				}
			}
		}

		$this->assertSame([], $unsupported, 'Add these classes to the exclusions in OC\Preloader');
	}

	public function testHasForeignCode(): void {
		$root = $this->createServerRoot('36.0.0.5');
		$otherRoot = $this->createServerRoot('36.0.0.5');

		$this->assertFalse(Preloader::hasForeignCode($root), 'Without preloading there is no foreign code');

		Preloader::preload($root);
		$this->assertFalse(Preloader::hasForeignCode($root));
		$this->assertTrue(Preloader::hasForeignCode($otherRoot));

		$this->setVersion($root, '36.0.1.0');
		$this->assertTrue(Preloader::hasForeignCode($root));
	}

	private function createServerRoot(string $version): string {
		$root = rtrim(Server::get(ITempManager::class)->getTemporaryFolder(), '/');
		foreach (['/3rdparty/composer', '/lib/composer/composer'] as $directory) {
			mkdir($root . $directory, recursive: true);
			file_put_contents($root . $directory . '/autoload_classmap.php', '<?php return [];');
		}
		$this->setVersion($root, $version);
		return $root;
	}

	private function setVersion(string $root, string $version): void {
		file_put_contents($root . '/version.php', '<?php $OC_Version = [' . str_replace('.', ', ', $version) . '];');
	}
}
