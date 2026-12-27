<?php

/**
 * SPDX-FileCopyrightText: 2022 Nextcloud GmbH and Nextcloud contributors
 * SPDX-License-Identifier: AGPL-3.0-or-later
 */

namespace OCA\Theming\Service;

use OCP\IURLGenerator;
use OCP\Util;

class ThemeInjectionService {

	public function __construct(
		private IURLGenerator $urlGenerator,
		private ThemesService $themesService,
		private ThemeStylesheetService $themeStylesheetService,
	) {
	}

	/**
	 * Inject the theme stylesheet and the theme meta headers into the rendered page
	 */
	public function injectHeaders(): void {
		Util::addHeader('link', [
			'rel' => 'stylesheet',
			'href' => $this->urlGenerator->linkToRoute('theming.Theming.getCombinedStylesheet', [
				'v' => $this->themeStylesheetService->getCombinedCssHash(),
			]),
			'class' => 'theme',
		]);

		$this->addThemeMetaHeaders();
	}

	/**
	 * Inject meta headers into rendered page
	 */
	private function addThemeMetaHeaders(): void {
		$metaHeaders = [];

		// Meta headers
		foreach ($this->themesService->getThemes() as $theme) {
			if (!empty($theme->getMeta())) {
				foreach ($theme->getMeta() as $meta) {
					if (!isset($meta['name']) || !isset($meta['content'])) {
						continue;
					}

					if (!isset($metaHeaders[$meta['name']])) {
						$metaHeaders[$meta['name']] = [];
					}
					$metaHeaders[$meta['name']][] = $meta['content'];
				}
			}
		}

		foreach ($metaHeaders as $name => $content) {
			Util::addHeader('meta', [
				'name' => $name,
				'content' => join(' ', array_unique($content)),
			]);
		}
	}
}
