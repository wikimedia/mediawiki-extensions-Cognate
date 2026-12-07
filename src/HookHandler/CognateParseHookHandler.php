<?php

namespace Cognate\HookHandler;

use Cognate\CognateRepo;
use MediaWiki\Parser\ParserOutput;
use MediaWiki\Parser\ParserOutputLinkTypes;
use MediaWiki\Title\Title;

/**
 * @license GPL-2.0-or-later
 * @author Addshore
 */
class CognateParseHookHandler {

	/**
	 * @param CognateRepo $repo
	 * @param int[] $namespaces
	 * @param string $dbName
	 */
	public function __construct(
		private readonly CognateRepo $repo,
		private readonly array $namespaces,
		private readonly string $dbName,
	) {
	}

	/**
	 * Hook runs after internal parsing
	 * @see https://www.mediawiki.org/wiki/Manual:Hooks/ContentAlterParserOutput
	 */
	public function doContentAlterParserOutput( Title $title, ParserOutput $parserOutput ): bool {
		if ( !in_array( $title->getNamespace(), $this->namespaces ) ) {
			return true;
		}

		$links = $parserOutput->getLinkList( ParserOutputLinkTypes::LANGUAGE );

		$presentLanguages = [];
		foreach ( $links as $link ) {
			$linkTitle = $link['link'];
			$presentLanguages[$linkTitle->getInterwiki()] = true;
		}

		$cognateLinks = $this->repo->getLinksForPage( $this->dbName, $title );

		foreach ( $cognateLinks as $cognateLink ) {
			$cognateLinkParts = explode( ':', $cognateLink, 2 );
			if ( !array_key_exists( $cognateLinkParts[0], $presentLanguages ) ) {
				$parserOutput->addLanguageLink( $cognateLink );
			}
		}

		return true;
	}

}
